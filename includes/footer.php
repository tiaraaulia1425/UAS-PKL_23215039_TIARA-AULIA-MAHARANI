    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/E-agenda/assets/js/script.js"></script>
    <?php if (isset($extraJS)): ?>
        <?= $extraJS ?>
    <?php endif; ?>

    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success'])): ?>
    <script>
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: '<?= addslashes($_SESSION['success']) ?>',
            timer: 2500,
            showConfirmButton: false,
            customClass: { popup: 'rounded-4' }
        });
    </script>
    <?php unset($_SESSION['success']); endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Gagal!',
            text: '<?= addslashes($_SESSION['error']) ?>',
            customClass: { popup: 'rounded-4' }
        });
    </script>
    <?php unset($_SESSION['error']); endif; ?>
</body>
</html>
