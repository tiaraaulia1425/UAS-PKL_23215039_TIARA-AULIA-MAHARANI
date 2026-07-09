<?php
session_start();

if (isset($_SESSION['id_user']) && isset($_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
            header("Location: /E-agenda/admin/index.php");
            break;
        case 'karyawan':
            header("Location: /E-agenda/karyawan/index.php");
            break;
        case 'pimpinan':
            header("Location: /E-agenda/pimpinan/index.php");
            break;
        default:
            header("Location: /E-agenda/auth/login.php");
    }
} else {
    header("Location: /E-agenda/auth/login.php");
}
exit();
?>
