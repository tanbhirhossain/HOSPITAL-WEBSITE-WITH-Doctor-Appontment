<?php

namespace Modules\CORE\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Bootstraps the permission catalogue, the default roles and the first
 * administrator account. Idempotent — safe to re-run on every deploy.
 */
class AccessControlSeeder extends Seeder
{
    /**
     * Single source of truth for the whole permission catalogue.
     *
     * @var array<string, array<int, string>>
     */
    public const RESOURCES = [
        'dashboard' => ['view'],
        'role' => ['view', 'create', 'update', 'delete'],
        'permission' => ['view', 'create', 'update', 'delete'],
        'user' => ['view', 'create', 'update', 'delete'],
        'seo' => ['view', 'create', 'update', 'delete'],
        'audit' => ['view', 'delete'],
        'department' => ['view', 'create', 'update', 'delete'],
        'doctor' => ['view', 'create', 'update', 'delete'],
        'schedule' => ['view', 'create', 'update', 'delete'],
        // Periods a doctor is not consulting. Own resource rather than
        // folded into `schedule`, because recording that someone is on
        // leave is not the same authority as editing their rota.
        'doctor-leave' => ['view', 'create', 'update', 'delete'],
        'symptom' => ['view', 'create', 'update', 'delete'],
        // Centres of Excellence are their own content type with their own
        // admin screen, so they need their own authority. They were running
        // on `auth` alone, which let any signed-in user create, edit and
        // delete a centre.
        'centre' => ['view', 'create', 'update', 'delete'],
        // News and blog share the articles table and one admin screen, so
        // they share one resource rather than two.
        'article' => ['view', 'create', 'update', 'delete'],
        'health-package' => ['view', 'create', 'update', 'delete'],
        'partner' => ['view', 'create', 'update', 'delete'],
        'stat' => ['view', 'create', 'update', 'delete'],
        'testimonial' => ['view', 'create', 'update', 'delete'],
        'menu' => ['view', 'create', 'update', 'delete'],
        'page-section' => ['view', 'create', 'update', 'delete'],
        // Critical-care listing cards, unit pages and FAQs.
        'critical-care' => ['view', 'create', 'update', 'delete'],
        'emergency' => ['view', 'create', 'update', 'delete'],
        // Covers the hero carousel, social links and site settings:
        // three screens over one kind of authority, so there is no
        // value in splitting them into separate resources.
        'setting' => ['view', 'create', 'update', 'delete'],
        // An appointment moves through a lifecycle rather than just being
        // edited, so the transitions are their own permissions. `reopen`
        // is covered by `update` since it is an edit of an existing row.
        'appointment' => [
            'view', 'create', 'update', 'delete',
            'confirm', 'reject', 'cancel', 'complete', 'report',
        ],
        // Money taken at the desk for a doctor's visiting / reporting fee.
        'fee' => ['view', 'collect', 'void'],
        // Home sample collection requests move through a lifecycle like an
        // appointment, so confirming, completing and rejecting are their own
        // authorities rather than one blanket `update`.
        'home-collection' => ['view', 'update', 'confirm', 'complete', 'reject'],
        // Media uses upload/delete rather than the usual create/update: an
        // uploaded file is never edited in place.
        'media' => ['upload', 'delete'],
    ];

    /**
     * Role => permission patterns. `*` means "everything".
     *
     * @var array<string, array<int, string>>
     */
    public const ROLES = [
        'super-admin' => ['*'],

        'admin' => [
            'dashboard.view',
            'department.*', 'doctor.*', 'schedule.*', 'doctor-leave.*', 'symptom.*', 'page-section.*',
            'centre.*', 'article.*', 'health-package.*', 'partner.*', 'stat.*', 'testimonial.*', 'menu.*', 'critical-care.*', 'emergency.*',
            'appointment.*', 'fee.*', 'home-collection.*',
            'media.*', 'seo.*', 'audit.view', 'user.view', 'user.update', 'role.view',
        ],

        'editor' => [
            'dashboard.view',
            'department.view', 'department.create', 'department.update',
            'doctor.view', 'doctor.create', 'doctor.update',
            'schedule.view', 'schedule.create', 'schedule.update',
            'doctor-leave.view', 'doctor-leave.create', 'doctor-leave.update',
            'symptom.view', 'symptom.create', 'symptom.update',
            'centre.view', 'centre.create', 'centre.update',
            'article.view', 'article.create', 'article.update',
            'health-package.view', 'health-package.create', 'health-package.update',
            'partner.view', 'partner.create', 'partner.update',
            'stat.view', 'stat.create', 'stat.update',
            'testimonial.view', 'testimonial.create', 'testimonial.update',
            'menu.view', 'menu.create', 'menu.update',
            'critical-care.view', 'critical-care.create', 'critical-care.update',
            'emergency.view', 'emergency.create', 'emergency.update',
            'appointment.view', 'appointment.create', 'appointment.update',
            'appointment.confirm', 'appointment.reject', 'appointment.cancel',
            'appointment.complete', 'appointment.report',
            'fee.view', 'fee.collect', 'fee.void',
            'home-collection.view', 'home-collection.update',
            'home-collection.confirm', 'home-collection.complete', 'home-collection.reject',
            'page-section.*', 'seo.*', 'media.upload', 'media.delete',
            'setting.view', 'setting.create', 'setting.update',
        ],

        'viewer' => [
            'dashboard.view',
            'department.view', 'doctor.view', 'schedule.view', 'doctor-leave.view',
            'appointment.view', 'appointment.report', 'fee.view', 'home-collection.view', 'centre.view', 'article.view', 'health-package.view', 'partner.view', 'stat.view', 'testimonial.view', 'menu.view', 'critical-care.view', 'emergency.view',
            'symptom.view', 'page-section.view', 'seo.view', 'audit.view', 'setting.view',
        ],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = $this->syncPermissions();
        $this->syncRoles($permissions);
        $this->syncAdministrator();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * @param  array<int, string>  $permissions
     * @return array<string, array<int, string>>
     */
    public static function expand(array $permissions): array
    {
        $all = [];

        foreach (self::RESOURCES as $resource => $actions) {
            foreach ($actions as $action) {
                $all[] = "{$resource}.{$action}";
            }
        }

        if (in_array('*', $permissions, true)) {
            return $all;
        }

        $granted = [];

        foreach ($permissions as $pattern) {
            if (str_ends_with($pattern, '.*')) {
                $resource = str($pattern)->before('.*')->toString();

                foreach (self::RESOURCES[$resource] ?? [] as $action) {
                    $granted[] = "{$resource}.{$action}";
                }

                continue;
            }

            $granted[] = $pattern;
        }

        return array_values(array_intersect($granted, $all));
    }

    /**
     * @return array<int, string>
     */
    private function syncPermissions(): array
    {
        $names = self::expand(['*']);

        DB::transaction(function () use ($names): void {
            foreach ($names as $name) {
                Permission::query()->firstOrCreate(
                    ['name' => $name, 'guard_name' => 'web'],
                );
            }
        });

        // Permissions removed from the catalogue should disappear too.
        Permission::query()->whereNotIn('name', $names)->delete();

        return $names;
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function syncRoles(array $permissions): void
    {
        foreach (self::ROLES as $role => $patterns) {
            /** @var Role $model */
            $model = Role::query()->firstOrCreate(['name' => $role, 'guard_name' => 'web']);

            $model->syncPermissions(self::expand($patterns));
        }

        // Roles not declared above are left alone — local custom roles are
        // legitimate and must not be destroyed by a re-seed.
        unset($permissions);
    }

    private function syncAdministrator(): void
    {
        $user = User::query()->firstOrCreate(
            ['email' => 'admin@amzhospital.test'],
            [
                'name' => 'Super Admin',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if (! $user->hasRole('super-admin')) {
            $user->assignRole('super-admin');
        }
    }
}
