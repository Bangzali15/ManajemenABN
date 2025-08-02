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
$current_page = 'kelola_akun_guru';

// Get user info from session
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null
];

// Get additional user info from database including profile picture
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $db_user_info = $stmt->fetch();
    if ($db_user_info) {
        $user_info = array_merge($user_info, $db_user_info);
    }
} catch (PDOException $e) {
    error_log("Error getting user info: " . $e->getMessage());
}

// Get teachers accounts data
$guru_accounts = [];
$search = isset($_GET['search']) ? $_GET['search'] : '';
$jabatan_filter = isset($_GET['jabatan']) ? $_GET['jabatan'] : '';

try {
    $query = "SELECT * FROM users WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (nama LIKE ? OR username LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($jabatan_filter)) {
        $query .= " AND jabatan = ?";
        $params[] = $jabatan_filter;
    }
    
    $query .= " ORDER BY created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $guru_accounts = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_accounts = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_account'])) {
        $account_id = $_POST['account_id'];
        $new_password = $_POST['new_password'];
        $status = $_POST['status'];
        
        try {
            if (!empty($new_password)) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ?, status = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $status, $account_id]);
                $success_message = "Password dan status akun berhasil diupdate!";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
                $stmt->execute([$status, $account_id]);
                $success_message = "Status akun berhasil diupdate!";
            }
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $guru_accounts = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_account'])) {
        $account_id = $_POST['account_id'];
        
        try {
            // Start transaction
            $pdo->beginTransaction();
            
            // Delete related records first to avoid foreign key constraint
            $stmt = $pdo->prepare("DELETE FROM ai_logs WHERE user_id = ?");
            $stmt->execute([$account_id]);
            
            // Delete user account
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$account_id]);
            
            // Commit transaction
            $pdo->commit();
            
            $success_message = "Akun berhasil dihapus!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $guru_accounts = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            // Rollback transaction on error
            $pdo->rollback();
            $error_message = "Error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Akun Guru - Admin Panel</title>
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
            z-index: 1000;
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

        .menu-item:hover,
        .menu-item.active {
            background: #007A0E;
            color: white;
            border-left-color: #007A0E;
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
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
        }

        /* Header Component Styles */
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .header-left .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #2c3e50;
            font-weight: 600;
        }

        .header-right {
            display: flex;
            align-items: center;
        }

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

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            overflow: hidden;
            position: relative;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .user-details {
            display: flex;
            flex-direction: column;
            line-height: 1.2;
        }

        .user-details .user-name {
            font-size: 14px;
            font-weight: 600;
            color: #2c3e50;
        }

        .user-details .user-role {
            font-size: 12px;
            color: #666;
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

        .dropdown-arrow {
            margin-left: 5px;
            transition: transform 0.3s ease;
            font-size: 12px;
            color: #666;
        }

        .user-dropdown.active .dropdown-arrow {
            transform: rotate(180deg);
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

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Search and Filter */
        .search-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: end;
        }

        .search-group {
            flex: 1;
        }

        .search-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .search-group input,
        .search-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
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

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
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
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
            font-size: 14px;
        }

        tr:hover {
            background: #f8f9fa;
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Status Badge Styles */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            min-width: 70px;
            white-space: nowrap;
        }

        .status-aktif {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            box-shadow: 0 2px 4px rgba(39, 174, 96, 0.3);
        }

        .status-nonaktif {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
        }

        .jabatan-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 500;
            text-align: center;
        }

        .jabatan-kepala {
            background: linear-gradient(135deg, #8e44ad, #9b59b6);
            color: white;
        }

        .jabatan-guru {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .jabatan-staff {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
        }

        .alert {
            padding: 12px;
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
            margin: 5% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #007A0E, #28a745);
            color: white;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close:hover {
            opacity: 0.7;
            transform: scale(1.1);
        }

        .modal-body {
            padding: 25px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-control:focus {
            outline: none;
            border-color: #007A0E;
            box-shadow: 0 0 0 2px rgba(0, 122, 14, 0.2);
        }

        .form-control[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
        }
    </style>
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
                <a href="kelola_akun_guru.php" class="menu-item active">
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
                <a href="tambah_admin.php" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    Tambah Admin
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="header-container">
                    <div class="header-left">
                        <h1><i class="fas fa-user-cog"></i> Kelola Akun Guru</h1>
                    </div>
                    <div class="header-right">
                        <div class="user-info">
                            <?php
                            // Get user profile picture (with fallback for missing columns)
                            try {
                                $stmt = $pdo->prepare("SELECT profile_picture, nama FROM users WHERE id = ?");
                                $stmt->execute([$user_id]);
                                $userProfile = $stmt->fetch(PDO::FETCH_ASSOC);
                            } catch(PDOException $e) {
                                // Fallback if columns don't exist yet
                                $userProfile = ['profile_picture' => null, 'nama' => null];
                            }

                            $profilePicture = 'assets/images/avatar/default.png';
                            if (!empty($userProfile['profile_picture']) && file_exists('../' . $userProfile['profile_picture'])) {
                                $profilePicture = '../' . $userProfile['profile_picture'];
                            }
                            ?>
                            <div class="user-dropdown">
                                <div class="user-info" onclick="toggleDropdown()">
                                    <img src="<?php echo $profilePicture; ?>" alt="Profile Picture" class="user-avatar">
                                    <div class="user-details">
                                        <div class="user-name"><?php echo htmlspecialchars($userProfile['nama'] ?? $user_info['nama']); ?></div>
                                        <div class="user-role"><?php echo htmlspecialchars($user_info['jabatan']); ?></div>
                                    </div>
                                    <i class="fas fa-chevron-down dropdown-arrow"></i>
                                </div>
                                <div class="dropdown-content" id="adminDropdown">
                                    <div class="dropdown-header">
                                        <div class="user-name"><?php echo htmlspecialchars($userProfile['nama'] ?? $user_info['nama']); ?></div>
                                        <div class="user-role"><?php echo htmlspecialchars($user_info['jabatan']); ?></div>
                                    </div>
                                    <a href="../profile.php" class="dropdown-item">
                                        <i class="fas fa-user"></i> Profile
                                    </a>
                                    <div class="dropdown-divider"></div>
                                    <button onclick="logout()" class="dropdown-item logout">
                                        <i class="fas fa-sign-out-alt"></i> Logout
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Search and Filter -->
                <form method="GET" class="search-filter">
                    <div class="search-group">
                        <label for="search">Cari Akun</label>
                        <input type="text" name="search" id="search" placeholder="Nama, username, atau email..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="search-group">
                        <label for="jabatan">Filter Jabatan</label>
                        <select name="jabatan" id="jabatan">
                            <option value="">Semua Jabatan</option>
                            <option value="Kepala Sekolah" <?php echo $jabatan_filter == 'Kepala Sekolah' ? 'selected' : ''; ?>>Kepala Sekolah</option>
                            <option value="Guru" <?php echo $jabatan_filter == 'Guru' ? 'selected' : ''; ?>>Guru</option>
                            <option value="Staff" <?php echo $jabatan_filter == 'Staff' ? 'selected' : ''; ?>>Staff</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </form>

                <!-- Accounts Data -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-user-cog"></i> Daftar Akun Terdaftar</h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($guru_accounts); ?> akun
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>Nama</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Jabatan</th>
                                <th>Tanggal Daftar</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($guru_accounts)): ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-user-cog"></i><br>
                                        <?php echo !empty($search) || !empty($jabatan_filter) ? 'Tidak ada akun yang sesuai dengan pencarian' : 'Belum ada akun terdaftar'; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($guru_accounts as $account): ?>
                                    <tr>
                                        <td>
                                            <div style="font-weight: 600; color: #2c3e50;">
                                                <?php echo htmlspecialchars($account['nama']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($account['username']); ?></td>
                                        <td><?php echo htmlspecialchars($account['email']); ?></td>
                                        <td>
                                            <?php
                                            $jabatan_class = 'jabatan-guru';
                                            if ($account['jabatan'] == 'Kepala Sekolah') {
                                                $jabatan_class = 'jabatan-kepala';
                                            } elseif ($account['jabatan'] == 'Staff') {
                                                $jabatan_class = 'jabatan-staff';
                                            }
                                            ?>
                                            <span class="jabatan-badge <?php echo $jabatan_class; ?>">
                                                <?php echo htmlspecialchars($account['jabatan']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y', strtotime($account['created_at'])); ?></td>
                                        <td>
                                            <?php
                                            $status = $account['status'] ?? 'aktif';
                                            $status_class = $status == 'aktif' ? 'status-aktif' : 'status-nonaktif';
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($status); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-primary btn-sm" onclick="openEditModal(<?php echo $account['id']; ?>, '<?php echo htmlspecialchars($account['username']); ?>', '<?php echo htmlspecialchars($account['nama']); ?>', '<?php echo ($account['status'] ?? 'aktif'); ?>')">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>
                                            <form method="POST" style="display: inline; margin-left: 5px;" onsubmit="return confirm('Yakin ingin menghapus akun ini?')">
                                                <input type="hidden" name="account_id" value="<?php echo $account['id']; ?>">
                                                <button type="submit" name="delete_account" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Account Modal -->
    <div id="editAccountModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-edit"></i> Edit Akun Guru</h3>
                <span class="close" onclick="closeEditModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="editAccountForm">
                    <input type="hidden" name="account_id" id="edit_account_id">
                    
                    <div class="form-group">
                        <label for="edit_nama">Nama Lengkap</label>
                        <input type="text" id="edit_nama" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_username">Username</label>
                        <input type="text" id="edit_username" class="form-control" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_password">Password Baru (kosongkan jika tidak ingin mengubah)</label>
                        <input type="password" name="new_password" id="edit_password" class="form-control" placeholder="Masukkan password baru...">
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status Akun</label>
                        <select name="status" id="edit_status" class="form-control" required>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Non-Aktif</option>
                        </select>
                    </div>
                    
                    <div style="text-align: center; margin-top: 25px;">
                        <button type="button" onclick="closeEditModal()" class="btn" style="background: #6c757d; color: white; margin-right: 10px;">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" name="update_account" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        // Header Component Functions
        function toggleDropdown() {
            const dropdown = document.getElementById('adminDropdown');
            const userDropdown = document.querySelector('.user-dropdown');
            
            if (dropdown) {
                dropdown.classList.toggle('show');
                if (userDropdown) {
                    userDropdown.classList.toggle('active');
                }
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('adminDropdown');
            const userInfo = document.querySelector('.user-info');
            const userDropdown = document.querySelector('.user-dropdown');
            
            if (dropdown && userInfo && !userInfo.contains(event.target)) {
                dropdown.classList.remove('show');
                if (userDropdown) {
                    userDropdown.classList.remove('active');
                }
            }
        });

        // Logout function
        function logout() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        }

        // Modal functions
        function openEditModal(accountId, username, nama, status) {
            document.getElementById('edit_account_id').value = accountId;
            document.getElementById('edit_username').value = username;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_status').value = status;
            document.getElementById('edit_password').value = '';
            
            document.getElementById('editAccountModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            document.getElementById('editAccountModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            document.getElementById('editAccountForm').reset();
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('editAccountModal');
            if (event.target == modal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>