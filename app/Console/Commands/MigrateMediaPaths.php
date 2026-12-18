<?php

namespace App\Console\Commands;

use App\Support\MediaLibrary\MediaPathResolver;
use Illuminate\Console\Command;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MigrateMediaPaths extends Command
{
    protected $signature = 'media:migrate-paths
                            {--dry-run : Preview saja, tidak memindahkan file}
                            {--force : Jalankan tanpa konfirmasi}';

    protected $description = 'Migrasi file media ke path generator saat ini ({collection}/{model_id}/{media_id}). File di folder lama (identity user / modelslug-id8) ditemukan via MediaPathResolver lalu dipindahkan. Aman dijalankan berulang kali.';

    public function handle(): int
    {
        // Vetted by SOSIOMEN - Manual Review Required by Senior Engineer/Manager
        $isDryRun = $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('=== DRY RUN MODE — tidak ada file yang dipindahkan ===');
        } else {
            if (! $this->option('force') && ! $this->confirm('Migrasi akan memindahkan file secara fisik. Lanjutkan?')) {
                return self::FAILURE;
            }
        }

        $total = Media::count();
        $this->info("Memeriksa {$total} media records...");

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $moved = 0;
        $skipped = 0;
        $notFound = 0;
        $errors = 0;

        Media::chunk(50, function ($batch) use ($isDryRun, &$moved, &$skipped, &$notFound, &$errors, $bar) {
            foreach ($batch as $media) {
                $bar->advance();

                try {
                    $diskName = $media->disk && config("filesystems.disks.{$media->disk}")
                        ? $media->disk
                        : 'public';
                    $disk = Storage::disk($diskName);
                    $newRel = $media->getPathRelativeToRoot();

                    // Jika file sudah ada di path baru → skip
                    if ($disk->exists($newRel)) {
                        $skipped++;

                        continue;
                    }

                    // Cari file di lokasi lama/relocated mana pun (folder
                    // identity user lama, fallback modelslug-id8, atau
                    // folder lain berpola {collection}/*/{media_id}/{file}).
                    $resolved = MediaPathResolver::resolve($media);
                    $diskRoot = rtrim($disk->path(''), DIRECTORY_SEPARATOR);

                    if ($resolved === null || ! is_file($resolved) || ! str_starts_with($resolved, $diskRoot)) {
                        $notFound++;
                        $this->newLine();
                        $this->warn("  NOT FOUND | ID:{$media->id} | {$media->collection_name}/{$media->file_name}");

                        continue;
                    }

                    $sourceRel = str_replace('\\', '/', Str::after($resolved, $diskRoot.DIRECTORY_SEPARATOR));
                    $sourceDirRel = dirname($sourceRel);

                    if ($sourceDirRel === '.' || $sourceDirRel === '') {
                        $notFound++;
                        $this->newLine();
                        $this->warn("  NOT FOUND | ID:{$media->id} | {$media->collection_name}/{$media->file_name}");

                        continue;
                    }

                    $destDirRel = dirname($newRel);

                    if ($isDryRun) {
                        $this->newLine();
                        $this->line("  [DRY] MOVE: {$sourceRel}");
                        $this->line("          TO: {$newRel}");
                        $moved++;

                        continue;
                    }

                    if (! $disk->exists($destDirRel)) {
                        $disk->makeDirectory($destDirRel);
                    }

                    $copiedDestFiles = [];
                    $sourceFiles = $disk->allFiles($sourceDirRel);

                    foreach ($sourceFiles as $sourceFile) {
                        $subPath = Str::after($sourceFile, $sourceDirRel.'/');
                        $destFile = $destDirRel.'/'.$subPath;

                        if (! $disk->exists($destFile)) {
                            $disk->copy($sourceFile, $destFile);
                            $copiedDestFiles[] = $destFile;
                        }
                    }

                    // Verifikasi integritas file utama (ukuran sama dengan sumber)
                    $destMainAbs = $disk->path($newRel);

                    if (! is_file($destMainAbs) || filesize($resolved) !== filesize($destMainAbs)) {
                        $disk->delete($copiedDestFiles);
                        $errors++;
                        $this->newLine();
                        $this->error("  SIZE MISMATCH — rollback | {$sourceRel}");

                        continue;
                    }

                    // Hapus file lama setelah berhasil salin
                    $disk->delete($sourceFiles);

                    try {
                        $disk->deleteDirectory($sourceDirRel);
                    } catch (\Throwable) {
                        // Direktori kosong yang tertinggal dibersihkan di bawah.
                    }

                    $this->pruneEmptyParentDirectories($disk, $sourceDirRel, $media->collection_name);

                    $moved++;

                } catch (\Throwable $e) {
                    $errors++;
                    $this->newLine();
                    $this->error("  ERROR | ID:{$media->id} | ".$e->getMessage());
                }
            }
        });

        $bar->finish();
        $this->newLine(2);

        $this->info('=== Hasil Migrasi ===');
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['Sudah di path baru (skip)', $skipped],
                [($isDryRun ? 'Akan dipindah' : 'Berhasil dipindah'), $moved],
                ['Tidak ditemukan di manapun', $notFound],
                ['Error', $errors],
            ]
        );

        if (! $isDryRun && $moved > 0) {
            $this->info('Jalankan: php artisan optimize:clear');
        }

        return ($errors > 0) ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Hapus folder induk lama yang sudah kosong (mis. folder identity user
     * warisan), berhenti di level collection. Best-effort: folder yang
     * masih berisi tidak disentuh.
     */
    private function pruneEmptyParentDirectories(FilesystemAdapter $disk, string $sourceDirRel, string $collection): void
    {
        $parent = dirname($sourceDirRel);

        while ($parent !== '.' && $parent !== '' && $parent !== $collection) {
            if ($disk->directories($parent) !== [] || $disk->files($parent) !== []) {
                break;
            }

            try {
                $disk->deleteDirectory($parent);
            } catch (\Throwable) {
                break;
            }

            $parent = dirname($parent);
        }
    }
}
