<?php
require_once '../config/koneksi.php';
if (!isset($_SESSION['user_id'])) { header('Location: ../auth/login.php'); exit; }

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Ambil info transaksi
$info = $conn->prepare("SELECT kode_transaksi FROM transaksi WHERE id_transaksi = ?");
$info->bind_param('i', $id);
$info->execute();
$row = $info->get_result()->fetch_assoc();
$info->close();

if (!$row) {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'error',
        'title' => 'Tidak Ditemukan!',
        'text'  => 'Data transaksi tidak ditemukan.',
        'confirmButtonColor' => '#ef4444',
    ]);
    header('Location: index.php');
    exit;
}

$stmt = $conn->prepare("DELETE FROM transaksi WHERE id_transaksi = ?");
$stmt->bind_param('i', $id);

if ($stmt->execute()) {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'success',
        'title' => 'Transaksi Dihapus!',
        'text'  => 'Transaksi ' . htmlspecialchars($row['kode_transaksi'] ?? '#' . $id) . ' berhasil dihapus.',
        'confirmButtonColor' => '#4f46e5',
        'timer' => 2000, 'timerProgressBar' => true, 'showConfirmButton' => false,
    ]);
} else {
    $_SESSION['swal'] = json_encode([
        'icon'  => 'error',
        'title' => 'Gagal!',
        'text'  => 'Transaksi gagal dihapus: ' . $conn->error,
        'confirmButtonColor' => '#ef4444',
    ]);
}

$stmt->close();
header('Location: index.php');
exit;
