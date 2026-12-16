<?php

/**
 * Regression: BC-21 — Login mengautentikasi sesi sebelum tantangan 2FA selesai (bug laten saat fitur diaktifkan)
 */
use App\Livewire\Auth\Login;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('BC-21: login with enabled 2FA stays guest until the challenge is completed', function () {
    $user = User::factory()->create();
    $user->forceFill([
        'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();
    expect(session('login.id'))->toBe($user->id);
});

it('BC-21: privileged account without 2FA is routed to 2FA setup after login', function () {
    $this->seed(RoleSeeder::class);

    $user = User::factory()->create();
    $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null])->save();
    $user->assignRole('admin lppm');

    Livewire::test(Login::class)
        ->set('email', $user->email)
        ->set('password', 'password')
        ->call('login')
        ->assertRedirect(route('two-factor.show'));

    $this->assertAuthenticatedAs($user);
});
