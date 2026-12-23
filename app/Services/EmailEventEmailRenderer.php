<?php

namespace App\Services;

class EmailEventEmailRenderer
{
    public function render(string $subject, string $body, bool $isPreview): string
    {
        return view('emails.composed-message', [
            'brandName' => 'Correos de Bolivia',
            'senderName' => 'SISTEMA DE RASTREO POSTAL',
            'senderAddress' => null,
            'subject' => $subject !== '' ? $subject : 'Actualización postal',
            'greeting' => '',
            'message' => app(EmailHtmlSanitizer::class)->sanitize($body),
            'attachments' => [],
            'actionButtons' => [],
            'actionLabel' => '',
            'actionUrl' => '',
            'headerTagline' => 'NOTIFICACIÓN POSTAL · MENSAJERÍA OFICIAL',
            'noticeLabel' => '',
            'isPreview' => $isPreview,
            'eventTemplate' => true,
        ])->render();
    }
}
