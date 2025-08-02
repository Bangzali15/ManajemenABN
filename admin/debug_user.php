<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    die('Please login first');
}

$user_id = $_SESSION['user_id'];

echo "<h2>🔍 Debug User Data</h2>";

try {
    // Get user info exactly like in tambah_admin.php
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if (!isset($user_info['profile_picture'])) {
        $user_info['profile_picture'] = null;
    }
    
    echo "<h3>📋 Raw User Data:</h3>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border-radius: 5px;'>";
    print_r($user_info);
    echo "</pre>";
    
    $profile_picture = $user_info['profile_picture'] ?? '';
    $profile_path = '../uploads/profiles/' . $profile_picture;
    
    echo "<h3>🖼️ Profile Picture Info:</h3>";
    echo "<table border='1' style='border-collapse: collapse;'>";
    echo "<tr><td><strong>Profile Picture Value</strong></td><td>" . ($profile_picture ? htmlspecialchars($profile_picture) : "NULL/Empty") . "</td></tr>";
    echo "<tr><td><strong>Full Path</strong></td><td>" . $profile_path . "</td></tr>";
    echo "<tr><td><strong>File Exists</strong></td><td>" . (file_exists($profile_path) ? "✅ YES" : "❌ NO") . "</td></tr>";
    echo "<tr><td><strong>Upload Dir Exists</strong></td><td>" . (file_exists('../uploads/profiles/') ? "✅ YES" : "❌ NO") . "</td></tr>";
    echo "<tr><td><strong>Upload Dir Writable</strong></td><td>" . (is_writable('../uploads/profiles/') ? "✅ YES" : "❌ NO") . "</td></tr>";
    echo "</table>";
    
    if (!empty($profile_picture) && file_exists($profile_path)) {
        echo "<h3>🎯 Current Avatar (Header Style):</h3>";
        echo "<div style='width: 40px; height: 40px; border-radius: 50%; overflow: hidden; border: 2px solid #3498db; display: inline-block;'>";
        echo "<img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "' style='width: 100%; height: 100%; object-fit: cover;'>";
        echo "</div>";
        
        echo "<h3>🎯 Current Avatar (Dropdown Style):</h3>";
        echo "<div style='width: 50px; height: 50px; border-radius: 50%; overflow: hidden; border: 2px solid rgba(255,255,255,0.3); display: inline-block;'>";
        echo "<img src='../uploads/profiles/" . htmlspecialchars($profile_picture) . "' style='width: 100%; height: 100%; object-fit: cover;'>";
        echo "</div>";
    } else {
        echo "<h3>🎯 Fallback Avatar (Initials):</h3>";
        $initial = strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
        echo "<div style='width: 40px; height: 40px; border-radius: 50%; background: #3498db; color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; display: inline-block;'>";
        echo $initial;
        echo "</div>";
    }
    
    // List all files in upload directory
    echo "<h3>📁 Files in Upload Directory:</h3>";
    $upload_dir = '../uploads/profiles/';
    if (file_exists($upload_dir)) {
        $files = scandir($upload_dir);
        echo "<ul>";
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $file_path = $upload_dir . $file;
                $file_size = filesize($file_path);
                echo "<li><strong>$file</strong> (" . number_format($file_size) . " bytes)</li>";
            }
        }
        echo "</ul>";
    } else {
        echo "<p style='color: red;'>❌ Upload directory does not exist!</p>";
    }
    
    echo "<h3>🔗 Actions:</h3>";
    echo "<ul>";
    echo "<li><a href='profile.php'>Upload New Profile Picture</a></li>";
    echo "<li><a href='tambah_admin.php'>Back to Admin Panel</a></li>";
    echo "<li><a href='add_profile_column.php'>Setup Database</a></li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database Error: " . $e->getMessage() . "</p>";
}
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
table { border-collapse: collapse; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; overflow-x: auto; }
a { color: #007bff; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
