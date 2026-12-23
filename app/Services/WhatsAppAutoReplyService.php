<?php

namespace App\Services;

use App\Models\WhatsAppMessage;
use App\Models\WhatsAppConversationSetting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class WhatsAppAutoReplyService
{
    public function __construct(
        private readonly AutomaticResponseMatcher $responseMatcher,
        private readonly WhatsAppCloudApiService $whatsapp,
        private readonly WhatsAppTestNumberRegistry $testNumbers,
        private readonly LanguageService $language,
        private readonly WhatsAppDecisionTreeService $decisionTree,
    ) {
    }

    public function replyTo(WhatsAppMessage $incoming): void
    {
        $incomingPhone = $this->normalizePhone((string) $incoming->phone);
        $testMode = $this->settingEnabled('test_mode');
        $automaticResponsesEnabled = $this->settingEnabled('automatic_responses_enabled');
        $conversationMode = WhatsAppConversationSetting::where('phone', $incomingPhone)->value('mode') ?: 'global';
        if ($incoming->message_type !== 'text'
            || trim((string) $incoming->message) === '') {
            return;
        }

        if ($conversationMode === 'manual') {
            $incoming->forceFill(['auto_reply_status' => 'ignored'])->save();
            return;
        }

        // Si las respuestas automáticas están apagadas, el mensaje queda disponible
        // para que un usuario responda manualmente desde el CRM.
        if ($conversationMode === 'automatic') {
            $automaticResponsesEnabled = true;
        }

        $replyRecipient = $incomingPhone;
        if ($replyRecipient === '') {
            Log::error('No se pudo responder automáticamente: el destinatario de WhatsApp no está configurado.');
            return;
        }

        if ($testMode && ! $this->testNumbers->contains($incomingPhone)) {
            $incoming->forceFill(['auto_reply_status' => 'ignored'])->save();
            return;
        }

        $incomingAt = $incoming->received_at ?? now();
        $replyWindowEnd = $incomingAt->copy()->addMinute();
        $pendingMessages = WhatsAppMessage::query()
            ->where('phone', $incoming->phone)
            ->where('direction', 'inbound')
            ->where('message_type', 'text')
            ->whereNotNull('message')
            ->where('message', '!=', '')
            ->whereNull('auto_reply_status')
            ->where('received_at', '>=', $incomingAt)
            ->where('received_at', '<', $replyWindowEnd)
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        $claimedIds = $pendingMessages->modelKeys();
        if ($claimedIds === []) {
            return;
        }

        $latestMessageAt = $pendingMessages->last()->received_at ?? $incomingAt;
        if ($latestMessageAt->lte(now()->subDay())) {
            WhatsAppMessage::query()
                ->whereKey($pendingMessages->modelKeys())
                ->whereNull('auto_reply_status')
                ->update(['auto_reply_status' => 'ignored', 'updated_at' => now()]);
            Log::info('Respuesta automática omitida: la ventana de conversación de WhatsApp expiró.', [
                'message_id' => $incoming->provider_message_id,
                'latest_inbound_at' => $latestMessageAt->toDateTimeString(),
            ]);

            return;
        }

        $claimedCount = WhatsAppMessage::query()
            ->whereKey($claimedIds)
            ->whereNull('auto_reply_status')
            ->update(['auto_reply_status' => 'processing', 'updated_at' => now()]);

        if ($claimedCount === 0) {
            return;
        }

        $claimedMessages = WhatsAppMessage::query()
            ->whereKey($claimedIds)
            ->where('auto_reply_status', 'processing')
            ->orderBy('received_at')
            ->orderBy('id')
            ->get();

        if ($claimedMessages->isEmpty()) {
            return;
        }

        $combinedMessage = $claimedMessages->pluck('message')->implode("\n");
        $responseLanguage = $this->language->detect($combinedMessage);
        $claimedIds = $claimedMessages->modelKeys();
        $shouldHandleClaim = ! $automaticResponsesEnabled
            && $this->decisionTree->shouldHandleClaim($replyRecipient, $combinedMessage);
        $shouldHandlePackageDataRequest = ! $automaticResponsesEnabled
            && $this->decisionTree->shouldHandlePackageDataRequest($replyRecipient);
        if (! $automaticResponsesEnabled && ! $shouldHandleClaim && ! $shouldHandlePackageDataRequest) {
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'ignored']);
            return;
        }

        if ($responseLanguage !== 'es') {
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'ignored']);
            Log::info('Respuesta automática omitida: el idioma no está disponible en las respuestas por reglas.', [
                'message_id' => $incoming->provider_message_id,
                'language' => $responseLanguage,
            ]);

            return;
        }

        try {
            $reply = null;
            $replySource = 'automatic';
            $matchedResponse = null;
            $matchedWorkflow = null;

            if ($automaticResponsesEnabled) {
                foreach ($claimedMessages->reverse() as $message) {
                    $candidate = $this->responseMatcher->match($message->message);
                    $matchedResponse ??= $candidate;
                    if (in_array($candidate?->type, ['quote', 'tracking'], true)) {
                        $matchedWorkflow = $candidate;
                        break;
                    }
                }
            }

            if ($automaticResponsesEnabled || $shouldHandleClaim || $shouldHandlePackageDataRequest) {
                $reply = $this->decisionTree->replyTo(
                    $replyRecipient,
                    $combinedMessage,
                    $matchedWorkflow ?? $matchedResponse,
                );
            }
            if ($reply !== null) {
                $replySource = 'automatic_decision_tree';
            }

            if ($reply === null
                && $matchedResponse?->type === 'event'
                && $matchedResponse->scope === 'general'
                && trim($matchedResponse->template) !== '') {
                $reply = trim($matchedResponse->template);
                $replySource = 'automatic';
            }

            if ($reply === null) {
                foreach ($claimedMessages->reverse() as $message) {
                    $reply = $this->responseMatcher->match($message->message)?->template;
                    if ($reply !== null) {
                        break;
                    }
                }
            }

            if ($reply === null) {
                WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'ignored']);
                return;
            }

            $reply = trim($reply);
            if ($reply === '') {
                throw new RuntimeException('El agente devolvió una respuesta vacía.');
            }

            $result = $this->whatsapp->sendText($replyRecipient, $reply, false);
            WhatsAppMessage::create([
                'provider_message_id' => data_get($result, 'messages.0.id'),
                'phone' => $replyRecipient,
                'contact_name' => $incoming->contact_name,
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => $reply,
                'status' => 'sent', 'source' => $replySource, 'language_code' => $responseLanguage,
                'raw_payload' => $result,
                'received_at' => now(),
            ]);

            if (str_contains(mb_strtolower($reply), 'te envío el qr')) {
                $qrPath = (string) DB::table('app_settings')->where('key', 'payment_qr_path')->value('value');
                if ($qrPath !== '' && Storage::disk('public')->exists($qrPath)) {
                    $mimeType = Storage::disk('public')->mimeType($qrPath) ?: 'image/png';
                    $extension = strtolower(pathinfo($qrPath, PATHINFO_EXTENSION));
                    if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        throw new RuntimeException('El archivo QR configurado tiene un formato no compatible.');
                    }

                    $snapshotPath = 'whatsapp-media/payment-qr/'.Str::uuid().'.'.$extension;
                    if (! Storage::disk('local')->put($snapshotPath, Storage::disk('public')->get($qrPath))) {
                        throw new RuntimeException('No se pudo guardar una copia local del QR enviado.');
                    }

                    try {
                        $mediaResult = $this->whatsapp->sendMedia(
                            $replyRecipient,
                            Storage::disk('public')->path($qrPath),
                            $mimeType,
                            false,
                            'QR oficial para realizar el pago. Después de pagar, envía tu comprobante por este chat para poder continuar.',
                        );
                    } catch (Throwable $exception) {
                        Storage::disk('local')->delete($snapshotPath);
                        throw $exception;
                    }

                    $mediaResult['image'] = [
                        'local_path' => $snapshotPath,
                        'local_mime_type' => $mimeType,
                    ];
                    WhatsAppMessage::create([
                        'provider_message_id' => data_get($mediaResult, 'messages.0.id'),
                        'phone' => $replyRecipient,
                        'contact_name' => $incoming->contact_name,
                        'direction' => 'outbound',
                        'message_type' => 'image',
                        'message' => 'QR oficial para realizar el pago. Después de pagar, envía tu comprobante por este chat para poder continuar.',
                        'status' => 'sent', 'source' => 'payment_qr', 'language_code' => $responseLanguage,
                        'raw_payload' => $mediaResult,
                        'received_at' => now(),
                    ]);
                }
            }
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'sent']);
        } catch (Throwable $exception) {
            WhatsAppMessage::whereKey($claimedIds)->update(['auto_reply_status' => 'failed']);
            Log::error('No se pudo responder automáticamente al mensaje de WhatsApp', [
                'message_id' => $incoming->provider_message_id,
                'message_ids' => $claimedIds,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    private function settingEnabled(string $key): bool
    {
        $value = DB::table('app_settings')->where('key', $key)->value('value');

        return filter_var($value ?? '1', FILTER_VALIDATE_BOOLEAN);
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

}
