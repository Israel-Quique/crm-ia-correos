<?php

namespace Tests\Feature;

use App\Models\PaymentVerification;
use App\Models\PostalCampaign;
use App\Models\PostalClaim;
use App\Models\PostalPackage;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use ActsAsAdministratorWhenRoleless;
    use RefreshDatabase;

    public function test_dashboard_counts_only_outbound_messages_created_in_the_current_month(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 10)->setTime(15, 32));
        Http::fake();
        $this->actingAs(User::factory()->create());

        foreach ([
            ['outbound', 'sent', now()->startOfMonth()],
            ['outbound', 'delivered', now()->startOfMonth()->addDays(4)],
            ['outbound', 'replied', now()],
            ['inbound', 'received', now()],
            ['outbound', 'failed', now()],
            ['outbound', 'pending', now()],
            ['outbound', 'sent', now()->subMonth()],
            ['outbound', 'sent', now()->startOfMonth()->addMonth()],
        ] as $index => [$direction, $status, $createdAt]) {
            $message = WhatsAppMessage::create([
                'phone' => sprintf('555000%04d', $index),
                'direction' => $direction,
                'status' => $status,
                'message' => 'Mensaje de prueba',
            ]);
            $message->forceFill(['created_at' => $createdAt])->save();
        }

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('sentThisMonth', 3)
            ->assertSee('Enviados este mes')
            ->assertSee('Mensajes enviados este mes')
            ->assertDontSee('Ollama')
            ->assertDontSee('llama3.2');

        $this->get(route('settings'))
            ->assertOk()
            ->assertDontSee('Ollama')
            ->assertDontSee('llama3.2');
    }

    public function test_dashboard_metric_modals_show_exact_record_breakdowns(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(14, 0));
        Http::fake();
        $this->actingAs($user = User::factory()->create());

        WhatsAppMessage::create([
            'phone' => '15550000001',
            'contact_name' => 'Contacto pendiente',
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Necesito consultar mi envío.',
            'status' => 'received',
            'created_at' => now()->subMinutes(20),
        ]);
        WhatsAppMessage::create([
            'phone' => '15550000001',
            'direction' => 'outbound',
            'message_type' => 'text',
            'message' => 'Estamos revisando.',
            'status' => 'delivered',
            'created_at' => now()->subMinutes(10),
        ]);
        foreach (['sent', 'delivered', 'read'] as $index => $status) {
            WhatsAppMessage::create([
                'phone' => '1555000000'.($index + 2),
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => 'Mensaje '.$status,
                'status' => $status,
                'created_at' => now()->subMinutes($index),
            ]);
        }

        PostalCampaign::create([
            'user_id' => $user->id,
            'name' => 'Campaña nacional de prueba',
            'filters' => [],
            'template' => 'Aviso de envío',
            'status' => 'running',
            'total' => 10,
            'sent' => 6,
            'failed' => 1,
            'pending' => 3,
        ]);
        PostalPackage::create([
            'source' => 'sitra',
            'external_id' => 'sitra-1',
            'tracking_number' => 'EE123456789XX',
            'current_event' => 'En tránsito',
            'last_synced_at' => now()->subHour(),
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mensajes no leídos')
            ->assertSee('Contacto pendiente')
            ->assertSee('números únicos con actividad')
            ->assertSee('Mensajes recibidos')
            ->assertSee('mensajes salientes aceptados o entregados')
            ->assertSee('Entregados')
            ->assertSee('Campaña nacional de prueba')
            ->assertSee('Pendientes: 3')
            ->assertSee('Sitra')
            ->assertSee('11/11/2026 13:00');
    }

    public function test_dashboard_reports_whatsapp_first_response_median_and_p90(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(14, 0));
        Http::fake();
        $this->actingAs(User::factory()->create());

        foreach ([
            ['15550000101', 60, 10],
            ['15550000102', 90, 30],
            ['15550000103', 10, null],
        ] as [$phone, $minutesAgo, $responseMinutes]) {
            $receivedAt = now()->subMinutes($minutesAgo);
            WhatsAppMessage::create([
                'phone' => $phone,
                'direction' => 'inbound',
                'message_type' => 'text',
                'message' => 'Consulta',
                'status' => 'received',
                'received_at' => $receivedAt,
                'created_at' => $receivedAt,
            ]);

            if ($responseMinutes !== null) {
                $responseAt = $receivedAt->copy()->addMinutes($responseMinutes);
                WhatsAppMessage::create([
                    'phone' => $phone,
                    'direction' => 'outbound',
                    'message_type' => 'text',
                    'message' => 'Respuesta',
                    'status' => 'sent',
                    'received_at' => $responseAt,
                    'created_at' => $responseAt,
                ]);
            }
        }

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('¿Cuánto tardamos en responder?')
            ->assertSee('9 de cada 10')
            ->assertSee('20 min')
            ->assertSee('30 min o menos')
            ->assertDontSee('Mediana')
            ->assertDontSee('P90')
            ->assertSee('dashboard-chart-row')
            ->assertViewHas('kpis', fn (array $kpis): bool => $kpis['first_response']['median_minutes'] === 20.0
                && $kpis['first_response']['p90_minutes'] === 30.0
                && $kpis['first_response']['responded'] === 2
                && $kpis['first_response']['unanswered'] === 1);
    }

    public function test_dashboard_reports_claim_payment_and_automatic_reply_kpis(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 11)->setTime(14, 0));
        Http::fake();
        $this->actingAs(User::factory()->create());

        foreach ([
            ['resolved-on-time', 'resolved', 48, 24],
            ['resolved-late', 'resolved', 72, 12],
            ['open-overdue', 'open', 72, null],
            ['open-recent', 'in_progress', 12, null],
        ] as [$claimNumber, $status, $createdHoursAgo, $resolvedHoursAgo]) {
            $claim = PostalClaim::create([
                'claim_number' => $claimNumber,
                'customer_name' => 'Cliente',
                'category' => 'delay',
                'priority' => 'normal',
                'status' => $status,
                'description' => 'Reclamo de prueba',
                'resolved_at' => $resolvedHoursAgo === null ? null : now()->subHours($resolvedHoursAgo),
            ]);
            $claim->forceFill([
                'created_at' => now()->subHours($createdHoursAgo),
                'updated_at' => now(),
            ])->save();
        }

        $createPaymentProof = function (string $phone, int $hoursAgo): WhatsAppMessage {
            $receivedAt = now()->subHours($hoursAgo);
            $qrMessage = WhatsAppMessage::create([
                'phone' => $phone,
                'direction' => 'outbound',
                'message_type' => 'text',
                'message' => 'QR de pago',
                'status' => 'sent',
                'source' => 'payment_qr',
                'received_at' => $receivedAt->copy()->subMinute(),
            ]);
            $qrMessage->forceFill([
                'created_at' => $receivedAt->copy()->subMinute(),
                'updated_at' => $receivedAt->copy()->subMinute(),
            ])->save();

            $proof = WhatsAppMessage::create([
                'phone' => $phone,
                'direction' => 'inbound',
                'message_type' => 'image',
                'message' => null,
                'status' => 'received',
                'received_at' => $receivedAt,
            ]);
            $proof->forceFill(['created_at' => $receivedAt, 'updated_at' => $receivedAt])->save();

            return $proof;
        };

        foreach ([
            [$createPaymentProof('15550000201', 4), 'verified', 1],
            [$createPaymentProof('15550000202', 5), 'not_payment', 2],
        ] as [$message, $status, $reviewedHoursAgo]) {
            PaymentVerification::create([
                'whatsapp_message_id' => $message->id,
                'status' => $status,
                'reviewed_at' => now()->subHours($reviewedHoursAgo),
            ]);
        }
        $createPaymentProof('15550000203', 1);

        foreach (['sent', 'failed', 'processing', 'ignored', null] as $index => $replyStatus) {
            $phone = '1555000030'.(string) ($index + 1);
            $messageAt = now()->subMinutes(20 - $index);
            WhatsAppMessage::create([
                'phone' => $phone,
                'direction' => 'inbound',
                'message_type' => 'text',
                'message' => 'Consulta automática',
                'status' => 'received',
                'auto_reply_status' => $replyStatus,
                'received_at' => $messageAt,
                'created_at' => $messageAt,
            ]);
            if ($replyStatus === 'sent') {
                WhatsAppMessage::create([
                    'phone' => $phone,
                    'direction' => 'outbound',
                    'message_type' => 'text',
                    'message' => 'Respuesta automática',
                    'status' => 'sent',
                    'received_at' => $messageAt->copy()->addMinute(),
                    'created_at' => $messageAt->copy()->addMinute(),
                ]);
            }
        }

        $this->get(route('dashboard', ['period' => '30d']))
            ->assertOk()
            ->assertSee('Reclamos atendidos a tiempo')
            ->assertSee('Comprobantes de pago')
            ->assertSee('Respuestas enviadas automáticamente')
            ->assertDontSee('SLA')
            ->assertSee('dashboard-chart-row')
            ->assertViewHas('kpis', function (array $kpis): bool {
                $this->assertSame(33.3, $kpis['claims']['sla_percentage']);
                $this->assertSame(3, $kpis['claims']['sla_denominator']);
                $this->assertSame(1, $kpis['claims']['overdue_open']);
                $this->assertSame(42.0, $kpis['claims']['average_open_hours']);
                $this->assertSame(1, $kpis['payments']['pending']);
                $this->assertSame(50.0, $kpis['payments']['verified_percentage']);
                $this->assertSame(50.0, $kpis['payments']['not_payment_percentage']);
                $this->assertSame(3.0, $kpis['payments']['average_review_hours']);
                $this->assertSame(2, $kpis['automatic_replies']['attempted']);
                $this->assertSame(50.0, $kpis['automatic_replies']['success_percentage']);
                $this->assertSame(50.0, $kpis['automatic_replies']['failure_percentage']);
                $this->assertSame(1, $kpis['automatic_replies']['processing']);

                return true;
            });
    }
}
