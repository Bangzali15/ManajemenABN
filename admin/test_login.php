<?php
session_start();
require_once '../config/database.php';

echo "<h2>Test Admin Login</h2>";

// Test login credentials
$test_email = 'Gonzales@gmail.com';
$test_password = 'admin123'; // Assuming this is the password

echo "<h3>Testing login dengan email: {$test_email}</h3>";

try {
    // Check if status column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
    $status_column_exists = $stmt->rowCount() > 0;
    
    // Search for user
    if ($status_column_exists) {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan, status FROM users WHERE email = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan FROM users WHERE email = ?");
    }
    $stmt->execute([$test_email]);
    $user = $stmt->fetch();
    
    if (!$user) {
        echo "<p style='color: red;'>❌ User dengan email {$test_email} tidak ditemukan!</p>";
        
        // Show all users with similar email
        $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan FROM users WHERE email LIKE ?");
        $stmt->execute(['%Gonzales%']);
        $similar_users = $stmt->fetchAll();
        
        if (!empty($similar_users)) {
            echo "<h4>Users dengan email yang mirip:</h4>";
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Username</th><th>Nama</th><th>Email</th><th>Jabatan</th></tr>";
            foreach ($similar_users as $u) {
                echo "<tr>";
                echo "<td>{$u['id']}</td>";
                echo "<td>{$u['username']}</td>";
                echo "<td>{$u['nama']}</td>";
                echo "<td>{$u['email']}</td>";
                echo "<td>{$u['jabatan']}</td>";
                echo "</tr>";
            }
            echo "</table>";
        }
        
    } else {
        echo "<p style='color: green;'>✅ User ditemukan!</p>";
        echo "<div style='border: 2px solid #27ae60; padding: 15px; margin: 10px 0; border-radius: 8px;'>";
        echo "<h4>User Details:</h4>";
        echo "<p><strong>ID:</strong> {$user['id']}</p>";
        echo "<p><strong>Username:</strong> {$user['username']}</p>";
        echo "<p><strong>Nama:</strong> {$user['nama']}</p>";
        echo "<p><strong>Email:</strong> {$user['email']}</p>";
        echo "<p><strong>Jabatan:</strong> {$user['jabatan']}</p>";
        if ($status_column_exists) {
            echo "<p><strong>Status:</strong> {$user['status']}</p>";
        }
        echo "</div>";
        
        // Test password verification
        if (password_verify($test_password, $user['password'])) {
            echo "<p style='color: green;'>✅ Password verification berhasil!</p>";
            
            // Check if user is admin
            if (in_array($user['jabatan'], ['Administrator', 'Admin'])) {
                echo "<p style='color: green;'>✅ User adalah admin!</p>";
                
                // Simulate login process
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['nama'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_jabatan'] = $user['jabatan'];
                $_SESSION['username'] = $user['username'];
                
                echo "<h4>Session Data Set:</h4>";
                echo "<pre>" . print_r($_SESSION, true) . "</pre>";
                
                echo "<p><a href='data_siswa.php' style='background: #27ae60; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Test Redirect ke Data Siswa</a></p>";
                
            } else {
                echo "<p style='color: red;'>❌ User bukan admin! Jabatan: {$user['jabatan']}</p>";
            }
        } else {
            echo "<p style='color: red;'>❌ Password verification gagal!</p>";
            echo "<p>Password hash: " . substr($user['password'], 0, 20) . "...</p>";
        }
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
echo "<p><a href='debug_login.php?email=Gonzales@gmail.com'>Debug Login</a></p>";
?> 