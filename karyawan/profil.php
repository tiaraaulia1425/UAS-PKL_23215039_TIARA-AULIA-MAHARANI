<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('karyawan');

$currentPage = 'profil';
$pageTitle = 'Profil & Pengaturan';

$userSession = getUserData();
$id_user = $userSession['id_user'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'update_profile') {
        $nama = $conn->real_escape_string(trim($_POST['nama']));
        $email = $conn->real_escape_string(trim($_POST['email']));
        
        $fotoUpdate = "";
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $tmp_name = $_FILES['foto']['tmp_name'];
            $name = basename($_FILES['foto']['name']);
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $newName = "profil_" . $id_user . "_" . time() . "." . $ext;
                $target = __DIR__ . '/../uploads/' . $newName;
                if (move_uploaded_file($tmp_name, $target)) {
                    $fotoUpdate = ", foto='$newName'";
                }
            }
        }
        
        $sql = "UPDATE user SET nama='$nama', email='$email' $fotoUpdate WHERE id_user=$id_user";
        if ($conn->query($sql)) {
            $_SESSION['nama'] = $nama; // update session
            $_SESSION['success'] = "Profil berhasil diperbarui.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui profil: " . $conn->error;
        }
        header("Location: /E-agenda/karyawan/profil.php");
        exit();
        
    } elseif ($action === 'update_password') {
        $old_pass = $_POST['old_password'];
        $new_pass = $_POST['new_password'];
        $confirm_pass = $_POST['confirm_password'];
        
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])[A-Za-z\d\W_]{8,}$/';
        if (!preg_match($pattern, $new_pass)) {
            $_SESSION['error'] = "Password wajib memiliki minimal 8 karakter, 1 huruf besar, 1 huruf kecil, 1 angka, dan 1 simbol.";
        } else if ($new_pass !== $confirm_pass) {
            $_SESSION['error'] = "Konfirmasi password baru tidak cocok.";
        } else {
            // Check old password
            $res = $conn->query("SELECT password FROM user WHERE id_user=$id_user");
            $userDb = $res->fetch_assoc();
            
            if ($old_pass === $userDb['password'] || password_verify($old_pass, $userDb['password'])) {
                // For better security in new implementations use password_hash
                $newHash = password_hash($new_pass, PASSWORD_DEFAULT);
                $sql = "UPDATE user SET password='$newHash' WHERE id_user=$id_user";
                if ($conn->query($sql)) {
                    $_SESSION['success'] = "Password berhasil diubah.";
                } else {
                    $_SESSION['error'] = "Gagal mengubah password.";
                }
            } else {
                $_SESSION['error'] = "Password lama salah.";
            }
        }
        header("Location: /E-agenda/karyawan/profil.php");
        exit();
    }
}

// Fetch Latest User Data
$res = $conn->query("SELECT * FROM user WHERE id_user=$id_user");
$userProfile = $res->fetch_assoc();

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_karyawan.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <h1 class="h3 mb-4">Profil & Pengaturan</h1>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card shadow-sm border-0 text-center">
                    <div class="card-body py-5">
                        <div class="position-relative d-inline-block mb-3">
                            <?php if(!empty($userProfile['foto']) && file_exists(__DIR__ . '/../uploads/' . $userProfile['foto'])): ?>
                                <img src="/E-agenda/uploads/<?= $userProfile['foto'] ?>" class="rounded-circle img-thumbnail" style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto" style="width: 150px; height: 150px; font-size: 64px;">
                                    <?= strtoupper(substr($userProfile['nama'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        <h4 class="mb-1"><?= htmlspecialchars($userProfile['nama']) ?></h4>
                        <p class="text-muted mb-3">@<?= htmlspecialchars($userProfile['username']) ?></p>
                        <span class="badge bg-success px-3 py-2 text-uppercase"><?= $userProfile['role'] ?></span>
                    </div>
                </div>
            </div>
            
            <div class="col-md-8">
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Informasi Profil</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($userProfile['nama']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($userProfile['email'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Username (Tidak dapat diubah)</label>
                                <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($userProfile['username']) ?>" readonly>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Foto Profil Baru (Opsional)</label>
                                <input type="file" name="foto" class="form-control" accept="image/png, image/jpeg">
                            </div>
                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm border-0">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0">Ganti Password</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <input type="hidden" name="action" value="update_password">
                            <div class="mb-3">
                                <label class="form-label">Password Lama</label>
                                <input type="password" name="old_password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password Baru</label>
                                <input type="password" name="new_password" class="form-control" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Konfirmasi Password Baru</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                            <button type="submit" class="btn btn-danger">Ubah Password</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

