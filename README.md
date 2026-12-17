# TransiStock — Laravel 13

Project TransiStock hasil penggabungan aplikasi PHP native pada `transistock 2.zip` dengan struktur dan data database dari file `basdat_tubes (2).sql`.

## Teknologi

- Laravel Framework `^13.0` (Composer akan mengambil patch Laravel 13.x paling baru yang tersedia saat instalasi).
- PHP 8.3–8.6.
- MySQL / MariaDB melalui ekstensi PHP `pdo_mysql`.
- Blade, Laravel Query Builder, session, validation, CSRF, dan Laravel Hash.

## Modul yang sudah dipindahkan ke Laravel

### Admin
- Dashboard ringkasan produk, barang masuk/keluar, pendapatan, aktivitas terbaru, dan stok prioritas.
- Master barang, kategori, serta supplier (tambah, lihat, ubah, hapus/nonaktifkan).
- Riwayat penerimaan supplier.
- Pemesanan ke supplier dan pemeriksaan kualitas barang. Hanya jumlah barang yang dinyatakan layak yang masuk ke stok gudang.
- Barang masuk manual, barang keluar dari gudang/kasir, dan distribusi dari gudang ke kasir.
- Riwayat perubahan stok dan notifikasi aktivitas.
- Pengaturan profil dan password akun Admin.

### Manager
- Dashboard ringkasan inventaris dan penjualan.
- Monitoring stok gudang dan kasir.
- Riwayat pergerakan stok dengan filter jenis, lokasi, dan tanggal.
- Laporan penjualan, barang masuk, barang keluar, serta distribusi berdasarkan rentang tanggal.
- Analisis performa produk (unit terjual, omzet, estimasi laba kotor).
- Ekspor CSV penjualan dan riwayat stok.
- Pengaturan profil dan password akun Manager.

### Kasir
- Dashboard kasir.
- POS: daftar produk yang tersedia di stok kasir, pencarian produk, keranjang, ubah jumlah, hapus item, kosongkan keranjang.
- Checkout pembayaran Tunai atau QRIS, validasi stok, perhitungan kembalian, penyimpanan transaksi/detail transaksi, dan riwayat stok.
- Struk transaksi dan riwayat transaksi pribadi.

## Struktur database

File `database/sql/basdat_tubes.sql` adalah dump SQL yang Anda unggah. Project ini sengaja mempertahankan nama tabel dan kolom pada dump tersebut, termasuk `id_user`, `id_barang`, `stok_barang`, `riwayat_stok`, `transaksi`, dan tabel detailnya. Dengan demikian, data contoh yang ada di dump tetap dapat dipakai.

**Penting:** import file SQL ke database kosong bernama `basdat_tubes`. Jangan jalankan `php artisan migrate:fresh` setelah import karena akan menghapus tabel database. Skema aplikasi ini menggunakan dump SQL sebagai sumber struktur database, bukan membuat tabel dengan penamaan Laravel default.

Tabel utama yang dipakai aplikasi:

`users`, `barang`, `kategori`, `supplier`, `stok_barang`, `barang_masuk`, `detail_barang_masuk`, `barang_keluar`, `detail_barang_keluar`, `distribusi_stok`, `detail_distribusi`, `pemesanan`, `detail_pemesanan`, `pemeriksaan_barang`, `transaksi`, `detail_transaksi`, `riwayat_stok`, dan `notifikasi`.

## Cara instalasi di Windows / XAMPP

1. Pastikan PHP XAMPP minimal 8.3 dan aktifkan ekstensi `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `xml`, `ctype`, dan `tokenizer` pada `php.ini`.
2. Jalankan Apache dan MySQL/MariaDB dari XAMPP.
3. Buka phpMyAdmin, buat database kosong bernama `basdat_tubes` dengan collation `utf8mb4_general_ci`.
4. Import file `database/sql/basdat_tubes.sql` ke database tersebut.
5. Buka terminal pada folder project ini dan jalankan:

   ```bash
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan storage:link
   ```

   Pada PowerShell, perintah salin file env dapat memakai:

   ```powershell
   Copy-Item .env.example .env
   ```

6. Buka `.env` dan sesuaikan koneksi database. Konfigurasi awal sudah diarahkan ke database `basdat_tubes`:

   ```env
   DB_CONNECTION=mariadb
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=basdat_tubes
   DB_USERNAME=root
   DB_PASSWORD=
   SESSION_DRIVER=file
   ```

   Sesuaikan `DB_PORT` dengan port MySQL lokal Anda, misalnya 3309 jika server Anda memakai port tersebut.

7. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

8. Buka `http://127.0.0.1:8000`.

CSS dan JavaScript utama sudah tersedia di `public/assets`, jadi `npm install` tidak diperlukan untuk menjalankan halaman dasar. `package.json` tetap disertakan untuk pengembangan frontend/Vite.

## Akun login dari dump SQL

Dump database berisi akun berikut:

| Role | Email |
|---|---|
| Admin | `admin@transistock.com` |
| Manager | `manager@transistock.com` |
| Kasir | `kasir@transistock.com` |

Nilai password pada dump merupakan hash bcrypt, sehingga password aslinya tidak dapat dibaca dari file SQL. Setelah database diimpor dan `.env` tersambung, atur password akun melalui Artisan. Contoh:

```bash
php artisan transistock:password admin@transistock.com "PasswordBaruAdmin!"
php artisan transistock:password manager@transistock.com "PasswordBaruManager!"
php artisan transistock:password kasir@transistock.com "PasswordBaruKasir!"
```

Gunakan password Anda sendiri (minimal 8 karakter). Jangan memakai contoh teks di atas sebagai password produksi.

## Catatan implementasi

- Login membaca tabel `users` dan memverifikasi hash yang sudah tersimpan menggunakan Laravel Hash (bcrypt).
- Role disimpan pada session `auth_user`; middleware `role` membatasi URL Admin, Manager, dan Kasir.
- Perubahan stok dilakukan di dalam transaksi database dan mencatat perubahan ke `riwayat_stok`.
- Checkout mengunci row stok dengan `lockForUpdate()` agar stok tidak terjual melebihi ketersediaan ketika ada transaksi bersamaan.
- Master data yang sudah direferensikan oleh histori tidak dipaksa dihapus; sistem mencoba menonaktifkan statusnya agar histori transaksi tetap utuh.
- Foto barang/kategori bawaan dari project PHP disalin ke `storage/app/public`. Jalankan `php artisan storage:link` agar file dapat ditampilkan.

## Sumber project

- Source PHP native: `transistock 2.zip` (struktur UI, alur halaman, dan modul bisnis dipindahkan ke Controller, Route, dan Blade Laravel).
- Database acuan: `basdat_tubes (2).sql` (skema, relasi, dan data awal). Dump SQL lama yang ada di ZIP tidak dipakai sebagai database utama karena Anda memberikan dump `basdat_tubes` terpisah sebagai sumber database terbaru.
