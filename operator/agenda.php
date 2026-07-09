<?php
require_once __DIR__ . '/../auth/middleware.php';
require_once __DIR__ . '/../config/database.php';

checkRole('operator');

$currentPage = 'agenda';
$pageTitle = 'Agenda Pimpinan';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    // Function to notify pimpinan
    function notifyPimpinan($conn, $judul, $pesan) {
        $res = $conn->query("SELECT id_user FROM user WHERE role='pimpinan'");
        while ($row = $res->fetch_assoc()) {
            $id_u = $row['id_user'];
            $j = $conn->real_escape_string($judul);
            $p = $conn->real_escape_string($pesan);
            $conn->query("INSERT INTO notifikasi (judul, pesan, tipe, link, id_user) VALUES ('$j', '$p', 'agenda', '/E-agenda/pimpinan/agenda.php', $id_u)");
        }
    }

    // Function to notify karyawan as penanggung jawab
    function notifyKaryawanPenanggungJawab($conn, $id_pegawai, $nama_kegiatan) {
        // Find user account linked to this pegawai
        $id_pg = (int)$id_pegawai;
        $res = $conn->query("SELECT u.id_user FROM user u WHERE u.id_pegawai = $id_pg LIMIT 1");
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            $id_u = $row['id_user'];
            $nm = $conn->real_escape_string($nama_kegiatan);
            $conn->query("INSERT INTO notifikasi (judul, pesan, tipe, link, id_user) VALUES ('Penugasan Baru', 'Anda ditunjuk sebagai penanggung jawab agenda \"$nm\".', 'agenda', '/E-agenda/karyawan/agenda.php', $id_u)");
        }
    }

    if ($action === 'add') {
        $judul = $conn->real_escape_string(trim($_POST['judul']));
        $tanggal = $conn->real_escape_string(trim($_POST['tanggal']));
        $waktu = $conn->real_escape_string(trim($_POST['waktu']));
        $lokasi = $conn->real_escape_string(trim($_POST['lokasi']));
        $id_pegawai = (int)$_POST['id_pegawai'];
        $status = 'pending'; // Default
        
        $sql = "INSERT INTO agenda (judul, tanggal, waktu, lokasi, status, id_pegawai) VALUES ('$judul', '$tanggal', '$waktu', '$lokasi', '$status', $id_pegawai)";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Agenda berhasil ditambahkan.";
            notifyPimpinan($conn, 'Agenda Baru', "Agenda \"$judul\" telah ditambahkan.");
            if ($id_pegawai > 0) {
                notifyKaryawanPenanggungJawab($conn, $id_pegawai, $judul);
            }
        } else {
            $_SESSION['error'] = "Gagal menambah agenda: " . $conn->error;
        }
        header("Location: agenda.php");
        exit();
    } elseif ($action === 'edit') {
        $id = (int)$_POST['id_agenda'];
        $judul = $conn->real_escape_string(trim($_POST['judul']));
        $tanggal = $conn->real_escape_string(trim($_POST['tanggal']));
        $waktu = $conn->real_escape_string(trim($_POST['waktu']));
        $lokasi = $conn->real_escape_string(trim($_POST['lokasi']));
        $status = $conn->real_escape_string(trim($_POST['status']));
        $id_pegawai = (int)$_POST['id_pegawai'];
        
        // Get old pegawai for comparison
        $oldRes = $conn->query("SELECT id_pegawai FROM agenda WHERE id_agenda=$id");
        $oldPegawai = 0;
        if ($oldRes && $oldRes->num_rows > 0) {
            $oldPegawai = (int)$oldRes->fetch_assoc()['id_pegawai'];
        }

        $sql = "UPDATE agenda SET judul='$judul', tanggal='$tanggal', waktu='$waktu', lokasi='$lokasi', status='$status', id_pegawai=$id_pegawai WHERE id_agenda=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Agenda berhasil diperbarui.";
            // Notify pimpinan
            notifyPimpinan($conn, 'Agenda Diperbarui', "Agenda \"$judul\" telah diperbarui.");
            // Notify karyawan if penanggung jawab changed
            if ($id_pegawai > 0 && $id_pegawai != $oldPegawai) {
                notifyKaryawanPenanggungJawab($conn, $id_pegawai, $judul);
            }
        } else {
            $_SESSION['error'] = "Gagal memperbarui agenda: " . $conn->error;
        }
        header("Location: agenda.php");
        exit();
    } elseif ($action === 'delete') {
        $id = (int)$_POST['id_agenda'];
        $sql = "DELETE FROM agenda WHERE id_agenda=$id";
        if ($conn->query($sql)) {
            $_SESSION['success'] = "Agenda berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal menghapus agenda: " . $conn->error;
        }
        header("Location: agenda.php");
        exit();
    }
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

// Fetch Agenda with Pegawai detail
$agendas = $conn->query("
    SELECT a.*, p.nama_pegawai 
    FROM agenda a 
    LEFT JOIN pegawai p ON a.id_pegawai = p.id_pegawai 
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
include __DIR__ . '/../includes/sidebar_operator.php';
?>

<!-- FullCalendar CSS -->
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js'></script>

<div class="main-content">
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1 class="h3 mb-0">Agenda Pimpinan</h1>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAgendaModal">
                <i class="bi bi-plus-lg me-2"></i>Tambah Agenda
            </button>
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
                                        <th class="text-end px-4">Aksi</th>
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
                                            <td class="text-end px-4">
                                                <button class="btn btn-sm btn-warning text-white" title="Edit" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id_agenda'] ?>">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-danger" title="Hapus" onclick="submitDelete(<?= $row['id_agenda'] ?>)">
                                                    <i class="bi bi-trash"></i>
                                                </button>

                                                <!-- Form Hapus -->
                                                <form id="deleteForm<?= $row['id_agenda'] ?>" method="POST" action="" class="d-none">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="id_agenda" value="<?= $row['id_agenda'] ?>">
                                                </form>



                                                <!-- Edit Modal -->
                                                <div class="modal fade" id="editModal<?= $row['id_agenda'] ?>" tabindex="-1">
                                                    <div class="modal-dialog">
                                                        <div class="modal-content text-start">
                                                            <div class="modal-header border-0">
                                                                <h5 class="modal-title">Edit Agenda</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form method="POST" action="">
                                                                <div class="modal-body">
                                                                    <input type="hidden" name="action" value="edit">
                                                                    <input type="hidden" name="id_agenda" value="<?= $row['id_agenda'] ?>">
                                                                    
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Judul Agenda</label>
                                                                        <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($row['judul']) ?>" required>
                                                                    </div>
                                                                    <div class="row">
                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label">Tanggal</label>
                                                                            <input type="date" name="tanggal" class="form-control" value="<?= $row['tanggal'] ?>" required>
                                                                        </div>
                                                                        <div class="col-md-6 mb-3">
                                                                            <label class="form-label">Waktu</label>
                                                                            <input type="time" name="waktu" class="form-control" value="<?= $row['waktu'] ?>" required>
                                                                        </div>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Lokasi</label>
                                                                        <input type="text" name="lokasi" class="form-control" value="<?= htmlspecialchars($row['lokasi']) ?>" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Penanggung Jawab (Pegawai)</label>
                                                                        <select name="id_pegawai" class="form-select" required>
                                                                            <option value="">-- Pilih Pegawai --</option>
                                                                            <?php foreach($pegawaiList as $p): ?>
                                                                                <option value="<?= $p['id_pegawai'] ?>" <?= $p['id_pegawai'] == $row['id_pegawai'] ? 'selected' : '' ?>>
                                                                                    <?= htmlspecialchars($p['nama_pegawai']) ?>
                                                                                </option>
                                                                            <?php endforeach; ?>
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label">Status</label>
                                                                        <select name="status" class="form-select" required>
                                                                            <option value="pending" <?= $row['status'] == 'pending' ? 'selected' : '' ?>>Pending</option>
                                                                            <option value="disetujui" <?= $row['status'] == 'disetujui' ? 'selected' : '' ?>>Disetujui</option>
                                                                            <option value="selesai" <?= $row['status'] == 'selesai' ? 'selected' : '' ?>>Selesai</option>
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

                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center py-4 text-muted">Belum ada agenda.</td>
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

<!-- Add Modal -->
<div class="modal fade" id="addAgendaModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0">
                <h5 class="modal-title">Tambah Agenda Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <div class="mb-3">
                        <label class="form-label">Judul Agenda</label>
                        <input type="text" name="judul" class="form-control" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Waktu</label>
                            <input type="time" name="waktu" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Penanggung Jawab (Pegawai)</label>
                        <select name="id_pegawai" class="form-select" required>
                            <option value="">-- Pilih Pegawai --</option>
                            <?php foreach($pegawaiList as $p): ?>
                                <option value="<?= $p['id_pegawai'] ?>"><?= htmlspecialchars($p['nama_pegawai']) ?></option>
                            <?php endforeach; ?>
                        </select>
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
function submitDelete(id) {
    Swal.fire({
        title: 'Hapus Agenda?',
        text: "Agenda yang dihapus tidak dapat dikembalikan!",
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

    document.getElementById('calendar-tab').addEventListener('shown.bs.tab', function () {
        calendar.render();
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
