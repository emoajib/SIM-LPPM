<?php

namespace App\Support\MediaLibrary;

use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\PathGenerator\PathGenerator;

/**
 * Folder media: `{collection}/{model_id}/{media_id}`.
 *
 * Sengaja memakai `model_id` (primary key immutable milik model pemilik)
 * sebagai segmen folder. Sebelumnya segmen folder dibangun dari
 * `identity_id` + slug nama user submitter — keduanya mutable. Perubahan
 * nama/identity setelah upload membuat path hasil hitung berbeda dari
 * lokasi fisik file (BC-24: media dilaporkan NOT FOUND padahal ada),
 * dan generator memicu query relasi user+identity di setiap panggilan.
 * File lama di folder identity/legacy dipindahkan oleh
 * `media:migrate-paths` (pencarian via MediaPathResolver).
 */
class CustomPathGenerator implements PathGenerator
{
    public function getPath(Media $media): string
    {
        return $this->getBasePath($media).'/';
    }

    public function getPathForConversions(Media $media): string
    {
        return $this->getBasePath($media).'/conversions/';
    }

    public function getPathForResponsiveImages(Media $media): string
    {
        return $this->getBasePath($media).'/responsive-images/';
    }

    protected function getBasePath(Media $media): string
    {
        $collection = $media->collection_name;
        $ownerSegment = $this->ownerSegment($media);

        if ($ownerSegment === '') {
            return "{$collection}/{$media->id}";
        }

        return "{$collection}/{$ownerSegment}/{$media->id}";
    }

    private function ownerSegment(Media $media): string
    {
        $raw = trim((string) ($media->model_id ?? ''));

        if ($raw === '') {
            return '';
        }

        $segment = preg_replace('/[^A-Za-z0-9_-]+/', '-', $raw) ?? '';

        return trim($segment, '-');
    }
}
