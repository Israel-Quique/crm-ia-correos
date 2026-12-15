<?php

namespace App\Services;

use App\Models\WhatsAppMessage;
use App\Models\PostalCampaignMessage;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use App\Services\WhatsAppTestNumberRegistry;

class WhatsAppCloudApiService
{
    public function listMessageTemplates(): array
    {
        $this->ensureConfigured();

        $businessAccountId = (string) config('services.whatsapp.business_account_id');
        if ($businessAccountId === '') {
            throw new RuntimeException('WhatsApp Cloud API no está configurada: falta business_account_id.');
        }

        $templates = [];
        $url = $this->graphApiUrl($this->apiVersion()."/{$businessAccountId}/message_templates");
        $query = [
            'limit' => 250,
            'fields' => 'id,name,language,status,category,components,quality_score,previous_quality_score',
        ];

        do {
            $response = $this->authenticatedClient()->get($url, $query)->throw();
            $templates = array_merge($templates, $response->json('data', []));
            $next = $response->json('paging.next');
            $url = is_string($next) && $next !== '' ? $next : null;
            $query = [];
        } while ($url !== null);

        return $templates;
    }

    public function uploadTemplateMedia(string $path, string $mimeType, ?string $fileName = null): string
    {
        $appId = trim((string) config('services.whatsapp.app_id'));
        $accessToken = trim((string) config('services.whatsapp.access_token'));
        $missingConfiguration = [];
        if ($appId === '') {
            $missingConfiguration[] = 'WHATSAPP_APP_ID';
        }
        if ($accessToken === '') {
            $missingConfiguration[] = 'WHATSAPP_ACCESS_TOKEN';
        }
        if ($missingConfiguration !== []) {
            throw new RuntimeException(
                'Falta configurar '.implode(' y ', $missingConfiguration).' en .env para cargar imágenes de plantillas.',
            );
        }
        if (! is_file($path)) {
            throw new RuntimeException('No se encontró la imagen seleccionada para la plantilla.');
        }

        $mimeType = strtolower(trim($mimeType));
        if (! in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
            throw new RuntimeException('Meta solo acepta imágenes JPG o PNG para el encabezado de la plantilla.');
        }

        $fileLength = filesize($path);
        if ($fileLength === false || $fileLength === 0 || $fileLength > 5 * 1024 * 1024) {
            throw new RuntimeException('La imagen está vacía o supera el límite de 5 MB.');
        }

        $actualMimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($actualMimeType !== $mimeType) {
            throw new RuntimeException('El formato real de la imagen no coincide con el tipo de archivo seleccionado.');
        }

        $fileName = basename($fileName ?: $path);
        $apiVersion = $this->apiVersion();
        $sessionResponse = $this->authenticatedClient()->post(
            $this->graphApiUrl("{$apiVersion}/{$appId}/uploads"),
            [
                'file_name' => $fileName,
                'file_length' => $fileLength,
                'file_type' => $mimeType,
            ],
        );
        if ($sessionResponse->failed()) {
            throw new RuntimeException((string) data_get(
                $sessionResponse->json(),
                'error.message',
                'Meta no pudo iniciar la carga de la imagen.',
            ));
        }

        $uploadId = data_get($sessionResponse->json(), 'id');
        if (
            ! is_string($uploadId)
            || trim($uploadId) === ''
            || strlen($uploadId) > 4096
            || preg_match('/[\x00-\x20\x7f]/', $uploadId)
            || str_contains($uploadId, '#')
        ) {
            throw new RuntimeException('Meta devolvió un identificador de carga inválido.');
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            throw new RuntimeException('No se pudo leer la imagen seleccionada.');
        }

        $uploadResponse = $this->authenticatedClient()
            ->withHeaders(['file_offset' => '0'])
            ->withBody($contents, $mimeType)
            ->post($this->graphApiUrl("{$apiVersion}/{$uploadId}"));
        if ($uploadResponse->failed()) {
            $errorResponse = $uploadResponse->json();
            $metaMessage = (string) data_get($errorResponse, 'error.message', data_get($errorResponse, 'message', ''));
            if ($metaMessage === '' && is_string(data_get($errorResponse, 'error'))) {
                $metaMessage = (string) data_get($errorResponse, 'error');
            }
            $metaCode = data_get($errorResponse, 'error.code');
            $metaSubcode = data_get($errorResponse, 'error.error_subcode');
            $metaType = data_get($errorResponse, 'error.type');
            $safeMessage = preg_replace('/sessionId=[^\s]+/', 'sessionId=[redacted]', $metaMessage) ?? '';
            $safeMessage = preg_replace('/\bmac=[^\s]+/', 'mac=[redacted]', $safeMessage) ?? '';
            if ($accessToken !== '') {
                $safeMessage = str_replace($accessToken, '[redacted]', $safeMessage);
            }
            Log::error('Meta rechazó el contenido de la imagen de la plantilla.', [
                'status' => $uploadResponse->status(),
                'code' => $metaCode,
                'subcode' => $metaSubcode,
                'type' => $metaType,
                'message' => $safeMessage,
                'content_type' => $uploadResponse->header('Content-Type'),
            ]);

            if (str_starts_with($metaMessage, 'HMAC check failed')) {
                throw new RuntimeException(
                    'Meta rechazó la firma de la sesión de carga de la imagen. Se recibió una respuesta HMAC inválida.',
                );
            }

            $details = collect([
                $safeMessage,
                $metaCode !== null ? 'código '.$metaCode : null,
                $metaSubcode !== null ? 'subcódigo '.$metaSubcode : null,
            ])->filter()->implode(', ');

            throw new RuntimeException(
                $details !== ''
                    ? 'Meta no pudo recibir la imagen (HTTP '.$uploadResponse->status().'): '.$details.'.'
                    : 'Meta no pudo recibir la imagen (HTTP '.$uploadResponse->status().').',
            );
        }

        $handle = (string) data_get($uploadResponse->json(), 'h', data_get($uploadResponse->json(), 'handle', ''));
        if ($handle === '') {
            throw new RuntimeException('Meta no devolvió la referencia de la imagen cargada.');
        }

        return $handle;
    }

    public function createMessageTemplate(
        string $name,
        string $language,
        string $category,
        string $body,
        ?string $headerValue = null,
        ?string $footer = null,
        string $mediaType = 'NONE',
    ): array {
        $businessAccountId = trim((string) config('services.whatsapp.business_account_id'));
        $accessToken = trim((string) config('services.whatsapp.access_token'));
        if ($businessAccountId === '' || $accessToken === '') {
            throw new RuntimeException('WhatsApp Cloud API no está configurada: falta business_account_id o access_token.');
        }

        $mediaType = strtoupper(trim($mediaType));
        $headerValue = trim((string) $headerValue);
        $components = [];
        if ($mediaType === 'IMAGE') {
            if ($headerValue === '') {
                throw new RuntimeException('Meta requiere una imagen cargada para el encabezado de esta plantilla.');
            }
            $components[] = [
                'type' => 'HEADER',
                'format' => 'IMAGE',
                'example' => ['header_handle' => [$headerValue]],
            ];
        } elseif ($mediaType === 'NONE') {
            if ($headerValue !== '') {
                $components[] = [
                    'type' => 'HEADER',
                    'format' => 'TEXT',
                    'text' => $headerValue,
                ];
            }
        } else {
            throw new RuntimeException('El tipo de contenido multimedia seleccionado no es compatible.');
        }

        $components[] = ['type' => 'BODY', 'text' => $body];
        if (trim((string) $footer) !== '') {
            $components[] = ['type' => 'FOOTER', 'text' => trim((string) $footer)];
        }

        $response = $this->authenticatedClient()->post(
            $this->graphApiUrl($this->apiVersion()."/{$businessAccountId}/message_templates"),
            [
                'name' => $name,
                'language' => $language,
                'category' => $category,
                'components' => $components,
            ],
        );
        if ($response->failed()) {
            throw new RuntimeException((string) data_get(
                $response->json(),
                'error.message',
                'Meta rechazó la creación de la plantilla.',
            ));
        }

        $result = $response->json();
        if (! is_array($result)) {
            throw new RuntimeException('Meta devolvió una respuesta inválida al crear la plantilla.');
        }

        return $result;
    }

    public function downloadInboundImage(string $mediaId, string $messageId, string $mediaType = 'image'): array
    {
        $token = (string) config('services.whatsapp.access_token');
        if ($token === '') {
            throw new RuntimeException('WhatsApp Cloud API no está configurada: falta access_token.');
        }

        $apiVersion = (string) config('services.whatsapp.api_version');
        $metadata = $this->authenticatedClient()
            ->get($this->graphApiUrl("{$apiVersion}/{$mediaId}"))
            ->throw()
            ->json();
        $url = (string) data_get($metadata, 'url', '');
        $mimeType = strtolower((string) data_get($metadata, 'mime_type', ''));

        $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/webp', 'video/mp4', 'video/3gpp', 'audio/ogg', 'audio/mpeg', 'audio/mp4', 'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'];
        if (! $this->isTrustedMediaUrl($url) || ! in_array($mimeType, $allowedMimeTypes, true)) {
            throw new RuntimeException('WhatsApp devolvió una URL o formato de imagen no permitido.');
        }

        $mediaResponse = $this->authenticatedClient()
            ->accept($mimeType)
            ->withOptions(['allow_redirects' => false])
            ->get($url)
            ->throw();
        $contents = $mediaResponse->body();
        $maxBytes = (str_starts_with($mimeType, 'video/') || str_starts_with($mimeType, 'audio/')) ? 16 * 1024 * 1024 : 100 * 1024 * 1024;
        if ($contents === '' || strlen($contents) > $maxBytes) {
            throw new RuntimeException('La imagen de WhatsApp está vacía o supera el límite de 10 MB.');
        }
        if ((new \finfo(FILEINFO_MIME_TYPE))->buffer($contents) !== $mimeType) {
            throw new RuntimeException('El contenido descargado no coincide con el tipo de imagen informado por WhatsApp.');
        }

        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/3gpp' => '3gp',
            'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a',
            'application/pdf' => 'pdf', 'application/msword' => 'doc', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'text/plain' => 'txt',
        };
        $path = 'whatsapp-media/'.hash('sha256', $messageId).'.'.$extension;
        if (! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('No se pudo guardar la imagen recibida de WhatsApp.');
        }

        return ['path' => $path, 'mime_type' => $mimeType, 'media_type' => $mediaType];
    }

    public function sendText(
        string $to,
        string $text,
        ?bool $testMode = null,
        ?string $testRecipient = null,
        ?string $contextMessageId = null,
    ): array
    {
        $this->ensureConfigured();
        $to = preg_replace('/[^0-9]/', '', $to) ?? '';
        if ($to === '') throw new RuntimeException('El número de WhatsApp está vacío o no es válido.');
        $to = $this->resolveRecipient($to, $testMode, $testRecipient);

        $payload = [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => $to,
            'type' => 'text',
            'text' => ['preview_url' => false, 'body' => $text],
        ];
        if ($contextMessageId !== null) {
            $payload['context'] = ['message_id' => $contextMessageId];
        }

        $response = $this->client()->retry(3, 1000, throw: false)->post($this->endpoint(), $payload);

        if ($response->failed()) {
            Log::error('WhatsApp Cloud API rechazó el mensaje', ['status' => $response->status(), 'body' => $response->json()]);
            throw new RuntimeException((string) data_get($response->json(), 'error.message', 'No se pudo enviar el mensaje por WhatsApp.'));
        }

        return $response->json();
    }

    public function sendTemplate(string $to, string $name, string $language = 'es', ?bool $testMode = null, array $parameters = [], string $headerImageUrl = ''): array
    {
        $this->ensureConfigured();
        $to = $this->resolveRecipient(preg_replace('/[^0-9]/', '', $to) ?? '', $testMode);
        if ($to === '' || $name === '') {
            throw new RuntimeException('La plantilla o el nÃºmero de WhatsApp no son vÃ¡lidos.');
        }

        $template = ['name' => $name, 'language' => ['code' => $language]];
        if ($parameters !== []) {
            $template['components'] = [['type' => 'body', 'parameters' => array_map(fn (string $value): array => ['type' => 'text', 'text' => $value], $parameters)]];
        }
        if ($headerImageUrl !== '') {
            $template['components'] ??= [];
            $template['components'][] = ['type' => 'header', 'parameters' => [['type' => 'image', 'image' => ['link' => $headerImageUrl]]]];
        }
        $response = $this->client()->retry(3, 1000, throw: false)->post($this->endpoint(), [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => $template,
        ]);
        if ($response->failed()) {
            throw new RuntimeException((string) data_get($response->json(), 'error.message', 'No se pudo enviar la plantilla por WhatsApp.'));
        }
        return $response->json();
    }

    public function sendMedia(string $to, string $path, string $mimeType, bool $testMode = false, ?string $caption = null): array
    {
        $this->ensureConfigured(); $to = $this->resolveRecipient(preg_replace('/[^0-9]/', '', $to) ?? '', $testMode);
        if (! is_file($path)) throw new RuntimeException('No se encontró el archivo multimedia.');
        $media = $this->client()->attach('file', fopen($path, 'r'), basename($path), ['Content-Type' => $mimeType])->post($this->graphApiUrl($this->apiVersion().'/'.config('services.whatsapp.phone_number_id').'/media'), ['messaging_product' => 'whatsapp']);
        if ($media->failed()) throw new RuntimeException((string) data_get($media->json(), 'error.message', 'No se pudo cargar el archivo en WhatsApp.'));
        $type = str_starts_with($mimeType, 'image/') ? 'image' : (str_starts_with($mimeType, 'video/') ? 'video' : (str_starts_with($mimeType, 'audio/') ? 'audio' : 'document'));
        $body = ['messaging_product' => 'whatsapp', 'to' => $to, 'type' => $type, $type => ['id' => data_get($media->json(), 'id')]];
        if ($caption && in_array($type, ['image', 'video'], true)) $body[$type]['caption'] = $caption;
        $response = $this->client()->post($this->endpoint(), $body);
        if ($response->failed()) throw new RuntimeException((string) data_get($response->json(), 'error.message', 'No se pudo enviar el archivo por WhatsApp.'));
        return $response->json();
    }

    public function sendChatText(
        string $to,
        string $text,
        bool $testMode,
        WhatsAppTestNumberRegistry $testNumbers,
        ?string $contextMessageId = null,
    ): array {
        $to = preg_replace('/\D+/', '', $to) ?? '';
        if ($to === '') {
            throw new RuntimeException('El número de WhatsApp está vacío o no es válido.');
        }

        if (! $testMode || $testNumbers->contains($to)) {
            return ['response' => $this->sendText($to, $text, false, null, $contextMessageId), 'recipient' => $to];
        }

        $testRecipient = preg_replace(
            '/\D+/',
            '',
            (string) config('services.whatsapp.test_recipient', '64229403'),
        ) ?? '';
        if ($testRecipient === '') {
            throw new RuntimeException('No hay un número de prueba configurado para redirigir este mensaje.');
        }

        return [
            'response' => $this->sendText($testRecipient, $text, false, null, $contextMessageId),
            'recipient' => $testRecipient,
        ];
    }

    public function sendCampaignMessage(PostalCampaignMessage $message): array
    {
        $originalPhone = $message->phone;
        $campaign = $message->campaign;
        $campaignTemplate = (string) $campaign->template;
        if ($campaign->campaign_type === 'promocional') {
            if (! str_starts_with($campaignTemplate, 'meta:')) {
                throw new RuntimeException('La campaña promocional no tiene una plantilla de Meta válida; no se enviará como mensaje operativo.');
            }

            [$name, $language, $parameterCount, $headerImageEncoded] = array_pad(explode('|', substr($campaignTemplate, 5), 4), 4, '');
            if ((int) $parameterCount === 0) {
                $parameterCount = $this->messageTemplateParameterCount($name, $language);
            }
            $package = $message->package;
            // No eliminar valores vacíos: cada posición corresponde a {{1}},
            // {{2}}, etc. y Meta rechaza la plantilla si se desplazan.
            $values = [
                (string) ($package?->recipient ?: 'cliente'),
                (string) ($package?->tracking_number ?: 'sin guía'),
                (string) ($package?->current_event ?: 'actualizado'),
                now()->format('d/m/Y'),
                now()->format('H:i'),
            ];
            if ($campaign->promotion_snapshot) {
                $values[] = (string) data_get($campaign->promotion_snapshot, 'message_parameter', '');
            }
            $headerImageUrl = $headerImageEncoded !== '' ? (base64_decode($headerImageEncoded, true) ?: '') : '';
            $result = $this->sendTemplate((string) $message->phone, $name, $language, false, array_slice($values, 0, (int) $parameterCount), $headerImageUrl);
        } elseif ($campaign->campaign_type === 'operativa') {
            $result = $this->sendText((string) $message->phone, $message->message, false);
        } else {
            throw new RuntimeException('Tipo de campaña no reconocido; no se enviará el mensaje.');
        }
        $providerId = data_get($result, 'messages.0.id');
        $message->update(['status' => 'sent', 'provider_message_id' => $providerId, 'sent_at' => now(), 'error_message' => null, 'phone' => $originalPhone]);
        $campaign->increment('sent');
        $campaign->decrement('pending');
        return $result;
    }

    private function messageTemplateParameterCount(string $name, string $language): int
    {
        foreach ($this->listMessageTemplates() as $template) {
            if (($template['name'] ?? '') !== $name || ($template['language'] ?? '') !== $language) {
                continue;
            }
            foreach (($template['components'] ?? []) as $component) {
                if (($component['type'] ?? '') !== 'BODY') {
                    continue;
                }
                preg_match_all('/\{\{(\d+)\}\}/', (string) ($component['text'] ?? ''), $matches);
                return empty($matches[1]) ? 0 : max(array_map('intval', $matches[1]));
            }
        }
        return 0;
    }

    private function client(): PendingRequest
    {
        return $this->authenticatedClient()->acceptJson();
    }

    private function authenticatedClient(string $authScheme = 'Bearer'): PendingRequest
    {
        $client = Http::withHeaders([
            'Authorization' => $authScheme.' '.trim((string) config('services.whatsapp.access_token')),
        ])
            ->acceptJson()
            ->timeout((int) config('services.whatsapp.timeout', 20));
        $caBundle = config('services.whatsapp.ca_bundle');
        if (is_string($caBundle) && is_file($caBundle)) {
            $client = $client->withOptions(['verify' => $caBundle]);
        }
        return $client;
    }

    private function endpoint(): string
    {
        return $this->graphApiUrl($this->apiVersion().'/'.config('services.whatsapp.phone_number_id').'/messages');
    }

    private function graphApiUrl(string $path): string
    {
        $baseUrl = rtrim((string) config('services.whatsapp.graph_url'), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('WHATSAPP_GRAPH_API_URL no está configurada.');
        }

        return $baseUrl.'/'.ltrim($path, '/');
    }

    private function apiVersion(): string
    {
        return trim((string) config('services.whatsapp.api_version'), '/');
    }

    private function ensureConfigured(): void
    {
        foreach (['phone_number_id', 'access_token'] as $key) {
            if (! config('services.whatsapp.'.$key)) throw new RuntimeException('WhatsApp Cloud API no está configurada: falta '.$key.'.');
        }
    }

    private function resolveRecipient(string $to, ?bool $testMode = null, ?string $testRecipient = null): string
    {
        if ($testMode === false || ($testMode === null && !(bool) config('services.whatsapp.test_mode', true))) return $to;
        $test = preg_replace('/[^0-9]/', '', $testRecipient ?: (string) config('services.whatsapp.test_recipient', '64229403')) ?? '';
        if ($test === '') throw new RuntimeException('WHATSAPP_TEST_RECIPIENT no está configurado.');
        return $test;
    }

    private function isTrustedMediaUrl(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if (parse_url($url, PHP_URL_SCHEME) !== 'https' || $host === '') {
            return false;
        }

        foreach (['facebook.com', 'fbsbx.com', 'fbcdn.net'] as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }
}
