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
$current_page = 'transkrip';

// Get user info from session
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transkrip Nilai - Admin Panel</title>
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

        /* Content Area */
        .content {
            padding: 30px;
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

        .coming-soon {
            text-align: center;
            padding: 60px 20px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .coming-soon i {
            font-size: 64px;
            color: #3498db;
            margin-bottom: 20px;
        }

        .coming-soon h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .coming-soon p {
            color: #666;
            font-size: 16px;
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
                <a href="kelola_akun_guru.php" class="menu-item">
                    <i class="fas fa-user-cog"></i>
                    Kelola Akun Guru
                </a>
                <a href="transkrip.php" class="menu-item active">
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
                        <h1><i class="fas fa-file-alt"></i> Transkrip Nilai</h1>
                    </div>
                    <div class="header-right">
                        <div class="admin-profile" onclick="toggleDropdown()">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user_info['nama'], 0, 1)); ?>
                            </div>
                            <div class="admin-info">
                                <div class="admin-name"><?php echo htmlspecialchars($user_info['nama']); ?></div>
                                <div class="admin-role"><?php echo htmlspecialchars($user_info['jabatan']); ?></div>
                            </div>
                            <button class="btn-dropdown">
                                <i class="fas fa-chevron-down"></i>
                            </button>
                            <div class="dropdown-menu" id="adminDropdown">
                                <a href="../profile.php"><i class="fas fa-user"></i> Profile</a>
                                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <div class="coming-soon">
                    <i class="fas fa-file-alt"></i>
                    <h2>Transkrip Nilai</h2>
                    <p>Fitur transkrip nilai sedang dalam pengembangan</p>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Header Component Functions
        function toggleDropdown() {
            const dropdown = document.getElementById('adminDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('adminDropdown');
            const profile = document.querySelector('.admin-profile');
            
            if (dropdown && profile && !profile.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });
    </script>
</body>
</html>