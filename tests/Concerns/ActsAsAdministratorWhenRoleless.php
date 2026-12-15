<?php

namespace Tests\Concerns;

use App\Models\Role;
use App\Models\User;

trait ActsAsAdministratorWhenRoleless
{
    public function actingAs($user, $driver = null)
    {
        if ($user instanceof User && ! $user->roles()->exists()) {
            $role = Role::query()->firstOrCreate(
                ['slug' => 'administrador'],
                ['name' => 'Administrador', 'active' => true],
            );

            $user->roles()->attach($role->id);
        }

        return parent::actingAs($user, $driver);
    }
}
