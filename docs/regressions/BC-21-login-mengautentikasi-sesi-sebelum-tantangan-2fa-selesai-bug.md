# BC-21 — Login mengautentikasi sesi sebelum tantangan 2FA selesai (bug laten saat fitur diaktifkan)

**Gejala:** Login mengautentikasi sesi sebelum tantangan 2FA selesai (bug laten saat fitur diaktifkan)

**Akar masalah:** Auth::attempt di Login sebelum redirect two-factor-challenge tanpa logout

**Perbaikan:**
- Validasi kredensial tanpa login, challenge dulu, Auth::login hanya setelah kode valid

**Penjaga:**
- `tests/Feature/Regression/BC21Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-21` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-16 — area `auth`
