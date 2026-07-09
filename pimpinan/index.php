<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('pimpinan');

$currentPage = 'dashboard';
$pageTitle = 'Dashboard Pimpinan';

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_pimpinan.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <h1 class="mb-4">Dashboard Pimpinan</h1>
        <div class="row">
            <div class="col-md-12">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h5>Selamat datang, <?= htmlspecialchars(getUserData()['nama']) ?>!</h5>
                        <p class="text-muted">Ini adalah halaman dashboard untuk role Pimpinan. Di sini Anda dapat memantau laporan, menyetujui agenda, dan melihat jadwal kegiatan.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
