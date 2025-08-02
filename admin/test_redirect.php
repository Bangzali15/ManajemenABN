<?php
// Test file untuk mengecek redirect
echo "<!DOCTYPE html>";
echo "<html><head><title>Test Redirect</title></head><body>";
echo "<h1>Test Redirect - File Loaded Successfully</h1>";
echo "<p>Jika Anda melihat halaman ini, berarti tidak ada redirect otomatis.</p>";

// Start session manually
session_start();

echo "<h2>Session Info:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>Server Info:</h2>";
echo "REQUEST_URI: " . $_SERVER['REQUEST_URI'] . "<br>";
echo "SCRIPT_NAME: " . $_SERVER['SCRIPT_NAME'] . "<br>";
echo "HTTP_HOST: " . $_SERVER['HTTP_HOST'] . "<br>";

// Test database connection
echo "<h2>Database Test:</h2>";
try {
    require_once '../config/database.php';
    echo "Database connection: <span style='color: green;'>OK</span><br>";
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT nama, role FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "User: " . $user['nama'] . " (Role: " . ($user['role'] ?? 'not set') . ")<br>";
        } else {
            echo "<span style='color: red;'>User not found in database</span><br>";
        }
    } else {
        echo "<span style='color: orange;'>No user_id in session</span><br>";
    }
} catch (Exception $e) {
    echo "<span style='color: red;'>Database error: " . $e->getMessage() . "</span><br>";
}

echo "<h2>Navigation Test:</h2>";
echo '<a href="tambah_admin_fix.php" style="background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Test Tambah Admin Fix</a><br><br>';
echo '<a href="debug_session.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Debug Session</a><br><br>';
echo '<a href="../index.php" style="background: #dc3545; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Index</a>';

echo "</body></html>";
?>
