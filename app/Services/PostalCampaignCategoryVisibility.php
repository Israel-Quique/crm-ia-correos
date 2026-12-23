<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use JsonException;
use UnexpectedValueException;

class PostalCampaignCategoryVisibility
{
    public const CHANNELS = ['whatsapp', 'sms', 'email'];

    public const SCOPES = ['nacional', 'internacional'];

    private const SETTING_KEY = 'postal_campaign_visible_categories';

    private const CATEGORIES = [
        'nacional' => [
            'Recibido Origen',
            'En Camino',
            'Recibido Destino',
            'Ventanilla para recojo',
            'Cartero',
            'Entregado',
            'Cancelado',
            'Sin clasificación confiable',
            'Sin evento',
            'Otros',
        ],
        'internacional' => [
            'Llegada a Bolivia',
            'Salida de Bolivia',
            'Aduana',
            'Distribución nacional',
            'Última milla',
            'Ventanilla para recojo',
            'Cartero',
            'Entregado',
            'Importación detenida',
            'Recibido Origen',
            'En Camino',
            'Sin evento',
            'Otros',
        ],
    ];

    public function categoriesForScope(string $scope): array
    {
        if (! isset(self::CATEGORIES[$scope])) {
            throw new InvalidArgumentException("Unsupported postal scope [{$scope}].");
        }

        return self::CATEGORIES[$scope];
    }

    public function settings(): array
    {
        $settings = $this->defaultSettings();
        $stored = DB::table('app_settings')->where('key', self::SETTING_KEY)->value('value');

        if ($stored === null || $stored === '') {
            return $settings;
        }

        try {
            $storedSettings = json_decode($stored, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new UnexpectedValueException('Stored postal campaign category settings are invalid JSON.', 0, $exception);
        }

        if (! is_array($storedSettings)) {
            throw new UnexpectedValueException('Stored postal campaign category settings must be an object.');
        }

        foreach (self::CHANNELS as $channel) {
            foreach (self::SCOPES as $scope) {
                $selected = $storedSettings[$channel][$scope] ?? null;
                if (! is_array($selected)) {
                    continue;
                }

                $settings[$channel][$scope] = array_values(array_intersect(
                    self::CATEGORIES[$scope],
                    array_filter($selected, 'is_string'),
                ));
            }
        }

        return $settings;
    }

    public function visibleCategories(string $scope, string $channel): array
    {
        if (! in_array($channel, self::CHANNELS, true)) {
            throw new InvalidArgumentException("Unsupported campaign channel [{$channel}].");
        }
        $this->categoriesForScope($scope);

        return $this->settings()[$channel][$scope] ?? [];
    }

    public function save(array $settings): void
    {
        $normalized = [];
        foreach (self::CHANNELS as $channel) {
            foreach (self::SCOPES as $scope) {
                $selected = $settings[$channel][$scope] ?? [];
                $normalized[$channel][$scope] = array_values(array_filter(
                    self::CATEGORIES[$scope],
                    fn (string $category): bool => in_array($category, $selected, true),
                ));
            }
        }

        DB::table('app_settings')->updateOrInsert(
            ['key' => self::SETTING_KEY],
            [
                'value' => json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'updated_at' => now(),
            ],
        );
    }

    private function defaultSettings(): array
    {
        $national = array_values(array_diff(
            self::CATEGORIES['nacional'],
            ['Entregado', 'Sin evento', 'Otros'],
        ));
        $international = ['Ventanilla para recojo', 'Cartero'];
        $settings = [];

        foreach (self::CHANNELS as $channel) {
            $settings[$channel] = [
                'nacional' => $national,
                'internacional' => $international,
            ];
        }

        return $settings;
    }
}
