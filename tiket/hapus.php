<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Cek apakah ada transaksi terkait
$cek = $conn->prepare("SELECT COUNT(*) AS c FROM transaksi WHERE id_tiket = ?");
$cek->bind_param('i', $id);
$cek->execute();
$jml = $cek->get_result()->fetch_assoc()['c'];
$cek->close();

if ($jml > 0) {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'error',
        'title' => 'Tidak Dapat Dihapus!',
        'text'  => 'Tiket ini memiliki ' . $jml . ' transaksi terkait. Hapus transaksi terlebih dahulu.',
        'confirmButtonColor' => '#ef4444',
    ]);
    header('Location: index.php');
    exit;
}

// Ambil nama tiket
$info = $conn->prepare("SELECT nama_tiket FROM tiket WHERE id_tiket = ?");
$info->bind_param('i', $id);
$info->execute();
$row = $info->get_result()->fetch_assoc();
$info->close();

if (!$row) { header('Location: index.php'); exit; }

$stmt = $conn->prepare("DELETE FROM tiket WHERE id_tiket = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'success',
        'title' => 'Berhasil Dihapus!',
        'text'  => 'Tiket "' . htmlspecialchars($row['nama_tiket']) . '" telah dihapus.',
        'confirmButtonColor' => '#4f46e5',
        'timer' => 2000, 'timerProgressBar' => true, 'showConfirmButton' => false,
    ]);
} else {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'error',
        'title' => 'Gagal!',
        'text'  => 'Tiket gagal dihapus. ' . $conn->error,
        'confirmButtonColor' => '#ef4444',
    ]);
}

$stmt->close();
header('Location: index.php');
exit;
