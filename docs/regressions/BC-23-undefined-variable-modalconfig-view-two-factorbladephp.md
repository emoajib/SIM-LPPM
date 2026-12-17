# BC-23 — Undefined variable $modalConfig (View: two-factor.blade.php)

**Gejala:** Undefined variable $modalConfig (View: two-factor.blade.php)

**Akar masalah:** Blade mengacu $modalConfig yang tidak didefinisikan; blok modal memakai $slot kosong (tidak ada komponen anak)

**Perbaikan:**
- hapus blok modal @if ($showModal) yang mengacu $modalConfig
- bersihkan properti dead code `$showModal` dan `$showVerificationStep` di
  `App\Livewire\Settings\TwoFactor` (properti tidak dipakai blade; method
  `showVerificationIfNecessary()`, `resetVerification()`, dan
  `getModalConfigProperty()` hanya menopang properti tersebut)

**Catatan test:** test BC-23 disesuaikan setelah cleanup (render komponen
utama); assertion reproduksi (set `showModal = true`) tidak lagi mungkin
karena properti sudah dihapus.

**Penjaga:**
- `tests/Feature/Regression/BC23Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-23` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-17 — area `settings`
