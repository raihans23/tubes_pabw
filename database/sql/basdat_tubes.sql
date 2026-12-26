-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Waktu pembuatan: 17 Des 2026 pada 07.00
-- Versi server: 10.4.28-MariaDB
-- Versi PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `basdat_tubes`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang`
--

CREATE TABLE `barang` (
  `id_barang` int(11) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `sku` varchar(50) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `id_supplier` int(11) NOT NULL,
  `harga_modal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `harga_jual` decimal(12,2) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `status` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang`
--

INSERT INTO `barang` (`id_barang`, `nama_barang`, `sku`, `id_kategori`, `id_supplier`, `harga_modal`, `harga_jual`, `foto`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Silverqueen', 'SQ001', 3, 2, 21300.00, 24000.00, 'f3b2c004b0ed1a23e93edc22cfd23890.jpg', 'AKTIF', '2026-12-03 11:30:18', '2026-12-10 11:21:14'),
(2, 'Pocari Sweet', 'PS001', 2, 1, 6000.00, 7500.00, '12042b7ef7fe9b0986f4c77bdf1466e1.jpg', 'AKTIF', '2026-12-05 06:40:27', '2026-12-11 01:19:49'),
(5, 'Minyak Goreng', 'MG001', 4, 3, 77000.00, 84000.00, 'minyak_goreng.webp', 'AKTIF', '2026-12-16 03:48:03', '2026-12-16 04:05:34');

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang_keluar`
--

CREATE TABLE `barang_keluar` (
  `id_keluar` int(11) NOT NULL,
  `kode_keluar` varchar(50) NOT NULL,
  `tanggal_keluar` datetime DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `lokasi_stok` enum('GUDANG','KASIR') NOT NULL,
  `alasan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang_keluar`
--

INSERT INTO `barang_keluar` (`id_keluar`, `kode_keluar`, `tanggal_keluar`, `id_user`, `lokasi_stok`, `alasan`) VALUES
(1, 'BKL-20261210122114-839', '2026-12-10 18:21:14', 1, 'GUDANG', 'RUSAK - Kemasannya kebuka'),
(2, 'BKL-20261211021949-758', '2026-12-11 08:19:49', 1, 'KASIR', 'KEDALUWARSA');

-- --------------------------------------------------------

--
-- Struktur dari tabel `barang_masuk`
--

CREATE TABLE `barang_masuk` (
  `id_masuk` int(11) NOT NULL,
  `kode_masuk` varchar(50) NOT NULL,
  `tanggal_masuk` datetime DEFAULT current_timestamp(),
  `id_supplier` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `catatan` text DEFAULT NULL,
  `id_pemeriksaan` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `barang_masuk`
--

INSERT INTO `barang_masuk` (`id_masuk`, `kode_masuk`, `tanggal_masuk`, `id_supplier`, `id_user`, `catatan`, `id_pemeriksaan`) VALUES
(4, 'BM-20261203123018-57B8', '2026-12-03 18:30:18', 2, 1, 'Barang diterima dalam kondisi baik dan jumlah sesuai dengan Surat Jalan / PO', NULL),
(5, 'BM-20261205074027-3C55', '2026-12-05 13:40:27', 1, 1, 'Barang bagus', NULL),
(10, 'BM-20261216045527-9F5D', '2026-12-16 10:55:27', 3, 1, '-', 1),
(11, 'BM-20261217030946-A9C0', '2026-12-17 09:09:46', 2, 1, 'barang yang masuk hanya 15 meskipun pesan nya 20, dikarenakan 5 unit tidak layak', 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_barang_keluar`
--

CREATE TABLE `detail_barang_keluar` (
  `id_detail_keluar` int(11) NOT NULL,
  `id_keluar` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_barang_keluar`
--

INSERT INTO `detail_barang_keluar` (`id_detail_keluar`, `id_keluar`, `id_barang`, `jumlah`) VALUES
(1, 1, 1, 1),
(2, 2, 2, 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_barang_masuk`
--

CREATE TABLE `detail_barang_masuk` (
  `id_detail_masuk` int(11) NOT NULL,
  `id_masuk` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `id_detail_pemesanan` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_barang_masuk`
--

INSERT INTO `detail_barang_masuk` (`id_detail_masuk`, `id_masuk`, `id_barang`, `jumlah`, `harga_beli`, `id_detail_pemesanan`) VALUES
(1, 4, 1, 80, 21300.00, NULL),
(2, 5, 2, 70, 6000.00, NULL),
(7, 10, 5, 34, 77000.00, 1),
(8, 11, 2, 15, 6000.00, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_distribusi`
--

CREATE TABLE `detail_distribusi` (
  `id_detail_distribusi` int(11) NOT NULL,
  `id_distribusi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_distribusi`
--

INSERT INTO `detail_distribusi` (`id_detail_distribusi`, `id_distribusi`, `id_barang`, `jumlah`) VALUES
(1, 1, 1, 30),
(2, 2, 2, 5),
(3, 3, 2, 60),
(4, 3, 1, 40),
(5, 4, 5, 14),
(6, 5, 5, 6);

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pemesanan`
--

CREATE TABLE `detail_pemesanan` (
  `id_detail_pemesanan` int(11) NOT NULL,
  `id_pemesanan` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `jumlah_pesan` int(11) NOT NULL,
  `harga_pesan` decimal(12,2) NOT NULL,
  `jumlah_diperiksa` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_layak` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `jumlah_tidak_layak` int(11) UNSIGNED NOT NULL DEFAULT 0,
  `catatan_pemeriksaan` text DEFAULT NULL
) ;

--
-- Dumping data untuk tabel `detail_pemesanan`
--

INSERT INTO `detail_pemesanan` (`id_detail_pemesanan`, `id_pemesanan`, `id_barang`, `jumlah_pesan`, `harga_pesan`, `jumlah_diperiksa`, `jumlah_layak`, `jumlah_tidak_layak`, `catatan_pemeriksaan`) VALUES
(1, 1, 5, 35, 77000.00, 35, 34, 1, '1 produk kemasannya ada yang bolong'),
(2, 2, 2, 20, 6000.00, 20, 15, 5, '5 kemasan bocor');

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_transaksi`
--

CREATE TABLE `detail_transaksi` (
  `id_detail` int(11) NOT NULL,
  `id_transaksi` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `harga_modal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_transaksi`
--

INSERT INTO `detail_transaksi` (`id_detail`, `id_transaksi`, `id_barang`, `qty`, `harga`, `harga_modal`, `subtotal`) VALUES
(1, 1, 2, 1, 7500.00, 6000.00, 7500.00),
(2, 1, 1, 5, 24000.00, 21300.00, 120000.00),
(3, 2, 1, 20, 24000.00, 21300.00, 480000.00),
(6, 3, 5, 2, 84000.00, 77000.00, 168000.00),
(7, 4, 2, 1, 7500.00, 6000.00, 7500.00),
(8, 4, 5, 1, 84000.00, 77000.00, 84000.00),
(9, 5, 1, 5, 24000.00, 21300.00, 120000.00),
(10, 5, 2, 9, 7500.00, 6000.00, 67500.00),
(11, 5, 5, 2, 84000.00, 77000.00, 168000.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `distribusi_stok`
--

CREATE TABLE `distribusi_stok` (
  `id_distribusi` int(11) NOT NULL,
  `kode_distribusi` varchar(50) NOT NULL,
  `tanggal_distribusi` datetime DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `distribusi_stok`
--

INSERT INTO `distribusi_stok` (`id_distribusi`, `kode_distribusi`, `tanggal_distribusi`, `id_user`, `catatan`) VALUES
(1, 'DST-20261203124629-550', '2026-12-03 18:46:29', 1, ''),
(2, 'DST-20261205075016-872', '2026-12-05 13:50:16', 1, 'Buat jualan'),
(3, 'DST-20261210115957-547', '2026-12-10 17:59:57', 1, ''),
(4, 'DST-20261216050826-104', '2026-12-16 11:08:26', 1, 'tes'),
(5, 'DST-20261217031009-868', '2026-12-17 09:10:09', 1, '');

-- --------------------------------------------------------

--
-- Struktur dari tabel `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF',
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`, `status`, `foto`, `created_at`) VALUES
(2, 'Minuman', 'Pilihan lengkap minuman segar dan bernutrisi siap kirim, mulai dari air mineral, kopi, teh, susu, hingga minuman penyegar favoritmu.', 'AKTIF', '40c4c728c10f232077f4e875ab421d3f.png', '2026-12-03 09:58:43'),
(3, 'Snack', 'Koleksi lengkap camilan gurih dan manis favorit siap kirim untuk menemani waktu kerja, belajar, maupun kumpul bersama keluarga.', 'AKTIF', '52fdd50599f0053b51c290cd5a693bd1.png', '2026-12-03 10:03:22'),
(4, 'Sembako', 'Koleksi lengkap bahan makanan pokok dan kebutuhan dapur sehari-hari dengan kualitas terjamin.', 'AKTIF', 'c85ec816ac36940db5596e3466ac2adc.png', '2026-12-03 10:33:16');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id_notifikasi` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `judul` varchar(150) NOT NULL,
  `pesan` text NOT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `status` enum('BELUM_DIBACA','DIBACA') DEFAULT 'BELUM_DIBACA'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id_notifikasi`, `id_user`, `judul`, `pesan`, `kategori`, `tanggal`, `status`) VALUES
(1, 1, 'Distribusi Stok - Silverqueen', '30 unit · Administrator | Kode: DST-20261203124629-550', 'DISTRIBUSI', '2026-12-03 18:46:29', 'BELUM_DIBACA'),
(2, 1, 'Barang Masuk - Silverqueen', '80 unit · Administrator | Kode: BM-20261203123018-57B8', 'BARANG_MASUK', '2026-12-03 18:30:18', 'DIBACA'),
(3, 1, 'Barang Masuk Berhasil', 'Penerimaan barang dengan kode BM-20261205074027-3C55 berhasil dicatat. Total 1 jenis barang dengan jumlah 70 unit.', 'BARANG_MASUK', '2026-12-05 13:40:27', 'BELUM_DIBACA'),
(4, 1, 'Distribusi Stok Berhasil', 'Distribusi dengan kode DST-20261205075016-872 berhasil dilakukan. Sebanyak 1 jenis barang dengan total 5 unit telah dipindahkan dari gudang ke kasir.', 'DISTRIBUSI', '2026-12-05 13:50:16', 'BELUM_DIBACA'),
(5, 1, 'Penjualan Berhasil', 'Transaksi TRX-20261210115253-B7F6B6 berhasil diselesaikan oleh Kasir. Total 2 jenis produk dengan jumlah 6 unit. Total penjualan Rp 127.500', 'PENJUALAN', '2026-12-10 17:52:53', 'BELUM_DIBACA'),
(6, 1, 'Penjualan Berhasil', 'Transaksi TRX-20261210115902-FB1577 berhasil diselesaikan oleh Kasir. Total 1 jenis produk dengan jumlah 20 unit. Total penjualan Rp 480.000', 'PENJUALAN', '2026-12-10 17:59:02', 'BELUM_DIBACA'),
(7, 1, 'Stok Barang Menipis', 'Stok gudang Pocari Sweet (SKU: PS001) tersisa 5 unit. [ID_BARANG:2]', 'STOK', '2026-12-10 17:59:57', 'DIBACA'),
(8, 1, 'Stok Barang Menipis', 'Stok gudang Silverqueen (SKU: SQ001) tersisa 10 unit. [ID_BARANG:1]', 'STOK', '2026-12-10 17:59:57', 'BELUM_DIBACA'),
(9, 1, 'Distribusi Stok Berhasil', 'Distribusi dengan kode DST-20261210115957-547 berhasil dilakukan. Sebanyak 2 jenis barang dengan total 100 unit telah dipindahkan dari gudang ke kasir.', 'DISTRIBUSI', '2026-12-10 17:59:57', 'BELUM_DIBACA'),
(10, 1, 'Barang Masuk Berhasil', 'Penerimaan barang dengan kode BM-20261216045527-9F5D berhasil dicatat. Total 1 jenis barang dengan jumlah 34 unit.', 'BARANG_MASUK', '2026-12-16 10:55:27', 'BELUM_DIBACA'),
(11, 1, 'Distribusi Stok Berhasil', 'Distribusi dengan kode DST-20261216050826-104 berhasil dilakukan. Sebanyak 1 jenis barang dengan total 14 unit telah dipindahkan dari gudang ke kasir.', 'DISTRIBUSI', '2026-12-16 11:08:26', 'BELUM_DIBACA'),
(12, 1, 'Penjualan Berhasil', 'Transaksi TRX-20261216051644-74BDBC berhasil diselesaikan oleh Kasir. Total 1 jenis produk dengan jumlah 2 unit. Total penjualan Rp 168.000', 'PENJUALAN', '2026-12-16 11:16:44', 'BELUM_DIBACA'),
(13, 1, 'Penjualan Berhasil', 'Transaksi TRX-20261216060706-54AB5E berhasil diselesaikan oleh Kasir. Total 2 jenis produk dengan jumlah 2 unit. Total penjualan Rp 91.500', 'PENJUALAN', '2026-12-16 12:07:06', 'BELUM_DIBACA'),
(14, 1, 'Barang Masuk Berhasil', 'Penerimaan barang dengan kode BM-20261217030946-A9C0 berhasil dicatat. Total 1 jenis barang dengan jumlah 15 unit.', 'BARANG_MASUK', '2026-12-17 09:09:46', 'BELUM_DIBACA'),
(15, 1, 'Distribusi Stok Berhasil', 'Distribusi dengan kode DST-20261217031009-868 berhasil dilakukan. Sebanyak 1 jenis barang dengan total 6 unit telah dipindahkan dari gudang ke kasir.', 'DISTRIBUSI', '2026-12-17 09:10:09', 'BELUM_DIBACA'),
(16, 1, 'Penjualan Berhasil', 'Transaksi TRX-20261217031132-DAFB7B berhasil diselesaikan oleh Kasir. Total 3 jenis produk dengan jumlah 16 unit. Total penjualan Rp 355.500', 'PENJUALAN', '2026-12-17 09:11:32', 'BELUM_DIBACA');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemeriksaan_barang`
--

CREATE TABLE `pemeriksaan_barang` (
  `id_pemeriksaan` int(11) NOT NULL,
  `id_pemesanan` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `tanggal_pemeriksaan` datetime NOT NULL DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pemeriksaan_barang`
--

INSERT INTO `pemeriksaan_barang` (`id_pemeriksaan`, `id_pemesanan`, `id_user`, `tanggal_pemeriksaan`, `catatan`) VALUES
(1, 1, 1, '2026-12-16 10:51:42', '-'),
(2, 2, 1, '2026-12-17 09:07:28', '-');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemesanan`
--

CREATE TABLE `pemesanan` (
  `id_pemesanan` int(11) NOT NULL,
  `kode_pemesanan` varchar(50) NOT NULL,
  `tanggal_pesan` datetime NOT NULL DEFAULT current_timestamp(),
  `id_supplier` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `status` enum('DRAFT','DIPESAN','DITERIMA','DIBATALKAN') NOT NULL DEFAULT 'DRAFT',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pemesanan`
--

INSERT INTO `pemesanan` (`id_pemesanan`, `kode_pemesanan`, `tanggal_pesan`, `id_supplier`, `id_user`, `status`, `catatan`) VALUES
(1, 'PO-20261216044803-3CC2', '2026-12-16 10:48:03', 3, 1, 'DIPESAN', '-'),
(2, 'PO-20261217030659-4C1E', '2026-12-17 09:06:59', 2, 1, 'DIPESAN', '-');

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_stok`
--

CREATE TABLE `riwayat_stok` (
  `id_riwayat` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `jenis` enum('BARANG_MASUK','DISTRIBUSI','PENJUALAN','BARANG_KELUAR','PENYESUAIAN') NOT NULL,
  `lokasi` enum('GUDANG','KASIR') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `stok_sebelum` int(11) NOT NULL,
  `stok_sesudah` int(11) NOT NULL,
  `referensi_tabel` varchar(50) DEFAULT NULL,
  `referensi_id` int(11) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `riwayat_stok`
--

INSERT INTO `riwayat_stok` (`id_riwayat`, `id_barang`, `id_user`, `jenis`, `lokasi`, `jumlah`, `stok_sebelum`, `stok_sesudah`, `referensi_tabel`, `referensi_id`, `keterangan`, `tanggal`) VALUES
(1, 1, 1, 'BARANG_MASUK', 'GUDANG', 80, 0, 80, 'barang_masuk', 4, 'Penerimaan barang dari supplier, kode BM-20261203123018-57B8', '2026-12-03 18:30:18'),
(2, 1, 1, 'DISTRIBUSI', 'GUDANG', 30, 80, 50, 'distribusi_stok', 1, 'Distribusi ke stok kasir', '2026-12-03 18:46:29'),
(3, 1, 1, 'DISTRIBUSI', 'KASIR', 30, 0, 30, 'distribusi_stok', 1, 'Penerimaan distribusi dari gudang', '2026-12-03 18:46:29'),
(4, 2, 1, 'BARANG_MASUK', 'GUDANG', 70, 0, 70, 'barang_masuk', 5, 'Penerimaan barang dari supplier, kode BM-20261205074027-3C55', '2026-12-05 13:40:27'),
(5, 2, 1, 'DISTRIBUSI', 'GUDANG', 5, 70, 65, 'distribusi_stok', 2, 'Distribusi ke stok kasir', '2026-12-05 13:50:16'),
(6, 2, 1, 'DISTRIBUSI', 'KASIR', 5, 0, 5, 'distribusi_stok', 2, 'Penerimaan distribusi dari gudang', '2026-12-05 13:50:16'),
(7, 2, 3, 'PENJUALAN', 'KASIR', 1, 5, 4, 'transaksi', 1, 'Penjualan melalui POS', '2026-12-10 11:52:53'),
(8, 1, 3, 'PENJUALAN', 'KASIR', 5, 30, 25, 'transaksi', 1, 'Penjualan melalui POS', '2026-12-10 11:52:53'),
(9, 1, 3, 'PENJUALAN', 'KASIR', 20, 25, 5, 'transaksi', 2, 'Penjualan melalui POS', '2026-12-10 11:59:02'),
(10, 2, 1, 'DISTRIBUSI', 'GUDANG', 60, 65, 5, 'distribusi_stok', 3, 'Distribusi ke stok kasir', '2026-12-10 17:59:57'),
(11, 2, 1, 'DISTRIBUSI', 'KASIR', 60, 4, 64, 'distribusi_stok', 3, 'Penerimaan distribusi dari gudang', '2026-12-10 17:59:57'),
(12, 1, 1, 'DISTRIBUSI', 'GUDANG', 40, 50, 10, 'distribusi_stok', 3, 'Distribusi ke stok kasir', '2026-12-10 17:59:57'),
(13, 1, 1, 'DISTRIBUSI', 'KASIR', 40, 5, 45, 'distribusi_stok', 3, 'Penerimaan distribusi dari gudang', '2026-12-10 17:59:57'),
(14, 1, 1, 'BARANG_KELUAR', 'GUDANG', 1, 10, 9, 'barang_keluar', 1, 'Kemasannya kebuka', '2026-12-10 18:21:14'),
(15, 2, 1, 'BARANG_KELUAR', 'KASIR', 4, 64, 60, 'barang_keluar', 2, '', '2026-12-11 08:19:49'),
(18, 5, 1, 'BARANG_MASUK', 'GUDANG', 34, 0, 34, 'barang_masuk', 10, 'Barang masuk dari pemesanan PO-20261216044803-3CC2, kode penerimaan BM-20261216045527-9F5D', '2026-12-16 10:55:27'),
(19, 5, 1, 'DISTRIBUSI', 'GUDANG', 14, 34, 20, 'distribusi_stok', 4, 'Distribusi ke stok kasir', '2026-12-16 11:08:26'),
(20, 5, 1, 'DISTRIBUSI', 'KASIR', 14, 0, 14, 'distribusi_stok', 4, 'Penerimaan distribusi dari gudang', '2026-12-16 11:08:26'),
(21, 5, 3, 'PENJUALAN', 'KASIR', 2, 14, 12, 'transaksi', 3, 'Penjualan melalui POS', '2026-12-16 05:16:44'),
(22, 2, 3, 'PENJUALAN', 'KASIR', 1, 60, 59, 'transaksi', 4, 'Penjualan melalui POS', '2026-12-16 06:07:06'),
(23, 5, 3, 'PENJUALAN', 'KASIR', 1, 12, 11, 'transaksi', 4, 'Penjualan melalui POS', '2026-12-16 06:07:06'),
(24, 2, 1, 'BARANG_MASUK', 'GUDANG', 15, 5, 20, 'barang_masuk', 11, 'Barang masuk dari pemesanan PO-20261217030659-4C1E, kode penerimaan BM-20261217030946-A9C0', '2026-12-17 09:09:46'),
(25, 5, 1, 'DISTRIBUSI', 'GUDANG', 6, 20, 14, 'distribusi_stok', 5, 'Distribusi ke stok kasir', '2026-12-17 09:10:09'),
(26, 5, 1, 'DISTRIBUSI', 'KASIR', 6, 11, 17, 'distribusi_stok', 5, 'Penerimaan distribusi dari gudang', '2026-12-17 09:10:09'),
(27, 1, 3, 'PENJUALAN', 'KASIR', 5, 45, 40, 'transaksi', 5, 'Penjualan melalui POS', '2026-12-17 03:11:32'),
(28, 2, 3, 'PENJUALAN', 'KASIR', 9, 59, 50, 'transaksi', 5, 'Penjualan melalui POS', '2026-12-17 03:11:32'),
(29, 5, 3, 'PENJUALAN', 'KASIR', 2, 17, 15, 'transaksi', 5, 'Penjualan melalui POS', '2026-12-17 03:11:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stok_barang`
--

CREATE TABLE `stok_barang` (
  `id_stok` int(11) NOT NULL,
  `id_barang` int(11) NOT NULL,
  `lokasi_stok` enum('GUDANG','KASIR') NOT NULL,
  `jumlah_stok` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `stok_barang`
--

INSERT INTO `stok_barang` (`id_stok`, `id_barang`, `lokasi_stok`, `jumlah_stok`) VALUES
(1, 1, 'GUDANG', 9),
(2, 2, 'GUDANG', 20),
(3, 1, 'KASIR', 40),
(4, 2, 'KASIR', 50),
(9, 5, 'GUDANG', 14),
(10, 5, 'KASIR', 15);

-- --------------------------------------------------------

--
-- Struktur dari tabel `supplier`
--

CREATE TABLE `supplier` (
  `id_supplier` int(11) NOT NULL,
  `nama_supplier` varchar(100) NOT NULL,
  `alamat` text DEFAULT NULL,
  `no_telp` varchar(30) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('AKTIF','NONAKTIF') DEFAULT 'AKTIF'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `supplier`
--

INSERT INTO `supplier` (`id_supplier`, `nama_supplier`, `alamat`, `no_telp`, `email`, `created_at`, `status`) VALUES
(1, 'PT Sinar Sosro', 'Jl. Soekarno-Hatta No. 327, Kebon Lega, Kec. Bojongloa Kidul, Kota Bandung, Jawa Barat 40235', '(022) 5203456', 'info@sinarsosro.id', '2026-12-03 10:04:21', 'AKTIF'),
(2, 'PT Indofood CBP Sukses Makmur Tbk', 'Jl. Raya Caringin No. 353, Babakan Ciparay, Kota Bandung, Jawa Barat 40223', '(022) 5401234', 'customercare@icbp.indofood.co.id', '2026-12-03 10:34:35', 'AKTIF'),
(3, 'CV Inti Pangan Distribusi', 'Jl. Kawaluyaan I No. 1, Jatisari, Buahbatu', '0831-5108-1444', 'cvintipangandistribusi@gmail.com', '2026-12-16 03:32:37', 'AKTIF');

-- --------------------------------------------------------

--
-- Struktur dari tabel `transaksi`
--

CREATE TABLE `transaksi` (
  `id_transaksi` int(11) NOT NULL,
  `kode_transaksi` varchar(50) NOT NULL,
  `id_user` int(11) NOT NULL,
  `tanggal` datetime DEFAULT current_timestamp(),
  `total` decimal(12,2) NOT NULL DEFAULT 0.00,
  `metode_pembayaran` varchar(50) DEFAULT NULL,
  `status` enum('SELESAI','DIPROSES','REFUND') DEFAULT 'SELESAI',
  `uang_diterima` decimal(15,2) NOT NULL DEFAULT 0.00,
  `kembalian` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `transaksi`
--

INSERT INTO `transaksi` (`id_transaksi`, `kode_transaksi`, `id_user`, `tanggal`, `total`, `metode_pembayaran`, `status`, `uang_diterima`, `kembalian`) VALUES
(1, 'TRX-20261210115253-B7F6B6', 3, '2026-12-10 11:52:53', 127500.00, 'TUNAI', 'SELESAI', 150000.00, 22500.00),
(2, 'TRX-20261210115902-FB1577', 3, '2026-12-10 11:59:02', 480000.00, 'QRIS', 'SELESAI', 480000.00, 0.00),
(3, 'TRX-20261216051644-74BDBC', 3, '2026-12-16 05:16:44', 168000.00, 'TUNAI', 'SELESAI', 200000.00, 32000.00),
(4, 'TRX-20261216060706-54AB5E', 3, '2026-12-16 06:07:06', 91500.00, 'TUNAI', 'SELESAI', 100000.00, 8500.00),
(5, 'TRX-20261217031132-DAFB7B', 3, '2026-12-17 03:11:32', 355500.00, 'TUNAI', 'SELESAI', 400000.00, 44500.00);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir','manager') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Administrator', 'admin@transistock.com', '$2y$10$E9Es1hZwmXJkJ7xY.NHlO.4JCUlMaSvEkhBo.Tke0yNJ0X4DK4Mte', 'admin', '2026-12-02 11:52:06'),
(2, 'Manager TransiStock', 'manager@transistock.com', '$2y$10$hXPMwqrujC7P9ioFK7DA6udWuyaH5PdjtGNvnJqLupd1wyCpz6T5e', 'manager', '2026-12-02 13:11:08'),
(3, 'Kasir TransiStock', 'kasir@transistock.com', '$2y$10$Yt8skD.kMbB.idtbj1DbA.gcRY2AQPneICD9nY5coMExJf3Af5SUC', 'kasir', '2026-12-02 15:40:58');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD PRIMARY KEY (`id_barang`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `fk_barang_kategori` (`id_kategori`),
  ADD KEY `fk_barang_supplier` (`id_supplier`);

--
-- Indeks untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD PRIMARY KEY (`id_keluar`),
  ADD UNIQUE KEY `kode_keluar` (`kode_keluar`),
  ADD KEY `fk_keluar_user` (`id_user`);

--
-- Indeks untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD PRIMARY KEY (`id_masuk`),
  ADD UNIQUE KEY `kode_masuk` (`kode_masuk`),
  ADD UNIQUE KEY `uq_barang_masuk_pemeriksaan` (`id_pemeriksaan`),
  ADD KEY `fk_masuk_supplier` (`id_supplier`),
  ADD KEY `fk_masuk_user` (`id_user`);

--
-- Indeks untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  ADD PRIMARY KEY (`id_detail_keluar`),
  ADD KEY `fk_detail_keluar_header` (`id_keluar`),
  ADD KEY `fk_detail_keluar_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  ADD PRIMARY KEY (`id_detail_masuk`),
  ADD UNIQUE KEY `uq_detail_masuk_pemesanan` (`id_detail_pemesanan`),
  ADD KEY `fk_detail_masuk_header` (`id_masuk`),
  ADD KEY `fk_detail_masuk_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_distribusi`
--
ALTER TABLE `detail_distribusi`
  ADD PRIMARY KEY (`id_detail_distribusi`),
  ADD KEY `fk_detail_distribusi_header` (`id_distribusi`),
  ADD KEY `fk_detail_distribusi_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD PRIMARY KEY (`id_detail_pemesanan`),
  ADD UNIQUE KEY `uq_pemesanan_barang` (`id_pemesanan`,`id_barang`),
  ADD KEY `fk_detail_pemesanan_barang` (`id_barang`);

--
-- Indeks untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD PRIMARY KEY (`id_detail`),
  ADD KEY `fk_detail_transaksi_header` (`id_transaksi`),
  ADD KEY `fk_detail_transaksi_barang` (`id_barang`);

--
-- Indeks untuk tabel `distribusi_stok`
--
ALTER TABLE `distribusi_stok`
  ADD PRIMARY KEY (`id_distribusi`),
  ADD UNIQUE KEY `kode_distribusi` (`kode_distribusi`),
  ADD KEY `fk_distribusi_user` (`id_user`);

--
-- Indeks untuk tabel `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id_notifikasi`),
  ADD KEY `fk_notifikasi_user` (`id_user`);

--
-- Indeks untuk tabel `pemeriksaan_barang`
--
ALTER TABLE `pemeriksaan_barang`
  ADD PRIMARY KEY (`id_pemeriksaan`),
  ADD UNIQUE KEY `uq_pemeriksaan_pemesanan` (`id_pemesanan`),
  ADD KEY `fk_pemeriksaan_user` (`id_user`);

--
-- Indeks untuk tabel `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD PRIMARY KEY (`id_pemesanan`),
  ADD UNIQUE KEY `uq_kode_pemesanan` (`kode_pemesanan`),
  ADD KEY `fk_pemesanan_supplier` (`id_supplier`),
  ADD KEY `fk_pemesanan_user` (`id_user`);

--
-- Indeks untuk tabel `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `fk_riwayat_barang` (`id_barang`),
  ADD KEY `fk_riwayat_user` (`id_user`);

--
-- Indeks untuk tabel `stok_barang`
--
ALTER TABLE `stok_barang`
  ADD PRIMARY KEY (`id_stok`),
  ADD UNIQUE KEY `uq_barang_lokasi` (`id_barang`,`lokasi_stok`);

--
-- Indeks untuk tabel `supplier`
--
ALTER TABLE `supplier`
  ADD PRIMARY KEY (`id_supplier`);

--
-- Indeks untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD PRIMARY KEY (`id_transaksi`),
  ADD UNIQUE KEY `kode_transaksi` (`kode_transaksi`),
  ADD KEY `fk_transaksi_user` (`id_user`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `barang`
--
ALTER TABLE `barang`
  MODIFY `id_barang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  MODIFY `id_keluar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  MODIFY `id_masuk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  MODIFY `id_detail_keluar` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  MODIFY `id_detail_masuk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `detail_distribusi`
--
ALTER TABLE `detail_distribusi`
  MODIFY `id_detail_distribusi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  MODIFY `id_detail_pemesanan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `distribusi_stok`
--
ALTER TABLE `distribusi_stok`
  MODIFY `id_distribusi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id_notifikasi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT untuk tabel `pemeriksaan_barang`
--
ALTER TABLE `pemeriksaan_barang`
  MODIFY `id_pemeriksaan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pemesanan`
--
ALTER TABLE `pemesanan`
  MODIFY `id_pemesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `stok_barang`
--
ALTER TABLE `stok_barang`
  MODIFY `id_stok` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT untuk tabel `supplier`
--
ALTER TABLE `supplier`
  MODIFY `id_supplier` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  MODIFY `id_transaksi` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `barang`
--
ALTER TABLE `barang`
  ADD CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_barang_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `barang_keluar`
--
ALTER TABLE `barang_keluar`
  ADD CONSTRAINT `fk_keluar_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `barang_masuk`
--
ALTER TABLE `barang_masuk`
  ADD CONSTRAINT `fk_barang_masuk_pemeriksaan` FOREIGN KEY (`id_pemeriksaan`) REFERENCES `pemeriksaan_barang` (`id_pemeriksaan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_masuk_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_masuk_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_barang_keluar`
--
ALTER TABLE `detail_barang_keluar`
  ADD CONSTRAINT `fk_detail_keluar_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_keluar_header` FOREIGN KEY (`id_keluar`) REFERENCES `barang_keluar` (`id_keluar`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_barang_masuk`
--
ALTER TABLE `detail_barang_masuk`
  ADD CONSTRAINT `fk_detail_masuk_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_masuk_header` FOREIGN KEY (`id_masuk`) REFERENCES `barang_masuk` (`id_masuk`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_masuk_pemesanan` FOREIGN KEY (`id_detail_pemesanan`) REFERENCES `detail_pemesanan` (`id_detail_pemesanan`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_distribusi`
--
ALTER TABLE `detail_distribusi`
  ADD CONSTRAINT `fk_detail_distribusi_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_distribusi_header` FOREIGN KEY (`id_distribusi`) REFERENCES `distribusi_stok` (`id_distribusi`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_pemesanan`
--
ALTER TABLE `detail_pemesanan`
  ADD CONSTRAINT `fk_detail_pemesanan_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pemesanan_header` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `detail_transaksi`
--
ALTER TABLE `detail_transaksi`
  ADD CONSTRAINT `fk_detail_transaksi_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_transaksi_header` FOREIGN KEY (`id_transaksi`) REFERENCES `transaksi` (`id_transaksi`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `distribusi_stok`
--
ALTER TABLE `distribusi_stok`
  ADD CONSTRAINT `fk_distribusi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `fk_notifikasi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pemeriksaan_barang`
--
ALTER TABLE `pemeriksaan_barang`
  ADD CONSTRAINT `fk_pemeriksaan_pemesanan` FOREIGN KEY (`id_pemesanan`) REFERENCES `pemesanan` (`id_pemesanan`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pemeriksaan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pemesanan`
--
ALTER TABLE `pemesanan`
  ADD CONSTRAINT `fk_pemesanan_supplier` FOREIGN KEY (`id_supplier`) REFERENCES `supplier` (`id_supplier`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pemesanan_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `riwayat_stok`
--
ALTER TABLE `riwayat_stok`
  ADD CONSTRAINT `fk_riwayat_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_riwayat_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `stok_barang`
--
ALTER TABLE `stok_barang`
  ADD CONSTRAINT `fk_stok_barang` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `transaksi`
--
ALTER TABLE `transaksi`
  ADD CONSTRAINT `fk_transaksi_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
