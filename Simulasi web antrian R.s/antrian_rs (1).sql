-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 20 Des 2025 pada 12.33
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `antrian_rs`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `antrian`
--

CREATE TABLE `antrian` (
  `id` int(11) NOT NULL,
  `nomor_antrian` int(11) NOT NULL,
  `nama_pasien` varchar(100) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `telepon` varchar(20) DEFAULT NULL,
  `nominal_bayar` decimal(10,2) DEFAULT 0.00,
  `kode_bayar` varchar(50) DEFAULT NULL,
  `status_bayar` enum('belum','lunas') DEFAULT 'belum',
  `poli_tujuan` varchar(50) DEFAULT NULL,
  `status` enum('baru','menunggu','dipanggil','diproses','selesai') DEFAULT 'baru',
  `loket` varchar(50) DEFAULT NULL,
  `waktu_ambil` datetime DEFAULT current_timestamp(),
  `waktu_dipanggil` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `skip_count` int(11) DEFAULT 0,
  `is_skipped` tinyint(1) DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `konfigurasi`
--

CREATE TABLE `konfigurasi` (
  `id` int(11) NOT NULL,
  `nama_setting` varchar(50) NOT NULL,
  `nilai` varchar(100) NOT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `konfigurasi`
--

INSERT INTO `konfigurasi` (`id`, `nama_setting`, `nilai`, `keterangan`) VALUES
(1, 'waktu_skip_detik', '60', 'Waktu tunggu sebelum auto-skip (detik)'),
(2, 'max_skip_count', '3', 'Maksimal jumlah skip per antrian'),
(3, 'batch_size', '10', 'Jumlah antrian per batch');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `antrian_id` int(11) NOT NULL,
  `nomor_antrian` int(11) NOT NULL,
  `nama_pasien` varchar(100) NOT NULL,
  `nominal` decimal(10,2) NOT NULL,
  `kode_bayar` varchar(50) NOT NULL,
  `status_bayar` enum('pending','lunas','batal') DEFAULT 'pending',
  `waktu_dibuat` datetime DEFAULT current_timestamp(),
  `waktu_bayar` datetime DEFAULT NULL,
  `metode_bayar` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `riwayat_kunjungan`
--

CREATE TABLE `riwayat_kunjungan` (
  `id` int(11) NOT NULL,
  `nomor_antrian` int(11) NOT NULL,
  `nama_pasien` varchar(100) DEFAULT NULL,
  `poli_tujuan` varchar(50) DEFAULT NULL,
  `waktu_masuk` datetime DEFAULT NULL,
  `waktu_selesai` datetime DEFAULT NULL,
  `total_skip` int(11) DEFAULT 0,
  `nominal_bayar` decimal(10,2) DEFAULT 0.00,
  `status_bayar` varchar(20) DEFAULT 'belum'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `antrian`
--
ALTER TABLE `antrian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_nomor` (`nomor_antrian`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_loket` (`loket`),
  ADD KEY `idx_skip` (`is_skipped`,`skip_count`);

--
-- Indeks untuk tabel `konfigurasi`
--
ALTER TABLE `konfigurasi`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_setting` (`nama_setting`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_bayar` (`kode_bayar`),
  ADD KEY `idx_kode` (`kode_bayar`),
  ADD KEY `idx_status` (`status_bayar`),
  ADD KEY `fk_pembayaran_antrian` (`antrian_id`);

--
-- Indeks untuk tabel `riwayat_kunjungan`
--
ALTER TABLE `riwayat_kunjungan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tanggal` (`waktu_selesai`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `antrian`
--
ALTER TABLE `antrian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `konfigurasi`
--
ALTER TABLE `konfigurasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `riwayat_kunjungan`
--
ALTER TABLE `riwayat_kunjungan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
