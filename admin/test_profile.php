<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die('Please login first');
}

$user_id = $_SESSION['user_id'];

echo "<h2>🔍 Profile Picture Debug Info</h2>";

try {
    // Check if profile_picture column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    $column_exists = $stmt->fetch();
    
    echo "<p><strong>Column 'profile_picture' exists:</strong> " . ($column_exists ? "✅ YES" : "❌ NO") . "</p>";
    
    if (!$column_exists) {
        echo "<p style='color: red;'>❌ Kolom profile_picture belum ada! <a href='add_profile_column.php'>Klik di sini untuk menambahkan</a></p>";
    } else {
        // Get user data
        $stmt = $pdo->prepare("SELECT id, nama, email, username, jabatan, profile_picture FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $user_info = $stmt->fetch();
        
        echo "<h3>📋 User Data:</h3>";
        echo "<pre>";
        print_r($user_info);
        echo "</pre>";
        
        $profile_picture = $user_info['profile_picture'] ?? '';
        $upload_dir = '../uploads/profiles/';
        $profile_path = $upload_dir . $profile_picture;
        
        echo "<p><strong>Profile Picture Value:</strong> " . ($profile_picture ? htmlspecialchars($profile_picture) : "NULL/Empty") . "</p>";
        echo "<p><strong>Upload Directory Exists:</strong> " . (file_exists($upload_dir) ? "✅ YES" : "❌ NO") . "</p>";
        echo "<p><strong>Upload Directory Writable:</strong> " . (is_writable($upload_dir) ? "✅ YES" : "❌ NO") . "</p>";
        
        if (!empty($profile_picture)) {
            echo "<p><strong>Profile Picture File Exists:</strong> " . (file_exists($profile_path) ? "✅ YES" : "❌ NO") . "</p>";
            echo "<p><strong>Full Path:</strong> " . realpath($profile_path) . "</p>";
            
            if (file_exists($profile_path)) {
                echo "<h3>🖼️ Current Profile Picture:</h3>";
                echo "<img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "' style='width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #3498db;'>";
            }
        } else {
            echo "<p><strong>Profile Picture:</strong> Not set (will show initials)</p>";
            echo "<div style='width: 100px; height: 100px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 40px;'>";
            echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
            echo "</div>";
        }
    }
    
    echo "<h3>🔗 Actions:</h3>";
    echo "<ul>";
    echo "<li><a href='add_profile_column.php'>Setup Database Column</a></li>";
    echo "<li><a href='profile.php'>Upload Profile Picture</a></li>";
    echo "<li><a href='tambah_admin.php'>Back to Admin Panel</a></li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
