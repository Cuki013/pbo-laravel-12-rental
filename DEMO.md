# Skenario Demo - Rental Kendaraan

Urutan demo: login → dashboard → jenis kendaraan → tambah kendaraan → tambah pelanggan → sewa baru → pengembalian + perawatan → pengembalian terlambat → laporan → hak akses petugas → proteksi hapus → API di Postman.

Setiap langkah berisi **aksi**, **hasil** yang harus terlihat, dan **poin penjelasan** (konsep yang disampaikan saat demo).

> Nama pelanggan, kendaraan, dan kode transaksi dari seeder **acak** setiap kali `migrate:fresh --seed`. Skenario ini memakai data yang **dibuat sendiri saat demo** (Toyota Fortuner, pelanggan Budi Santoso) supaya angkanya bisa ditebak.

---

## 0. Persiapan (sebelum demo dimulai)

1. Nyalakan **MySQL** di XAMPP Control Panel.
2. Reset database:
   ```bash
   php artisan migrate:fresh --seed
   ```
3. Jalankan dua server di dua terminal terpisah:
   ```bash
   php artisan serve
   ```
   ```bash
   php artisan serve --port=8011
   ```
4. Buka Postman, siapkan request dengan header `Accept: application/json`.
5. Buka browser di `http://127.0.0.1:8000`.

**Data awal:** 3 user, 4 jenis, 20 kendaraan, 15 pelanggan, sekitar 40 transaksi (3 berjalan, 2 terlambat, sisanya selesai, tersebar 6 bulan terakhir).

---

## 1. Login

| | |
|---|---|
| **Aksi** | Buka `http://127.0.0.1:8000/rentals` sebelum login. Lalu login dengan password salah. Terakhir login dengan `admin@rental.test` / `password`. |
| **Hasil** | Akses `/rentals` dilempar ke halaman login. Password salah menampilkan "Email atau password salah." dengan email tetap terisi. Login benar masuk ke Dashboard dengan pesan "Selamat datang, Rudi Hartono." |
| **Poin penjelasan** | Semua halaman dibungkus middleware `auth`. Login memakai `Auth::attempt()`, lalu `session()->regenerate()` untuk mencegah *session fixation*. Logout memanggil `invalidate()` dan `regenerateToken()`. |

---

## 2. Dashboard

| | |
|---|---|
| **Aksi** | Tunjukkan kartu ringkasan, grafik pendapatan, status armada, daftar terlambat, dan kendaraan terpopuler. |
| **Hasil** | Grafik batang 6 bulan terisi, bulan berjalan berwarna ungu tua. Bagian **Perlu ditindaklanjuti** berisi 2 transaksi terlambat. |
| **Poin penjelasan** | Dashboard **tidak query database langsung**. `DashboardController` memanggil `GET /api/stats` dan `GET /api/rentals?status=terlambat` lewat `Http::get()` ke server kedua (port 8011), karena `php artisan serve` hanya melayani satu request sekaligus. Kalau server 8011 mati, `try/catch ConnectionException` membuat halaman tetap tampil dengan pesan peringatan. Grafiknya murni HTML + CSS: tinggi batang = persentase terhadap bulan tertinggi. |

**Catat angka "Armada siap disewa"** untuk dibandingkan di langkah 6.

---

## 3. Jenis Kendaraan (khusus admin)

| | |
|---|---|
| **Aksi** | Klik **Jenis Kendaraan** → **+ Tambah Jenis**. Isi `SUV`, deskripsi `Mobil 7 kursi untuk medan berat.` → **Simpan**. Lalu coba hapus jenis **Mobil**. |
| **Hasil** | Jenis SUV tersimpan dengan 0 kendaraan. Hapus Mobil ditolak: "Jenis "Mobil" masih dipakai kendaraan, tidak bisa dihapus." |
| **Poin penjelasan** | Menu ini dan route-nya dibungkus middleware custom `admin` (`CheckAdminRole`). Jumlah kendaraan per jenis memakai `withCount('vehicles')`. |

---

## 4. Tambah Kendaraan

| | |
|---|---|
| **Aksi** | Klik **Kendaraan** → **+ Tambah Kendaraan**. Isi: Jenis **SUV**, Nama `Toyota Fortuner`, Merk `Toyota`, Plat `l 1234  abc` (huruf kecil, dua spasi), Tahun `2023`, Harga `900000` → **Simpan**. Lalu tambah lagi dengan plat `L 1234 ABC`. |
| **Hasil** | Tersimpan dengan plat **L 1234 ABC** dan status **Tersedia**. Percobaan kedua ditolak: "Plat nomor ini sudah terdaftar." |
| **Poin penjelasan** | `VehicleRequest::prepareForValidation()` merapikan plat sebelum divalidasi, jadi aturan `unique` tetap menangkap duplikat walau penulisannya beda. Form **tidak punya pilihan status**: kendaraan baru selalu tersedia, status hanya berubah lewat transaksi atau tombol perawatan. |

---

## 5. Tambah Pelanggan

| | |
|---|---|
| **Aksi** | Klik **Pelanggan** → **+ Tambah Pelanggan**. Isi NIK `35781234` (kurang dari 16 digit) → Simpan. Perbaiki: Nama `Budi Santoso`, NIK `3578 0101 0101 0001`, Email `Budi@Example.com`, Telepon `0812-3456-7890`, Alamat `Jl. Keputih No. 10, Surabaya` → **Simpan**. |
| **Hasil** | Percobaan pertama ditolak dengan pesan NIK harus 16 digit. Percobaan kedua tersimpan; NIK dan telepon disimpan sebagai angka saja, email jadi huruf kecil. |
| **Poin penjelasan** | `CustomerRequest::prepareForValidation()` membuang spasi/strip dan mengecilkan email sebelum validasi. NIK disimpan sebagai **string**, bukan integer, karena 16 digit bisa melebihi batas integer dan angka 0 di depan tidak boleh hilang. |

---

## 6. Sewa Baru (inti transaksi)

| | |
|---|---|
| **Aksi** | Klik **Penyewaan** → **+ Sewa Baru**. Pilih **Budi Santoso**, tanggal sewa hari ini, tanggal kembali **3 hari** lagi. Centang **Toyota Fortuner** dan satu motor. Perhatikan panel Ringkasan. → **Buat Transaksi**. |
| **Hasil** | Panel Ringkasan menghitung lama sewa dan total langsung saat kendaraan dicentang. Setelah simpan, muncul halaman detail dengan total **(900.000 + harga motor) × 3**. Di menu Kendaraan, Fortuner dan motor berstatus **Disewa**, dan tombol Ke Perawatan tidak muncul untuk keduanya. Angka "Armada siap disewa" di Dashboard berkurang 2. |
| **Poin penjelasan** | Hitungan di browser hanya pratinjau; angka yang disimpan dihitung ulang di server oleh `RentalService::buatSewa()`. Seluruh langkah (simpan `rentals`, simpan `rental_items`, ubah status kendaraan, update total) berjalan dalam `DB::transaction()`: kalau satu gagal, semua dibatalkan. `lockForUpdate()` mencegah dua petugas menyewakan kendaraan yang sama bersamaan. Harga per hari disalin ke `rental_items` (snapshot). |

**Tunjukkan juga:** buka form Sewa Baru lagi. Fortuner **tidak muncul** di pilihan karena statusnya bukan tersedia.

---

## 7. Pengembalian Tepat Waktu + Perawatan

| | |
|---|---|
| **Aksi** | Dari detail transaksi Budi, klik **Proses Pengembalian**. Tanggal dikembalikan hari ini. Centang **Masukkan ke perawatan** untuk Fortuner saja → **Konfirmasi Pengembalian**. |
| **Hasil** | "Pengembalian berhasil diproses." Denda Rp 0. Di menu Kendaraan, Fortuner **Perawatan**, motor **Tersedia**. |
| **Lanjutan** | Di daftar Kendaraan atau detail Fortuner, klik **Selesai Perawatan** → status kembali **Tersedia**. |
| **Poin penjelasan** | `RentalService::kembalikan()` juga berjalan dalam `DB::transaction()`. Kendaraan bisa langsung masuk perawatan setelah dikembalikan tanpa harus menambah data kendaraan baru. Alur status lengkapnya ada di README. |

---

## 8. Pengembalian Terlambat (denda)

| | |
|---|---|
| **Aksi** | Kembali ke Dashboard → bagian **Perlu ditindaklanjuti** → klik **Kembalikan** pada salah satu transaksi. Perhatikan pratinjau denda, lalu konfirmasi. Coba juga isi tanggal dikembalikan di masa depan. |
| **Hasil** | Form menampilkan hari telat dan denda sebelum disimpan. Setelah konfirmasi muncul "Pengembalian berhasil diproses. Denda keterlambatan Rp ...". Tanggal masa depan ditolak: "Tanggal pengembalian tidak boleh di masa depan." |
| **Poin penjelasan** | Denda = hari telat × total harga per hari semua kendaraan di transaksi. Status "terlambat" tidak disimpan di database, tapi dihitung saat ditampilkan (`Rental::statusTampil()`), jadi tidak perlu ada proses yang mengubah status setiap tengah malam. |

**Tunjukkan juga:** buka lagi URL `/rentals/{id}/kembalikan` transaksi yang sama → dilempar ke halaman detail dengan pesan "Transaksi ini sudah dikembalikan." Transaksi tidak bisa diproses dua kali.

---

## 9. Laporan (khusus admin)

| | |
|---|---|
| **Aksi** | Klik **Laporan**. Isi rentang tanggal bulan lalu → **Tampilkan**. Ganti status ke **Terlambat**. Klik **Cetak**. |
| **Hasil** | Kartu ringkasan dan baris total di bawah tabel berubah sesuai filter. Preview cetak hanya berisi judul, periode, ringkasan, dan tabel, tanpa sidebar dan tombol. |
| **Poin penjelasan** | Datanya dari `GET /api/rentals?dari=&sampai=&status=`. Total dihitung API dari **seluruh** data hasil filter dan dikirim lewat `additional(['ringkasan' => ...])`, bukan dijumlahkan dari halaman yang tampil. Data API berupa array, dibungkus `LengthAwarePaginator` supaya pagination yang sama tetap bisa dipakai. Tampilan cetak diatur CSS `@media print`. |

**Kalau ditanya kenapa total Laporan berbeda dengan Dashboard:** Dashboard hanya menghitung pendapatan yang sudah masuk (transaksi dikembalikan), sedangkan Laporan menghitung semua transaksi di periode itu termasuk yang masih berjalan.

---

## 10. Hak Akses Petugas

| | |
|---|---|
| **Aksi** | Klik ikon keluar di kartu user → login `petugas1@rental.test` / `password`. Ketik `/laporan` dan `/vehicle-types` di address bar. |
| **Hasil** | Menu Jenis Kendaraan dan Laporan tidak muncul. Kedua URL menampilkan **403 - Halaman ini khusus admin.** |
| **Poin penjelasan** | Menyembunyikan menu saja tidak cukup karena URL bisa diketik langsung. Yang benar-benar melindungi adalah middleware `admin` di route. |

---

## 11. Proteksi Hapus Data

| | |
|---|---|
| **Aksi** | Hapus **Toyota Fortuner** dari daftar kendaraan. Lalu hapus **Budi Santoso** dari daftar pelanggan. |
| **Hasil** | Ditolak dengan pesan merah: Fortuner "sudah punya riwayat sewa, tidak bisa dihapus...", Budi "sudah punya riwayat transaksi, tidak bisa dihapus." |
| **Poin penjelasan** | Kalau dihapus, riwayat transaksi dan laporan keuangan jadi rusak. Kendaraan yang tidak ingin disewakan lagi cukup dipindah ke Perawatan. |

---

## 12. REST API di Postman

Semua request memakai header `Accept: application/json`. Body JSON dipilih lewat **Body → raw → JSON**.

| No | Request | Hasil yang ditunjukkan |
|---|---|---|
| 1 | `GET /api/stats` | JSON statistik yang sama dengan isi Dashboard |
| 2 | `GET /api/vehicles?status=tersedia` | Daftar kendaraan + `links` dan `meta` pagination. Catat satu `id` |
| 3 | `POST /api/rentals` body `{"customer_id": 1, "user_id": 2, "tanggal_sewa": "<hari ini>", "tanggal_kembali": "<2 hari lagi>", "vehicle_ids": [<id tadi>]}` | **201 Created**, transaksi baru dengan `kode`, `lama_hari`, `total_harga`, petugas Dewi Kartika |
| 4 | Kirim ulang request no. 3 persis sama | **422**, "Kendaraan berikut sudah tidak tersedia: ..." |
| 5 | `POST /api/rentals` body `{}` | **422** dengan pesan per field |
| 6 | `PUT /api/rentals/{id dari no. 3}/kembalikan` body `{"tanggal_dikembalikan": "<hari ini>"}` | **200**, status `dikembalikan` |
| 7 | Kirim ulang request no. 6 | **422**, "Transaksi ini sudah dikembalikan sebelumnya." |
| 8 | `DELETE /api/vehicles/{id Fortuner}` | **409 Conflict**, kendaraan punya riwayat transaksi |
| 9 | `GET /api/vehicles/9999` | **404** dalam format JSON |

**Poin penjelasan:**

- API tidak menulis ulang logika transaksi. `Api\RentalController` memanggil `RentalService` yang sama dengan halaman web, jadi aturan harga dan denda dijamin identik.
- `Api\StoreRentalRequest` **mewarisi** `RentalRequest` dan hanya menambah `user_id` (API belum punya login, jadi petugas dikirim lewat body).
- Bentuk JSON diatur API Resource. NIK pelanggan disamarkan karena endpoint ini publik.
- Semua error di `/api/*` selalu JSON karena `shouldRenderJsonWhen()` di `bootstrap/app.php`.
- Arti status code: 201 data dibuat, 404 tidak ditemukan, 409 bentrok dengan kondisi data, 422 validasi gagal.

---

## Selesai

Setelah demo, jalankan `php artisan migrate:fresh --seed` kalau ingin mengembalikan data ke kondisi awal.
