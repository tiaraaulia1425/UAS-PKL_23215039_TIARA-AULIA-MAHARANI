<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('operator');

$currentPage = 'pegawai';
$pageTitle = 'Data Pegawai';

// Operator is strictly monitoring, no POST actions allowed
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    die("Akses ditolak: Operator hanya dapat memantau data.");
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
include __DIR__ . '/../includes/sidebar_operator.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Data Pegawai</h1>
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
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4 text-muted">Belum ada data pegawai.</td>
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



<?php include __DIR__ . '/../includes/footer.php'; ?>
