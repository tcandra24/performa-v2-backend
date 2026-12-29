<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Setting\Permission;
use App\Models\Setting\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $adminPermissions = [
            'master.view',
            'master.manage',
            'org.view',
            'org.manage',
            'kpi.view',
            'kpi.manage',
            'user.view',
            'user.manage',
            'role.view',
            'role.manage',
            'permission.view',
            'permission.manage',
            'audit.view'
        ];

        $assessorPermissions = [
            'kpi.assess',
        ];

        collect([...$adminPermissions, ...$assessorPermissions])->map(function ($name) {
            return Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'web',
            ]);
        });

        Role::findOrCreate('admin', 'web')->syncPermissions($adminPermissions);
        Role::findOrCreate('evaluator', 'web')->syncPermissions($assessorPermissions);
    }
}
