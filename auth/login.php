<?php
require_once '../config/koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="description" content="Login - Aplikasi Manajemen Tiket Wisata">
  <title>Login — Tiket Wisata</title>

  <!-- Bootstrap 5.3 -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <!-- Custom CSS -->
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="login-page">
  <div class="login-card">

    <!-- Logo -->
    <div class="login-logo">
      <div class="logo-icon">
        <i class="fa fa-ticket-alt"></i>
      </div>
      <h1>Tiket Wisata</h1>
      <p>Management System — Masuk ke akun Anda</p>
    </div>

    <!-- Form Login -->
    <form id="loginForm" action="proses_login.php" method="POST" novalidate>

      <!-- Username -->
      <div class="mb-4">
        <label class="form-label" for="username">
          <i class="fa fa-user me-1" style="color:var(--primary-light)"></i> Username
        </label>
        <div class="input-group">
          <span class="input-group-text"><i class="fa fa-user"></i></span>
          <input
            type="text"
            class="form-control"
            id="username"
            name="username"
            placeholder="Masukkan username"
            autocomplete="username"
            required
          >
        </div>
        <div class="invalid-feedback d-block text-warning" id="errUsername" style="font-size:.78rem;padding-top:4px;min-height:18px;"></div>
      </div>

      <!-- Password -->
      <div class="mb-4">
        <label class="form-label" for="password">
          <i class="fa fa-lock me-1" style="color:var(--primary-light)"></i> Password
        </label>
        <div class="input-group">
          <span class="input-group-text"><i class="fa fa-lock"></i></span>
          <input
            type="password"
            class="form-control"
            id="password"
            name="password"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          >
          <button class="input-group-text" type="button" id="togglePassword" style="cursor:pointer;">
            <i class="fa fa-eye" id="eyeIcon"></i>
          </button>
        </div>
        <div class="invalid-feedback d-block text-warning" id="errPassword" style="font-size:.78rem;padding-top:4px;min-height:18px;"></div>
      </div>

      <button type="submit" class="btn-login mt-1" id="btnLogin">
        <i class="fa fa-sign-in-alt me-2"></i> Masuk ke Sistem
      </button>

      <p class="text-center mt-4" style="color:rgba(255,255,255,.4);font-size:.78rem;">
        &copy; <?= date('Y') ?> Tiket Wisata &mdash; All rights reserved
      </p>
    </form>
  </div>
</div>

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// Toggle show/hide password
document.getElementById('togglePassword').addEventListener('click', function() {
  const pwd  = document.getElementById('password');
  const icon = document.getElementById('eyeIcon');
  if (pwd.type === 'password') {
    pwd.type = 'text';
    icon.classList.replace('fa-eye', 'fa-eye-slash');
  } else {
    pwd.type = 'password';
    icon.classList.replace('fa-eye-slash', 'fa-eye');
  }
});

// Validasi form sebelum submit
document.getElementById('loginForm').addEventListener('submit', function(e) {
  e.preventDefault();
  let valid = true;

  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value.trim();
  const errU = document.getElementById('errUsername');
  const errP = document.getElementById('errPassword');

  errU.textContent = '';
  errP.textContent = '';

  if (!username) {
    errU.textContent = '⚠ Username tidak boleh kosong.';
    valid = false;
  } else if (username.length < 3) {
    errU.textContent = '⚠ Username minimal 3 karakter.';
    valid = false;
  }

  if (!password) {
    errP.textContent = '⚠ Password tidak boleh kosong.';
    valid = false;
  } else if (password.length < 6) {
    errP.textContent = '⚠ Password minimal 6 karakter.';
    valid = false;
  }

  if (!valid) return;

  // Tampilkan loading
  const btn = document.getElementById('btnLogin');
  btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Memproses...';
  btn.disabled = true;

  this.submit();
});

// Tampilkan error dari server (session)
<?php if ($error): ?>
Swal.fire({
  icon: 'error',
  title: 'Login Gagal!',
  text: <?= json_encode($error) ?>,
  confirmButtonColor: '#4f46e5',
  confirmButtonText: 'Coba Lagi',
  customClass: { popup: 'rounded-3' }
});
<?php endif; ?>
</script>

</body>
</html>