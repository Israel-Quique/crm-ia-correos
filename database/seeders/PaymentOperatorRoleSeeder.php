<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PaymentOperatorRoleSeeder extends Seeder
{
    public function run(): void
    {
        $rolePermissions = [
            'Clientes y chat' => ['Ver chat'],
            'Operaciones postales' => ['Ver rastreo'],
            'Pagos' => ['Ver comprobantes', 'Confirmar pagos en Yape', 'Descartar comprobantes'],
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
            ['slug' => 'operario'],
            [
                'name' => 'Operario',
                'description' => 'Consulta chats, comprobantes y rastreo postal. Puede confirmar pagos solo después de comprobar el abono en Yape o descartar archivos que no sean comprobantes.',
                'active' => true,
            ],
        );

        $role->permissions()->sync($permissionIds);
    }
}
