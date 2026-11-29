# PRD: Pemusnahan Batch Kedaluwarsa

## Masalah
Batch obat yang sudah kedaluwarsa tetap tercatat dengan sisa stok (`current_quantity` > 0) dan
terus muncul di daftar "Kedaluwarsa" pada Dashboard, walaupun fisiknya sudah dimusnahkan.
Aplikasi tidak punya cara mencatat bahwa batch tersebut sudah dimusnahkan, berapa jumlahnya,
siapa yang memusnahkan, dan apa alasannya. Mencatatnya sebagai "obat keluar" tidak mungkin
karena stok keluar dari batch kedaluwarsa ditolak (aturan B2), dan memang bukan pemakaian.

## Penggunanya siapa
Petugas klinik yang login ke aplikasi (akun admin dari seeder). Petugas memusnahkan obat
kedaluwarsa secara fisik, lalu mencatatnya dari Dashboard pada daftar batch "Kedaluwarsa".

## Out of scope
- Memusnahkan sebagian stok batch (pemusnahan selalu mengambil **seluruh** sisa stok).
- Memusnahkan batch yang belum kedaluwarsa (misalnya rusak atau tumpah).
- Membatalkan, mengubah, atau menghapus catatan pemusnahan.
- Pemusnahan otomatis/terjadwal atau sekaligus banyak batch.
- Halaman atau endpoint daftar riwayat pemusnahan; pemusnahan tidak muncul di halaman Riwayat
  (`/stock-movements`).
- Berita acara, unggah foto, tanda tangan, atau persetujuan berjenjang.

## Acceptance criteria
Semua lewat `POST /api/batch-disposals` dengan body `{ "batch_id": <int>, "reason": <string> }`.
"Kedaluwarsa" berarti `expiry_date` < hari ini.

1. **AC1 (aturan bisnis):** batch yang belum kedaluwarsa ditolak **422** dengan error pada
   `batch_id`, termasuk batch yang `expiry_date`-nya **sama dengan hari ini** (hari terakhir
   masih dianggap layak). `current_quantity` batch tidak berubah dan tidak ada baris baru di
   `batch_disposals`.
2. **AC2:** batch kedaluwarsa dengan sisa 12 menghasilkan **201**; respons memuat
   `quantity` = 12, `reason` sesuai kiriman, dan `user.id` = pengguna yang login;
   `current_quantity` batch menjadi 0; batch itu tidak lagi ada di `data.expired` pada
   `GET /api/dashboard`. Field `quantity` yang ikut dikirim di body diabaikan.
3. **AC3:** memusnahkan batch yang sama untuk kedua kalinya ditolak **422** pada `batch_id`
   dengan pesan "Batch sudah dimusnahkan."; jumlah baris `batch_disposals` untuk batch itu tetap 1.
4. **AC4:** batch kedaluwarsa yang `current_quantity`-nya sudah 0 (dan belum pernah dimusnahkan)
   ditolak **422** pada `batch_id`.
5. **AC5:** `reason` kosong atau lebih dari 255 karakter ditolak **422** pada `reason`;
   `batch_id` yang bukan integer ditolak **422** pada `batch_id`.
6. **AC6:** `batch_id` yang tidak ada di basis data menghasilkan **404**
   `{ "message": "Data tidak ditemukan." }`; tanpa token menghasilkan **401**.
7. **AC7 (frontend):** di Dashboard, setiap baris batch "Kedaluwarsa" punya tombol
   "Musnahkan" yang meminta alasan; setelah berhasil, baris itu hilang dari daftar tanpa
   memuat ulang halaman; jika API menolak, pesan error dari API ditampilkan.
