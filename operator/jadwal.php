<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('operator');

$currentPage = 'jadwal';
$pageTitle = 'Jadwal Instansi';

// Filter
$filterMonth = $_GET['month'] ?? date('m');
$filterYear  = $_GET['year']  ?? date('Y');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $nama       = $conn->real_escape_string(trim($_POST['nama_kegiatan']));
        $tanggal    = $conn->real_escape_string(trim($_POST['tanggal']));
        $lokasi     = $conn->real_escape_string(trim($_POST['lokasi']));
        $keterangan = $conn->real_escape_string(trim($_POST['keterangan']));

        $sql = "INSERT INTO jadwal_instansi (nama_kegiatan, tanggal, lokasi, keterangan) VALUES ('$nama', '$tanggal', '$lokasi', '$keterangan')";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Jadwal instansi berhasil ditambahkan.";
            // Notifikasi ke semua pimpinan
            $res = $conn->query("SELECT id_user FROM user WHERE role='pimpinan'");
            while ($u = $res->fetch_assoc()) {
                $uid = $u['id_user'];
                $conn->query("INSERT INTO notifikasi (judul, pesan, tipe, link, id_user) VALUES ('Kegiatan Instansi Baru', 'Kegiatan \"$nama\" telah ditambahkan.', 'jadwal', '/E-agenda/pimpinan/jadwal.php', $uid)");
            }
        } else {
            $_SESSION['error'] = "Gagal menambah jadwal: " . $conn->error;
        }
        header("Location: /E-agenda/operator/jadwal.php?month=$filterMonth&year=$filterYear");
        exit();

    } elseif ($action === 'edit') {
        $id         = (int)$_POST['id_jadwal'];
        $nama       = $conn->real_escape_string(trim($_POST['nama_kegiatan']));
        $tanggal    = $conn->real_escape_string(trim($_POST['tanggal']));
        $lokasi     = $conn->real_escape_string(trim($_POST['lokasi']));
        $keterangan = $conn->real_escape_string(trim($_POST['keterangan']));

        $sql = "UPDATE jadwal_instansi SET nama_kegiatan='$nama', tanggal='$tanggal', lokasi='$lokasi', keterangan='$keterangan' WHERE id_jadwal=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Jadwal instansi berhasil diperbarui.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui jadwal: " . $conn->error;
        }
        header("Location: /E-agenda/operator/jadwal.php?month=$filterMonth&year=$filterYear");
        exit();

    } elseif ($action === 'delete') {
        $id  = (int)$_POST['id_jadwal'];
        $sql = "DELETE FROM jadwal_instansi WHERE id_jadwal=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Jadwal instansi berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus jadwal: " . $conn->error;
        }
        header("Location: /E-agenda/operator/jadwal.php?month=$filterMonth&year=$filterYear");
        exit();
    }
}

// Fetch Statistics
$statRes    = $conn->query("SELECT COUNT(*) as total FROM jadwal_instansi WHERE MONTH(tanggal) = '$filterMonth' AND YEAR(tanggal) = '$filterYear'");
$totalJadwal = $statRes ? $statRes->fetch_assoc()['total'] : 0;

// Fetch Table Data
$sql     = "SELECT * FROM jadwal_instansi WHERE MONTH(tanggal) = '$filterMonth' AND YEAR(tanggal) = '$filterYear' ORDER BY tanggal ASC";
$jadwals = $conn->query($sql);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_operator.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Jadwal Instansi</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addJadwalModal">
                <i class="bi bi-plus-lg me-2"></i>Tambah Jadwal
            </button>
        </div>

        <!-- Filter & Stats -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card shadow-sm border-0 bg-primary text-white h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="display-4 me-3"><i class="bi bi-calendar2-check"></i></div>
                        <div>
                            <h5 class="card-title mb-0">Total Jadwal</h5>
                            <p class="mb-0 text-white-50">Bulan <?= date('F', mktime(0, 0, 0, $filterMonth, 10)) ?> <?= $filterYear ?></p>
                            <h2 class="mb-0"><?= $totalJadwal ?> Kegiatan</h2>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Filter Jadwal</h5>
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Bulan</label>
                                <select name="month" class="form-select" onchange="this.form.submit()">
                                    <?php for($m=1; $m<=12; ++$m):
                                        $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                        $m_padded  = str_pad($m, 2, '0', STR_PAD_LEFT);
                                    ?>
                                        <option value="<?= $m_padded ?>" <?= $filterMonth == $m_padded ? 'selected' : '' ?>><?= $monthName ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tahun</label>
                                <select name="year" class="form-select" onchange="this.form.submit()">
                                    <?php 
                                    $currentYear = date('Y');
                                    for($y = $currentYear - 2; $y <= $currentYear + 2; $y++): ?>
                                        <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <span class="badge bg-info text-dark py-2 px-3 w-100 d-flex align-items-center justify-content-center">
                                    <i class="bi bi-info-circle me-1"></i>Data Jadwal Instansi
                                </span>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="px-4">No</th>
                                <th>Tanggal</th>
                                <th>Nama Kegiatan</th>
                                <th>Lokasi</th>
                                <th class="text-end px-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($jadwals && $jadwals->num_rows > 0): ?>
                                <?php $no = 1; while($row = $jadwals->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4"><?= $no++ ?></td>
                                    <td>
                                        <?php 
                                            $timestamp = strtotime($row['tanggal']);
                                            $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                                            $day = $days[date('w', $timestamp)];
                                            $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                                            $month = $months[(int)date('m', $timestamp)];
                                            echo '<strong>' . $day . ', ' . date('d', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp) . '</strong>';
                                        ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
                                    <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                    <td class="text-end px-4">
                                        <button class="btn btn-sm btn-warning text-white" title="Edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_jadwal'] ?>">
                                            <i class="bi bi-pencil"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-danger" title="Hapus" onclick="submitDelete(<?= $row['id_jadwal'] ?>)">
                                            <i class="bi bi-trash"></i>
                                        </button>

                                        <!-- Form Hapus -->
                                        <form id="deleteForm<?= $row['id_jadwal'] ?>" method="POST" action="" class="d-none">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id_jadwal" value="<?= $row['id_jadwal'] ?>">
                                        </form>

                                        <!-- Detail Modal -->
                                        <div class="modal fade" id="detailModal<?= $row['id_jadwal'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header border-0">
                                                        <h5 class="modal-title">Detail Jadwal Instansi</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <h4 class="text-primary mb-3"><?= htmlspecialchars($row['nama_kegiatan']) ?></h4>
                                                        <table class="table table-borderless">
                                                            <tr><th width="30%">Tanggal</th><td>: <?= date('d M Y', strtotime($row['tanggal'])) ?></td></tr>
                                                            <tr><th>Lokasi</th><td>: <?= htmlspecialchars($row['lokasi']) ?></td></tr>
                                                            <tr><th>Keterangan</th><td>: <?= nl2br(htmlspecialchars($row['keterangan'])) ?></td></tr>
                                                        </table>
                                                    </div>
                                                    <div class="modal-footer border-0">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Edit Modal -->
                                        <div class="modal fade" id="editModal<?= $row['id_jadwal'] ?>" tabindex="-1">
                                            <div class="modal-dialog">
                                                <div class="modal-content text-start">
                                                    <div class="modal-header border-0">
                                                        <h5 class="modal-title">Edit Jadwal Instansi</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <form method="POST" action="">
                                                        <div class="modal-body">
                                                            <input type="hidden" name="action" value="edit">
                                                            <input type="hidden" name="id_jadwal" value="<?= $row['id_jadwal'] ?>">
                                                            
                                                            <div class="mb-3">
                                                                <label class="form-label">Nama Kegiatan</label>
                                                                <input type="text" name="nama_kegiatan" class="form-control" value="<?= htmlspecialchars($row['nama_kegiatan']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Tanggal</label>
                                                                <input type="date" name="tanggal" class="form-control" value="<?= $row['tanggal'] ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Lokasi</label>
                                                                <input type="text" name="lokasi" class="form-control" value="<?= htmlspecialchars($row['lokasi']) ?>" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">Keterangan</label>
                                                                <textarea name="keterangan" class="form-control" rows="3"><?= htmlspecialchars($row['keterangan']) ?></textarea>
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
                                    <td colspan="5" class="text-center py-4 text-muted">Belum ada jadwal instansi pada bulan dan tahun ini.</td>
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
<div class="modal fade" id="addJadwalModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Tambah Jadwal Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Nama Kegiatan</label>
                        <input type="text" name="nama_kegiatan" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <textarea name="keterangan" class="form-control" rows="3"></textarea>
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
        title: 'Hapus Jadwal?',
        text: "Jadwal instansi yang dihapus tidak dapat dikembalikan!",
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
