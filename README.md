# Sistem Rental Kendaraan

Aplikasi web manajemen rental kendaraan (mobil dan motor) berbasis **Laravel 12**, dibuat sebagai **Tugas Besar Praktikum Pemrograman Berorientasi Objek (PBO) x Laravel**. Seluruh logika bisnis ditulis sebagai class PBO buatan sendiri (domain, interface, trait, exception, service), terpisah dari struktur bawaan Laravel.

Aplikasi ini mencatat armada kendaraan, pelanggan, transaksi sewa, pengembalian, denda keterlambatan, dan pembayaran. Setiap sewa menghitung biaya otomatis, mengubah status kendaraan, dan menghitung denda saat pengembalian. Semua langkahnya dijalankan dalam satu *database transaction*.

## Identitas Mahasiswa

| | |
|---|---|
| Nama | [BAGUS PRASTIO] |
| NPM | [2025606601013] |
| Kelas | [ A] |
| Tema | Sistem Rental Kendaraan |

## Fitur

- **Autentikasi** login/logout berbasis session dengan dua role, `admin` dan `petugas`
- **Otorisasi** lewat middleware `admin`: menu Jenis Kendaraan dan Laporan khusus admin
- **CRUD** Jenis Kendaraan, Kendaraan, dan Pelanggan, lengkap dengan pencarian, filter, dan pagination
- **Transaksi sewa**: satu transaksi bisa berisi beberapa kendaraan, total biaya dihitung otomatis dengan pratinjau langsung di form
- **Pengembalian**: hitung denda keterlambatan, pilih kendaraan yang langsung masuk perawatan
- **Status kendaraan otomatis**: `tersedia` → `disewa` → `tersedia` / `perawatan`
- **Proteksi data**: kendaraan, pelanggan, dan jenis yang sudah dipakai transaksi tidak bisa dihapus
- **REST API** untuk kendaraan, pelanggan, transaksi, dan statistik (dokumentasi di [`API.md`](API.md))
- **Dashboard** dengan grafik pendapatan 6 bulan, status armada, transaksi terlambat, dan kendaraan terpopuler
- **Laporan transaksi** dengan filter periode dan status, bisa dicetak
- **Pembayaran** Cash dan Transfer (`PaymentInterface`), bisa dicicil, dengan sisa tagihan dan status lunas
- **Struk** transaksi di halaman detail penyewaan
- **Fitur unik:** denda bertingkat per jenis kendaraan (mobil, pickup, minibus 150% tarif harian, motor 100%) dan pembayaran fleksibel yang dibatasi sampai sisa tagihan
- **Seeder & Factory** data dummy bergaya Indonesia (20 kendaraan, 15 pelanggan, sekitar 40 transaksi tersebar 6 bulan)

## Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| PHP | 8.2.12 (minimal 8.2) |
| Laravel | 12.74.0 |
| Database | MySQL [ISI VERSI] (lewat XAMPP) |
| Tampilan | Blade + CSS custom (tanpa Tailwind/Bootstrap), font Plus Jakarta Sans |
| Pengujian | PHPUnit (`php artisan test`), Postman untuk API |

## Struktur Database

Tujuh tabel milik aplikasi (di luar tabel bawaan Laravel seperti `sessions`, `cache`, `jobs`):

```mermaid
erDiagram
    users ||--o{ rentals : "mencatat"
    customers ||--o{ rentals : "menyewa"
    rentals ||--|{ rental_items : "berisi"
    vehicles ||--o{ rental_items : "disewa di"
    vehicle_types ||--o{ vehicles : "mengelompokkan"
    rentals ||--o{ payments : "dibayar lewat"
    users ||--o{ payments : "mencatat"

    users {
        bigint id PK
        string name
        string email
        enum role "admin, petugas"
    }
    vehicle_types {
        bigint id PK
        string nama_jenis
        text deskripsi
    }
    vehicles {
        bigint id PK
        bigint vehicle_type_id FK
        string nama
        string merk
        string plat_nomor "unique"
        year tahun
        int harga_per_hari
        enum status "tersedia, disewa, perawatan"
    }
    customers {
        bigint id PK
        string nama
        string nik "16 digit, unique"
        string email "unique"
        string nomor_telepon
        text alamat
    }
    rentals {
        bigint id PK
        bigint customer_id FK
        bigint user_id FK
        date tanggal_sewa
        date tanggal_kembali
        date tanggal_dikembalikan "nullable"
        bigint total_harga
        bigint denda
        enum status "disewa, dikembalikan"
    }
    rental_items {
        bigint id PK
        bigint rental_id FK
        bigint vehicle_id FK
        int harga_per_hari "snapshot"
        bigint subtotal
    }
    payments {
        bigint id PK
        bigint rental_id FK
        bigint user_id FK
        string metode "cash, transfer"
        bigint jumlah
        string referensi "nullable"
        string keterangan
    }
```

| Tabel | Peran |
|---|---|
| `users` | Admin dan petugas yang login dan mencatat transaksi |
| `vehicle_types` | Master jenis kendaraan (Mobil, Motor, Pickup, Minibus) |
| `vehicles` | Master armada beserta harga sewa per hari dan statusnya |
| `customers` | Master pelanggan |
| `rentals` | Header transaksi: siapa menyewa, kapan, total, denda, status |
| `rental_items` | Detail transaksi: kendaraan apa saja yang disewa |
| `payments` | Riwayat pembayaran (tunai atau transfer) per transaksi |

`rental_items.harga_per_hari` menyimpan salinan harga **saat transaksi dibuat**, supaya transaksi lama tidak ikut berubah kalau harga kendaraan dinaikkan.

## Aturan Bisnis

**Biaya sewa** = jumlah harga per hari seluruh kendaraan × lama sewa. Sewa dan kembali di hari yang sama tetap dihitung 1 hari.

**Denda** dihitung per kendaraan lewat objek domain: hari terlambat × tarif per hari × pengali jenis (mobil, pickup, minibus 1,5; motor 1). Contoh: jatuh tempo 28/11, dikembalikan 30/11, telat 2 hari. Mobil Rp400.000/hari → denda Rp1.200.000; motor Rp100.000/hari → denda Rp200.000. Tarif yang dipakai adalah harga yang tersimpan saat transaksi dibuat.

**Pembayaran:** tagihan = biaya sewa + denda. Pembayaran boleh dicicil; transfer wajib mengisi nomor referensi; jumlah tidak boleh melebihi sisa tagihan; transaksi yang sudah lunas tidak bisa dibayar lagi.

**Alur status kendaraan:**

```
             sewa                 dikembalikan
tersedia ──────────► disewa ──────────────────► tersedia
   ▲  │                  │
   │  │ tombol            │ dikembalikan + dicentang "masuk perawatan"
   │  ▼ Ke Perawatan      ▼
   └── perawatan ◄────────┘
     tombol Selesai Perawatan
```

- Kendaraan baru selalu `tersedia`; status tidak bisa diisi manual di form.
- Hanya kendaraan `tersedia` yang muncul di form sewa.
- Kendaraan `disewa` tidak bisa dipindah ke perawatan; statusnya baru berubah saat dikembalikan.

**Transaksi terlambat** tidak disimpan sebagai status tersendiri di database. Status `terlambat` dihitung saat ditampilkan: transaksi berstatus `disewa` yang tanggal kembalinya sudah lewat (`Rental::statusTampil()`).

## Arsitektur Singkat

| Bagian | Lokasi | Keterangan |
|---|---|---|
| Logika transaksi | `app/Services/RentalService.php` | Hitung lama sewa, denda, buat sewa, proses pengembalian. Dipakai bersama oleh controller web **dan** API |
| Domain (PBO) | `app/Domain/Vehicles/` | `Vehicle` (abstract), `Car`, `Motorcycle`, `VehicleFactory`; aturan sewa dan denda per jenis kendaraan |
| Interface dan Trait | `app/Interfaces/`, `app/Traits/` | `PaymentInterface`, trait `HasRentalPeriod` |
| Exception | `app/Exceptions/` | `RentalException` dan turunannya |
| Pembayaran | `app/Services/PaymentService.php`, `app/Services/Payments/` | `CashPayment`, `TransferPayment`, `PaymentFactory` |
| Validasi | `app/Http/Requests/` | Form Request per fitur; `Api/StoreRentalRequest` mewarisi `RentalRequest` dan menambah `user_id` |
| Middleware | `app/Http/Middleware/CheckAdminRole.php` | Alias `admin`, didaftarkan di `bootstrap/app.php` |
| API | `routes/api.php`, `app/Http/Controllers/Api/`, `app/Http/Resources/` | Response JSON dibentuk lewat API Resource |
| Dashboard & Laporan | `DashboardController`, `ReportController` | Mengambil data dari API aplikasi sendiri lewat Laravel HTTP Client |

`RentalService::buatSewa()` dan `kembalikan()` berjalan di dalam `DB::transaction()` dan memakai `lockForUpdate()`. Kalau satu langkah gagal, semua perubahan dibatalkan; kalau dua petugas memilih kendaraan yang sama bersamaan, hanya satu yang berhasil.

## Pemetaan Implementasi 14 Materi PBO

| No | Materi | Implementasi | Letak File |
|---|---|---|---|
| 1-2 | Class & Object | Lebih dari 5 class domain: `Vehicle`, `Car`, `Motorcycle`, `VehicleFactory`, `CashPayment`, `TransferPayment`, `PaymentFactory`, `PaymentService`, `RentalReceipt`, `RentalService` | `app/Domain/Vehicles/`, `app/Services/` |
| 3 | Property & Method | Property `nama`, `tarifPerHari`; method `hitungSewa()`, `hitungDenda()`, `jenis()` | `app/Domain/Vehicles/Vehicle.php` |
| 4 | Constructor & Destructor | `__construct` di `Vehicle` dan `TransferPayment`; `__construct` + `__destruct` di `RentalReceipt` (destructor menulis log) | `Vehicle.php`, `app/Services/Payments/TransferPayment.php`, `app/Services/RentalReceipt.php` |
| 5 | Encapsulation | `$platNomor` private, `$nama` dan `$tarifPerHari` protected, getter dan setter dengan validasi (`setTarifPerHari`) | `app/Domain/Vehicles/Vehicle.php` |
| 6 | Inheritance | `Car` dan `Motorcycle` meng-`extends` `Vehicle` | `Car.php`, `Motorcycle.php` |
| 7 | Polymorphism | Override `hitungDenda()` pada `Car` (150%) dan `Motorcycle` (100%); `CashPayment` dan `TransferPayment` punya perilaku `bayar()` berbeda | `Car.php`, `Motorcycle.php`, `app/Services/Payments/` |
| 8 | Abstraction | `abstract class Vehicle` dengan method abstract `hitungDenda()` dan `jenis()`; tidak bisa di-`new` | `Vehicle.php` |
| 9 | Interface | `PaymentInterface` diimplementasikan `CashPayment` dan `TransferPayment` | `app/Interfaces/PaymentInterface.php` |
| 10 | Static, Final, Trait | Trait `HasRentalPeriod` (dipakai `RentalService`); `final hitungSewa()`; `final class VehicleFactory`; `static` pada `VehicleFactory::fromModel()`, `PaymentFactory::make()`, dan `Vehicle::jumlahDibuat()` | `app/Traits/HasRentalPeriod.php`, `Vehicle.php`, `VehicleFactory.php` |
| 11 | Exception Handling | Custom exception: `RentalException` (induk), `VehicleNotAvailableException`, `RentalAlreadyReturnedException`, `PaymentException`; dilempar di service dan ditangkap dengan `try-catch` di controller | `app/Exceptions/`, `RentalController.php`, `PaymentController.php` |
| 12 | Relasi Objek & Database | `VehicleFactory::fromModel()` mengubah model Eloquent menjadi objek domain; relasi Eloquent `hasMany` dan `belongsTo` | `app/Domain/Vehicles/VehicleFactory.php`, `app/Models/` |
| 13 | MVC & Service Layer | Route -> Controller -> Service -> Model -> View. Contoh: `POST /rentals/{id}/pembayaran` -> `PaymentController` -> `PaymentService` -> `PaymentFactory` -> `Payment` -> `rentals/show.blade.php` | `routes/web.php`, `app/Http/Controllers/`, `app/Services/`, `resources/views/` |
| 14 | Testing & Publikasi | Unit test dan Feature test (`php artisan test`), riwayat commit bertahap, README, video demo | `tests/` |

### Alur Singkat Proses Bisnis

1. **Sewa**: `RentalController` -> `RentalService::buatSewa()` memeriksa ketersediaan (lempar `VehicleNotAvailableException` jika tidak tersedia), menghitung total, dan mengubah status kendaraan dalam satu transaksi database.
2. **Pengembalian**: `RentalService::kembalikan()` -> `hitungDenda()` membuat objek domain lewat `VehicleFactory`, lalu memanggil `hitungDenda()` milik `Car` atau `Motorcycle` (polymorphism).
3. **Pembayaran**: `PaymentService::bayar()` memilih class lewat `PaymentFactory`, lalu memanggil `bayar()` dari `PaymentInterface` tanpa peduli itu tunai atau transfer.

## Prasyarat

- [PHP 8.2+](https://www.php.net/) dan [Composer](https://getcomposer.org/)
- [XAMPP](https://www.apachefriends.org/) (untuk MySQL)
- [Git](https://git-scm.com/)
- [Postman](https://www.postman.com/) (opsional, untuk menguji API)

## Instalasi

### 1. Clone repository

```bash
git clone https://github.com/Cuki013/pbo-laravel-12-rental.git
cd pbo-laravel-12-rental
```

### 2. Install dependency

```bash
composer install
```

### 3. Siapkan file `.env`

```bash
# Windows (CMD)
copy .env.example .env

# Linux / macOS / Git Bash
cp .env.example .env
```

```bash
php artisan key:generate
```

Cek bagian berikut di `.env`:

```env
APP_NAME="Rental Kendaraan"

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_rental
DB_USERNAME=root
DB_PASSWORD=

# Server kedua khusus panggilan API internal (port berbeda dari server utama)
INTERNAL_API_URL=http://127.0.0.1:8011

# Data dummy Factory bergaya Indonesia
APP_FAKER_LOCALE=id_ID
```

> `APP_NAME` wajib memakai tanda kutip karena mengandung spasi. Tanpa kutip, Laravel menolak file `.env`.

### 4. Buat database

Nyalakan **MySQL** di XAMPP Control Panel, lalu buat database kosong `db_rental` (lewat phpMyAdmin di `http://localhost/phpmyadmin`):

```sql
CREATE DATABASE db_rental;
```

### 5. Migrate & seed

```bash
php artisan migrate:fresh --seed
```

Urutan seeder: `UserSeeder` → `VehicleTypeSeeder` → `VehicleSeeder` → `CustomerSeeder` → `RentalSeeder`.

> Big Warn `migrate:fresh` **menghapus semua data**. Jalankan lagi kapan saja untuk mengembalikan aplikasi ke kondisi demo yang bersih. Tanggal transaksi dibuat relatif terhadap hari ini, jadi data selalu terlihat baru.

### 6. Jalankan dua server

Buka **dua terminal** di folder project:

```bash
# Terminal 1 - server utama, dibuka di browser
php artisan serve
```

```bash
# Terminal 2 - server khusus panggilan API internal
php artisan serve --port=8011
```

Buka **http://127.0.0.1:8000**. Biarkan kedua terminal tetap berjalan.

#### Kenapa dua server?

`php artisan serve` hanya memproses **satu request dalam satu waktu**. Dashboard dan Laporan memanggil API aplikasi sendiri lewat `Http::get()`. Kalau panggilan itu dikirim ke server yang sama, server sedang sibuk memproses halaman yang justru menunggu balasan API tersebut, sehingga keduanya saling menunggu tanpa akhir (*deadlock*). Server kedua di port 8011 menangani panggilan API itu secara terpisah.

Kalau server 8011 lupa dinyalakan, Dashboard dan Laporan tetap terbuka dan menampilkan pesan untuk menyalakannya.

## Akun Demo

Semua akun memakai password `password`.

| Role | Email | Nama |
|---|---|---|
| Admin | `admin@rental.test` | Rudi Hartono |
| Petugas | `petugas1@rental.test` | Dewi Kartika |
| Petugas | `petugas2@rental.test` | Agus Prasetyo |

| Menu | Admin | Petugas |
|---|:---:|:---:|
| Dashboard, Penyewaan, Kendaraan, Pelanggan | Y | Y |
| Jenis Kendaraan, Laporan | Y  |  N  (403) |

## Menjalankan Test

```bash
php artisan test
```

Test memakai database sementara di memori (sqlite) sehingga data di `db_rental` tidak tersentuh. Cakupan: Unit test (`Vehicle`, `Car`, `Motorcycle`, pembayaran, trait, factory) dan Feature test (alur sewa, denda, pembayaran, hak akses, halaman).

## Dokumentasi Lain

- [`API.md`](API.md) - seluruh endpoint REST API, contoh request/response, dan status code
- [`DEMO.md`](DEMO.md) - skenario demo langkah demi langkah

## Riwayat Commit

Dikerjakan bertahap, satu commit per tahap (lihat `git log --oneline`).

| Tahap | Isi |
|---|---|
| 1 | Base project rental kendaraan (dari Neromie/app-rental) |
| 2 | Domain: `Vehicle` abstract, `Car`, `Motorcycle`, `VehicleFactory` (materi 1-8, 12) |
| 3 | Pembayaran: `PaymentInterface`, Cash/Transfer, `PaymentService`, tabel `payments` (materi 7, 9) |
| 4 | Trait, static/final, `RentalReceipt` (constructor-destructor), custom exception (materi 4, 10, 11) |
| 5 | Unit test dan Feature test (materi 14) |
| 6 | README, screenshot, dan video demo |
