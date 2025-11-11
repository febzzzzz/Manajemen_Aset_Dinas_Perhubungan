-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 11 Nov 2025 pada 06.24
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `manajemen_aset_dishub_1`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `activity` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset_kendaraan`
--

CREATE TABLE `aset_kendaraan` (
  `id` int(11) NOT NULL,
  `jenis_kendaraan` varchar(100) NOT NULL,
  `merk_type` varchar(100) NOT NULL COMMENT 'Merk atau tipe kendaraan',
  `ukuran_cc` int(11) DEFAULT NULL COMMENT 'Ukuran mesin (CC)',
  `bahan` varchar(100) DEFAULT NULL COMMENT 'Jenis bahan bakar atau bahan kendaraan',
  `tahun` int(4) DEFAULT NULL COMMENT 'Tahun kendaraan',
  `no_rangka` varchar(50) DEFAULT NULL COMMENT 'Nomor rangka kendaraan',
  `no_mesin` varchar(50) DEFAULT NULL COMMENT 'Nomor mesin kendaraan',
  `no_polisi` varchar(20) DEFAULT NULL COMMENT 'Nomor polisi',
  `no_bpkb` varchar(50) DEFAULT NULL COMMENT 'Nomor BPKB',
  `nama_pemakai` varchar(100) DEFAULT NULL COMMENT 'Nama pengguna kendaraan',
  `lokasi` varchar(100) DEFAULT NULL COMMENT 'Lokasi kendaraan / pengguna',
  `tgl_pajak` date DEFAULT NULL COMMENT 'Tanggal pajak terakhir',
  `nilai_pajak` decimal(15,2) DEFAULT NULL COMMENT 'Nilai pajak (Rp)',
  `status_pajak` enum('sudah_bayar','belum_bayar') DEFAULT NULL COMMENT 'Status pajak (sudah bayar / belum)',
  `status_rsk` enum('normal','rusak','hilang','lelang') DEFAULT NULL COMMENT 'Status rusak / hilang / lelang',
  `no_srt_lelang` varchar(50) DEFAULT NULL COMMENT 'Nomor surat lelang',
  `no_srt_kehilangan` varchar(50) DEFAULT NULL COMMENT 'Nomor surat kehilangan',
  `status_pemakaian` enum('tersedia','dipinjam','maintenance','rusak','hilang') DEFAULT 'tersedia' COMMENT 'Status penggunaan kendaraan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Tanggal dibuat',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Tanggal diupdate'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aset_kendaraan`
--

INSERT INTO `aset_kendaraan` (`id`, `jenis_kendaraan`, `merk_type`, `ukuran_cc`, `bahan`, `tahun`, `no_rangka`, `no_mesin`, `no_polisi`, `no_bpkb`, `nama_pemakai`, `lokasi`, `tgl_pajak`, `nilai_pajak`, `status_pajak`, `status_rsk`, `no_srt_lelang`, `no_srt_kehilangan`, `status_pemakaian`, `created_at`, `updated_at`) VALUES
(15, 'Kendaraan Dinas Bermotor', 'PAJERO SPORT 2.4L DAKAR ULTIMA / JEEP', 2500, 'Besi', 2019, 'MMBGUKR10KH018182', '4N15UGA1548', 'KH 1922 AU', 'P06115128M', 'Kepala Dinas Yulindra Dedy, S.STP., M.Si', 'Kepala Dinas', '2025-12-06', 2458300.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(16, 'Kendaraan Dinas Bermotor', 'TOYOTA FORTUNER 2.8 VRZ', 2800, 'Besi', 2025, 'MHFB3FS11F72054', '1GDJ092252', 'KH 1315 TU', NULL, 'Kepala Dinas Yulindra Dedy, S.STP., M.Si', 'Kepala Dinas', NULL, NULL, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(17, 'Station Wagon', 'HONDA / CRV.RM32WD2.4RSATCKDI', 2500, 'Besi', 2017, 'MHRM3870HJ070180', 'KZ4Z939114722', 'KH 1753 AU', 'M10643295', 'Sekretaris Slamet Widodo, SE', 'Sekretaris', '2025-09-14', 2711200.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(18, 'Kendaraan Dinas Bermotor', 'TOYOTA / AVANZA NEW 1.5 V MATIC', 1500, 'Besi', 2018, 'MHKY5FBJ4JK026837', '2NRF94782', 'KH 1924 AU', 'P06115541', 'Kabid Pelayanan', 'Pelayanan', '2025-11-28', 1908100.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(19, 'Kendaraan Dinas Bermotor', 'TOYOTA / HILUX DOUBLE CABIN 2.4 G (4x4) DIESEL MT', 2500, 'Besi', 2022, 'MR0KB8CD2N1168466', '2GD1207017', 'KH 8090 TW', 'S07221953M', 'Operasional Umum', 'Operasional Umum', '2025-12-08', 3528800.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 13:48:07'),
(20, 'Kendaraan Dinas Bermotor', 'TOYOTA / HILUX DOUBLE CABIN 2.4 G (4x4) DIESEL MT', 2500, 'Besi', 2023, 'MR0KB8CD3N1133333', '2GD5338938', 'KH 8106 TW', 'T02703939', 'Operasional Umum', 'Operasional Umum', '2025-03-08', 2063500.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(21, 'Kendaraan Dinas Bermotor', 'TOYOTA / AVANZA 1.3 G MT', 1300, 'Besi', 2016, 'FRMMHFDG36K094348', 'D836758', 'KH 1163 TU', '5013755', 'Kabid Angk. Jalan Ahmad Isnaeni, ST., MT', 'Kabid Angkutan', '2021-06-22', 552500.00, '', '', NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(22, 'Kendaraan Dinas Bermotor', 'NISSAN / TERRANO D3 GD', 3000, 'Besi', 2000, 'VLD2M73938', 'Z3479625Y', 'KH 1146 TU', '1306663M', 'Kasubbag. KUK', 'Kasubbag KUK', '2022-08-07', 1391500.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(23, 'Kendaraan Dinas Bermotor', 'NISSAN / FRONTIER DOUBLE CABIN', 3000, 'Besi', 2006, 'CKLU2D710946', 'Z3D701027T', 'KH 8564 AW', 'E1936663M', 'Nor Halimah, S.S.T', 'Operasional Umum', '2022-07-27', 2703400.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(24, 'Pick Up', 'FORD RANGER / DOUBLE CABIN', 2500, 'Besi', 2012, 'MMBF5F40BW34584', 'WLAT1287666', 'KH 8564 AW', 'E1306663M', 'Operasional Umum', 'Operasional Umum', '2023-11-24', 1823800.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-22 04:48:24', '2025-10-22 07:59:17'),
(26, 'Kendaraan Dinas Bermotor', 'ISUZU / CXR TRUCK', 3300, 'Besi', 1994, 'MHCTL56TRCD01738', 'PS41748', 'KH 8102 AW', '2660662M', 'Operasional Umum', 'Operasional Umum', '2015-03-18', 808100.00, '', '', NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-11-10 16:46:15'),
(27, 'Roda Tiga', 'VIAR / KARYA 200 LONG', 200, 'Besi', 2015, 'MGVRB20TAFL201203', 'X300FMG15200683', 'KH 2466 TY', 'L04372380', 'Operasional Umum', 'Operasional Umum', '2025-02-25', 346700.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(28, 'Roda Tiga', 'VIAR / V 30 R/MT', 300, 'Besi', 2023, 'MGVRV30TAPL300840', 'X300FMG2330050', 'KH 4523 TY', 'U01963574', 'Operasional Umum', 'Operasional Umum', '2025-12-21', 298100.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(29, 'Roda Tiga', 'VIAR / V 30 R/MT', 300, 'Besi', 2023, 'MGVRV30TAPL300844', 'X300FMG2330051', 'KH 4522 TY', 'U01963575', 'Operasional Umum di Terminal Tipe B Natai Suka P. Bun', 'Operasional Umum', '2025-12-21', 298100.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(30, 'Sepeda Motor', 'SUZUKI / SHOGUN FL 125 D', 125, 'Besi', 2008, 'MH8F46SALJ810465', 'E342010650', 'KH 4703 AY', 'E92150207M', 'Sulis', 'Operasional Umum', '2026-03-12', 122800.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(31, 'Sepeda Motor', 'YAMAHA / VEGA R', 110, 'Besi', 2004, 'MH34D07026J78442', '4D7784643', 'KH 4703 AY', 'E3756652M', 'M. Alfan, A.Md', 'Operasional Umum', '2026-03-25', 106400.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(32, 'Sepeda Motor', 'KAWASAKI / KAZE ZONE R', 125, 'Besi', 2007, 'MH4AN1257HKF00014', 'AN125P02387', 'KH 4618 AY', 'E9210194M', 'Mei Dila', 'Operasional Umum', '2026-03-11', 121100.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(33, 'Sepeda Motor', 'YAMAHA / JUPITER Z', 110, 'Besi', 2007, 'MH32P20017K347177', 'F49J6201360', 'KH 4138 TY', '413886', 'Fathoni Septyadi, A.Md. KA', 'Operasional Umum', '2025-03-30', 111400.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(34, 'Sepeda Motor', 'HONDA / Vario L1K02Q3911AT', 160, 'Besi', 2021, 'MH1KF6116NK127975', 'KF41E1127714', 'KH 4263 TY', 'S07225327M', 'Operasional Umum', 'Operasional Umum', '2025-12-26', 183300.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(35, 'Sepeda Motor', 'HONDA / Vario L1K02Q3911AT', 160, 'Besi', 2022, 'MH1KF4119NK127369', 'KF41E1127706', 'KH 4262 TY', 'S07225327M', 'Operasional Umum', 'Operasional Umum', '2025-12-26', 180300.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(36, 'Sepeda Motor', 'HONDA / Vario L1K02Q3911AT', 160, 'Besi', 2023, 'MH1KF410PK177724', 'KF41E1089339', 'KH 4451 TY', 'U00516723', 'Operasional Umum', 'Operasional Umum', '2025-09-21', 122000.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(37, 'Sepeda Motor', 'HONDA CRF / MT', 150, 'Besi', 2024, 'MH1KD111XRK439162', 'KD11E1491362', 'KH 4577 TY', 'U06703964', 'Operasional Umum', 'Operasional Umum', '2026-04-17', 265800.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50'),
(38, 'Sepeda Motor', 'HONDA CRF / MT', 150, 'Besi', 2024, 'MH1KD111XRK492122', 'KD11E1491376', 'KH 4578 TY', 'U06703955M', 'Operasional Umum', 'Operasional Umum', '2026-04-17', 265800.00, '', NULL, NULL, NULL, 'tersedia', '2025-10-23 03:59:31', '2025-10-23 04:04:50');

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset_kendaraan_backup`
--

CREATE TABLE `aset_kendaraan_backup` (
  `id` int(11) NOT NULL DEFAULT 0,
  `kode_aset` varchar(20) NOT NULL,
  `jenis` enum('mobil','motor') NOT NULL,
  `merk` varchar(50) NOT NULL,
  `model` varchar(50) NOT NULL,
  `tahun` int(4) NOT NULL,
  `plat_nomor` varchar(15) NOT NULL,
  `warna` varchar(50) DEFAULT NULL,
  `kondisi` text NOT NULL DEFAULT 'baik',
  `status` enum('tersedia','dipinjam','maintenance') NOT NULL DEFAULT 'tersedia',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `aset_kendaraan_backup`
--

INSERT INTO `aset_kendaraan_backup` (`id`, `kode_aset`, `jenis`, `merk`, `model`, `tahun`, `plat_nomor`, `warna`, `kondisi`, `status`, `keterangan`, `created_at`, `updated_at`) VALUES
(1, 'KND001', 'mobil', 'Toyota', 'Avanza', 2020, 'B 1234 ABC', 'putih', 'baik', 'tersedia', '', '2025-09-08 02:23:39', '2025-10-22 02:31:09'),
(3, 'KND003', 'motor', 'Honda', 'Vario 150', 2022, 'B 9012 GHI', 'merah', 'baik', 'tersedia', '', '2025-09-08 02:23:39', '2025-10-15 01:28:30'),
(9, 'MT2025001', 'motor', 'Yamaha', 'Mx King', 2021, 'B 3456 JKL', 'merah', 'rusak_ringan', 'tersedia', '200cc', '2025-09-16 04:29:36', '2025-10-21 01:41:26'),
(10, 'MB2025001', 'mobil', 'Honda', 'Civic', 2025, 'A 6666 G', 'merah', 'baik', 'dipinjam', 'Bore Up', '2025-09-16 04:31:17', '2025-10-22 04:12:33'),
(11, 'MB2025002', 'mobil', 'Toyota', 'Fortuner', 2025, 'B 1234 CA', 'Hitam', 'baik', 'tersedia', '', '2025-09-22 03:06:46', '2025-10-21 09:04:38'),
(12, 'MB2025003', 'mobil', 'Toyota', 'innova', 2024, 'B 666 D', 'Hitam', 'baik', 'tersedia', 'Mantapp', '2025-09-23 07:08:02', '2025-10-15 01:20:51'),
(13, 'MT2025002', 'motor', 'Yamaha', 'Yamaha Jupiter z', 2007, 'KH 4138 AY', 'Merah Silver', 'baik', 'tersedia', 'Digunakan AN. Fathoni', '2025-10-21 01:47:59', '2025-10-21 01:47:59'),
(14, 'MB2025004', 'mobil', 'Toyota', 'innova', 2006, 'KH 1970 AU', 'Hitam', 'rusak_ringan', 'tersedia', 'Dipegang AN Andreas Palem S', '2025-10-21 01:49:01', '2025-10-21 01:49:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset_kib_a`
--

CREATE TABLE `aset_kib_a` (
  `id` int(11) NOT NULL,
  `provinsi` varchar(100) DEFAULT 'PROVINSI KALIMANTAN TENGAH',
  `kabupaten_kota` varchar(100) DEFAULT 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
  `bidang` varchar(100) DEFAULT 'Bidang Perhubungan',
  `unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `sub_unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `no_kode_lokasi` varchar(50) DEFAULT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `kode_barang` varchar(100) DEFAULT NULL,
  `register` varchar(100) DEFAULT NULL,
  `luas` decimal(10,2) NOT NULL,
  `tahun_pengadaan` year(4) DEFAULT NULL,
  `lokasi` varchar(100) NOT NULL,
  `hak` varchar(100) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `penggunaan` varchar(100) DEFAULT NULL,
  `asal_usul` varchar(100) DEFAULT NULL,
  `harga` decimal(15,2) DEFAULT 0.00,
  `sertifikat` varchar(50) DEFAULT NULL,
  `total` decimal(15,2) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset_kib_c`
--

CREATE TABLE `aset_kib_c` (
  `id` int(11) NOT NULL,
  `provinsi` varchar(100) DEFAULT 'PROVINSI KALIMANTAN TENGAH',
  `kabupaten_kota` varchar(100) DEFAULT 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
  `bidang` varchar(100) DEFAULT 'Bidang Perhubungan',
  `unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `sub_unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `no_kode_lokasi` varchar(50) DEFAULT NULL,
  `kode_barang` varchar(255) DEFAULT NULL,
  `register` varchar(100) DEFAULT NULL,
  `nama_barang` varchar(255) DEFAULT NULL,
  `lokasi` text DEFAULT NULL,
  `is_dermaga` enum('Ya','Tidak') DEFAULT 'Tidak' COMMENT 'Apakah ini Dermaga?',
  `status_tanah` varchar(100) NOT NULL,
  `no_kode_tanah` char(15) NOT NULL,
  `no_dokumen_gedung` varchar(100) NOT NULL,
  `tgl_dokumen_gedung` date DEFAULT NULL,
  `luas_lantai` decimal(10,2) DEFAULT NULL,
  `luas_tanah` decimal(10,2) DEFAULT NULL,
  `jenis_konstruksi` varchar(255) DEFAULT NULL,
  `tingkat` varchar(255) DEFAULT NULL,
  `tahun_dibangun` year(4) DEFAULT NULL,
  `kondisi_bangunan` varchar(255) DEFAULT NULL,
  `asal_usul` varchar(255) DEFAULT NULL,
  `harga` decimal(15,2) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `aset_kib_d`
--

CREATE TABLE `aset_kib_d` (
  `id` int(11) NOT NULL,
  `provinsi` varchar(100) DEFAULT 'PROVINSI KALIMANTAN TENGAH',
  `kabupaten_kota` varchar(100) DEFAULT 'PEMERINTAH PROVINSI KALIMANTAN TENGAH',
  `bidang` varchar(100) DEFAULT 'Bidang Perhubungan',
  `unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `sub_unit_organisasi` varchar(100) DEFAULT 'Dinas Perhubungan',
  `no_kode_lokasi` varchar(50) DEFAULT NULL,
  `kode_barang` varchar(100) NOT NULL,
  `register` int(10) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `lokasi` varchar(200) NOT NULL,
  `is_dermaga` enum('Ya','Tidak') DEFAULT 'Tidak' COMMENT 'Apakah ini Dermaga?',
  `jenis_konstruksi` varchar(50) NOT NULL,
  `panjang` decimal(10,2) DEFAULT NULL,
  `lebar` decimal(10,2) DEFAULT NULL,
  `luas` decimal(10,2) NOT NULL,
  `tgl_dokumen` date DEFAULT NULL,
  `no_dokumen` varchar(100) NOT NULL,
  `status_tanah` varchar(100) NOT NULL,
  `no_kode_tanah` char(20) NOT NULL,
  `asal_usul` text NOT NULL,
  `harga` decimal(15,2) NOT NULL,
  `total_harga` decimal(15,2) NOT NULL,
  `kondisi` enum('baik','kurang baik') DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pegawai`
--

CREATE TABLE `pegawai` (
  `id` int(11) NOT NULL,
  `nip` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `unit_kerja` varchar(100) NOT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pegawai`
--

INSERT INTO `pegawai` (`id`, `nip`, `nama`, `jabatan`, `unit_kerja`, `telepon`, `email`, `created_at`, `updated_at`, `password`) VALUES
(1, '197707171995111001', 'Yulindra Dedy, S.STP., M.Si', 'Kepala Dinas', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(2, '197203261998031004', 'Andreas Palem Santosa, S.T., M.T', 'Kepala Bidang Lalu Lintas Jalan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(3, '197411042006041010', 'Ahmad Isnanei, S.T, M.T', 'Kepala Bidang Angkutan Jalan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(4, '198105022006042013', 'Tabiin Mubarrokah, S.Kom, M.Eng', 'Analis Kebijakan Ahli Muda', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(5, '198411252008031002', 'Edwin Hariawan, S.Si.T, M.T', 'Kasi. Angkutan Pelayaran Rakyat dan ASDP', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(6, '197706241997031006', 'Joko Tri Wahyono, SE', 'Kepala Sub Bagian Penyusunan Program', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(7, '197210201992101001', 'Davi, S.T', 'Kasi. Angkutan Orang Dalam Trayek dan Terminal', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(8, '196903181993031005', 'Supriyadi, SE', 'Kasi. Kepelabuhanan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(9, '197009011994031009', 'Kaharuddin Mochtar, S.T', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(10, '197503062010031003', 'Tunggal Harianto Putro, S.H', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:50', '2025-10-22 02:54:50', NULL),
(11, '198309202010011008', 'Herman Fredriek Katoppo, S.Sos', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(12, '198810242011011001', 'Muhammad Ikhsan Siddiq, S.Si.T., M.T', 'Kasi. Pemaduan Moda dan Pengembangan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(13, '199001102014021002', 'Evantriyanto, S.S.T (TD)', 'Kasi. Rekayasa Lalu Lintas Jalan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(14, '199007252014022003', 'Nor Halimah, S.S.T.', 'Kepala Sub Bagian Keuangan, Umum dan Kepegawaian', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(15, '196802131990032003', 'Siti Bulkis', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(16, '197005011993031008', 'Syahlan', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(17, '197603181997032003', 'Syukimi', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(18, '197612241997031002', 'Sunyono', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(19, '199302162018041001', 'Pebrian Hidayat, S.S.T (TD)', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(20, '199509292018041001', 'Septian Dwi Atmoko, S.S.T (TD)', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(21, '198104082011011003', 'Syamsul Qomar, A.Md', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(22, '198806302021211009', 'Juniwan Ade Saputra, S.S.T (TD)', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:54:59', '2025-10-22 02:54:59', NULL),
(23, '199312032021021014', 'Wahyu Dwi Prasetiyo, S.ST', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(24, '199411032021021016', 'Novi Damar Kristanto, S.Tr.Pel', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(25, '199603252021022017', 'Zikrina Sekar Winastri, S.Ak', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(26, '199609262021021006', 'Ali Mushoffan, S.ST', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(27, '199702182021022013', 'Tiana Audya Putri, S.AN', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(28, '199010092014021002', 'Muhammad Alfiannoor, A.Md', 'Pengolah Data dan Informasi', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(29, '197903032007011009', 'Noor Susanto, S.Sos', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(30, '199005162015032001', 'Fatmah, S.M', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(31, '197309192007011015', 'Robiansyah', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(32, '197310242006041007', 'Muhamad Iman', 'Operator Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(33, '199610262018041001', 'Ongky Dwi Prastiya, S.Tr.Tra', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(34, '199511172018041001', 'Arif Alfaris, S.T', 'Penelaah Teknis Kebijakan', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(35, '199705312025041002', 'Seno Prakosa Nuswantoro, S.M', 'Analis Kebijakan Ahli Pertama', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(36, '199905042021041003', 'Muhamad Riza Kurniawanda, S.Kom', 'Analis Sumber Daya Manusia Aparatur Ahli Pertama', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(37, '200106262025041001', 'Fajar Trinanda Yuvinato, S.Kom', 'Analis Sumber Daya Manusia Aparatur Ahli Pertama', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:07', '2025-10-22 02:55:07', NULL),
(38, '197411272009011002', 'Wawantoro', 'Operator Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(39, '199509042018041001', 'Fathoni Septyadi, A.Md. KA', 'Pengolah Data dan Informasi', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(40, '199509282018041001', 'Agung Purwono, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(41, '199512172018041001', 'Agung Dwi Prasetyo, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(42, '199602062018042001', 'Sulistiwati Romadani, A.Md. KA', 'Pengolah Data dan Informasi', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(43, '199602292018041001', 'Willy Febri, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(44, '199604302018041002', 'Adrian Mangihut Tuah Pandiangan, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(45, '199605012018042001', 'Rinni Deviana, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(46, '199607092018041001', 'Fajrin Akbar Maulana, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(47, '199608102018041001', 'Laurensius Ary Wijonarko, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(48, '199608112018041001', 'Diasdio Irvan Hasudungan Pardede, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(49, '199608232018041001', 'Agustinus Daddy Prayogo, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(50, '199705052018042001', 'Mei Dila Primaning Rizki, A.Md. KA', 'Pengolah Data dan Informasi', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(51, '199507182018041001', 'Benli, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(52, '199107252020121009', 'Dhean Andhika Putra, A.Md. LLASDP', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:15', '2025-10-22 02:55:15', NULL),
(53, '199308142020121013', 'Yohanes Augusty Valentino Welan, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(54, '199703282020121010', 'Muhammad Luthfi Fathurrahman, A.Md. Tr.T', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(55, '199708252020121006', 'Richrolans Hartseifrid, A.Md. T', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(56, '199804212020121007', 'Muhammad Ridha, A.Md. T', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(57, '198412212007011002', 'Muhamad Noor', 'Operator Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(58, '197507032014061001', 'Musnali Hadi Kusuma', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(59, '198211062014061001', 'Iwan Jaya', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(60, '197304062007011018', 'Jumadi', 'Pengelola Umum Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(61, '198609162010011002', 'Randy Septanusa', 'Pengadministrasi Perkantoran', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(62, '199501282020231009', 'Alanri Langking, A.Md. KA', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(63, '199109242025212022', 'Wilda Miahrafi Reza, S.Ked', 'Penata Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(64, '199308142025211029', 'Guruh Prakatus Pamungkas, S.H', 'Penata Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(65, '199507052025211009', 'Rizkidya Assidiq Putra, S.H', 'Penata Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(66, '197801052025211003', 'Hamdi, A.Md', 'Pengelola Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(67, '196712252025211004', 'Taufan Adi Kusuma', 'Operator Layanan Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-22 02:55:22', '2025-10-22 02:55:22', NULL),
(68, '197504052025211004', 'Slamet Riyadi', 'Pengelola Umum Operasional', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(69, '23.1.2021.0002', 'Lukman Nortianto', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(70, '23.1.2021.0003', 'Elok Budiarti, SH', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(71, '23.1.2021.0004', 'Febrianto', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(72, '23.1.2021.0005', 'Hendrawan', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(73, '23.1.2021.0006', 'Hendro Prasetyo', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(74, '23.1.2021.0007', 'Heriyadi Dwi Perdana, S.Sos', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(75, '23.1.2021.0009', 'Ika Suria N.W., S.Sos', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(76, '23.1.2021.0011', 'Randi Derawan, SE', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(77, '23.1.2021.0012', 'M.S Yulianto', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(78, '23.1.2021.0014', 'Muhammad Afrizal Nuur, SH', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(79, '23.1.2021.0015', 'Sanjaya', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:19:13', '2025-10-23 04:19:13', NULL),
(80, '23.1.2021.0017', 'Novi Pietersz', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(81, '23.1.2021.0018', 'Yudistira Kustanto', 'Pengadministrasi Perizinan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(82, '23.1.2021.0019', 'Pery Wijaya', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(83, '23.1.2021.0022', 'Subhan Rasyid', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(84, '23.1.2021.0024', 'Susilawati', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(85, '23.1.2021.0026', 'Ricky Dwi Laksamana', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(86, '23.1.2021.0027', 'Wani Sorreng, S.Sos', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(87, '23.1.2021.0029', 'Ridho Fawzi Ilhami', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(88, '23.1.2021.0035', 'Sujarwo', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(89, '23.1.2021.0036', 'Ahmad Asna', 'Pengadministrai Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(90, '23.1.2021.0039', 'Helen, A.Ma', 'Operator Komunikasi', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(91, '23.1.2021.0010', 'Joko Warsito', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:22:49', '2025-10-23 04:22:49', NULL),
(92, '23.1.2021.0023', 'Sumardi', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:23:02', '2025-10-23 04:23:02', NULL),
(93, '23.1.2021.0013', 'Marsela', 'Pengadministrasi Persuratan', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:23:02', '2025-10-23 04:23:02', NULL),
(94, '23.1.2021.0020', 'Redi Yanto', 'Pengadministrasi Umum', 'Dinas Perhubungan', NULL, NULL, '2025-10-23 04:23:02', '2025-10-23 04:23:02', NULL);

--
-- Trigger `pegawai`
--
DELIMITER $$
CREATE TRIGGER `auto_create_user_from_pegawai` AFTER INSERT ON `pegawai` FOR EACH ROW BEGIN
    INSERT INTO users (
        nip,
        password,
        nama,
        role,
        pegawai_id,
        created_at,
        updated_at
    ) VALUES (
        NEW.nip,            -- NIP dari pegawai
        'nip_login',        -- Password default untuk NIP login
        NEW.nama,           -- Nama sama dengan pegawai
        'pegawai',          -- Role default
        NEW.id,             -- ID pegawai sebagai foreign key
        NOW(),              -- Created timestamp
        NOW()               -- Updated timestamp
    );
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemeliharaan`
--

CREATE TABLE `pemeliharaan` (
  `id` int(11) NOT NULL,
  `kendaraan_id` int(11) NOT NULL,
  `jenis_pemeliharaan` enum('rutin','perbaikan','service_berkala','emergency') NOT NULL,
  `tanggal_pemeliharaan` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `biaya` decimal(12,2) DEFAULT 0.00,
  `bengkel_service` varchar(200) DEFAULT NULL,
  `teknisi` varchar(100) DEFAULT NULL,
  `status` enum('scheduled','in_progress','completed','cancelled') DEFAULT 'scheduled',
  `kilometer_saat_service` int(11) DEFAULT NULL,
  `catatan_teknisi` text DEFAULT NULL,
  `parts_replaced` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `pegawai_id` int(11) NOT NULL,
  `kendaraan_id` int(11) NOT NULL,
  `tanggal_pinjam` datetime NOT NULL,
  `tanggal_kembali` datetime DEFAULT NULL,
  `tujuan` varchar(200) NOT NULL,
  `keperluan` text NOT NULL,
  `status` enum('dipinjam','dikembalikan') DEFAULT 'dipinjam',
  `approval_status` enum('pending','approved','rejected') DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `approval_notes` text DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') DEFAULT NULL,
  `keterangan_kembali` text DEFAULT NULL,
  `km_akhir` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `reminder_hours` int(11) DEFAULT 24
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `pegawai_id`, `kendaraan_id`, `tanggal_pinjam`, `tanggal_kembali`, `tujuan`, `keperluan`, `status`, `approval_status`, `approved_by`, `approved_at`, `rejection_reason`, `approval_notes`, `keterangan`, `kondisi_kembali`, `keterangan_kembali`, `km_akhir`, `created_at`, `updated_at`, `reminder_hours`) VALUES
(68, 7, 19, '2025-10-22 20:13:00', '2025-10-22 20:48:07', 'Dinas ke RSUD', 'Dinas Luar', 'dikembalikan', 'approved', 2, '2025-10-22 13:13:54', NULL, NULL, NULL, 'baik', '', 234521, '2025-10-22 13:13:34', '2025-10-22 13:48:07', 24),
(69, 1, 26, '2025-10-23 12:45:00', '2025-11-10 23:46:15', 'Kapuas', 'Rapat', 'dikembalikan', 'approved', 1, '2025-10-23 05:45:39', NULL, NULL, NULL, NULL, NULL, NULL, '2025-10-23 05:45:31', '2025-11-10 16:46:15', 12);

-- --------------------------------------------------------

--
-- Struktur dari tabel `peminjaman_approvals`
--

CREATE TABLE `peminjaman_approvals` (
  `id` int(11) NOT NULL,
  `peminjaman_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` enum('approved','rejected') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'app_name', 'Manajemen Aset Dishub', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(2, 'app_description', 'Sistem Manajemen Aset Dinas Perhubungan', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(3, 'organization_name', 'Dinas Perhubungan', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(4, 'max_peminjaman_days', '7', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(5, 'notification_email', 'admin@dishub.go.id', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(6, 'auto_return_reminder', '1', '2025-09-09 07:36:05', '2025-09-09 07:36:05'),
(7, 'maintenance_mode', '1', '2025-09-09 07:36:05', '2025-09-16 04:54:30');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','pegawai','kepala_dinas','staff_dinas','pengurus_barang') DEFAULT 'pegawai',
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`permissions`)),
  `jabatan_level` enum('kepala_dinas','sekretaris_dinas','kepala_sub_bagian','kepala_bidang','pegawai_biasa','admin','kepala_bagian') DEFAULT 'pegawai_biasa',
  `pegawai_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nip`, `password`, `nama`, `role`, `permissions`, `jabatan_level`, `pegawai_id`, `created_at`, `updated_at`) VALUES
(1, '223010503030', '$2y$10$h3zp1SNmJW9q81Q6QIyqvOrxc7Hzjw3gHSwAox/AUPcDFI4f8dcCO', 'Administrator', 'admin', '{\"peminjaman_kendaraan\": true, \"monitoring_aktivitas\": true, \"monitoring_sistem\": true, \"kelola_aset\": true, \"approve_peminjaman\": true, \"kelola_pemeliharaan\": true, \"laporan_lengkap\": true, \"kelola_users\": true, \"export_data\": true, \"lihat_aset\": true}', 'admin', NULL, '2025-09-08 02:23:39', '2025-11-10 17:16:17'),
(2, '197707171995111001', 'nip_login', 'Yulindra Dedy, S.STP., M.Si', 'kepala_dinas', NULL, 'kepala_dinas', 1, '2025-10-22 02:54:50', '2025-10-22 02:55:55'),
(3, '197203261998031004', 'nip_login', 'Andreas Palem Santosa, S.T., M.T', 'staff_dinas', NULL, 'sekretaris_dinas', 2, '2025-10-22 02:54:50', '2025-10-22 02:56:20'),
(4, '197411042006041010', 'nip_login', 'Ahmad Isnanei, S.T, M.T', 'staff_dinas', NULL, 'kepala_bidang', 3, '2025-10-22 02:54:50', '2025-10-22 02:56:50'),
(5, '198105022006042013', 'nip_login', 'Tabiin Mubarrokah, S.Kom, M.Eng', 'pegawai', NULL, 'pegawai_biasa', 4, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(6, '198411252008031002', 'nip_login', 'Edwin Hariawan, S.Si.T, M.T', 'pegawai', NULL, 'pegawai_biasa', 5, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(7, '197706241997031006', 'nip_login', 'Joko Tri Wahyono, SE', 'staff_dinas', NULL, 'kepala_sub_bagian', 6, '2025-10-22 02:54:50', '2025-10-22 02:57:10'),
(8, '197210201992101001', 'nip_login', 'Davi, S.T', 'pegawai', NULL, 'pegawai_biasa', 7, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(9, '196903181993031005', 'nip_login', 'Supriyadi, SE', 'pegawai', NULL, 'pegawai_biasa', 8, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(10, '197009011994031009', 'nip_login', 'Kaharuddin Mochtar, S.T', 'pegawai', NULL, 'pegawai_biasa', 9, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(11, '197503062010031003', 'nip_login', 'Tunggal Harianto Putro, S.H', 'pegawai', NULL, 'pegawai_biasa', 10, '2025-10-22 02:54:50', '2025-10-22 02:54:50'),
(12, '198309202010011008', 'nip_login', 'Herman Fredriek Katoppo, S.Sos', 'pegawai', NULL, 'pegawai_biasa', 11, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(13, '198810242011011001', 'nip_login', 'Muhammad Ikhsan Siddiq, S.Si.T., M.T', 'pegawai', NULL, 'pegawai_biasa', 12, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(14, '199001102014021002', 'nip_login', 'Evantriyanto, S.S.T (TD)', 'pegawai', NULL, 'pegawai_biasa', 13, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(15, '199007252014022003', 'nip_login', 'Nor Halimah, S.S.T.', 'pegawai', NULL, 'pegawai_biasa', 14, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(16, '196802131990032003', 'nip_login', 'Siti Bulkis', 'pegawai', NULL, 'pegawai_biasa', 15, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(17, '197005011993031008', 'nip_login', 'Syahlan', 'pegawai', NULL, 'pegawai_biasa', 16, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(18, '197603181997032003', 'nip_login', 'Syukimi', 'pegawai', NULL, 'pegawai_biasa', 17, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(19, '197612241997031002', 'nip_login', 'Sunyono', 'pegawai', NULL, 'pegawai_biasa', 18, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(20, '199302162018041001', 'nip_login', 'Pebrian Hidayat, S.S.T (TD)', 'pegawai', NULL, 'pegawai_biasa', 19, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(21, '199509292018041001', 'nip_login', 'Septian Dwi Atmoko, S.S.T (TD)', 'pegawai', NULL, 'pegawai_biasa', 20, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(22, '198104082011011003', 'nip_login', 'Syamsul Qomar, A.Md', 'pegawai', NULL, 'pegawai_biasa', 21, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(23, '198806302021211009', 'nip_login', 'Juniwan Ade Saputra, S.S.T (TD)', 'pegawai', NULL, 'pegawai_biasa', 22, '2025-10-22 02:54:59', '2025-10-22 02:54:59'),
(24, '199312032021021014', 'nip_login', 'Wahyu Dwi Prasetiyo, S.ST', 'pegawai', NULL, 'pegawai_biasa', 23, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(25, '199411032021021016', 'nip_login', 'Novi Damar Kristanto, S.Tr.Pel', 'pegawai', NULL, 'pegawai_biasa', 24, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(26, '199603252021022017', 'nip_login', 'Zikrina Sekar Winastri, S.Ak', 'pegawai', NULL, 'pegawai_biasa', 25, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(27, '199609262021021006', 'nip_login', 'Ali Mushoffan, S.ST', 'pegawai', NULL, 'pegawai_biasa', 26, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(28, '199702182021022013', 'nip_login', 'Tiana Audya Putri, S.AN', 'pegawai', NULL, 'pegawai_biasa', 27, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(29, '199010092014021002', 'nip_login', 'Muhammad Alfiannoor, A.Md', 'pegawai', NULL, 'pegawai_biasa', 28, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(30, '197903032007011009', 'nip_login', 'Noor Susanto, S.Sos', 'pegawai', NULL, 'pegawai_biasa', 29, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(31, '199005162015032001', 'nip_login', 'Fatmah, S.M', 'pegawai', NULL, 'pegawai_biasa', 30, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(32, '197309192007011015', 'nip_login', 'Robiansyah', 'pegawai', NULL, 'pegawai_biasa', 31, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(33, '197310242006041007', 'nip_login', 'Muhamad Iman', 'pegawai', NULL, 'pegawai_biasa', 32, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(34, '199610262018041001', 'nip_login', 'Ongky Dwi Prastiya, S.Tr.Tra', 'pegawai', NULL, 'pegawai_biasa', 33, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(35, '199511172018041001', 'nip_login', 'Arif Alfaris, S.T', 'pegawai', NULL, 'pegawai_biasa', 34, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(36, '199705312025041002', 'nip_login', 'Seno Prakosa Nuswantoro, S.M', 'pegawai', NULL, 'pegawai_biasa', 35, '2025-10-22 02:55:07', '2025-10-22 02:55:07'),
(37, '199905042021041003', 'nip_login', 'Muhamad Riza Kurniawanda, S.Kom', 'admin', NULL, 'admin', 36, '2025-10-22 02:55:07', '2025-10-22 03:40:52'),
(38, '200106262025041001', 'nip_login', 'Fajar Trinanda Yuvinato, S.Kom', 'pegawai', NULL, 'pegawai_biasa', 37, '2025-10-22 02:55:07', '2025-10-22 03:02:20'),
(39, '197411272009011002', 'nip_login', 'Wawantoro', 'pegawai', NULL, 'pegawai_biasa', 38, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(40, '199509042018041001', 'nip_login', 'Fathoni Septyadi, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 39, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(41, '199509282018041001', 'nip_login', 'Agung Purwono, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 40, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(42, '199512172018041001', 'nip_login', 'Agung Dwi Prasetyo, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 41, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(43, '199602062018042001', 'nip_login', 'Sulistiwati Romadani, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 42, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(44, '199602292018041001', 'nip_login', 'Willy Febri, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 43, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(45, '199604302018041002', 'nip_login', 'Adrian Mangihut Tuah Pandiangan, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 44, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(46, '199605012018042001', 'nip_login', 'Rinni Deviana, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 45, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(47, '199607092018041001', 'nip_login', 'Fajrin Akbar Maulana, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 46, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(48, '199608102018041001', 'nip_login', 'Laurensius Ary Wijonarko, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 47, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(49, '199608112018041001', 'nip_login', 'Diasdio Irvan Hasudungan Pardede, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 48, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(50, '199608232018041001', 'nip_login', 'Agustinus Daddy Prayogo, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 49, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(51, '199705052018042001', 'nip_login', 'Mei Dila Primaning Rizki, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 50, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(52, '199507182018041001', 'nip_login', 'Benli, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 51, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(53, '199107252020121009', 'nip_login', 'Dhean Andhika Putra, A.Md. LLASDP', 'pegawai', NULL, 'pegawai_biasa', 52, '2025-10-22 02:55:15', '2025-10-22 02:55:15'),
(54, '199308142020121013', 'nip_login', 'Yohanes Augusty Valentino Welan, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 53, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(55, '199703282020121010', 'nip_login', 'Muhammad Luthfi Fathurrahman, A.Md. Tr.T', 'pegawai', NULL, 'pegawai_biasa', 54, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(56, '199708252020121006', 'nip_login', 'Richrolans Hartseifrid, A.Md. T', 'pegawai', NULL, 'pegawai_biasa', 55, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(57, '199804212020121007', 'nip_login', 'Muhammad Ridha, A.Md. T', 'pegawai', NULL, 'pegawai_biasa', 56, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(58, '198412212007011002', 'nip_login', 'Muhamad Noor', 'pegawai', NULL, 'pegawai_biasa', 57, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(59, '197507032014061001', 'nip_login', 'Musnali Hadi Kusuma', 'pegawai', NULL, 'pegawai_biasa', 58, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(60, '198211062014061001', 'nip_login', 'Iwan Jaya', 'pegawai', NULL, 'pegawai_biasa', 59, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(61, '197304062007011018', 'nip_login', 'Jumadi', 'pegawai', NULL, 'pegawai_biasa', 60, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(62, '198609162010011002', 'nip_login', 'Randy Septanusa', 'pegawai', NULL, 'pegawai_biasa', 61, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(63, '199501282020231009', 'nip_login', 'Alanri Langking, A.Md. KA', 'pegawai', NULL, 'pegawai_biasa', 62, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(64, '199109242025212022', 'nip_login', 'Wilda Miahrafi Reza, S.Ked', 'pegawai', NULL, 'pegawai_biasa', 63, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(65, '199308142025211029', 'nip_login', 'Guruh Prakatus Pamungkas, S.H', 'pegawai', NULL, 'pegawai_biasa', 64, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(66, '199507052025211009', 'nip_login', 'Rizkidya Assidiq Putra, S.H', 'pegawai', NULL, 'pegawai_biasa', 65, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(67, '197801052025211003', 'nip_login', 'Hamdi, A.Md', 'pegawai', NULL, 'pegawai_biasa', 66, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(68, '196712252025211004', 'nip_login', 'Taufan Adi Kusuma', 'pegawai', NULL, 'pegawai_biasa', 67, '2025-10-22 02:55:22', '2025-10-22 02:55:22'),
(69, '197504052025211004', 'nip_login', 'Slamet Riyadi', 'pegawai', NULL, 'pegawai_biasa', 68, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(70, '23.1.2021.0002', 'nip_login', 'Lukman Nortianto', 'pegawai', NULL, 'pegawai_biasa', 69, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(71, '23.1.2021.0003', 'nip_login', 'Elok Budiarti, SH', 'pegawai', NULL, 'pegawai_biasa', 70, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(72, '23.1.2021.0004', 'nip_login', 'Febrianto', 'pegawai', NULL, 'pegawai_biasa', 71, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(73, '23.1.2021.0005', 'nip_login', 'Hendrawan', 'pegawai', NULL, 'pegawai_biasa', 72, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(74, '23.1.2021.0006', 'nip_login', 'Hendro Prasetyo', 'pegawai', NULL, 'pegawai_biasa', 73, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(75, '23.1.2021.0007', 'nip_login', 'Heriyadi Dwi Perdana, S.Sos', 'pegawai', NULL, 'pegawai_biasa', 74, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(76, '23.1.2021.0009', 'nip_login', 'Ika Suria N.W., S.Sos', 'pegawai', NULL, 'pegawai_biasa', 75, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(77, '23.1.2021.0011', 'nip_login', 'Randi Derawan, SE', 'pegawai', NULL, 'pegawai_biasa', 76, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(78, '23.1.2021.0012', 'nip_login', 'M.S Yulianto', 'pegawai', NULL, 'pegawai_biasa', 77, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(79, '23.1.2021.0014', 'nip_login', 'Muhammad Afrizal Nuur, SH', 'pegawai', NULL, 'pegawai_biasa', 78, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(80, '23.1.2021.0015', 'nip_login', 'Sanjaya', 'pegawai', NULL, 'pegawai_biasa', 79, '2025-10-23 04:19:13', '2025-10-23 04:19:13'),
(81, '23.1.2021.0017', 'nip_login', 'Novi Pietersz', 'pegawai', NULL, 'pegawai_biasa', 80, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(82, '23.1.2021.0018', 'nip_login', 'Yudistira Kustanto', 'pegawai', NULL, 'pegawai_biasa', 81, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(83, '23.1.2021.0019', 'nip_login', 'Pery Wijaya', 'pegawai', NULL, 'pegawai_biasa', 82, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(84, '23.1.2021.0022', 'nip_login', 'Subhan Rasyid', 'pegawai', NULL, 'pegawai_biasa', 83, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(85, '23.1.2021.0024', 'nip_login', 'Susilawati', 'pegawai', NULL, 'pegawai_biasa', 84, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(86, '23.1.2021.0026', 'nip_login', 'Ricky Dwi Laksamana', 'pegawai', NULL, 'pegawai_biasa', 85, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(87, '23.1.2021.0027', 'nip_login', 'Wani Sorreng, S.Sos', 'pegawai', NULL, 'pegawai_biasa', 86, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(88, '23.1.2021.0029', 'nip_login', 'Ridho Fawzi Ilhami', 'pegawai', NULL, 'pegawai_biasa', 87, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(89, '23.1.2021.0035', 'nip_login', 'Sujarwo', 'pegawai', NULL, 'pegawai_biasa', 88, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(90, '23.1.2021.0036', 'nip_login', 'Ahmad Asna', 'pegawai', NULL, 'pegawai_biasa', 89, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(91, '23.1.2021.0039', 'nip_login', 'Helen, A.Ma', 'pegawai', NULL, 'pegawai_biasa', 90, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(92, '23.1.2021.0010', 'nip_login', 'Joko Warsito', 'pegawai', NULL, 'pegawai_biasa', 91, '2025-10-23 04:22:49', '2025-10-23 04:22:49'),
(93, '23.1.2021.0023', 'nip_login', 'Sumardi', 'pegawai', NULL, 'pegawai_biasa', 92, '2025-10-23 04:23:02', '2025-10-23 04:23:02'),
(94, '23.1.2021.0013', 'nip_login', 'Marsela', 'pegawai', NULL, 'pegawai_biasa', 93, '2025-10-23 04:23:02', '2025-10-23 04:23:02'),
(95, '23.1.2021.0020', 'nip_login', 'Redi Yanto', 'pegawai', NULL, 'pegawai_biasa', 94, '2025-10-23 04:23:02', '2025-10-23 04:23:02');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indeks untuk tabel `aset_kendaraan`
--
ALTER TABLE `aset_kendaraan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_rangka` (`no_rangka`),
  ADD UNIQUE KEY `no_mesin` (`no_mesin`);

--
-- Indeks untuk tabel `aset_kib_a`
--
ALTER TABLE `aset_kib_a`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `aset_kib_c`
--
ALTER TABLE `aset_kib_c`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `aset_kib_d`
--
ALTER TABLE `aset_kib_d`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_aset` (`kode_barang`);

--
-- Indeks untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`);

--
-- Indeks untuk tabel `pemeliharaan`
--
ALTER TABLE `pemeliharaan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pemeliharaan_kendaraan` (`kendaraan_id`),
  ADD KEY `fk_pemeliharaan_user` (`created_by`);

--
-- Indeks untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_peminjaman_pegawai` (`pegawai_id`),
  ADD KEY `fk_peminjaman_kendaraan` (`kendaraan_id`),
  ADD KEY `idx_approval_status` (`approval_status`),
  ADD KEY `idx_approved_by` (`approved_by`);

--
-- Indeks untuk tabel `peminjaman_approvals`
--
ALTER TABLE `peminjaman_approvals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_peminjaman_id` (`peminjaman_id`),
  ADD KEY `idx_user_id` (`user_id`);

--
-- Indeks untuk tabel `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`nip`),
  ADD KEY `fk_user_pegawai` (`pegawai_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `aset_kendaraan`
--
ALTER TABLE `aset_kendaraan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT untuk tabel `aset_kib_a`
--
ALTER TABLE `aset_kib_a`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `aset_kib_c`
--
ALTER TABLE `aset_kib_c`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `aset_kib_d`
--
ALTER TABLE `aset_kib_d`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=96;

--
-- AUTO_INCREMENT untuk tabel `pemeliharaan`
--
ALTER TABLE `pemeliharaan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=70;

--
-- AUTO_INCREMENT untuk tabel `peminjaman_approvals`
--
ALTER TABLE `peminjaman_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `pemeliharaan`
--
ALTER TABLE `pemeliharaan`
  ADD CONSTRAINT `fk_pemeliharaan_kendaraan` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`),
  ADD CONSTRAINT `fk_pemeliharaan_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `pemeliharaan_ibfk_1` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pemeliharaan_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_kendaraan` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `peminjaman_approvals`
--
ALTER TABLE `peminjaman_approvals`
  ADD CONSTRAINT `peminjaman_approvals_ibfk_1` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_approvals_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_user_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
