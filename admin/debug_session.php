<?php
echo "<h1>Debug Session Info</h1>";

// Start session manually
session_start();

echo "<h2>1. Session Status</h2>";
echo "Session Status: " . session_status() . "<br>";
echo "Session ID: " . session_id() . "<br>";
echo "Session Name: " . session_name() . "<br>";

echo "<h2>2. Session Data</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

echo "<h2>3. Server Info</h2>";
echo "PHP Version: " . phpversion() . "<br>";
echo "Server: " . $_SERVER['SERVER_SOFTWARE'] . "<br>";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "<br>";
echo "Script Name: " . $_SERVER['SCRIPT_NAME'] . "<br>";

echo "<h2>4. Database Test</h2>";
try {
    require_once '../config/database.php';
    echo "Database connection: OK<br>";
    
    if (isset($_SESSION['user_id'])) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user) {
            echo "User found in database:<br>";
            echo "ID: " . $user['id'] . "<br>";
            echo "Name: " . $user['nama'] . "<br>";
            echo "Role: " . ($user['role'] ?? 'not set') . "<br>";
        } else {
            echo "User NOT found in database<br>";
        }
    } else {
        echo "No user_id in session<br>";
    }
    
} catch (Exception $e) {
    echo "Database error: " . $e->getMessage() . "<br>";
}

echo "<h2>5. File Paths</h2>";
echo "Current file: " . __FILE__ . "<br>";
echo "Config path: " . realpath('../config/database.php') . "<br>";
echo "Session path: " . realpath('../config/session.php') . "<br>";

echo "<h2>6. Test Links</h2>";
echo '<a href="tambah_admin_fix.php">Test Tambah Admin Fix</a><br>';
echo '<a href="../login.php">Go to Login</a><br>';
echo '<a href="admin_dashboard.php">Go to Dashboard</a><br>';
?>

<style>
body { font-family: Arial, sans-serif; margin: 20px; }
h1, h2 { color: #333; }
pre { background: #f5f5f5; padding: 10px; border-radius: 5px; }
a { color: #007bff; text-decoration: none; margin-right: 10px; }
a:hover { text-decoration: underline; }
</style>
