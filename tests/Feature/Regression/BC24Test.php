<?php

/**
 * Regression: BC-24 — Media NOT FOUND padahal file ada: folder path berubah saat nama/identity user berubah
 *
 * Folder media dibangun dari `identity_id` + slug nama user yang mutable.
 * Perubahan nama/identity setelah upload membuat path hasil hitung
 * (`getPathRelativeToRoot()`) berbeda dari lokasi fisik file, sehingga
 * aplikasi melaporkan NOT FOUND padahal file ada.
 *
 * Fix: folder memakai `model_id` immutable
 * (`{collection}/{model_id}/{media_id}`) dan `media:migrate-paths`
 * memindahkan file dari folder lama/relocated ke path baru.
 */

use App\Models\Identity;
use App\Models\Proposal;
use App\Models\Research;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
});

function bc24Upload(): array
{
    $user = User::factory()->create(['name' => 'Mohammad Al Amin']);
    $identity = Identity::factory()->create([
        'user_id' => $user->id,
        'identity_id' => '0320037001',
        'type' => 'dosen',
    ]);

    $research = Research::factory()->create();
    Proposal::factory()->create([
        'submitter_id' => $user->id,
        'detailable_id' => $research->id,
        'detailable_type' => Research::class,
    ]);

    $file = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');
    file_put_contents($file->getPathname(), "%PDF-1.4\ntest content");

    $media = $research->addMedia($file)
        ->preservingOriginal()
        ->toMediaCollection('substance_file');

    return [$user, $identity, $research, $media];
}

it('BC-24: path media stabil setelah nama dan identity user berubah', function () {
    [$user, $identity, $research, $media] = bc24Upload();

    $expected = 'substance_file/'.$research->id.'/'.$media->id.'/doc.pdf';
    $pathBefore = $media->getPathRelativeToRoot();

    expect($pathBefore)->toBe($expected)
        ->and(Storage::disk('public')->exists($pathBefore))->toBeTrue();

    $user->update(['name' => "M. Al' Amin"]);
    $identity->update(['identity_id' => '9999999999']);

    $pathAfter = $media->fresh()->getPathRelativeToRoot();

    expect($pathAfter)->toBe($pathBefore)
        ->and(Storage::disk('public')->exists($pathAfter))->toBeTrue();
});

it('BC-24: media:migrate-paths memindahkan file dari folder identity lama ke path baru', function () {
    [, , $research, $media] = bc24Upload();

    $legacyPath = 'substance_file/0320037001-mohammad-al-amin/'.$media->id.'/doc.pdf';
    Storage::disk('public')->move($media->getPathRelativeToRoot(), $legacyPath);

    expect(Storage::disk('public')->exists($legacyPath))->toBeTrue()
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeFalse();

    $this->artisan('media:migrate-paths', ['--force' => true])->assertOk();

    $expected = 'substance_file/'.$research->id.'/'.$media->id.'/doc.pdf';

    expect($media->fresh()->getPathRelativeToRoot())->toBe($expected)
        ->and(Storage::disk('public')->exists($expected))->toBeTrue()
        ->and(Storage::disk('public')->get($expected))->toContain('test content')
        ->and(Storage::disk('public')->exists($legacyPath))->toBeFalse();
});
