<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CommercialRoleSeeder extends Seeder
{
    public function run(): void
    {
        $rolePermissions = [
            'Dashboard' => ['Ver dashboard'],
            'Clientes y chat' => ['Ver chat', 'Responder mensajes'],
            'Operaciones postales' => ['Ver rastreo', 'Consultar tarifas'],
        ];
        $permissionIds = [];

        foreach ($rolePermissions as $moduleName => $permissionNames) {
            $module = Module::updateOrCreate(
                ['slug' => Str::slug($moduleName)],
                ['name' => $moduleName],
            );

            foreach ($permissionNames as $permissionName) {
                $permission = Permission::updateOrCreate(
                    [
                        'module_id' => $module->id,
                        'slug' => Str::slug($permissionName),
                    ],
                    [
                        'name' => $permissionName,
                        'action' => Str::slug($permissionName),
                    ],
                );
                $permissionIds[] = $permission->id;
            }
        }

        $role = Role::updateOrCreate(
            ['slug' => 'comercial'],
            [
                'name' => 'Comercial',
                'description' => 'Atiende consultas de clientes, da seguimiento a envíos y consulta tarifas para preparar cotizaciones.',
                'active' => true,
            ],
        );

        $role->permissions()->sync($permissionIds);
    }
}
