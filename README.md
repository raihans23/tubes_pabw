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

## REST API Transaksi (3 endpoint CRUD)

Tiga endpoint terpisah untuk modul transaksi Kasir, semuanya memakai **Laravel API Controller**, **Form Request validation**, **relasi Eloquent**, middleware **`api.auth`** + **`api.role`**, dan **`DB::transaction`** untuk konsistensi data.

| Endpoint | Resource | File Controller |
|---|---|---|
| `/api/v1/transactions` | Transactions API (data utama transaksi) | `app/Http/Controllers/Api/TransactionController.php` |
| `/api/v1/transactions/{id_transaksi}/items` | Transaction Items API (detail barang) | `app/Http/Controllers/Api/TransactionItemController.php` |
| `/api/v1/transactions/{id_transaksi}/payments` | Transaction Payments API (pembayaran) | `app/Http/Controllers/Api/TransactionPaymentController.php` |

### Daftar route

```
GET|HEAD  /api/v1/transactions
POST      /api/v1/transactions
GET|HEAD  /api/v1/transactions/{id}
PUT|PATCH /api/v1/transactions/{id}
DELETE    /api/v1/transactions/{id}
POST      /api/v1/transactions/{id}/finalize
POST      /api/v1/transactions/{id}/cancel

GET|HEAD  /api/v1/transactions/{id_transaksi}/items
POST      /api/v1/transactions/{id_transaksi}/items
GET|HEAD  /api/v1/transactions/{id_transaksi}/items/{id_detail}
PUT|PATCH /api/v1/transactions/{id_transaksi}/items/{id_detail}
DELETE    /api/v1/transactions/{id_transaksi}/items/{id_detail}

GET|HEAD  /api/v1/transactions/{id_transaksi}/payments
POST      /api/v1/transactions/{id_transaksi}/payments
GET|HEAD  /api/v1/transactions/{id_transaksi}/payments/{id_pembayaran}
PUT|PATCH /api/v1/transactions/{id_transaksi}/payments/{id_pembayaran}
DELETE    /api/v1/transactions/{id_transaksi}/payments/{id_pembayaran}
```

### Autentikasi & role

- Autentikasi memakai session login aplikasi (`auth_user`), sama seperti halaman web. Request API mengirim cookie session + header `X-CSRF-TOKEN` (nilai tersedia pada `<meta name="csrf-token">`).
- Tanpa login → `401`. Role tidak sesuai → `403`.
- **Kasir**: baca + tulis hanya untuk transaksi miliknya sendiri (`id_user` = user login).
- **Admin & Manager**: hanya baca (`GET`); endpoint tulis ditolak `403`.

### Aturan bisnis yang diterapkan

- `total` transaksi selalu dihitung ulang sistem dari `SUM(detail_transaksi.subtotal)`.
- `subtotal = qty × harga`, `harga` default diambil dari `barang.harga_jual`; `harga_modal` disimpan dari `barang.harga_modal`.
- `kembalian = uang_diterima − jumlah` dihitung sistem (tidak pernah dari input).
- Transaksi berstatus `DIPROSES` = draft/keranjang; stok kasir **belum** berkurang.
- Pembayaran yang menutup total → transaksi otomatis `SELESAI` dan stok `KASIR` berkurang + tercatat di `riwayat_stok` (jenis `PENJUALAN`).
- Pembatalan (`REFUND`) transaksi `SELESAI` mengembalikan stok kasir + tercatat di `riwayat_stok`.
- `DELETE` permanen hanya untuk transaksi `DIPROSES`; transaksi `SELESAI`/`REFUND` ditolak `422`.
- Semua perubahan memakai `DB::transaction` + `lockForUpdate()` pada baris stok.

### Tabel database

Tidak ada tabel duplikat. Yang dipakai adalah tabel asli `basdat_tubes`:
`transaksi`, `detail_transaksi`, `stok_barang`, `riwayat_stok`, `notifikasi`, `barang`, `users`.

Satu tabel tambahan `transaksi_pembayaran` dibuat lewat migration
`database/migrations/2026_12_17_000001_create_transaksi_pembayaran_table.php`
karena tabel `transaksi` hanya menyimpan satu kolom `metode_pembayaran` sehingga tidak dapat menampung CRUD pembayaran (termasuk pembayaran split). Migration ini juga menyalin data pembayaran transaksi lama.

### Integrasi halaman Kasir (POS)

`resources/views/cashier/pos.blade.php` + `public/assets/js/pos.js` memanggil ketiga endpoint tersebut:
keranjang → `POST /api/v1/transactions` lalu `POST|PATCH|DELETE .../items`, dan tombol bayar → `POST .../payments`.
Controller halaman Kasir (`app/Http/Controllers/CashierController.php`) memakai `App\Services\TransactionService` yang sama, sehingga form HTML tetap bekerja tanpa JavaScript.

### Menjalankan tes

```bash
./vendor/bin/phpunit --filter=TransactionApiTest
```

## REST API Modul Admin

Seluruh modul yang sebelumnya hanya tersedia lewat halaman web `/admin/...` kini juga punya REST API dengan **CRUD lengkap** (Create, Read, Update, Delete). Semua endpoint berada di bawah prefix `/api/v1/admin` dan **hanya bisa diakses role `admin`** (kasir & manager → `403`).

### 1. Master data

| Resource | Endpoint | Tabel |
|---|---|---|
| Barang | `/api/v1/admin/products` | `barang` |
| Kategori | `/api/v1/admin/categories` | `kategori` |
| Supplier | `/api/v1/admin/suppliers` | `supplier` |

Masing-masing: `GET` (list + filter), `POST`, `GET /{id}`, `PUT|PATCH /{id}`, `DELETE /{id}`.

- `GET /products?q=&id_kategori=&id_supplier=&status=&per_page=` — pencarian nama/SKU + filter.
- `POST /products` menerima `stok_gudang` (opsional) untuk mengisi stok awal.
- `DELETE` barang/kategori/supplier yang masih direferensikan data lain **tidak** dihapus permanen — statusnya diubah menjadi `NONAKTIF` agar histori tetap utuh (response tetap `200` dengan pesan penjelasan).

### 2. Persediaan

| Resource | Endpoint | Tabel |
|---|---|---|
| Barang masuk | `/api/v1/admin/incoming-stocks` | `barang_masuk` + `detail_barang_masuk` |
| Barang keluar | `/api/v1/admin/outgoing-stocks` | `barang_keluar` + `detail_barang_keluar` |
| Distribusi stok | `/api/v1/admin/distributions` | `distribusi_stok` + `detail_distribusi` |

CRUD lengkap. Perubahan stok otomatis:

- **Barang masuk** → stok `GUDANG` bertambah. Update/delete membalik dulu mutasi sebelumnya lalu menerapkan yang baru, jadi stok selalu konsisten.
- **Barang keluar** → stok pada `lokasi_stok` (`GUDANG`/`KASIR`) berkurang; ditolak `422` bila stok tidak cukup.
- **Distribusi** → stok `GUDANG` berkurang dan stok `KASIR` bertambah dalam satu transaksi database.

Semua mutasi tercatat di `riwayat_stok` dengan `referensi_tabel` + `referensi_id` dokumennya.

### 3. Pemesanan supplier

`/api/v1/admin/purchases` (tabel `pemesanan` + `detail_pemesanan`), CRUD penuh, plus:

- `POST /purchases/{id}/inspect` — periksa barang datang: isi `jumlah_diperiksa` & `jumlah_layak` per detail, sistem menghitung `jumlah_tidak_layak`, membuat `pemeriksaan_barang` + `barang_masuk`, menambah stok `GUDANG` untuk barang layak, lalu mengubah status PO menjadi `DITERIMA`.
- `POST /purchases/{id}/cancel` — ubah status menjadi `DIBATALKAN` (hanya selama belum `DITERIMA`).

Aturan: PO berstatus `DITERIMA` tidak dapat diubah, dihapus, atau diperiksa ulang (`422`).

### 4. Monitoring & penyesuaian stok

| Method | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/api/v1/admin/stocks` | Daftar stok per barang & lokasi + total gudang/kasir |
| `GET` | `/api/v1/admin/stocks/movements` | Riwayat mutasi stok (filter `id_barang`, `jenis`, `lokasi`, tanggal) |
| `PUT` | `/api/v1/admin/stocks/{id_stok}` | Penyesuaian stok / stock opname (dicatat sebagai `PENYESUAIAN`) |

### Ringkasan route

```
GET|HEAD  /api/v1/admin/products              POST /api/v1/admin/products
GET|HEAD  /api/v1/admin/products/{id}         PUT|PATCH /api/v1/admin/products/{id}         DELETE /api/v1/admin/products/{id}
GET|HEAD  /api/v1/admin/categories            POST /api/v1/admin/categories
GET|HEAD  /api/v1/admin/categories/{id}       PUT|PATCH /api/v1/admin/categories/{id}       DELETE /api/v1/admin/categories/{id}
GET|HEAD  /api/v1/admin/suppliers             POST /api/v1/admin/suppliers
GET|HEAD  /api/v1/admin/suppliers/{id}        PUT|PATCH /api/v1/admin/suppliers/{id}        DELETE /api/v1/admin/suppliers/{id}
GET|HEAD  /api/v1/admin/incoming-stocks       POST /api/v1/admin/incoming-stocks
GET|HEAD  /api/v1/admin/incoming-stocks/{id}  PUT|PATCH /api/v1/admin/incoming-stocks/{id}  DELETE /api/v1/admin/incoming-stocks/{id}
GET|HEAD  /api/v1/admin/outgoing-stocks       POST /api/v1/admin/outgoing-stocks
GET|HEAD  /api/v1/admin/outgoing-stocks/{id}  PUT|PATCH /api/v1/admin/outgoing-stocks/{id}  DELETE /api/v1/admin/outgoing-stocks/{id}
GET|HEAD  /api/v1/admin/distributions         POST /api/v1/admin/distributions
GET|HEAD  /api/v1/admin/distributions/{id}    PUT|PATCH /api/v1/admin/distributions/{id}    DELETE /api/v1/admin/distributions/{id}
GET|HEAD  /api/v1/admin/purchases             POST /api/v1/admin/purchases
GET|HEAD  /api/v1/admin/purchases/{id}        PUT|PATCH /api/v1/admin/purchases/{id}        DELETE /api/v1/admin/purchases/{id}
POST /api/v1/admin/purchases/{id}/inspect     POST /api/v1/admin/purchases/{id}/cancel
GET|HEAD  /api/v1/admin/stocks                GET /api/v1/admin/stocks/movements
PUT       /api/v1/admin/stocks/{id_stok}
```

Total: **40 route** untuk modul admin.

### File utama

| File | Isi |
|---|---|
| `routes/api.php` | Registrasi seluruh route API (transaksi + admin + manager) |
| `app/Http/Controllers/Api/Admin/*` | 8 controller (Product, Category, Supplier, IncomingStock, OutgoingStock, Distribution, Purchase, Stock) |
| `app/Http/Requests/*` | 14 Form Request validasi admin |
| `app/Http/Resources/*` | 8 API Resource (Product, Category, Supplier, IncomingStock, OutgoingStock, Distribution, Purchase, StockMovement) |
| `app/Services/StockService.php` | Mutasi stok (masuk/keluar/distribusi) + `riwayat_stok` |
| `app/Services/PurchaseService.php` | CRUD pemesanan + pemeriksaan barang datang |
| `app/Models/*` | 9 model baru: BarangMasuk, BarangKeluar, DistribusiStok, Pemesanan, PemeriksaanBarang, dan detail-detailnya |
| `tests/Feature/AdminApiTest.php` | 13 tes / 114 assertion untuk seluruh endpoint admin |

### Menjalankan tes

```bash
./vendor/bin/phpunit --filter=AdminApiTest
./vendor/bin/phpunit                     # 50 tes, 416 assertion
```

## REST API Modul Manager

Sebelumnya modul Manager hanya tersedia lewat halaman web `/manager/...` (query langsung di `ManagerController`, tanpa API). Sekarang seluruh modul Manager juga punya REST API dengan **CRUD lengkap** di bawah prefix `/api/v1/manager` dan **hanya bisa diakses role `manager`** (admin & kasir → `403`).

Minimal **3 resource CRUD penuh** (Create, Read, Update, Delete):

| Resource | Endpoint | Tabel |
|---|---|---|
| Barang | `/api/v1/manager/products` | `barang` |
| Kategori | `/api/v1/manager/categories` | `kategori` |
| Supplier | `/api/v1/manager/suppliers` | `supplier` |

Masing-masing: `GET` (list + filter), `POST`, `GET /{id}`, `PUT|PATCH /{id}`, `DELETE /{id}`. Aturan validasi & penonaktifan data yang masih direferensikan sama dengan modul admin (memakai Form Request dan API Resource yang sama).

### Monitoring, penyesuaian stok, dan laporan

| Method | Endpoint | Fungsi |
|---|---|---|
| `GET` | `/api/v1/manager/stocks` | Monitoring stok per barang (gudang & kasir) + total gudang/kasir di `meta` |
| `GET` | `/api/v1/manager/stocks/{id_barang}` | Detail stok satu barang |
| `GET` | `/api/v1/manager/stock-movements` | Riwayat mutasi stok (filter `id_barang`, `jenis`, `lokasi`, `tanggal_mulai`, `tanggal_akhir`) |
| `PUT` | `/api/v1/manager/stocks/{id_stok}/adjust` | Penyesuaian stok / stock opname oleh manager (dicatat `PENYESUAIAN`) |
| `GET` | `/api/v1/manager/reports/sales` | Laporan penjualan + ringkasan (`revenue`, `transactions`, `incoming`, `outgoing`, `distributed`) |
| `GET` | `/api/v1/manager/reports/performance` | Performa produk (unit terjual, omzet, estimasi laba kotor) |

### Ringkasan route

```
GET|HEAD  /api/v1/manager/products            POST /api/v1/manager/products
GET|HEAD  /api/v1/manager/products/{id}       PUT|PATCH /api/v1/manager/products/{id}       DELETE /api/v1/manager/products/{id}
GET|HEAD  /api/v1/manager/categories          POST /api/v1/manager/categories
GET|HEAD  /api/v1/manager/categories/{id}     PUT|PATCH /api/v1/manager/categories/{id}     DELETE /api/v1/manager/categories/{id}
GET|HEAD  /api/v1/manager/suppliers           POST /api/v1/manager/suppliers
GET|HEAD  /api/v1/manager/suppliers/{id}      PUT|PATCH /api/v1/manager/suppliers/{id}      DELETE /api/v1/manager/suppliers/{id}
GET|HEAD  /api/v1/manager/stocks              GET /api/v1/manager/stock-movements
GET|HEAD  /api/v1/manager/stocks/{id_barang}  PUT /api/v1/manager/stocks/{id_stok}/adjust
GET|HEAD  /api/v1/manager/reports/sales       GET /api/v1/manager/reports/performance
```

Total: **21 route** untuk modul manager (15 route CRUD + 6 route monitoring/laporan).

### File utama

| File | Isi |
|---|---|
| `routes/api.php` | Registrasi route API (transaksi + admin + manager) |
| `app/Http/Controllers/Api/Manager/*` | 5 controller (Product, Category, Supplier, Stock, Report) |
| `app/Http/Resources/ManagerStockResource.php` | Resource monitoring stok gudang & kasir |
| `app/Http/Resources/SalesReportResource.php` | Resource baris laporan penjualan |
| `app/Http/Resources/ProductPerformanceResource.php` | Resource performa produk |
| `tests/Feature/ManagerApiTest.php` | 16 tes / 159 assertion untuk seluruh endpoint manager |
| `tests/Feature/ManagerUserManagementTest.php` | 6 tes / 48 assertion untuk CRUD manajemen pengguna (web) |

### Manajemen Pengguna (web)

Selain API di atas, role manager memiliki halaman `/manager/users` untuk CRUD akun pengguna
(tabel `users`): tambah pengguna, ubah data/role/password, serta aktif/nonaktifkan akun.
Akun nonaktif tidak dapat login. Kolom `users.status` dibuat oleh migration
`database/migrations/2026_12_26_101730_add_status_to_users_table.php` — jalankan
`php artisan migrate` bila belum.

### Menjalankan tes

```bash
./vendor/bin/phpunit --filter=ManagerApiTest
./vendor/bin/phpunit --filter=ManagerUserManagementTest
./vendor/bin/phpunit                     # 50 tes, 416 assertion
```
