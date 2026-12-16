# BC-19 — Installer publik /install dapat diakses tanpa login pada aplikasi terpasang

**Gejala:** Installer publik /install dapat diakses tanpa login pada aplikasi terpasang

**Akar masalah:** Route install tanpa auth, InstallerMiddleware tidak terdaftar, Wizard dan app:install-run tidak memeriksa isInstalled

**Perbaikan:**
- Guard isInstalled di Wizard dan command, daftarkan InstallerMiddleware

**Penjaga:**
- `tests/Feature/Regression/BC19Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-19` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-16 — area `installer`
