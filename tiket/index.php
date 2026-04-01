<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$tikets = $conn->query("SELECT * FROM tiket ORDER BY created_at DESC");

$page_title = 'Data Tiket';
$page_sub   = 'Kelola data tiket wisata';
require_once '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="../index.php"><i class="fa fa-home"></i> Dashboard</a></li>
    <li class="breadcrumb-item active">Data Tiket</li>
  </ol>
</nav>

<div class="page-header">
  <div>
    <h2><i class="fa fa-ticket-alt me-2" style="color:var(--primary)"></i>Data Tiket Wisata</h2>
    <p class="text-muted mb-0" style="font-size:.85rem;">Daftar seluruh tiket wisata yang tersedia</p>
  </div>
  <a href="tambah.php" class="btn-primary-custom">
    <i class="fa fa-plus"></i> Tambah Tiket
  </a>
</div>

<div class="content-card">
  <div class="content-card-header">
    <h5><i class="fa fa-table" style="color:var(--primary)"></i> Daftar Tiket</h5>
    <span class="badge bg-primary rounded-pill"><?= $tikets ? $tikets->num_rows : 0 ?> Total</span>
  </div>
  <div class="content-card-body">
    <div class="table-responsive">
      <table class="table" id="tabelTiket" width="100%">
        <thead>
          <tr>
            <th width="45">No</th>
            <th>Nama Tiket</th>
            <th>Kategori</th>
            <th>Harga</th>
            <th class="text-center">Kuota</th>
            <th class="text-center">Status</th>
            <th width="160" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($tikets && $tikets->num_rows > 0):
            $no = 1;
            while ($row = $tikets->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars($row['nama_tiket']) ?></div>
              <?php if (!empty($row['deskripsi'])): ?>
              <div class="text-muted" style="font-size:.75rem;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?= htmlspecialchars($row['deskripsi']) ?>
              </div>
              <?php endif; ?>
            </td>
            <td>
              <span class="badge rounded-pill" style="background:rgba(79,70,229,.1);color:#4f46e5;font-size:.75rem;">
                <?= htmlspecialchars($row['kategori'] ?? 'Umum') ?>
              </span>
            </td>
            <td>Rp <?= number_format($row['harga'], 0, ',', '.') ?></td>
            <td class="text-center">
              <strong><?= number_format($row['kuota']) ?></strong>
              <span class="text-muted" style="font-size:.75rem;"> pax</span>
            </td>
            <td class="text-center">
              <?php $st = $row['status'] ?? 'aktif'; ?>
              <span class="badge-status badge-<?= $st ?>">
                <i class="fa fa-circle" style="font-size:.4rem;vertical-align:middle;"></i>
                <?= ucfirst($st) ?>
              </span>
            </td>
            <td class="text-center">
              <div class="action-buttons justify-content-center">
                <a href="edit.php?id=<?= $row['id_tiket'] ?>" class="btn-warning-custom" title="Edit">
                  <i class="fa fa-edit"></i> Edit
                </a>
                <button class="btn-danger-custom" title="Hapus"
                  onclick="hapusTiket(<?= $row['id_tiket'] ?>, '<?= addslashes($row['nama_tiket']) ?>')">
                  <i class="fa fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endwhile;
          else: ?>
          <tr>
            <td colspan="7" class="text-center py-5 text-muted">
              <i class="fa fa-inbox fa-3x mb-3 d-block opacity-30"></i>
              Belum ada data tiket. <a href="tambah.php">Tambah tiket pertama</a>
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php
$extra_js = <<<'JS'
<script>
$(document).ready(function() {
  $('#tabelTiket').DataTable({
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json' },
    pageLength: 10,
    responsive: true,
    columnDefs: [
      { orderable: false, targets: [6] },
      { className: 'text-center', targets: [4,5,6] }
    ]
  });
});

function hapusTiket(id, nama) {
  Swal.fire({
    title: 'Hapus Tiket?',
    html: `Apakah Anda yakin ingin menghapus:<br><strong>${nama}</strong>?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: '<i class="fa fa-trash me-1"></i> Ya, Hapus',
    cancelButtonText: '<i class="fa fa-times me-1"></i> Batal',
    reverseButtons: true,
    customClass: { popup: 'rounded-3' }
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = 'hapus.php?id=' + id;
    }
  });
}
</script>
JS;
require_once '../includes/footer.php';
?>
