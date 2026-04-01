<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Ambil data transaksi
$stmt = $conn->prepare("
    SELECT t.*, tk.nama_tiket, tk.harga AS harga_tiket, tk.kuota
    FROM transaksi t
    JOIN tiket tk ON t.id_tiket = tk.id_tiket
    WHERE t.id_transaksi = ?
");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'error',
        'title' => 'Tidak Ditemukan!',
        'text'  => 'Data transaksi tidak ditemukan.',
        'confirmButtonColor' => '#ef4444',
    ]);
    header('Location: index.php');
    exit;
}
$trx = $result->fetch_assoc();
$stmt->close();

// Ambil semua tiket aktif
$tikets_q   = $conn->query("SELECT id_tiket, nama_tiket, harga, kuota FROM tiket WHERE status='aktif' ORDER BY nama_tiket");
$tiket_list = [];
if ($tikets_q) {
    while ($t = $tikets_q->fetch_assoc()) {
        $tiket_list[$t['id_tiket']] = $t;
    }
}
// Pastikan tiket yang sedang dipakai masuk (walau nonaktif)
if (!isset($tiket_list[$trx['id_tiket']])) {
    $tiket_list[$trx['id_tiket']] = [
        'id_tiket'   => $trx['id_tiket'],
        'nama_tiket' => $trx['nama_tiket'],
        'harga'      => $trx['harga_tiket'],
        'kuota'      => $trx['kuota'],
    ];
}

$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_pembeli = trim($_POST['nama_pembeli'] ?? '');
    $no_hp        = trim($_POST['no_hp']        ?? '');
    $id_tiket     = (int)($_POST['id_tiket']    ?? 0);
    $jumlah       = (int)($_POST['jumlah']       ?? 0);
    $metode       = trim($_POST['metode_bayar']  ?? '');
    $status_bayar = trim($_POST['status_bayar']  ?? '');

    // Validasi
    if (empty($nama_pembeli))                                    $error['nama']   = 'Nama pembeli wajib diisi.';
    elseif (strlen($nama_pembeli) < 3)                           $error['nama']   = 'Nama minimal 3 karakter.';
    if (empty($no_hp))                                           $error['no_hp']  = 'No. HP wajib diisi.';
    elseif (!preg_match('/^[0-9]{9,15}$/', $no_hp))             $error['no_hp']  = 'No. HP tidak valid (9-15 digit angka).';
    if (!$id_tiket)                                              $error['tiket']  = 'Tiket wajib dipilih.';
    if ($jumlah < 1)                                             $error['jumlah'] = 'Jumlah minimal 1.';
    if (empty($metode))                                          $error['metode'] = 'Metode bayar wajib dipilih.';
    if (empty($status_bayar))                                    $error['status'] = 'Status pembayaran wajib dipilih.';

    // Cek kuota (ambil dari DB langsung agar akurat)
    if (empty($error['tiket']) && empty($error['jumlah']) && $id_tiket) {
        $tData = null;
        $qTiket = $conn->prepare("SELECT nama_tiket, harga, kuota FROM tiket WHERE id_tiket = ?");
        $qTiket->bind_param('i', $id_tiket);
        $qTiket->execute();
        $rTiket = $qTiket->get_result()->fetch_assoc();
        $qTiket->close();
        if (!$rTiket) {
            $error['tiket'] = 'Tiket tidak ditemukan.';
        } elseif ($jumlah > (int)$rTiket['kuota']) {
            $error['jumlah'] = 'Melebihi kuota tersedia (' . $rTiket['kuota'] . ' pax).';
        } else {
            $tData = $rTiket;
        }
    }

    if (empty($error)) {
        $total_harga = (float)$tData['harga'] * $jumlah;

        $upd = $conn->prepare("
            UPDATE transaksi
            SET nama_pembeli=?, no_hp=?, id_tiket=?, jumlah=?, total_harga=?, metode_bayar=?, status_bayar=?
            WHERE id_transaksi=?
        ");
        $upd->bind_param('ssiidssi', $nama_pembeli, $no_hp, $id_tiket, $jumlah, $total_harga, $metode, $status_bayar, $id);

        if ($upd->execute()) {
            $_SESSION['swal'] = json_encode([
                'icon'  => 'success',
                'title' => 'Transaksi Diperbarui!',
                'text'  => 'Data transaksi ' . htmlspecialchars($trx['kode_transaksi']) . ' berhasil diperbarui.',
                'confirmButtonColor' => '#4f46e5',
                'timer' => 2500, 'timerProgressBar' => true, 'showConfirmButton' => false,
            ]);
            $upd->close();
            header('Location: index.php');
            exit;
        } else {
            $error['db'] = 'Gagal memperbarui transaksi: ' . $conn->error;
        }
        $upd->close();
    }

    // Re-populate $trx setelah validasi gagal
    $trx = array_merge($trx, [
        'nama_pembeli' => $nama_pembeli,
        'no_hp'        => $no_hp,
        'id_tiket'     => $id_tiket,
        'jumlah'       => $jumlah,
        'metode_bayar' => $metode,
        'status_bayar' => $status_bayar,
    ]);
    // Perbarui harga/kuota tiket aktif jika ganti tiket
    if (isset($tiket_list[$id_tiket])) {
        $trx['harga_tiket'] = $tiket_list[$id_tiket]['harga'];
        $trx['kuota']       = $tiket_list[$id_tiket]['kuota'];
    }
}

$page_title = 'Edit Transaksi';
$page_sub   = 'Perbarui data transaksi tiket wisata';
require_once '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="../index.php"><i class="fa fa-home"></i> Dashboard</a></li>
    <li class="breadcrumb-item"><a href="index.php">Data Transaksi</a></li>
    <li class="breadcrumb-item active">Edit Transaksi</li>
  </ol>
</nav>

<div class="page-header">
  <div>
    <h2><i class="fa fa-edit me-2" style="color:var(--warning)"></i>Edit Transaksi</h2>
    <p class="text-muted mb-0" style="font-size:.85rem;">
      Perbarui data transaksi
      <code style="color:var(--primary);font-weight:700;"><?= htmlspecialchars($trx['kode_transaksi']) ?></code>
    </p>
  </div>
  <a href="index.php" class="btn-warning-custom"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="row g-4">
  <!-- Form Utama -->
  <div class="col-12 col-lg-8">
    <div class="form-card">

      <?php if (!empty($error['db'])): ?>
      <div class="alert alert-danger rounded-3 mb-4">
        <i class="fa fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error['db']) ?>
      </div>
      <?php endif; ?>

      <!-- Info kode transaksi (read-only) -->
      <div class="alert rounded-3 mb-4 d-flex align-items-center gap-3"
           style="background:rgba(79,70,229,.08);border:1px solid rgba(79,70,229,.2);">
        <i class="fa fa-info-circle fa-lg" style="color:var(--primary)"></i>
        <div style="font-size:.85rem;">
          <strong>Kode Transaksi:</strong>
          <code style="color:var(--primary);font-size:.9rem;"><?= htmlspecialchars($trx['kode_transaksi']) ?></code>
          &nbsp;|&nbsp;
          <strong>Tanggal:</strong>
          <?= $trx['tanggal'] ? date('d/m/Y H:i', strtotime($trx['tanggal'])) : '-' ?>
          <br><small class="text-muted">Kode transaksi dan tanggal tidak dapat diubah.</small>
        </div>
      </div>

      <form id="formEditTransaksi" method="POST" novalidate>
        <div class="row g-4">

          <!-- Nama Pembeli -->
          <div class="col-12 col-md-6">
            <label class="form-label" for="nama_pembeli">
              <i class="fa fa-user"></i> Nama Pembeli <span class="text-danger">*</span>
            </label>
            <input type="text"
              class="form-control <?= isset($error['nama']) ? 'is-invalid':'' ?>"
              id="nama_pembeli" name="nama_pembeli"
              placeholder="Nama lengkap pembeli"
              value="<?= htmlspecialchars($trx['nama_pembeli']) ?>">
            <div class="invalid-feedback" id="errNama"><?= $error['nama'] ?? '' ?></div>
          </div>

          <!-- No HP -->
          <div class="col-12 col-md-6">
            <label class="form-label" for="no_hp">
              <i class="fa fa-phone"></i> No. HP <span class="text-danger">*</span>
            </label>
            <div class="input-group">
              <span class="input-group-text"><i class="fa fa-mobile-alt"></i></span>
              <input type="text"
                class="form-control <?= isset($error['no_hp']) ? 'is-invalid':'' ?>"
                id="no_hp" name="no_hp"
                placeholder="08xxxxxxxxxx"
                value="<?= htmlspecialchars($trx['no_hp']) ?>">
              <div class="invalid-feedback" id="errNoHp"><?= $error['no_hp'] ?? '' ?></div>
            </div>
          </div>

          <!-- Pilih Tiket -->
          <div class="col-12">
            <label class="form-label" for="id_tiket">
              <i class="fa fa-ticket-alt"></i> Pilih Tiket <span class="text-danger">*</span>
            </label>
            <select class="form-select <?= isset($error['tiket']) ? 'is-invalid':'' ?>"
                    id="id_tiket" name="id_tiket" onchange="hitungTotal()">
              <option value="">— Pilih Tiket Wisata —</option>
              <?php foreach ($tiket_list as $tid => $t): ?>
              <option value="<?= $tid ?>"
                data-harga="<?= $t['harga'] ?>"
                data-kuota="<?= $t['kuota'] ?>"
                data-nama="<?= htmlspecialchars($t['nama_tiket']) ?>"
                <?= ($trx['id_tiket'] == $tid) ? 'selected':'' ?>>
                <?= htmlspecialchars($t['nama_tiket']) ?>
                — Rp <?= number_format($t['harga'], 0, ',', '.') ?>
                (Kuota: <?= $t['kuota'] ?> pax)
              </option>
              <?php endforeach; ?>
            </select>
            <div class="invalid-feedback" id="errTiket"><?= $error['tiket'] ?? '' ?></div>
          </div>

          <!-- Jumlah -->
          <div class="col-12 col-md-4">
            <label class="form-label" for="jumlah">
              <i class="fa fa-hashtag"></i> Jumlah (Pax) <span class="text-danger">*</span>
            </label>
            <input type="number"
              class="form-control <?= isset($error['jumlah']) ? 'is-invalid':'' ?>"
              id="jumlah" name="jumlah" min="1"
              value="<?= htmlspecialchars($trx['jumlah']) ?>"
              onchange="hitungTotal()">
            <div class="invalid-feedback" id="errJumlah"><?= $error['jumlah'] ?? '' ?></div>
          </div>

          <!-- Total Harga -->
          <div class="col-12 col-md-8">
            <label class="form-label">
              <i class="fa fa-calculator"></i> Total Harga <small class="text-muted fw-normal">(otomatis)</small>
            </label>
            <div class="input-group">
              <span class="input-group-text" style="background:var(--body-bg);">Rp</span>
              <input type="text" class="form-control" id="totalPreview" readonly
                style="background:rgba(79,70,229,.05);font-weight:700;color:var(--primary);font-size:1.05rem;"
                value="<?= number_format((float)$trx['harga_tiket'] * (int)$trx['jumlah'], 0, ',', '.') ?>">
            </div>
          </div>

          <!-- Metode Bayar -->
          <div class="col-12 col-md-6">
            <label class="form-label" for="metode_bayar">
              <i class="fa fa-credit-card"></i> Metode Bayar <span class="text-danger">*</span>
            </label>
            <select class="form-select <?= isset($error['metode']) ? 'is-invalid':'' ?>"
                    id="metode_bayar" name="metode_bayar">
              <option value="">— Pilih Metode —</option>
              <option value="Tunai"    <?= (($trx['metode_bayar'] ?? '') === 'Tunai')    ? 'selected':'' ?>>💵 Tunai</option>
              <option value="Transfer" <?= (($trx['metode_bayar'] ?? '') === 'Transfer') ? 'selected':'' ?>>🏦 Transfer Bank</option>
              <option value="QRIS"     <?= (($trx['metode_bayar'] ?? '') === 'QRIS')     ? 'selected':'' ?>>📱 QRIS</option>
            </select>
            <div class="invalid-feedback" id="errMetode"><?= $error['metode'] ?? '' ?></div>
          </div>

          <!-- Status Bayar -->
          <div class="col-12 col-md-6">
            <label class="form-label" for="status_bayar">
              <i class="fa fa-check-circle"></i> Status Pembayaran <span class="text-danger">*</span>
            </label>
            <select class="form-select <?= isset($error['status']) ? 'is-invalid':'' ?>"
                    id="status_bayar" name="status_bayar">
              <option value="">— Pilih Status —</option>
              <option value="Lunas"   <?= (($trx['status_bayar'] ?? '') === 'Lunas')   ? 'selected':'' ?>>✅ Lunas</option>
              <option value="Pending" <?= (($trx['status_bayar'] ?? '') === 'Pending') ? 'selected':'' ?>>⏳ Pending</option>
              <option value="Batal"   <?= (($trx['status_bayar'] ?? '') === 'Batal')   ? 'selected':'' ?>>❌ Batal</option>
            </select>
            <div class="invalid-feedback" id="errStatus"><?= $error['status'] ?? '' ?></div>
          </div>

          <!-- Buttons -->
          <div class="col-12 d-flex gap-3 pt-2 flex-wrap">
            <button type="submit" class="btn-primary-custom" id="btnUpdate">
              <i class="fa fa-save"></i> Perbarui Transaksi
            </button>
            <a href="index.php" class="btn btn-outline-secondary rounded-3 px-4" style="font-size:.875rem;font-weight:600;">
              <i class="fa fa-times me-1"></i> Batal
            </a>
          </div>

        </div>
      </form>
    </div>
  </div>

  <!-- Sidebar Ringkasan -->
  <div class="col-12 col-lg-4">
    <!-- Ringkasan Harga -->
    <div class="content-card mb-4">
      <div class="content-card-header">
        <h5><i class="fa fa-receipt" style="color:var(--success)"></i> Ringkasan</h5>
      </div>
      <div class="content-card-body">
        <div id="infoTiket">
          <?php
            $tidSel = $trx['id_tiket'];
            $tSel   = $tiket_list[$tidSel] ?? null;
            if ($tSel): ?>
          <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Tiket</span><br><strong><?= htmlspecialchars($tSel['nama_tiket']) ?></strong></div>
          <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Harga Satuan</span><br><strong>Rp <?= number_format($tSel['harga'], 0, ',', '.') ?></strong></div>
          <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Kuota Tersedia</span><br><strong><?= $tSel['kuota'] ?> pax</strong></div>
          <div><span class="text-muted" style="font-size:.78rem;">Jumlah Dipesan</span><br><strong><?= $trx['jumlah'] ?> pax</strong></div>
          <?php else: ?>
          <div class="text-center text-muted py-3">
            <i class="fa fa-ticket-alt fa-2x mb-2 d-block opacity-30"></i>
            Pilih tiket untuk melihat detail
          </div>
          <?php endif; ?>
        </div>
        <hr class="my-3">
        <div class="d-flex justify-content-between align-items-center">
          <span style="font-weight:600;">Total Bayar</span>
          <span id="totalDisplay" style="font-size:1.3rem;font-weight:800;color:var(--success);">
            Rp <?= number_format((float)($trx['harga_tiket'] ?? 0) * (int)$trx['jumlah'], 0, ',', '.') ?>
          </span>
        </div>
      </div>
    </div>

    <!-- Info Transaksi Asli -->
    <div class="content-card">
      <div class="content-card-header">
        <h5><i class="fa fa-history" style="color:var(--primary)"></i> Info Asli</h5>
      </div>
      <div class="content-card-body">
        <ul style="font-size:.82rem;color:var(--text-muted);padding-left:0;margin:0;list-style:none;line-height:2.2;">
          <li>
            <span class="text-muted">Kode:</span>
            <code style="color:var(--primary);"><?= htmlspecialchars($trx['kode_transaksi']) ?></code>
          </li>
          <li><span class="text-muted">Tanggal:</span> <strong><?= $trx['tanggal'] ? date('d/m/Y H:i', strtotime($trx['tanggal'])) : '-' ?></strong></li>
          <li><span class="text-muted">Total Awal:</span> <strong>Rp <?= number_format($trx['total_harga'], 0, ',', '.') ?></strong></li>
          <li><span class="text-muted">Status Awal:</span> <strong><?= htmlspecialchars($trx['status_bayar']) ?></strong></li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php
// Encode tiket_list untuk JS
$tiket_json = json_encode(array_map(fn($t) => [
    'harga' => (float)$t['harga'],
    'kuota' => (int)$t['kuota'],
    'nama'  => $t['nama_tiket'],
], $tiket_list), JSON_UNESCAPED_UNICODE);

$extra_js = <<<'JS'
<script>
const tiketData = TIKET_JSON_PLACEHOLDER;

function hitungTotal() {
  const sel   = document.getElementById('id_tiket');
  const jml   = parseInt(document.getElementById('jumlah').value) || 0;
  if (!sel || !sel.value) return;
  const opt   = sel.options[sel.selectedIndex];
  const harga = parseFloat(opt.dataset.harga || 0);
  const kuota = parseInt(opt.dataset.kuota   || 0);
  const nama  = opt.dataset.nama || '';
  const total = harga * jml;

  document.getElementById('totalPreview').value       = total.toLocaleString('id-ID');
  document.getElementById('totalDisplay').textContent = 'Rp ' + total.toLocaleString('id-ID');

  const info = document.getElementById('infoTiket');
  if (sel.value && nama) {
    info.innerHTML = `
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Tiket</span><br><strong>${nama}</strong></div>
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Harga Satuan</span><br><strong>Rp ${harga.toLocaleString('id-ID')}</strong></div>
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Kuota Tersedia</span><br><strong>${kuota} pax</strong></div>
      <div><span class="text-muted" style="font-size:.78rem;">Jumlah Dipesan</span><br><strong>${jml} pax</strong></div>
    `;
  }
}

document.getElementById('formEditTransaksi').addEventListener('submit', function(e) {
  e.preventDefault();
  let valid = true;

  const validations = [
    { id: 'nama_pembeli', err: 'errNama',   label: 'Nama pembeli', minLen: 3 },
    { id: 'no_hp',        err: 'errNoHp',   label: 'No. HP',       pattern: /^[0-9]{9,15}$/ },
    { id: 'id_tiket',     err: 'errTiket',  label: 'Tiket' },
    { id: 'jumlah',       err: 'errJumlah', label: 'Jumlah',       isNum: true, min: 1 },
    { id: 'metode_bayar', err: 'errMetode', label: 'Metode bayar' },
    { id: 'status_bayar', err: 'errStatus', label: 'Status bayar' },
  ];

  validations.forEach(f => {
    const el = document.getElementById(f.id);
    const er = document.getElementById(f.err);
    if (!el || !er) return;
    const v = el.value.trim();
    el.classList.remove('is-invalid');
    er.textContent = '';
    if (!v) {
      el.classList.add('is-invalid');
      er.textContent = f.label + ' wajib diisi/dipilih.';
      valid = false;
    } else if (f.minLen && v.length < f.minLen) {
      el.classList.add('is-invalid');
      er.textContent = f.label + ' minimal ' + f.minLen + ' karakter.';
      valid = false;
    } else if (f.pattern && !f.pattern.test(v)) {
      el.classList.add('is-invalid');
      er.textContent = 'Format No. HP tidak valid (9-15 digit angka).';
      valid = false;
    } else if (f.isNum && Number(v) < (f.min || 0)) {
      el.classList.add('is-invalid');
      er.textContent = f.label + ' minimal ' + (f.min || 0) + '.';
      valid = false;
    }
  });

  // Cek kuota
  const sel   = document.getElementById('id_tiket');
  const jml   = parseInt(document.getElementById('jumlah').value);
  const kuota = parseInt(sel.options[sel.selectedIndex]?.dataset.kuota || 0);
  if (sel.value && !isNaN(jml) && jml > kuota) {
    document.getElementById('jumlah').classList.add('is-invalid');
    document.getElementById('errJumlah').textContent = 'Melebihi kuota tersedia (' + kuota + ' pax).';
    valid = false;
  }

  if (!valid) {
    Swal.fire({
      icon: 'warning',
      title: 'Form Belum Lengkap!',
      text: 'Mohon periksa kembali isian form.',
      confirmButtonColor: '#4f46e5',
      customClass: { popup: 'rounded-3' }
    });
    return;
  }

  const btn = document.getElementById('btnUpdate');
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memperbarui...';
  btn.disabled = true;
  this.submit();
});

// Init
hitungTotal();
</script>
JS;

// Inject tiket JSON ke placeholder
$extra_js = str_replace('TIKET_JSON_PLACEHOLDER', $tiket_json, $extra_js);

require_once '../includes/footer.php';
?>
