# Sosialisasi BC-22 — Arti “Tidak Layak Saat Ini” & Alur Perbaikan

Berlaku sejak rilis yang memuat `[BC-22]`. Dokumen satu halaman untuk reviewer,
dosen, dan Admin LPPM.

## 1. Untuk Reviewer

| Yang Anda pilih | Arti bagi usulan | Bagi pendanaan |
|---|---|---|
| **Disetujui** | Usulan dinilai layak dalam bentuk saat ini | Tetap berjalan |
| **Perlu Revisi** | Usulan dapat diperbaiki | Tetap berjalan |
| **Tidak layak saat ini — wajib perbaikan** (dulu “Ditolak”) | Usulan **dikembalikan untuk perbaikan**, bukan penolakan final | **Tetap dapat didanai** setelah perbaikan disetujui Kepala LPPM |

Catatan penting untuk reviewer:

1. Rekomendasi “tidak layak saat ini” **tidak** menutup peluang pendanaan.
2. Tulis catatan yang bisa ditindaklanjuti: bagian mana yang kurang, apa yang
   harus diubah, dan bukti/dokumen apa yang perlu ditambahkan.
3. Keputusan akhir tetap di tangan Kepala LPPM (setelah perbaikan diajukan).

## 2. Untuk Dosen (Pengusul)

Alur perbaikan setelah muncul label “Ditolak (wajib revisi)”:

1. **Pahami catatan reviewer.** Buka halaman *Perbaikan Usulan*. Semua catatan
   reviewer dan catatan Kepala LPPM ditampilkan di sana.
2. **Cek jendela revisi.** Halaman menampilkan apakah masa perbaikan masih
   terbuka. Bila sudah tertutup, halaman menjadi baca-saja dan penghitungan
   ulang tidak dapat dikirim — hubungi Admin LPPM.
3. **Perbaiki usulan.** Unggah **dokumen PDF substansi yang baru** dan perbaiki
   RAB bila diminta. Dokumen lama tidak dianggap sebagai perbaikan.
4. **Kirim perbaikan secara eksplisit.** Klik *Kirim Perbaikan*; status berubah
   menjadi “Revisi Diajukan”.
5. **Tunggu keputusan Kepala LPPM.** Kepala LPPM dapat menyetujui (didanai),
   meminta revisi lagi, atau menolak final dengan alasan tertulis.

> Rekomendasi reviewer “tidak layak saat ini” **bukan** penolakan final. Usulan
> tetap dapat didanai setelah perbaikan disetujui Kepala LPPM.

## 3. Untuk Admin LPPM

- **Pemulihan historis** (usulan lama yang sudah telanjur berstatus “Ditolak”
  karena rekomendasi reviewer): buka menu **Pulihkan Usulan Ditolak Reviewer**.
  Buka kembali **satu per satu** dengan alasan (minimal 10 karakter). Setiap
  pembukaan kembali tercatat di riwayat status dan mengirim notifikasi ke
  pengusul.
- Usulan yang **ditolak final oleh pejabat** (Kepala LPPM/Dekan) **tidak**
  muncul sebagai dapat dipulihkan.
- **Rekap Usulan & Pendanaan** (menu *Laporan*) menampilkan peta pipeline dan
  irisan “pernah direkomendasikan ditolak → kini didanai”. Gunakan filter
  “Dikembalikan untuk Revisi” untuk menindaklanjuti usulan yang mandek.

## 4. Pengaturan & Rollback

- Feature flag **“Rekomendasi Ditolak Reviewer = Wajib Revisi”** aktif secara
  default (Pengaturan › Feature Flags).
- Bila dinonaktifkan, rekomendasi “tidak layak” kembali menolak usulan secara
  final (perilaku lama). Gunakan hanya untuk keadaan darurat dan catat alasannya.
- Jumlah reviewer tetap mengikuti pengaturan *Jumlah Reviewer per Proposal*
  (1–3). Rumus status berlaku sama untuk 1, 2, atau 3 reviewer:
  semua “Disetujui” → usulan disetujui; selain itu → wajib revisi.
