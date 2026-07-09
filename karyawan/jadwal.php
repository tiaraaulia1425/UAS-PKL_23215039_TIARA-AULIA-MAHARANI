<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('karyawan');

$currentPage = 'jadwal';
$pageTitle = 'Kegiatan Instansi';

// Filter
$filterMonth = $_GET['month'] ?? date('m');
$filterYear  = $_GET['year']  ?? date('Y');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    die("Akses ditolak: Karyawan hanya dapat memantau data.");
}

// Fetch Statistics
$statRes    = $conn->query("SELECT COUNT(*) as total FROM jadwal_instansi WHERE MONTH(tanggal) = '$filterMonth' AND YEAR(tanggal) = '$filterYear'");
$totalJadwal = $statRes ? $statRes->fetch_assoc()['total'] : 0;

// Fetch Table Data
$sql     = "SELECT * FROM jadwal_instansi WHERE MONTH(tanggal) = '$filterMonth' AND YEAR(tanggal) = '$filterYear' ORDER BY tanggal ASC";
$jadwals = $conn->query($sql);

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_karyawan.php';
?>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Kegiatan Instansi</h1>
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
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($jadwals && $jadwals->num_rows > 0): ?>
                                <?php $no = 1; while($row = $jadwals->fetch_assoc()): ?>
                                <tr>
                                    <td class="px-4"><?= $no++ ?></td>
                                    <td>
                                        <?php 
                                            setlocale(LC_TIME, 'id_ID.utf8', 'ind', 'Indonesian_indonesia');
                                            $timestamp = strtotime($row['tanggal']);
                                            $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                                            $day = $days[date('w', $timestamp)];
                                            $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                                            $month = $months[(int)date('m', $timestamp)];
                                            echo $day . ', ' . date('d', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp);
                                        ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
                                    <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Belum ada jadwal instansi pada bulan dan tahun ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
