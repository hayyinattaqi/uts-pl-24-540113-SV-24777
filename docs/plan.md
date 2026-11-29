# Plan: Pemusnahan Batch Kedaluwarsa

Branch: `feature/batch-disposal` (dari `dev`). Satu langkah = satu commit, urut seperti di bawah.
Rujukan: [PRD.md](PRD.md), [erd.md](erd.md), [openapi.yaml](openapi.yaml).

## Langkah 1: Dokumen perencanaan
- Isi: `docs/PRD.md`, `docs/erd.md`, `docs/openapi.yaml`, `docs/plan.md`; `CLAUDE.md` diperbarui
  (folder `docs/` diizinkan, fitur pemusnahan masuk lingkup).
- Selesai jika: keempat berkas ada dan tidak kosong; `openapi.yaml` lolos parse YAML.
- Commit: `docs(disposal): add prd, erd, openapi contract, and plan`

## Langkah 2: Tabel dan model
- Isi: migrasi `create_batch_disposals_table` sesuai `erd.md` (FK RESTRICT, `UNIQUE(batch_id)`,
  `reason` NOT NULL); model `BatchDisposal`; relasi `Batch::disposal()`.
- Selesai jika: `php artisan migrate` berhasil, `php artisan db:table batch_disposals`
  menampilkan index unik `batch_id` dan dua foreign key; `php artisan test` tetap hijau.
- Commit: `feat(db): add batch_disposals table and model`

## Langkah 3: Tes AC1 lebih dulu (merah)
- Isi: `tests/Feature/BatchDisposalTest.php` berisi tes AC1 (batch belum kedaluwarsa dan batch
  kedaluwarsa hari ini ditolak 422 pada `batch_id`, stok tidak berubah, tidak ada baris baru).
- Selesai jika: `php artisan test --filter=BatchDisposalTest` **gagal** karena endpoint belum ada
  (bukan karena error sintaks).
- Commit: `test(disposal): add failing test for disposing a non-expired batch`

## Langkah 4: Endpoint API (hijau)
- Isi: `BatchDisposalRequest`, `StockService::dispose()` (transaksi + `lockForUpdate`),
  `BatchDisposalController`, `BatchDisposalResource`, route `POST /batch-disposals`; tes AC2 sampai
  AC6 ditambahkan ke `BatchDisposalTest.php`. Tes AC1 dari langkah 3 tidak disentuh.
- Selesai jika: `php artisan test` seluruhnya hijau dan
  `git diff <commit langkah 3> HEAD -- backend/tests/Feature/BatchDisposalTest.php` hanya berisi
  baris tambahan (`+`), tanpa baris tes AC1 yang dihapus atau diubah.
- Commit: `feat(api): add batch disposal endpoint`

## Langkah 5: Frontend
- Isi: tombol "Musnahkan" + input alasan pada daftar batch "Kedaluwarsa" di `DashboardView.vue`,
  memanggil `POST /batch-disposals` lewat instance Axios `src/api/http.js` (AC7).
- Selesai jika: `npm run build` berhasil; lewat `docker compose up -d --build`, memusnahkan batch
  kedaluwarsa dari browser membuat barisnya hilang, dan memusnahkan ulang via API memberi 422.
- Commit: `feat(frontend): add dispose action for expired batches`

## Langkah 6: Postman Collection
- Isi: request "Musnahkan batch" (sukses, 422 belum kedaluwarsa, 401) di
  `backend/postman/klinik-inventaris.postman_collection.json`.
- Selesai jika: berkas JSON valid dan request baru bisa dijalankan di Postman terhadap container.
- Commit: `docs(postman): add batch disposal requests`
