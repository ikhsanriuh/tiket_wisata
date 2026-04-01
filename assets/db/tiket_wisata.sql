-- ============================================================
-- DATABASE: tiket_wisata
-- Import file ini di phpMyAdmin > Database tiket_wisata > Tab SQL
-- 
-- Credential Login:
--   Username : admin   | Password : admin123
--   Username : petugas | Password : admin123
-- ============================================================

USE `tiket_wisata`;

-- ============================================================
-- Hapus tabel lama (urutan penting karena ada foreign key)
-- ============================================================
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `transaksi`;
DROP TABLE IF EXISTS `tiket`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- Tabel users
-- ============================================================
CREATE TABLE `users` (
  `id_user`    INT          AUTO_INCREMENT PRIMARY KEY,
  `nama`       VARCHAR(100) NOT NULL,
  `username`   VARCHAR(50)  NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `role`       ENUM('admin','petugas') DEFAULT 'admin',
  `created_at` TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Password MD5 untuk 'admin123' = 0192023a7bbd73250516f069df18b500
-- Aplikasi akan otomatis upgrade ke bcrypt saat login pertama kali
INSERT INTO `users` (`nama`, `username`, `password`, `role`) VALUES
('Administrator',   'admin',   '0192023a7bbd73250516f069df18b500', 'admin'),
('Petugas Wisata',  'petugas', '0192023a7bbd73250516f069df18b500', 'petugas');

-- ============================================================
-- Tabel tiket
-- ============================================================
CREATE TABLE `tiket` (
  `id_tiket`   INT           AUTO_INCREMENT PRIMARY KEY,
  `nama_tiket` VARCHAR(150)  NOT NULL,
  `deskripsi`  TEXT,
  `harga`      DECIMAL(12,2) NOT NULL DEFAULT 0,
  `kuota`      INT           NOT NULL DEFAULT 0,
  `kategori`   ENUM('Alam','Budaya','Kuliner','Hiburan','Olahraga') DEFAULT 'Alam',
  `status`     ENUM('aktif','nonaktif') DEFAULT 'aktif',
  `created_at` TIMESTAMP     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tiket` (`nama_tiket`, `deskripsi`, `harga`, `kuota`, `kategori`, `status`) VALUES
('Tiket Pantai Kuta',             'Nikmati keindahan Pantai Kuta yang legendaris di Bali',   50000,  200, 'Alam',    'aktif'),
('Tiket Candi Borobudur',         'Kunjungi Candi Borobudur warisan dunia UNESCO',           75000,  150, 'Budaya',  'aktif'),
('Tiket Kebun Binatang Surabaya', 'Seru-seruan bersama keluarga di KBS',                    45000,  500, 'Hiburan', 'aktif'),
('Tiket Gunung Bromo',            'Sunrise spektakuler di Gunung Bromo',                   100000,  100, 'Alam',    'aktif'),
('Tiket Taman Mini Indonesia',    'Jelajahi kebudayaan Indonesia dalam satu tempat',         35000,  300, 'Budaya',  'aktif');

-- ============================================================
-- Tabel transaksi
-- ============================================================
CREATE TABLE `transaksi` (
  `id_transaksi`   INT           AUTO_INCREMENT PRIMARY KEY,
  `kode_transaksi` VARCHAR(20)   NOT NULL UNIQUE,
  `nama_pembeli`   VARCHAR(100)  NOT NULL,
  `no_hp`          VARCHAR(15)   NOT NULL,
  `id_tiket`       INT           NOT NULL,
  `jumlah`         INT           NOT NULL DEFAULT 1,
  `total_harga`    DECIMAL(14,2) NOT NULL DEFAULT 0,
  `metode_bayar`   ENUM('Tunai','Transfer','QRIS') DEFAULT 'Tunai',
  `status_bayar`   ENUM('Lunas','Pending','Batal') DEFAULT 'Pending',
  `tanggal`        TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`id_tiket`) REFERENCES `tiket`(`id_tiket`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `transaksi` (`kode_transaksi`, `nama_pembeli`, `no_hp`, `id_tiket`, `jumlah`, `total_harga`, `metode_bayar`, `status_bayar`) VALUES
('TRX-20260001', 'Budi Santoso',  '081234567890', 1, 2, 100000, 'Tunai',    'Lunas'),
('TRX-20260002', 'Siti Aminah',   '082345678901', 2, 3, 225000, 'Transfer', 'Lunas'),
('TRX-20260003', 'Ahmad Yani',    '083456789012', 4, 1, 100000, 'QRIS',     'Pending'),
('TRX-20260004', 'Dewi Rahayu',   '084567890123', 3, 4, 180000, 'Tunai',    'Lunas'),
('TRX-20260005', 'Rudi Hartono',  '085678901234', 5, 2,  70000, 'Transfer', 'Pending');
