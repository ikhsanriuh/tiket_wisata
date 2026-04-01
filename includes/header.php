<?php
// Pastikan sesi sudah dimulai di koneksi.php
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
$current_file = basename($_SERVER['PHP_SELF']);

// Prefix ke root berdasarkan kedalaman
$depth = (!in_array($current_dir, ['tiket_wisata','.']) && $current_dir !== basename(dirname(dirname($_SERVER['PHP_SELF'])))) ? '../' : '';

// Cek apakah file berada di subfolder (satu level)
$in_subfolder = in_array($current_dir, ['tiket', 'transaksi', 'auth']);
$root_prefix  = $in_subfolder ? '../' : '';

$page_title = $page_title ?? 'Dashboard';
$page_sub   = $page_sub   ?? 'Selamat datang di sistem tiket wisata';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Aplikasi Manajemen Tiket Wisata - Kelola tiket dan transaksi dengan mudah">
  <title><?= htmlspecialchars($page_title) ?> — Tiket Wisata</title>

  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <!-- DataTables Bootstrap5 -->
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="<?= $root_prefix ?>assets/css/style.css">
</head>
<body>
<div class="wrapper">
<?php require_once __DIR__ . '/sidebar.php'; ?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<div class="main-content">

  <!-- Topbar -->
  <div class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggler" id="sidebarToggler" onclick="toggleSidebar()" title="Toggle Sidebar">
        <i class="fa fa-bars fa-lg"></i>
      </button>
      <div class="page-title">
        <h4><?= htmlspecialchars($page_title) ?></h4>
        <p><?= htmlspecialchars($page_sub) ?></p>
      </div>
    </div>
    <div class="topbar-actions">
      <span class="d-none d-md-flex align-items-center gap-2 text-muted" style="font-size:.82rem;">
        <i class="fa fa-user-circle"></i>
        <?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?>
        <span class="badge bg-primary text-capitalize" style="font-size:.68rem;"><?= htmlspecialchars($_SESSION['role'] ?? 'admin') ?></span>
      </span>
      <a href="<?= $root_prefix ?>auth/logout.php"
         class="btn-logout" id="btnLogout">
        <i class="fa fa-sign-out-alt"></i>
        <span class="d-none d-sm-inline">Logout</span>
      </a>
    </div>
  </div>

  <div class="page-content">
