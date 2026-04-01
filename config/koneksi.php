<?php
// Mulai session hanya jika belum dimulai
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host    = 'localhost';
$db      = 'tiket_wisata';
$user    = 'root';
$pass    = '';
$charset = 'utf8mb4';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die(json_encode(['error' => true, 'message' => 'Koneksi database gagal: ' . $conn->connect_error]));
}

$conn->set_charset($charset);
?>