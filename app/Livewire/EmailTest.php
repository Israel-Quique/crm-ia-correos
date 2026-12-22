<?php

namespace App\Livewire;

use App\Models\EmailDraft;
use App\Models\EmailMessage;
use App\Services\EmailHtmlSanitizer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class EmailTest extends Component
{
    use WithFileUploads;

    public string $recipient = '';
    public array $recipientSuggestions = [];
    public string $subject = 'Prueba de correo electrónico';
    public string $emailStyle = 'branded';
    public string $greeting = 'Estimado/a,';
    public string $message = '<p>Este es un correo de prueba enviado desde Conversa OS.</p>';
    public string $actionLabel = '';
    public string $actionUrl = '';
    public array $actionButtons = [['label' => '', 'url' => '']];
    public string $headerTagline = 'INTRANET · INSTITUCIONAL · MENSAJERÍA OFICIAL';
    public string $noticeLabel = 'AVISO TÉCNICO DE SISTEMA';
    public ?string $success = null;
    public ?string $error = null;
    public array $attachments = [];
    public array $savedAttachments = [];
    public ?int $draftId = null;

    public function mount(): void
    {
        $this->recipient = (string) request()->query('recipient', '');
        $this->subject = (string) request()->query('subject', $this->subject);
        $this->recipientSuggestions = EmailMessage::query()
            ->where('direction', 'sent')
            ->where('status', 'sent')
            ->whereNotNull('recipient')
            ->latest('sent_at')
            ->pluck('recipient')
            ->flatMap(static fn (?string $recipients): array => explode(',', $recipients ?? ''))
            ->map(static fn (string $address): string => trim($address))
            ->filter(static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) !== false)
            ->unique(static fn (string $address): string => strtolower($address))
            ->values()
            ->all();
    }

    public function addActionButton(): void
    {
        if (count($this->actionButtons) >= 10) {
            $this->addError('actionButtons', 'Puedes agregar hasta 10 botones.');

            return;
        }

        $this->resetValidation('actionButtons');
        $this->actionButtons[] = ['label' => '', 'url' => ''];
    }

    public function removeActionButton(int $index): void
    {
        if (! array_key_exists($index, $this->actionButtons)) {
            return;
        }

        unset($this->actionButtons[$index]);
        $this->actionButtons = array_values($this->actionButtons);
        $this->resetValidation();
    }

    public function send(): void
    {
        $styleRules = $this->emailStyle === 'branded'
            ? [
                'greeting' => ['required', 'string', 'max:120'],
                'actionLabel' => ['nullable', 'string', 'max:80', 'required_with:actionUrl'],
                'actionUrl' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\\/\\//i', 'required_with:actionLabel'],
            ]
            : [
                'greeting' => ['nullable', 'string', 'max:120'],
                'actionLabel' => ['nullable', 'string', 'max:80'],
                'actionUrl' => ['nullable', 'string', 'max:2048'],
            ];

        $data = $this->validate(array_merge([
            'recipient' => ['required', 'string', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'emailStyle' => ['required', 'in:branded,plain'],
            'message' => ['required', 'string', 'max:50000'],
            'actionButtons' => ['nullable', 'array', 'max:10'],
            'actionButtons.*' => ['array'],
            'actionButtons.*.label' => ['nullable', 'string', 'max:80'],
            'actionButtons.*.url' => ['nullable', 'string', 'max:2048'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,mp4,mov,avi,mkv,webm,3gp,mp3,wav,m4a,ogg,zip,rar,7z', 'max:10240'],
        ], $styleRules));

        $actionButtons = $this->mergeActionButtons(
            $data['actionButtons'] ?? [],
            $data['actionLabel'] ?? '',
            $data['actionUrl'] ?? '',
        );
        if ($data['emailStyle'] === 'branded' && ! $this->validateActionButtonsForSend($actionButtons)) {
            return;
        }

        $recipients = collect(explode(',', $data['recipient']))
            ->map(static fn (string $address): string => trim($address))
            ->filter()
            ->unique()
            ->values();

        if ($recipients->isEmpty() || $recipients->count() > 10 || $recipients->contains(static fn (string $address): bool => filter_var($address, FILTER_VALIDATE_EMAIL) === false)) {
            $this->addError('recipient', 'Ingresa hasta 10 correos válidos, separados por comas.');
            return;
        }

        $safeBody = app(EmailHtmlSanitizer::class)->sanitize($data['message']);
        if (trim(html_entity_decode(strip_tags($safeBody), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
            $this->addError('message', 'Escribe un mensaje antes de enviarlo.');
            return;
        }

        $newUploadSize = collect($this->attachments)->sum(fn ($file): int => (int) $file->getSize());
        $savedSize = array_sum(array_map(static fn (array $file): int => (int) ($file['size'] ?? 0), $this->savedAttachments));
        if ($newUploadSize + $savedSize > 15 * 1024 * 1024) {
            $this->addError('attachments', 'El tamaño total de los archivos no puede superar los 15 MB.');
            return;
        }

        if (count($this->attachments) + count($this->savedAttachments) > 5) {
            $this->addError('attachments', 'Puedes adjuntar hasta 5 archivos.');
            return;
        }

        $this->success = null;
        $this->error = null;
        $storedAttachments = $this->savedAttachments;
        $emailHtml = $safeBody;

        try {
            $storedAttachments = array_merge($storedAttachments, $this->storeNewAttachments());
            $emailHtml = $this->renderEmailBody(
                $data['emailStyle'],
                $data['subject'],
                $data['greeting'] ?? '',
                $data['message'],
                $storedAttachments,
                $actionButtons,
                false,
            );

            Mail::html($emailHtml, function ($mail) use ($data, $recipients, $storedAttachments, $emailHtml): void {
                $headerCid = $mail->embed(public_path('email-assets/email-logo-header.png'));
                $footerCid = $mail->embed(public_path('email-assets/email-logo-footer.png'));
                $diagonalCid = $mail->embed(public_path('email-assets/email-header-diagonal.png'));
                $waveCid = $mail->embed(public_path('email-assets/email-footer-wave.png'));
                $mail->getSymfonyMessage()->html(str_replace(
                    ['cid:email-logo-header', 'cid:email-logo-footer', 'cid:email-header-diagonal', 'cid:email-footer-wave'],
                    [$headerCid, $footerCid, $diagonalCid, $waveCid],
                    $emailHtml,
                ));
                $mail->to($recipients->all())->subject($data['subject']);
                foreach ($storedAttachments as $attachment) {
                    $mail->attach(Storage::disk('local')->path($attachment['path']), [
                        'as' => $attachment['name'],
                        'mime' => $attachment['mime'],
                    ]);
                }
            });

            EmailMessage::create([
                'direction' => 'sent',
                'sender' => config('mail.from.address'),
                'recipient' => $recipients->join(', '),
                'subject' => $data['subject'],
                'body' => $emailHtml,
                'body_format' => 'html',
                'attachments' => $storedAttachments,
                'status' => 'sent',
                'sent_at' => now(),
            ]);

            $this->deleteCurrentDraftRecord();
            $this->success = 'Correo enviado correctamente a '.$recipients->join(', ').'.';
            $this->message = $safeBody;
            $this->reset(['attachments', 'savedAttachments', 'draftId']);
            $this->dispatch('email-compose-updated', message: $this->message, emailStyle: $this->emailStyle);
        } catch (\Throwable $exception) {
            report($exception);
            EmailMessage::create([
                'direction' => 'sent',
                'sender' => config('mail.from.address'),
                'recipient' => $recipients->join(', '),
                'subject' => $data['subject'],
                'body' => $emailHtml,
                'body_format' => 'html',
                'attachments' => $storedAttachments,
                'status' => 'failed',
                'error_message' => $exception->getMessage(),
                'sent_at' => now(),
            ]);
            $this->error = 'No se pudo enviar el correo: '.$exception->getMessage();
        }
    }

    public function saveDraft(): void
    {
        $styleRules = $this->emailStyle === 'branded'
            ? [
                'greeting' => ['nullable', 'string', 'max:120'],
                'actionLabel' => ['nullable', 'string', 'max:80', 'required_with:actionUrl'],
                'actionUrl' => ['nullable', 'url', 'max:2048', 'regex:/^https?:\\/\\//i', 'required_with:actionLabel'],
            ]
            : [
                'greeting' => ['nullable', 'string', 'max:120'],
                'actionLabel' => ['nullable', 'string', 'max:80'],
                'actionUrl' => ['nullable', 'string', 'max:2048'],
            ];

        $data = $this->validate(array_merge([
            'recipient' => ['nullable', 'string', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'emailStyle' => ['required', 'in:branded,plain'],
            'message' => ['nullable', 'string', 'max:50000'],
            'actionButtons' => ['nullable', 'array', 'max:10'],
            'actionButtons.*' => ['array'],
            'actionButtons.*.label' => ['nullable', 'string', 'max:80'],
            'actionButtons.*.url' => ['nullable', 'string', 'max:2048'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,mp4,mov,avi,mkv,webm,3gp,mp3,wav,m4a,ogg,zip,rar,7z', 'max:10240'],
        ], $styleRules));

        $draftActionButtons = $this->mergeActionButtons(
            $data['actionButtons'] ?? [],
            $data['actionLabel'] ?? '',
            $data['actionUrl'] ?? '',
        );

        $newUploadSize = collect($this->attachments)->sum(fn ($file): int => (int) $file->getSize());
        $savedSize = array_sum(array_map(static fn (array $file): int => (int) ($file['size'] ?? 0), $this->savedAttachments));
        if ($newUploadSize + $savedSize > 15 * 1024 * 1024 || count($this->attachments) + count($this->savedAttachments) > 5) {
            $this->addError('attachments', 'El borrador admite hasta 5 archivos y 15 MB en total.');
            return;
        }

        $newAttachments = $this->storeNewAttachments();
        $allAttachments = array_merge($this->savedAttachments, $newAttachments);
        $draft = $this->currentDraft();
        $draft ??= new EmailDraft(['user_id' => auth()->id()]);
        $draft->fill([
            'recipient' => $data['recipient'] ?? '',
            'subject' => $data['subject'] ?? '',
            'email_style' => $data['emailStyle'],
            'greeting' => $data['greeting'] ?? '',
            'body' => app(EmailHtmlSanitizer::class)->sanitize($data['message'] ?? ''),
            'action_label' => $draftActionButtons[0]['label'] ?? '',
            'action_url' => $draftActionButtons[0]['url'] ?? '',
            'action_buttons' => $draftActionButtons,
            'attachments' => $allAttachments,
        ]);
        $draft->save();

        $this->message = $draft->body ?? '';
        $this->draftId = $draft->id;
        $this->savedAttachments = $allAttachments;
        $this->reset('attachments');
        $this->success = 'Borrador guardado.';
        $this->error = null;
        $this->dispatch('email-compose-updated', message: $this->message, emailStyle: $this->emailStyle);
    }

    public function loadDraft(int $id): void
    {
        $draft = EmailDraft::query()
            ->where('user_id', auth()->id())
            ->findOrFail($id);

        $this->draftId = $draft->id;
        $this->recipient = (string) $draft->recipient;
        $this->subject = (string) $draft->subject;
        $this->emailStyle = $draft->email_style ?? 'branded';
        $this->greeting = (string) ($draft->greeting ?: 'Estimado/a,');
        $this->message = (string) $draft->body;
        $savedActionButtons = $draft->action_buttons ?? [];
        if ($savedActionButtons === [] && ($draft->action_label || $draft->action_url)) {
            $savedActionButtons = [[
                'label' => (string) $draft->action_label,
                'url' => (string) $draft->action_url,
            ]];
        }
        $this->actionButtons = $savedActionButtons !== []
            ? array_values($savedActionButtons)
            : [['label' => '', 'url' => '']];
        $this->actionLabel = '';
        $this->actionUrl = '';
        $this->savedAttachments = $draft->attachments ?? [];
        $this->reset('attachments');
        $this->success = 'Borrador cargado.';
        $this->error = null;
        $this->dispatch('email-compose-updated', message: $this->message, emailStyle: $this->emailStyle);
    }

    public function removeAttachment(int $index): void
    {
        unset($this->attachments[$index]);
        $this->attachments = array_values($this->attachments);
        $this->dispatch('email-compose-updated', message: app(EmailHtmlSanitizer::class)->sanitize($this->message));
    }

    public function removeSavedAttachment(int $index): void
    {
        $attachment = $this->savedAttachments[$index] ?? null;
        if (! $attachment) {
            return;
        }

        $path = $attachment['path'] ?? '';
        if (is_string($path) && str_starts_with($path, 'email-attachments/') && Storage::disk('local')->exists($path)) {
            if (! Storage::disk('local')->delete($path)) {
                throw new \RuntimeException('No se pudo eliminar el archivo adjunto.');
            }
        }

        unset($this->savedAttachments[$index]);
        $this->savedAttachments = array_values($this->savedAttachments);
        $this->currentDraft()?->update(['attachments' => $this->savedAttachments]);
        $this->dispatch('email-compose-updated', message: app(EmailHtmlSanitizer::class)->sanitize($this->message));
    }

    public function renderEmailPreview(string $emailStyle, string $subject, string $greeting, string $message, array $actionButtons, string $headerTagline = '', string $noticeLabel = ''): string
    {
        $preview = $this->renderEmailBody(
            $emailStyle,
            Str::limit($subject, 255, ''),
            Str::limit($greeting, 120, ''),
            Str::limit($message, 50000, ''),
            $this->previewAttachments(),
            $actionButtons,
            true,
            Str::limit($headerTagline ?: $this->headerTagline, 120, ''),
            Str::limit($noticeLabel ?: $this->noticeLabel, 80, ''),
        );

        $this->skipRender();

        return $preview;
    }

    public function cancel()
    {
        return redirect()->route('email.inbox');
    }

    private function mergeActionButtons(array $actionButtons, string $legacyLabel, string $legacyUrl): array
    {
        $buttons = [];
        foreach ($actionButtons as $button) {
            if (! is_array($button)) {
                continue;
            }

            $label = trim((string) ($button['label'] ?? ''));
            $url = trim((string) ($button['url'] ?? ''));
            if ($label !== '' || $url !== '') {
                $buttons[] = ['label' => $label, 'url' => $url];
            }
        }

        $legacyLabel = trim($legacyLabel);
        $legacyUrl = trim($legacyUrl);
        if ($buttons === [] && ($legacyLabel !== '' || $legacyUrl !== '')) {
            $buttons[] = ['label' => $legacyLabel, 'url' => $legacyUrl];
        }

        return array_slice($buttons, 0, 10);
    }

    private function validateActionButtonsForSend(array $actionButtons): bool
    {
        $hasErrors = false;
        foreach ($actionButtons as $index => $button) {
            $label = trim((string) ($button['label'] ?? ''));
            $url = trim((string) ($button['url'] ?? ''));

            if ($label === '' && $url === '') {
                continue;
            }

            if ($label === '' || $url === '') {
                $this->addError("actionButtons.$index.".($label === '' ? 'label' : 'url'), 'Completa el texto y el enlace de este botón.');
                $hasErrors = true;
                continue;
            }

            if (! $this->isSafeActionUrl($url)) {
                $this->addError("actionButtons.$index.url", 'El enlace debe comenzar con http:// o https://.');
                $hasErrors = true;
            }
        }

        return ! $hasErrors;
    }

    private function storeNewAttachments(): array
    {
        $stored = [];

        try {
            foreach ($this->attachments as $file) {
                $originalName = basename(str_replace('\\', '/', $file->getClientOriginalName()));
                $extension = strtolower($file->getClientOriginalExtension());
                $path = $file->storeAs('email-attachments', Str::uuid().($extension !== '' ? '.'.$extension : ''), 'local');
                if (! $path) {
                    throw new \RuntimeException('No se pudo guardar el archivo adjunto.');
                }

                $stored[] = [
                    'name' => $originalName,
                    'path' => $path,
                    'mime' => $file->getMimeType(),
                    'size' => (int) $file->getSize(),
                ];
            }
        } catch (\Throwable $exception) {
            $paths = array_column($stored, 'path');
            if ($paths !== []) {
                Storage::disk('local')->delete($paths);
            }
            throw $exception;
        }

        return $stored;
    }

    private function currentDraft(): ?EmailDraft
    {
        return $this->draftId
            ? EmailDraft::query()->where('user_id', auth()->id())->find($this->draftId)
            : null;
    }

    private function deleteCurrentDraftRecord(): void
    {
        $this->currentDraft()?->delete();
    }

    private function renderEmailBody(string $emailStyle, string $subject, string $greeting, string $message, array $attachments, array $actionButtons, bool $isPreview, string $headerTagline = '', string $noticeLabel = ''): string
    {
        if (! in_array($emailStyle, ['branded', 'plain'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'emailStyle' => 'Selecciona un estilo de correo válido.',
            ]);
        }

        $safeMessage = app(EmailHtmlSanitizer::class)->sanitize($message);

        if ($emailStyle === 'plain') {
            return view('emails.composed-message-plain', [
                'message' => $safeMessage,
            ])->render();
        }

        $safeActionButtons = [];
        foreach ($actionButtons as $button) {
            if (! is_array($button)) {
                continue;
            }

            $label = Str::limit(trim((string) ($button['label'] ?? '')), 80, '');
            $url = trim((string) ($button['url'] ?? ''));
            $safeUrl = $this->isSafeActionUrl($url) ? Str::limit($url, 2048, '') : '';
            if ($label !== '' || $safeUrl !== '') {
                $safeActionButtons[] = ['label' => $label, 'url' => $safeUrl];
            }
        }

        if ($isPreview && $safeActionButtons === []) {
            $safeActionButtons[] = ['label' => '', 'url' => ''];
        }

        return view('emails.composed-message', [
            'brandName' => config('mail.from.name') ?: 'Conversa OS',
            'senderName' => auth()->user()?->name ?: (config('mail.from.name') ?: 'Equipo de mensajería'),
            'senderAddress' => config('mail.from.address'),
            'subject' => $subject !== '' ? $subject : 'Sin asunto',
            'greeting' => $greeting !== '' ? $greeting : 'Estimado/a,',
            'message' => $safeMessage,
            'attachments' => $attachments,
            'actionButtons' => $safeActionButtons,
            'actionLabel' => $safeActionButtons[0]['label'] ?? '',
            'actionUrl' => $safeActionButtons[0]['url'] ?? '',
            'headerTagline' => $headerTagline !== '' ? $headerTagline : $this->headerTagline,
            'noticeLabel' => $noticeLabel !== '' ? $noticeLabel : $this->noticeLabel,
            'isPreview' => $isPreview,
        ])->render();
    }

    private function previewAttachments(): array
    {
        $saved = array_map(static fn (array $attachment): array => [
            'name' => basename(str_replace('\\', '/', (string) ($attachment['name'] ?? 'Archivo adjunto'))),
            'size' => (int) ($attachment['size'] ?? 0),
        ], $this->savedAttachments);

        $uploaded = array_map(static fn ($file): array => [
            'name' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
            'size' => (int) $file->getSize(),
        ], $this->attachments);

        return array_merge($saved, $uploaded);
    }

    private function isSafeActionUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true);
    }

    public function render()
    {
        return view('livewire.email-test', [
            'previewHtml' => $this->renderEmailBody(
                $this->emailStyle,
                $this->subject,
                $this->greeting,
                $this->message,
                $this->previewAttachments(),
                $this->mergeActionButtons($this->actionButtons, $this->actionLabel, $this->actionUrl),
                true,
            ),
            'drafts' => EmailDraft::query()
                ->where('user_id', auth()->id())
                ->latest('updated_at')
                ->get(),
            'emailStyle' => $this->emailStyle,
        ]);
    }
}
