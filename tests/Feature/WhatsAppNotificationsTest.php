<?php

namespace Tests\Feature;

use App\Livewire\WhatsAppNotifications;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppNotificationsTest extends TestCase
{
    use RefreshDatabase;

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
}
