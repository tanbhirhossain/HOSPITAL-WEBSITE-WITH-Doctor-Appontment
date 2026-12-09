<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $names = [
            'menu.view',
            'menu.create',
            'menu.update',
            'menu.delete',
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
        $editor?->givePermissionTo(['menu.view', 'menu.create', 'menu.update']);

        $viewer = Role::query()->where('name', 'viewer')->where('guard_name', 'web')->first();
        $viewer?->givePermissionTo('menu.view');

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', [
            'menu.view',
            'menu.create',
            'menu.update',
            'menu.delete',
        ])->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
