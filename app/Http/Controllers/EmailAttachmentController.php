<?php

namespace App\Http\Controllers;

use App\Models\EmailDraft;
use App\Models\EmailMessage;
use Illuminate\Support\Facades\Storage;

class EmailAttachmentController extends Controller
{
    private const INLINE_MIME_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'video/mp4',
        'video/webm',
        'video/quicktime',
        'video/x-msvideo',
        'video/x-matroska',
        'audio/mpeg',
        'audio/wav',
        'audio/ogg',
        'audio/mp4',
        'text/plain',
        'text/csv',
    ];

    public function show(EmailMessage $emailMessage, int $index)
    {
        $attachment = $this->findAttachment($emailMessage, $index);
        abort_unless(in_array($attachment['mime'], self::INLINE_MIME_TYPES, true), 404);

        return response()->file(Storage::disk('local')->path($attachment['path']), [
            'Content-Type' => $attachment['mime'],
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function download(EmailMessage $emailMessage, int $index)
    {
        $attachment = $this->findAttachment($emailMessage, $index);

        return Storage::disk('local')->download($attachment['path'], $attachment['name'], [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function showDraftImage(EmailDraft $draft, int $index)
    {
        abort_unless((int) $draft->user_id === (int) auth()->id(), 404);

        $attachment = data_get($draft->attachments, $index);
        abort_unless(
            is_array($attachment)
                && isset($attachment['path'], $attachment['mime'])
                && is_string($attachment['path'])
                && is_string($attachment['mime'])
                && str_starts_with($attachment['path'], 'email-attachments/')
                && in_array($attachment['mime'], ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)
                && Storage::disk('local')->exists($attachment['path']),
            404,
        );

        return response()->file(Storage::disk('local')->path($attachment['path']), [
            'Content-Type' => $attachment['mime'],
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function findAttachment(EmailMessage $emailMessage, int $index): array
    {
        $attachment = data_get($emailMessage->attachments, $index);
        abort_unless(
            is_array($attachment)
                && isset($attachment['name'], $attachment['path'], $attachment['mime'])
                && str_starts_with($attachment['path'], 'email-attachments/')
                && Storage::disk('local')->exists($attachment['path']),
            404,
        );

        return $attachment;
    }
}
