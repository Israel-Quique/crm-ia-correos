<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PostalCampaign;
use App\Models\PostalCampaignMessage;
use App\Models\PostalClaim;
use App\Models\PostalEvent;
use App\Models\PostalPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    public function test_reports_are_separated_and_show_their_metrics(): void
    {
        $this->travelTo(now()->startOfDay()->addHours(12));
        $user = User::factory()->create(['name' => 'Usuaria de reportes']);
        $this->actingAs($user);

        $stalePackage = $this->createPackage([
            'tracking_number' => 'EE123456789BO',
            'destination_branch' => 'Santa Cruz',
            'current_event' => 'En tránsito',
            'updated_at_api' => now()->subDays(10),
            'last_synced_at' => now()->subHour(),
        ]);
        $freshPackage = $this->createPackage([
            'tracking_number' => 'EE987654321BO',
            'destination_branch' => 'La Paz',
            'current_event' => 'Recibido en oficina',
            'updated_at_api' => now()->subDay(),
            'last_synced_at' => now()->subHour(),
        ]);
        $pendingPackage = $this->createPackage([
            'tracking_number' => 'EE111222333BO',
            'destination_branch' => 'Cochabamba',
            'current_event' => 'En distribución',
            'updated_at_api' => now()->subDay(),
            'last_synced_at' => now()->subHour(),
        ]);

        PostalEvent::create([
            'postal_package_id' => $stalePackage->id,
            'source_event' => 'origin',
            'event_name' => 'Evento registrado antes del reclamo',
            'event_at' => now()->subDays(20),
        ]);
        PostalEvent::create([
            'postal_package_id' => $stalePackage->id,
            'source_event' => 'transit',
            'event_name' => 'Evento posterior al reclamo',
            'event_at' => now()->subDays(10),
        ]);

        $resolvedClaim = PostalClaim::create([
            'claim_number' => 'REC-REPORT-001',
            'customer_name' => 'Cliente vinculado',
            'customer_phone' => '5559000001',
            'tracking_number' => $stalePackage->tracking_number,
            'postal_package_id' => $stalePackage->id,
            'category' => 'delay',
            'priority' => 'normal',
            'status' => 'resolved',
            'description' => 'El envío demoró más de lo esperado.',
            'resolved_at' => now()->subDays(12),
        ]);
        $resolvedClaim->forceFill(['created_at' => now()->subDays(15)])->save();

        $unlinkedClaim = PostalClaim::create([
            'claim_number' => 'REC-REPORT-002',
            'customer_name' => 'Cliente sin guía',
            'category' => 'loss',
            'priority' => 'high',
            'status' => 'open',
            'description' => 'El paquete aún no aparece en el sistema.',
        ]);
        $unlinkedClaim->forceFill(['created_at' => now()->subDays(14)])->save();

        $campaign = PostalCampaign::create([
            'user_id' => $user->id,
            'name' => 'Aviso de actualización',
            'filters' => [],
            'template' => 'Tu envío tiene una actualización.',
            'status' => 'completed',
            'total' => 3,
        ]);
        foreach ([
            [$stalePackage, 'read'],
            [$freshPackage, 'failed'],
            [$pendingPackage, 'pending'],
        ] as [$package, $status]) {
            PostalCampaignMessage::create([
                'postal_campaign_id' => $campaign->id,
                'postal_package_id' => $package->id,
                'phone' => '5559000002',
                'message' => 'Aviso de campaña',
                'status' => $status,
                'sent_at' => $status === 'pending' ? null : now()->subDay(),
            ]);
        }

        AuditLog::create([
            'user_id' => $user->id,
            'action' => 'Campaña creada',
            'category' => 'campañas',
            'description' => 'Se creó la campaña Aviso de actualización.',
        ]);

        $from = now()->subDays(30)->toDateString();
        $to = now()->toDateString();

        $this->get(route('reports', [
            'from' => $from,
            'to' => $to,
            'stale_days' => 7,
        ]))
            ->assertOk()
            ->assertViewHas('overview', fn (array $overview): bool => $overview['claims']['total'] === 2
                && $overview['claims']['open'] === 1
                && $overview['claims']['topCategories']->sum('total') === 2
                && $overview['campaigns']['total'] === 3
                && $overview['campaigns']['failed'] === 1
                && $overview['campaigns']['read'] === 1
                && $overview['stagnation']['stale'] === 1
                && $overview['stagnation']['recent'] === 2
                && $overview['audit']['total'] === 1
                && $overview['audit']['byCategory']->first()->total === 1)
            ->assertSee('Estadísticas del periodo')
            ->assertSee('Motivos de reclamo')
            ->assertSee('¿Qué pasó con los avisos enviados?')
            ->assertSee('Envíos con y sin novedades')
            ->assertSee('Actividad registrada')
            ->assertDontSee('Resumen general')
            ->assertDontSee('Qué conviene revisar')
            ->assertSee(route('reports.claims'))
            ->assertSee(route('reports.campaigns'))
            ->assertSee(route('reports.stagnation'))
            ->assertSee(route('reports.audit'))
            ->assertDontSee('REC-REPORT-001');

        $this->get(route('reports.claims', [
            'from' => $from,
            'to' => $to,
        ]))
            ->assertOk()
            ->assertViewHas('claimsReport', fn (array $report): bool => $report['total'] === 2
                && $report['open'] === 1
                && $report['resolved'] === 1
                && $report['linked'] === 1
            && $report['byStatus']->sum('total') === 2
                && $report['averageResolutionHours'] === 72.0)
        ->assertSee('¿En qué estado están los reclamos?')
        ->assertSee('Motivos más frecuentes')
        ->assertSee('Sucursales con más reclamos')
            ->assertSee('REC-REPORT-001')
            ->assertSee('50.0%')
            ->assertSee('72.0')
            ->assertSee('Evento registrado antes del reclamo')
            ->assertDontSee('Evento posterior al reclamo')
            ->assertDontSee('Aviso de actualización')
            ->assertDontSee('Campaña creada')
            ->assertSee(route('reports.claims.pdf', ['from' => $from, 'to' => $to]));

        $this->get(route('reports.campaigns', [
            'from' => $from,
            'to' => $to,
        ]))
            ->assertOk()
            ->assertViewHas('campaignReport', fn (array $report): bool => $report['total'] === 3
                && $report['delivered'] === 1
                && $report['read'] === 1
                && $report['failed'] === 1
                && $report['pending'] === 1
                && $report['campaigns'][0]['deliveryPercentage'] === 100.0)
            ->assertSee('Resultado de los mensajes')
            ->assertSee('Mensajes por campaña')
            ->assertSee('Aviso de actualización')
            ->assertSee('Fallidos / pendientes')
            ->assertDontSee('REC-REPORT-001')
            ->assertDontSee('Campaña creada')
            ->assertSee(route('reports.campaigns.pdf', ['from' => $from, 'to' => $to]));

        $this->get(route('reports.stagnation', ['stale_days' => 7]))
            ->assertOk()
            ->assertViewHas('stagnationReport', fn (array $report): bool => $report['stale'] === 1
                && $report['total'] === 3
                && $report['recent'] === 2
                && $report['missingEventDate'] === 0
                && $report['staleSync'] === 0)
            ->assertSee('Guías con y sin novedades')
            ->assertSee('Sin novedades por sucursal y fuente')
            ->assertSee('EE123456789BO')
            ->assertSee('La antigüedad indica que no hay un evento nuevo registrado')
            ->assertDontSee('REC-REPORT-001')
            ->assertDontSee('Aviso de actualización')
            ->assertSee(route('reports.stagnation.pdf', ['stale_days' => 7]));

        $this->get(route('reports.audit', [
            'from' => $from,
            'to' => $to,
        ]))
            ->assertOk()
            ->assertViewHas('auditReport', fn (array $report): bool => $report['total'] === 1
                && $report['byDay']->sum('total') === 1)
            ->assertSee('Acciones por categoría')
            ->assertSee('Días con más actividad')
            ->assertSee('Campaña creada')
            ->assertSee('Usuaria de reportes')
            ->assertDontSee('REC-REPORT-001')
            ->assertDontSee('Mensajes de campaña')
            ->assertDontSee('Fallidos / pendientes')
            ->assertSee(route('reports.audit.pdf', ['from' => $from, 'to' => $to]));

        $downloads = [
            ['reports.claims.pdf', ['from' => $from, 'to' => $to]],
            ['reports.campaigns.pdf', ['from' => $from, 'to' => $to]],
            ['reports.stagnation.pdf', ['stale_days' => 7]],
            ['reports.audit.pdf', ['from' => $from, 'to' => $to]],
        ];
        foreach ($downloads as [$route, $filters]) {
            $response = $this->get(route($route, $filters));

            $response->assertOk()
                ->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
            $this->assertStringContainsString('attachment;', $response->headers->get('content-disposition'));
        }
    }

    public function test_each_report_requires_authentication_and_claims_filter_by_date(): void
    {
        $this->get(route('reports'))->assertRedirect(route('login'));
        $this->get(route('reports.claims'))->assertRedirect(route('login'));
        $this->get(route('reports.campaigns'))->assertRedirect(route('login'));
        $this->get(route('reports.stagnation'))->assertRedirect(route('login'));
        $this->get(route('reports.audit'))->assertRedirect(route('login'));
        $this->get(route('reports.claims.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.campaigns.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.stagnation.pdf'))->assertRedirect(route('login'));
        $this->get(route('reports.audit.pdf'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $oldClaim = PostalClaim::create([
            'claim_number' => 'REC-REPORT-OLD',
            'customer_name' => 'Cliente anterior',
            'category' => 'delay',
            'status' => 'open',
            'description' => 'Reclamo fuera del rango solicitado.',
        ]);
        $oldClaim->forceFill(['created_at' => now()->subDays(45)])->save();

        $recentClaim = PostalClaim::create([
            'claim_number' => 'REC-REPORT-RECENT',
            'customer_name' => 'Cliente reciente',
            'category' => 'damage',
            'status' => 'open',
            'description' => 'Reclamo dentro del rango solicitado.',
        ]);
        $recentClaim->forceFill(['created_at' => now()->subDay()])->save();

        $this->get(route('reports.claims', [
            'from' => now()->subDays(30)->toDateString(),
            'to' => now()->toDateString(),
        ]))
            ->assertOk()
            ->assertSee('REC-REPORT-RECENT')
            ->assertViewHas('claimsReport', fn (array $report): bool => $report['total'] === 1
                && $report['recent']->contains('claim_number', 'REC-REPORT-RECENT')
                && ! $report['recent']->contains('claim_number', 'REC-REPORT-OLD'));
    }

    private function createPackage(array $attributes): PostalPackage
    {
        return PostalPackage::create(array_merge([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'report-package-'.uniqid(),
            'tracking_number' => 'EE000000000BO',
            'last_synced_at' => now(),
        ], $attributes));
    }
}
