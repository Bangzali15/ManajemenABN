<?php
// Start session manually
session_start();

// Include database
require_once '../config/database.php';

// Set content type to JSON
header('Content-Type: application/json');

// Simple login check
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

// Check if admin ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'message' => 'Admin ID is required']);
    exit();
}

$admin_id = (int)$_GET['id'];

try {
    // Get admin data
    $stmt = $pdo->query("SHOW COLUMNS FROM users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    // Build select query based on available columns
    $select_columns = ['id', 'nama', 'email', 'username'];
    
    if (in_array('jabatan', $columns)) {
        $select_columns[] = 'jabatan';
    }
    
    if (in_array('no_hp', $columns)) {
        $select_columns[] = 'no_hp';
    }
    
    if (in_array('status', $columns)) {
        $select_columns[] = 'status';
    }
    
    $sql = "SELECT " . implode(', ', $select_columns) . " FROM users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo json_encode([
            'success' => true,
            'admin' => $admin
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Admin not found'
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
