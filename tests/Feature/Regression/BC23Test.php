<?php

/**
 * Regression: BC-23 — Undefined variable $modalConfig (View: two-factor.blade.php)
 *
 * Bersihkan (cleanup) properti dead code `$showModal`/`$showVerificationStep`
 * di `App\Livewire\Settings\TwoFactor` — blok modal yang mengacu `$modalConfig`
 * sudah dihapus. Test ini memastikan halaman settings dua-factor tetap
 * dirender OK tanpa variabel `$modalConfig` yang didefinisikan.
 */

use App\Models\User;
use Laravel\Fortify\Features;
use Livewire\Livewire;

beforeEach(function () {
    if (! Features::canManageTwoFactorAuthentication()) {
        $this->markTestSkipped('Two-factor authentication is not enabled.');
    }

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);
});

it('BC-23: Undefined variable $modalConfig (View: two-factor.blade.php)', function () {
    $user = User::factory()->withoutTwoFactor()->create();

    Livewire::actingAs($user)
        ->test('settings.two-factor')
        ->assertOk();
});
