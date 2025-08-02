<?php
require_once '../config/database.php';

echo "<h2>Admin Database Setup Check</h2>";

try {
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        echo "<p style='color: red;'>❌ Table 'users' tidak ditemukan!</p>";
        echo "<p>Membuat tabel users...</p>";
        
        // Create users table
        $create_table_sql = "
        CREATE TABLE users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            nama VARCHAR(100) NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            jabatan ENUM('Administrator', 'Admin', 'Guru', 'Siswa') NOT NULL,
            status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        )";
        
        $pdo->exec($create_table_sql);
        echo "<p style='color: green;'>✅ Tabel 'users' berhasil dibuat!</p>";
    } else {
        echo "<p style='color: green;'>✅ Tabel 'users' sudah ada!</p>";
    }
    
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    $status_column_exists = $stmt->rowCount() > 0;
    
    if (!$status_column_exists) {
        echo "<p style='color: red;'>❌ Kolom 'status' tidak ditemukan di tabel users!</p>";
        echo "<p><a href='fix_users_table.php' style='color: blue;'>Klik di sini untuk memperbaiki struktur tabel</a></p>";
        echo "<br>";
    }
    
    // Check if admin users exist
    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users WHERE jabatan IN ('Administrator', 'Admin')");
    $stmt->execute();
    $admin_count = $stmt->fetch()['count'];
    
    if ($admin_count == 0) {
        echo "<p style='color: orange;'>⚠️ Tidak ada admin user!</p>";
        echo "<p>Membuat admin default...</p>";
        
        // Create default admin user
        $admin_password = password_hash('admin123', PASSWORD_DEFAULT);
        
        if ($status_column_exists) {
            $insert_admin_sql = "
            INSERT INTO users (username, password, nama, email, jabatan, status) VALUES 
            ('admin', ?, 'Administrator', 'admin@sdit.com', 'Administrator', 'aktif'),
            ('superadmin', ?, 'Super Administrator', 'superadmin@sdit.com', 'Administrator', 'aktif')
            ";
        } else {
            $insert_admin_sql = "
            INSERT INTO users (username, password, nama, email, jabatan) VALUES 
            ('admin', ?, 'Administrator', 'admin@sdit.com', 'Administrator'),
            ('superadmin', ?, 'Super Administrator', 'superadmin@sdit.com', 'Administrator')
            ";
        }
        
        $stmt = $pdo->prepare($insert_admin_sql);
        $stmt->execute([$admin_password, $admin_password]);
        
        echo "<p style='color: green;'>✅ Admin users berhasil dibuat!</p>";
        echo "<p><strong>Default Admin Credentials:</strong></p>";
        echo "<ul>";
        echo "<li>Username: admin | Password: admin123</li>";
        echo "<li>Username: superadmin | Password: admin123</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: green;'>✅ Ada {$admin_count} admin user(s)!</p>";
        
        // Show existing admin users
        if ($status_column_exists) {
            $stmt = $pdo->prepare("SELECT username, nama, email, jabatan, status FROM users WHERE jabatan IN ('Administrator', 'Admin')");
        } else {
            $stmt = $pdo->prepare("SELECT username, nama, email, jabatan FROM users WHERE jabatan IN ('Administrator', 'Admin')");
        }
        $stmt->execute();
        $admins = $stmt->fetchAll();
        
        echo "<h3>Daftar Admin Users:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        if ($status_column_exists) {
            echo "<tr><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Status</th></tr>";
        } else {
            echo "<tr><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th></tr>";
        }
        
        foreach ($admins as $admin) {
            echo "<tr>";
            echo "<td>{$admin['username']}</td>";
            echo "<td>{$admin['nama']}</td>";
            echo "<td>{$admin['email']}</td>";
            echo "<td>{$admin['jabatan']}</td>";
            if ($status_column_exists) {
                echo "<td>{$admin['status']}</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Test database connection
    echo "<h3>Database Connection Test:</h3>";
    echo "<p style='color: green;'>✅ Koneksi database berhasil!</p>";
    echo "<p>Database: " . DB_NAME . "</p>";
    echo "<p>Host: " . DB_HOST . "</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
?> 