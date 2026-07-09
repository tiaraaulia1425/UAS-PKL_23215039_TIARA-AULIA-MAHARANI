$adminDir = "c:\xampp\htdocs\E-agenda\admin"
$pimpDir = "c:\xampp\htdocs\E-agenda\pimpinan"
$karyDir = "c:\xampp\htdocs\E-agenda\karyawan"

New-Item -ItemType Directory -Force -Path $pimpDir | Out-Null
New-Item -ItemType Directory -Force -Path $karyDir | Out-Null

$filesPimpinan = @("agenda.php", "jadwal.php", "laporan.php", "profil.php", "notifikasi.php")
$filesKaryawan = @("agenda.php", "jadwal.php", "profil.php", "notifikasi.php")

foreach ($file in $filesPimpinan) {
    $content = Get-Content -Path "$adminDir\$file" -Raw
    $content = $content -replace "checkRole\('admin'\)", "checkRole('pimpinan')"
    $content = $content -replace "sidebar_admin.php", "sidebar_pimpinan.php"
    $content = $content -replace "Location: agenda.php", "Location: /E-agenda/pimpinan/agenda.php"
    $content = $content -replace "Location: jadwal.php", "Location: /E-agenda/pimpinan/jadwal.php"
    $content = $content -replace "Location: profil.php", "Location: /E-agenda/pimpinan/profil.php"
    $content = $content -replace "Location: notifikasi.php", "Location: /E-agenda/pimpinan/notifikasi.php"
    Set-Content -Path "$pimpDir\$file" -Value $content
}

foreach ($file in $filesKaryawan) {
    $content = Get-Content -Path "$adminDir\$file" -Raw
    $content = $content -replace "checkRole\('admin'\)", "checkRole('karyawan')"
    $content = $content -replace "sidebar_admin.php", "sidebar_karyawan.php"
    $content = $content -replace "Location: agenda.php", "Location: /E-agenda/karyawan/agenda.php"
    $content = $content -replace "Location: jadwal.php", "Location: /E-agenda/karyawan/jadwal.php"
    $content = $content -replace "Location: profil.php", "Location: /E-agenda/karyawan/profil.php"
    $content = $content -replace "Location: notifikasi.php", "Location: /E-agenda/karyawan/notifikasi.php"
    Set-Content -Path "$karyDir\$file" -Value $content
}
echo "Done copying files for pimpinan and karyawan."
