<?php
/**
 * Sidebar Navigation
 * Menggunakan BASE_URL yang di-define di setiap halaman,
 * atau auto-detect berdasarkan kedalaman direktori.
 */
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
$current_file = basename($_SERVER['PHP_SELF']);

// Tentukan prefix path ke root berdasarkan posisi file saat ini
// Jika file ada di sub-folder (tiket/, transaksi/) gunakan '../'
// Jika file ada di root, tidak perlu prefix
$depth = ($current_dir !== 'tiket_wisata' && $current_dir !== '.') ? '../' : '';

// Deteksi active menu
$is_dashboard  = ($current_file === 'index.php' && !in_array($current_dir, ['tiket','transaksi']));
$is_tiket      = ($current_dir === 'tiket');
$is_transaksi  = ($current_dir === 'transaksi');
?>
<aside class="sidebar" id="sidebar">
  <!-- Brand -->
  <div class="sidebar-brand">
    <div class="brand-icon">
      <i class="fa fa-ticket-alt"></i>
    </div>
    <div class="brand-text">
      <h5>Tiket Wisata</h5>
      <span>Management System</span>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">
    <span class="nav-section-label">Main Menu</span>

    <ul class="nav flex-column" id="sidebarMenu">
      <!-- Dashboard -->
      <li class="nav-item">
        <a href="<?= $depth ?>index.php"
           class="nav-link <?= $is_dashboard ? 'active' : '' ?>">
          <i class="fa fa-chart-pie"></i>
          <span>Dashboard</span>
        </a>
      </li>

      <span class="nav-section-label mt-2">Kelola Data</span>

      <!-- Tiket -->
      <li class="nav-item">
        <a href="<?= $depth ?>tiket/index.php"
           class="nav-link <?= $is_tiket ? 'active' : '' ?>">
          <i class="fa fa-ticket-alt"></i>
          <span>Data Tiket</span>
        </a>
      </li>

      <!-- Transaksi -->
      <li class="nav-item">
        <a href="<?= $depth ?>transaksi/index.php"
           class="nav-link <?= $is_transaksi ? 'active' : '' ?>">
          <i class="fa fa-receipt"></i>
          <span>Data Transaksi</span>
        </a>
      </li>
    </ul>
  </nav>

  <!-- User Info Footer -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="user-avatar">
        <i class="fa fa-user"></i>
      </div>
      <div class="user-info">
        <h6><?= htmlspecialchars($_SESSION['nama'] ?? 'Administrator') ?></h6>
        <span><?= ucfirst($_SESSION['role'] ?? 'admin') ?></span>
      </div>
    </div>
  </div>
</aside>
