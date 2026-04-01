<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$transaksis = $conn->query("
    SELECT t.*, tk.nama_tiket
    FROM transaksi t
    JOIN tiket tk ON t.id_tiket = tk.id_tiket
    ORDER BY t.tanggal DESC
");

$page_title = 'Data Transaksi';
$page_sub   = 'Kelola data transaksi tiket wisata';
require_once '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="../index.php"><i class="fa fa-home"></i> Dashboard</a></li>
    <li class="breadcrumb-item active">Data Transaksi</li>
  </ol>
</nav>

<div class="page-header">
  <div>
    <h2><i class="fa fa-receipt me-2" style="color:var(--success)"></i>Data Transaksi</h2>
    <p class="text-muted mb-0" style="font-size:.85rem;">Daftar seluruh transaksi tiket wisata</p>
  </div>
  <a href="tambah.php" class="btn-success-custom">
    <i class="fa fa-plus"></i> Tambah Transaksi
  </a>
</div>

<div class="content-card">
  <div class="content-card-header">
    <h5><i class="fa fa-table" style="color:var(--success)"></i> Daftar Transaksi</h5>
    <span class="badge bg-success rounded-pill"><?= $transaksis ? $transaksis->num_rows : 0 ?> Total</span>
  </div>
  <div class="content-card-body">
    <div class="table-responsive">
      <table class="table" id="tabelTransaksi" width="100%">
        <thead>
          <tr>
            <th width="45">No</th>
            <th>Kode</th>
            <th>Nama Pembeli</th>
            <th>Tiket</th>
            <th class="text-center">Jml</th>
            <th>Total</th>
            <th class="text-center">Metode</th>
            <th class="text-center">Status</th>
            <th>Tanggal</th>
            <th width="110" class="text-center">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($transaksis && $transaksis->num_rows > 0):
            $no = 1;
            while ($row = $transaksis->fetch_assoc()): ?>
          <tr>
            <td><?= $no++ ?></td>
            <td><code style="color:var(--primary);font-size:.78rem;"><?= htmlspecialchars($row['kode_transaksi'] ?? '-') ?></code></td>
            <td>
              <div class="fw-semibold"><?= htmlspecialchars($row['nama_pembeli'] ?? '-') ?></div>
              <div class="text-muted" style="font-size:.75rem;"><?= htmlspecialchars($row['no_hp'] ?? '') ?></div>
            </td>
            <td><?= htmlspecialchars($row['nama_tiket'] ?? '-') ?></td>
            <td class="text-center"><strong><?= $row['jumlah'] ?></strong></td>
            <td>Rp <?= number_format($row['total_harga'], 0, ',', '.') ?></td>
            <td class="text-center">
              <?php
                $mb = $row['metode_bayar'] ?? '-';
                [$mbBg, $mbColor] = match($mb) {
                  'Tunai'    => ['rgba(79,70,229,.1)',  '#4f46e5'],
                  'Transfer' => ['rgba(14,165,233,.1)', '#0284c7'],
                  'QRIS'     => ['rgba(16,185,129,.1)', '#059669'],
                  default    => ['#f1f5f9',             '#64748b'],
                };
              ?>
              <span class="badge-status" style="background:<?= $mbBg ?>;color:<?= $mbColor ?>">
                <?= $mb ?>
              </span>
            </td>
            <td class="text-center">
              <?php $sb = $row['status_bayar'] ?? 'Pending'; ?>
              <span class="badge-status badge-<?= strtolower($sb) ?>">
                <i class="fa fa-circle" style="font-size:.4rem;vertical-align:middle;"></i>
                <?= $sb ?>
              </span>
            </td>
            <td style="font-size:.78rem;"><?= $row['tanggal'] ? date('d/m/Y H:i', strtotime($row['tanggal'])) : '-' ?></td>
            <td class="text-center">
              <div class="d-flex gap-1 justify-content-center">
                <a href="edit.php?id=<?= $row['id_transaksi'] ?>"
                   class="btn-warning-custom" title="Edit"
                   style="padding:5px 10px;font-size:.78rem;">
                  <i class="fa fa-edit"></i>
                </a>
                <button class="btn-danger-custom"
                  onclick="hapusTransaksi(<?= $row['id_transaksi'] ?>, '<?= addslashes($row['kode_transaksi'] ?? '') ?>')"
                  title="Hapus"
                  style="padding:5px 10px;font-size:.78rem;">
                  <i class="fa fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>
          <?php endwhile;
          else: ?>
          <tr>
            <td colspan="10" class="text-center py-5 text-muted">
              <i class="fa fa-inbox fa-3x mb-3 d-block opacity-30"></i>
              Belum ada data transaksi. <a href="tambah.php">Tambah transaksi pertama</a>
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
  $('#tabelTransaksi').DataTable({
    language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json' },
    pageLength: 10,
    responsive: true,
    order: [[8, 'desc']],
    columnDefs: [
      { orderable: false, targets: [9] },
      { className: 'text-center', targets: [4,6,7,9] }
    ]
  });
});

function hapusTransaksi(id, kode) {
  Swal.fire({
    title: 'Hapus Transaksi?',
    html: `Yakin hapus transaksi <strong>${kode}</strong>?<br><small class="text-muted">Tindakan ini tidak dapat dibatalkan.</small>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: '<i class="fa fa-trash me-1"></i> Ya, Hapus',
    cancelButtonText: '<i class="fa fa-times me-1"></i> Batal',
    reverseButtons: true,
    customClass: { popup: 'rounded-3' }
  }).then(r => {
    if (r.isConfirmed) window.location.href = 'hapus.php?id=' + id;
  });
}
</script>
JS;
require_once '../includes/footer.php';
?>
