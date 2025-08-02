<?php
require_once '../config/database.php';

echo "<h2>Deactivate Admin</h2>";

// Get admin ID from URL parameter
$admin_id = $_GET['id'] ?? null;

if (!$admin_id) {
    echo "<p style='color: red;'>❌ ID admin tidak diberikan!</p>";
    echo "<p>Gunakan: deactivate_admin.php?id=1</p>";
    exit();
}

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan, status FROM users WHERE id = ? AND jabatan IN ('Administrator', 'Admin')");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: red;'>❌ Admin dengan ID {$admin_id} tidak ditemukan!</p>";
        exit();
    }
    
    echo "<h3>Admin yang akan dinonaktifkan:</h3>";
    echo "<p><strong>ID:</strong> {$admin['id']}</p>";
    echo "<p><strong>Username:</strong> {$admin['username']}</p>";
    echo "<p><strong>Nama:</strong> {$admin['nama']}</p>";
    echo "<p><strong>Email:</strong> {$admin['email']}</p>";
    echo "<p><strong>Jabatan:</strong> {$admin['jabatan']}</p>";
    echo "<p><strong>Status Saat Ini:</strong> {$admin['status']}</p>";
    
    if ($admin['status'] == 'tidak_aktif') {
        echo "<p style='color: orange;'>⚠️ Admin sudah dinonaktifkan!</p>";
        echo "<p><a href='activate_admin.php?id={$admin_id}' style='color: green;'>Aktifkan Kembali</a></p>";
    } else {
        // Check if status column exists
        $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
        $status_exists = $stmt->rowCount() > 0;
        
        if (!$status_exists) {
            echo "<p style='color: red;'>❌ Kolom 'status' tidak ada di tabel users!</p>";
            echo "<p><a href='add_status_column.php'>Tambahkan Kolom Status</a></p>";
            exit();
        }
        
        // Deactivate admin
        $stmt = $pdo->prepare("UPDATE users SET status = 'tidak_aktif' WHERE id = ?");
        $stmt->execute([$admin_id]);
        
        if ($stmt->rowCount() > 0) {
            echo "<p style='color: green;'>✅ Admin berhasil dinonaktifkan!</p>";
            echo "<p>Admin tidak akan bisa login lagi sampai diaktifkan kembali.</p>";
        } else {
            echo "<p style='color: red;'>❌ Gagal menonaktifkan admin!</p>";
        }
    }
    
    // Show all admin users
    echo "<h3>Daftar Semua Admin:</h3>";
    $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan, status FROM users WHERE jabatan IN ('Administrator', 'Admin') ORDER BY id");
    $stmt->execute();
    $admins = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th><th>Status</th><th>Aksi</th></tr>";
    
    foreach ($admins as $admin) {
        echo "<tr>";
        echo "<td>{$admin['id']}</td>";
        echo "<td>{$admin['username']}</td>";
        echo "<td>{$admin['nama']}</td>";
        echo "<td>{$admin['email']}</td>";
        echo "<td>{$admin['jabatan']}</td>";
        echo "<td>{$admin['status']}</td>";
        echo "<td>";
        if ($admin['status'] == 'aktif') {
            echo "<a href='deactivate_admin.php?id={$admin['id']}' style='color: orange;'>Nonaktifkan</a>";
        } else {
            echo "<a href='activate_admin.php?id={$admin['id']}' style='color: green;'>Aktifkan</a>";
        }
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
?> 