<?php
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = trim($_POST['password'] ?? '');

// Validasi server-side
if (empty($username) || empty($password)) {
    $_SESSION['login_error'] = 'Username dan password wajib diisi.';
    header('Location: login.php');
    exit;
}

// Cari user di database
$stmt = $conn->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['login_error'] = 'Username tidak ditemukan. Periksa kembali username Anda.';
    header('Location: login.php');
    exit;
}

$user = $result->fetch_assoc();

// Verifikasi password (mendukung bcrypt dan MD5 lama)
$passwordValid = false;
if (password_verify($password, $user['password'])) {
    $passwordValid = true;
} elseif ($user['password'] === md5($password)) {
    // Upgrade MD5 ke bcrypt
    $passwordValid = true;
    $newHash = password_hash($password, PASSWORD_BCRYPT);
    $upd = $conn->prepare("UPDATE users SET password = ? WHERE id_user = ?");
    $upd->bind_param('si', $newHash, $user['id_user']);
    $upd->execute();
    $upd->close();
    $user['password'] = $newHash;
}

if (!$passwordValid) {
    $_SESSION['login_error'] = 'Password salah. Periksa kembali password Anda.';
    header('Location: login.php');
    exit;
}

// Simpan session
$_SESSION['user_id']  = $user['id_user'];
$_SESSION['nama']     = $user['nama']     ?? $user['username'];
$_SESSION['username'] = $user['username'];
$_SESSION['role']     = $user['role']     ?? 'admin';

// Flash SweetAlert sukses
$_SESSION['swal'] = json_encode([
    'icon'              => 'success',
    'title'             => 'Login Berhasil!',
    'text'              => 'Selamat datang, ' . htmlspecialchars($_SESSION['nama']) . '!',
    'confirmButtonColor'=> '#4f46e5',
    'timer'             => 2000,
    'timerProgressBar'  => true,
    'showConfirmButton' => false,
]);

$stmt->close();
$conn->close();

header('Location: ../index.php');
exit;