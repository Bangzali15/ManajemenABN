<?php
require_once '../config/database.php';

echo "<h2>Menambahkan Kolom Profile Picture ke Tabel Users</h2>";

try {
    // Cek apakah kolom profile_picture sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    $profile_picture_exists = $stmt->fetch();
    
    if ($profile_picture_exists) {
        echo "<p style='color: green;'>✅ Kolom 'profile_picture' sudah ada di tabel users.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Kolom 'profile_picture' belum ada. Menambahkan kolom...</p>";
        
        // Tambahkan kolom profile_picture
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL AFTER jabatan");
        
        echo "<p style='color: green;'>✅ Kolom 'profile_picture' berhasil ditambahkan!</p>";
    }
    
    // Buat direktori upload jika belum ada
    $upload_dir = '../uploads/profiles/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        echo "<p style='color: green;'>✅ Direktori upload profiles berhasil dibuat!</p>";
    } else {
        echo "<p style='color: green;'>✅ Direktori upload profiles sudah ada.</p>";
    }
    
    // Tampilkan struktur tabel setelah update
    echo "<h3>Struktur Tabel Users Setelah Update:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        $highlight = ($column['Field'] == 'profile_picture') ? "style='background-color: #ffffcc;'" : "";
        echo "<tr $highlight>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: blue;'>🔗 <a href='profile.php'>Test Upload Profile Picture</a></p>";
    echo "<p style='color: blue;'>🔗 <a href='tambah_admin.php'>Kembali ke Tambah Admin</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}
?>

<style>
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
body { font-family: Arial, sans-serif; margin: 20px; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
