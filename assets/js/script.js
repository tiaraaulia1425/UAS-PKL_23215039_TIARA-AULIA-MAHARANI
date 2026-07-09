// ============================================
// E-Agenda Pimpinan Perpustakaan
// Main JavaScript
// ============================================

// Sidebar Toggle
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay');
    sidebar.classList.toggle('show');
    if (overlay) overlay.classList.toggle('show');
}

// Close sidebar on overlay click
document.addEventListener('DOMContentLoaded', function () {
    const overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }

    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (el) {
        return new bootstrap.Tooltip(el);
    });

    // Auto-dismiss alerts
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 4000);
    });
});

// Confirm delete
function confirmDelete(url, name) {
    Swal.fire({
        title: 'Hapus Data?',
        html: `Apakah Anda yakin ingin menghapus <strong>${name}</strong>?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#EF4444',
        cancelButtonColor: '#6B7280',
        confirmButtonText: '<i class="bi bi-trash"></i> Ya, Hapus!',
        cancelButtonText: 'Batal',
        customClass: {
            popup: 'rounded-4',
            confirmButton: 'rounded-3',
            cancelButton: 'rounded-3'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.href = url;
        }
    });
}

// Show success toast
function showToast(message, type = 'success') {
    const toastHTML = `
        <div class="position-fixed bottom-0 end-0 p-3" style="z-index:9999">
            <div class="toast show align-items-center text-white bg-${type} border-0 rounded-3" role="alert">
                <div class="d-flex">
                    <div class="toast-body fw-semibold">${message}</div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', toastHTML);
    setTimeout(() => {
        const toast = document.querySelector('.toast');
        if (toast) toast.remove();
    }, 3000);
}

// Format number with separator
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// Print function
function printContent(elementId) {
    const content = document.getElementById(elementId);
    const printWindow = window.open('', '', 'width=900,height=600');
    printWindow.document.write(`
        <html>
        <head>
            <title>E-Agenda - Cetak Laporan</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
            <style>
                body { font-family: 'Poppins', sans-serif; padding: 20px; }
                .badge-status { padding: 4px 10px; border-radius: 12px; font-size: 11px; font-weight: 600; }
                .badge-status.pending { background: #FEF3C7; color: #92400E; }
                .badge-status.disetujui { background: #DBEAFE; color: #1E40AF; }
                .badge-status.selesai { background: #D1FAE5; color: #065F46; }
            </style>
        </head>
        <body>${content.innerHTML}</body>
        </html>
    `);
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    printWindow.close();
}

// Calendar Navigation
let currentCalendarMonth = new Date().getMonth();
let currentCalendarYear = new Date().getFullYear();

function changeMonth(direction) {
    currentCalendarMonth += direction;
    if (currentCalendarMonth > 11) {
        currentCalendarMonth = 0;
        currentCalendarYear++;
    } else if (currentCalendarMonth < 0) {
        currentCalendarMonth = 11;
        currentCalendarYear--;
    }
    renderCalendar();
}

function renderCalendar() {
    const monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    const calendarTitle = document.getElementById('calendarTitle');
    if (calendarTitle) {
        calendarTitle.textContent = `${monthNames[currentCalendarMonth]} ${currentCalendarYear}`;
    }

    const grid = document.getElementById('calendarGrid');
    if (!grid) return;

    const today = new Date();
    const firstDay = new Date(currentCalendarYear, currentCalendarMonth, 1);
    const lastDay = new Date(currentCalendarYear, currentCalendarMonth + 1, 0);
    const startDay = firstDay.getDay();

    let html = '';
    const dayHeaders = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
    dayHeaders.forEach(d => {
        html += `<div class="day-header">${d}</div>`;
    });

    // Previous month days
    const prevLastDay = new Date(currentCalendarYear, currentCalendarMonth, 0).getDate();
    for (let i = startDay - 1; i >= 0; i--) {
        html += `<div class="day-cell other-month"><div class="day-number">${prevLastDay - i}</div></div>`;
    }

    // Current month days
    for (let day = 1; day <= lastDay.getDate(); day++) {
        const isToday = day === today.getDate() &&
            currentCalendarMonth === today.getMonth() &&
            currentCalendarYear === today.getFullYear();

        const dateStr = `${currentCalendarYear}-${String(currentCalendarMonth + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;

        let eventsHtml = '';
        if (typeof calendarEvents !== 'undefined') {
            const dayEvents = calendarEvents.filter(e => e.tanggal === dateStr);
            dayEvents.forEach(e => {
                eventsHtml += `<div class="event-dot ${e.status}" title="${e.judul}">${e.judul}</div>`;
            });
        }

        html += `<div class="day-cell ${isToday ? 'today' : ''}">
            <div class="day-number">${day}</div>
            ${eventsHtml}
        </div>`;
    }

    // Next month days
    const totalCells = startDay + lastDay.getDate();
    const remaining = (7 - (totalCells % 7)) % 7;
    for (let i = 1; i <= remaining; i++) {
        html += `<div class="day-cell other-month"><div class="day-number">${i}</div></div>`;
    }

    grid.innerHTML = html;
}

// DataTable Search
function searchTable(inputId, tableId) {
    const input = document.getElementById(inputId);
    const table = document.getElementById(tableId);
    if (!input || !table) return;

    input.addEventListener('keyup', function () {
        const filter = this.value.toLowerCase();
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(filter) ? '' : 'none';
        });
    });
}

// Export to Excel (simple CSV)
function exportToExcel(tableId, filename) {
    const table = document.getElementById(tableId);
    if (!table) return;

    let csv = [];
    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => {
            // Skip action column
            if (!col.classList.contains('col-action')) {
                let text = col.innerText.replace(/"/g, '""');
                rowData.push('"' + text + '"');
            }
        });
        csv.push(rowData.join(','));
    });

    const csvContent = '\uFEFF' + csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = filename + '.csv';
    link.click();
}
