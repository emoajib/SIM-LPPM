<?php

use App\Services\Installer\InstallationService;

/**
 * Regression: BC-19 — Installer publik /install dapat diakses tanpa login pada aplikasi terpasang
 */
it('BC-19: unauthenticated GET /install on installed app does not expose the wizard', function () {
    // TestCase guarantees storage/app/.installed exists (installed state).
    $this->get('/install')->assertRedirect(route('dashboard'));
});

it('BC-19: app:install-run refuses to run on an installed app', function () {
    $service = new class extends InstallationService
    {
        public function isInstalled(): bool
        {
            return true;
        }

        public function getInstallationConfig(): array
        {
            return ['institution' => ['name' => 'X']];
        }
    };
    app()->instance(InstallationService::class, $service);

    $this->artisan('app:install-run')
        ->expectsOutputToContain('already installed')
        ->assertExitCode(1);
});
