<?php
require_once '../config/database.php';

try {
    // Check if foto column already exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'foto'");
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        // Add foto column to users table
        $sql = "ALTER TABLE users ADD COLUMN foto VARCHAR(255) NULL AFTER email";
        $pdo->exec($sql);
        echo "✅ Kolom 'foto' berhasil ditambahkan ke tabel users!<br>";
    } else {
        echo "ℹ️ Kolom 'foto' sudah ada di tabel users.<br>";
    }
    
    // Show current table structure
    echo "<br><strong>Struktur tabel users saat ini:</strong><br>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><a href='data_siswa.php'>← Kembali ke Data Siswa</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
