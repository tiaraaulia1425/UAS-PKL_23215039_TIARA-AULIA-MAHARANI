<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('karyawan');

$currentPage = 'agenda';
$pageTitle = 'Agenda Saya';

// Admin is strictly monitoring, no POST actions allowed
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    die("Akses ditolak: Admin hanya dapat memantau data.");
}

// Fetch Pegawai for Dropdown
$queryPegawai = "SELECT id_pegawai, nama_pegawai
FROM pegawai
ORDER BY nama_pegawai ASC";
$pegawais = $conn->query($queryPegawai);
$pegawaiList = [];
if ($pegawais) {
    while($row = $pegawais->fetch_assoc()) {
        $pegawaiList[] = $row;
    }
}

// Fetch Pegawai id for current user
$id_user = $_SESSION['id_user'];
$userRes = $conn->query("SELECT id_pegawai FROM user WHERE id_user = $id_user");
$karyawan_id_pegawai = $userRes && $userRes->num_rows > 0 ? $userRes->fetch_assoc()['id_pegawai'] : 0;

// Fetch Agenda with Pegawai detail
$agendas = $conn->query("
    SELECT a.*, p.nama_pegawai 
    FROM agenda a 
    LEFT JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
    WHERE a.id_pegawai = '$karyawan_id_pegawai'
    ORDER BY a.tanggal DESC, a.waktu DESC
");

// Prepare Calendar Data
$calendarData = [];
$tableRows = [];
if ($agendas) {
    while($row = $agendas->fetch_assoc()) {
        $tableRows[] = $row;
        $color = '#ffc107'; // pending (warning)
        if ($row['status'] === 'disetujui') $color = '#198754'; // success
        if ($row['status'] === 'selesai') $color = '#0dcaf0'; // info
        
        $calendarData[] = [
            'id' => $row['id_agenda'],
            'title' => $row['judul'],
            'start' => $row['tanggal'] . 'T' . $row['waktu'],
            'backgroundColor' => $color,
            'borderColor' => $color,
            'extendedProps' => [
                'lokasi' => $row['lokasi'],
                'status' => $row['status'],
                'pegawai' => $row['nama_pegawai']
            ]
        ];
    }
}

include __DIR__ . '/../includes/header.php';
include __DIR__ . '/../includes/sidebar_karyawan.php';
?>

<!-- FullCalendar CSS -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Agenda Saya</h1>
        </div>

        <ul class="nav nav-tabs mb-4" id="agendaTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="table-tab" data-bs-toggle="tab" data-bs-target="#table" type="button" role="tab">
                    <i class="bi bi-table me-2"></i>Table View
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar" type="button" role="tab">
                    <i class="bi bi-calendar-month me-2"></i>Calendar View
                </button>
            </li>
        </ul>

        <div class="tab-content" id="agendaTabContent">
            <!-- Table View -->
            <div class="tab-pane fade show active" id="table" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="px-4">No</th>
                                        <th>Tanggal & Waktu</th>
                                        <th>Judul Agenda</th>
                                        <th>Lokasi</th>
                                        <th>Penanggung Jawab</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($tableRows) > 0): ?>
                                        <?php $no = 1; foreach($tableRows as $row): ?>
                                        <tr>
                                            <td class="px-4"><?= $no++ ?></td>
                                            <td>
                                                <?php 
                                                    $timestamp = strtotime($row['tanggal']);
                                                    $days = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
                                                    $day = $days[date('w', $timestamp)];
                                                    $months = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
                                                    $month = $months[(int)date('m', $timestamp)];
                                                    $formattedDate = $day . ', ' . date('d', $timestamp) . ' ' . $month . ' ' . date('Y', $timestamp);
                                                ?>
                                                <strong><?= $formattedDate ?></strong><br>
                                                <small class="text-muted"><i class="bi bi-clock me-1"></i><?= date('H:i', strtotime($row['waktu'])) ?> WIB</small>
                                            </td>
                                            <td><?= htmlspecialchars($row['judul']) ?></td>
                                            <td><?= htmlspecialchars($row['lokasi']) ?></td>
                                            <td><?= htmlspecialchars($row['nama_pegawai'] ?? '-') ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-4 text-muted">Belum ada agenda.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Calendar View -->
            <div class="tab-pane fade" id="calendar" role="tabpanel">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div id="agendaCalendar"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- Calendar Modal (Read Only) -->
<div class="modal fade" id="calendarEventModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title" id="calTitle">Detail Agenda</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p><strong>Waktu:</strong> <span id="calTime"></span></p>
                <p><strong>Lokasi:</strong> <span id="calLokasi"></span></p>
                <p><strong>Pegawai:</strong> <span id="calPegawai"></span></p>
                <p><strong>Status:</strong> <span id="calStatus" class="badge"></span></p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    // Render Calendar on Tab Shown to fix rendering issues
    let calendarEl = document.getElementById('agendaCalendar');
    let calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: <?= json_encode($calendarData) ?>,
        eventClick: function(info) {
            document.getElementById('calTitle').innerText = info.event.title;
            document.getElementById('calTime').innerText = info.event.start.toLocaleString();
            document.getElementById('calLokasi').innerText = info.event.extendedProps.lokasi;
            document.getElementById('calPegawai').innerText = info.event.extendedProps.pegawai || '-';
            
            let status = info.event.extendedProps.status;
            let statusBadge = document.getElementById('calStatus');
            statusBadge.innerText = status.toUpperCase();
            statusBadge.className = 'badge ' + (status === 'pending' ? 'bg-warning text-dark' : (status === 'disetujui' ? 'bg-success' : 'bg-info text-dark'));
            
            new bootstrap.Modal(document.getElementById('calendarEventModal')).show();
        }
    });

    // Render initially
    calendar.render();

    document.getElementById('calendar-tab').addEventListener('shown.bs.tab', function () {
        calendar.render();
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
