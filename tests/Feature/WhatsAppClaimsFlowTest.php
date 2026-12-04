<?php

namespace Tests\Feature;

use App\Models\PostalClaim;
use App\Models\WhatsAppConversationSetting;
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
        $this->assertStringContainsString('¿Cuál es el número completo de guía?', $service->replyTo($phone, 'Mi paquete está demorado y quiero hacer un reclamo'));
        $this->assertStringContainsString('Descríbeme brevemente', $service->replyTo($phone, 'NA123456789'));
        $confirmation = $service->replyTo($phone, 'Llevo dos semanas esperando y no cambia el estado.');

        $this->assertStringContainsString('Registré tu reclamo REC-', $confirmation);
        $this->assertDatabaseHas('postal_claims', [
            'customer_phone' => $phone,
            'tracking_number' => 'NA123456789',
            'category' => 'delay',
            'status' => 'open',
        ]);
        $this->assertSame('manual', WhatsAppConversationSetting::where('phone', $phone)->value('mode'));
        $this->assertDatabaseMissing('whatsapp_decision_tree_sessions', ['phone' => $phone]);
    }

    public function test_damage_and_missing_triggers_are_classified_as_claims_before_tracking(): void
    {
        $service = app(WhatsAppDecisionTreeService::class);

        $this->assertSame('claim', $service->detectIntent('El paquete llegó roto y abierto'));
        $this->assertSame('claim', $service->detectIntent('Mi envío figura entregado pero no lo recibí'));
    }

    public function test_decision_tree_simulator_exposes_the_claim_branch_and_steps(): void
    {
        Livewire::test(AutomaticDecisionTrees::class)
            ->set('simulatorInput', 'Quiero hacer un reclamo porque mi paquete llegó dañado')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_category')
            ->assertSee('RAMA DE RECLAMOS')
            ->set('simulatorInput', 'llegó roto')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_tracking')
            ->set('simulatorInput', 'sin guía')
            ->call('sendSimulatorMessage')
            ->assertSet('simulatorNode', 'claim_description');
    }
}
