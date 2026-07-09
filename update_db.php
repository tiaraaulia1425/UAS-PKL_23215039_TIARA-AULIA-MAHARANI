<?php
require_once __DIR__ . '/config/database.php';

$queries = [
    "ALTER TABLE user ADD COLUMN IF NOT EXISTS foto VARCHAR(255) DEFAULT NULL",
    "ALTER TABLE user ADD COLUMN IF NOT EXISTS email VARCHAR(100) DEFAULT NULL",
    "CREATE TABLE IF NOT EXISTS notifikasi (
        id_notifikasi INT(11) AUTO_INCREMENT PRIMARY KEY,
        judul VARCHAR(150) NOT NULL,
        pesan TEXT NOT NULL,
        tipe ENUM('agenda','jadwal','sistem') DEFAULT 'sistem',
        link VARCHAR(255) DEFAULT NULL,
        id_user INT(11) DEFAULT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (id_user) REFERENCES user(id_user) ON DELETE CASCADE
    )"
];

foreach ($queries as $query) {
    if ($conn->query($query) === TRUE) {
        echo "Success: " . substr($query, 0, 50) . "...\n";
    } else {
        echo "Error: " . $conn->error . "\n";
    }
}
$conn->close();
?>
