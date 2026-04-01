<?php
/**
 * SETUP DATABASE - Jalankan sekali untuk membuat/reset database
 * Akses: http://localhost/tiket_wisata/setup.php
 */

$host = 'localhost';
$user = 'root';
$pass = '';

// Generate hash password secara dinamis
$hashAdmin123 = password_hash('admin123', PASSWORD_BCRYPT);

// Koneksi tanpa pilih DB dulu
$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("<div style='font-family:monospace;padding:20px;color:red;'>Koneksi gagal: " . $conn->connect_error . "</div>");
}

$log   = [];
$error = false;

$queries = [
    "CREATE DATABASE IF NOT EXISTS `tiket_wisata` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci",
    "USE `tiket_wisata`",
    "DROP TABLE IF EXISTS `transaksi`",
    "DROP TABLE IF EXISTS `tiket`",
    "DROP TABLE IF EXISTS `users`",
    "CREATE TABLE `users` (
        `id_user`    INT AUTO_INCREMENT PRIMARY KEY,
        `nama`       VARCHAR(100) NOT NULL,
        `username`   VARCHAR(50)  NOT NULL UNIQUE,
        `password`   VARCHAR(255) NOT NULL,
        `role`       ENUM('admin','petugas') DEFAULT 'admin',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",
    "INSERT INTO `users` (`nama`, `username`, `password`, `role`) VALUES
        ('Administrator',  'admin',   '$hashAdmin123', 'admin'),
        ('Petugas Wisata', 'petugas', '$hashAdmin123', 'petugas')",
    "CREATE TABLE `tiket` (
        `id_tiket`   INT AUTO_INCREMENT PRIMARY KEY,
        `nama_tiket` VARCHAR(150) NOT NULL,
        `deskripsi`  TEXT,
        `harga`      DECIMAL(12,2) NOT NULL DEFAULT 0,
        `kuota`      INT NOT NULL DEFAULT 0,
        `kategori`   ENUM('Alam','Budaya','Kuliner','Hiburan','Olahraga') DEFAULT 'Alam',
        `status`     ENUM('aktif','nonaktif') DEFAULT 'aktif',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB",
    "INSERT INTO `tiket` (`nama_tiket`, `deskripsi`, `harga`, `kuota`, `kategori`, `status`) VALUES
        ('Tiket Pantai Kuta',             'Nikmati keindahan Pantai Kuta yang legendaris di Bali',   50000,  200, 'Alam',    'aktif'),
        ('Tiket Candi Borobudur',         'Kunjungi Candi Borobudur warisan dunia UNESCO',           75000,  150, 'Budaya',  'aktif'),
        ('Tiket Kebun Binatang Surabaya', 'Seru-seruan bersama keluarga di KBS',                    45000,  500, 'Hiburan', 'aktif'),
        ('Tiket Gunung Bromo',            'Sunrise spektakuler di Gunung Bromo',                    100000, 100, 'Alam',    'aktif'),
        ('Tiket Taman Mini Indonesia',    'Jelajahi kebudayaan Indonesia dalam satu tempat',         35000,  300, 'Budaya',  'aktif')",
    "CREATE TABLE `transaksi` (
        `id_transaksi`   INT AUTO_INCREMENT PRIMARY KEY,
        `kode_transaksi` VARCHAR(20)  NOT NULL UNIQUE,
        `nama_pembeli`   VARCHAR(100) NOT NULL,
        `no_hp`          VARCHAR(15)  NOT NULL,
        `id_tiket`       INT NOT NULL,
        `jumlah`         INT NOT NULL DEFAULT 1,
        `total_harga`    DECIMAL(14,2) NOT NULL DEFAULT 0,
        `metode_bayar`   ENUM('Tunai','Transfer','QRIS') DEFAULT 'Tunai',
        `status_bayar`   ENUM('Lunas','Pending','Batal') DEFAULT 'Pending',
        `tanggal`        TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`id_tiket`) REFERENCES `tiket`(`id_tiket`) ON DELETE CASCADE
    ) ENGINE=InnoDB",
    "INSERT INTO `transaksi` (`kode_transaksi`, `nama_pembeli`, `no_hp`, `id_tiket`, `jumlah`, `total_harga`, `metode_bayar`, `status_bayar`) VALUES
        ('TRX-20260001', 'Budi Santoso',  '081234567890', 1, 2, 100000, 'Tunai',    'Lunas'),
        ('TRX-20260002', 'Siti Aminah',   '082345678901', 2, 3, 225000, 'Transfer', 'Lunas'),
        ('TRX-20260003', 'Ahmad Yani',    '083456789012', 4, 1, 100000, 'QRIS',     'Pending'),
        ('TRX-20260004', 'Dewi Rahayu',   '084567890123', 3, 4, 180000, 'Tunai',    'Lunas'),
        ('TRX-20260005', 'Rudi Hartono',  '085678901234', 5, 2,  70000, 'Transfer', 'Pending')",
];

$labels = [
    "Buat database tiket_wisata",
    "Pilih database",
    "Hapus tabel transaksi (jika ada)",
    "Hapus tabel tiket (jika ada)",
    "Hapus tabel users (jika ada)",
    "Buat tabel users",
    "Insert data users (admin & petugas)",
    "Buat tabel tiket",
    "Insert data tiket (5 sample)",
    "Buat tabel transaksi",
    "Insert data transaksi (5 sample)",
];

foreach ($queries as $i => $sql) {
    if ($conn->query($sql) === TRUE) {
        $log[] = ['ok', $labels[$i] ?? "Query #$i"];
    } else {
        $log[] = ['err', ($labels[$i] ?? "Query #$i") . " — " . $conn->error];
        $error = true;
    }
}

$conn->close();

// Verify password hash
$hashValid = password_verify('admin123', $hashAdmin123);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Setup Database — Tiket Wisata</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    body { background:#f1f5f9; font-family:'Inter',sans-serif; padding:40px 20px; }
    .setup-card { max-width:680px; margin:0 auto; background:#fff; border-radius:16px; box-shadow:0 4px 24px rgba(0,0,0,.08); overflow:hidden; }
    .setup-header { background:linear-gradient(135deg,#4f46e5,#0ea5e9); padding:32px; color:#fff; }
    .setup-header h1 { font-size:1.5rem; font-weight:700; margin:0; }
    .setup-header p  { margin:4px 0 0; opacity:.8; font-size:.875rem; }
    .setup-body { padding:28px 32px; }
    .log-item { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid #f1f5f9; font-size:.875rem; }
    .log-item:last-child { border-bottom:none; }
    .log-ok  { color:#059669; }
    .log-err { color:#dc2626; }
    .summary-box { border-radius:10px; padding:20px; margin-top:24px; }
    .summary-ok  { background:#f0fdf4; border:1.5px solid #86efac; }
    .summary-err { background:#fef2f2; border:1.5px solid #fca5a5; }
  </style>
</head>
<body>
<div class="setup-card">
  <div class="setup-header">
    <h1><i class="fa fa-database me-2"></i>Setup Database</h1>
    <p>Tiket Wisata Management System — Migrasi Database</p>
  </div>
  <div class="setup-body">
    <h6 class="text-muted mb-3 text-uppercase" style="font-size:.7rem;letter-spacing:.08em;">Log Eksekusi</h6>
    <?php foreach ($log as [$status, $msg]): ?>
    <div class="log-item">
      <?php if ($status === 'ok'): ?>
        <i class="fa fa-check-circle log-ok fa-fw"></i>
        <span><?= htmlspecialchars($msg) ?></span>
      <?php else: ?>
        <i class="fa fa-times-circle log-err fa-fw"></i>
        <span class="text-danger"><?= htmlspecialchars($msg) ?></span>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <!-- Verifikasi password hash -->
    <div class="log-item">
      <?php if ($hashValid): ?>
        <i class="fa fa-check-circle log-ok fa-fw"></i>
        <span>Verifikasi hash password <strong>admin123</strong> — OK</span>
      <?php else: ?>
        <i class="fa fa-times-circle log-err fa-fw"></i>
        <span class="text-danger">Hash password tidak cocok — gunakan password_hash() ulang</span>
      <?php endif; ?>
    </div>

    <!-- Summary -->
    <div class="summary-box <?= $error ? 'summary-err' : 'summary-ok' ?>">
      <?php if (!$error && $hashValid): ?>
        <p class="fw-bold text-success mb-2"><i class="fa fa-check-circle me-2"></i>Setup Berhasil!</p>
        <p class="mb-3" style="font-size:.875rem;">Database siap digunakan. Silakan login dengan:</p>
        <table class="table table-sm mb-3">
          <tr><td class="fw-semibold">Username</td><td><code>admin</code> atau <code>petugas</code></td></tr>
          <tr><td class="fw-semibold">Password</td><td><code>admin123</code></td></tr>
        </table>
        <a href="index.php" class="btn btn-primary rounded-3 px-4">
          <i class="fa fa-sign-in-alt me-2"></i>Buka Aplikasi
        </a>
      <?php else: ?>
        <p class="fw-bold text-danger mb-2"><i class="fa fa-exclamation-triangle me-2"></i>Ada Kesalahan</p>
        <p class="mb-0" style="font-size:.875rem;">Periksa log di atas dan pastikan XAMPP MySQL sudah berjalan.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
