<?php

namespace App\Services;

use App\Models\PostalPackage;
use App\Models\PostalEvent;
use Illuminate\Support\Str;

class PostalTrackingMapPresenter
{
    private const CITY_ALIASES = [
        'SANTA CRUZ DE LA SIERRA' => ['SANTA CRUZ DE LA SIERRA', 'SANTA CRUZ'],
        'COCHABAMBA' => ['COCHABAMBA'],
        'IVIRGARZAMA' => ['COCHABAMBA IVIRGARZAMA', 'IVIRGARZAMA'],
        'LA PAZ' => ['LA PAZ'],
        'SUCRE' => ['SUCRE', 'CHUQUISACA'],
        'TRINIDAD' => ['TRINIDAD', 'BENI'],
        'ORURO' => ['ORURO'],
        'POTOSI' => ['POTOSI'],
        'TARIJA' => ['TARIJA'],
        'COBIJA' => ['COBIJA', 'PANDO'],
        'EL ALTO' => ['EL ALTO'],
        'BUENOS AIRES' => ['BUENOS AIRES'],
        'SAO PAULO' => ['SAO PAULO'],
        'SANTIAGO' => ['SANTIAGO'],
        'LIMA' => ['LIMA'],
        'MADRID' => ['MADRID'],
        'BARCELONA' => ['BARCELONA'],
        'NEW YORK' => ['NEW YORK', 'NEW YORK CITY'],
        'MIAMI' => ['MIAMI'],
        'LONDON' => ['LONDON'],
        'PARIS' => ['PARIS'],
        'TOKYO' => ['TOKYO'],
    ];

    public function present(PostalPackage $package): array
    {
        $national = $package->scope === 'nacional';
        $defaultCountry = $national ? 'BO' : null;
        $payload = $package->raw_payload ?? [];
        $origin = $this->location(data_get($payload, 'origen'), $defaultCountry);
        $destination = $this->location(data_get($payload, 'destino'), $defaultCountry)
            ?? $this->location($package->destination_branch, $defaultCountry);
        $stops = [];
        $stopIndexes = [];

        if ($package->relationLoaded('events')) {
            $events = $package->events
                ->filter(fn (PostalEvent $event): bool => $event->event_at !== null && $event->event_at->lte(now()))
                ->sortBy('event_at');

            foreach ($events as $event) {
                $raw = $event->raw_payload ?? [];
                $location = $this->eventLocation($raw, $event->event_name, $defaultCountry);
                if ($location) {
                    $this->addStop(
                        $stops,
                        $stopIndexes,
                        $location,
                        'visited',
                        $event->event_at->toIso8601String(),
                        $event->event_name,
                    );
                }

                $nextLocation = $this->location(
                    data_get($raw, 'siguiente_oficina') ?? data_get($raw, 'next_office'),
                    $defaultCountry,
                );
                if ($nextLocation) {
                    $this->addStop(
                        $stops,
                        $stopIndexes,
                        $nextLocation,
                        'planned',
                        $event->event_at->toIso8601String(),
                        'Siguiente oficina indicada por el evento',
                    );
                }
            }
        }

        $currentState = mb_strtolower((string) ($package->display_category ?? $package->current_event));
        $delivered = Str::contains($currentState, 'entregado');

        return [
            'scope' => $national ? 'nacional' : 'internacional',
            'origin' => $origin,
            'destination' => $destination,
            'stops' => $stops,
            'delivered' => $delivered,
        ];
    }

    private function addStop(
        array &$stops,
        array &$stopIndexes,
        array $location,
        string $kind,
        string $date,
        ?string $event,
    ): void {
        $key = $this->locationKey($location);
        if (isset($stopIndexes[$key])) {
            $index = $stopIndexes[$key];
            if ($kind === 'visited') {
                $stops[$index]['kind'] = 'visited';
                $stops[$index]['date'] = $date;
                $stops[$index]['event'] = $event;
            }

            return;
        }

        $stopIndexes[$key] = count($stops);
        $stops[] = [
            ...$location,
            'kind' => $kind,
            'date' => $date,
            'event' => $event,
        ];
    }

    private function locationKey(array $location): string
    {
        $countryCode = strtoupper((string) ($location['country_code'] ?? ''));
        $city = $this->normalize((string) ($location['city'] ?? ''));

        return $countryCode !== ''
            ? $countryCode.'|'.$city
            : '|'.$city.'|'.$this->normalize((string) ($location['label'] ?? ''));
    }

    private function eventLocation(array $raw, ?string $eventName, ?string $defaultCountry): ?array
    {
        foreach (['oficina', 'location', 'ubicacion', 'sucursal', 'branch', 'city', 'ciudad', 'departamento'] as $key) {
            $location = $this->location(data_get($raw, $key), $defaultCountry);
            if ($location) {
                return $location;
            }
        }

        foreach (['detalle', 'detail'] as $key) {
            $location = $this->location(data_get($raw, $key), $defaultCountry);
            if ($location) {
                return $location;
            }
        }

        return $this->location($eventName, $defaultCountry);
    }

    private function location(mixed $value, ?string $defaultCountry): ?array
    {
        if (is_array($value)) {
            $countryCode = strtoupper(trim((string) (
                $value['codigo'] ?? $value['country_code'] ?? $value['countryCode'] ?? $defaultCountry ?? ''
            )));
            $countryName = trim((string) ($value['nombre'] ?? $value['country_name'] ?? $value['name'] ?? ''));
            $cityValue = $value['ciudad']
                ?? $value['city']
                ?? $value['localidad']
                ?? $value['departamento']
                ?? $value['oficina']
                ?? $value['sucursal']
                ?? null;

            if ($cityValue !== null) {
                $place = $this->location($cityValue, $countryCode ?: $defaultCountry);
                if ($place) {
                    $place['country_name'] = $place['country_name'] ?: $countryName;

                    return $place;
                }
            }

            if ($countryCode !== '' || $countryName !== '') {
                return [
                    'country_code' => $countryCode ?: null,
                    'country_name' => $countryName ?: null,
                    'city' => null,
                    'label' => $countryName ?: $countryCode,
                ];
            }

            return null;
        }

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        $text = trim($value);
        $countryCode = $defaultCountry;
        if (preg_match('/^\s*([A-Z]{2})[A-Z0-9]{2,}\s*[-–]\s*(.+)$/i', $text, $matches)) {
            $countryCode = strtoupper($matches[1]);
            $text = $matches[2];
        }

        $text = preg_split('/\s+(?:LC|AO)\b|\/|-\s*AVION|\bAVION\b/i', $text)[0] ?? $text;
        $city = $this->findCity($text);
        if ($city) {
            return [
                'country_code' => $countryCode,
                'country_name' => null,
                'city' => $city,
                'label' => $city,
            ];
        }

        if ($countryCode && $countryCode !== 'BO') {
            return [
                'country_code' => $countryCode,
                'country_name' => null,
                'city' => null,
                'label' => trim($text) ?: $countryCode,
            ];
        }

        if ($countryCode === 'BO' && Str::contains($this->normalize($text), 'BOLIVIA')) {
            return [
                'country_code' => 'BO',
                'country_name' => 'Bolivia',
                'city' => null,
                'label' => 'Bolivia',
            ];
        }

        return null;
    }

    private function findCity(string $text): ?string
    {
        $normalized = ' '.$this->normalize($text).' ';
        $aliases = [];
        foreach (self::CITY_ALIASES as $city => $names) {
            foreach ($names as $name) {
                $aliases[$this->normalize($name)] = $city;
            }
        }
        uksort($aliases, fn (string $first, string $second): int => strlen($second) <=> strlen($first));

        foreach ($aliases as $alias => $city) {
            if (str_contains($normalized, ' '.$alias.' ')) {
                return $city;
            }
        }

        return null;
    }

    private function normalize(string $text): string
    {
        $text = Str::ascii(mb_strtoupper($text));
        $normalized = preg_replace('/[^A-Z0-9]+/', ' ', $text);

        return trim(preg_replace('/\s+/', ' ', $normalized) ?? $normalized);
    }
}
