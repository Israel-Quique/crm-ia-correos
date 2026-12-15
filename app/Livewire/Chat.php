<?php

namespace App\Livewire;

use App\Models\PostalCampaign;
use App\Models\PostalCampaignMessage;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppConversationSetting;
use App\Jobs\ProcessWhatsAppAutoReply;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppTestNumberRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class Chat extends Component
{
    use WithFileUploads;
    public string $tab = 'personal';
    public string $phoneSearch = '';
    public ?string $selectedPhone = null;
    public ?int $selectedCampaignMessageId = null;
    public string $message = '';
    public bool $showContactProfile = false;
    public ?TemporaryUploadedFile $attachment = null;
    public string $conversationMode = 'automatic';
    public ?int $editingMessageId = null;
    public string $editingMessageText = '';
    public ?int $replyToMessageId = null;
    public string $replyToMessageText = '';

    public function mount(): void
    {
        $campaignMessageId = request()->query('campaign_message');
        if ($campaignMessageId !== null) {
            abort_unless(filter_var($campaignMessageId, FILTER_VALIDATE_INT) !== false, 404);
            $this->selectCampaignMessage((int) $campaignMessageId);
            return;
        }

        $requestedPhone = request()->query('phone');
        if ($requestedPhone !== null) {
            $phone = (string) $requestedPhone;
            abort_unless(WhatsAppMessage::query()->where('phone', $phone)->exists(), 404);
            $this->selectPersonal($phone);
            return;
        }

        $this->selectedPhone = WhatsAppMessage::query()
            ->latest('received_at')
            ->value('phone');
        $this->loadConversationMode();
        $this->markSelectedMessagesAsRead();
    }

    public function selectPersonal(string $phone): void
    {
        $this->cancelMessageEdit();
        $this->cancelReply();
        $this->selectedPhone = $phone;
        $this->selectedCampaignMessageId = null;
        $this->tab = 'personal';
        $this->showContactProfile = false;
        $this->loadConversationMode();
        $this->markSelectedMessagesAsRead();
    }

    public function setConversationMode(string $mode): void
    {
        $this->ensureCanRespond();
        abort_unless(in_array($mode, ['global', 'manual', 'ai', 'automatic'], true), 422);
        if (! $this->selectedPhone) return;

        WhatsAppConversationSetting::updateOrCreate(
            ['phone' => $this->selectedPhone],
            ['mode' => $mode, 'updated_by' => auth()->id()],
        );
        $this->conversationMode = $mode;

        if ($mode !== 'manual') {
            $latestMessage = WhatsAppMessage::query()
                ->where('phone', $this->selectedPhone)
                ->latest('received_at')
                ->latest('id')
                ->first();

            if ($latestMessage
                && $latestMessage->direction === 'inbound'
                && $latestMessage->message_type === 'text'
                && $latestMessage->auto_reply_status === 'ignored'
                && $latestMessage->received_at?->isAfter(now()->subDay())) {
                $latestMessage->forceFill(['auto_reply_status' => null])->save();
                ProcessWhatsAppAutoReply::dispatch($latestMessage->id)
                    ->onConnection('database')
                    ->onQueue('whatsapp-incoming')
                    ->delay($latestMessage->received_at->copy()->addMinute());
            }
        }
    }

    private function loadConversationMode(): void
    {
        $this->conversationMode = $this->selectedPhone
            ? (WhatsAppConversationSetting::where('phone', $this->selectedPhone)->value('mode') ?: 'automatic')
            : 'global';
    }

    public function refreshChat(): void
    {
        $this->markSelectedMessagesAsRead();
    }

    private function markSelectedMessagesAsRead(): void
    {
        if (! $this->selectedPhone) {
            return;
        }

        WhatsAppMessage::query()
            ->where('phone', $this->selectedPhone)
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function toggleContactProfile(): void
    {
        if ($this->selectedPhone) {
            $this->showContactProfile = ! $this->showContactProfile;
        }
    }

    public function closeContactProfile(): void
    {
        $this->showContactProfile = false;
    }

    public function beginEditMessage(int $id): void
    {
        $this->ensureCanRespond();
        $chatMessage = $this->findPersonalMessage($id);
        abort_unless($chatMessage->direction === 'outbound' && $chatMessage->message_type === 'text', 403);

        $this->cancelReply();
        $this->editingMessageId = $chatMessage->id;
        $this->editingMessageText = (string) $chatMessage->message;
    }

    public function saveMessageEdit(): void
    {
        $this->ensureCanRespond();
        $this->validate(['editingMessageText' => ['required', 'string', 'max:4096']]);

        $chatMessage = $this->findPersonalMessage((int) $this->editingMessageId);
        abort_unless($chatMessage->direction === 'outbound' && $chatMessage->message_type === 'text', 403);

        $chatMessage->update(['message' => trim($this->editingMessageText)]);
        $this->cancelMessageEdit();
    }

    public function cancelMessageEdit(): void
    {
        $this->editingMessageId = null;
        $this->editingMessageText = '';
        $this->resetValidation('editingMessageText');
    }

    public function deleteMessage(int $id): void
    {
        $this->ensureCanRespond();
        $chatMessage = $this->findPersonalMessage($id);
        $mediaPath = (string) data_get($chatMessage->raw_payload, $chatMessage->message_type.'.local_path', '');
        $chatMessage->delete();

        if (str_starts_with($mediaPath, 'whatsapp-media/')) {
            Storage::disk('local')->delete($mediaPath);
        }

        if ($this->editingMessageId === $id) {
            $this->cancelMessageEdit();
        }
        if ($this->replyToMessageId === $id) {
            $this->cancelReply();
        }
    }

    public function deleteCampaignMessage(int $id): void
    {
        $this->ensureCanRespond();
        abort_unless($this->selectedPhone, 404);
        $campaignId = PostalCampaignMessage::query()
            ->whereKey($id)
            ->where('phone', $this->selectedPhone)
            ->value('postal_campaign_id');
        abort_unless($campaignId, 404);

        DB::transaction(function () use ($id, $campaignId): void {
            $campaign = PostalCampaign::withTrashed()
                ->whereKey($campaignId)
                ->lockForUpdate()
                ->firstOrFail();
            $campaignMessage = PostalCampaignMessage::query()
                ->whereKey($id)
                ->where('postal_campaign_id', $campaignId)
                ->where('phone', $this->selectedPhone)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($campaign->status !== 'sending' && $campaignMessage->status !== 'sending', 409, 'No se puede eliminar un mensaje mientras la campaña se está enviando.');

            $updates = ['total' => max(0, $campaign->total - 1)];
            if ($campaignMessage->status === 'pending') {
                $updates['pending'] = max(0, $campaign->pending - 1);
            } elseif (in_array($campaignMessage->status, ['sent', 'delivered', 'read', 'replied'], true)) {
                $updates['sent'] = max(0, $campaign->sent - 1);
            } elseif ($campaignMessage->status === 'failed') {
                $updates['failed'] = max(0, $campaign->failed - 1);
            }

            $campaignMessage->delete();
            $campaign->update($updates);
        });

        if ($this->selectedCampaignMessageId === $id) {
            $this->selectedCampaignMessageId = null;
        }
    }

    public function replyToMessage(int $id): void
    {
        $this->ensureCanRespond();
        $chatMessage = $this->findPersonalMessage($id);
        abort_unless($chatMessage->provider_message_id, 422, 'No se puede responder en el hilo: falta el identificador de WhatsApp.');

        $this->cancelMessageEdit();
        $this->replyToMessageId = $chatMessage->id;
        $this->replyToMessageText = (string) ($chatMessage->message ?: '['.$this->messageTypeLabel($chatMessage->message_type).']');
        $this->editingMessageId = null;
    }

    public function cancelReply(): void
    {
        $this->replyToMessageId = null;
        $this->replyToMessageText = '';
    }

    private function findPersonalMessage(int $id): WhatsAppMessage
    {
        abort_unless($this->selectedPhone, 404);

        return WhatsAppMessage::query()
            ->whereKey($id)
            ->where('phone', $this->selectedPhone)
            ->firstOrFail();
    }

    private function ensureCanRespond(): void
    {
        abort_unless(auth()->user()?->hasPermission('responder-mensajes'), 403);
    }

    public function clearChat(): void
    {
        $this->ensureCanRespond();
        if (! $this->selectedPhone) {
            return;
        }

        $messages = WhatsAppMessage::query()
            ->where('phone', $this->selectedPhone)
            ->get();
        foreach ($messages as $chatMessage) {
            $mediaPath = (string) data_get($chatMessage->raw_payload, 'image.local_path', '');
            if (str_starts_with($mediaPath, 'whatsapp-media/')) {
                Storage::disk('local')->delete($mediaPath);
            }
        }
        WhatsAppMessage::query()->where('phone', $this->selectedPhone)->delete();

        $this->selectedPhone = null;
        $this->selectedCampaignMessageId = null;
        $this->cancelMessageEdit();
        $this->cancelReply();
        $this->showContactProfile = false;
        session()->flash('chatCleared', 'Se limpió el historial de esta conversación.');
    }

    public function selectCampaign(): void
    {
        $this->cancelMessageEdit();
        $this->cancelReply();
        $this->tab = 'campaigns';
        $this->selectedPhone = null;
        $this->selectedCampaignMessageId = null;
        $this->showContactProfile = false;
    }

    public function selectPersonalTab(): void
    {
        $this->cancelMessageEdit();
        $this->cancelReply();
        $this->tab = 'personal';
        $this->selectedCampaignMessageId = null;
        $this->showContactProfile = false;
    }

    public function selectCampaignMessage(int $id): void
    {
        $this->cancelMessageEdit();
        $this->cancelReply();
        $campaignMessage = PostalCampaignMessage::findOrFail($id);
        $this->selectedCampaignMessageId = $campaignMessage->id;
        $this->selectedPhone = $campaignMessage->phone;
        $this->tab = 'campaigns';
        $this->showContactProfile = false;
        $this->markSelectedMessagesAsRead();
    }

    public function sendMessage(WhatsAppCloudApiService $whatsapp): void
    {
        $this->ensureCanRespond();
        if ($this->attachment) {
            $this->sendAttachment($whatsapp);
            return;
        }

        $this->validate(['selectedPhone' => ['required', 'string'], 'message' => ['required', 'string', 'max:4096']]);
        $text = trim($this->message);
        $originalPhone = $this->selectedPhone;
        $contactName = WhatsAppMessage::where('phone', $originalPhone)->value('contact_name');
        $testMode = filter_var(
            DB::table('app_settings')->where('key', 'test_mode')->value('value') ?? '1',
            FILTER_VALIDATE_BOOLEAN,
        );
        $replyTo = $this->replyToMessageId
            ? $this->findPersonalMessage($this->replyToMessageId)
            : null;

        try {
            $delivery = $whatsapp->sendChatText(
                $originalPhone,
                $text,
                $testMode,
                app(WhatsAppTestNumberRegistry::class),
                $replyTo?->provider_message_id,
            );
            WhatsAppMessage::create([
                'provider_message_id' => data_get($delivery['response'], 'messages.0.id'),
                'phone' => $delivery['recipient'],
                'contact_name' => $contactName,
                'direction' => 'outbound', 'message_type' => 'text', 'message' => $text,
                'status' => 'sent', 'source' => 'manual', 'sender_user_id' => auth()->id(), 'raw_payload' => $delivery['response'], 'received_at' => now(),
            ]);
            \App\Models\AuditLog::create(['user_id'=>auth()->id(),'action'=>'Mensaje enviado manualmente','category'=>'mensajes','description'=>'Mensaje manual enviado a '.$delivery['recipient'],'ip_address'=>request()->ip()]);
            $this->message = '';
            $this->cancelReply();
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('message', $exception->getMessage());
        }
    }

    public function sendAttachment(WhatsAppCloudApiService $whatsapp): void
    {
        $this->ensureCanRespond();
        $this->validate(['selectedPhone' => ['required', 'string'], 'attachment' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,mp4,3gp,mp3,ogg,aac,m4a,wav,pdf,doc,docx,xls,xlsx,txt', 'max:102400']]);
        $mime = $this->attachment->getMimeType();
        $type = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'audio/') ? 'audio' : 'document'));
        $result = $whatsapp->sendMedia($this->selectedPhone, $this->attachment->getRealPath(), $mime);
        WhatsAppMessage::create(['provider_message_id' => data_get($result, 'messages.0.id'), 'phone' => $this->selectedPhone, 'contact_name' => WhatsAppMessage::where('phone', $this->selectedPhone)->value('contact_name'), 'direction' => 'outbound', 'message_type' => $type, 'message' => '', 'status' => 'sent', 'source' => 'manual', 'sender_user_id' => auth()->id(), 'raw_payload' => $result, 'received_at' => now()]);
        \App\Models\AuditLog::create(['user_id'=>auth()->id(),'action'=>'Mensaje enviado manualmente','category'=>'mensajes','description'=>'Archivo enviado manualmente a '.$this->selectedPhone,'ip_address'=>request()->ip()]);
        $this->attachment = null;
    }

    public function messageStatusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'sent' => 'Enviado',
            'delivered' => 'Entregado',
            'read' => 'Visto',
            'failed' => 'No enviado',
            'received' => 'Recibido',
            'pending' => 'Pendiente',
            'sending' => 'Enviando',
            'cancelled' => 'Cancelado',
            'replied' => 'Respondido',
            default => 'Estado no identificado',
        };
    }

    public function messageTypeLabel(string $type): string
    {
        return match (strtolower($type)) {
            'text' => 'Texto',
            'image' => 'Imagen',
            'video' => 'Video',
            'audio' => 'Audio',
            'document' => 'Documento',
            'sticker' => 'Sticker',
            'location' => 'Ubicación',
            'contacts' => 'Contacto',
            'interactive' => 'Interacción',
            'button' => 'Botón',
            default => 'Otro tipo',
        };
    }

    public function render()
    {
        $personalMessages = WhatsAppMessage::whereIn('direction', ['inbound', 'outbound'])
            ->orderBy('received_at')
            ->get();
        $phoneSearchDigits = preg_replace('/\D+/', '', $this->phoneSearch) ?? '';
        $matchesPhoneSearch = fn ($message): bool => $phoneSearchDigits === ''
            || str_contains(preg_replace('/\D+/', '', (string) $message->phone) ?? '', $phoneSearchDigits);
        $unreadCounts = $personalMessages
            ->where('direction', 'inbound')
            ->whereNull('read_at')
            ->groupBy('phone')
            ->map(fn ($messages) => $messages->count());
        $personalInboundMessageCount = $personalMessages->where('direction', 'inbound')->count();
        $filteredPersonalMessages = $personalMessages->filter($matchesPhoneSearch)->values();
        $filteredPersonalThreads = $filteredPersonalMessages
            ->groupBy('phone')
            ->sortByDesc(fn ($messages) => $messages
                ->max(fn ($message) => $message->received_at?->getTimestamp() ?? 0));
        $selectedCampaignMessage = $this->selectedCampaignMessageId
            ? PostalCampaignMessage::with(['campaign', 'package'])->find($this->selectedCampaignMessageId)
            : null;
        $conversationPhone = $selectedCampaignMessage?->phone ?? $this->selectedPhone;
        $normalizedPhone = preg_replace('/\D+/', '', (string) $conversationPhone) ?? '';
        $phoneVariants = array_values(array_unique(array_filter([
            $conversationPhone,
            $normalizedPhone,
            $normalizedPhone !== '' ? '+'.$normalizedPhone : null,
        ])));
        $selectedContactMessages = $phoneVariants
            ? $personalMessages->whereIn('phone', $phoneVariants)->values()
            : collect();
        $campaignThreadMessages = $phoneVariants
            ? PostalCampaignMessage::with(['campaign', 'package'])->whereIn('phone', $phoneVariants)->get()
            : collect();
        if ($selectedCampaignMessage && ! $campaignThreadMessages->contains('id', $selectedCampaignMessage->id)) {
            $campaignThreadMessages->push($selectedCampaignMessage);
        }
        $selectedConversationMessages = $selectedContactMessages
            ->map(fn (WhatsAppMessage $chatMessage): array => [
                'model' => $chatMessage,
                'is_campaign' => false,
                'direction' => $chatMessage->direction,
                'message_type' => $chatMessage->message_type,
                'message' => $chatMessage->message,
                'status' => $chatMessage->status,
                'timestamp' => $chatMessage->received_at,
                'campaign' => null,
                'package' => null,
            ])
            ->concat($campaignThreadMessages->map(fn (PostalCampaignMessage $campaignMessage): array => [
                'model' => $campaignMessage,
                'is_campaign' => true,
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => $campaignMessage->message,
                'status' => $campaignMessage->status,
                'timestamp' => $campaignMessage->sent_at ?? $campaignMessage->created_at,
                'campaign' => $campaignMessage->campaign,
                'package' => $campaignMessage->package,
            ]))
            ->sortBy(fn (array $item) => $item['timestamp']?->getTimestamp() ?? 0)
            ->values();
        $selectedContactMedia = $selectedContactMessages
            ->filter(fn (WhatsAppMessage $message): bool => $message->message_type !== 'text')
            ->map(function (WhatsAppMessage $message): array {
                $type = $message->message_type;
                $payload = data_get($message->raw_payload, $type, []);
                $hasPaymentQr = $message->direction === 'outbound'
                    && $message->source === 'payment_qr'
                    && $type === 'image';

                return [
                    'message_id' => $message->id,
                    'type' => $this->messageTypeLabel($type),
                    'description' => data_get($payload, 'filename')
                        ?: data_get($payload, 'caption')
                        ?: ($hasPaymentQr ? 'QR de pago enviado' : null)
                        ?: 'Archivo multimedia recibido',
                    'image_url' => in_array($type, ['image', 'sticker'], true)
                        && (data_get($payload, 'local_path') || $hasPaymentQr)
                        ? route('whatsapp.media', $message)
                        : null,
                    'received_at' => $message->received_at,
                ];
            })
            ->values();
        $selectedContactLinks = $selectedContactMessages
            ->flatMap(function (WhatsAppMessage $message): array {
                preg_match_all('~https?://[^\s<>"\']+~i', (string) $message->message, $matches);

                return array_map(
                    fn (string $url): array => ['url' => rtrim($url, '.,);]')],
                    $matches[0],
                );
            })
            ->unique('url')
            ->values();

        $campaignMessages = PostalCampaignMessage::with(['campaign', 'package'])->latest()->get();
        $campaignMessageCount = $campaignMessages->count();
        $campaignMessages = $campaignMessages->filter($matchesPhoneSearch)->values();

        return view('livewire.chat', [
            'campaignMessages' => $campaignMessages,
            'campaignMessageCount' => $campaignMessageCount,
            'personalInboundMessageCount' => $personalInboundMessageCount,
            'phoneSearchDigits' => $phoneSearchDigits,
            'personalMessages' => $personalMessages,
            'filteredPersonalMessages' => $filteredPersonalMessages,
            'filteredPersonalThreads' => $filteredPersonalThreads,
            'unreadCounts' => $unreadCounts,
            'selectedContactMessages' => $selectedContactMessages,
            'selectedCampaignMessage' => $selectedCampaignMessage,
            'selectedConversationMessages' => $selectedConversationMessages,
            'selectedContactMedia' => $selectedContactMedia,
            'selectedContactLinks' => $selectedContactLinks,
            'isPaymentOperator' => auth()->user()?->isPaymentOperator() ?? false,
            'canRespond' => auth()->user()?->hasPermission('responder-mensajes') ?? false,
        ]);
    }
}
