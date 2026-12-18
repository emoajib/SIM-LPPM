# BC-24 — Media NOT FOUND padahal file ada: folder path berubah saat nama/identity user berubah

**Gejala:** Media NOT FOUND padahal file ada: folder path berubah saat nama/identity user berubah

**Akar masalah:** CustomPathGenerator membangun folder dari identity_id dan slug nama user yang mutable; perubahan nama/identity setelah upload membuat path hasil hitung berbeda dari lokasi fisik file

**Perbaikan:**
- Folder media memakai model_id immutable (`{collection}/{model_id}/{media_id}`);
  `CustomPathGenerator` tidak lagi me-load relasi submitter/proposal/user/identity,
  sehingga path stabil terhadap perubahan nama, identity_id, maupun status
  soft-delete model induk (BC-24)
- `media:migrate-paths` mencari file di folder lama (identity user / legacy
  modelslug-id8 / folder relocated mana pun) via `MediaPathResolver`
  (pola `{collection}/*/{media_id}/{file_name}`), menyalin seluruh isi
  direktori media termasuk `conversions/`, memverifikasi ukuran file utama,
  lalu menghapus sumber — idempotent, cocok untuk migrasi massal skema baru
  saat deploy pertama (`update_production.sh` menjalankannya dengan `--force`
  setelah backup pra-deploy)

**Kasus produksi (2026-12-18):** 29 record tercatat NOT FOUND pada audit media
produksi. 27 file ternyata ada di folder identity lama (nama user "Mohammad
Al Amin" → "M. Al' Amin"; identity_id Hasan Mashuri dan Mesza Astri Daniswari
tertimpa nilai baru) — dipulihkan dengan memindahkannya ke folder hasil
hitungan saat itu (copy terverifikasi `cmp`, lalu folder lama dibersihkan).
1 avatar (ID 31) dipulihkan dari salinan identik; 1 logo aplikasi (ID 33)
file-nya tidak ada di backup mana pun sehingga record yatimnya dihapus dan
UI memakai fallback `public/logo.png`. Pemindaian akhir: missing count 0.
Skema immutable pada perbaikan ini mencegah kelas drift yang sama terulang.

**Penjaga:**
- `tests/Feature/Regression/BC24Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-24` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-18 — area `media-path`
