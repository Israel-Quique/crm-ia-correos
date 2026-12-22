<?php

namespace App\Jobs;

use App\Models\PostalCampaign;
use App\Models\PostalCampaignMessage;
use App\Models\EmailMessage;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppTestNumberRegistry;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendPostalCampaignMessages implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public function __construct(public int $campaignId)
    {
    }

    public function handle(WhatsAppCloudApiService $whatsapp, WhatsAppTestNumberRegistry $testNumbers): void
    {
        $campaign = PostalCampaign::find($this->campaignId);
        if (! $campaign) {
            return;
        }

        $messages = $campaign->messages()->where('status', 'pending')->orderBy('id')->get();
        $messageCount = $messages->count();
        $startedAt = microtime(true);
        $processedMessages = 0;

        foreach ($messages as $message) {
            if ($campaign->fresh()->status !== 'sending') {
                break;
            }

            if ($campaign->channel === 'whatsapp' && $campaign->test_mode && ! $testNumbers->contains((string) $message->phone)) {
                $this->markFailed($campaign, $message, 'El teléfono del paquete ya no está registrado en Números de prueba.');
                continue;
            }

            $recipientEmail = trim((string) $message->email);
            if ($campaign->channel === 'email' && ! filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                $error = $recipientEmail === ''
                    ? 'No se envió: el destinatario no tiene una dirección de correo electrónico registrada.'
                    : 'No se envió: la dirección "'.$recipientEmail.'" no es válida.';
                $this->markFailed($campaign, $message, $error);
                continue;
            }

            $claimed = DB::transaction(function () use ($campaign, $message): int {
                $lockedCampaign = PostalCampaign::query()
                    ->whereKey($campaign->id)
                    ->lockForUpdate()
                    ->first();

                if (! $lockedCampaign || $lockedCampaign->status !== 'sending') {
                    return 0;
                }

                return PostalCampaignMessage::query()
                    ->whereKey($message->id)
                    ->where('status', 'pending')
                    ->update(['status' => 'sending', 'updated_at' => now()]);
            });

            if ($claimed !== 1) {
                if ($campaign->fresh()->status !== 'sending') {
                    break;
                }
                continue;
            }

            try {
                $freshMessage = $message->fresh();
                if ($campaign->channel === 'email') {
                    $subject = trim(preg_replace(
                        '/[\r\n\x00-\x1F\x7F]+/',
                        ' ',
                        strip_tags($freshMessage->email_subject ?: $campaign->email_subject ?: $campaign->name),
                    ) ?? '');
                    $subject = $subject !== '' ? $subject : 'Actualización postal';
                    $emailEventTemplate = (bool) ($campaign->filters['email_event_template'] ?? false);
                    $emailBody = $freshMessage->message;
                    $send = function ($mail) use ($freshMessage, $subject, $emailEventTemplate, $emailBody): void {
                        $mail->to($freshMessage->email)->subject($subject);
                        if ($emailEventTemplate) {
                            $embeddedImages = [
                                'cid:email-logo-header' => $mail->embed(public_path('email-assets/email-logo-header.png')),
                                'cid:email-logo-footer' => $mail->embed(public_path('email-assets/email-logo-footer.png')),
                                'cid:email-header-diagonal' => $mail->embed(public_path('email-assets/email-header-diagonal.png')),
                                'cid:email-footer-wave' => $mail->embed(public_path('email-assets/email-footer-wave.png')),
                            ];
                            $mail->getSymfonyMessage()->html(str_replace(
                                array_keys($embeddedImages),
                                array_values($embeddedImages),
                                $emailBody,
                            ));
                        }
                    };
                    if ($freshMessage->body_format === 'html') {
                        Mail::html($emailBody, $send);
                    } else {
                        Mail::raw($freshMessage->message, $send);
                    }
                    $freshMessage->update(['status' => 'sent', 'sent_at' => now(), 'provider_message_id' => 'smtp-'.str()->uuid()]);
                    EmailMessage::create([
                        'direction' => 'sent',
                        'sender' => config('mail.from.address'),
                        'recipient' => $freshMessage->email,
                        'subject' => $subject,
                        'body' => $emailBody,
                        'body_format' => $freshMessage->body_format,
                        'status' => 'sent',
                        'sent_at' => now(),
                    ]);
                    $campaign->increment('sent');
                    $campaign->decrement('pending');
                } else {
                    $whatsapp->sendCampaignMessage($freshMessage);
                }
            } catch (Throwable $exception) {
                report($exception);
                $this->markFailed($campaign, $message, $exception->getMessage());
            }

            $processedMessages++;
            if ($processedMessages < $messageCount) {
                $nextSendAt = $startedAt + ($campaign->interval_seconds * $processedMessages / $messageCount);
                $sleepMicroseconds = (int) (($nextSendAt - microtime(true)) * 1_000_000);
                if ($sleepMicroseconds > 0) {
                    usleep($sleepMicroseconds);
                }
            }
        }

        $this->finishCampaign($campaign);
    }

    public function failed(?Throwable $exception): void
    {
        $campaign = PostalCampaign::find($this->campaignId);
        if (! $campaign) {
            return;
        }

        $error = $exception?->getMessage() ?: 'No se pudo completar el envío de la campaña.';
        $stuckMessages = $campaign->messages()->whereIn('status', ['pending', 'sending'])->get();
        foreach ($stuckMessages as $message) {
            $this->markFailed($campaign, $message, $error);
        }

        $this->finishCampaign($campaign);
    }

    private function markFailed(PostalCampaign $campaign, PostalCampaignMessage $message, string $error): void
    {
        $updated = $campaign->messages()
            ->whereKey($message->id)
            ->whereIn('status', ['pending', 'sending'])
            ->whereHas('campaign', fn ($query) => $query->where('status', 'sending'))
            ->update([
                'status' => 'failed',
                'error_message' => $error,
                'updated_at' => now(),
            ]);

        if ($updated === 1) {
            $campaign->increment('failed');
            $campaign->decrement('pending');
            if ($campaign->channel === 'email') {
                EmailMessage::create([
                    'direction' => 'sent',
                    'sender' => config('mail.from.address'),
                    'recipient' => $message->email,
                    'subject' => trim(preg_replace(
                        '/[\r\n\x00-\x1F\x7F]+/',
                        ' ',
                        strip_tags($message->email_subject ?: $campaign->email_subject ?: $campaign->name),
                    ) ?? '') ?: 'Actualización postal',
                    'body' => $message->message,
                    'body_format' => $message->body_format,
                    'status' => 'failed',
                    'error_message' => $error,
                    'sent_at' => now(),
                ]);
            }
        }
    }

    private function finishCampaign(PostalCampaign $campaign): void
    {
        $campaign->refresh();
        if ($campaign->pending === 0 && $campaign->status === 'sending') {
            $campaign->update([
                'status' => $campaign->failed > 0 ? 'failed' : 'sent',
            ]);
        }
    }
}
