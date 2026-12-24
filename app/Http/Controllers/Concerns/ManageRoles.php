<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Setting\Role;
use App\Models\User;

trait ManageRoles
{
    /** Sinkronisasi peran pengguna. null = tidak diubah, [] = kosongkan. */
    protected function syncRoles(User $user, array | null $roles): void
    {
        if ($roles === null) return;
        $roles = Role::whereIn('id', $roles)->get();
        $user->syncRoles($roles);
    }

    protected function assignRoles(User $user, array $roles): void
    {
        if(!$roles) return;
        $roles = Role::whereIn('id', $roles)->get();
        $user->assignRole($roles);
    }
}
