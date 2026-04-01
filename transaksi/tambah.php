<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$error = [];

// Ambil tiket aktif
$tikets_q   = $conn->query("SELECT id_tiket, nama_tiket, harga, kuota FROM tiket WHERE status='aktif' ORDER BY nama_tiket");
$tiket_list = [];
if ($tikets_q) {
    while ($t = $tikets_q->fetch_assoc()) {
        $tiket_list[$t['id_tiket']] = $t;
    }
}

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

    // Cek kuota
    if (empty($error['tiket']) && empty($error['jumlah']) && $id_tiket) {
        $tiket_data = $tiket_list[$id_tiket] ?? null;
        if (!$tiket_data) {
            $error['tiket'] = 'Tiket tidak ditemukan atau tidak aktif.';
        } elseif ($jumlah > (int)$tiket_data['kuota']) {
            $error['jumlah'] = 'Melebihi kuota tersedia (' . $tiket_data['kuota'] . ' pax).';
        }
    }

    if (empty($error)) {
        $tiket_data  = $tiket_list[$id_tiket];
        $total_harga = (float)$tiket_data['harga'] * $jumlah;
        $kode        = 'TRX-' . date('Y') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $tanggal     = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("
            INSERT INTO transaksi (kode_transaksi, nama_pembeli, no_hp, id_tiket, jumlah, total_harga, metode_bayar, status_bayar, tanggal)
            VALUES (?,?,?,?,?,?,?,?,?)
        ");
        $stmt->bind_param('sssiidsss', $kode, $nama_pembeli, $no_hp, $id_tiket, $jumlah, $total_harga, $metode, $status_bayar, $tanggal);

        if ($stmt->execute()) {
            $_SESSION['swal'] = json_encode([
                'icon'  => 'success',
                'title' => 'Transaksi Berhasil!',
                'html'  => 'Kode: <strong>' . $kode . '</strong><br>Total: <strong>Rp ' . number_format($total_harga, 0, ',', '.') . '</strong>',
                'confirmButtonColor' => '#4f46e5',
                'timer' => 3000, 'timerProgressBar' => true, 'showConfirmButton' => false,
            ]);
            $stmt->close();
            header('Location: index.php');
            exit;
        } else {
            $error['db'] = 'Transaksi gagal disimpan: ' . $conn->error;
        }
        $stmt->close();
    }
}

$page_title = 'Tambah Transaksi';
$page_sub   = 'Buat transaksi tiket wisata baru';
require_once '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="../index.php"><i class="fa fa-home"></i> Dashboard</a></li>
    <li class="breadcrumb-item"><a href="index.php">Data Transaksi</a></li>
    <li class="breadcrumb-item active">Tambah Transaksi</li>
  </ol>
</nav>

<div class="page-header">
  <div>
    <h2><i class="fa fa-cash-register me-2" style="color:var(--success)"></i>Tambah Transaksi</h2>
    <p class="text-muted mb-0" style="font-size:.85rem;">Buat transaksi tiket wisata baru</p>
  </div>
  <a href="index.php" class="btn-warning-custom"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<?php if (empty($tiket_list)): ?>
<div class="alert alert-warning rounded-3 d-flex align-items-center gap-3 mb-4">
  <i class="fa fa-exclamation-triangle fa-2x text-warning"></i>
  <div>
    <strong>Tidak ada tiket aktif!</strong><br>
    Tambahkan tiket terlebih dahulu sebelum membuat transaksi.
    <a href="../tiket/tambah.php" class="btn-primary-custom ms-3" style="padding:6px 14px;font-size:.8rem;">
      <i class="fa fa-plus"></i> Tambah Tiket
    </a>
  </div>
</div>
<?php else: ?>

<div class="row g-4">
  <!-- Form Utama -->
  <div class="col-12 col-lg-8">
    <div class="form-card">
      <?php if (!empty($error['db'])): ?>
      <div class="alert alert-danger rounded-3 mb-4">
        <i class="fa fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error['db']) ?>
      </div>
      <?php endif; ?>

      <form id="formTransaksi" method="POST" novalidate>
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
              value="<?= htmlspecialchars($_POST['nama_pembeli'] ?? '') ?>">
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
                value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>">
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
                <?= (($_POST['id_tiket'] ?? 0) == $tid) ? 'selected':'' ?>>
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
              value="<?= htmlspecialchars($_POST['jumlah'] ?? '1') ?>"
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
                value="0">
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
              <option value="Tunai"    <?= (($_POST['metode_bayar'] ?? '') === 'Tunai')    ? 'selected':'' ?>>💵 Tunai</option>
              <option value="Transfer" <?= (($_POST['metode_bayar'] ?? '') === 'Transfer') ? 'selected':'' ?>>🏦 Transfer Bank</option>
              <option value="QRIS"     <?= (($_POST['metode_bayar'] ?? '') === 'QRIS')     ? 'selected':'' ?>>📱 QRIS</option>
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
              <option value="Lunas"   <?= (($_POST['status_bayar'] ?? '') === 'Lunas')   ? 'selected':'' ?>>✅ Lunas</option>
              <option value="Pending" <?= (($_POST['status_bayar'] ?? '') === 'Pending') ? 'selected':'' ?>>⏳ Pending</option>
              <option value="Batal"   <?= (($_POST['status_bayar'] ?? '') === 'Batal')   ? 'selected':'' ?>>❌ Batal</option>
            </select>
            <div class="invalid-feedback" id="errStatus"><?= $error['status'] ?? '' ?></div>
          </div>

          <!-- Buttons -->
          <div class="col-12 d-flex gap-3 pt-2 flex-wrap">
            <button type="submit" class="btn-success-custom" id="btnSimpan">
              <i class="fa fa-save"></i> Simpan Transaksi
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
          <div class="text-center text-muted py-3">
            <i class="fa fa-ticket-alt fa-2x mb-2 d-block opacity-30"></i>
            Pilih tiket untuk melihat detail
          </div>
        </div>
        <hr class="my-3">
        <div class="d-flex justify-content-between align-items-center">
          <span style="font-weight:600;">Total Bayar</span>
          <span id="totalDisplay" style="font-size:1.3rem;font-weight:800;color:var(--success);">Rp 0</span>
        </div>
      </div>
    </div>

    <!-- Panduan -->
    <div class="content-card">
      <div class="content-card-header">
        <h5><i class="fa fa-lightbulb" style="color:var(--warning)"></i> Panduan</h5>
      </div>
      <div class="content-card-body">
        <ul style="font-size:.82rem;color:var(--text-muted);padding-left:1.2rem;margin:0;line-height:2;">
          <li>Hanya tiket berstatus <strong>aktif</strong> yang dapat dipilih</li>
          <li>Total harga dihitung <strong>otomatis</strong></li>
          <li>Jumlah tidak boleh melebihi kuota</li>
          <li>Kode transaksi dibuat otomatis oleh sistem</li>
        </ul>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

<?php
$extra_js = <<<'JS'
<script>
function hitungTotal() {
  const sel   = document.getElementById('id_tiket');
  const jml   = parseInt(document.getElementById('jumlah').value) || 0;
  if (!sel) return;
  const opt   = sel.options[sel.selectedIndex];
  const harga = parseFloat(opt.dataset.harga || 0);
  const kuota = parseInt(opt.dataset.kuota  || 0);
  const nama  = opt.dataset.nama || '';
  const total = harga * jml;

  document.getElementById('totalPreview').value           = total.toLocaleString('id-ID');
  document.getElementById('totalDisplay').textContent     = 'Rp ' + total.toLocaleString('id-ID');

  const info = document.getElementById('infoTiket');
  if (sel.value && nama) {
    info.innerHTML = `
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Tiket</span><br><strong>${nama}</strong></div>
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Harga Satuan</span><br><strong>Rp ${harga.toLocaleString('id-ID')}</strong></div>
      <div class="mb-2"><span class="text-muted" style="font-size:.78rem;">Kuota Tersedia</span><br><strong>${kuota} pax</strong></div>
      <div><span class="text-muted" style="font-size:.78rem;">Jumlah Dipesan</span><br><strong>${jml} pax</strong></div>
    `;
  } else {
    info.innerHTML = '<div class="text-center text-muted py-3"><i class="fa fa-ticket-alt fa-2x mb-2 d-block opacity-30"></i>Pilih tiket untuk melihat detail</div>';
  }
}

document.getElementById('formTransaksi')?.addEventListener('submit', function(e) {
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

  const btn = document.getElementById('btnSimpan');
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menyimpan...';
  btn.disabled = true;
  this.submit();
});

// Init hitung saat load (jika ada POST data)
hitungTotal();
</script>
JS;
require_once '../includes/footer.php';
?>
