# Rental Kendaraan

Aplikasi manajemen rental kendaraan berbasis **Laravel 12**, dibuat sebagai Final Project mata kuliah Pemrograman Framework (opsi B: membuat aplikasi baru).

Aplikasi ini mencatat armada kendaraan, pelanggan, dan transaksi sewa. Transaksinya **bukan sekadar** tabel master yang berelasi dengan tabel detail: setiap sewa menghitung biaya otomatis, mengubah status kendaraan, dan menghitung denda keterlambatan saat pengembalian. Semua langkahnya dijalankan dalam satu *database transaction*.

Identitas Mahasiswa
	
Nama	[Bagus Prastio]
NPM    	[2025606601013]
Kelas	[A]
Tema	Sistem Rental Kendaraan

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
- **Seeder & Factory** data dummy bergaya Indonesia (20 kendaraan, 15 pelanggan, sekitar 40 transaksi tersebar 6 bulan)
- Fitur unik:
  **Denda bertingkat per jenis kendaraan**: mobil, pickup, dan minibus 150% dari tarif harian, motor 100%.
  **Pembayaran fleksibel**: bisa dicicil, transfer wajib nomor referensi, dan jumlah dibatasi sampai sisa tagihan.

## Teknologi

| Komponen | Versi / Keterangan |
|---|---|
| PHP | 8.2 atau lebih baru |
| Laravel | 12 |
| Database | MySQL (lewat XAMPP) |
| Tampilan | Blade + CSS custom (tanpa Tailwind/Bootstrap), font Plus Jakarta Sans |
| Pengujian API | Postman |

## Struktur Database

Enam tabel milik aplikasi (di luar tabel bawaan Laravel seperti `sessions`, `cache`, `jobs`):

```mermaid
erDiagram
    users ||--o{ rentals : "mencatat"
    customers ||--o{ rentals : "menyewa"
    rentals ||--|{ rental_items : "berisi"
    vehicles ||--o{ rental_items : "disewa di"
    vehicle_types ||--o{ vehicles : "mengelompokkan"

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
```

| Tabel | Peran |
|---|---|
| `users` | Admin dan petugas yang login dan mencatat transaksi |
| `vehicle_types` | Master jenis kendaraan (Mobil, Motor, Pickup, Minibus) |
| `vehicles` | Master armada beserta harga sewa per hari dan statusnya |
| `customers` | Master pelanggan |
| `rentals` | Header transaksi: siapa menyewa, kapan, total, denda, status |
| `rental_items` | Detail transaksi: kendaraan apa saja yang disewa |

`rental_items.harga_per_hari` menyimpan salinan harga **saat transaksi dibuat**, supaya transaksi lama tidak ikut berubah kalau harga kendaraan dinaikkan.

## Aturan Bisnis

**Biaya sewa** = jumlah harga per hari seluruh kendaraan × lama sewa. Sewa dan kembali di hari yang sama tetap dihitung 1 hari.

**Denda** = hari terlambat × jumlah harga per hari seluruh kendaraan dalam transaksi. Contoh: jatuh tempo 28/11, dikembalikan 30/11, harga Rp400.000/hari → telat 2 hari, denda Rp800.000.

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
| Validasi | `app/Http/Requests/` | Form Request per fitur; `Api/StoreRentalRequest` mewarisi `RentalRequest` dan menambah `user_id` |
| Middleware | `app/Http/Middleware/CheckAdminRole.php` | Alias `admin`, didaftarkan di `bootstrap/app.php` |
| API | `routes/api.php`, `app/Http/Controllers/Api/`, `app/Http/Resources/` | Response JSON dibentuk lewat API Resource |
| Dashboard & Laporan | `DashboardController`, `ReportController` | Mengambil data dari API aplikasi sendiri lewat Laravel HTTP Client |

`RentalService::buatSewa()` dan `kembalikan()` berjalan di dalam `DB::transaction()` dan memakai `lockForUpdate()`. Kalau satu langkah gagal, semua perubahan dibatalkan; kalau dua petugas memilih kendaraan yang sama bersamaan, hanya satu yang berhasil.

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

## Dokumentasi Lain

- [`API.md`](API.md) - seluruh endpoint REST API, contoh request/response, dan status code
- [`DEMO.md`](DEMO.md) - skenario demo langkah demi langkah

## Riwayat Pengerjaan

Dikerjakan bertahap di branch `dev`, satu commit per tahap, lalu di-merge ke `main`. Awalan commit `[P-n]` merujuk ke pertemuan yang materinya dipakai.

| Tahap | Isi |
|---|---|
| 1 | Inisialisasi project Laravel 12 |
| 2 | Migration 6 tabel dan model Eloquent dengan relasi |
| 3 | Seeder dan factory data rental |
| 4 | Layout Blade, CRUD jenis kendaraan dan kendaraan |
| 5 | CRUD pelanggan dengan pencarian dan validasi NIK |
| 6 | Login, role, middleware, transaksi sewa dan pengembalian |
| 7 | REST API dengan API Resource |
| 8 | Dashboard dan laporan yang mengonsumsi API internal |

**Pemetaan Implementasi 14 Materi PBO**

|No|        |Materi	                                    |Implementasi|	                               |Letak File|

1-2	    Class & Object                      Lebih dari 5 class domain: Vehicle, Car,        app/Domain/Vehicles/, app/Services/
                                            Motorcycle, VehicleFactory, CashPayment, 
                                            TransferPayment, PaymentFactory, 
                                            PaymentService, RentalReceipt,
                                            RentalService
                                            
3	Property & Method                       Property nama, tarifPerHari;                    app/Domain/Vehicles/Vehicle.php
                                            method hitungSewa(), hitungDenda(), 
                                            jenis()

4	Constructor & Destructor                __construct di Vehicle dan TransferPayment;     Vehicle.php, app/Services/Payments/TransferPayment.php,
                                            __construct + __destruct di RentalReceipt       app/Services/RentalReceipt.php
                                            (destructor menulis log)

5	Encapsulation                          $platNomor private, $nama dan                    app/Domain/Vehicles/Vehicle.php
                                           $tarifPerHari protected, getter dan setter 
                                           dengan validasi (setTarifPerHari) 

6	Inheritance                            Car dan Motorcycle meng-extends Vehicle          Car.php, Motorcycle.php

7	Polymorphism                           Override hitungDenda() pada Car (150%) dan       Car.php, Motorcycle.php, app/Services/Payments/
                                           Motorcycle (100%); CashPayment dan 
                                           TransferPayment punya perilaku bayar() 
                                           berbeda

8	Abstraction                            abstract class Vehicle dengan method             Vehicle.php
                                           abstract hitungDenda() dan jenis(); 
                                           tidak bisa di-new

9	Interface                              PaymentInterface diimplementasikan               app/Interfaces/PaymentInterface.php
                                           CashPayment dan TransferPayment

10	Static, Final, Trait                   Trait HasRentalPeriod (dipakai RentalService);   app/Traits/HasRentalPeriod.php, Vehicle.php, VehicleFactory.php
                                           final hitungSewa(); final class VehicleFactory;
                                           static pada VehicleFactory::fromModel(), 
                                           PaymentFactory::make(), 
                                           dan Vehicle::jumlahDibuat()

11	Exception Handling                     Custom exception: RentalException (induk),       app/Exceptions/, RentalController.php, PaymentController.php
                                           VehicleNotAvailableException, 
                                           RentalAlreadyReturnedException, 
                                           PaymentException; dilempar di service dan 
                                           ditangkap dengan try-catch di controller

12	Relasi Objek & Database                VehicleFactory::fromModel() mengubah model       app/Domain/Vehicles/VehicleFactory.php, app/Models/
                                           Eloquent menjadi objek domain; 
                                           relasi Eloquent hasMany dan belongsTo

13	MVC & Service Layer                    Route -> Controller -> Service -> Model          routes/web.php, app/Http/Controllers/, app/Services/, resources/views/
                                           -> View. Contoh: POST 
                                           /rentals/{id}/pembayaran -> 
                                           PaymentController -> PaymentService 
                                           -> PaymentFactory -> Payment ->
                                           rentals/show.blade.php

14	Testing & Publikasi                    Unit test dan Feature test (php artisan test),   tests/
                                           riwayat commit bertahap, README, video demo
