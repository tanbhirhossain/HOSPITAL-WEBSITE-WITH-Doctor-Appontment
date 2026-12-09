<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Additive: grant homepage Patient stories and Corporate clients without re-seeding ACL.
 */
return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $names = [
            'partner.view',
            'partner.create',
            'partner.update',
            'partner.delete',
            'testimonial.view',
            'testimonial.create',
            'testimonial.update',
            'testimonial.delete',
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
            'partner.view',
            'partner.create',
            'partner.update',
            'testimonial.view',
            'testimonial.create',
            'testimonial.update',
        ]);

        $viewer = Role::query()->where('name', 'viewer')->where('guard_name', 'web')->first();
        $viewer?->givePermissionTo(['partner.view', 'testimonial.view']);

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', [
            'partner.view',
            'partner.create',
            'partner.update',
            'partner.delete',
            'testimonial.view',
            'testimonial.create',
            'testimonial.update',
            'testimonial.delete',
        ])->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
