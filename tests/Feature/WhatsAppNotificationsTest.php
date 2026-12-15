<?php

namespace Tests\Feature;

use App\Livewire\WhatsAppNotifications;
use App\Models\WhatsAppMessage;
use App\Models\PostalClaim;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class WhatsAppNotificationsTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    private const PHONE = '15551234567';

    public function test_it_notifies_when_a_new_inbound_message_arrives(): void
    {
        $notifications = Livewire::test(WhatsAppNotifications::class);
        $message = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.notification.new',
            'phone' => self::PHONE,
            'contact_name' => 'Contacto',
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Nuevo mensaje',
            'status' => 'received',
            'received_at' => now(),
        ]);

        $notifications
            ->call('checkForNewMessages')
            ->assertDispatched('whatsapp-message-received')
            ->assertSet('lastInboundMessageId', $message->id)
            ->assertSee('notification-badge')
            ->assertSee(route('chat', ['phone' => self::PHONE]));
    }

    public function test_the_chat_route_opens_the_phone_from_a_notification_link(): void
    {
        $this->actingAs(\App\Models\User::factory()->create());
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.notification.open',
            'phone' => self::PHONE,
            'contact_name' => 'Contacto',
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Abre esta conversación',
            'status' => 'received',
            'received_at' => now(),
        ]);

        $this->get(route('chat', ['phone' => self::PHONE]))
            ->assertOk()
            ->assertSee('topbar-tools')
            ->assertSee(self::PHONE);
    }

    public function test_open_claims_are_highlighted_with_tracking_number_and_phone(): void
    {
        PostalClaim::create([
            'claim_number' => 'REC-202612-00999',
            'customer_name' => 'Cliente con reclamo',
            'customer_phone' => self::PHONE,
            'tracking_number' => 'NA123456789',
            'category' => 'delay',
            'priority' => 'high',
            'status' => 'open',
            'description' => 'El paquete está demorado.',
        ]);

        Livewire::test(WhatsAppNotifications::class)
            ->assertSee('aria-label="Notificaciones de WhatsApp"', false)
            ->assertSee('aria-label="Alertas de reclamos"', false)
            ->assertSee('claim-badge', false)
            ->assertSee('Reclamos pendientes')
            ->assertSee('REC-202612-00999')
            ->assertSee('NA123456789')
            ->assertSee(self::PHONE)
            ->assertSee('Estado: Abierto')
            ->assertSee(route('chat', ['phone' => self::PHONE]));
    }
}
