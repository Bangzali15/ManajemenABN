<?php
require_once '../../config/database.php';

try {
    $sql = "
    CREATE TABLE IF NOT EXISTS absensi_guru (
        id INT AUTO_INCREMENT PRIMARY KEY,
        guru_id INT NOT NULL,
        tanggal DATE NOT NULL,
        jadwal_masuk TIME NULL,
        jadwal_keluar TIME NULL,
        waktu_masuk DATETIME NULL,
        waktu_keluar DATETIME NULL,
        status ENUM('hadir', 'sakit', 'izin', 'alpha') DEFAULT 'hadir',
        keterangan TEXT NULL,
        created_by INT NULL,
        updated_by INT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY unique_guru_date (guru_id, tanggal),
        INDEX idx_tanggal (tanggal),
        INDEX idx_guru_id (guru_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ";
    
    $pdo->exec($sql);
    echo "✅ Tabel absensi_guru berhasil dibuat!<br>";
    echo "<a href='../absensi_guru/kelas.php'>← Kembali ke Absensi Guru</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>