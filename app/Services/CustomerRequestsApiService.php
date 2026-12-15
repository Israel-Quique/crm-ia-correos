<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

class CustomerRequestsApiService
{
    public function isConfigured(): bool
    {
        return filled(config('services.customer_requests.url'))
            && filled(config('services.customer_requests.token'));
    }

    /**
     * @param  array<string, int|float|string>  $payload
     * @return array{code: string, price: string|null}
     */
    public function create(array $payload): array
    {
        if (! $this->isConfigured()) {
            throw new \InvalidArgumentException('La API de solicitudes de clientes no está configurada.');
        }

        $response = $this->request()
            ->post((string) config('services.customer_requests.url'), $payload);

        if (! $response->successful()) {
            $message = $response->json('message');
            $message = is_string($message) && trim($message) !== ''
                ? trim($message)
                : 'La API rechazó la solicitud.';

            throw new CustomerRequestsApiException(
                $response->status(),
                $response->serverError(),
                $message,
            );
        }

        $code = $response->json('solicitud.codigo_solicitud');
        if (! is_string($code) || trim($code) === '') {
            throw new UnexpectedValueException('La API respondió sin el código de solicitud esperado.');
        }

        $price = $response->json('solicitud.precio');

        return [
            'code' => trim($code),
            'price' => is_numeric($price) ? number_format((float) $price, 2, '.', '') : null,
        ];
    }

    private function request(): PendingRequest
    {
        return Http::acceptJson()
            ->asJson()
            ->withToken((string) config('services.customer_requests.token'))
            ->timeout((int) config('services.customer_requests.timeout', 30))
            ->withOptions([
                'verify' => (bool) config('services.customer_requests.verify_ssl', true),
            ]);
    }
}
