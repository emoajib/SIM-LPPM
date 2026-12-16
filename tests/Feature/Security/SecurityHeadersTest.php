<?php

use App\Constants\PdfConstants;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('sends baseline security headers on web responses', function () {
    $this->get('/health-check')
        ->assertOk()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeaderMissing('Content-Security-Policy')
        ->assertHeader('Content-Security-Policy-Report-Only');
});

it('sanitizes PDF font families to the allowlist', function () {
    expect(PdfConstants::sanitizeFontFamily('Arial, Helvetica, sans-serif'))
        ->toBe('Arial, Helvetica, sans-serif')
        ->and(PdfConstants::sanitizeFontFamily('Arial}; body {background:url(http://evil.example)'))
        ->toBe('Arial')
        ->and(PdfConstants::sanitizeFontFamily('totally-unknown-font'))
        ->toBe('Arial, Helvetica, sans-serif');
});
