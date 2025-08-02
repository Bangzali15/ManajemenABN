<?php
require_once '../config/database.php';

try {
    // Check if profile_picture column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    $exists = $stmt->fetch();
    
    if (!$exists) {
        // Add profile_picture column
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL");
        echo "✅ Kolom profile_picture berhasil ditambahkan!<br>";
    } else {
        echo "✅ Kolom profile_picture sudah ada!<br>";
    }
    
    // Create upload directory
    $upload_dir = '../uploads/profiles/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        echo "✅ Direktori upload berhasil dibuat!<br>";
    } else {
        echo "✅ Direktori upload sudah ada!<br>";
    }
    
    echo "<br><a href='profile.php'>Test Upload Profile Picture</a><br>";
    echo "<a href='tambah_admin.php'>Kembali ke Admin Panel</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
