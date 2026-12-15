<?php

namespace Tests\Feature;

use App\Livewire\PostalClaims;
use App\Models\PostalClaim;
use App\Models\PostalPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\ActsAsAdministratorWhenRoleless;
use Tests\TestCase;

class PostalClaimsTest extends TestCase
{
    use RefreshDatabase;
    use ActsAsAdministratorWhenRoleless;

    public function test_claim_creation_page_is_removed_and_registry_remains(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/reclamos-postales/crear')
            ->assertNotFound();

        $this->get(route('postal-claims'))
            ->assertOk()
            ->assertSee('<h1>Reclamos registrados</h1>', false)
            ->assertSee('<th>Estado</th>', false)
            ->assertDontSee('Crear nuevo reclamo')
            ->assertDontSee('Motivo / detonante');
    }

    public function test_claim_requires_an_existing_tracking_number_when_provided(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PostalClaims::class)
            ->set('customer_name', 'Ana')
            ->set('tracking_number', ' no-existe ')
            ->set('description', 'El paquete no aparece')
            ->call('save')
            ->assertHasErrors('tracking_number');

        $this->assertDatabaseCount('postal_claims', 0);
    }

    public function test_claim_normalizes_and_links_the_package_and_requires_resolution_when_closed(): void
    {
        $this->actingAs(User::factory()->create());
        $package = PostalPackage::create([
            'source' => 'siop', 'scope' => 'nacional', 'external_id' => 'claim-1',
            'tracking_number' => 'NA123456789', 'current_event' => 'En tránsito',
        ]);

        Livewire::test(PostalClaims::class)
            ->set('customer_name', 'Ana')
            ->set('scope', 'nacional')
            ->set('tracking_number', ' na123456789 ')
            ->set('status', 'closed')
            ->set('description', 'Paquete con demora')
            ->call('save')
            ->assertHasErrors('resolution')
            ->set('resolution', 'Se confirmó la entrega.')
            ->call('save');

        $claim = PostalClaim::firstOrFail();
        $this->assertSame($package->id, $claim->postal_package_id);
        $this->assertSame('nacional', $claim->scope);
        $this->assertSame('NA123456789', $claim->tracking_number);
        $this->assertNotNull($claim->resolved_at);
        $this->assertStringStartsWith('REC-', $claim->claim_number);
    }

    public function test_national_claim_requires_a_tracking_number_but_international_claim_does_not(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(PostalClaims::class)
            ->set('customer_name', 'Ana')
            ->set('scope', 'nacional')
            ->set('description', 'Paquete con demora')
            ->call('save')
            ->assertHasErrors('tracking_number')
            ->set('scope', 'internacional')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('postal_claims', [
            'customer_name' => 'Ana',
            'scope' => 'internacional',
            'tracking_number' => null,
        ]);
    }

    public function test_reopening_a_resolved_claim_clears_the_resolution_timestamp_without_reassigning_it(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user);
        $claim = PostalClaim::create([
            'claim_number' => 'REC-202612-00001', 'customer_name' => 'Ana',
            'category' => 'delay', 'priority' => 'normal', 'status' => 'resolved',
            'description' => 'Demora', 'resolution' => 'Resuelto', 'resolved_at' => now(),
            'assigned_to' => $other->id,
        ]);

        Livewire::test(PostalClaims::class)
            ->call('edit', $claim->id)
            ->set('status', 'in_progress')
            ->set('resolution', '')
            ->call('save');

        $claim->refresh();
        $this->assertSame($other->id, $claim->assigned_to);
        $this->assertNull($claim->resolved_at);
    }
}
