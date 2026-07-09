<?php
session_start();
require_once __DIR__ . '/../config/database.php';

// Redirect if already logged in
if (isset($_SESSION['id_user'])) {
    switch ($_SESSION['role']) {
        case 'admin': header("Location: /E-agenda/admin/index.php"); break;
        case 'operator': header("Location: /E-agenda/operator/index.php"); break;
        case 'karyawan': header("Location: /E-agenda/karyawan/index.php"); break;
        case 'pimpinan': header("Location: /E-agenda/pimpinan/index.php"); break;
    }
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $conn->real_escape_string(trim($_POST['username'] ?? ''));
    $password = trim($_POST['password'] ?? '');

    if (empty($username) || empty($password)) {
        $error = 'Semua field harus diisi!';
    } else {
        $sql = "SELECT * FROM user WHERE username = '$username'";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            // Support both plain text and hashed passwords
            if ($password === $user['password'] || password_verify($password, $user['password'])) {
                $_SESSION['id_user'] = $user['id_user'];
                $_SESSION['nama'] = $user['nama'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];

                switch ($user['role']) {
                    case 'admin': header("Location: /E-agenda/admin/index.php"); break;
                    case 'operator': header("Location: /E-agenda/operator/index.php"); break;
                    case 'karyawan': header("Location: /E-agenda/karyawan/index.php"); break;
                    case 'pimpinan': header("Location: /E-agenda/pimpinan/index.php"); break;
                }
                exit();
            } else {
                $error = 'Username dan Password Salah';
            }
        } else {
            $error = 'Username dan Password Salah';
        }
    }
}

if (isset($_GET['error']) && $_GET['error'] === 'unauthorized') {
    $error = 'Anda tidak memiliki akses ke halaman tersebut!';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="E-Agenda Pimpinan Perpustakaan - Sistem Manajemen Agenda Kegiatan Perpustakaan">
    <title>Login - E-Agenda Pimpinan Perpustakaan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/E-agenda/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <div class="login-wrapper">
        <!-- Animated Particles -->
        <div class="login-particles">
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
            <div class="login-particle"></div>
        </div>

        <div class="login-card">
            <!-- Logo -->
            <div class="login-logo">
                <div class="logo-icon">
                    <i class="bi bi-calendar2-event"></i>
                </div>
                <h2>E-Agenda</h2>
                <p>Pimpinan Perpustakaan</p>
            </div>

            <!-- Error Alert -->
            <?php if ($error): ?>
                <div class="alert alert-danger login-alert d-flex align-items-center" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Login Form -->
            <form class="login-form" method="POST" action="">
                <div class="form-group">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" 
                               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" id="loginPassword" required>
                        <span class="input-group-text" style="cursor:pointer" onclick="togglePassword()">
                            <i class="bi bi-eye" id="togglePasswordIcon"></i>
                        </span>
                    </div>
                </div>



                <div class="login-extras">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="rememberMe" name="remember">
                        <label class="form-check-label" for="rememberMe">Ingat Saya</label>
                    </div>
                    <a href="#" onclick="alert('Hubungi administrator untuk reset password.'); return false;">Lupa Password?</a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </button>
            </form>

            <div class="text-center mt-4">
                <small style="color: var(--gray-400); font-size: 12px;">
                    &copy; <?= date('Y') ?> E-Agenda Perpustakaan. All Rights Reserved.
                </small>
            </div>
        </div>
    </div>

    <script>
        function togglePassword() {
            const input = document.getElementById('loginPassword');
            const icon = document.getElementById('togglePasswordIcon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('bi-eye', 'bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('bi-eye-slash', 'bi-eye');
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
