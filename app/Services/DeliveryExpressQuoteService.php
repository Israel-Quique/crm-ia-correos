<?php

namespace App\Services;

use App\Models\DeliveryExpressRate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DeliveryExpressQuoteService
{
    private const INCLUDED_WEIGHT_KG = 3.0;
    private const EXTRA_KILO_FEE = 10.0;
    private const DESTINATION_PAYMENT_FEE = 2.5;

    public function quote(float $weight, string $destination, ?string $mode = null, ?string $origin = null): array
    {
        if ($weight <= 0 || $weight > 5) {
            throw new RuntimeException('Delivery Express solo admite paquetes de hasta 5 kg.');
        }

        $rates = $this->rates();
        $baseWeight = min($weight, self::INCLUDED_WEIGHT_KG);
        $rate = collect($rates)->first(function ($item) use ($baseWeight, $destination, $mode, $origin) {
            $min = (float) ($item['min_weight_kg'] ?? $item['peso_minimo'] ?? 0);
            $max = (float) ($item['max_weight_kg'] ?? $item['peso_maximo'] ?? 999999);
            $source = str_replace(
                '_',
                ' ',
                mb_strtolower((string) data_get($item, 'origen.nombre_origen', $item['origen'] ?? ''), 'UTF-8'),
            );
            $target = mb_strtolower((string) data_get($item, 'destino.nombre_destino', $item['destino'] ?? ''), 'UTF-8');
            $service = mb_strtolower((string) data_get($item, 'servicio_extra.nombre', $item['servicio_extra'] ?? ''), 'UTF-8');
            $originName = str_replace('_', ' ', preg_replace('/^nacional_/', '', $origin ?? ''));
            $destinationName = str_replace('_', ' ', preg_replace('/^nacional_/', '', $destination));
            $text = mb_strtolower((string) json_encode($item, JSON_UNESCAPED_UNICODE), 'UTF-8');
            return $baseWeight >= $min && $baseWeight <= $max
                && (!$origin || str_contains($source, mb_strtolower($originName, 'UTF-8')) || str_contains($text, str_replace('_', ' ', $origin)))
                && (!$destination || str_contains($target, $destinationName) || str_contains($text, str_replace('_', ' ', $destination)))
                && (!$mode || str_contains($service, mb_strtolower(str_replace('_', ' ', $mode))));
        });
        if (!$rate) throw new RuntimeException('No hay una tarifa activa para esos datos.');

        // Delivery Express entrega el precio del paquete en peso1. Los campos
        // peso2, peso3 y peso_extra no participan en esta cotización.
        $price = $rate['peso1'] ?? null;
        if (!is_numeric($price)) throw new RuntimeException('La tarifa no contiene un precio válido.');
        $extraKilos = max(0, (int) ceil($weight - self::INCLUDED_WEIGHT_KG));
        $price = (float) $price
            + ($extraKilos * self::EXTRA_KILO_FEE)
            + self::DESTINATION_PAYMENT_FEE;
        return ['service' => 'Delivery Express', 'price' => (float) $price,
            'base_price' => (float) ($rate['peso1'] ?? 0),
            'included_weight_kg' => self::INCLUDED_WEIGHT_KG,
            'extra_kilos' => $extraKilos,
            'extra_kilo_fee' => $extraKilos * self::EXTRA_KILO_FEE,
            'destination_payment_fee' => self::DESTINATION_PAYMENT_FEE,
            'currency' => $rate['currency'] ?? $rate['moneda'] ?? 'BOB', 'rate' => $rate];
    }

    public function rates(): array
    {
        try {
            $url = trim((string) config('services.delivery_express.url'));
            if ($url === '') {
                throw new RuntimeException('Falta configurar DELIVERY_EXPRESS_TARIFF_API_URL en .env.');
            }

            $response = Http::timeout((int) config('services.delivery_express.timeout', 15))
            ->acceptJson()
            ->withOptions(['verify' => (bool) config('services.delivery_express.verify_ssl', false)])
            ->withToken((string) config('services.delivery_express.token'))
            ->get($url);

        if ($response->failed()) {
            throw new RuntimeException('El tarifario de Delivery Express no respondió.');
        }

        $payload = $response->json();
        $rates = $this->extractRates($payload);
        if ($rates === []) throw new RuntimeException('El tarifario devolvió un formato inválido o sin tarifas.');

            $this->syncRates($rates);
            return $rates;
        } catch (\Throwable $exception) {
            $cached = DeliveryExpressRate::query()->orderBy('id')->get()->map(fn (DeliveryExpressRate $rate) => $rate->payload)->all();
            if ($cached !== []) {
                Log::warning('API de Delivery Express no disponible; usando tarifario local.', ['error' => $exception->getMessage(), 'rates' => count($cached)]);
                return $cached;
            }
            throw $exception;
        }
    }

    private function syncRates(array $rates): void
    {
        $now = now(); $keys = [];
        DB::transaction(function () use ($rates, $now, &$keys): void {
            foreach ($rates as $rate) {
                $key = hash('sha256', json_encode($rate, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); $keys[] = $key;
                DeliveryExpressRate::updateOrCreate(['rate_key' => $key], [
                    'origin' => (string) data_get($rate, 'origen.nombre_origen', $rate['origen'] ?? ''),
                    'destination' => (string) data_get($rate, 'destino.nombre_destino', $rate['destino'] ?? ''),
                    'service_mode' => (string) data_get($rate, 'servicio_extra.nombre', $rate['servicio_extra'] ?? ''),
                    'min_weight_kg' => $rate['min_weight_kg'] ?? $rate['peso_minimo'] ?? null,
                    'max_weight_kg' => $rate['max_weight_kg'] ?? $rate['peso_maximo'] ?? null,
                    'base_price' => is_numeric($rate['peso1'] ?? null) ? $rate['peso1'] : null,
                    'currency' => $rate['currency'] ?? $rate['moneda'] ?? 'BOB', 'payload' => $rate, 'synced_at' => $now,
                ]);
            }
            DeliveryExpressRate::whereNotIn('rate_key', $keys)->delete();
        });
    }

    private function extractRates(mixed $payload): array
    {
        if (!is_array($payload)) return [];
        if (isset($payload['peso1'])) return [$payload];
        $result = [];
        foreach ($payload as $value) {
            if (is_array($value)) $result = [...$result, ...$this->extractRates($value)];
        }
        return $result;
    }
}
