<?php

namespace Tests\Feature;

use App\Livewire\PostalCampaignManager;
use App\Livewire\Promotions;
use App\Models\PostalCampaign;
use App\Models\PostalPackage;
use App\Models\Promotion;
use App\Models\Role;
use App\Models\User;
use App\Services\WhatsAppCloudApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Mockery;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class PromotionsTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    public function test_promotions_can_be_created_edited_and_deactivated(): void
    {
        Livewire::test(Promotions::class)
            ->call('save')
            ->assertHasErrors(['name', 'benefit'])
            ->set('name', 'Descuento de temporada')
            ->set('benefit', '20% de descuento')
            ->set('promoCode', 'TEMPORADA20')
            ->set('startsAt', now()->toDateString())
            ->set('endsAt', now()->addDays(10)->toDateString())
            ->set('terms', 'Válido para nuevos envíos')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('Descuento de temporada');

        $promotion = Promotion::where('promo_code', 'TEMPORADA20')->sole();
        $this->assertSame('20% de descuento', $promotion->benefit);
        $this->assertTrue($promotion->is_active);

        Livewire::test(Promotions::class)
            ->call('edit', $promotion->id)
            ->set('benefit', '25% de descuento')
            ->set('isActive', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('25% de descuento', $promotion->fresh()->benefit);
        $this->assertFalse($promotion->fresh()->is_active);
    }

    public function test_promotional_campaign_can_link_a_current_promotion_and_keeps_a_snapshot(): void
    {
        $this->actingAs(User::factory()->create());

        $promotion = Promotion::create([
            'name' => 'Promoción de envío',
            'benefit' => '15% de descuento',
            'promo_code' => 'ENVIO15',
            'starts_at' => today()->subDay(),
            'ends_at' => today()->addDays(5),
            'terms' => 'No acumulable',
            'is_active' => true,
        ]);
        PostalPackage::create([
            'source' => 'siop',
            'scope' => 'nacional',
            'external_id' => 'promotion-campaign-package',
            'tracking_number' => 'NA123456789',
            'recipient' => 'Cliente de prueba',
            'phone' => '+59170000001',
            'current_event' => 'En proceso',
            'updated_at_api' => now(),
        ]);

        $whatsapp = Mockery::mock(WhatsAppCloudApiService::class);
        $whatsapp->shouldReceive('listMessageTemplates')->once()->andReturn([[
            'name' => 'promocion_con_seis_variables',
            'language' => 'es',
            'status' => 'APPROVED',
            'components' => [[
                'type' => 'BODY',
                'text' => 'Hola {{1}} {{2}} {{3}} {{4}} {{5}} {{6}}',
            ]],
        ]]);
        $this->app->instance(WhatsAppCloudApiService::class, $whatsapp);

        Livewire::test(PostalCampaignManager::class, ['scope' => 'nacional'])
            ->set('testMode', false)
            ->set('campaignType', 'promocional')
            ->set('selectedMetaTemplate', 'promocion_con_seis_variables')
            ->set('selectedPromotionId', (string) $promotion->id)
            ->set('campaignName', 'Campaña con promoción')
            ->call('applyFilters')
            ->call('prepareCampaign')
            ->assertHasNoErrors();

        $campaign = PostalCampaign::where('name', 'Campaña con promoción')->sole();
        $this->assertSame($promotion->id, $campaign->promotion_id);
        $this->assertSame('Promoción de envío', data_get($campaign->promotion_snapshot, 'name'));
        $this->assertSame(
            'Promoción de envío · 15% de descuento · Código: ENVIO15 · Válida hasta: '.today()->addDays(5)->format('d/m/Y').' · Condiciones: No acumulable',
            data_get($campaign->promotion_snapshot, 'message_parameter'),
        );
        $this->assertSame($campaign->id, $promotion->campaigns()->sole()->id);

        Config::set([
            'services.whatsapp.graph_url' => 'https://graph.facebook.test',
            'services.whatsapp.phone_number_id' => 'test-phone-id',
            'services.whatsapp.access_token' => 'test-token',
        ]);
        Http::fake(function ($request) use ($campaign) {
            $parameters = data_get($request->data(), 'template.components.0.parameters');
            $this->assertCount(6, $parameters);
            $this->assertSame(
                data_get($campaign->promotion_snapshot, 'message_parameter'),
                data_get($parameters, '5.text'),
            );

            return Http::response(['messages' => [['id' => 'test-message-id']]], 200);
        });

        (new WhatsAppCloudApiService())->sendCampaignMessage($campaign->messages()->firstOrFail());
        $this->assertDatabaseHas('postal_campaign_messages', [
            'postal_campaign_id' => $campaign->id,
            'status' => 'sent',
            'provider_message_id' => 'test-message-id',
        ]);
    }

    public function test_campaign_managers_can_access_promotions_page(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('promotions'))
            ->assertOk()
            ->assertSee('Administra beneficios y vincúlalos a una o varias campañas.');
    }

    public function test_users_without_campaign_permission_cannot_access_promotions_page(): void
    {
        $role = Role::create(['name' => 'Solo chat', 'slug' => 'solo-chat']);
        $user = User::factory()->create();
        $user->roles()->attach($role);

        $this->actingAs($user)
            ->get(route('promotions'))
            ->assertForbidden();
    }
}
