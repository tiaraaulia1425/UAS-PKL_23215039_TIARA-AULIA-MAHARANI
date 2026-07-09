<?php
require_once __DIR__ . '/config/database.php';

echo "Updating database...\n";

// 1. Update user role ENUM
$sql1 = "ALTER TABLE user MODIFY role ENUM('admin','karyawan','pimpinan','operator') NOT NULL";
if ($conn->query($sql1)) {
    echo "1. User role enum updated successfully.\n";
} else {
    echo "1. Error updating user role enum: " . $conn->error . "\n";
}

// 2. Add status_pegawai to pegawai table
// First check if column exists
$result = $conn->query("SHOW COLUMNS FROM pegawai LIKE 'status_pegawai'");
if ($result && $result->num_rows == 0) {
    $sql2 = "ALTER TABLE pegawai ADD COLUMN status_pegawai ENUM('Aktif','Cuti','Mutasi','Pensiun','Tidak Aktif') DEFAULT 'Aktif'";
    if ($conn->query($sql2)) {
        echo "2. status_pegawai column added successfully.\n";
    } else {
        echo "2. Error adding status_pegawai: " . $conn->error . "\n";
    }
} else {
    echo "2. status_pegawai column already exists.\n";
}

echo "Database update script finished.\n";
?>
