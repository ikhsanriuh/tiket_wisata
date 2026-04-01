<?php
require_once '../config/koneksi.php';

// Hapus semua session
$_SESSION = [];
session_destroy();

// Redirect ke halaman login
header('Location: login.php');
exit;