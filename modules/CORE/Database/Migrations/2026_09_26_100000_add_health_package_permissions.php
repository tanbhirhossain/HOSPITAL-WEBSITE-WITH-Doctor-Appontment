<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Additive: grant the health-package catalogue without re-seeding ACL.
 */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $names = [
            'health-package.view',
            'health-package.create',
            'health-package.update',
            'health-package.delete',
        ];

        $permissions = [];
        foreach ($names as $name) {
            $permissions[] = Permission::findOrCreate($name, 'web');
        }

        foreach (['super-admin', 'admin'] as $roleName) {
            $role = Role::query()->where('name', $roleName)->where('guard_name', 'web')->first();
            $role?->givePermissionTo($permissions);
        }

        $editor = Role::query()->where('name', 'editor')->where('guard_name', 'web')->first();
        $editor?->givePermissionTo([
            'health-package.view',
            'health-package.create',
            'health-package.update',
        ]);

        $viewer = Role::query()->where('name', 'viewer')->where('guard_name', 'web')->first();
        $viewer?->givePermissionTo('health-package.view');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', [
            'health-package.view',
            'health-package.create',
            'health-package.update',
            'health-package.delete',
        ])->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
