<?php

use Modules\FRONTEND\Models\Centre;

/**
 * Centres of Excellence used to run on `auth` alone. A signed-in user
 * whose only permission was `dashboard.view` could read, create and
 * delete a centre. Guests are refused by `auth` regardless, so asserting
 * only that would pass even with the hole wide open — the case that
 * matters is a half-authenticated user.
 */

it('refuses a guest on the centres admin screen', function () {
    $this->get('/admin/centres')->assertRedirect('/login');
    $this->post('/admin/centres', ['title' => 'Nope'])->assertRedirect('/login');
});

it('keeps the centres list away from a user without centre.view', function () {
    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->get('/admin/centres')
        ->assertForbidden();
});

it('does not create a centre for a user without the permission', function () {
    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->post('/admin/centres', ['title' => 'Sneaky Centre', 'slug' => 'sneaky-centre'])
        ->assertForbidden();

    $this->assertDatabaseMissing('centres', ['slug' => 'sneaky-centre']);
});

it('does not update a centre for a user without the permission', function () {
    $centre = Centre::query()->create(['title' => 'Cardiac', 'slug' => 'cardiac']);

    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->put('/admin/centres/'.$centre->id, ['title' => 'Hacked', 'slug' => 'hacked'])
        ->assertForbidden();

    expect($centre->fresh()->title)->toBe('Cardiac');
});

it('does not delete a centre for a user without the permission', function () {
    $centre = Centre::query()->create(['title' => 'Keep Me', 'slug' => 'keep-me']);

    $this->actingAs(userWithPermissions(['dashboard.view']))
        ->delete('/admin/centres/'.$centre->id)
        ->assertForbidden();

    $this->assertDatabaseHas('centres', ['id' => $centre->id]);
});

it('lists centres for a user with centre.view', function () {
    Centre::query()->create(['title' => 'Oncology', 'slug' => 'oncology']);

    $this->actingAs(userWithPermissions(['centre.view']))
        ->get('/admin/centres')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('centres.data', 1)
            ->where('centres.data.0.slug', 'oncology')
        );
});

it('lets a user with the permission create a centre', function () {
    $this->actingAs(userWithPermissions(['centre.view', 'centre.create']))
        ->post('/admin/centres', ['title' => 'Allowed Centre', 'slug' => 'allowed-centre'])
        ->assertRedirect();

    $this->assertDatabaseHas('centres', ['slug' => 'allowed-centre']);
});

it('seeds every centre permission and grants them to the admin role', function () {
    $this->seed(\Modules\CORE\Database\Seeders\AccessControlSeeder::class);

    foreach (['view', 'create', 'update', 'delete'] as $action) {
        $this->assertDatabaseHas('permissions', ['name' => "centre.{$action}", 'guard_name' => 'web']);
    }

    $admin = \Spatie\Permission\Models\Role::findByName('admin', 'web');

    expect($admin->hasPermissionTo('centre.view'))->toBeTrue();
    expect($admin->hasPermissionTo('centre.create'))->toBeTrue();
    expect($admin->hasPermissionTo('doctor-leave.view'))->toBeTrue();
});
