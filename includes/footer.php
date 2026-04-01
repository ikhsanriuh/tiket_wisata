  </div><!-- end .page-content -->
</div><!-- end .main-content -->
</div><!-- end .wrapper -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap 5.3 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables -->
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
// ---- Sidebar toggle (mobile) ----
function toggleSidebar() {
  const sidebar = document.getElementById('sidebar');
  const overlay = document.getElementById('sidebarOverlay');
  sidebar.classList.toggle('show');
  overlay.classList.toggle('show');
}

// ---- Konfirmasi Logout ----
document.getElementById('btnLogout')?.addEventListener('click', function(e) {
  e.preventDefault();
  const href = this.href;
  Swal.fire({
    title: 'Konfirmasi Logout',
    text: 'Apakah Anda yakin ingin keluar dari sistem?',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#6b7280',
    confirmButtonText: '<i class="fa fa-sign-out-alt me-1"></i> Ya, Logout',
    cancelButtonText: '<i class="fa fa-times me-1"></i> Batal',
    reverseButtons: true,
    customClass: { popup: 'rounded-3' }
  }).then((result) => {
    if (result.isConfirmed) {
      window.location.href = href;
    }
  });
});

// ---- SweetAlert dari session flash ----
<?php if (!empty($_SESSION['swal'])): ?>
Swal.fire(<?= $_SESSION['swal'] ?>);
<?php unset($_SESSION['swal']); endif; ?>
</script>

<?php if (isset($extra_js)) echo $extra_js; ?>
</body>
</html>
