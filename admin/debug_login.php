<?php
require_once '../config/database.php';

echo "<h2>Debug Admin Login</h2>";

// Get login input from URL parameter
$login_input = $_GET['email'] ?? $_GET['username'] ?? '';

if (empty($login_input)) {
    echo "<p style='color: red;'>❌ Tidak ada input login!</p>";
    echo "<p>Gunakan: debug_login.php?email=Gonzales@gmail.com</p>";
    exit();
}

echo "<h3>Mencari user dengan input: <strong>{$login_input}</strong></h3>";

try {
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    $status_column_exists = $stmt->rowCount() > 0;
    
    // Search for user
    if ($status_column_exists) {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan, status FROM users WHERE username = ? OR email = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan FROM users WHERE username = ? OR email = ?");
    }
    $stmt->execute([$login_input, $login_input]);
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "<p style='color: red;'>❌ Tidak ada user dengan username/email: {$login_input}</p>";
    } else {
        echo "<p style='color: green;'>✅ Ditemukan " . count($users) . " user(s):</p>";
        
        echo "<table border='1' style='border-collapse: collapse; width: 100%; margin: 20px 0;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th>";
        if ($status_column_exists) {
            echo "<th>Status</th>";
        }
        echo "<th>Password Hash</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td>{$user['nama']}</td>";
            echo "<td>{$user['email']}</td>";
            echo "<td>{$user['jabatan']}</td>";
            if ($status_column_exists) {
                echo "<td>{$user['status']}</td>";
            }
            echo "<td>" . substr($user['password'], 0, 20) . "...</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check which users are admin
        echo "<h3>Admin Users:</h3>";
        $admin_users = array_filter($users, function($user) {
            return in_array($user['jabatan'], ['Administrator', 'Admin']);
        });
        
        if (empty($admin_users)) {
            echo "<p style='color: orange;'>⚠️ Tidak ada admin dengan username/email: {$login_input}</p>";
        } else {
            echo "<p style='color: green;'>✅ Ditemukan " . count($admin_users) . " admin(s):</p>";
            
            foreach ($admin_users as $admin) {
                echo "<div style='border: 2px solid #27ae60; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
                echo "<h4>Admin Details:</h4>";
                echo "<p><strong>ID:</strong> {$admin['id']}</p>";
                echo "<p><strong>Username:</strong> {$admin['username']}</p>";
                echo "<p><strong>Nama:</strong> {$admin['nama']}</p>";
                echo "<p><strong>Email:</strong> {$admin['email']}</p>";
                echo "<p><strong>Jabatan:</strong> {$admin['jabatan']}</p>";
                if ($status_column_exists) {
                    echo "<p><strong>Status:</strong> {$admin['status']}</p>";
                }
                echo "</div>";
            }
        }
    }
    
    // Show all admin users in database
    echo "<h3>Semua Admin di Database:</h3>";
    if ($status_column_exists) {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan, status FROM users WHERE jabatan IN ('Administrator', 'Admin') ORDER BY id");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan FROM users WHERE jabatan IN ('Administrator', 'Admin') ORDER BY id");
    }
    $stmt->execute();
    $all_admins = $stmt->fetchAll();
    
    if (empty($all_admins)) {
        echo "<p style='color: red;'>❌ Tidak ada admin di database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th>";
        if ($status_column_exists) {
            echo "<th>Status</th>";
        }
        echo "</tr>";
        
        foreach ($all_admins as $admin) {
            $row_style = ($admin['email'] == $login_input || $admin['username'] == $login_input) ? 'background-color: #e8f5e8;' : '';
            echo "<tr style='{$row_style}'>";
            echo "<td>{$admin['id']}</td>";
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
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
?> 