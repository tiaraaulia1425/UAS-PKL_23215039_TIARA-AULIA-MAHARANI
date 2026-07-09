<?php
$roles = ['admin', 'operator', 'pimpinan'];
$agenda_template = file_get_contents('d:/xampp/htdocs/E-agenda/admin/laporan.php');
if (!$agenda_template) die('Failed to read admin/laporan.php');

// Modify the template to match laporan_agenda
$agenda_content = str_replace("\$currentPage = 'laporan';", "\$currentPage = 'laporan_agenda';", $agenda_template);
$agenda_content = str_replace("\$pageTitle   = 'Laporan Sistem';", "\$pageTitle   = 'Laporan Agenda Pimpinan';", $agenda_content);
$agenda_content = preg_replace('/<!-- Laporan Kegiatan Instansi -->.*?<\/div>\s*<\/div>/s', '', $agenda_content);
$agenda_content = preg_replace('/<div class="col-md-6">\s*<div class="card bg-info.*?<\/div>\s*<\/div>/s', '', $agenda_content);
$agenda_content = str_replace('<div class="col-md-6">', '<div class="col-md-12">', $agenda_content);
$agenda_content = str_replace('<h2>Laporan Agenda Perpustakaan</h2>', '<h2>Laporan Agenda Pimpinan</h2>', $agenda_content);

$kegiatan_content = str_replace("\$currentPage = 'laporan';", "\$currentPage = 'laporan_jadwal';", $agenda_template);
$kegiatan_content = str_replace("\$pageTitle   = 'Laporan Sistem';", "\$pageTitle   = 'Laporan Kegiatan Instansi';", $kegiatan_content);
$kegiatan_content = preg_replace('/<!-- Laporan Agenda Pimpinan -->.*?<\/div>\s*<\/div>/s', '', $kegiatan_content);
$kegiatan_content = preg_replace('/<div class="col-md-6">\s*<div class="card bg-primary.*?<\/div>\s*<\/div>/s', '', $kegiatan_content);
$kegiatan_content = str_replace('<div class="col-md-6">', '<div class="col-md-12">', $kegiatan_content);
$kegiatan_content = str_replace('<h2>Laporan Agenda Perpustakaan</h2>', '<h2>Laporan Kegiatan Instansi</h2>', $kegiatan_content);

foreach ($roles as $role) {
    $dir = 'd:/xampp/htdocs/E-agenda/' . $role;
    $ac = str_replace("checkRole('admin');", "checkRole('$role');", $agenda_content);
    $ac = str_replace("sidebar_admin.php", "sidebar_{$role}.php", $ac);
    file_put_contents($dir . '/laporan_agenda.php', $ac);

    $kc = str_replace("checkRole('admin');", "checkRole('$role');", $kegiatan_content);
    $kc = str_replace("sidebar_admin.php", "sidebar_{$role}.php", $kc);
    file_put_contents($dir . '/laporan_jadwal.php', $kc);
    
    if (file_exists($dir . '/laporan.php')) {
        unlink($dir . '/laporan.php');
    }
}
echo "Done splittin";
