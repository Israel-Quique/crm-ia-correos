<?php

namespace Tests\Feature;

use App\Models\PostalClaim;
use App\Models\WhatsAppDecisionTreeSession;
use App\Services\WhatsAppDecisionTreeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use App\Livewire\AutomaticDecisionTrees;
use Tests\TestCase;

class WhatsAppClaimsFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_delay_claim_is_detected_and_registered_with_tracking_number(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);
        $phone = '59170000001';

        $this->assertSame('claim', $service->detectIntent('Mi paquete está demorado y quiero hacer un reclamo'));
        $this->assertStringContainsString('nacional o internacional', $service->replyTo($phone, 'Mi paquete está demorado y quiero hacer un reclamo'));
        $this->assertStringContainsString('guía nacional', $service->replyTo($phone, 'nacional'));
        $this->assertStringContainsString('Descríbeme brevemente', $service->replyTo($phone, 'NA123456789'));
        $confirmation = $service->replyTo($phone, 'Llevo dos semanas esperando y no cambia el estado.');

        $this->assertStringContainsString('Registré tu reclamo REC-', $confirmation);
        $this->assertDatabaseHas('postal_claims', [
            'customer_phone' => $phone,
            'scope' => 'nacional',
            'tracking_number' => 'NA123456789',
            'category' => 'delay',
            'status' => 'open',
        ]);
        $this->assertDatabaseMissing('whatsapp_conversation_settings', ['phone' => $phone]);
        $this->assertDatabaseMissing('whatsapp_decision_tree_sessions', ['phone' => $phone]);
    }

    public function test_damage_and_missing_triggers_are_classified_as_claims_before_tracking(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);

        $this->assertSame('claim', $service->detectIntent('El paquete llegó roto y abierto'));
        $this->assertSame('claim', $service->detectIntent('Mi envío figura entregado pero no lo recibí'));
    }

    public function test_long_delay_message_to_santa_cruz_starts_a_claim(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);
        $message = 'Mi paquete ya tiene mucho tiempo que no llega a santa cruz que paso con mi paquete';

        $this->assertSame('claim', $service->detectIntent($message));
        $this->assertStringContainsString('nacional o internacional', $service->replyTo('59170000002', $message));
        $session = WhatsAppDecisionTreeSession::where('phone', '59170000002')->firstOrFail();
        $this->assertSame('claim', $session->flow_key);
        $this->assertSame('claim_scope', $session->step);
        $this->assertSame('delay', $session->context['category']);
    }

    public function test_common_slow_delivery_phrasings_start_delay_claims(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);
        $messages = [
            'Mi paquete lleva dos semanas sin llegar a Santa Cruz',
            'Mi envío sigue sin llegar y el rastreo no se actualiza',
            'El paquete está parado hace días y no tiene movimientos',
            'Pase por la agencia y me dijeron que no llego mi paquete ya lleva mas de un mes del tiempo estimado desde la fecha que lo enviado',
        ];

        foreach ($messages as $index => $message) {
            $phone = '5917000001'.($index + 1);
            $this->assertSame('claim', $service->detectIntent($message), $message);
            $service->replyTo($phone, $message);

            $session = WhatsAppDecisionTreeSession::where('phone', $phone)->firstOrFail();
            $this->assertSame('delay', $session->context['category'], $message);
        }
    }

    public function test_long_overdue_package_complaint_is_not_routed_to_tracking(): void
    {
        $message = 'Pase por la agencia y me dijeron que no llego mi paquete ya lleva mas de un mes del tiempo estimado desde la fecha que lo enviado';
        $service = app(WhatsAppDecisionTreeService::class);

        $this->assertSame('claim', $service->detectIntent($message));
        $this->assertSame('delay', $service->detectClaimCategory($message));

        Livewire::test(AutomaticDecisionTrees::class)
            ->set('simulatorInput', $message)
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_scope')
            ->assertSet('simulatorContext.category', 'delay');
    }

    public function test_national_claim_requires_a_guide_while_international_claim_can_omit_it(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);
        $nationalPhone = '59170000011';
        $internationalPhone = '59170000012';

        $service->replyTo($nationalPhone, 'Mi paquete lleva un mes sin llegar');
        $service->replyTo($nationalPhone, 'nacional');
        $reply = $service->replyTo($nationalPhone, 'sin guía');
        $this->assertStringContainsString('siempre tienen guía', $reply);
        $this->assertSame('claim_tracking', WhatsAppDecisionTreeSession::where('phone', $nationalPhone)->value('step'));

        $service->replyTo($internationalPhone, 'Mi paquete internacional lleva un mes sin llegar');
        $reply = $service->replyTo($internationalPhone, 'sin guía');
        $this->assertStringContainsString('Descríbeme brevemente', $reply);
        $confirmation = $service->replyTo($internationalPhone, 'Lleva más de un mes sin llegar a destino.');

        $this->assertStringContainsString('Registré tu reclamo REC-', $confirmation);
        $this->assertDatabaseHas('postal_claims', [
            'customer_phone' => $internationalPhone,
            'scope' => 'internacional',
            'tracking_number' => null,
            'category' => 'delay',
        ]);
    }

    public function test_common_postal_claim_triggers_map_to_existing_categories(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);
        $examples = [
            'La caja llegó mojada y aplastada' => 'damage',
            'No recibí mi paquete y no aparece' => 'loss',
            'El paquete llegó, pero faltan productos' => 'missing',
            'Lo dejaron en otra casa aunque figura entregado' => 'wrong_delivery',
            'Quiero presentar una queja por el servicio' => 'other',
            'Buenas tardes' => null,
        ];

        foreach ($examples as $message => $expectedCategory) {
            $this->assertSame($expectedCategory, $service->detectClaimCategory($message), $message);
        }
    }

    public function test_decision_tree_simulator_exposes_the_claim_branch_and_steps(): void
    {
        Livewire::test(AutomaticDecisionTrees::class)
            ->set('simulatorInput', 'Mi paquete ya tiene mucho tiempo que no llega a Santa Cruz')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_scope')
            ->assertSet('simulatorContext', ['flow' => 'claim', 'category' => 'delay'])
            ->assertSee('RAMA DE RECLAMOS')
            ->set('simulatorInput', 'nacional')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_tracking')
            ->set('simulatorInput', 'sin guía')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_tracking')
            ->set('simulatorInput', 'NA123456789')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_description')
            ->set('simulatorInput', 'Llevo dos semanas esperando que llegue a Santa Cruz.')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_terminal');
    }
}
