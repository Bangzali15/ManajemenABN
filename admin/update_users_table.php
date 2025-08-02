<?php
require_once '../config/database.php';

try {
    // Add status column if it doesn't exist
    $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS status ENUM('aktif', 'nonaktif') DEFAULT 'aktif'");
    echo "Status column added successfully!";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>