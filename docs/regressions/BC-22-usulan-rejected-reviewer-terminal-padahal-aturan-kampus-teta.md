# BC-22 — Usulan rejected reviewer terminal padahal aturan kampus tetap didanai setelah revisi

**Gejala:** Usulan rejected reviewer terminal padahal aturan kampus tetap didanai setelah revisi

**Akar masalah:** calculateFinalStatus menerapkan veto rejected menjadi status REJECTED

**Perbaikan:**
- Petakan rejected menjadi REVISION_NEEDED dibalik feature flag reviewer_reject_as_revision, tulis ProposalStatusLog

**Penjaga:**
- `tests/Feature/Regression/BC22Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-22` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-16 — area `review`
