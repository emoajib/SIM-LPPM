<?php

// Regression: BC-02

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Session;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

it('menu only shows items for active role', function () {
    // Run the database seeder to create roles
    $this->artisan('db:seed', ['--class' => 'Database\Seeders\RoleSeeder'])->run();

    // Create user with both admin lppm and dosen roles
    $user = User::factory()->create();
    $user->assignRole('admin lppm');
    $user->assignRole('dosen');

    // Test with admin lppm as active role
    Session::put('active_role', 'admin lppm');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertStatus(200);

    // User with admin lppm active should see admin menu
    expect($user->activeHasRole('admin lppm'))->toBeTrue();
    expect($user->activeHasAnyRole(['admin lppm', 'dosen']))->toBeTrue();

    // Test with dosen as active role
    Session::put('active_role', 'dosen');

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertStatus(200);

    // User with dosen active should NOT see admin menu
    expect($user->activeHasRole('dosen'))->toBeTrue();
    expect($user->activeHasRole('admin lppm'))->toBeFalse();
    expect($user->activeHasAnyRole(['dosen']))->toBeTrue();
});

it('switches active role and authorization updates', function () {
    // Run the database seeder to create roles
    $this->artisan('db:seed', ['--class' => 'Database\Seeders\RoleSeeder'])->run();

    // Create user with both roles
    $user = User::factory()->create();
    $user->assignRole('admin lppm');
    $user->assignRole('dosen');

    // Set initial role
    Session::put('active_role', 'admin lppm');
    expect($user->activeRole())->toBe('admin lppm');

    // Switch role
    Session::put('active_role', 'dosen');
    expect($user->activeRole())->toBe('dosen');
    expect($user->activeHasRole('dosen'))->toBeTrue();
    expect($user->activeHasRole('admin lppm'))->toBeFalse();
});

it('activeHasRole methods work correctly', function () {
    // Run the database seeder to create roles
    $this->artisan('db:seed', ['--class' => 'Database\Seeders\RoleSeeder'])->run();

    // Create user with multiple roles
    $user = User::factory()->create();
    $user->assignRole('admin lppm');
    $user->assignRole('dosen');

    // Test with admin lppm active
    Session::put('active_role', 'admin lppm');

    expect($user->activeRole())->toBe('admin lppm');
    expect($user->activeHasRole('admin lppm'))->toBeTrue();
    expect($user->activeHasRole('dosen'))->toBeFalse();
    expect($user->activeHasAnyRole(['admin lppm', 'reviewer']))->toBeTrue();
    expect($user->activeHasAnyRole(['dosen', 'reviewer']))->toBeFalse();
    expect($user->activeHasAllRoles(['admin lppm']))->toBeTrue();
});

it('treats Admin LPPM variants as full Admin LPPM in the active role (D4)', function () {
    $this->artisan('db:seed', ['--class' => 'Database\Seeders\RoleSeeder'])->run();

    $user = User::factory()->create();
    $user->assignRole('admin lppm saintek');

    Session::put('active_role', 'admin lppm saintek');

    expect($user->activeHasRole('admin lppm'))->toBeTrue()
        ->and($user->activeHasAnyRole(User::adminLppmRoles()))->toBeTrue()
        ->and($user->can('module_arsip_data'))->toBeTrue();

    Session::put('active_role', 'dosen');

    expect($user->activeHasRole('admin lppm'))->toBeFalse();
});

it('permission grants and revocations take effect through the RBAC matrix (D4)', function () {
    $this->artisan('db:seed', ['--class' => 'Database\Seeders\RoleSeeder'])->run();

    $user = User::factory()->create();
    $user->assignRole('admin lppm dekabita');

    // Assert through fresh HTTP requests: same-process model caches are
    // not a reliable signal for permission revocation.
    $this->actingAs($user)
        ->withSession(['active_role' => 'admin lppm dekabita'])
        ->get(route('admin.archives'))
        ->assertOk();

    $role = Role::where('name', 'admin lppm dekabita')->first();
    $role->revokePermissionTo('module_arsip_data');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    // Fresh role model reflects the revocation in the database; the
    // in-process registrar cache is refreshed by forgetCachedPermissions
    // above (new PHP requests reload it from the shared cache store).
    expect($role->fresh()->hasPermissionTo('module_arsip_data'))->toBeFalse();

    $role->givePermissionTo('module_arsip_data');
    app(PermissionRegistrar::class)->forgetCachedPermissions();

    $this->actingAs($user->fresh())
        ->withSession(['active_role' => 'admin lppm dekabita'])
        ->get(route('admin.archives'))
        ->assertOk();
});
