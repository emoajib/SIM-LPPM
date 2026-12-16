# BC-20 — Akun hasil import dibuat dengan password default yang diketahui publik ('password')

**Gejala:** Akun hasil import dibuat dengan password default yang diketahui publik ('password')

**Akar masalah:** Importer SINTA dan seeder admin memakai password default tanpa paksa ganti

**Perbaikan:**
- Password acak sekali pakai + flag must_change_password + seeder gagal-keras tanpa env kuat

**Penjaga:**
- `tests/Feature/Regression/BC20Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-20` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-16 — area `auth`
