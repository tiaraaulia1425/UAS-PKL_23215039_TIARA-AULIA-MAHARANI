<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('admin');

$currentPage = 'pegawai';
$pageTitle = 'Data Pegawai';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add') {
        $nip = $conn->real_escape_string(trim($_POST['nip']));
        $nama = $conn->real_escape_string(trim($_POST['nama_pegawai']));
        $jabatan = $conn->real_escape_string(trim($_POST['jabatan']));
        $nohp = $conn->real_escape_string(trim($_POST['no_hp']));
        $email = $conn->real_escape_string(trim($_POST['email']));
        $role_pegawai = $conn->real_escape_string(trim($_POST['role_pegawai']));
        
        $sql = "INSERT INTO pegawai (nip, nama_pegawai, jabatan, role_pegawai, no_hp, email) VALUES ('$nip', '$nama', '$jabatan', '$role_pegawai', '$nohp', '$email')";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Data pegawai berhasil ditambahkan.";
        } else {
            $_SESSION['error'] = "Gagal menambah pegawai: " . $conn->error;
        }
        header("Location: pegawai.php");
        exit();
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id_pegawai'];
        $nip = $conn->real_escape_string(trim($_POST['nip']));
        $nama = $conn->real_escape_string(trim($_POST['nama_pegawai']));
        $jabatan = $conn->real_escape_string(trim($_POST['jabatan']));
        $nohp = $conn->real_escape_string(trim($_POST['no_hp']));
        $email = $conn->real_escape_string(trim($_POST['email']));
        $role_pegawai = $conn->real_escape_string(trim($_POST['role_pegawai']));
        
        $sql = "UPDATE pegawai SET nip='$nip', nama_pegawai='$nama', jabatan='$jabatan', role_pegawai='$role_pegawai', no_hp='$nohp', email='$email' WHERE id_pegawai=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Data pegawai berhasil diperbarui.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui pegawai: " . $conn->error;
        }
        header("Location: pegawai.php");
        exit();
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id_pegawai'];
        
        // Hapus agenda yang terhubung dengan pegawai ini agar tidak terjadi FK error
        $conn->query("DELETE FROM agenda WHERE id_pegawai=$id");
        
        $sql = "DELETE FROM pegawai WHERE id_pegawai=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Data pegawai berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus pegawai: " . $conn->error;
        }
        header("Location: pegawai.php");
        exit();
    }
}

// Pagination & Search
$search = $_GET['search'] ?? '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$whereClause = "";
if (!empty($search)) {
    $s = $conn->real_escape_string($search);
    $whereClause = "WHERE nip LIKE '%$s%' OR nama_pegawai LIKE '%$s%' OR jabatan LIKE '%$s%'";
}

$totalResult = $conn->query("SELECT COUNT(*) as total FROM pegawai $whereClause");
$totalRows = $totalResult->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);

$sql = "SELECT * FROM pegawai $whereClause ORDER BY id_pegawai DESC LIMIT $limit OFFSET $offset";
$pegawais = $conn->query($sql);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_admin.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Data Pegawai</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addPegawaiModal">
                <i class="bi bi-plus-lg me-2"></i>Tambah Pegawai
            </button>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <form action="" method="GET" class="d-flex w-100" style="max-width: 400px;">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control border-start-0 bg-light" placeholder="Cari NIP, Nama, atau Jabatan..." value="<?= htmlspecialchars($search) ?>">
                        <button class="btn btn-primary" type="submit">Cari</button>
                    </div>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4">No</th>
                                <th>NIP</th>
                                <th>Nama Pegawai</th>
                                <th>Jabatan</th>
                                <th>Role</th>
                                <th>No. HP</th>
                                <th>Email</th>
                                <th class="text-end px-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($pegawais && $pegawais->num_rows > 0): ?>
                                <?php $no = $offset + 1; while($row = $pegawais->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4"><?= $no++ ?></td>
                                    <td><?= htmlspecialchars($row['nip']) ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width:35px;height:35px;">
                                                <?= strtoupper(substr($row['nama_pegawai'], 0, 1)) ?>
                                            </div>
                                            <?= htmlspecialchars($row['nama_pegawai']) ?>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($row['jabatan']) ?></td>
                                    <td>
                                        <?php if($row['role_pegawai'] == 'admin'): ?>
                                            <span class="badge bg-danger">Admin</span>
                                        <?php elseif($row['role_pegawai'] == 'operator'): ?>
                                            <span class="badge bg-primary">Operator</span>
                                        <?php elseif($row['role_pegawai'] == 'pimpinan'): ?>
                                            <span class="badge bg-success">Pimpinan</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark">Karyawan</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['no_hp']) ?></td>
                                    <td><?= htmlspecialchars($row['email']) ?></td>
                                    <td class="text-end px-4">
                                        <button class="btn btn-sm btn-warning text-white" title="Edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_pegawai'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" title="Hapus" onclick="submitDelete(<?= $row['id_pegawai'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                        
                                        <!-- Form Hapus Hidden -->
                                        <form id="deleteForm<?= $row['id_pegawai'] ?>" method="POST" action="" class="d-none">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_pegawai" value="<?= $row['id_pegawai'] ?>">
                                        </form>

                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editModal<?= $row['id_pegawai'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header border-0">
                                                        <h5 class="modal-title">Edit Pegawai</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="edit">
                                                            <input type="hidden" name="id_pegawai" value="<?= $row['id_pegawai'] ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">NIP</label>
                                                                <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($row['nip']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Nama Pegawai</label>
                                                                <input type="text" name="nama_pegawai" class="form-control" value="<?= htmlspecialchars($row['nama_pegawai']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Jabatan</label>
                                                                <input type="text" name="jabatan" class="form-control" value="<?= htmlspecialchars($row['jabatan']) ?>">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Role Pegawai</label>
                                                                <select name="role_pegawai" class="form-select" required>
                                                                    <option value="karyawan" <?= $row['role_pegawai'] == 'karyawan' ? 'selected' : '' ?>>Karyawan</option>
                                                                    <option value="operator" <?= $row['role_pegawai'] == 'operator' ? 'selected' : '' ?>>Operator</option>
                                                                    <option value="admin" <?= $row['role_pegawai'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                                                    <option value="pimpinan" <?= $row['role_pegawai'] == 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">No. HP</label>
                                                                <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($row['no_hp']) ?>">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Email</label>
                                                                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($row['email']) ?>">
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

                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Belum ada data pegawai.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if($totalPages > 1): ?>
            <div class="card-footer bg-white py-3">
                <nav>
                    <ul class="pagination justify-content-end mb-0">
                        <li class="page-item <?= ($page <= 1) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Sebelumnya</a>
                        </li>
                        <?php for($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= ($page == $i) ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        <li class="page-item <?= ($page >= $totalPages) ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Selanjutnya</a>
                        </li>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addPegawaiModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Tambah Pegawai Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">NIP</label>
                        <input type="text" name="nip" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Pegawai</label>
                        <input type="text" name="nama_pegawai" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jabatan</label>
                        <input type="text" name="jabatan" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role Pegawai</label>
                        <select name="role_pegawai" class="form-select" required>
                            <option value="">-- Pilih Role --</option>
                            <option value="karyawan">Karyawan</option>
                            <option value="operator">Operator</option>
                            <option value="admin">Admin</option>
                            <option value="pimpinan">Pimpinan</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">No. HP</label>
                        <input type="text" name="no_hp" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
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
function submitDelete(id) {
    Swal.fire({
        title: 'Hapus Data?',
        text: "Data pegawai yang dihapus tidak dapat dikembalikan!",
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
