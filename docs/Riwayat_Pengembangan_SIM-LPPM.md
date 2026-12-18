# Riwayat Pengembangan SIM-LPPM (2024-2026)

**Proyek:** SIM-LPPM ITSNU  
**Repository:** github.com/emoajib/SIM-LPPM (branch `main`)  
**Produksi:** https://sim-lppm.itsnupekalongan.ac.id  
**Terakhir update:** 2026-12-18

---

## Ringkasan Eksekutif

Aplikasi SIM-LPPM telah melewati transformasi besar dari sistem klasik (Livewire + Blade) ke sistem **hybrid modern** (React + Vite untuk aksi sering, Livewire untuk alur kompleks). Selama 2024-2026, **12 gelombang (Wave 0-12)** diselesaikan dengan 1014 test passing (per 18 Des 2026), CI 4-pipeline hijau, registry regresi 25 kelas bug (BC-01..BC-25), dan deploy produksi berulang yang sukses.

---

## Timeline Per Gelombang

### Wave 0 — Fondasi (Sebelum 2026)
- Laravel 11 → 12 upgrade
- Spatie Permission + MediaLibrary setup
- Baseline test: 487 passed

### Wave 1 — Stabilisasi Lokal (2026-10 - early Nov)
- Proposal detail blank fix (map key → array)
- Active role check (`activeHasRole` bukan `hasRole`)
- Verifikasi Luaran: team-member scoping, UI role gating
- Classic redirect untuk route modern-only

### Wave 2 — Kontrak Tema (Nov 2026)
- Enum `Theme` + `is_modern_theme()` terpusat
- `theme:check`, `modern:check`, `regression:check` commands
- Registry halaman modern (`config/modern-pages.php`)
- `copy:check` (Vetted by SOSIOMEN header)
- Build verify adaptif (BC-07)

### Wave 3 — Gap Paritas Modern (Nov 2026)
- Filter sub-modul modern (status, tahun, skema, fakultas, prodi, peran)
- Status Laporan Akhir dari `meta.stats`
- ModuleSubpageIndex komponen generik
- RoleThemeSmokeTest: 8 peran × 2 tema × 9 halaman
- Kontrak React ↔ API (ModernProposalShowContractTest, ModernFilterContractTest)

### Wave 4 — Engineering Memory (Nov 2026)
- `history:brief`, `codebase:map`, `bug:capture`, `history:sync`
- `error_signatures` + `dev_events` tabel permanen
- `observability:prune`, `logs:prune` terjadwal
- `changelog:build`, `digest:weekly`, `regression:health`

### Wave 5 — Deploy Produksi (16 Nov 2026)
- **Deploy pertama**: `9b8d9724` → `6a53ca53` (61 commit, 368 file)
- Migrasi batch 38: `error_signatures`, `dev_events`
- Snapshot DB pra-migrasi (`db:snapshot --label=pre-migrate`)
- Hardened `update_production.sh`: trap EXIT, `--ff-only`, tree guard, preflight mysqldump
- Checklist keamanan 10 item otomatis
- Smoke test 6 URL + verifikasi manual 4 halaman × 2 tema
- `GITHUB_TOKEN` aktif → `history:sync` jalan
- `budget-caps:audit` lolos

### Wave 6 — Dokumentasi & Kebersihan (Nov 2026)
- Gap analysis modern vs classic
- Arsip dokumen usang
- Master plan konsolidasi
- BC registry (BC-01..BC-09)

### Wave 7 — Analisa Modernisasi Lanjutan (Nov 2026)
- `docs/plans/fase7-analisa-modernisasi.md`: 10 item → 6 dikerjakan (7A-7E), 3 ditunda, 1 dikeluarkan
- `docs/plans/backlog-modernisasi-30-47.md`: triase 16 item (#30-#47)
- Revisi: Tabler bukan lucide, DashboardIndex dihapus

### Wave 8 — Penutup (16 Nov 2026)
- Flaky test `ContractManagerTest` diperbaiki (PostgreSQL CI stabil)
- Sentry integration kode lengkap (butuh DSN di .env)
- Semua CI hijau: Test & Quality, MySQL, PostgreSQL, Security

### Wave 9 — UI Settings & Tabel Dashboard (BC-13..BC-15, 20–22 Nov 2026)
- BC-13: overflow horizontal `/settings/*` — `.grid` Tabler unlayered mengalahkan utility Tailwind; maskot banner bisa diganti dari UI + 3 preset ukuran; avatar default per gender dari Pengaturan › Tampilan; field ORCID dihapus (tidak ada kolom DB); `photo_url` API diperbaiki
- BC-14: maskot tetap default setelah upload (berkas tersimpan langsung saat dipilih)
- Deploy produksi 22 Nov via `update_production.sh` (`f3d91416` → `96d1da59`, snapshot DB, smoke 6/6, checklist keamanan)
- BC-15: nomor urut tabel dashboard tidak lagi melompat setelah filter klien; tabel memuat 50 baris + *Muat 50 lagi* (s.d. 500)

### Wave 10 — Hardening Keamanan (BC-16..BC-21, Nov–Des 2026)
- BC-16/BC-17: logo navbar kontras/terlihat di tema modern bergradasi gelap
- BC-18: kartu Riwayat Tri Dharma Terakhir tidak lagi placeholder statis
- BC-19: installer publik `/install` terkunci pada aplikasi terpasang
- BC-20: akun hasil import tidak lagi berpassword default publik (`must_change_password`)
- BC-21: login tidak lagi mengautentikasi sesi sebelum tantangan 2FA selesai

### Wave 11 — Aturan Reviewer Baru & Rekap Rektor (BC-22, 16 Des 2026)
- Rekomendasi `rejected` reviewer = wajib perbaikan, bukan veto final: semua-approved → `APPROVED`, selain itu → `REVISION_NEEDED` (flag `reviewer_reject_as_revision` default ON sebagai jalur rollback)
- Label UI "Tidak layak dalam bentuk saat ini — wajib perbaikan" / "Ditolak (wajib revisi)", kartu Jendela Perbaikan Usulan, Recovery historis satu-per-satu oleh Admin LPPM (`admin-lppm.rejected-recovery`), dan Rekap Rektor read-only (layar + PDF/Excel)
- Commit `6efd89a9`; CI 4 pipeline hijau

### Wave 12 — Integritas Media & Keputusan Kepala LPPM (BC-23..BC-25, 17–18 Des 2026)
- BC-23: blok modal two-factor yang mengacu `$modalConfig` tak terdefinisi dihapus beserta properti dead code pendukungnya (`8443e9e2`, `2e7e1377`); ter-deploy 17 Des
- BC-24: audit media menemukan 29 record NOT FOUND semu — folder media dibangun dari `identity_id` + slug nama user yang mutable, sehingga perubahan nama/identity setelah upload membuat path hitung berbeda dari lokasi fisik (27 file dipulihkan ke folder aktifnya, 1 avatar dari salinan identik, 1 record logo yatim dibersihkan). Fix permanen: folder media `{collection}/{model_id}/{media_id}` + `media:migrate-paths` idempotent berbasis `MediaPathResolver` (`e0364cd1`)
- BC-25: Kepala LPPM kini dapat memutuskan usulan REJECTED rekomendasi reviewer di antrean persetujuan akhir (kembalikan untuk perbaikan / tolak final tercatat; origin pejabat tetap tertutup), usulan semua-approved langsung masuk antrean persetujuan akhir, paritas tema modern via flag `can_decide_rejected` (`197c5774`)
- Deploy gabungan 18 Des (`2e7e1377` → `197c5774`): backup + snapshot DB, 776 media termigrasi ke skema baru (0 tidak ditemukan, 0 error), smoke 6/6, checklist keamanan hijau — detail di `docs/plans/fase9-deploy-record.md`

---

## Metrik Kode (18 Des 2026)

| Metrik | Nilai |
|---|---|
| Test | 1014 passed, 6 skipped, 0 failed |
| Assertions | 3,305 |
| PHPStan Level 5 | 0 error |
| Laravel Pint | passed |
| Theme check | OK |
| Modern check | OK |
| Regression check | OK |
| Copy check | OK |
| Route cache | OK |
| CI pipelines | 4/4 hijau |

---

## Arsitektur Hybrid Modern

```
┌─────────────────────────────────────────────────────┐
│                   LAYOUT (Blade)                    │
│  - Navbar, Sidebar, Footer (shared)                 │
│  - Theme switcher (cookie + session)                │
└──────────────────┬──────────────────────────────────┘
                   │
        ┌──────────┴──────────┐
        ▼                     ▼
┌───────────────┐     ┌───────────────┐
│   Tema Klasik │     │   Tema Modern │
│  (Livewire)   │     │    (React)    │
├───────────────┤     ├───────────────┤
│ Semua alur    │     │ Index/List:   │
│ tulis kompleks│     │ - Proposal    │
│ - Create/Edit │     │ - Pengabdian  │
│ - Approval    │     │ - Verifikasi  │
│ - Surat       │     │ - Daily Note  │
│ - Settings    │     │ - Laporan     │
└───────────────┘     └───────────────┘
        │                     │
        └──────────┬──────────┘
                   ▼
┌─────────────────────────────────────────────────────┐
│              SHARED BACKEND (Laravel)               │
│  - API: /api/v1/proposals, /api/v1/verifikasi-luaran │
│  - Policy: ProposalPolicy, LaporanPolicy (BC-06)    │
│  - Auth: Spatie Permission + ActiveRoleMiddleware   │
│  - Media: Spatie MediaLibrary                       │
└─────────────────────────────────────────────────────┘
```

---

## Bug Class Registry (BC-01..BC-25)

| BC | Judul | Status | Test Penjaga |
|---|---|---|---|
| BC-01 | Theme Boundary (URL, auth, data shape) | ✅ | 9 test kelas |
| BC-02 | Active Role vs All Roles | ✅ | ActiveRoleAuthorizationTest |
| BC-03 | UI/API Drift (serialization) | ✅ | ModernProposalShowContractTest |
| BC-04 | State Machine UI (submit/approve) | ✅ | ReportSecurityAndLifecycleTest |
| BC-05 | Mass Assignment (fillable) | ✅ | BC05MassAssignmentTest |
| BC-06 | IDOR/BOLA (otorisasi) | ✅ | ModernAccessBolaTest, ReportSecurityAndLifecycleTest |
| BC-07 | Stale Build (public/build) | ✅ | BC07StaleBuildTest, DeployScriptTest |
| BC-08 | Workflow Dead End (redirect) | ✅ | ThemeParityTest |
| BC-09 | AI Copy Artifact (header) | ✅ | CopyCheckTest |
| BC-10 | Alpine `$watch` string dot-path | ✅ | BC10AlpineDotPathWatchTest |
| BC-11 | Modal tertutup backdrop (stacking context) | ✅ | BC11ModalStackingContextTest |
| BC-12 | Navbar modern menutupi header modal (z-index) | ✅ | BC12ModalNavbarZIndexTest |
| BC-13 | Utility Tailwind kalah dari `.grid` Tabler unlayered | ✅ | BC13TailwindGridLayerTest |
| BC-14 | Upload deferred Livewire tidak tersimpan | ✅ | BC14Test |
| BC-15 | Nomor urut tabel melompat setelah filter klien | ✅ | BC15Test, DashboardProposalTableTest |
| BC-16 | Logo navbar tidak kontras di gradasi gelap modern | ✅ | BC16Test |
| BC-17 | Logo navbar tidak terlihat di tema modern | ✅ | BC17Test |
| BC-18 | Kartu Riwayat Tri Dharma placeholder statis | ✅ | BC18Test |
| BC-19 | Installer publik tanpa login di aplikasi terpasang | ✅ | BC19Test |
| BC-20 | Password default publik akun hasil import | ✅ | BC20Test |
| BC-21 | Sesi terautentikasi sebelum 2FA selesai | ✅ | BC21Test |
| BC-22 | Rejected reviewer dianggap terminal | ✅ | BC22Test, RejectedReviewRecoveryTest, RektorRecapTest |
| BC-23 | Undefined variable `$modalConfig` (two-factor) | ✅ | BC23Test |
| BC-24 | Media NOT FOUND: folder path dari data mutable | ✅ | BC24Test |
| BC-25 | Kepala LPPM tak dapat memutuskan REJECTED reviewer | ✅ | BC25Test |

Registry kanonis (judul lengkap + penjaga tiap kelas): `docs/regressions/README.md`; detail akar masalah & perbaikan per kelas: `docs/regressions/BC-*.md`.

---

## Deploy Produksi — Checklist Final (16 Nov 2026)

| Item | Status | Detail |
|---|---|---|
| Kode deploy | ✅ | `6a53ca53` = `origin/main` |
| Migrasi | ✅ | Batch 38 (`error_signatures`, `dev_events`) |
| Snapshot DB | ✅ | `pre-migrate-20261116_135905.sql.gz` |
| Smoke test | ✅ | 6 URL (home, login, dashboard, research, cs, health) |
| Verifikasi manual | ✅ | 4 halaman × 2 tema (verifikasi luaran, daily-note, IKU) |
| Checklist keamanan | ✅ | 10 item (1 file sampah dibersihkan) |
| `GITHUB_TOKEN` | ✅ | `history:sync` 50 commit + 20 run |
| `budget-caps:audit` | ✅ | Index OK, 0 duplikat, 3 baris |
| Paket dev | ✅ | `laravel/boost`, `phpunit` tidak installed; `browser.log` tidak ada |
| Sentry | ⚠️ | Kode siap, butuh `SENTRY_DSN` di `.env` |
| Flaky test | ✅ | `ContractManagerTest` diperbaiki |

---

### Deploy Lanjutan

| Tanggal | Rentang | Isi | Catatan |
|---|---|---|---|
| 22 Nov 2026 | `f3d91416` → `96d1da59` | BC-13, BC-14, avatar gender, maskot | Snapshot DB pra-migrasi, smoke 6/6, checklist keamanan |
| 17 Des 2026 | s.d. `2e7e1377` | BC-23 (two-factor) | Deploy via `update_production.sh`, fast-forward bersih |
| 18 Des 2026 | `2e7e1377` → `197c5774` | BC-24 + BC-25 | Migrasi massal 776 media (0/0), `missing count: 0`; detail: `docs/plans/fase9-deploy-record.md` |

---

## Pelajaran Anti-Regresi

Pola kegagalan yang pernah terjadi dan penjaga wajibnya — baca sebelum menyentuh area terkait:

1. **Jangan bangun path/identifier dari data mutable.** Nama user, identity_id, dan judul berubah; path media yang dibangun darinya rusak senyap (BC-24). Pakai primary key immutable, dan migrasi data lewat perintah idempotent yang mencari lokasi lama (resolver) lalu terverifikasi hitungan.
2. **Cek empat permukaan setiap menyentuh komponen usulan.** Research × Pengabdian × tema klasik × tema modern — termasuk halaman daftarnya, bukan hanya detail (BC-25, BC-08, BC-01). Gap yang disengaja wajib dicatat di `docs/plans/gap-analysis-modern-classic.md`.
3. **Setiap status wajib punya aktor dan aksi yang jelas di UI.** State machine tanpa permukaan keputusan adalah bug laten (BC-25, BC-04). Saat menambah status/aksi, periksa daftar × detail × API per peran.
4. **Otorisasi memakai active role di semua lapisan.** Blade, komponen server, API, dan policy sama-sama memeriksa `activeHasRole()`/permission module — `hasRole()` (semua role tersimpan) adalah bypass pada konteks multi-role (BC-02, BC-25).
5. **Blok UI yang dihapus membawa dead code-nya ikut bersih.** Properti/method tak terpakai yang tertinggal memicu error variabel tak terdefinisi di render berikutnya (BC-23). Verifikasi dengan test render komponen.
6. **Deploy hanya lewat `update_production.sh`, dan migrasi data harus idempotent.** Perintah massal wajib aman dijalankan ulang dan buktinya berupa hitungan (missing count, smoke, checklist) — bukan asumsi sukses.

Alur kerja pencegahnya sudah terpasang di tooling: bug baru selalu diawali `php artisan bug:capture` (entri BC + test yang gagal dulu), sebelum menyentuh modul jalankan `php artisan history:brief <area>`, dan setiap fase selesai Riwayat ini + Project Status AGENTS.md diperbarui dalam commit yang sama.

---

## Cara Deploy Berikutnya

```bash
# Di server cPanel
cd /home/simlppmi/sim-lppm
bash update_production.sh
```

Script menangani: backup → maintenance → git pull --ff-only → composer → migrate → cache → permission → smoke test → checklist keamanan → up.

---

## Konfigurasi Produksi (`.env`)

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://sim-lppm.itsnupekalongan.ac.id

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=simlppmi_sim_lppm
DB_USERNAME=simlppm
DB_PASSWORD=<rahasia>

# Sentry (opsional - kode sudah siap)
# SENTRY_DSN=https://xxx@sentry.io/xxx
# SENTRY_ENVIRONMENT=production
# SENTRY_RELEASE=auto-dari-deploy-script

# GitHub (untuk history:sync)
GITHUB_TOKEN=<fine-grained-token-scope:actions:read,contents:read>

# Queue
QUEUE_CONNECTION=sync

# Cache
CACHE_STORE=file
```

---

## Perintah Berguna

```bash
# Observability
php artisan history:brief modern           # ringkasan area
php artisan history:sync                   # tarik commit + CI ke dev_events
php artisan history:brief deploy           # konteks deploy
php artisan budget-caps:audit --dry-run    # cek index budget
php artisan logs:prune --dry-run           # cek rotasi log
php artisan observability:prune --dry-run  # cek retensi dev_events/error_signatures
php artisan db:snapshot --dry-run          # cek snapshot DB

# Deploy
php artisan rate-limiter:clear --force
php artisan config:clear
php artisan test                           # harus 0 failed

# Rollback
git revert <sha>                           # per commit
# restore DB dari storage/app/backup/pre-migrate-*.sql.gz
```

---

## File Penting

| File | Deskripsi |
|---|---|
| `update_production.sh` | Script deploy hardened (satu-satunya jalur) |
| `docs/plans/fase8-deploy-record.md` | Catatan deploy 16 Nov 2026 |
| `docs/plans/fase9-deploy-record.md` | Catatan deploy 18 Des 2026 (BC-24 + BC-25) |
| `docs/plans/fase7-analisa-modernisasi.md` | Analisa modernisasi lanjutan |
| `docs/plans/backlog-modernisasi-30-47.md` | Backlog item #30-#47 |
| `docs/plans/gap-analysis-modern-classic.md` | Paritas modern vs classic |
| `docs/plans/master-plan.md` | Master plan konsolidasi |
| `docs/regressions/BC-*.md` | Dokumentasi 25 kelas bug (BC-01..BC-25); indeks kanonis di `docs/regressions/README.md` |
| `config/modern-pages.php` | Registry halaman modern |
| `config/observability.php` | Konfigurasi error_signatures, dev_events, logs |
| `tests/Feature/Console/DeployScriptTest.php` | Guard script deploy |

---

## Kontak & Escalation

- **Repository:** github.com/emoajib/SIM-LPPM
- **Produksi:** sim-lppm.itsnupekalongan.ac.id
- **CI:** GitHub Actions (Test & Quality, MySQL, PostgreSQL, Security)
- **Monitoring:** `history:sync` (Senin 04:30), `logs:prune` (harian 04:00), `observability:prune` (harian 03:30)

---

*Diperbarui berkala dari riwayat commit, test, dan deploy — terakhir 2026-12-18.*