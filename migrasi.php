<?php
require_once 'config/koneksi.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Migrasi Database</title>
<style>
  body { font-family: monospace; background: #0f172a; color: #e2e8f0; padding: 30px; }
  h2 { color: #818cf8; }
  .ok  { color: #10b981; }
  .err { color: #ef4444; }
  .info{ color: #f59e0b; }
  pre  { background: #1e293b; padding:15px; border-radius:8px; margin:8px 0; }
  a.btn{
    display:inline-block; margin-top:20px; background:#4f46e5;
    color:#fff; padding:12px 24px; border-radius:8px; text-decoration:none;
    font-family:sans-serif; font-weight:600;
  }
</style>
</head>
<body>
<h2>🔧 Migrasi Database Tiket Wisata</h2>
<?php

$steps = [];

// ─────────────────────────────────────
// 1. ALTER users → tambah nama, role
// ─────────────────────────────────────
$steps[] = ['Cek kolom nama di users', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM users LIKE 'nama'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN nama VARCHAR(100) DEFAULT NULL AFTER username");
        $conn->query("UPDATE users SET nama = username WHERE nama IS NULL OR nama = ''");
        return "Kolom 'nama' ditambahkan & diisi dari username";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom role di users', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM users LIKE 'role'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE users ADD COLUMN role ENUM('admin','petugas') DEFAULT 'admin' AFTER nama");
        $conn->query("UPDATE users SET role = 'admin' WHERE role IS NULL OR role = ''");
        return "Kolom 'role' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

// ─────────────────────────────────────
// 2. ALTER tiket → rename + tambah kolom
// ─────────────────────────────────────
$steps[] = ['Cek dan rename nama_wisata → nama_tiket', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'nama_wisata'");
    if ($r->num_rows > 0) {
        $conn->query("ALTER TABLE tiket CHANGE nama_wisata nama_tiket VARCHAR(150) NOT NULL");
        return "Kolom 'nama_wisata' di-rename ke 'nama_tiket'";
    }
    return "Kolom 'nama_wisata' tidak ada (mungkin sudah bernama nama_tiket), dilewati";
}];

$steps[] = ['Cek dan rename stok → kuota', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'stok'");
    if ($r->num_rows > 0) {
        $conn->query("ALTER TABLE tiket CHANGE stok kuota INT(11) NOT NULL DEFAULT 0");
        return "Kolom 'stok' di-rename ke 'kuota'";
    }
    return "Kolom 'stok' tidak ada (mungkin sudah bernama kuota), dilewati";
}];

$steps[] = ['Cek kolom deskripsi di tiket', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'deskripsi'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE tiket ADD COLUMN deskripsi TEXT AFTER nama_tiket");
        return "Kolom 'deskripsi' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom kategori di tiket', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'kategori'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE tiket ADD COLUMN kategori ENUM('Alam','Budaya','Kuliner','Hiburan','Olahraga') DEFAULT 'Alam' AFTER kuota");
        return "Kolom 'kategori' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom status di tiket', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'status'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE tiket ADD COLUMN status ENUM('aktif','nonaktif') DEFAULT 'aktif'");
        return "Kolom 'status' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom created_at di tiket', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM tiket LIKE 'created_at'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE tiket ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        return "Kolom 'created_at' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

// ─────────────────────────────────────
// 3. ALTER transaksi → tambah kolom
// ─────────────────────────────────────
$steps[] = ['Cek kolom kode_transaksi di transaksi', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'kode_transaksi'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN kode_transaksi VARCHAR(25) DEFAULT NULL AFTER id_transaksi");
        // Generate kode for existing rows
        $conn->query("UPDATE transaksi SET kode_transaksi = CONCAT('TRX-', YEAR(NOW()), LPAD(id_transaksi,4,'0')) WHERE kode_transaksi IS NULL");
        return "Kolom 'kode_transaksi' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom nama_pembeli di transaksi', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'nama_pembeli'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN nama_pembeli VARCHAR(100) NOT NULL DEFAULT 'Pembeli' AFTER kode_transaksi");
        return "Kolom 'nama_pembeli' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom no_hp di transaksi', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'no_hp'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN no_hp VARCHAR(15) NOT NULL DEFAULT '08000000000' AFTER nama_pembeli");
        return "Kolom 'no_hp' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom metode_bayar di transaksi', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'metode_bayar'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN metode_bayar ENUM('Tunai','Transfer','QRIS') DEFAULT 'Tunai' AFTER total_harga");
        return "Kolom 'metode_bayar' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Cek kolom status_bayar di transaksi', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'status_bayar'");
    if ($r->num_rows === 0) {
        $conn->query("ALTER TABLE transaksi ADD COLUMN status_bayar ENUM('Lunas','Pending','Batal') DEFAULT 'Pending' AFTER metode_bayar");
        return "Kolom 'status_bayar' ditambahkan";
    }
    return "Sudah ada, dilewati";
}];

$steps[] = ['Update kolom tanggal ke TIMESTAMP', function() use ($conn) {
    $r = $conn->query("SHOW COLUMNS FROM transaksi LIKE 'tanggal'");
    $col = $r->fetch_assoc();
    if ($col && strtolower($col['Type']) === 'date') {
        $conn->query("ALTER TABLE transaksi CHANGE tanggal tanggal TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
        return "Kolom 'tanggal' diubah dari DATE ke TIMESTAMP";
    }
    return "Sudah TIMESTAMP, dilewati";
}];

// ─────────────────────────────────────
// Jalankan semua steps
// ─────────────────────────────────────
echo "<ul style='list-style:none;padding:0;'>";
$allOk = true;
foreach ($steps as [$label, $fn]) {
    try {
        $msg = $fn();
        echo "<li class='ok'>✅ <b>$label</b>: $msg</li>";
    } catch (Throwable $e) {
        echo "<li class='err'>❌ <b>$label</b>: " . htmlspecialchars($e->getMessage()) . "</li>";
        $allOk = false;
    }
}
echo "</ul>";

// ─────────────────────────────────────
// Verifikasi akhir
// ─────────────────────────────────────
echo "<h3 class='info'>📋 Struktur Akhir Tabel:</h3>";
foreach (['users','tiket','transaksi'] as $tbl) {
    echo "<b>$tbl:</b><pre>";
    $cols = $conn->query("DESCRIBE `$tbl`");
    while ($c = $cols->fetch_assoc()) {
        echo "  {$c['Field']} ({$c['Type']})\n";
    }
    echo "</pre>";
}

if ($allOk) {
    echo "<div class='ok' style='font-size:1.2em;margin-top:16px;'>✅ Migrasi selesai! Semua kolom siap.</div>";
} else {
    echo "<div class='err' style='font-size:1.1em;margin-top:16px;'>⚠️ Ada beberapa langkah yang gagal. Periksa di atas.</div>";
}
echo "<a href='auth/login.php' class='btn'>→ Pergi ke Login</a>&nbsp;";
echo "<a href='index.php' class='btn' style='background:#10b981;'>→ Dashboard</a>";
?>
</body>
</html>
