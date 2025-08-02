<?php
require_once '../config/database.php';

echo "<h2>Menambahkan Kolom Role ke Tabel Users</h2>";

try {
    // Cek apakah kolom role sudah ada
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'");
    $role_exists = $stmt->fetch();
    
    if ($role_exists) {
        echo "<p style='color: green;'>✅ Kolom 'role' sudah ada di tabel users.</p>";
    } else {
        echo "<p style='color: orange;'>⚠️ Kolom 'role' belum ada. Menambahkan kolom...</p>";
        
        // Tambahkan kolom role
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'admin' AFTER password");
        
        echo "<p style='color: green;'>✅ Kolom 'role' berhasil ditambahkan!</p>";
        
        // Update semua user existing menjadi admin
        $stmt = $pdo->exec("UPDATE users SET role = 'admin' WHERE role IS NULL OR role = ''");
        echo "<p style='color: green;'>✅ Semua user existing telah diset sebagai admin ($stmt rows updated).</p>";
    }
    
    // Tampilkan struktur tabel setelah update
    echo "<h3>Struktur Tabel Users Setelah Update:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        $highlight = ($column['Field'] == 'role') ? "style='background-color: #ffffcc;'" : "";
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
