<?php

namespace Tests\Feature;

use App\Livewire\Chat;
use App\Livewire\PostalTrackingManager;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\CommercialRoleSeeder;
use Database\Seeders\PaymentOperatorRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_has_access_to_every_module(): void
    {
        $administrator = User::factory()->create();
        $administrator->roles()->attach(Role::create([
            'name' => 'Administrador',
            'slug' => 'administrador',
        ]));

        $this->actingAs($administrator)
            ->get(route('users.index'))
            ->assertOk();

        $this->get(route('settings'))->assertOk();
        $this->get(route('postal-campaigns'))
            ->assertRedirect(route('postal-campaigns.whatsapp'));
        $this->get(route('postal-campaigns.whatsapp'))->assertOk();
        $this->get(route('tracking.national'))->assertOk();
    }

    public function test_commercial_role_only_sees_and_opens_customer_facing_modules(): void
    {
        $this->seed(CommercialRoleSeeder::class);
        $commercial = User::factory()->create();
        $commercial->roles()->attach(Role::where('slug', 'comercial')->sole());

        $this->actingAs($commercial)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('OPERACIONES POSTALES')
            ->assertSee('Guías y rastreo')
            ->assertSee('MENSAJERÍA')
            ->assertDontSee('ADMINISTRACIÓN');

        $this->get(route('tracking.national'))->assertOk();
        $this->get(route('users.index'))->assertForbidden();
        $this->get(route('postal-campaigns'))->assertForbidden();
    }

    public function test_payment_operator_can_view_guides_but_cannot_sync_them_or_reply_to_chat(): void
    {
        $this->seed(PaymentOperatorRoleSeeder::class);
        $operator = User::factory()->create();
        $operator->roles()->attach(Role::where('slug', 'operario')->sole());
        $this->actingAs($operator);

        $this->get(route('chat'))
            ->assertOk()
            ->assertSee('Comprobantes de pago')
            ->assertSee('Guías y rastreo')
            ->assertDontSee('ADMINISTRACIÓN');

        $this->get(route('tracking.national'))
            ->assertOk()
            ->assertDontSee('Sincronizar nacional');

        Livewire::test(PostalTrackingManager::class)->call('openSyncModal')->assertForbidden();
        Livewire::test(Chat::class)->call('sendMessage')->assertForbidden();
    }
}
