<?php
require 'config/database.php';
$sql = "ALTER TABLE user ADD COLUMN status_pegawai ENUM('Aktif','Cuti','Mutasi','Pensiun','Tidak Aktif') DEFAULT 'Aktif'";
if ($conn->query($sql)) {
    echo "Success";
} else {
    echo "Error: " . $conn->error;
}
?>
