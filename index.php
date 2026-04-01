<?php
require_once 'config/koneksi.php';

// Proteksi session
if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

// Ambil statistik
$total_tiket      = $conn->query("SELECT COUNT(*) AS c FROM tiket")->fetch_assoc()['c'] ?? 0;
$tiket_aktif      = $conn->query("SELECT COUNT(*) AS c FROM tiket WHERE status='aktif'")->fetch_assoc()['c'] ?? 0;
$total_transaksi  = $conn->query("SELECT COUNT(*) AS c FROM transaksi")->fetch_assoc()['c'] ?? 0;
$total_pendapatan = $conn->query("SELECT COALESCE(SUM(total_harga),0) AS s FROM transaksi WHERE status_bayar='Lunas'")->fetch_assoc()['s'] ?? 0;
$transaksi_pending= $conn->query("SELECT COUNT(*) AS c FROM transaksi WHERE status_bayar='Pending'")->fetch_assoc()['c'] ?? 0;
$transaksi_lunas  = $conn->query("SELECT COUNT(*) AS c FROM transaksi WHERE status_bayar='Lunas'")->fetch_assoc()['c'] ?? 0;

// Transaksi terbaru (10)
$recent = $conn->query("
    SELECT t.kode_transaksi, t.nama_pembeli, tk.nama_tiket,
           t.jumlah, t.total_harga, t.status_bayar, t.tanggal
    FROM transaksi t
    JOIN tiket tk ON t.id_tiket = tk.id_tiket
    ORDER BY t.tanggal DESC
    LIMIT 10
");

$page_title = 'Dashboard';
$page_sub   = 'Selamat datang, ' . htmlspecialchars($_SESSION['nama'] ?? 'Admin') . '!';
require_once 'includes/header.php';
?>

<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item active"><i class="fa fa-home me-1"></i> Dashboard</li>
  </ol>
</nav>

<!-- ===================== STAT CARDS ===================== -->
<div class="row g-4 mb-4">

  <!-- Total Tiket -->
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon icon-purple"><i class="fa fa-ticket-alt"></i></div>
      <div class="stat-info">
        <p>Total Tiket</p>
        <h3><?= number_format($total_tiket) ?></h3>
        <span class="stat-badge" style="background:rgba(79,70,229,.1);color:#4f46e5;">
          <?= $tiket_aktif ?> Aktif
        </span>
      </div>
    </div>
  </div>

  <!-- Total Transaksi -->
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon icon-blue"><i class="fa fa-receipt"></i></div>
      <div class="stat-info">
        <p>Total Transaksi</p>
        <h3><?= number_format($total_transaksi) ?></h3>
        <span class="stat-badge" style="background:rgba(245,158,11,.1);color:#d97706;">
          <?= $transaksi_pending ?> Pending
        </span>
      </div>
    </div>
  </div>

  <!-- Total Pendapatan -->
  <div class="col-6 col-xl-3">
    <div class="stat-card">
      <div class="stat-icon icon-green"><i class="fa fa-wallet"></i></div>
      <div class="stat-info">
        <p>Total Pendapatan</p>
        <h3 style="font-size:1.25rem;">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></h3>
        <span class="stat-badge" style="background:rgba(16,185,129,.1);color:#059669;">
          <?= $transaksi_lunas ?> Lunas
        </span>
      </div>
    </div>
  </div>

  <!-- Pengunjung Bulan Ini -->
  <div class="col-6 col-xl-3">
    <?php
      $bulan_ini = $conn->query("SELECT COALESCE(SUM(jumlah),0) AS s FROM transaksi WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())")->fetch_assoc()['s'] ?? 0;
    ?>
    <div class="stat-card">
      <div class="stat-icon icon-orange"><i class="fa fa-users"></i></div>
      <div class="stat-info">
        <p>Pengunjung</p>
        <h3><?= number_format($bulan_ini) ?></h3>
        <span class="stat-badge" style="background:rgba(245,158,11,.1);color:#d97706;">Bulan Ini</span>
      </div>
    </div>
  </div>

</div>

<!-- ===================== AKSI CEPAT + INFO SISTEM ===================== -->
<div class="row g-4 mb-4">

  <!-- Aksi Cepat -->
  <div class="col-12 col-lg-7">
    <div class="content-card h-100">
      <div class="content-card-header">
        <h5><i class="fa fa-bolt" style="color:var(--warning)"></i> Aksi Cepat</h5>
      </div>
      <div class="content-card-body">
        <div class="row g-3">
          <div class="col-6 col-md-3">
            <a href="tiket/tambah.php" class="quick-action-btn quick-btn-primary">
              <i class="fa fa-plus-circle fa-2x mb-2"></i>
              <span>Tambah Tiket</span>
            </a>
          </div>
          <div class="col-6 col-md-3">
            <a href="transaksi/tambah.php" class="quick-action-btn quick-btn-success">
              <i class="fa fa-cash-register fa-2x mb-2"></i>
              <span>Tambah Transaksi</span>
            </a>
          </div>
          <div class="col-6 col-md-3">
            <a href="tiket/index.php" class="quick-action-btn quick-btn-warning">
              <i class="fa fa-list fa-2x mb-2"></i>
              <span>Data Tiket</span>
            </a>
          </div>
          <div class="col-6 col-md-3">
            <a href="transaksi/index.php" class="quick-action-btn quick-btn-danger">
              <i class="fa fa-table fa-2x mb-2"></i>
              <span>Data Transaksi</span>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Informasi Sistem -->
  <div class="col-12 col-lg-5">
    <div class="content-card h-100">
      <div class="content-card-header">
        <h5><i class="fa fa-info-circle" style="color:var(--secondary)"></i> Informasi Sistem</h5>
      </div>
      <div class="content-card-body p-0">
        <ul class="list-unstyled mb-0 info-list">
          <li>
            <span class="info-label"><i class="fa fa-user me-2 text-primary"></i>Login sebagai</span>
            <strong><?= htmlspecialchars($_SESSION['nama'] ?? 'Admin') ?></strong>
          </li>
          <li>
            <span class="info-label"><i class="fa fa-shield me-2 text-primary"></i>Role</span>
            <span class="badge bg-primary text-capitalize"><?= htmlspecialchars($_SESSION['role'] ?? 'admin') ?></span>
          </li>
          <li>
            <span class="info-label"><i class="fa fa-calendar me-2 text-primary"></i>Tanggal</span>
            <strong><?= date('d F Y') ?></strong>
          </li>
          <li class="border-0">
            <span class="info-label"><i class="fa fa-clock me-2 text-primary"></i>Waktu</span>
            <strong id="liveTime"><?= date('H:i:s') ?></strong>
          </li>
        </ul>
      </div>
    </div>
  </div>

</div>

<!-- ===================== TRANSAKSI TERBARU ===================== -->
<div class="content-card">
  <div class="content-card-header">
    <h5><i class="fa fa-history" style="color:var(--primary)"></i> Transaksi Terbaru</h5>
    <a href="transaksi/index.php" class="btn-primary-custom" style="padding:6px 14px;font-size:.78rem;">
      <i class="fa fa-arrow-right"></i> Lihat Semua
    </a>
  </div>
  <div class="content-card-body p-0">
    <div class="table-responsive">
      <table class="table mb-0">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama Pembeli</th>
            <th>Tiket</th>
            <th class="text-center">Jml</th>
            <th>Total</th>
            <th>Status</th>
            <th>Tanggal</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($recent && $recent->num_rows > 0): ?>
            <?php while ($row = $recent->fetch_assoc()): ?>
            <tr>
              <td><code class="text-primary"><?= htmlspecialchars($row['kode_transaksi'] ?? '-') ?></code></td>
              <td><?= htmlspecialchars($row['nama_pembeli'] ?? '-') ?></td>
              <td><?= htmlspecialchars($row['nama_tiket'] ?? '-') ?></td>
              <td class="text-center"><strong><?= $row['jumlah'] ?></strong></td>
              <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
              <td>
                <?php
                  $sb    = $row['status_bayar'] ?? 'Pending';
                  $kelas = strtolower($sb);
                ?>
                <span class="badge-status badge-<?= $kelas ?>">
                  <i class="fa fa-circle" style="font-size:.4rem;vertical-align:middle;"></i>
                  <?= $sb ?>
                </span>
              </td>
              <td style="font-size:.78rem;"><?= date('d/m/Y H:i', strtotime($row['tanggal'])) ?></td>
            </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="7" class="text-center py-5 text-muted">
                <i class="fa fa-inbox fa-2x mb-2 d-block opacity-30"></i>
                Belum ada transaksi
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$extra_js = <<<JS
<script>
// Live clock
setInterval(() => {
  const now = new Date();
  const el  = document.getElementById('liveTime');
  if (el) {
    el.textContent =
      String(now.getHours()).padStart(2,'0') + ':' +
      String(now.getMinutes()).padStart(2,'0') + ':' +
      String(now.getSeconds()).padStart(2,'0');
  }
}, 1000);
</script>
JS;
require_once 'includes/footer.php';
?>