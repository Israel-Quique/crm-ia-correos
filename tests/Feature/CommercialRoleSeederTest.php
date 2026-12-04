<?php

namespace Tests\Feature;

use App\Models\Role;
use Database\Seeders\CommercialRoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommercialRoleSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_commercial_role_with_customer_facing_permissions_only(): void
    {
        $this->seed(CommercialRoleSeeder::class);
        $this->seed(CommercialRoleSeeder::class);

        $role = Role::with('permissions.module')->where('slug', 'comercial')->sole();
        $permissionSlugs = $role->permissions
            ->map(fn ($permission) => $permission->module->slug.'/'.$permission->slug)
            ->sort()
            ->values()
            ->all();

        $this->assertSame('Comercial', $role->name);
        $this->assertSame(
            [
                'clientes-y-chat/responder-mensajes',
                'clientes-y-chat/ver-chat',
                'dashboard/ver-dashboard',
                'operaciones-postales/consultar-tarifas',
                'operaciones-postales/ver-rastreo',
            ],
            $permissionSlugs,
        );
        $this->assertSame(1, Role::where('slug', 'comercial')->count());
    }
}
