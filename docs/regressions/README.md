# Bug Class Registry (BC-xx)

Registry ini adalah **memori jangka panjang** bug yang pernah terjadi di SIM-LPPM.
Tujuannya bukan mencatat setiap typo, tetapi **kelas bug** yang bisa berulang di
halaman/modul baru. Tiap kelas memiliki:
- **Gejala** yang terlihat user,
- **Akar masalah** di kode,
- **Perbaikan** (commit + file),
- **Penjaga** (test/lint command yang akan gagal bila bug kembali),
- **Aturan** yang mencegah pengulangan,
- **Kasus** (tanggal & lokasi).

## Cara pakai
- Sebelum mengerjakan fitur baru: `php artisan history:brief <area>` (lihat BC relevan).
- Saat menemukan bug: `php artisan bug:capture "gejala" --area=<area>` → buat entri baru + stub test + `dev_events`.
- Retensi memori: `php artisan observability:prune --dry-run` (terjadwal harian 03:30; hanya menghapus `dev_events` lama dan `error_signatures` berstatus fixed/ignored).
- Saat memperbaiki: commit dengan suffix `[BC-xx]` dan body berisi *Why / BC / Test*.
- Saat menambah test: tandai docblock `Regression: BC-xx`.
- CI menjalankan `php artisan regression:check` (dua arah registry ↔ test).

## Kelas bug yang sudah terbukti berulang

| Kode | Kelas | Penjaga utama |
|---|---|---|
| BC-01 | Theme boundary leak (halaman blank, tab modern di klasik, redirect hilang) | `theme:check`, `ModernPageParityTest` |
| BC-02 | Active role vs stored role (`hasRole` bypass, superadmin 0 data) | `activeHasRole` lint, `ActiveRoleAuthorizationTest` |
| BC-03 | UI ↔ API drift (field hilang → UI kosong/blank) | kontrak snapshot React↔API |
| BC-04 | State-machine UI leak (tombol/aksi muncul di status yang salah) | `ReportSecurityAndLifecycleTest` |
| BC-05 | Mass assignment / silent data loss | `BC05MassAssignmentTest`, `$fillable` audit |
| BC-06 | IDOR / BOLA (akses data milik orang lain) | `LetterLinkedRequestBolaTest`, `ModernAccessBolaTest`, policy test |
| BC-07 | Stale build asset (deploy tanpa `npm run build`) | `BC07StaleBuildTest`, BC-07 commit-level di CI |
| BC-08 | Workflow dead-end (LPJ–amandemen, surat saat modul off) | `FinancialApprovalTest`, `LetterModuleGatingTest` |
| BC-09 | Artefak copy/placeholder AI (teks liar di UI, marker generik) | `copy:check`, `ModernBreadcrumbTest`, `CopyCheckTest` |
| BC-10 | Alpine `$watch` string dot-path (directive queue mati, modal read-only) | `BC10AlpineDotPathWatchTest`, `BudgetCapManagerTest` |
| BC-11 | Modal tertutup backdrop (stacking context .page-body/.card, klik jatuh ke backdrop) | `BC11ModalStackingContextTest` |
| BC-12 | Navbar tema modern menutupi header modal (z-index 2147483647 di atas modal 1055) | `BC12ModalNavbarZIndexTest` |
| BC-13 | Utility Tailwind (grid-cols-*) kalah dari `.grid` Tabler unlayered → form gepeng & overflow horizontal | `BC13TailwindGridLayerTest` |
| BC-14 | Upload deferred Livewire tidak tersimpan (maskot/logo/avatar kembali default) | `BC14Test`, `AppearanceMascotTest` |
| BC-15 | Nomor urut tabel melompat setelah filter klien & selector `[data-scheme]` mengenai baris tabel | `BC15Test`, `DashboardProposalTableTest` |
| BC-16 | Logo navbar tidak kontras dengan background gradasi biru gelap tema modern | `BC16Test` |
| BC-17 | Logo navbar tidak terlihat / warna putih logo hilang di tema modern | `BC17Test` |
| BC-18 | Kartu Riwayat Tri Dharma Terakhir hanya menampilkan placeholder statis | `BC18Test` |
| BC-19 | Installer publik `/install` dapat diakses tanpa login pada aplikasi terpasang | `BC19Test`, guard `isInstalled` Wizard+command, `InstallerMiddleware` terdaftar |
| BC-20 | Akun hasil import dibuat dengan password default yang diketahui publik | `BC20Test`, `must_change_password` + `EnsurePasswordChanged`, seeder gagal-keras |
| BC-21 | Login mengautentikasi sesi sebelum tantangan 2FA selesai | `BC21Test`, validasi tanpa login di `Login` |
| BC-22 | Usulan rejected reviewer dianggap terminal padahal aturan kampus tetap didanai setelah revisi | `BC22Test`, `RektorRecapTest`, `RejectedReviewRecoveryTest`, flag `reviewer_reject_as_revision` |
| BC-23 | Undefined variable $modalConfig (View: two-factor.blade.php) | `BC23Test` |
| BC-24 | Media NOT FOUND padahal file ada: folder path berubah saat nama/identity user berubah | `BC24Test`, `media:migrate-paths` (relocated search) |
| BC-25 | Kepala LPPM tidak bisa memutuskan usulan REJECTED rekomendasi reviewer | `BC25Test`, `decideReviewerRejected`, `DecideRejectedProposalAction` |

Detail tiap kelas: lihat file `BC-0x-*.md`.

Status kesehatan (BC × penjaga × commit terakhir):
`php artisan regression:health` (tabel) atau `--json` untuk tooling.
