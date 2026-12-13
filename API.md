# Dokumentasi REST API - App Rental Kendaraan

Seluruh endpoint mengembalikan JSON. Data model dibentuk lewat API Resource (`VehicleTypeResource`, `VehicleResource`, `CustomerResource`, `RentalResource`), kecuali `/api/stats` yang memakai `response()->json()` langsung karena isinya gabungan hitungan, bukan satu model.

## Informasi Umum

| Item | Keterangan |
|---|---|
| Base URL | `http://127.0.0.1:8000/api` |
| Header request | `Accept: application/json`, dan `Content-Type: application/json` untuk request dengan body |
| Autentikasi | Belum ada, seluruh endpoint publik. Karena itu NIK pelanggan disamarkan (`3578********1930`) dan petugas pencatat transaksi dikirim lewat `user_id` |
| Pagination | Endpoint list mengembalikan 10 item per halaman, navigasi lewat `?page=N` |
| Format error | Semua error di `/api/*` selalu JSON (diatur lewat `shouldRenderJsonWhen` di `bootstrap/app.php`) |
| Logika transaksi | `POST /api/rentals` dan `PUT /api/rentals/{id}/kembalikan` memanggil `RentalService` yang sama dengan halaman web, jadi aturan harga, denda, dan status kendaraan identik |

## Status Code yang Dipakai

| Kode | Arti | Contoh kapan muncul |
|---|---|---|
| `200` OK | Berhasil | GET, PUT, DELETE berhasil |
| `201` Created | Data baru berhasil dibuat | POST kendaraan / transaksi |
| `404` Not Found | ID tidak ada | `GET /api/vehicles/9999` |
| `409` Conflict | Request valid tapi bertentangan dengan kondisi data | Hapus kendaraan yang punya riwayat sewa |
| `422` Unprocessable Content | Validasi gagal | Field kosong, kendaraan sedang disewa, transaksi sudah dikembalikan |

## Ringkasan Endpoint

| No | Method | URL | Body / Query | Status Code |
|---|---|---|---|---|
| 1 | GET | `/api/vehicle-types` | - | `200` |
| 2 | GET | `/api/vehicles` | query opsional `q`, `vehicle_type_id`, `status`, `page` | `200` |
| 3 | GET | `/api/vehicles/{id}` | - | `200`, `404` |
| 4 | POST | `/api/vehicles` | `vehicle_type_id`, `nama`, `merk`, `plat_nomor`, `tahun`, `harga_per_hari` | `201`, `422` |
| 5 | PUT | `/api/vehicles/{id}` | sama seperti POST | `200`, `404`, `422` |
| 6 | DELETE | `/api/vehicles/{id}` | - | `200`, `404`, `409` |
| 7 | GET | `/api/customers` | query opsional `q`, `page` | `200` |
| 8 | GET | `/api/customers/{id}` | - | `200`, `404` |
| 9 | GET | `/api/rentals` | query opsional `status` (`disewa`/`terlambat`/`dikembalikan`), `customer_id`, `dari`, `sampai`, `per_page`, `page` | `200` |
| 10 | GET | `/api/rentals/{id}` | - | `200`, `404` |
| 11 | POST | `/api/rentals` | `customer_id`, `user_id`, `tanggal_sewa`, `tanggal_kembali`, `vehicle_ids[]` | `201`, `422` |
| 12 | PUT | `/api/rentals/{id}/kembalikan` | `tanggal_dikembalikan`, `perawatan_ids[]` (opsional) | `200`, `404`, `422` |
| 13 | GET | `/api/stats` | - | `200` |

Contoh response di bawah diambil dari request sungguhan ke server lokal. Response list hanya menampilkan item pertama (`// ...` untuk sisanya). Field `file`, `line`, dan `trace` pada error 404 dihapus; field itu hanya muncul karena `APP_DEBUG=true` di lokal.

---

## Jenis Kendaraan

### 1. GET `/api/vehicle-types`

```jsonc
{
  "data": [
    {
      "id": 4,
      "nama_jenis": "Minibus",
      "deskripsi": "Kendaraan penumpang 12-16 kursi untuk rombongan.",
      "jumlah_kendaraan": 6
    }
    // ...
  ]
}
```

---

## Kendaraan

### 2. GET `/api/vehicles`

| Query | Keterangan |
|---|---|
| `q` | Cari sebagian nama, merk, atau plat nomor |
| `vehicle_type_id` | ID jenis kendaraan |
| `status` | `tersedia`, `disewa`, atau `perawatan` |
| `page` | Nomor halaman |

**Response `200`** - `GET /api/vehicles?status=tersedia`

```jsonc
{
  "data": [
    {
      "id": 6,
      "nama": "Daihatsu Gran Max Pickup",
      "merk": "Daihatsu",
      "plat_nomor": "L 2265 TY",
      "tahun": 2023,
      "harga_per_hari": 300000,
      "status": "tersedia",
      "jenis": {
        "id": 3,
        "nama_jenis": "Pickup",
        "deskripsi": "Kendaraan bak terbuka untuk angkut barang."
      }
    }
    // ...
  ],
  "links": { "first": "...?page=1", "last": "...?page=2", "prev": null, "next": "...?page=2" },
  "meta": { "current_page": 1, "per_page": 10, "total": 11 /* ... */ }
}
```

### 3. GET `/api/vehicles/{id}`

**Response `200`**: `{"data": {kendaraan}}` dengan bentuk sama seperti item di atas.

**Response `404`** - `GET /api/vehicles/9999`

```json
{
  "message": "No query results for model [App\\Models\\Vehicle] 9999",
  "exception": "Symfony\\Component\\HttpKernel\\Exception\\NotFoundHttpException"
}
```

### 4. POST `/api/vehicles`

Validasi memakai `VehicleRequest` yang sama dengan form web. Plat nomor dirapikan otomatis (`l 9999  tes` jadi `L 9999 TES`). Field `status` diabaikan walau dikirim: kendaraan baru selalu `tersedia`.

**Request**

```json
{
  "vehicle_type_id": 2,
  "nama": "Honda Vario 160",
  "merk": "Honda",
  "plat_nomor": "l 9999  tes",
  "tahun": 2024,
  "harga_per_hari": 90000
}
```

**Response `201`**

```json
{
  "data": {
    "id": 21,
    "nama": "Honda Vario 160",
    "merk": "Honda",
    "plat_nomor": "L 9999 TES",
    "tahun": 2024,
    "harga_per_hari": 90000,
    "status": "tersedia",
    "jenis": { "id": 2, "nama_jenis": "Motor", "deskripsi": "Sepeda motor matic untuk mobilitas harian." }
  }
}
```

**Response `422`** bila validasi gagal, contoh plat sudah terdaftar:

```json
{
  "message": "Plat nomor ini sudah terdaftar.",
  "errors": { "plat_nomor": ["Plat nomor ini sudah terdaftar."] }
}
```

### 5. PUT `/api/vehicles/{id}`

Body sama seperti POST. Response `200` berisi data kendaraan setelah diubah. Status kendaraan tidak bisa diubah lewat endpoint ini; status hanya berubah lewat transaksi atau tombol perawatan di web.

### 6. DELETE `/api/vehicles/{id}`

**Response `200`**

```json
{ "message": "Kendaraan \"Honda Vario 160\" berhasil dihapus." }
```

**Response `409`** bila kendaraan punya riwayat transaksi:

```json
{ "message": "Kendaraan \"Daihatsu Gran Max Pickup\" tidak bisa dihapus karena memiliki riwayat transaksi." }
```

---

## Pelanggan

### 7. GET `/api/customers`

Query opsional `q` (nama, email, atau nomor telepon) dan `page`.

```jsonc
{
  "data": [
    {
      "id": 15,
      "nama": "Damu Kuswandari",
      "nik": "3578********1930",
      "email": "damu.kuswandari437@example.com",
      "nomor_telepon": "085901814779",
      "alamat": "Gg. S. Parman No. 860, Gunungsitoli 59876, Kaltim",
      "jumlah_transaksi": 2
    }
    // ...
  ],
  "links": { /* ... */ },
  "meta": { /* ... */ }
}
```

### 8. GET `/api/customers/{id}`

`{"data": {pelanggan}}`, atau `404` bila ID tidak ada.

---

## Transaksi Sewa

### 9. GET `/api/rentals`

| Query | Keterangan |
|---|---|
| `status` | `disewa` (berjalan, belum lewat jatuh tempo), `terlambat` (masih disewa, sudah lewat jatuh tempo), `dikembalikan` |
| `customer_id` | Transaksi milik satu pelanggan |
| `dari`, `sampai` | Rentang tanggal sewa (format `YYYY-MM-DD`) |
| `per_page` | Jumlah data per halaman, 1-100 (default 10) |
| `page` | Nomor halaman |

Setiap item di `data` berbentuk sama seperti endpoint 10. Selain `data`, `links`, dan `meta`, response berisi `ringkasan` yang dihitung dari **seluruh** data hasil filter (bukan hanya halaman yang tampil). Dipakai oleh halaman Laporan.

**Response `200`** - `GET /api/rentals?dari=2026-11-01&sampai=2026-11-30`

```jsonc
{
  "data": [ {transaksi}, /* ... */ ],
  "links": { /* ... */ },
  "meta": { "current_page": 1, "per_page": 10, "total": 15 /* ... */ },
  "ringkasan": {
    "jumlah_transaksi": 15,
    "total_harga": 23100000,
    "total_denda": 375000,
    "total_bayar": 23475000
  }
}
```

### 10. GET `/api/rentals/{id}`

**Response `200`** - `GET /api/rentals/4`

```json
{
  "data": {
    "id": 4,
    "kode": "RNT-0004",
    "pelanggan": { "id": 11, "nama": "Kayla Prasasta", "nomor_telepon": "081508709975" },
    "petugas": { "id": 1, "name": "Rudi Hartono" },
    "tanggal_sewa": "2026-11-27",
    "tanggal_kembali": "2026-11-28",
    "tanggal_dikembalikan": "2026-11-30",
    "lama_hari": 1,
    "status": "dikembalikan",
    "status_tampil": "dikembalikan",
    "kendaraan": [
      {
        "id": 18,
        "nama": "Daihatsu Gran Max Pickup",
        "plat_nomor": "L 6495 JY",
        "harga_per_hari": 400000,
        "subtotal": 400000
      }
    ],
    "total_harga": 400000,
    "denda": 800000,
    "total_bayar": 1200000
  }
}
```

- `status` adalah nilai asli di database (`disewa` / `dikembalikan`), sedangkan `status_tampil` menambahkan `terlambat` bila masih disewa dan sudah lewat jatuh tempo.
- `harga_per_hari` di `kendaraan` adalah harga saat transaksi dibuat (snapshot), bukan harga kendaraan sekarang.
- Contoh di atas: jatuh tempo 28/11, dikembalikan 30/11, telat 2 hari, denda = 2 x Rp400.000.

### 11. POST `/api/rentals`

**Request**

```json
{
  "customer_id": 1,
  "user_id": 2,
  "tanggal_sewa": "2026-11-30",
  "tanggal_kembali": "2026-12-02",
  "vehicle_ids": [6]
}
```

**Response `201`** berisi transaksi baru (bentuk sama dengan endpoint 10) dengan `kode` `RNT-0012`, `status` `disewa`, `lama_hari` 2, `total_harga` 600000 (Rp300.000 x 2 hari), dan `petugas` Dewi Kartika. Kendaraan yang dipilih otomatis berstatus `disewa`.

**Response `422`** bila field kosong:

```json
{
  "message": "Pelanggan wajib dipilih. (and 4 more errors)",
  "errors": {
    "customer_id": ["Pelanggan wajib dipilih."],
    "tanggal_kembali": ["Tanggal kembali wajib diisi."],
    "tanggal_sewa": ["Tanggal sewa wajib diisi."],
    "user_id": ["Petugas (user_id) wajib diisi."],
    "vehicle_ids": ["Pilih minimal satu kendaraan."]
  }
}
```

**Response `422`** bila kendaraan sedang disewa (dicek di dalam `DB::transaction` dengan `lockForUpdate`):

```json
{
  "message": "Kendaraan berikut sudah tidak tersedia: Daihatsu Gran Max Pickup.",
  "errors": { "vehicle_ids": ["Kendaraan berikut sudah tidak tersedia: Daihatsu Gran Max Pickup."] }
}
```

### 12. PUT `/api/rentals/{id}/kembalikan`

**Request**

```json
{
  "tanggal_dikembalikan": "2026-11-30",
  "perawatan_ids": [6]
}
```

`perawatan_ids` opsional: ID kendaraan yang langsung masuk `perawatan`. Kendaraan lain kembali `tersedia`.

**Response `200`** berisi transaksi dengan `status` `dikembalikan` dan `denda` terhitung.

**Response `422`** bila transaksi sudah dikembalikan:

```json
{
  "message": "Transaksi ini sudah dikembalikan sebelumnya.",
  "errors": { "tanggal_dikembalikan": ["Transaksi ini sudah dikembalikan sebelumnya."] }
}
```

`422` juga muncul bila `tanggal_dikembalikan` di masa depan atau sebelum tanggal sewa. `404` bila ID transaksi tidak ada.

---

## Statistik

### 13. GET `/api/stats`

Dipakai oleh halaman Dashboard. Angka contoh di bawah berasal dari data seeder dan akan berbeda setiap kali `migrate:fresh --seed` dijalankan.

```jsonc
{
  "kendaraan": { "total": 20, "tersedia": 11, "disewa": 1, "perawatan": 8 },
  "transaksi": { "aktif": 0, "terlambat": 1, "selesai": 10 },
  "pendapatan": { "total": 23300000, "denda": 5850000, "bulan_ini": 23300000 },
  "pendapatan_bulanan": [
    { "bulan": "2026-06", "label": "Jun 2026", "total": 0 },
    // ...
    { "bulan": "2026-11", "label": "Nov 2026", "total": 23300000 }
  ],
  "kendaraan_terpopuler": [
    { "id": 6, "nama": "Daihatsu Gran Max Pickup", "plat_nomor": "L 2265 TY", "jumlah_disewa": 3 }
    // ... (5 teratas)
  ]
}
```

- `pendapatan` hanya menghitung transaksi yang sudah `dikembalikan` (total sewa + denda).
- `pendapatan_bulanan` selalu berisi 6 bulan terakhir, bulan tanpa transaksi bernilai 0.
