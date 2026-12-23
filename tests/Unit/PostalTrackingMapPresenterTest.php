<?php

namespace Tests\Unit;

use App\Models\PostalEvent;
use App\Models\PostalPackage;
use App\Services\PostalTrackingMapPresenter;
use Tests\TestCase;

class PostalTrackingMapPresenterTest extends TestCase
{
    public function test_national_map_uses_verified_origin_destination_and_event_cities(): void
    {
        $package = new PostalPackage([
            'scope' => 'nacional',
            'raw_payload' => [
                'origen' => 'SUCRE',
                'destino' => 'TRINIDAD',
            ],
        ]);
        $package->setAttribute('display_category', 'En Camino');
        $package->setRelation('events', collect([
            new PostalEvent([
                'event_name' => 'Paquete recibido en Sucre',
                'event_at' => now()->subDay(),
                'raw_payload' => ['detalle' => 'Paquete recibido en Sucre'],
            ]),
        ]));

        $route = (new PostalTrackingMapPresenter)->present($package);

        $this->assertSame('SUCRE', $route['origin']['city']);
        $this->assertSame('TRINIDAD', $route['destination']['city']);
        $this->assertSame('SUCRE', $route['stops'][0]['city']);
        $this->assertSame('visited', $route['stops'][0]['kind']);
        $this->assertFalse($route['delivered']);
    }

    public function test_international_map_reads_country_codes_and_office_stops(): void
    {
        $package = new PostalPackage([
            'scope' => 'internacional',
            'raw_payload' => [
                'origen' => ['codigo' => 'ES', 'nombre' => 'Spain'],
                'destino' => ['codigo' => 'BO', 'nombre' => 'Bolivia'],
            ],
        ]);
        $package->setAttribute('display_category', 'En Distribución');
        $package->setRelation('events', collect([
            new PostalEvent([
                'event_name' => 'Envío en oficina postal',
                'event_at' => now()->subDay(),
                'raw_payload' => [
                    'oficina' => 'BOSRZA - SANTA CRUZ DE LA SIERRA LC/AO-AVION',
                    'siguiente_oficina' => 'BOLPBA - LA PAZ LC/AO',
                ],
            ]),
            new PostalEvent([
                'event_name' => 'Envío recibido en oficina postal',
                'event_at' => now()->subHours(12),
                'raw_payload' => [
                    'oficina' => 'BOLPBA - LA PAZ LC/AO',
                    'siguiente_oficina' => 'BOCBBA - COCHABAMBA',
                ],
            ]),
            new PostalEvent([
                'event_name' => 'Envío clasificado',
                'event_at' => now()->subHours(6),
                'raw_payload' => [
                    'oficina' => 'BOLPBA - LA PAZ LC/AO',
                    'siguiente_oficina' => 'BOCBBA - COCHABAMBA',
                ],
            ]),
        ]));

        $route = (new PostalTrackingMapPresenter)->present($package);

        $this->assertSame('ES', $route['origin']['country_code']);
        $this->assertSame('BO', $route['destination']['country_code']);
        $this->assertSame('SANTA CRUZ DE LA SIERRA', $route['stops'][0]['city']);
        $this->assertSame('visited', $route['stops'][0]['kind']);
        $this->assertSame('LA PAZ', $route['stops'][1]['city']);
        $this->assertSame('visited', $route['stops'][1]['kind']);
        $this->assertSame('COCHABAMBA', $route['stops'][2]['city']);
        $this->assertSame('planned', $route['stops'][2]['kind']);
        $this->assertCount(3, $route['stops']);
    }

    public function test_map_does_not_invent_a_location_when_the_event_has_none(): void
    {
        $package = new PostalPackage([
            'scope' => 'nacional',
            'raw_payload' => ['destino' => null],
        ]);
        $package->setAttribute('display_category', 'En Camino');
        $package->setRelation('events', collect([
            new PostalEvent([
                'event_name' => 'El paquete sigue en tránsito.',
                'event_at' => now()->subDay(),
                'raw_payload' => ['evento_id' => 168],
            ]),
        ]));

        $route = (new PostalTrackingMapPresenter)->present($package);

        $this->assertNull($route['origin']);
        $this->assertNull($route['destination']);
        $this->assertSame([], $route['stops']);
    }

    public function test_national_departments_map_to_their_postal_capital(): void
    {
        $package = new PostalPackage([
            'scope' => 'nacional',
            'raw_payload' => [
                'origen' => 'CHUQUISACA',
                'destino' => 'PANDO',
            ],
        ]);
        $package->setRelation('events', collect());

        $route = (new PostalTrackingMapPresenter)->present($package);

        $this->assertSame('SUCRE', $route['origin']['city']);
        $this->assertSame('COBIJA', $route['destination']['city']);
    }
}
