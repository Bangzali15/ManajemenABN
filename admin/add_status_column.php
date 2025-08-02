<?php
require_once '../config/database.php';

echo "<h2>Add Status Column to Users Table</h2>";

try {
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    $status_exists = $stmt->rowCount() > 0;
    
    if (!$status_exists) {
        echo "<p style='color: orange;'>⚠️ Kolom 'status' tidak ditemukan!</p>";
        echo "<p>Menambahkan kolom 'status'...</p>";
        
        // Add status column
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif' AFTER jabatan");
        echo "<p style='color: green;'>✅ Kolom 'status' berhasil ditambahkan!</p>";
        
        // Update existing users to have status 'aktif'
        $stmt = $pdo->prepare("UPDATE users SET status = 'aktif' WHERE status IS NULL");
        $stmt->execute();
        $affected_rows = $stmt->rowCount();
        
        if ($affected_rows > 0) {
            echo "<p style='color: green;'>✅ {$affected_rows} user(s) diperbarui dengan status 'aktif'!</p>";
        }
    } else {
        echo "<p style='color: green;'>✅ Kolom 'status' sudah ada!</p>";
    }
    
    // Show current table structure
    echo "<h3>Current Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Show all users with status
    echo "<h3>All Users with Status:</h3>";
    $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan, status FROM users ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Status</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['nama']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['jabatan']}</td>";
        echo "<td>{$user['status']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green;'>✅ Proses selesai!</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
echo "<p><a href='check_admin_setup.php'>Kembali ke Admin Setup</a></p>";
?> 