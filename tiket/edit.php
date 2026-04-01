<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("SELECT * FROM tiket WHERE id_tiket = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) { header('Location: index.php'); exit; }
$tiket = $result->fetch_assoc();
$stmt->close();

$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama_tiket'] ?? '');
    $deskripsi = trim($_POST['deskripsi']  ?? '');
    $harga     = trim($_POST['harga']      ?? '');
    $kuota     = trim($_POST['kuota']      ?? '');
    $kategori  = trim($_POST['kategori']   ?? '');
    $status    = trim($_POST['status']     ?? 'aktif');

    // Validasi server-side
    if (empty($nama))                                   $error['nama']     = 'Nama tiket wajib diisi.';
    elseif (strlen($nama) < 3)                          $error['nama']     = 'Nama tiket minimal 3 karakter.';
    if ($harga === '')                                  $error['harga']    = 'Harga wajib diisi.';
    elseif (!is_numeric($harga) || (float)$harga < 0)  $error['harga']    = 'Harga harus berupa angka positif.';
    if ($kuota === '')                                  $error['kuota']    = 'Kuota wajib diisi.';
    elseif (!is_numeric($kuota) || (int)$kuota < 0)    $error['kuota']    = 'Kuota harus berupa angka positif.';
    if (empty($kategori))                               $error['kategori'] = 'Kategori wajib dipilih.';

    if (empty($error)) {
        $harga_f = (float)$harga;
        $kuota_i = (int)$kuota;
        $stmt2 = $conn->prepare("UPDATE tiket SET nama_tiket=?, deskripsi=?, harga=?, kuota=?, kategori=?, status=? WHERE id_tiket=?");
        $stmt2->bind_param('ssdissi', $nama, $deskripsi, $harga_f, $kuota_i, $kategori, $status, $id);

        if ($stmt2->execute()) {
            $_SESSION['swal'] = json_encode([
                'icon'  => 'success',
                'title' => 'Berhasil Diperbarui!',
                'text'  => 'Data tiket "' . htmlspecialchars($nama) . '" berhasil diperbarui.',
                'confirmButtonColor' => '#4f46e5',
                'timer' => 2500, 'timerProgressBar' => true, 'showConfirmButton' => false,
            ]);
            $stmt2->close();
            header('Location: index.php');
            exit;
        } else {
            $error['db'] = 'Gagal memperbarui data: ' . $conn->error;
        }
        $stmt2->close();
    }
    // Merge POST ke $tiket untuk re-display
    $tiket = array_merge($tiket, [
        'nama_tiket' => $nama, 'deskripsi' => $deskripsi,
        'harga'      => $harga, 'kuota'    => $kuota,
        'kategori'   => $kategori, 'status'=> $status,
    ]);
}

$kategoris = ['Alam','Budaya','Kuliner','Hiburan','Olahraga'];
$page_title = 'Edit Tiket';
$page_sub   = 'Edit data tiket wisata';
require_once '../includes/header.php';
?>

<nav aria-label="breadcrumb" class="breadcrumb-custom">
  <ol class="breadcrumb mb-0">
    <li class="breadcrumb-item"><a href="../index.php"><i class="fa fa-home"></i> Dashboard</a></li>
    <li class="breadcrumb-item"><a href="index.php">Data Tiket</a></li>
    <li class="breadcrumb-item active">Edit Tiket</li>
  </ol>
</nav>

<div class="page-header">
  <div>
    <h2><i class="fa fa-edit me-2" style="color:var(--warning)"></i>Edit Tiket</h2>
    <p class="text-muted mb-0" style="font-size:.85rem;">Perbarui data tiket wisata</p>
  </div>
  <a href="index.php" class="btn-warning-custom"><i class="fa fa-arrow-left"></i> Kembali</a>
</div>

<div class="form-card">
  <?php if (!empty($error['db'])): ?>
  <div class="alert alert-danger rounded-3 mb-4">
    <i class="fa fa-exclamation-triangle me-2"></i> <?= htmlspecialchars($error['db']) ?>
  </div>
  <?php endif; ?>

  <form id="formEditTiket" method="POST" novalidate>
    <div class="row g-4">

      <!-- Nama Tiket -->
      <div class="col-12 col-md-6">
        <label class="form-label" for="nama_tiket">
          <i class="fa fa-ticket-alt"></i> Nama Tiket <span class="text-danger">*</span>
        </label>
        <input type="text"
          class="form-control <?= isset($error['nama']) ? 'is-invalid':'' ?>"
          id="nama_tiket" name="nama_tiket"
          value="<?= htmlspecialchars($tiket['nama_tiket']) ?>">
        <div class="invalid-feedback" id="errNama"><?= $error['nama'] ?? '' ?></div>
      </div>

      <!-- Kategori -->
      <div class="col-12 col-md-6">
        <label class="form-label" for="kategori">
          <i class="fa fa-tags"></i> Kategori <span class="text-danger">*</span>
        </label>
        <select class="form-select <?= isset($error['kategori']) ? 'is-invalid':'' ?>"
                id="kategori" name="kategori">
          <option value="">— Pilih Kategori —</option>
          <?php foreach ($kategoris as $kat): ?>
          <option value="<?= $kat ?>" <?= (($tiket['kategori'] ?? '') === $kat) ? 'selected':'' ?>><?= $kat ?></option>
          <?php endforeach; ?>
        </select>
        <div class="invalid-feedback" id="errKategori"><?= $error['kategori'] ?? '' ?></div>
      </div>

      <!-- Harga -->
      <div class="col-12 col-md-6">
        <label class="form-label" for="harga">
          <i class="fa fa-money-bill-wave"></i> Harga (Rp) <span class="text-danger">*</span>
        </label>
        <div class="input-group">
          <span class="input-group-text" style="background:var(--body-bg);font-size:.85rem;">Rp</span>
          <input type="number"
            class="form-control <?= isset($error['harga']) ? 'is-invalid':'' ?>"
            id="harga" name="harga" min="0"
            value="<?= htmlspecialchars($tiket['harga']) ?>">
          <div class="invalid-feedback" id="errHarga"><?= $error['harga'] ?? '' ?></div>
        </div>
      </div>

      <!-- Kuota -->
      <div class="col-12 col-md-6">
        <label class="form-label" for="kuota">
          <i class="fa fa-users"></i> Kuota (Pax) <span class="text-danger">*</span>
        </label>
        <input type="number"
          class="form-control <?= isset($error['kuota']) ? 'is-invalid':'' ?>"
          id="kuota" name="kuota" min="0"
          value="<?= htmlspecialchars($tiket['kuota']) ?>">
        <div class="invalid-feedback" id="errKuota"><?= $error['kuota'] ?? '' ?></div>
      </div>

      <!-- Status -->
      <div class="col-12 col-md-6">
        <label class="form-label" for="status">
          <i class="fa fa-toggle-on"></i> Status
        </label>
        <select class="form-select" id="status" name="status">
          <option value="aktif"    <?= (($tiket['status'] ?? 'aktif') === 'aktif')    ? 'selected':'' ?>>✅ Aktif</option>
          <option value="nonaktif" <?= (($tiket['status'] ?? 'aktif') === 'nonaktif') ? 'selected':'' ?>>❌ Non-aktif</option>
        </select>
      </div>

      <!-- Deskripsi -->
      <div class="col-12">
        <label class="form-label" for="deskripsi">
          <i class="fa fa-align-left"></i> Deskripsi <small class="text-muted fw-normal">(opsional)</small>
        </label>
        <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4"
          ><?= htmlspecialchars($tiket['deskripsi'] ?? '') ?></textarea>
      </div>

      <!-- Buttons -->
      <div class="col-12 d-flex gap-3 pt-2 flex-wrap">
        <button type="submit" class="btn-primary-custom" id="btnUpdate">
          <i class="fa fa-save"></i> Perbarui Tiket
        </button>
        <a href="index.php" class="btn btn-outline-secondary rounded-3 px-4" style="font-size:.875rem;font-weight:600;">
          <i class="fa fa-times me-1"></i> Batal
        </a>
      </div>

    </div>
  </form>
</div>

<?php
$extra_js = <<<'JS'
<script>
document.getElementById('formEditTiket').addEventListener('submit', function(e) {
  e.preventDefault();
  let valid = true;
  const checks = [
    { id: 'nama_tiket', err: 'errNama',     label: 'Nama tiket', minLen: 3 },
    { id: 'kategori',   err: 'errKategori', label: 'Kategori' },
    { id: 'harga',      err: 'errHarga',    label: 'Harga',      isNum: true },
    { id: 'kuota',      err: 'errKuota',    label: 'Kuota',      isNum: true },
  ];

  checks.forEach(f => {
    const el = document.getElementById(f.id);
    const er = document.getElementById(f.err);
    const v  = el.value.trim();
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
    } else if (f.isNum && (isNaN(v) || Number(v) < 0)) {
      el.classList.add('is-invalid');
      er.textContent = f.label + ' harus berupa angka positif.';
      valid = false;
    }
  });

  if (!valid) {
    Swal.fire({
      icon: 'warning',
      title: 'Form Belum Lengkap!',
      text: 'Mohon periksa semua field yang wajib diisi.',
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
</script>
JS;
require_once '../includes/footer.php';
?>
