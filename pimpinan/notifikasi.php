<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('pimpinan');

$currentPage = 'notifikasi';
$pageTitle = 'Notifikasi Sistem';

$userSession = getUserData();
$id_user = $userSession['id_user'];
$role = $userSession['role'];

// Where clause: specific to this user or global
$notifWhere = "(id_user IS NULL OR id_user = $id_user)";

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read') {
        $id_notif = (int)$_POST['id_notifikasi'];
        $conn->query("UPDATE notifikasi SET is_read=1 WHERE id_notifikasi=$id_notif AND $notifWhere");
        header("Location: /E-agenda/pimpinan/notifikasi.php");
        exit();
    } elseif ($action === 'mark_all_read') {
        $conn->query("UPDATE notifikasi SET is_read=1 WHERE is_read=0 AND $notifWhere");
        header("Location: /E-agenda/pimpinan/notifikasi.php");
        exit();
    } elseif ($action === 'view_and_redirect') {
        // Mark as read, then redirect to appropriate page
        $id_notif = (int)$_POST['id_notifikasi'];
        $tipe = $_POST['tipe'] ?? '';
        $conn->query("UPDATE notifikasi SET is_read=1 WHERE id_notifikasi=$id_notif AND $notifWhere");
        // Redirect based on tipe
        if ($tipe === 'agenda') {
            header("Location: /E-agenda/pimpinan/agenda.php");
        } elseif ($tipe === 'jadwal') {
            header("Location: /E-agenda/pimpinan/jadwal.php");
        } else {
            header("Location: /E-agenda/pimpinan/notifikasi.php");
        }
        exit();
    }
}

// Filter
$filter = $_GET['filter'] ?? 'all';
$filterQuery = "";
if ($filter === 'unread') {
    $filterQuery = "AND is_read=0";
} elseif ($filter === 'read') {
    $filterQuery = "AND is_read=1";
}

$notifikasis = $conn->query("SELECT * FROM notifikasi WHERE $notifWhere $filterQuery ORDER BY created_at DESC LIMIT 50");

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_pimpinan.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Notifikasi</h1>
            <form method="POST">
                <input type="hidden" name="action" value="mark_all_read">
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-check-all me-2"></i>Tandai Semua Dibaca
                </button>
            </form>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-body py-2">
                <ul class="nav nav-pills">
                    <li class="nav-item">
                        <a class="nav-link <?= $filter === 'all' ? 'active' : '' ?>" href="?filter=all">Semua</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $filter === 'unread' ? 'active' : '' ?>" href="?filter=unread">Belum Dibaca</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $filter === 'read' ? 'active' : '' ?>" href="?filter=read">Sudah Dibaca</a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="list-group shadow-sm">
                    <?php if($notifikasis && $notifikasis->num_rows > 0): ?>
                        <?php while($notif = $notifikasis->fetch_assoc()): 
                            $icon = 'bi-info-circle text-primary';
                            if ($notif['tipe'] == 'agenda') $icon = 'bi-calendar-check text-success';
                            if ($notif['tipe'] == 'jadwal') $icon = 'bi-building text-info';
                        ?>
                        <div class="list-group-item list-group-item-action p-4 <?= $notif['is_read'] ? 'bg-light' : '' ?>">
                            <div class="d-flex w-100 justify-content-between align-items-start">
                                <div class="d-flex">
                                    <div class="fs-3 me-3">
                                        <i class="bi <?= $icon ?>"></i>
                                    </div>
                                    <div>
                                        <h5 class="mb-1 <?= $notif['is_read'] ? 'text-muted' : 'fw-bold' ?>">
                                            <?= htmlspecialchars($notif['judul']) ?>
                                            <?php if(!$notif['is_read']): ?>
                                                <span class="badge bg-danger ms-2" style="font-size:10px;">Baru</span>
                                            <?php endif; ?>
                                        </h5>
                                        <p class="mb-1 <?= $notif['is_read'] ? 'text-muted' : '' ?>"><?= htmlspecialchars($notif['pesan']) ?></p>
                                        <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('d M Y H:i', strtotime($notif['created_at'])) ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <?php if(!$notif['is_read']): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="mark_read">
                                        <input type="hidden" name="id_notifikasi" value="<?= $notif['id_notifikasi'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border" title="Tandai Dibaca"><i class="bi bi-check2"></i></button>
                                    </form>
                                    <?php endif; ?>
                                    <!-- Tombol Lihat: tandai dibaca dan arahkan ke halaman yang sesuai -->
                                    <form method="POST" class="d-inline ms-1">
                                        <input type="hidden" name="action" value="view_and_redirect">
                                        <input type="hidden" name="id_notifikasi" value="<?= $notif['id_notifikasi'] ?>">
                                        <input type="hidden" name="tipe" value="<?= htmlspecialchars($notif['tipe']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Lihat</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="list-group-item p-5 text-center text-muted">
                            <i class="bi bi-bell-slash fs-1 d-block mb-3"></i>
                            <h5>Tidak ada notifikasi</h5>
                            <p>Anda belum memiliki notifikasi untuk ditampilkan.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
