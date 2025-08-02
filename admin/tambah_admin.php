<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once 'includes/avatar_helper.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'tambah_admin';

// Debug session data
error_log("Tambah Admin - Session Data: " . print_r($_SESSION, true));
error_log("Tambah Admin - User ID: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("Tambah Admin - User Email: " . ($_SESSION['user_email'] ?? 'not set'));

// Get user info from session
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null,
    'profile_picture' => null
];

// Get additional user info from database
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $db_user_info = $stmt->fetch();
    if ($db_user_info) {
        $user_info = array_merge($user_info, $db_user_info);
    }
} catch (PDOException $e) {
    error_log("Error getting user info: " . $e->getMessage());
    $user_info['profile_picture'] = null;
}

$success_message = '';
$error_message = '';

// Check for success parameter from redirect
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case '1':
            $success_message = "Admin baru berhasil ditambahkan!";
            break;
        case '2':
            $success_message = "Admin berhasil dihapus!";
            break;
        case '3':
            $success_message = "Data admin berhasil diupdate!";
            break;
        case '4':
            $transferred = $_GET['transferred'] ?? 0;
            $success_message = "Admin berhasil dihapus dan $transferred data berhasil ditransfer!";
            break;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? 'add';

    if ($action == 'delete') {
        // Handle delete admin
        $admin_id = (int)$_POST['admin_id'];

        if ($admin_id == $user_id) {
            $error_message = "Anda tidak dapat menghapus akun Anda sendiri!";
        } else {
            try {
                // Check if admin has related data in other tables
                $related_data = [];

                // Check absensi table
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM absensi WHERE created_by = ?");
                $stmt->execute([$admin_id]);
                $absensi_count = $stmt->fetch()['count'];
                if ($absensi_count > 0) {
                    $related_data[] = "Absensi ($absensi_count record)";
                }

                // Check other tables that might have foreign key references
                $tables_to_check = [
                    'siswa' => 'created_by',
                    'kelas' => 'created_by',
                    'mata_pelajaran' => 'created_by'
                ];

                foreach ($tables_to_check as $table => $column) {
                    try {
                        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table WHERE $column = ?");
                        $stmt->execute([$admin_id]);
                        $count = $stmt->fetch()['count'];
                        if ($count > 0) {
                            $related_data[] = ucfirst($table) . " ($count record)";
                        }
                    } catch (PDOException $e) {
                        // Table might not exist or column might not exist, skip
                        continue;
                    }
                }

                // Update related data before deleting admin
                $pdo->beginTransaction();
                
                try {
                    // Set created_by to NULL in related tables
                    $tables_to_update = [
                        'absensi' => 'created_by',
                        'siswa' => 'created_by',
                        'kelas' => 'created_by',
                        'mata_pelajaran' => 'created_by',
                        'nilai' => 'created_by',
                        'guru' => 'created_by',
                        'ai_logs' => 'user_id'
                    ];
                    
                    foreach ($tables_to_update as $table => $column) {
                        try {
                            $stmt = $pdo->prepare("UPDATE $table SET $column = NULL WHERE $column = ?");
                            $stmt->execute([$admin_id]);
                        } catch (PDOException $e) {
                            // Table or column might not exist, continue
                            continue;
                        }
                    }
                    
                    // Now delete the admin
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$admin_id]);
                    
                    $pdo->commit();
                    header('Location: tambah_admin.php?success=2');
                    exit();
                    
                } catch (PDOException $e) {
                    $pdo->rollback();
                    $error_message = "Gagal menghapus admin: " . $e->getMessage();
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollback();
                }
                $error_message = "Error: " . $e->getMessage();
            }
        }
    } elseif ($action == 'edit') {
        // Handle edit admin
        $admin_id = (int)$_POST['admin_id'];
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $jabatan = trim($_POST['jabatan']);
        $no_hp = trim($_POST['no_hp']);
        $status = trim($_POST['status']);

        // Validasi
        if (empty($nama) || empty($email) || empty($username) || empty($jabatan) || empty($status)) {
            $error_message = "Semua field wajib diisi!";
        } else {
            try {
                // Cek apakah username atau email sudah digunakan oleh admin lain
                $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
                $stmt->execute([$username, $email, $admin_id]);

                if ($stmt->fetch()) {
                    $error_message = "Username atau email sudah digunakan oleh admin lain!";
                } else {
                    // Update admin
                    $stmt = $pdo->query("SHOW COLUMNS FROM users");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    $update_columns = ['nama = ?', 'email = ?', 'username = ?'];
                    $update_values = [$nama, $email, $username];

                    if (in_array('jabatan', $columns)) {
                        $update_columns[] = 'jabatan = ?';
                        $update_values[] = $jabatan;
                    }

                    if (in_array('no_hp', $columns) && !empty($no_hp)) {
                        $update_columns[] = 'no_hp = ?';
                        $update_values[] = $no_hp;
                    }

                    if (in_array('status', $columns) && !empty($status)) {
                        $update_columns[] = 'status = ?';
                        $update_values[] = $status;
                    }

                    $update_values[] = $admin_id; // WHERE id = ?

                    $sql = "UPDATE users SET " . implode(', ', $update_columns) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);

                    if ($stmt->execute($update_values)) {
                        header('Location: tambah_admin.php?success=3');
                        exit();
                    } else {
                        $error_message = "Gagal mengupdate admin!";
                    }
                }
            } catch (PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    } else {
        // Handle add admin (existing code)
        $nama = trim($_POST['nama']);
        $email = trim($_POST['email']);
        $username = trim($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $jabatan = trim($_POST['jabatan']);
        $no_hp = trim($_POST['no_hp']);

        // Validasi
        if (empty($nama) || empty($email) || empty($username) || empty($password) || empty($jabatan)) {
            $error_message = "Semua field wajib diisi!";
        } elseif ($password !== $confirm_password) {
            $error_message = "Password dan konfirmasi password tidak cocok!";
        } elseif (strlen($password) < 6) {
            $error_message = "Password minimal 6 karakter!";
        } else {
            try {
                // Cek apakah username atau email sudah ada
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
                $stmt->execute([$username, $email]);

                if ($stmt->fetch()) {
                    $error_message = "Username atau email sudah digunakan!";
                } else {
                    // Hash password
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                    // Cek kolom yang ada di tabel users
                    $stmt = $pdo->query("SHOW COLUMNS FROM users");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    $role_exists = in_array('role', $columns);
                    $no_hp_exists = in_array('no_hp', $columns);
                    $created_at_exists = in_array('created_at', $columns);
                    $status_exists = in_array('status', $columns);

                    // Buat query INSERT berdasarkan kolom yang ada
                    $insert_columns = ['nama', 'email', 'username', 'password'];
                    $insert_values = [$nama, $email, $username, $hashed_password];

                    if ($role_exists) {
                        $insert_columns[] = 'role';
                        $insert_values[] = 'admin';
                    }

                    if (!empty($jabatan)) {
                        $insert_columns[] = 'jabatan';
                        $insert_values[] = $jabatan;
                    }

                    if ($no_hp_exists && !empty($no_hp)) {
                        $insert_columns[] = 'no_hp';
                        $insert_values[] = $no_hp;
                    }

                    if ($status_exists && !empty($_POST['status'])) {
                        $insert_columns[] = 'status';
                        $insert_values[] = $_POST['status'];
                    }

                    if ($created_at_exists) {
                        $insert_columns[] = 'created_at';
                        $insert_values[] = date('Y-m-d H:i:s');
                    }

                    $placeholders = str_repeat('?,', count($insert_values) - 1) . '?';
                    $sql = "INSERT INTO users (" . implode(', ', $insert_columns) . ") VALUES ($placeholders)";

                    $stmt = $pdo->prepare($sql);
                    $result = $stmt->execute($insert_values);

                    if ($result) {
                        // Redirect untuk mencegah resubmission dan modal muncul saat refresh
                        header('Location: tambah_admin.php?success=1');
                        exit();
                    } else {
                        $error_message = "Gagal menambahkan admin!";
                    }
                }
            } catch (PDOException $e) {
                $error_message = "Error: " . $e->getMessage();
            }
        }
    }
}

// Get list of existing admins
$admin_list = [];
try {
    // Cek kolom yang ada di tabel users
    $stmt = $pdo->query("SHOW COLUMNS FROM users");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $role_exists = in_array('role', $columns);
    $no_hp_exists = in_array('no_hp', $columns);
    $created_at_exists = in_array('created_at', $columns);
    $status_exists = in_array('status', $columns);

    // Buat query SELECT berdasarkan kolom yang ada
    $select_columns = ['id', 'nama', 'email', 'username'];

    if (in_array('jabatan', $columns)) {
        $select_columns[] = 'jabatan';
    }

    if ($no_hp_exists) {
        $select_columns[] = 'no_hp';
    }

    if (in_array('profile_picture', $columns)) {
        $select_columns[] = 'profile_picture';
    }

    if ($status_exists) {
        $select_columns[] = 'status';
    }

    if ($created_at_exists) {
        $select_columns[] = 'created_at';
    }

    $sql = "SELECT " . implode(', ', $select_columns) . " FROM users";

    if ($role_exists) {
        $sql .= " WHERE role = 'admin'";
    }

    if ($created_at_exists) {
        $sql .= " ORDER BY created_at DESC";
    } else {
        $sql .= " ORDER BY id DESC";
    }

    $stmt = $pdo->query($sql);
    $admin_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $admin_list = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Admin - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 20px;
            background: #34495e;
            border-bottom: 1px solid #3d566e;
        }

        .sidebar-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            margin: 0;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover {
            background: #34495e;
            color: white;
            border-left-color: #3498db;
            transform: translateX(5px);
            transition: all 0.3s ease;
        }

        .menu-item.active {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-left-color: #28a745;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.3);
        }

        .menu-item.active:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            border-left-color: #218838;
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }

        /* Special styling for Tambah Admin menu */
        .menu-item.tambah-admin {
            position: relative;
            overflow: hidden;
        }

        .menu-item.tambah-admin:before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(40, 167, 69, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .menu-item.tambah-admin:hover:before {
            left: 100%;
        }

        .menu-item.tambah-admin:hover {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border-left-color: #28a745;
            transform: translateX(8px);
            box-shadow: 0 4px 15px rgba(40, 167, 69, 0.4);
        }

        .menu-item.tambah-admin.active:hover {
            background: linear-gradient(135deg, #218838, #1e7e34);
            transform: translateX(10px);
            box-shadow: 0 6px 25px rgba(40, 167, 69, 0.5);
        }

        .menu-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 0;
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 30px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
        }

        /* Admin Profile Header Component */
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        }

        .admin-profile:hover {
            background: #f8f9fa;
        }

        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .admin-info {
            display: flex;
            flex-direction: column;
        }

        .admin-name {
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
        }

        .admin-role {
            font-size: 12px;
            color: #666;
        }

        .btn-dropdown {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .btn-dropdown:hover {
            background: #e9ecef;
        }

        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border-radius: 10px;
            z-index: 1000;
            border: 1px solid #e9ecef;
            overflow: hidden;
            margin-top: 5px;
        }

        .dropdown-menu.show {
            display: block;
            animation: dropdownSlide 0.3s ease-out;
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .dropdown-menu a:hover {
            background: #f8f9fa;
            color: #007bff;
        }

        .dropdown-menu a i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details span {
            display: block;
            font-size: 12px;
            color: #666;
        }

        /* Content */
        .content {
            padding: 30px;
        }

        /* Form Styles */
        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3498db;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
        }

        /* Alert Styles */
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 20px;
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }

        th:first-child {
            width: 60px;
            text-align: center;
        }

        th:nth-child(2) {
            width: 35%;
        }

        th:nth-child(3) {
            width: 18%;
        }

        th:nth-child(4) {
            width: 25%;
        }

        th:nth-child(5) {
            width: 15%;
            text-align: center;
        }

        th:last-child {
            width: 120px;
            text-align: center;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
            font-size: 14px;
        }

        td:first-child {
            text-align: center;
            font-weight: 600;
            color: #666;
            background: #f8f9fa;
        }

        td:last-child {
            text-align: center;
        }

        tr:hover {
            background: #f8f9fa;
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* User Info in Table */
        .user-info-table {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .user-avatar-table {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            overflow: hidden;
            flex-shrink: 0;
            border: 2px solid #e9ecef;
        }

        .user-details-table {
            flex: 1;
            min-width: 0;
        }

        .user-name-table {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 2px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-status-table {
            font-size: 11px;
            color: #28a745;
            font-weight: 500;
        }

        /* Jabatan Badge Styles */
        .jabatan-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            min-width: 80px;
            white-space: nowrap;
        }

        .jabatan-administrator {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            box-shadow: 0 2px 4px rgba(52, 152, 219, 0.3);
        }

        .jabatan-guru {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            box-shadow: 0 2px 4px rgba(39, 174, 96, 0.3);
        }

        .jabatan-staff {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            box-shadow: 0 2px 4px rgba(243, 156, 18, 0.3);
        }

        .jabatan-kepala-sekolah {
            background: linear-gradient(135deg, #8e44ad, #7d3c98);
            color: white;
            box-shadow: 0 2px 4px rgba(142, 68, 173, 0.3);
        }

        .jabatan-default {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            box-shadow: 0 2px 4px rgba(149, 165, 166, 0.3);
        }

        /* Status Badge Styles */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            min-width: 80px;
            white-space: nowrap;
        }

        .status-aktif {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            box-shadow: 0 2px 4px rgba(39, 174, 96, 0.3);
        }

        .status-tidak-aktif {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
        }

        .status-badge i {
            margin-right: 4px;
            font-size: 10px;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        /* Add Admin Button */
        .add-admin-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 15px 25px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3);
        }

        .add-admin-btn:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4);
        }

        .add-admin-btn i {
            font-size: 18px;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 20px 30px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h2 {
            margin: 0;
            font-size: 24px;
            font-weight: 600;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            background: none;
            border: none;
            padding: 0;
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s ease;
        }

        .close:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: rotate(90deg);
        }

        .modal-body {
            padding: 30px;
        }

        .modal-footer {
            padding: 20px 30px;
            border-top: 1px solid #e9ecef;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            background: #f8f9fa;
            border-radius: 0 0 15px 15px;
        }

        .btn-cancel {
            background: #6c757d;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-cancel:hover {
            background: #5a6268;
        }

        .btn-save {
            background: #28a745;
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-save:hover {
            background: #218838;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            margin-bottom: 10px;
            color: #495057;
        }

        .empty-state p {
            margin-bottom: 30px;
        }

        /* Action Buttons */
        .btn-action {
            padding: 8px 10px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
        }

        .btn-edit {
            background: #17a2b8;
            color: white;
        }

        .btn-edit:hover {
            background: #138496;
            transform: translateY(-1px);
        }

        .btn-delete {
            background: #dc3545;
            color: white;
        }

        .btn-delete:hover {
            background: #c82333;
            transform: translateY(-1px);
        }

        .btn-action i {
            font-size: 12px;
        }

        /* User Dropdown */
        .user-dropdown {
            position: relative;
            display: inline-block;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .user-info:hover {
            background: #f8f9fa;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background-color: white;
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border-radius: 10px;
            z-index: 1000;
            border: 1px solid #e9ecef;
            overflow: hidden;
            margin-top: 5px;
        }

        .dropdown-content.show {
            display: block;
            animation: dropdownSlide 0.3s ease-out;
        }

        @keyframes dropdownSlide {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-header {
            padding: 15px;
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            border-bottom: 1px solid #e9ecef;
        }

        .dropdown-header .user-name {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .dropdown-header .user-role {
            font-size: 12px;
            opacity: 0.8;
        }

        .dropdown-item {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-size: 14px;
        }

        .dropdown-item:hover {
            background: #f8f9fa;
            color: #007bff;
        }

        .dropdown-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        .dropdown-item.logout:hover {
            background: #f8d7da;
            color: #721c24;
        }

        .dropdown-divider {
            height: 1px;
            background: #e9ecef;
            margin: 5px 0;
        }

        .user-avatar-dropdown {
            width: 40px;
            height: 40px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            position: relative;
        }

        .user-avatar-dropdown::after {
            content: '';
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 8px;
            height: 8px;
            background: #28a745;
            border-radius: 50%;
            border: 2px solid white;
        }

        .dropdown-arrow {
            margin-left: 5px;
            transition: transform 0.3s ease;
            font-size: 12px;
            color: #666;
        }

        .user-dropdown.active .dropdown-arrow {
            transform: rotate(180deg);
        }
    </style>

    <script>
        // Define all functions in head to ensure they're available when HTML loads
        window.checkAndDeleteAdmin = function(adminId, adminName) {
            if (confirm('Apakah Anda yakin ingin menghapus admin "' + adminName + '"?\n\nTindakan ini tidak dapat dibatalkan!')) {
                window.deleteAdmin(adminId, adminName);
            }
        };

        window.deleteAdmin = function(adminId, adminName) {
            // Direct delete function
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';

            const adminIdInput = document.createElement('input');
            adminIdInput.type = 'hidden';
            adminIdInput.name = 'admin_id';
            adminIdInput.value = adminId;

            form.appendChild(actionInput);
            form.appendChild(adminIdInput);
            document.body.appendChild(form);
            form.submit();
        };

        window.toggleDropdown = function() {
            const dropdown = document.getElementById('userDropdown');
            const content = document.getElementById('dropdownContent');

            dropdown.classList.toggle('active');
            content.classList.toggle('show');
        };

        window.logout = function() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        };

        window.openModal = function() {
            // Reset to add mode
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Tambah Admin Baru';
            document.getElementById('formAction').value = 'add';
            document.getElementById('adminId').value = '';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Simpan Admin';

            // Show password fields for add mode
            document.getElementById('passwordRow').style.display = 'flex';
            document.getElementById('modal_password').required = true;
            document.getElementById('modal_confirm_password').required = true;

            document.getElementById('adminModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        };

        window.closeModal = function() {
            document.getElementById('adminModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            // Reset form
            document.getElementById('adminForm').reset();
        };

        window.editAdmin = function(adminId) {
            // Change modal to edit mode
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Admin';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('adminId').value = adminId;
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Admin';

            // Hide password fields for edit mode
            document.getElementById('passwordRow').style.display = 'none';
            document.getElementById('modal_password').required = false;
            document.getElementById('modal_confirm_password').required = false;

            // Fetch admin data
            fetch('get_admin_data.php?id=' + adminId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('modal_nama').value = data.admin.nama;
                        document.getElementById('modal_email').value = data.admin.email;
                        document.getElementById('modal_username').value = data.admin.username;
                        document.getElementById('modal_jabatan').value = data.admin.jabatan || '';
                        document.getElementById('modal_no_hp').value = data.admin.no_hp || '';
                        document.getElementById('modal_status').value = data.admin.status || 'aktif';

                        // Show modal
                        document.getElementById('adminModal').style.display = 'block';
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('Gagal mengambil data admin: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat mengambil data admin');
                });
        };

        // Make functions available globally without window prefix
        window.checkAndDeleteAdmin = window.checkAndDeleteAdmin;
        window.deleteAdmin = window.deleteAdmin;
        window.toggleDropdown = window.toggleDropdown;
        window.logout = window.logout;
        window.openModal = window.openModal;
        window.closeModal = window.closeModal;
        window.editAdmin = window.editAdmin;
    </script>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>SDIT Admin</h2>
                <p>Sistem Informasi Sekolah</p>
            </div>
            <nav class="sidebar-menu">
                <a href="data_siswa.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    Data Siswa
                </a>
                <a href="data_guru.php" class="menu-item">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Data Guru
                </a>
                <a href="kelola_absensi_guru.php" class="menu-item">
                    <i class="fas fa-clipboard-check"></i>
                    Kelola Absensi Guru
                </a>
                <a href="kelola_akun_guru.php" class="menu-item">
                    <i class="fas fa-user-cog"></i>
                    Kelola Akun Guru
                </a>
                <a href="transkrip.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    Transkrip Nilai
                </a>
                <a href="keuangan.php" class="menu-item">
                    <i class="fas fa-wallet"></i>
                    Keuangan
                </a>
                <a href="tambah_admin.php" class="menu-item active">
                    <i class="fas fa-user-plus"></i>
                    Tambah Admin
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Tambah Admin</h1>
                <?php renderAdminHeader('tambah_admin', $pdo); ?>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Header dengan Tombol Tambah -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <button class="add-admin-btn" onclick="openModal()">
                        <i class="fas fa-plus"></i>
                        Tambah Admin
                    </button>
                </div>

                <!-- Daftar Admin -->
                <div class="table-container">
                    <?php if (empty($admin_list)): ?>
                        <div class="empty-state">
                            <i class="fas fa-users-cog"></i>
                            <h3>Belum Ada Admin</h3>
                            <p>Belum ada administrator yang terdaftar dalam sistem.</p>
                        </div>
                    <?php else: ?>
                        <div class="table-header">
                            <h3><i class="fas fa-users-cog"></i> Daftar Admin (<?php echo count($admin_list); ?>)</h3>
                        </div>
                        <table>
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Nama</th>
                                    <th>Username</th>
                                    <th>Email</th>
                                    <?php if (!empty($admin_list) && isset($admin_list[0]['jabatan'])): ?>
                                        <th>Jabatan</th>
                                    <?php endif; ?>
                                    <?php if (!empty($admin_list) && isset($admin_list[0]['status'])): ?>
                                        <th>Status</th>
                                    <?php endif; ?>

                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $no = 1;
                                foreach ($admin_list as $admin):
                                ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td>
                                            <div class="user-info-table">
                                                <div class="user-avatar-table">
                                                    <?php
                                                    $profile_picture = $admin['profile_picture'] ?? '';
                                                    if (!empty($profile_picture) && file_exists('../uploads/profiles/' . $profile_picture)):
                                                    ?>
                                                        <img src="../uploads/profiles/<?php echo htmlspecialchars($profile_picture); ?>"
                                                             alt="Profile Picture" style="width: 100%; height: 100%; object-fit: cover;">
                                                    <?php else: ?>
                                                        <div style="width: 100%; height: 100%; background: #3498db; color: white; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 16px;">
                                                            <?php echo strtoupper(substr($admin['nama'], 0, 1)); ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="user-details-table">
                                                    <div class="user-name-table"><?php echo htmlspecialchars($admin['nama']); ?></div>
                                                    <?php if ($admin['id'] == $user_id): ?>
                                                        <div class="user-status-table">
                                                            <i class="fas fa-crown"></i> Anda
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($admin['username']); ?></td>
                                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <?php if (isset($admin['jabatan'])): ?>
                                            <td>
                                                <?php
                                                $jabatan = strtolower($admin['jabatan'] ?? '');
                                                $jabatan_class = 'jabatan-default';

                                                if (strpos($jabatan, 'administrator') !== false || strpos($jabatan, 'admin') !== false) {
                                                    $jabatan_class = 'jabatan-administrator';
                                                } elseif (strpos($jabatan, 'guru') !== false) {
                                                    $jabatan_class = 'jabatan-guru';
                                                } elseif (strpos($jabatan, 'staff') !== false) {
                                                    $jabatan_class = 'jabatan-staff';
                                                } elseif (strpos($jabatan, 'kepala') !== false) {
                                                    $jabatan_class = 'jabatan-kepala-sekolah';
                                                }
                                                ?>
                                                <span class="jabatan-badge <?php echo $jabatan_class; ?>">
                                                    <?php echo htmlspecialchars($admin['jabatan'] ?: 'Staff'); ?>
                                                </span>
                                            </td>
                                        <?php endif; ?>
                                        <?php if (isset($admin['status'])): ?>
                                            <td>
                                                <?php
                                                $status = $admin['status'] ?? 'aktif';
                                                $status_class = $status === 'aktif' ? 'status-aktif' : 'status-tidak-aktif';
                                                $status_icon = $status === 'aktif' ? 'fa-check-circle' : 'fa-times-circle';
                                                ?>
                                                <span class="status-badge <?php echo $status_class; ?>">
                                                    <i class="fas <?php echo $status_icon; ?>"></i>
                                                    <?php echo ucfirst(htmlspecialchars($status)); ?>
                                                </span>
                                            </td>
                                        <?php endif; ?>

                                        <td>
                                            <div style="display: flex; gap: 5px;">
                                                <?php if ($admin['id'] != $user_id): ?>
                                                    <button onclick="editAdmin(<?php echo $admin['id']; ?>)"
                                                            class="btn-action btn-edit"
                                                            title="Edit Admin">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button onclick="checkAndDeleteAdmin(<?php echo $admin['id']; ?>, '<?php echo htmlspecialchars($admin['nama']); ?>')"
                                                            class="btn-action btn-delete"
                                                            title="Hapus Admin">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                <?php else: ?>
                                                    <button onclick="editAdmin(<?php echo $admin['id']; ?>)"
                                                            class="btn-action btn-edit"
                                                            title="Edit Profil">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <span style="color: #666; font-size: 12px; padding: 8px;">
                                                        <i class="fas fa-crown"></i> Admin Aktif
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Admin -->
    <div id="adminModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle"><i class="fas fa-user-plus"></i> Tambah Admin Baru</h2>
                <button class="close" onclick="closeModal()">&times;</button>
            </div>
            <form method="POST" id="adminForm">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="admin_id" id="adminId" value="">
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_nama">Nama Lengkap *</label>
                            <input type="text" name="nama" id="modal_nama" required
                                   placeholder="Masukkan nama lengkap">
                        </div>
                        <div class="form-group">
                            <label for="modal_email">Email *</label>
                            <input type="email" name="email" id="modal_email" required
                                   placeholder="admin@example.com">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_username">Username *</label>
                            <input type="text" name="username" id="modal_username" required
                                   placeholder="Masukkan username">
                        </div>
                        <div class="form-group">
                            <label for="modal_jabatan">Jabatan *</label>
                            <select name="jabatan" id="modal_jabatan" required>
                                <option value="">Pilih Jabatan</option>
                                <option value="Administrator">Administrator</option>
                                <option value="Kepala Sekolah">Kepala Sekolah</option>
                                <option value="Wakil Kepala Sekolah">Wakil Kepala Sekolah</option>
                                <option value="Staff TU">Staff TU</option>
                                <option value="Operator">Operator</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row" id="passwordRow">
                        <div class="form-group">
                            <label for="modal_password">Password *</label>
                            <input type="password" name="password" id="modal_password"
                                   placeholder="Minimal 6 karakter">
                        </div>
                        <div class="form-group">
                            <label for="modal_confirm_password">Konfirmasi Password *</label>
                            <input type="password" name="confirm_password" id="modal_confirm_password"
                                   placeholder="Ulangi password">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_no_hp">No. HP</label>
                            <input type="text" name="no_hp" id="modal_no_hp"
                                   placeholder="08xxxxxxxxxx">
                        </div>
                        <div class="form-group">
                            <label for="modal_status">Status *</label>
                            <select name="status" id="modal_status" required>
                                <option value="">Pilih Status</option>
                                <option value="aktif">Aktif</option>
                                <option value="tidak_aktif">Tidak Aktif</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-cancel" onclick="closeModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn-save" id="submitBtn">
                        <i class="fas fa-save"></i> Simpan Admin
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Event listeners only - functions already defined in head
        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                window.closeModal();
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const content = document.getElementById('dropdownContent');

            if (dropdown && content && !dropdown.contains(event.target)) {
                dropdown.classList.remove('active');
                content.classList.remove('show');
            }
        });
    </script>
</body>
</html>
            // Check for relations first
            fetch('check_admin_relations.php?admin_id=' + adminId)
                .then(response => response.json())
                .then(data => {
                    if (data.has_relations) {
                        let message = 'Admin "' + adminName + '" memiliki data terkait:\n\n';
                        data.relations.forEach(relation => {
                            message += '• ' + relation + '\n';
                        });
                        message += '\nApakah Anda ingin mentransfer data tersebut ke admin lain sebelum menghapus?';

                        if (confirm(message)) {
                            // Redirect to transfer page
                            window.location.href = 'transfer_admin_data.php?admin_id=' + adminId;
                        }
                    } else {
                        // No relations, safe to delete directly
                        if (confirm('Apakah Anda yakin ingin menghapus admin "' + adminName + '"?\n\nTindakan ini tidak dapat dibatalkan!')) {
                            deleteAdmin(adminId, adminName);
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking relations:', error);
                    // Fallback to direct delete attempt
                    if (confirm('Apakah Anda yakin ingin menghapus admin "' + adminName + '"?\n\nTindakan ini tidak dapat dibatalkan!')) {
                        deleteAdmin(adminId, adminName);
                    }
                });
        };

        window.deleteAdmin = function(adminId, adminName) {
            // Direct delete function
            const form = document.createElement('form');
            form.method = 'POST';
            form.style.display = 'none';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'delete';

            const adminIdInput = document.createElement('input');
            adminIdInput.type = 'hidden';
            adminIdInput.name = 'admin_id';
            adminIdInput.value = adminId;

            form.appendChild(actionInput);
            form.appendChild(adminIdInput);
            document.body.appendChild(form);
            form.submit();
        };

        window.toggleDropdown = function() {
            const dropdown = document.getElementById('userDropdown');
            const content = document.getElementById('dropdownContent');

            dropdown.classList.toggle('active');
            content.classList.toggle('show');
        };

        window.logout = function() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        };

        // Modal functions
        window.openModal = function() {
            // Reset to add mode
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-user-plus"></i> Tambah Admin Baru';
            document.getElementById('formAction').value = 'add';
            document.getElementById('adminId').value = '';
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Simpan Admin';

            // Show password fields for add mode
            document.getElementById('passwordRow').style.display = 'flex';
            document.getElementById('modal_password').required = true;
            document.getElementById('modal_confirm_password').required = true;

            document.getElementById('adminModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        };

        window.closeModal = function() {
            document.getElementById('adminModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            // Reset form
            document.getElementById('adminForm').reset();
        };

        // Edit admin function
        window.editAdmin = function(adminId) {
            // Change modal to edit mode
            document.getElementById('modalTitle').innerHTML = '<i class="fas fa-edit"></i> Edit Admin';
            document.getElementById('formAction').value = 'edit';
            document.getElementById('adminId').value = adminId;
            document.getElementById('submitBtn').innerHTML = '<i class="fas fa-save"></i> Update Admin';

            // Hide password fields for edit mode
            document.getElementById('passwordRow').style.display = 'none';
            document.getElementById('modal_password').required = false;
            document.getElementById('modal_confirm_password').required = false;

            // Get admin data and populate form
            fetch('get_admin_data.php?id=' + adminId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('modal_nama').value = data.admin.nama || '';
                        document.getElementById('modal_email').value = data.admin.email || '';
                        document.getElementById('modal_username').value = data.admin.username || '';
                        document.getElementById('modal_jabatan').value = data.admin.jabatan || '';
                        document.getElementById('modal_no_hp').value = data.admin.no_hp || '';

                        // Open modal
                        document.getElementById('adminModal').style.display = 'block';
                        document.body.style.overflow = 'hidden';
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat mengambil data admin');
                });
        };


        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('adminModal');
            if (event.target == modal) {
                closeModal();
            }
        }

        // Close modal with Escape key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('userDropdown');
            const content = document.getElementById('dropdownContent');

            if (!dropdown.contains(event.target)) {
                dropdown.classList.remove('active');
                content.classList.remove('show');
            }
        });

        // Close dropdown when clicking on dropdown items
        document.querySelectorAll('.dropdown-item').forEach(item => {
            item.addEventListener('click', function(e) {
                if (!this.classList.contains('logout')) {
                    // Don't close for logout as it will redirect anyway
                    const dropdown = document.getElementById('userDropdown');
                    const content = document.getElementById('dropdownContent');
                    dropdown.classList.remove('active');
                    content.classList.remove('show');
                }
            });
        });

        // Form validation
        document.getElementById('adminForm').addEventListener('submit', function(e) {
            const password = document.getElementById('modal_password').value;
            const confirmPassword = document.getElementById('modal_confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password minimal 6 karakter!');
                return false;
            }

            // Show loading state
            const submitBtn = document.querySelector('.btn-save');
            const originalText = submitBtn.innerHTML;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
            submitBtn.disabled = true;

            // Re-enable after a delay if form submission fails
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });

        // Handle form submission result
        <?php if ($_SERVER['REQUEST_METHOD'] == 'POST' && $error_message): ?>
            // Error - keep modal open and restore form values
            openModal();
            <?php if (isset($_POST['nama'])): ?>
                document.getElementById('modal_nama').value = '<?php echo htmlspecialchars($_POST['nama']); ?>';
            <?php endif; ?>
            <?php if (isset($_POST['email'])): ?>
                document.getElementById('modal_email').value = '<?php echo htmlspecialchars($_POST['email']); ?>';
            <?php endif; ?>
            <?php if (isset($_POST['username'])): ?>
                document.getElementById('modal_username').value = '<?php echo htmlspecialchars($_POST['username']); ?>';
            <?php endif; ?>
            <?php if (isset($_POST['jabatan'])): ?>
                document.getElementById('modal_jabatan').value = '<?php echo htmlspecialchars($_POST['jabatan']); ?>';
            <?php endif; ?>
            <?php if (isset($_POST['no_hp'])): ?>
                document.getElementById('modal_no_hp').value = '<?php echo htmlspecialchars($_POST['no_hp']); ?>';
            <?php endif; ?>
        <?php endif; ?>

        // Handle success from GET parameter
        <?php if (isset($_GET['success'])): ?>
            // Success - scroll to top to show success message and clean URL
            setTimeout(function() {
                window.scrollTo(0, 0);
                // Clean URL by removing success parameter
                const url = new URL(window.location);
                url.searchParams.delete('success');
                window.history.replaceState({}, document.title, url.pathname);
            }, 100);
        <?php endif; ?>

        // Auto-hide success message after 5 seconds
        <?php if ($success_message): ?>
            setTimeout(function() {
                const successAlert = document.querySelector('.alert-success');
                if (successAlert) {
                    successAlert.style.transition = 'opacity 0.5s ease';
                    successAlert.style.opacity = '0';
                    setTimeout(function() {
                        successAlert.style.display = 'none';
                    }, 500);
                }
            }, 5000);
        <?php endif; ?>
    </script>
</body>
</html>
