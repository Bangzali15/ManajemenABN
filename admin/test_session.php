<?php
require_once '../config/database.php';
require_once '../config/session.php';

echo "<h2>Session Debug Info</h2>";
echo "<pre>";
echo "Session ID: " . session_id() . "\n";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Not set') . "\n";
echo "Role: " . ($_SESSION['role'] ?? 'Not set') . "\n";
echo "All Session Data:\n";
print_r($_SESSION);
echo "</pre>";

if (isset($_SESSION['user_id'])) {
    echo "<h2>Database User Info</h2>";
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        echo "<pre>";
        print_r($user);
        echo "</pre>";
    } catch (PDOException $e) {
        echo "Database error: " . $e->getMessage();
    }
}

echo "<h2>Database Connection Test</h2>";
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'");
    $result = $stmt->fetch();
    echo "Admin count: " . $result['count'];
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
}
?>
