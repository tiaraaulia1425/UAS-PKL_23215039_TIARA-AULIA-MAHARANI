<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['id_user']);
}

function checkRole($requiredRole) {
    if (!isLoggedIn()) {
        header("Location: /E-agenda/auth/login.php");
        exit();
    }
    if ($_SESSION['role'] !== $requiredRole) {
        header("Location: /E-agenda/auth/login.php?error=unauthorized");
        exit();
    }
}

function checkMultipleRoles($roles) {
    if (!isLoggedIn()) {
        header("Location: /E-agenda/auth/login.php");
        exit();
    }
    if (!in_array($_SESSION['role'], $roles)) {
        header("Location: /E-agenda/auth/login.php?error=unauthorized");
        exit();
    }
}

function getUserData() {
    return [
        'id_user' => $_SESSION['id_user'] ?? '',
        'nama' => $_SESSION['nama'] ?? '',
        'username' => $_SESSION['username'] ?? '',
        'role' => $_SESSION['role'] ?? '',
    ];
}
?>
