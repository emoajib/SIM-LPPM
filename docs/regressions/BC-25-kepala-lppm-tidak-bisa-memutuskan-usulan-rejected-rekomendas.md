# BC-25 — Kepala LPPM tidak bisa memutuskan usulan REJECTED rekomendasi reviewer

**Gejala:** Kepala LPPM tidak bisa memutuskan usulan REJECTED rekomendasi reviewer

**Akar masalah:** Daftar persetujuan-akhir dan komponen KepalaLppmFinalDecision hanya menangani REVISION_SUBMITTED; usulan REJECTED asal rekomendasi reviewer (legacy/flag off) tidak punya permukaan keputusan Kepala LPPM, hanya recovery Admin LPPM

**Perbaikan:**
- Policy: eligibility *reviewer-origin REJECTED* (status REJECTED + ada rekomendasi
  reviewer `rejected` + belum ada log keputusan pejabat) diekstrak menjadi
  `isReviewerRejectedAwaitingDecision()` bersama untuk
  `reopenRejectedToRevision()` (Admin LPPM, BC-22 K3) dan policy baru
  `decideReviewerRejected()` (Kepala LPPM). Origin pejabat tetap tertutup
  di kedua jalur
- Action baru `DecideRejectedProposalAction` (transaksi + `lockForUpdate`,
  re-cek policy di baris terkunci): Kepala LPPM dapat mengembalikan usulan
  ke `REVISION_NEEDED` dengan catatan ≥10 karakter, atau menolak final
  tercatat (status tetap REJECTED + log pejabat sehingga recovery admin ikut
  tertutup). Setujui langsung ke `COMPLETED` dari `REJECTED` tidak tersedia —
  dosen harus memperbaiki usulannya dahulu
- UI klasik: `KepalaLppmFinalDecision` (Research & PKM) menangani status
  REJECTED dengan tombol *Kembalikan untuk Perbaikan* / *Tolak Final*
  (gate `workflow-actions` memakai policy), `hasRole()` diganti
  `activeHasRole()` server-side; daftar **persetujuan akhir** kini tiga
  antrean — APPROVED semua-reviewer-approved (menunggu persetujuan final),
  REVISION_SUBMITTED, dan REJECTED reviewer-origin — sedangkan daftar
  **persetujuan awal** tidak lagi memuat yang sudah semua-approved
- Paritas modern: flag `can_decide_rejected` pada payload proposal-show API,
  branch `decide` khusus REJECTED pada `ModernProposalController`
  (memakai action yang sama), tombol + modal catatan di `ProposalShowIndex.jsx`
- Alur yang dikunci: rekomendasi reviewer diterima → langsung antrean
  persetujuan akhir; rekomendasi revision/rejected → masih perlu perbaikan
  (dosen di halaman proposal-revision; untuk REJECTED legacy Kepala yang
  mengembalikan) → Kepala LPPM memutuskan di persetujuan akhir →
  `COMPLETED` membuka Laporan Akhir + realisasi anggaran bagi dosen

**Penjaga:**
- `tests/Feature/Regression/BC25Test.php`

**Aturan:**
1. Test penjaga wajib GAGAL sebelum fix dan LULUS setelah fix.
2. Setiap perubahan terkait wajib menyebut `BC-25` di body commit.
3. Bila pola ini muncul di halaman/modul lain, periksa juga di sana (bukan hanya titik yang dilaporkan).

**Kasus:** 2026-12-18 — area `kepala-lppm`
