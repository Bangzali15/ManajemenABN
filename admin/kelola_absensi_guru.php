<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once 'includes/avatar_helper.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'kelola_absensi_guru';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

// Ensure absensi_guru table has all required columns
try {
    // Check and add missing columns if needed
    $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS keterangan_admin TEXT NULL");
    $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS foto_path VARCHAR(255) NULL");
    $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS updated_by INT NULL");
} catch (PDOException $e) {
    // Columns might already exist
}

// Get attendance data with filters
$absensi_data = [];
$tanggal_filter = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$guru_filter = isset($_GET['guru']) ? $_GET['guru'] : '';

try {
    $query = "
        SELECT a.*, g.nama as nama_guru, g.nip, g.status as status_guru, g.kelas, g.mata_pelajaran
        FROM absensi_guru a
        JOIN guru g ON a.guru_id = g.id
        WHERE 1=1
    ";
    $params = [];
    
    if (!empty($tanggal_filter)) {
        $query .= " AND DATE(a.tanggal) = ?";
        $params[] = $tanggal_filter;
    }
    
    if (!empty($status_filter)) {
        $query .= " AND a.status = ?";
        $params[] = $status_filter;
    }
    
    if (!empty($guru_filter)) {
        $query .= " AND a.guru_id = ?";
        $params[] = $guru_filter;
    }
    
    $query .= " ORDER BY a.tanggal DESC, a.waktu_masuk DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $absensi_data = $stmt->fetchAll();
    
} catch (PDOException $e) {
    $absensi_data = [];
}

// Get list of teachers for filter
$guru_list = [];
try {
    // Ensure guru table exists and has sample data
    $stmt = $pdo->query("SHOW TABLES LIKE 'guru'");
    if ($stmt->rowCount() == 0) {
        // Create guru table if it doesn't exist
        $sql = "
        CREATE TABLE guru (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(255) NOT NULL,
            nip VARCHAR(50) NULL,
            kelas VARCHAR(10) NULL,
            mata_pelajaran VARCHAR(100) NULL,
            status VARCHAR(50) DEFAULT 'guru',
            status_aktif ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
        ";
        $pdo->exec($sql);
        
        // Insert sample data
        $sample_guru = [
            ['Budi Santoso, S.Pd', '123456789', '1A', 'Matematika', 'walikelas'],
            ['Siti Nurhaliza, S.Pd', '123456790', '1B', 'Bahasa Indonesia', 'guru'],
            ['Ahmad Fauzi, S.Pd', '123456791', '2A', 'IPA', 'walikelas'],
            ['Dewi Sartika, S.Pd', '123456792', '2B', 'IPS', 'guru'],
            ['Rudi Hermawan, S.Pd', '123456793', '3A', 'Bahasa Inggris', 'walikelas'],
            ['Maya Sari, S.Pd', '123456794', '3B', 'Seni Budaya', 'guru']
        ];
        
        foreach ($sample_guru as $guru) {
            $stmt = $pdo->prepare("INSERT INTO guru (nama, nip, kelas, mata_pelajaran, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute($guru);
        }
    }
    
    $stmt = $pdo->query("SELECT id, nama, nip FROM guru WHERE status_aktif = 'aktif' ORDER BY nama");
    $guru_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_list = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $absensi_id = $_POST['absensi_id'];
        $new_status = $_POST['new_status'];
        $keterangan_admin = $_POST['keterangan_admin'];
        
        try {
            $stmt = $pdo->prepare("
                UPDATE absensi_guru 
                SET status = ?, keterangan_admin = ?, updated_by = ?, updated_at = NOW()
                WHERE id = ?
            ");
            $stmt->execute([$new_status, $keterangan_admin, $user_id, $absensi_id]);
            
            $success_message = "Status absensi berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $absensi_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['delete_absensi'])) {
        $absensi_id = $_POST['absensi_id'];
        
        try {
            // Get photo path before deleting
            $stmt = $pdo->prepare("SELECT foto_path FROM absensi_guru WHERE id = ?");
            $stmt->execute([$absensi_id]);
            $foto_data = $stmt->fetch();
            
            // Delete from database
            $stmt = $pdo->prepare("DELETE FROM absensi_guru WHERE id = ?");
            $stmt->execute([$absensi_id]);
            
            // Delete photo file if exists
            if ($foto_data && $foto_data['foto_path'] && file_exists('../' . $foto_data['foto_path'])) {
                unlink('../' . $foto_data['foto_path']);
            }
            
            $success_message = "Data absensi berhasil dihapus!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $absensi_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get attendance statistics
$stats = [];
try {
    $date_for_stats = $tanggal_filter ?: date('Y-m-d');
    
    // Total hadir hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'hadir'
    ");
    $stmt->execute([$date_for_stats]);
    $stats['hadir'] = $stmt->fetchColumn();
    
    // Total izin hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'izin'
    ");
    $stmt->execute([$date_for_stats]);
    $stats['izin'] = $stmt->fetchColumn();
    
    // Total sakit hari ini
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM absensi_guru 
        WHERE DATE(tanggal) = ? AND status = 'sakit'
    ");
    $stmt->execute([$date_for_stats]);
    $stats['sakit'] = $stmt->fetchColumn();
    
    // Total guru aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM guru WHERE status_aktif = 'aktif'");
    $stats['total_guru'] = $stmt->fetchColumn();
    
    $stats['alpha'] = $stats['total_guru'] - ($stats['hadir'] + $stats['izin'] + $stats['sakit']);
    
} catch (PDOException $e) {
    $stats = [
        'hadir' => 0,
        'izin' => 0,
        'sakit' => 0,
        'alpha' => 0,
        'total_guru' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Absensi Guru - Admin Panel</title>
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
        }

        .user-details span {
            font-size: 14px;
            color: #666;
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

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border-left: 4px solid #3498db;
        }

        .stat-card.success { border-left-color: #27ae60; }
        .stat-card.warning { border-left-color: #f39c12; }
        .stat-card.danger { border-left-color: #e74c3c; }
        .stat-card.info { border-left-color: #3498db; }

        .stat-number {
            font-size: 32px;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 14px;
            font-weight: 500;
        }

        /* Filter Section */
        .filter-section {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .filter-group input,
        .filter-group select {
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
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-success {
            background: #27ae60;
            color: white;
        }

        .btn-success:hover {
            background: #229954;
        }

        .btn-warning {
            background: #f39c12;
            color: white;
        }

        .btn-warning:hover {
            background: #e67e22;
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
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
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

        tr:hover {
            background: #f8f9fa;
        }

        tr:last-child td {
            border-bottom: none;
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

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-primary {
            background: #cce5ff;
            color: #004085;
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

        .photo-preview {
            width: 50px;
            height: 50px;
            border-radius: 5px;
            object-fit: cover;
            cursor: pointer;
        }

        .photo-modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.8);
        }

        .photo-modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            max-width: 90%;
            max-height: 90%;
        }

        .photo-modal img {
            width: 100%;
            height: auto;
            border-radius: 10px;
        }

        /* User Info in Table */
        .user-info-table {
            display: flex;
            align-items: center;
            gap: 12px;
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

        .close-modal {
            position: absolute;
            top: 15px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-modal:hover {
            color: #bbb;
        }

        .action-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .edit-form {
            display: none;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
        }

        .edit-form.active {
            display: block;
        }

        .edit-form select,
        .edit-form textarea {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
            margin-bottom: 10px;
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
                <a href="kelola_absensi_guru.php" class="menu-item active">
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
                <h1><i class="fas fa-clipboard-check"></i> Kelola Absensi Guru</h1>
                <?php renderAdminHeader('kelola_absensi_guru', $pdo); ?>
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

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $stats['hadir']; ?></div>
                        <div class="stat-label">Hadir</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $stats['izin']; ?></div>
                        <div class="stat-label">Izin</div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-number"><?php echo $stats['sakit']; ?></div>
                        <div class="stat-label">Sakit</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-number"><?php echo $stats['alpha']; ?></div>
                        <div class="stat-label">Alpha</div>
                    </div>
                </div>

                <!-- Filter Section -->
                <div class="filter-section">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-filter"></i> Filter Data Absensi
                    </h3>
                    <form method="GET">
                        <div class="filter-row">
                            <div class="filter-group">
                                <label for="tanggal">Tanggal</label>
                                <input type="date" name="tanggal" id="tanggal" value="<?php echo $tanggal_filter ?: date('Y-m-d'); ?>">
                            </div>
                            <div class="filter-group">
                                <label for="guru">Guru</label>
                                <select name="guru" id="guru">
                                    <option value="">Semua Guru</option>
                                    <?php foreach ($guru_list as $guru): ?>
                                        <option value="<?php echo $guru['id']; ?>" <?php echo $guru_filter == $guru['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($guru['nama'] . ' - ' . $guru['nip']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="filter-group">
                                <label for="status">Status</label>
                                <select name="status" id="status">
                                    <option value="">Semua Status</option>
                                    <option value="hadir" <?php echo $status_filter == 'hadir' ? 'selected' : ''; ?>>Hadir</option>
                                    <option value="izin" <?php echo $status_filter == 'izin' ? 'selected' : ''; ?>>Izin</option>
                                    <option value="sakit" <?php echo $status_filter == 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                    <option value="alpha" <?php echo $status_filter == 'alpha' ? 'selected' : ''; ?>>Alpha</option>
                                </select>
                            </div>
                            <div class="filter-group" style="justify-content: end; display: flex; align-items: end;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Report Section -->
                <div class="filter-section">
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
                        <i class="fas fa-chart-bar"></i> Laporan Absensi Guru
                    </h3>
                    <div class="filter-row">
                        <div class="filter-group">
                            <label for="report_type">Jenis Laporan</label>
                            <select id="report_type" onchange="toggleReportFields()">
                                <option value="daily">Laporan Harian</option>
                                <option value="monthly">Laporan Bulanan</option>
                                <option value="semester">Laporan Semester</option>
                            </select>
                        </div>
                        <div class="filter-group" id="daily_fields">
                            <label for="report_date">Tanggal</label>
                            <input type="date" id="report_date" value="<?php echo date('Y-m-d'); ?>">
                        </div>
                        <div class="filter-group" id="monthly_fields" style="display: none;">
                            <label for="report_month">Bulan</label>
                            <input type="month" id="report_month" value="<?php echo date('Y-m'); ?>">
                        </div>
                        <div class="filter-group" id="semester_fields" style="display: none;">
                            <label for="report_semester">Semester</label>
                            <select id="report_semester">
                                <option value="1">Semester 1 (Juli - Desember)</option>
                                <option value="2">Semester 2 (Januari - Juni)</option>
                            </select>
                        </div>
                        <div class="filter-group" id="year_field" style="display: none;">
                            <label for="report_year">Tahun</label>
                            <select id="report_year">
                                <?php for($y = date('Y'); $y >= date('Y')-3; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo $y == date('Y') ? 'selected' : ''; ?>><?php echo $y; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="filter-group" style="justify-content: end; display: flex; align-items: end;">
                            <button type="button" class="btn btn-success" onclick="generateReport()">
                                <i class="fas fa-file-pdf"></i> Generate Laporan
                            </button>
                        </div>
                    </div>
                </div>



                <!-- Attendance Data Table -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-list"></i> Data Absensi Guru</h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($absensi_data); ?> data
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Tanggal</th>
                                <th>Nama Guru</th>
                                <th>NIYAG</th>
                                <th>Kelas</th>
                                <th>Waktu Masuk</th>
                                <th>Jadwal Keluar</th>
                                <th>Status</th>
                                <th>Foto</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($absensi_data)): ?>
                                <tr>
                                    <td colspan="10" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-clipboard-check"></i><br>
                                        Tidak ada data absensi untuk filter yang dipilih
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($absensi_data as $absensi): ?>
                                    <tr>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($absensi['tanggal'])); ?></td>
                                        <td>
                                            <div class="user-info-table">
                                                <div class="user-details-table">
                                                    <div class="user-name-table"><?php echo htmlspecialchars($absensi['nama_guru']); ?></div>
                                                    <div style="font-size: 11px; color: #666;">
                                                        <?php echo htmlspecialchars($absensi['mata_pelajaran'] ?? 'Guru Kelas'); ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($absensi['nip'] ?? '-'); ?></td>
                                        <td><?php echo htmlspecialchars($absensi['kelas'] ?? '-'); ?></td>
                                        <td><?php echo $absensi['waktu_masuk'] ? date('H:i', strtotime($absensi['waktu_masuk'])) : '-'; ?></td>
                                        <td><?php echo $absensi['jadwal_keluar'] ? date('H:i', strtotime($absensi['jadwal_keluar'])) : '-'; ?></td>
                                        <td>
                                            <span class="badge badge-<?php
                                                switch($absensi['status']) {
                                                    case 'hadir': echo 'success'; break;
                                                    case 'izin': echo 'warning'; break;
                                                    case 'sakit': echo 'info'; break;
                                                    case 'alpha': echo 'danger'; break;
                                                    default: echo 'secondary';
                                                }
                                            ?>">
                                                <?php echo strtoupper($absensi['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($absensi['foto_path']): ?>
                                                <img src="../<?php echo $absensi['foto_path']; ?>" alt="Foto Absensi" class="photo-preview" onclick="openPhotoModal('../<?php echo $absensi['foto_path']; ?>')">
                                            <?php else: ?>
                                                <span style="color: #999; font-size: 12px;">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <button type="button" class="btn btn-warning btn-sm" onclick="toggleEditForm(<?php echo $absensi['id']; ?>)">
                                                    <i class="fas fa-edit"></i> Edit
                                                </button>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Yakin ingin menghapus data absensi ini?')">
                                                    <input type="hidden" name="absensi_id" value="<?php echo $absensi['id']; ?>">
                                                    <button type="submit" name="delete_absensi" class="btn btn-danger btn-sm">
                                                        <i class="fas fa-trash"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>

                                            <!-- Edit Form -->
                                            <div id="edit-form-<?php echo $absensi['id']; ?>" class="edit-form">
                                                <form method="POST">
                                                    <input type="hidden" name="absensi_id" value="<?php echo $absensi['id']; ?>">
                                                    <select name="new_status" required>
                                                        <option value="hadir" <?php echo $absensi['status'] == 'hadir' ? 'selected' : ''; ?>>Hadir</option>
                                                        <option value="izin" <?php echo $absensi['status'] == 'izin' ? 'selected' : ''; ?>>Izin</option>
                                                        <option value="sakit" <?php echo $absensi['status'] == 'sakit' ? 'selected' : ''; ?>>Sakit</option>
                                                        <option value="alpha" <?php echo $absensi['status'] == 'alpha' ? 'selected' : ''; ?>>Alpha</option>
                                                    </select>
                                                    <textarea name="keterangan_admin" placeholder="Keterangan admin..." rows="2"><?php echo htmlspecialchars($absensi['keterangan_admin'] ?? ''); ?></textarea>
                                                    <div style="display: flex; gap: 10px;">
                                                        <button type="submit" name="update_status" class="btn btn-success btn-sm">
                                                            <i class="fas fa-save"></i> Simpan
                                                        </button>
                                                        <button type="button" class="btn btn-secondary btn-sm" onclick="toggleEditForm(<?php echo $absensi['id']; ?>)">
                                                            <i class="fas fa-times"></i> Batal
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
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

    <!-- Photo Modal -->
    <div id="photoModal" class="photo-modal">
        <span class="close-modal" onclick="closePhotoModal()">&times;</span>
        <div class="photo-modal-content">
            <img id="modalPhoto" src="" alt="Foto Absensi">
        </div>
    </div>

    <script>
        // Photo modal functions
        function openPhotoModal(photoSrc) {
            document.getElementById('modalPhoto').src = photoSrc;
            document.getElementById('photoModal').style.display = 'block';
        }

        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('photoModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }

        // Edit form toggle
        function toggleEditForm(absensiId) {
            const editForm = document.getElementById('edit-form-' + absensiId);
            if (editForm.classList.contains('active')) {
                editForm.classList.remove('active');
            } else {
                // Close all other edit forms
                const allEditForms = document.querySelectorAll('.edit-form');
                allEditForms.forEach(form => form.classList.remove('active'));

                // Open this edit form
                editForm.classList.add('active');
            }
        }

        // Report functions
        function toggleReportFields() {
            const reportType = document.getElementById('report_type').value;
            const dailyFields = document.getElementById('daily_fields');
            const monthlyFields = document.getElementById('monthly_fields');
            const semesterFields = document.getElementById('semester_fields');
            const yearField = document.getElementById('year_field');
            
            if (reportType === 'daily') {
                dailyFields.style.display = 'block';
                monthlyFields.style.display = 'none';
                semesterFields.style.display = 'none';
                yearField.style.display = 'none';
            } else if (reportType === 'monthly') {
                dailyFields.style.display = 'none';
                monthlyFields.style.display = 'block';
                semesterFields.style.display = 'none';
                yearField.style.display = 'none';
            } else {
                dailyFields.style.display = 'none';
                monthlyFields.style.display = 'none';
                semesterFields.style.display = 'block';
                yearField.style.display = 'block';
            }
        }

        function generateReport() {
            const reportType = document.getElementById('report_type').value;
            let url = 'laporan_absensi_guru.php?type=' + reportType;
            
            if (reportType === 'daily') {
                const date = document.getElementById('report_date').value;
                url += '&date=' + date;
            } else if (reportType === 'monthly') {
                const month = document.getElementById('report_month').value;
                url += '&month=' + month;
            } else {
                const semester = document.getElementById('report_semester').value;
                const year = document.getElementById('report_year').value;
                url += '&semester=' + semester + '&year=' + year;
            }
            
            window.open(url, '_blank');
        }

        // Auto-refresh every 30 seconds
        setInterval(function() {
            // Only refresh if no edit forms are open
            const activeEditForms = document.querySelectorAll('.edit-form.active');
            if (activeEditForms.length === 0) {
                location.reload();
            }
        }, 30000);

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
