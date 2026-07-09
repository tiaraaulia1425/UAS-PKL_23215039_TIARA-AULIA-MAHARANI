<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

// Must be logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['count' => 0, 'notifications' => []]);
    exit();
}

$userSession = getUserData();
$id_user = (int)($userSession['id_user'] ?? 0);

$notifWhere = "(id_user IS NULL OR id_user = $id_user)";

// Get unread count
$res = $conn->query("SELECT COUNT(*) as cnt FROM notifikasi WHERE is_read=0 AND $notifWhere");
$count = 0;
if ($res) {
    $count = (int)$res->fetch_assoc()['cnt'];
}

// Get latest 10 notifications
$notifs = [];
$res2 = $conn->query("SELECT id_notifikasi, judul, pesan, tipe, link, is_read, created_at FROM notifikasi WHERE $notifWhere ORDER BY created_at DESC LIMIT 10");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $notifs[] = $row;
    }
}

header('Content-Type: application/json');
echo json_encode(['count' => $count, 'notifications' => $notifs]);
