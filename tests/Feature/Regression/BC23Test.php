<?php

/**
 * Regression: BC-23 — Undefined variable $modalConfig (View: two-factor.blade.php)
 *
 * Test penjaga untuk bug BC-23. Assertion ini sengaja GAGAL
 * sebelum fix (render dengan $showModal = true memicu
 * "Undefined variable $modalConfig") dan LULUS setelah fix
 * (blok modal yang mengacu $modalConfig dihapus).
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
        ->set('showModal', true)
        ->assertOk();
});
