<?php $user = getUserData(); ?>
<!-- Karyawan Sidebar -->
<aside class="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-calendar2-event"></i>
        </div>
        <div class="brand-text">
            <h5>E-Agenda</h5>
            <small>Pimpinan Perpustakaan</small>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="menu-header">Menu Utama</li>
        <li class="menu-item">
            <a href="/E-agenda/karyawan/index.php" class="menu-link <?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="/E-agenda/karyawan/agenda.php" class="menu-link <?= ($currentPage ?? '') === 'agenda' ? 'active' : '' ?>">
                <i class="bi bi-calendar-check"></i>
                <span>Agenda Saya</span>
            </a>
        </li>
        <li class="menu-item">
            <a href="/E-agenda/karyawan/jadwal.php" class="menu-link <?= ($currentPage ?? '') === 'jadwal' ? 'active' : '' ?>">
                <i class="bi bi-building"></i>
                <span>Kegiatan Instansi</span>
            </a>
        </li>

        <li class="menu-header">Lainnya</li>
        <li class="menu-item">
            <a href="/E-agenda/auth/logout.php" class="menu-link">
                <i class="bi bi-box-arrow-left"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>


</aside>
