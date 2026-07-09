<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('admin');

$currentPage = 'user';
$pageTitle = 'Manajemen User';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $id_pegawai = (int)$_POST['id_pegawai'];
        $username = $conn->real_escape_string(trim($_POST['username']));
        $raw_password = trim($_POST['password']);
        
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])[A-Za-z\d\W_]{8,}$/';
        if (!preg_match($pattern, $raw_password)) {
            $_SESSION['error'] = "Password wajib memiliki minimal 8 karakter, 1 huruf besar, 1 huruf kecil, 1 angka, dan 1 simbol.";
            header("Location: user.php");
            exit();
        }
        
        $password = password_hash($raw_password, PASSWORD_DEFAULT);
        
        // Cek username unik
        $cek = $conn->query("SELECT id_user FROM user WHERE username='$username'");
        if ($cek->num_rows > 0) {
            $_SESSION['error'] = "Username sudah digunakan!";
        } else {
            // Get data dari pegawai
            $cekPeg = $conn->query("SELECT nama_pegawai, role_pegawai, status_pegawai FROM pegawai WHERE id_pegawai=$id_pegawai");
            if ($cekPeg->num_rows > 0) {
                $pegRow = $cekPeg->fetch_assoc();
                $nama = $conn->real_escape_string($pegRow['nama_pegawai']);
                $role = $conn->real_escape_string($pegRow['role_pegawai']);
                $status_pegawai = $conn->real_escape_string($pegRow['status_pegawai']);
                
                // Cek relasi: satu pegawai hanya boleh memiliki satu akun
                $cekRelasi = $conn->query("SELECT id_user FROM user WHERE id_pegawai=$id_pegawai");
                if ($cekRelasi->num_rows > 0) {
                    $_SESSION['error'] = "Pegawai sudah memiliki akun.";
                } else {
                    $sql = "INSERT INTO user (nama, username, password, role, status_pegawai, id_pegawai) VALUES ('$nama', '$username', '$password', '$role', '$status_pegawai', $id_pegawai)";
                    if ($conn->query($sql)) {
                        $_SESSION['success'] = "User berhasil ditambahkan.";
                    } else {
                        $_SESSION['error'] = "Gagal menambahkan user: " . $conn->error;
                    }
                }
            } else {
                $_SESSION['error'] = "Data Pegawai tidak valid.";
            }
        }
        header("Location: user.php");
        exit();
        
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id_user'];
        $nama = $conn->real_escape_string(trim($_POST['nama']));
        $username = $conn->real_escape_string(trim($_POST['username']));
        $role = $conn->real_escape_string(trim($_POST['role']));
        $status_pegawai = $conn->real_escape_string(trim($_POST['status_pegawai']));
        
        // Cek username unik (kecuali milik sendiri)
        $cek = $conn->query("SELECT id_user FROM user WHERE username='$username' AND id_user != $id");
        if ($cek->num_rows > 0) {
            $_SESSION['error'] = "Username sudah digunakan oleh user lain!";
        } else {
            $sql = "UPDATE user SET nama='$nama', username='$username', role='$role', status_pegawai='$status_pegawai' WHERE id_user=$id";
            if ($conn->query($sql)) {
                $_SESSION['success'] = "Data user berhasil diperbarui.";
            } else {
                $_SESSION['error'] = "Gagal memperbarui user: " . $conn->error;
            }
        }
        header("Location: user.php");
        exit();
        
    } elseif ($action === 'reset_password') {
        $id = (int)$_POST['id_user'];
        $raw_password = trim($_POST['new_password']);
        
        $pattern = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_])[A-Za-z\d\W_]{8,}$/';
        if (!preg_match($pattern, $raw_password)) {
            $_SESSION['error'] = "Password wajib memiliki minimal 8 karakter, 1 huruf besar, 1 huruf kecil, 1 angka, dan 1 simbol.";
            header("Location: user.php");
            exit();
        }
        
        $new_pass = password_hash($raw_password, PASSWORD_DEFAULT);
        
        $sql = "UPDATE user SET password='$new_pass' WHERE id_user=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Password berhasil di-reset.";
        } else {
            $_SESSION['error'] = "Gagal me-reset password: " . $conn->error;
        }
        header("Location: user.php");
        exit();
        
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id_user'];
        
        // Mencegah admin menghapus akunnya sendiri jika dia yang sedang login
        $userSession = getUserData();
        if ($id == $userSession['id_user']) {
            $_SESSION['error'] = "Anda tidak dapat menghapus akun Anda sendiri!";
        } else {
            $sql = "DELETE FROM user WHERE id_user=$id";
            if ($conn->query($sql)) {
                $_SESSION['success'] = "User berhasil dihapus.";
            } else {
                $_SESSION['error'] = "Gagal menghapus user: " . $conn->error;
            }
        }
        header("Location: user.php");
        exit();
    }
}

// Fetch Users
$sql = "SELECT * FROM user ORDER BY id_user DESC";
$users = $conn->query($sql);

// Fetch Pegawai yang belum memiliki akun
$sqlPegawai = "SELECT id_pegawai, nama_pegawai, role_pegawai FROM pegawai WHERE id_pegawai NOT IN (SELECT id_pegawai FROM user WHERE id_pegawai IS NOT NULL) ORDER BY nama_pegawai ASC";
$pegawaiList = $conn->query($sqlPegawai);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Manajemen User</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="bi bi-person-plus me-2"></i>Tambah User
            </button>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4">No</th>
                                <th>Nama Lengkap</th>
                                <th>Nama</th>
                                <th>Role</th>
                                <th>Status Pegawai</th>
                                <th class="text-end px-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($users && $users->num_rows > 0): ?>
                                <?php $no=1; while($row = $users->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4"><?= $no++ ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width:35px;height:35px;">
                                                <?= strtoupper(substr($row['nama'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($row['nama']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['username']) ?></td>
                                    <td>
                                        <?php if($row['role'] == 'admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                        <?php elseif($row['role'] == 'operator'): ?>
                                            <span class="badge bg-primary">Operator</span>
                                        <?php elseif($row['role'] == 'pimpinan'): ?>
                                            <span class="badge bg-success">Pimpinan</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Karyawan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php
                                            $statusBadge = 'bg-secondary';
                                            if ($row['status_pegawai'] == 'Aktif') $statusBadge = 'bg-success';
                                            elseif ($row['status_pegawai'] == 'Cuti') $statusBadge = 'bg-warning text-dark';
                                            elseif ($row['status_pegawai'] == 'Mutasi') $statusBadge = 'bg-info text-dark';
                                            elseif ($row['status_pegawai'] == 'Pensiun' || $row['status_pegawai'] == 'Tidak Aktif') $statusBadge = 'bg-danger';
                                        ?>
                                        <span class="badge <?= $statusBadge ?>"><?= htmlspecialchars($row['status_pegawai']) ?></span>
                                    </td>
                                    <td class="text-end px-4">
                                        <button class="btn btn-sm btn-secondary text-white" title="Reset Password" data-bs-toggle="modal" data-bs-target="#resetModal<?= $row['id_user'] ?>">
                                            <i class="bi bi-key"></i>
                                        </button>
                                        <button class="btn btn-sm btn-warning text-white" title="Edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_user'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button class="btn btn-sm btn-danger" title="Hapus" onclick="confirmDeleteUser(<?= $row['id_user'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                        <!-- Form Hapus -->
                                        <form id="deleteForm<?= $row['id_user'] ?>" method="POST" action="" class="d-none">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_user" value="<?= $row['id_user'] ?>">
                                        </form>

                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editModal<?= $row['id_user'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header border-0">
                                                        <h5 class="modal-title">Edit User</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="edit">
                                                            <input type="hidden" name="id_user" value="<?= $row['id_user'] ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Nama Lengkap</label>
                                                                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Username</label>
                                                                <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($row['username']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Role</label>
                                                                <select name="role" class="form-select" required>
                                                                    <option value="admin" <?= $row['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                                                    <option value="operator" <?= $row['role'] == 'operator' ? 'selected' : '' ?>>Operator</option>
                                                                    <option value="karyawan" <?= $row['role'] == 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                                                                    <option value="pimpinan" <?= $row['role'] == 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Status Pegawai</label>
                                                                <select name="status_pegawai" class="form-select">
                                                                    <option value="Aktif" <?= $row['status_pegawai'] == 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                                                                    <option value="Cuti" <?= $row['status_pegawai'] == 'Cuti' ? 'selected' : '' ?>>Cuti</option>
                                                                    <option value="Mutasi" <?= $row['status_pegawai'] == 'Mutasi' ? 'selected' : '' ?>>Mutasi</option>
                                                                    <option value="Pensiun" <?= $row['status_pegawai'] == 'Pensiun' ? 'selected' : '' ?>>Pensiun</option>
                                                                    <option value="Tidak Aktif" <?= $row['status_pegawai'] == 'Tidak Aktif' ? 'selected' : '' ?>>Tidak Aktif</option>
                                                                </select>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Reset Password Modal -->
                                        <div class="modal fade" id="resetModal<?= $row['id_user'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header border-0">
                                                        <h5 class="modal-title">Reset Password</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="reset_password">
                                                            <input type="hidden" name="id_user" value="<?= $row['id_user'] ?>">
                                                            <p>Mereset password untuk akun: <strong><?= htmlspecialchars($row['username']) ?></strong></p>
                                                            <div class="mb-3">
                                                                <label class="form-label">Password Baru</label>
                                                                <div class="input-group">
                                                                    <input type="password" name="new_password" id="resetPassField<?= $row['id_user'] ?>" class="form-control" required>
                                                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('resetPassField<?= $row['id_user'] ?>', 'resetPassEye<?= $row['id_user'] ?>')" tabindex="-1">
                                                                        <i class="bi bi-eye" id="resetPassEye<?= $row['id_user'] ?>"></i>
                                                                    </button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer border-0">
                                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                            <button type="submit" class="btn btn-danger">Reset Password</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Belum ada data user.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Tambah User Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Pilih Pegawai</label>
                        <select name="id_pegawai" id="selectPegawai" class="form-select" required onchange="autoFillPegawai()">
                            <option value="">-- Pilih Pegawai --</option>
                            <?php if ($pegawaiList && $pegawaiList->num_rows > 0): ?>
                                <?php while($p = $pegawaiList->fetch_assoc()): ?>
                                    <option value="<?= $p['id_pegawai'] ?>" data-nama="<?= htmlspecialchars($p['nama_pegawai']) ?>" data-role="<?= htmlspecialchars($p['role_pegawai']) ?>">
                                        <?= htmlspecialchars($p['nama_pegawai']) ?> (<?= ucfirst(htmlspecialchars($p['role_pegawai'])) ?>)
                                    </option>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" id="autoNama" class="form-control" readonly placeholder="Otomatis terisi...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" id="autoRole" class="form-control" readonly placeholder="Otomatis terisi...">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <input type="password" name="password" id="addPasswordField" class="form-control" required>
                            <button type="button" class="btn btn-outline-secondary" onclick="togglePassword('addPasswordField', 'addPasswordEye')" tabindex="-1">
                                <i class="bi bi-eye" id="addPasswordEye"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function togglePassword(fieldId, eyeId) {
    var field = document.getElementById(fieldId);
    var eye = document.getElementById(eyeId);
    if (!field || !eye) return;
    if (field.type === 'password') {
        field.type = 'text';
        eye.className = 'bi bi-eye-slash';
    } else {
        field.type = 'password';
        eye.className = 'bi bi-eye';
    }
}

function autoFillPegawai() {
    var select = document.getElementById('selectPegawai');
    var selectedOption = select.options[select.selectedIndex];
    
    if (selectedOption.value !== "") {
        document.getElementById('autoNama').value = selectedOption.getAttribute('data-nama');
        var role = selectedOption.getAttribute('data-role');
        document.getElementById('autoRole').value = role.charAt(0).toUpperCase() + role.slice(1);
    } else {
        document.getElementById('autoNama').value = "";
        document.getElementById('autoRole').value = "";
    }
}

function confirmDeleteUser(id) {
    Swal.fire({
        title: 'Hapus User?',
        text: "Akun user yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
        customClass: { popup: 'rounded-4' }
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('deleteForm' + id).submit();
        }
    })
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
