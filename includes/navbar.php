<?php $user = getUserData(); ?>
<!-- Top Navbar -->
<nav class="main-navbar">
    <div class="navbar-left">
        <button class="btn-toggle-sidebar" onclick="toggleSidebar()">
            <i class="bi bi-list"></i>
        </button>
        <div class="navbar-title">
            <h4><?= $pageTitle ?? 'Dashboard' ?></h4>
            <p><?= $pageSubtitle ?? date('l, d F Y') ?></p>
        </div>
    </div>
    <div class="navbar-right">
        <?php
        $unreadCount = 0;
        if (isset($conn)) {
            $userSession = getUserData();
            $id_u = $userSession['id_user'] ?? 0;
            $res = $conn->query("SELECT COUNT(*) as cnt FROM notifikasi WHERE is_read=0 AND (id_user IS NULL OR id_user=$id_u)");
            if ($res) {
                $unreadCount = $res->fetch_assoc()['cnt'];
            }
        }
        ?>
        <a href="/E-agenda/<?= $user['role'] ?>/notifikasi.php" class="nav-icon text-dark text-decoration-none position-relative" id="notifBellLink" data-bs-toggle="tooltip" title="Notifikasi">
            <i class="bi bi-bell"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifBadge" style="font-size:0.6rem; <?= $unreadCount > 0 ? '' : 'display:none;' ?>">
                <?= $unreadCount > 99 ? '99+' : $unreadCount ?>
            </span>
        </a>

        <div class="dropdown">
            <div class="navbar-profile" data-bs-toggle="dropdown">
                <div class="profile-avatar">
                    <?= strtoupper(substr($user['nama'], 0, 1)) ?>
                </div>
                <div class="profile-info d-none d-md-block">
                    <h6><?= htmlspecialchars($user['nama']) ?></h6>
                    <small><?= ucfirst(htmlspecialchars($user['role'])) ?></small>
                </div>
                <i class="bi bi-chevron-down ms-1" style="font-size:12px; color:var(--gray-400)"></i>
            </div>
            <ul class="dropdown-menu dropdown-menu-end rounded-3 shadow-lg border-0 mt-2">
                <li>
                    <a class="dropdown-item py-2 px-3" href="/E-agenda/<?= $user['role'] ?>/profil.php">
                        <i class="bi bi-person me-2"></i>Profil Saya
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item py-2 px-3 text-danger" href="/E-agenda/auth/logout.php">
                        <i class="bi bi-box-arrow-left me-2"></i>Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<script>
(function() {
    var lastCount = <?= (int)$unreadCount ?>;

    function checkNotifications() {
        fetch('/E-agenda/api/notifikasi_count.php', { credentials: 'same-origin' })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var badge = document.getElementById('notifBadge');
                if (!badge) return;
                var count = data.count || 0;
                if (count > 0) {
                    badge.style.display = '';
                    badge.textContent = count > 99 ? '99+' : count;
                } else {
                    badge.style.display = 'none';
                    badge.textContent = '0';
                }
                lastCount = count;
            })
            .catch(function() {});
    }

    // Poll every 5 seconds
    setInterval(checkNotifications, 5000);
})();
</script>
