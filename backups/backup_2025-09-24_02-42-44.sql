-- Database backup created on 2025-09-24 02:42:44

DROP TABLE IF EXISTS `activity_logs`;
CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `activity` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_activity_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

DROP TABLE IF EXISTS `admin`;
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admin` (`id`, `username`, `password`, `nama`, `email`, `created_at`) VALUES
('1', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@dishub.go.id', '2025-09-09 13:42:03');

DROP TABLE IF EXISTS `aset_kendaraan`;
CREATE TABLE `aset_kendaraan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_aset` (`kode_aset`),
  UNIQUE KEY `plat_nomor` (`plat_nomor`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `aset_kendaraan` (`id`, `kode_aset`, `jenis`, `merk`, `model`, `tahun`, `plat_nomor`, `warna`, `kondisi`, `status`, `keterangan`, `created_at`, `updated_at`) VALUES
('1', 'KND001', 'mobil', 'Toyota', 'Avanza', '2020', 'B 1234 ABC', 'putih', 'baik', 'tersedia', '', '2025-09-08 09:23:39', '2025-09-18 07:40:58'),
('3', 'KND003', 'motor', 'Honda', 'Vario 150', '2022', 'B 9012 GHI', 'merah', 'baik', 'tersedia', '', '2025-09-08 09:23:39', '2025-09-18 07:40:50'),
('9', 'MT2025001', 'motor', 'Yamaha', 'Mx King', '2021', 'B 3456 JKL', 'merah', 'baik', 'tersedia', '200cc', '2025-09-16 11:29:36', '2025-09-23 09:23:27'),
('10', 'MB2025001', 'mobil', 'Honda', 'Civic', '2025', 'A 6666 G', 'merah', 'baik', 'tersedia', 'Bore Up', '2025-09-16 11:31:17', '2025-09-22 08:49:12'),
('11', 'MB2025002', 'mobil', 'Toyota', 'Fortuner', '2025', 'B 1234 CA', 'Hitam', 'baik', 'dipinjam', '', '2025-09-22 10:06:46', '2025-09-24 07:29:13'),
('12', 'MB2025003', 'mobil', 'Toyota', 'innova', '2024', 'B 666 D', 'Hitam', 'baik', 'tersedia', 'Mantapp', '2025-09-23 14:08:02', '2025-09-23 14:08:02');

DROP TABLE IF EXISTS `aset_kib_a`;
CREATE TABLE `aset_kib_a` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_aset` varchar(20) NOT NULL,
  `nama_aset` varchar(100) NOT NULL,
  `lokasi` varchar(200) NOT NULL,
  `luas` decimal(10,2) NOT NULL,
  `alamat` text DEFAULT NULL,
  `hak_tanah` varchar(100) DEFAULT NULL,
  `no_sertifikat` varchar(100) DEFAULT NULL,
  `penggunaan` varchar(100) DEFAULT NULL,
  `asal_usul` varchar(100) DEFAULT NULL,
  `harga_perolehan` bigint(20) DEFAULT 0,
  `sertifikat` varchar(50) DEFAULT NULL,
  `nilai_perolehan` decimal(15,2) NOT NULL,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_aset` (`kode_aset`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `aset_kib_a` (`id`, `kode_aset`, `nama_aset`, `lokasi`, `luas`, `alamat`, `hak_tanah`, `no_sertifikat`, `penggunaan`, `asal_usul`, `harga_perolehan`, `sertifikat`, `nilai_perolehan`, `kondisi`, `keterangan`, `created_at`, `updated_at`) VALUES
('1', 'KIBA001', 'Tanah Kantor Pusat', 'Jl. Sudirman No. 1', '2500.00', 'p', 'Hak Milik', 'ppp', 'Kantor', 'Pembelian', '111', 'SHM 12345', '5000000000.00', 'baik', '', '2025-09-08 09:23:39', '2025-09-09 15:09:38'),
('2', 'KIBA002', 'Tanah Gudang', 'Jl. Margonda Raya', '1200.00', 'margonda\r\n', 'Tanah Negara', '123456789', 'Terminal', 'Donasi', '11111110', 'SHM 67890', '2000000000.00', 'baik', '', '2025-09-08 09:23:39', '2025-09-22 10:08:09');

DROP TABLE IF EXISTS `aset_kib_c`;
CREATE TABLE `aset_kib_c` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_aset` varchar(255) DEFAULT NULL,
  `nama_aset` varchar(255) DEFAULT NULL,
  `lokasi` text DEFAULT NULL,
  `luas_lantai` decimal(10,2) DEFAULT NULL,
  `luas_tanah` decimal(10,2) DEFAULT NULL,
  `jenis_konstruksi` varchar(255) DEFAULT NULL,
  `tingkat` varchar(255) DEFAULT NULL,
  `tahun_dibangun` year(4) DEFAULT NULL,
  `kondisi_bangunan` varchar(255) DEFAULT NULL,
  `asal_usul` varchar(255) DEFAULT NULL,
  `harga_perolehan` decimal(15,2) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `aset_kib_c` (`id`, `kode_aset`, `nama_aset`, `lokasi`, `luas_lantai`, `luas_tanah`, `jenis_konstruksi`, `tingkat`, `tahun_dibangun`, `kondisi_bangunan`, `asal_usul`, `harga_perolehan`, `keterangan`, `created_at`) VALUES
('1', 'KIBC001', 'Gedung Kantor Utama', 'Jl. Sudirman No. 1', '12345.00', '1234567.00', 'Beton Bertulang', '1', '2022', 'baik', 'Pembangunan Sendiri', '12345678.00', 'baguss', '2025-09-22 10:17:04');

DROP TABLE IF EXISTS `aset_kib_d`;
CREATE TABLE `aset_kib_d` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_aset` varchar(20) NOT NULL,
  `nama_aset` varchar(100) NOT NULL,
  `lokasi` varchar(200) NOT NULL,
  `jenis_konstruksi` varchar(50) NOT NULL,
  `panjang` decimal(10,2) DEFAULT NULL,
  `lebar` decimal(10,2) DEFAULT NULL,
  `nilai_perolehan` decimal(15,2) NOT NULL,
  `kondisi` enum('baik','rusak ringan','rusak berat') NOT NULL DEFAULT 'baik',
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_aset` (`kode_aset`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `aset_kib_d` (`id`, `kode_aset`, `nama_aset`, `lokasi`, `jenis_konstruksi`, `panjang`, `lebar`, `nilai_perolehan`, `kondisi`, `keterangan`, `created_at`, `updated_at`) VALUES
('1', 'KIBD001', 'Jalan Akses Terminal', 'Terminal Bus Kampung Rambutan', 'Jalan Aspal', '500.00', '8.00', '15000000.00', 'baik', '', '2025-09-08 09:23:39', '2025-09-19 15:07:52'),
('2', 'KIBD002', 'Saluran Drainase Terminal', 'Terminal Bus Pulogadung', 'Drainase Beton', '300.00', '2.00', '800000000.00', 'baik', '', '2025-09-08 09:23:39', '2025-09-08 09:23:39'),
('3', 'KIBC0011', 'Gedung Kantor Utama', 'Jl. Sudirman No. 1', 'Jalan Aspal', '1200.00', '4.00', '12345678.00', 'baik', '', '2025-09-22 10:10:30', '2025-09-22 10:10:48');

DROP TABLE IF EXISTS `pegawai`;
CREATE TABLE `pegawai` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nip` varchar(20) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `unit_kerja` varchar(100) NOT NULL,
  `telepon` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `password` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `nip` (`nip`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pegawai` (`id`, `nip`, `nama`, `jabatan`, `unit_kerja`, `telepon`, `email`, `created_at`, `updated_at`, `password`) VALUES
('7', '223020503030', 'Salomo Julio ELsada Lautt', 'Kepala Lab', 'IT', '08210000000', 'salomo@dishub.go.id', '2025-09-09 14:13:07', '2025-09-16 11:17:01', ''),
('12', '223010503030', 'Febrian Eka Putra', 'karyawan', 'IT', '08222222222', 'febrianekaputra25@mhs.eng.upr.ac.id', '2025-09-16 11:18:57', '2025-09-16 11:18:57', ''),
('13', '223020503060', 'Bima Agung Saputra', 'Kepala Bidang', 'Bidang Lalu Lintas', '08233333333', 'Bima@dishub.go.id', '2025-09-16 11:42:35', '2025-09-22 09:31:46', ''),
('14', '223010503029', 'Luniko Jamal', 'Anggota', 'Keuangan', '0824444444', 'Jamal@dishub.go.id', '2025-09-16 11:43:42', '2025-09-16 11:43:42', '');

DROP TABLE IF EXISTS `pemeliharaan`;
CREATE TABLE `pemeliharaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_pemeliharaan_kendaraan` (`kendaraan_id`),
  KEY `fk_pemeliharaan_user` (`created_by`),
  CONSTRAINT `fk_pemeliharaan_kendaraan` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`),
  CONSTRAINT `fk_pemeliharaan_user` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `pemeliharaan_ibfk_1` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `pemeliharaan_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `pemeliharaan` (`id`, `kendaraan_id`, `jenis_pemeliharaan`, `tanggal_pemeliharaan`, `tanggal_selesai`, `deskripsi`, `biaya`, `bengkel_service`, `teknisi`, `status`, `kilometer_saat_service`, `catatan_teknisi`, `parts_replaced`, `created_by`, `created_at`, `updated_at`) VALUES
('15', '9', 'service_berkala', '2025-09-18', '2025-09-18', 'Ganti Oli', '50000.00', 'Yamaha Kinibalu', 'febrian', 'completed', '12000', 'tiap 3000km ganti oli', '', '1', '2025-09-18 07:53:24', '2025-09-18 07:53:54'),
('18', '3', 'service_berkala', '2025-09-19', '2025-09-19', 'ganti oli', '50000.00', 'Dealer RTA', 'febrian', 'completed', '12001', 'mantapp', '', '1', '2025-09-19 10:42:51', '2025-09-19 10:43:14'),
('20', '9', 'rutin', '2025-09-22', '2025-09-22', 'pppp', '100000.00', 'ppp', '6666', 'completed', '123456', 'aman', '', '1', '2025-09-22 10:12:35', '2025-09-22 10:12:55'),
('26', '10', 'rutin', '2025-09-23', '2025-09-23', 'ganti oli', '10000.00', 'dealer', 'asep', 'completed', '111111', 'aman', '', '1', '2025-09-23 09:19:44', '2025-09-23 09:21:19'),
('27', '11', 'service_berkala', '2025-09-23', '2025-09-23', 'ganti oli', '150000.00', 'dealer', 'asep', 'completed', '10000', 'p', '', '1', '2025-09-23 09:22:07', '2025-09-23 09:22:30'),
('28', '9', 'service_berkala', '2025-09-23', '2025-09-23', 'p', '80000.00', 'dealer', 'asep', 'completed', '10000', 'aman', '', '1', '2025-09-23 09:23:56', '2025-09-23 09:24:27');

DROP TABLE IF EXISTS `peminjaman`;
CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pegawai_id` int(11) NOT NULL,
  `kendaraan_id` int(11) NOT NULL,
  `tanggal_pinjam` datetime NOT NULL,
  `tanggal_kembali` datetime DEFAULT NULL,
  `tujuan` varchar(200) NOT NULL,
  `keperluan` text NOT NULL,
  `status` enum('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
  `keterangan` text DEFAULT NULL,
  `kondisi_kembali` enum('baik','rusak ringan','rusak berat') DEFAULT NULL,
  `keterangan_kembali` text DEFAULT NULL,
  `km_akhir` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_peminjaman_pegawai` (`pegawai_id`),
  KEY `fk_peminjaman_kendaraan` (`kendaraan_id`),
  CONSTRAINT `fk_peminjaman_kendaraan` FOREIGN KEY (`kendaraan_id`) REFERENCES `aset_kendaraan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_peminjaman_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `peminjaman` (`id`, `pegawai_id`, `kendaraan_id`, `tanggal_pinjam`, `tanggal_kembali`, `tujuan`, `keperluan`, `status`, `keterangan`, `kondisi_kembali`, `keterangan_kembali`, `km_akhir`, `created_at`, `updated_at`) VALUES
('20', '12', '9', '2025-09-16 11:32:00', '2025-09-18 07:40:31', 'Barito Timur', 'Dinas Luar', 'dikembalikan', '', 'baik', 'aman', '12345', '2025-09-16 11:33:14', '2025-09-18 07:40:31'),
('21', '7', '10', '2025-09-16 11:39:00', '2025-09-18 07:40:42', 'Sukamara', 'Rapat', 'dikembalikan', '', 'baik', 'aman', '22222', '2025-09-16 11:39:53', '2025-09-18 07:40:42'),
('22', '14', '3', '2025-09-16 11:44:00', '2025-09-18 07:40:50', 'Mampahe', 'Koordinasi', 'dikembalikan', '', 'baik', 'aman', '3333', '2025-09-16 11:44:16', '2025-09-18 07:40:50'),
('23', '13', '1', '2025-09-16 11:44:00', '2025-09-18 07:40:58', 'Pangkalan Bun', 'Lainnya', 'dikembalikan', '', 'baik', 'aman', '4444', '2025-09-16 11:44:45', '2025-09-18 07:40:58'),
('24', '12', '10', '2025-09-18 07:41:00', '2025-09-18 07:47:31', 'Barito Timur', 'Dinas Luar', 'dikembalikan', '', 'baik', 'Terlalu Kencang', '', '2025-09-18 07:41:34', '2025-09-18 07:47:31'),
('25', '12', '10', '2025-09-19 10:09:00', '2025-09-22 08:49:12', 'Puruk Cahu', 'Rapat', 'dikembalikan', '', 'baik', 'aman aja bos qu', '', '2025-09-19 10:10:07', '2025-09-22 08:49:12'),
('26', '12', '9', '2025-09-22 09:46:00', '2025-09-23 09:23:27', 'Barito TImur', 'Monitoring', 'dikembalikan', '', 'baik', 'kencang', '99999', '2025-09-22 09:46:54', '2025-09-23 09:23:27'),
('27', '12', '11', '2025-09-24 07:28:00', '', 'Dinas Kehutanan', 'Rapat', 'dipinjam', '', '', '', '', '2025-09-24 07:29:13', '2025-09-24 07:29:13');

DROP TABLE IF EXISTS `system_settings`;
CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
('1', 'app_name', 'Manajemen Aset Dishub', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('2', 'app_description', 'Sistem Manajemen Aset Dinas Perhubungan', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('3', 'organization_name', 'Dinas Perhubungan', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('4', 'max_peminjaman_days', '7', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('5', 'notification_email', 'admin@dishub.go.id', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('6', 'auto_return_reminder', '1', '2025-09-09 14:36:05', '2025-09-09 14:36:05'),
('7', 'maintenance_mode', '1', '2025-09-09 14:36:05', '2025-09-16 11:54:30');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `pegawai_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `fk_user_pegawai` (`pegawai_id`),
  CONSTRAINT `fk_user_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `users` (`id`, `username`, `password`, `nama`, `role`, `pegawai_id`, `created_at`, `updated_at`) VALUES
('1', 'admin', '$2y$10$wQz2wZTh2VC5cZuNHjnpIOvdy83954SP8FD7Don7biWnuCUBsZje.', 'Administrator', 'admin', '', '2025-09-08 09:23:39', '2025-09-10 10:10:11'),
('8', '223010503030', '$2y$10$0ymleeXZQ3xBHWxA7dGGe.HywGFcURKyBww/dkCJhOtF7CNcbp98.', 'Febrian Eka Putra', 'user', '12', '2025-09-16 11:20:04', '2025-09-16 11:20:04'),
('10', '223020503080', '$2y$10$Q7eLY4D5dYwnuJ7XIZAvBeKSzi6RKGXJwVwNnQ28lcWkcA4Th2DSC', 'Salomo Julio ELsada Lautt', 'user', '7', '2025-09-16 11:22:25', '2025-09-16 11:22:25'),
('11', '223020503060', '$2y$10$iq3sHX87oNFmuYWmEyYyv.axUwp3eqOjhdJw/l/9ntLPtMHCGI8Q2', 'Bima Agung Saputra', 'user', '13', '2025-09-16 11:42:40', '2025-09-16 11:42:40'),
('12', '223010503029', '$2y$10$lP6nZg8rmdptkGzqfUNbGuUZj.yT9.VxClwFDxbgdsOYuycnoGIue', 'Luniko Jamal', 'user', '14', '2025-09-16 11:43:50', '2025-09-16 11:43:50');

