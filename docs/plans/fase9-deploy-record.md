# Fase 9 — Deploy Produksi 18 Desember 2026 (BC-24 + BC-25)

Deploy gabungan dua commit melalui `update_production.sh` (satu-satunya jalur deploy):

| Item | Detail |
|---|---|
| Rentang | `2e7e1377` (BC-23) → `197c5774` (BC-25), fast-forward, 24 file |
| Commit | `e0364cd1` fix(media): path media immutable berbasis model_id [BC-24]; `197c5774` fix(kepala-lppm): keputusan atas usulan REJECTED rekomendasi reviewer [BC-25] |
| Backup storage | Tarball baru terbuat; retensi menghapus `backup-20261217-091521.tar.gz` (simpan 3 terbaru) |
| Snapshot DB | `pre-migrate-20261218_103849.sql.gz` (1,7 MB); retensi menghapus 1 snapshot lama |
| Migrasi DB | Tidak ada migrasi baru di kedua commit — *Nothing to migrate* |
| Migrasi path media | 776 record: **776 dipindah, 0 tidak ditemukan, 0 error** ke skema `{collection}/{model_id}/{media_id}` (folder `conversions/` ikut tersalin, file utama terverifikasi ukuran sama) |
| Tahap lain script | Patching TKT levels sukses; cache ter-rebuild; rate limiter dibersihkan; dev event deploy tercatat |
| Smoke test | 6/6 (302 untuk halaman ber-auth adalah perilaku normal; login & health-check 200) |
| Checklist keamanan | `.env` dan `.git/HEAD` tidak terekspos dari luar; folder backup 404; `phpinfo.php` & `database.sqlite` 404; permission `.env` 600 dan folder backup 700; tidak ada `.sql`/`.zip` di root proyek |

## Verifikasi pasca-deploy

- `git log -1` di produksi: `197c5774`.
- Pemindaian independen seluruh tabel media terhadap disk: **missing count: 0**.
- Pencarian file contoh berdasarkan direktori media-id menghasilkan tepat satu salinan pada path skema baru (pola `{collection}/{model_id}/{media_id}/{file_name}`); path folder identity lama menjawab 404 dari web — sesuai harapan karena seluruh file sudah berpindah skema.
- URL langsung path baru dan `/logo.png` menjawab HTTP 200.

## Catatan temuan log

Checklist script memberi peringatan "ada ERROR/exception di 50 baris terakhir laravel.log". Penelusuran menunjukkan satu-satunya entry adalah penolakan unduhan bertanda tangan kedaluwarsa bertanggal 17 Desember (perilaku benar dari controller download, bukan error deploy). Pemeriksaan khusus timestamp 18 Desember untuk level ERROR ke atas menghasilkan nol baris — tidak ada error baru dari deploy ini.

## Rollback (bila diperlukan)

- Kegagalan di tengah script ditangani trap script (situs dinyalakan kembali otomatis).
- Database: pulihkan dari snapshot pra-migrasi di atas melalui prosedur standar `app:restore-backup`.
- Kode berhenti di rentang ini aman tertinggal ter-deploy karena migrasi media bersifat idempotent — menjalankan ulang `media:migrate-paths` melewati file yang sudah di path baru.

## Status lanjutan

- UAT browser Kepala LPPM (tiga antrean persetujuan akhir, tombol keputusan REJECTED reviewer di tema klasik & modern, satu unduhan dokumen lewat UI) diserahkan ke pengguna setelah deploy ini.
- URL `/storage/...` lama berbasis folder identity yang mungkin tersimpan di luar aplikasi kini 404 (diharapkan); seluruh URL yang dihasilkan aplikasi otomatis memakai skema path baru.
