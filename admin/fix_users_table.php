<?php
require_once '../config/database.php';

echo "<h2>Fix Users Table Structure</h2>";

try {
    // Check current table structure
    $stmt = $pdo->query("DESCRIBE users");
    $columns_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $columns = array_column($columns_data, 'Field');
    
    echo "<h3>Current Table Structure:</h3>";
    echo "<ul>";
    foreach ($columns as $column) {
        echo "<li>{$column}</li>";
    }
    echo "</ul>";
    
    // Check if status column exists
    if (!in_array('status', $columns)) {
        echo "<p style='color: orange;'>⚠️ Kolom 'status' tidak ditemukan!</p>";
        echo "<p>Menambahkan kolom 'status'...</p>";
        
        // Add status column
        $pdo->exec("ALTER TABLE users ADD COLUMN status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif' AFTER jabatan");
        echo "<p style='color: green;'>✅ Kolom 'status' berhasil ditambahkan!</p>";
    } else {
        echo "<p style='color: green;'>✅ Kolom 'status' sudah ada!</p>";
    }
    
    // Check if created_at column exists
    if (!in_array('created_at', $columns)) {
        echo "<p style='color: orange;'>⚠️ Kolom 'created_at' tidak ditemukan!</p>";
        echo "<p>Menambahkan kolom 'created_at'...</p>";
        
        // Add created_at column
        $pdo->exec("ALTER TABLE users ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
        echo "<p style='color: green;'>✅ Kolom 'created_at' berhasil ditambahkan!</p>";
    } else {
        echo "<p style='color: green;'>✅ Kolom 'created_at' sudah ada!</p>";
    }
    
    // Check if updated_at column exists
    if (!in_array('updated_at', $columns)) {
        echo "<p style='color: orange;'>⚠️ Kolom 'updated_at' tidak ditemukan!</p>";
        echo "<p>Menambahkan kolom 'updated_at'...</p>";
        
        // Add updated_at column
        $pdo->exec("ALTER TABLE users ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
        echo "<p style='color: green;'>✅ Kolom 'updated_at' berhasil ditambahkan!</p>";
    } else {
        echo "<p style='color: green;'>✅ Kolom 'updated_at' sudah ada!</p>";
    }
    
    // Update existing users to have status 'aktif' if status is NULL
    $stmt = $pdo->prepare("UPDATE users SET status = 'aktif' WHERE status IS NULL");
    $stmt->execute();
    $affected_rows = $stmt->rowCount();
    
    if ($affected_rows > 0) {
        echo "<p style='color: green;'>✅ {$affected_rows} user(s) diperbarui dengan status 'aktif'!</p>";
    }
    
    // Show final table structure
    echo "<h3>Final Table Structure:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $final_columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    
    foreach ($final_columns as $column) {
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
    
    // Show all users
    echo "<h3>All Users:</h3>";
    $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan, status, created_at FROM users ORDER BY id");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Status</th><th>Created At</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['nama']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['jabatan']}</td>";
        echo "<td>{$user['status']}</td>";
        echo "<td>{$user['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<p style='color: green;'>✅ Tabel users berhasil diperbaiki!</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='check_admin_setup.php'>Kembali ke Admin Setup</a></p>";
echo "<p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
?> 