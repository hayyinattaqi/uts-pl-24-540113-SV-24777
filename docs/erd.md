# ERD: Pemusnahan Batch Kedaluwarsa

Fitur ini menambah **satu tabel baru**, `batch_disposals`. Tabel lama tidak diubah.

```mermaid
erDiagram
    medicines ||--o{ batches : "punya"
    batches ||--o| batch_disposals : "dimusnahkan maks. 1 kali"
    users ||--o{ batch_disposals : "memusnahkan"
    batches ||--o{ stock_movements : "punya"
    users ||--o{ stock_movements : "mencatat"

    batches {
        bigint id PK
        bigint medicine_id FK
        varchar batch_number
        date expiry_date
        int initial_quantity
        int current_quantity
    }
    users {
        bigint id PK
        varchar name
        varchar email
    }
    batch_disposals {
        bigint id PK
        bigint batch_id FK "UNIQUE"
        bigint user_id FK
        int quantity
        varchar reason
        datetime disposed_at
        timestamp created_at
        timestamp updated_at
    }
```

## Tabel `batch_disposals`

| Kolom | Tipe | Null | Constraint | Keterangan |
|---|---|---|---|---|
| `id` | bigint unsigned | tidak | PK, auto increment | |
| `batch_id` | bigint unsigned | tidak | FK `batches.id` ON DELETE RESTRICT, **UNIQUE** | satu batch hanya bisa dimusnahkan sekali |
| `user_id` | bigint unsigned | tidak | FK `users.id` ON DELETE RESTRICT | petugas yang login saat memusnahkan |
| `quantity` | int unsigned | tidak | | sisa stok batch saat dimusnahkan, selalu >= 1 |
| `reason` | varchar(255) | **tidak** | | alasan pemusnahan wajib |
| `disposed_at` | datetime | tidak | | waktu pemusnahan dicatat (`now()`) |
| `created_at`, `updated_at` | timestamp | ya | | bawaan Laravel |

## Relasi
- `batches` 1 : 0..1 `batch_disposals`: batch belum tentu dimusnahkan, tapi maksimal sekali.
- `users` 1 : N `batch_disposals`.

## Aturan yang ditegakkan di mana

| Aturan | Database | Aplikasi |
|---|---|---|
| Satu batch dimusnahkan maks. sekali (AC3) | `UNIQUE(batch_id)` | cek di `StockService` agar pesan 422 rapi |
| Batch dan user harus ada | FK RESTRICT | 404 jika `batch_id` tidak ada |
| Batch yang sudah punya catatan pemusnahan tidak bisa dihapus | FK RESTRICT | |
| Alasan wajib (AC5) | `reason` NOT NULL | FormRequest `required`, `max:255` |
| Jumlah tidak negatif | `UNSIGNED` | |
| Hanya batch kedaluwarsa (AC1), stok > 0 (AC4) | tidak bisa (bergantung tanggal hari ini) | `StockService::dispose` |
| Stok batch jadi 0 bersamaan dengan pencatatan | | `DB::transaction` + `lockForUpdate` |
