import os

roles = ['admin', 'operator', 'pimpinan']

agenda_template = '''<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('{role}');

$currentPage = 'laporan_agenda';
$pageTitle   = 'Laporan Agenda Pimpinan';

$filterYear  = $_GET['year']  ?? date('Y');
$filterMonth = $_GET['month'] ?? '';

$yearCond  = "YEAR(tanggal) = '$filterYear'";
$monthCond = $filterMonth ? "AND MONTH(tanggal) = '$filterMonth'" : "";
$dateCond  = "$yearCond $monthCond";

$totalAgenda   = $conn->query("SELECT COUNT(*) as total FROM agenda WHERE $dateCond")->fetch_assoc()['total'];

$agendas = $conn->query("
    SELECT a.tanggal, a.waktu, a.judul, a.lokasi, p.nama_pegawai 
    FROM agenda a 
    LEFT JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
    WHERE $dateCond 
    ORDER BY a.tanggal ASC
");

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_{role}.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
            <h1 class="h3 mb-0">Laporan Agenda Pimpinan</h1>
        </div>

        <div class="card shadow-sm border-0 mb-4 d-print-none">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end" id="filterForm">
                    <div class="col-md-4">
                        <label class="form-label">Tahun</label>
                        <select name="year" class="form-select" onchange="document.getElementById('filterForm').submit()">
                            <?php 
                            $currentYear = date('Y');
                            for($y = $currentYear - 2; $y <= $currentYear + 2; $y++): ?>
                                <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bulan (Opsional)</label>
                        <select name="month" class="form-select" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Semua Bulan</option>
                            <?php for($m=1; $m<=12; ++$m): 
                                $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                $m_padded  = str_pad($m, 2, '0', STR_PAD_LEFT);
                            ?>
                                <option value="<?= $m_padded ?>" <?= $filterMonth == $m_padded ? 'selected' : '' ?>><?= $monthName ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted mb-0"><small><i class="bi bi-info-circle me-1"></i>Filter diterapkan otomatis saat memilih.</small></p>
                    </div>
                </form>
            </div>
        </div>

        <div class="print-header d-none d-print-block text-center mb-4">
            <h2>Laporan Agenda Pimpinan</h2>
            <p>Periode: <?= $filterMonth ? date('F', mktime(0, 0, 0, $filterMonth, 10)) . " " : "Tahun " ?><?= $filterYear ?></p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <div class="card bg-primary text-white border-0 shadow-sm">
                    <div class="card-body">
                        <h6>Total Agenda Pimpinan</h6>
                        <h3 class="mb-0"><?= $totalAgenda ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Data Laporan Agenda Pimpinan</h5>
                <div>
                    <button class="btn btn-sm btn-danger me-2" onclick="downloadPDF('laporanAgendaTable', 'Laporan_Agenda_Pimpinan')">
                        <i class="bi bi-file-pdf me-1"></i>PDF
                    </button>
                    <button class="btn btn-sm btn-success" onclick="exportExcel('laporanAgendaTable', 'Laporan_Agenda_Pimpinan')">
                        <i class="bi bi-file-excel me-1"></i>Excel
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="laporanAgendaTable">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Waktu</th>
                                <th>Judul Agenda</th>
                                <th>Lokasi</th>
                                <th>Penanggung Jawab</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($agendas && $agendas->num_rows > 0): ?>
                                <?php $no=1; while($row = $agendas->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                    <td><?= date('H:i', strtotime($row['waktu'])) ?></td>
                                    <td><?= htmlspecialchars($row['judul']) ?></td>
                                    <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                    <td><?= htmlspecialchars($row['nama_pegawai'] ?? '-') ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-3">Tidak ada data agenda pimpinan pada periode ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
@media print {
    .sidebar, .main-navbar, .btn, form { display: none !important; }
    .main-content { margin-left: 0 !important; width: 100% !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<script>
function downloadPDF(tableId, filenamePrefix) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('l', 'mm', 'a4'); 

    const today = new Date();
    const dateStr = today.getFullYear() + '-' +
        String(today.getMonth()+1).padStart(2,'0') + '-' +
        String(today.getDate()).padStart(2,'0');
    const timeStr = String(today.getHours()).padStart(2,'0') + ':' +
        String(today.getMinutes()).padStart(2,'0');

    doc.setFontSize(16);
    doc.setFont('helvetica', 'bold');
    doc.text(filenamePrefix.replace(/_/g, ' '), 148, 15, { align: 'center' });
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('Dicetak pada: ' + dateStr + ' ' + timeStr, 148, 22, { align: 'center' });

    const table = document.getElementById(tableId);
    const headers = [];
    const rows = [];

    table.querySelectorAll('thead tr th').forEach(th => headers.push(th.innerText.trim()));

    table.querySelectorAll('tbody tr').forEach(tr => {
        const rowData = [];
        tr.querySelectorAll('td').forEach(td => rowData.push(td.innerText.trim()));
        if (rowData.length > 0) rows.push(rowData);
    });

    doc.autoTable({
        head: [headers],
        body: rows,
        startY: 28,
        styles: { fontSize: 9, cellPadding: 3 },
        headStyles: { fillColor: [41, 128, 185], textColor: 255, fontStyle: 'bold' },
        alternateRowStyles: { fillColor: [245, 245, 245] },
        margin: { left: 10, right: 10 }
    });

    doc.save(filenamePrefix + '_' + dateStr + '.pdf');
}

function exportExcel(tableId, filenamePrefix) {
    let table = document.getElementById(tableId);
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel;charset=utf-8,' + encodeURIComponent(html);
    const today = new Date();
    const dateStr = today.getFullYear() + '-' + String(today.getMonth()+1).padStart(2,'0') + '-' + String(today.getDate()).padStart(2,'0');
    let downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);
    downloadLink.href = url;
    downloadLink.download = filenamePrefix + '_' + dateStr + '.xls';
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
'''

kegiatan_template = '''<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('{role}');

$currentPage = 'laporan_jadwal';
$pageTitle   = 'Laporan Kegiatan Instansi';

$filterYear  = $_GET['year']  ?? date('Y');
$filterMonth = $_GET['month'] ?? '';

$yearCond  = "YEAR(tanggal) = '$filterYear'";
$monthCond = $filterMonth ? "AND MONTH(tanggal) = '$filterMonth'" : "";
$dateCond  = "$yearCond $monthCond";

$totalKegiatan = $conn->query("SELECT COUNT(*) as total FROM jadwal_instansi WHERE $dateCond")->fetch_assoc()['total'];

$kegiatans = $conn->query("
    SELECT tanggal, nama_kegiatan, lokasi, keterangan 
    FROM jadwal_instansi 
    WHERE $dateCond 
    ORDER BY tanggal ASC
");

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_{role}.php';
?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
            <h1 class="h3 mb-0">Laporan Kegiatan Instansi</h1>
        </div>

        <div class="card shadow-sm border-0 mb-4 d-print-none">
            <div class="card-body">
                <form method="GET" class="row g-3 align-items-end" id="filterForm">
                    <div class="col-md-4">
                        <label class="form-label">Tahun</label>
                        <select name="year" class="form-select" onchange="document.getElementById('filterForm').submit()">
                            <?php 
                            $currentYear = date('Y');
                            for($y = $currentYear - 2; $y <= $currentYear + 2; $y++): ?>
                                <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Bulan (Opsional)</label>
                        <select name="month" class="form-select" onchange="document.getElementById('filterForm').submit()">
                            <option value="">Semua Bulan</option>
                            <?php for($m=1; $m<=12; ++$m): 
                                $monthName = date('F', mktime(0, 0, 0, $m, 10));
                                $m_padded  = str_pad($m, 2, '0', STR_PAD_LEFT);
                            ?>
                                <option value="<?= $m_padded ?>" <?= $filterMonth == $m_padded ? 'selected' : '' ?>><?= $monthName ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <p class="text-muted mb-0"><small><i class="bi bi-info-circle me-1"></i>Filter diterapkan otomatis saat memilih.</small></p>
                    </div>
                </form>
            </div>
        </div>

        <div class="print-header d-none d-print-block text-center mb-4">
            <h2>Laporan Kegiatan Instansi</h2>
            <p>Periode: <?= $filterMonth ? date('F', mktime(0, 0, 0, $filterMonth, 10)) . " " : "Tahun " ?><?= $filterYear ?></p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-12">
                <div class="card bg-info text-white border-0 shadow-sm">
                    <div class="card-body">
                        <h6>Total Kegiatan Instansi</h6>
                        <h3 class="mb-0"><?= $totalKegiatan ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Data Laporan Kegiatan Instansi</h5>
                <div>
                    <button class="btn btn-sm btn-danger me-2" onclick="downloadPDF('laporanKegiatanTable', 'Laporan_Kegiatan_Instansi')">
                        <i class="bi bi-file-pdf me-1"></i>PDF
                    </button>
                    <button class="btn btn-sm btn-success" onclick="exportExcel('laporanKegiatanTable', 'Laporan_Kegiatan_Instansi')">
                        <i class="bi bi-file-excel me-1"></i>Excel
                    </button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered mb-0" id="laporanKegiatanTable">
                        <thead class="table-light">
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Nama Kegiatan</th>
                                <th>Lokasi</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($kegiatans && $kegiatans->num_rows > 0): ?>
                                <?php $no=1; while($row = $kegiatans->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                    <td><?= htmlspecialchars($row['nama_kegiatan']) ?></td>
                                    <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                    <td><?= nl2br(htmlspecialchars($row['keterangan'])) ?></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-3">Tidak ada data kegiatan instansi pada periode ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
@media print {
    .sidebar, .main-navbar, .btn, form { display: none !important; }
    .main-content { margin-left: 0 !important; width: 100% !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<script>
function downloadPDF(tableId, filenamePrefix) {
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF('l', 'mm', 'a4'); 

    const today = new Date();
    const dateStr = today.getFullYear() + '-' +
        String(today.getMonth()+1).padStart(2,'0') + '-' +
        String(today.getDate()).padStart(2,'0');
    const timeStr = String(today.getHours()).padStart(2,'0') + ':' +
        String(today.getMinutes()).padStart(2,'0');

    doc.setFontSize(16);
    doc.setFont('helvetica', 'bold');
    doc.text(filenamePrefix.replace(/_/g, ' '), 148, 15, { align: 'center' });
    doc.setFontSize(10);
    doc.setFont('helvetica', 'normal');
    doc.text('Dicetak pada: ' + dateStr + ' ' + timeStr, 148, 22, { align: 'center' });

    const table = document.getElementById(tableId);
    const headers = [];
    const rows = [];

    table.querySelectorAll('thead tr th').forEach(th => headers.push(th.innerText.trim()));

    table.querySelectorAll('tbody tr').forEach(tr => {
        const rowData = [];
        tr.querySelectorAll('td').forEach(td => rowData.push(td.innerText.trim()));
        if (rowData.length > 0) rows.push(rowData);
    });

    doc.autoTable({
        head: [headers],
        body: rows,
        startY: 28,
        styles: { fontSize: 9, cellPadding: 3 },
        headStyles: { fillColor: [41, 128, 185], textColor: 255, fontStyle: 'bold' },
        alternateRowStyles: { fillColor: [245, 245, 245] },
        margin: { left: 10, right: 10 }
    });

    doc.save(filenamePrefix + '_' + dateStr + '.pdf');
}

function exportExcel(tableId, filenamePrefix) {
    let table = document.getElementById(tableId);
    let html = table.outerHTML;
    let url = 'data:application/vnd.ms-excel;charset=utf-8,' + encodeURIComponent(html);
    const today = new Date();
    const dateStr = today.getFullYear() + '-' + String(today.getMonth()+1).padStart(2,'0') + '-' + String(today.getDate()).padStart(2,'0');
    let downloadLink = document.createElement("a");
    document.body.appendChild(downloadLink);
    downloadLink.href = url;
    downloadLink.download = filenamePrefix + '_' + dateStr + '.xls';
    downloadLink.click();
    document.body.removeChild(downloadLink);
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
'''

for role in roles:
    base_dir = f'd:/xampp/htdocs/E-agenda/{role}'
    
    with open(f'{base_dir}/laporan_agenda.php', 'w', encoding='utf-8') as f:
        f.write(agenda_template.replace('{role}', role))
        
    with open(f'{base_dir}/laporan_jadwal.php', 'w', encoding='utf-8') as f:
        f.write(kegiatan_template.replace('{role}', role))
        
print("Successfully generated all reports!")
