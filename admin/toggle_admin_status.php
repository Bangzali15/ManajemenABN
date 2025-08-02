<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Cek role admin - jika tidak ada role di session, ambil dari database
if (!isset($_SESSION['role'])) {
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['role'] = $user['role'];
    }
}

// Pastikan user adalah admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['admin_id']) && isset($_POST['new_status'])) {
    $admin_id = (int)$_POST['admin_id'];
    $new_status = $_POST['new_status'];
    $current_user_id = $_SESSION['user_id'];
    
    // Pastikan admin tidak menonaktifkan dirinya sendiri
    if ($admin_id == $current_user_id) {
        header('Location: tambah_admin.php?error=cannot_disable_self');
        exit();
    }
    
    // Validasi status
    if (!in_array($new_status, ['aktif', 'nonaktif'])) {
        header('Location: tambah_admin.php?error=invalid_status');
        exit();
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ? AND role = 'admin'");
        if ($stmt->execute([$new_status, $admin_id])) {
            header('Location: tambah_admin.php?success=status_updated');
        } else {
            header('Location: tambah_admin.php?error=update_failed');
        }
    } catch (PDOException $e) {
        header('Location: tambah_admin.php?error=database_error');
    }
} else {
    header('Location: tambah_admin.php');
}
exit();
?>
