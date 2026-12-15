<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Models\PostalCampaign;
use App\Models\PostalPackage;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudApiService;
use App\Services\WhatsAppTestNumberRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class ChatMessageActionsTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    private const PHONE = '15551234567';

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());

        config([
            'services.whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.access_token' => 'test-access-token',
            'services.whatsapp.api_version' => 'v23.0',
        ]);
    }

    public function test_message_controls_render_for_whatsapp_chat_messages(): void
    {
        WhatsAppMessage::create([
            'provider_message_id' => 'wamid.in.controls',
            'phone' => self::PHONE,
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Hola',
            'status' => 'received',
            'received_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->assertSee('message-menu-toggle')
            ->assertSee('message-menu-dropdown')
            ->assertSee('Copiar')
            ->assertSee('Responder')
            ->assertSee('Eliminar')
            ->assertDontSee('Editar');
    }

    public function test_outbound_text_can_be_edited_in_the_local_crm_history(): void
    {
        $chatMessage = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.out.edit',
            'phone' => self::PHONE,
            'direction' => 'outbound',
            'message_type' => 'text',
            'message' => 'Texto anterior',
            'status' => 'sent',
            'received_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->call('beginEditMessage', $chatMessage->id)
            ->set('editingMessageText', 'Texto corregido')
            ->call('saveMessageEdit')
            ->assertSet('editingMessageId', null);

        $this->assertDatabaseHas('whatsapp_messages', [
            'id' => $chatMessage->id,
            'message' => 'Texto corregido',
        ]);
    }

    public function test_inbound_text_cannot_be_edited(): void
    {
        $chatMessage = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.in.immutable',
            'phone' => self::PHONE,
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Texto recibido',
            'status' => 'received',
            'received_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->call('beginEditMessage', $chatMessage->id)
            ->assertForbidden();
    }

    public function test_delete_removes_only_the_local_message_record(): void
    {
        $chatMessage = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.in.delete',
            'phone' => self::PHONE,
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Texto recibido',
            'status' => 'received',
            'received_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->call('deleteMessage', $chatMessage->id);

        $this->assertDatabaseMissing('whatsapp_messages', ['id' => $chatMessage->id]);
    }

    public function test_campaign_message_can_be_deleted_from_chat_and_campaign_totals_are_adjusted(): void
    {
        $user = User::factory()->create();
        $package = PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'chat-campaign-delete',
            'tracking_number' => 'NA123456789',
            'recipient' => 'Destinatario',
            'phone' => self::PHONE,
        ]);
        $campaign = PostalCampaign::create([
            'user_id' => $user->id,
            'name' => 'Campaña de prueba',
            'filters' => ['scope' => 'nacional'],
            'events' => [],
            'template' => 'Hola',
            'interval_seconds' => 5,
            'test_mode' => true,
            'status' => 'sent',
            'total' => 1,
            'sent' => 1,
            'pending' => 0,
        ]);
        $campaignMessage = $campaign->messages()->create([
            'postal_package_id' => $package->id,
            'phone' => self::PHONE,
            'message' => 'Mensaje de campaña',
            'status' => 'sent',
            'provider_message_id' => 'wamid.campaign.delete',
            'sent_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->assertSee('Eliminar')
            ->call('deleteCampaignMessage', $campaignMessage->id);

        $this->assertDatabaseMissing('postal_campaign_messages', ['id' => $campaignMessage->id]);
        $this->assertDatabaseHas('postal_campaigns', [
            'id' => $campaign->id,
            'total' => 0,
            'sent' => 0,
            'pending' => 0,
        ]);
    }

    public function test_reply_sends_whatsapp_context_for_the_referenced_message(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out.reply']]], 200),
        ]);
        $chatMessage = WhatsAppMessage::create([
            'provider_message_id' => 'wamid.in.reply',
            'phone' => self::PHONE,
            'direction' => 'inbound',
            'message_type' => 'text',
            'message' => 'Consulta',
            'status' => 'received',
            'received_at' => now(),
        ]);

        Livewire::test(Chat::class)
            ->set('selectedPhone', self::PHONE)
            ->call('replyToMessage', $chatMessage->id)
            ->assertSet('replyToMessageText', 'Consulta');

        $delivery = app(WhatsAppCloudApiService::class)->sendChatText(
            self::PHONE,
            'Respuesta',
            true,
            app(WhatsAppTestNumberRegistry::class),
            'wamid.in.reply',
        );

        $this->assertSame('59164229403', $delivery['recipient']);
        Http::assertSent(fn ($request): bool => $request['context']['message_id'] === 'wamid.in.reply'
            && $request['to'] === '59164229403'
            && $request['text']['body'] === 'Respuesta');
    }
}
