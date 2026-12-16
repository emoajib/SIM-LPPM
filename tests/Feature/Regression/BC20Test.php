<?php

/**
 * Regression: BC-20 — Akun hasil import dibuat dengan password default yang diketahui publik ('password')
 */
use App\Imports\SintaAuthorImport;
use App\Models\Institution;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('BC-20: Sinta import does not create accounts with the public default password', function () {
    $this->seed(RoleSeeder::class);

    (new SintaAuthorImport)->collection(new Collection([
        ['sinta_id' => '12345', 'nidn' => '0123456789', 'nama' => 'Dosen Uji'],
    ]));

    $user = User::where('email', '0123456789@lecturer.itsnu.ac.id')->firstOrFail();

    expect(Hash::check('password', $user->password))->toBeFalse()
        ->and($user->must_change_password)->toBeTrue();
});

it('BC-20: users flagged must_change_password are redirected to the password page', function () {
    $user = User::factory()->create();
    $user->forceFill(['must_change_password' => true])->save();

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertRedirect(route('settings.password'));

    $this->actingAs($user)
        ->get(route('settings.password'))
        ->assertOk();
});

it('BC-20: AdminUserSeeder refuses to seed privileged accounts without a strong initial password', function () {
    Institution::create(['name' => 'Institut Teknologi dan Sains Nahdlatul Ulama Pekalongan']);
    config(['admin.initial_password' => null]);
    cache()->forget('installer_admin_config');

    (new AdminUserSeeder)->run();
})->throws(RuntimeException::class);
