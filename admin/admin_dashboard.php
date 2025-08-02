<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'dashboard';

// Debug session data
error_log("Admin Dashboard - Session Data: " . print_r($_SESSION, true));
error_log("Admin Dashboard - User ID: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("Admin Dashboard - User Email: " . ($_SESSION['user_email'] ?? 'not set'));

// Get user info from session
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null
];

// Get dashboard statistics
$stats = [];
try {
    // Total siswa aktif
    $stmt = $pdo->query("SELECT COUNT(*) FROM siswa WHERE status = 'aktif'");
    $stats['total_siswa'] = $stmt->fetchColumn();

    // Total kelas
    $stmt = $pdo->query("SELECT COUNT(DISTINCT kelas) FROM siswa WHERE status = 'aktif'");
    $stats['total_kelas'] = $stmt->fetchColumn();

    // Siswa hadir hari ini
    $stmt = $pdo->query("SELECT COUNT(*) FROM absensi WHERE tanggal = CURDATE() AND status = 'hadir'");
    $stats['hadir_hari_ini'] = $stmt->fetchColumn();

    // Total transaksi keuangan bulan ini
    $stmt = $pdo->query("
        SELECT COUNT(*) FROM keuangan_siswa
        WHERE MONTH(created_at) = MONTH(CURDATE())
        AND YEAR(created_at) = YEAR(CURDATE())
    ");
    $stats['transaksi_bulan_ini'] = $stmt->fetchColumn();

} catch (PDOException $e) {
    $stats = [
        'total_siswa' => 0,
        'total_kelas' => 0,
        'hadir_hari_ini' => 0,
        'transaksi_bulan_ini' => 0
    ];
}

// Get student progress data
$perkembangan_data = [];
try {
    // Siswa dengan prestasi terbaik (berdasarkan absensi dan pembayaran)
    $stmt = $pdo->query("
        SELECT s.nama, s.kelas,
               COUNT(a.id) as total_hadir,
               COUNT(k.id) as total_bayar,
               (COUNT(a.id) * 0.6 + COUNT(k.id) * 0.4) as skor_progress
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND a.status = 'hadir'
            AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        LEFT JOIN keuangan_siswa k ON s.id = k.siswa_id
            AND k.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE s.status = 'aktif'
        GROUP BY s.id, s.nama, s.kelas
        ORDER BY skor_progress DESC
        LIMIT 10
    ");
    $perkembangan_data['prestasi_terbaik'] = $stmt->fetchAll();

    // Siswa yang perlu perhatian (absensi rendah)
    $stmt = $pdo->query("
        SELECT s.nama, s.kelas,
               COUNT(a.id) as total_hadir,
               (30 - COUNT(a.id)) as hari_tidak_hadir
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND a.status = 'hadir'
            AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE s.status = 'aktif'
        GROUP BY s.id, s.nama, s.kelas
        HAVING total_hadir < 20
        ORDER BY total_hadir ASC
        LIMIT 10
    ");
    $perkembangan_data['perlu_perhatian'] = $stmt->fetchAll();

    // Statistik per kelas
    $stmt = $pdo->query("
        SELECT s.kelas,
               COUNT(DISTINCT s.id) as total_siswa,
               COUNT(DISTINCT a.siswa_id) as siswa_aktif_hadir,
               COUNT(DISTINCT k.siswa_id) as siswa_bayar,
               ROUND(COUNT(DISTINCT a.siswa_id) / COUNT(DISTINCT s.id) * 100, 1) as persentase_kehadiran
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id AND a.status = 'hadir'
            AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        LEFT JOIN keuangan_siswa k ON s.id = k.siswa_id
            AND k.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE s.status = 'aktif'
        GROUP BY s.kelas
        ORDER BY s.kelas
    ");
    $perkembangan_data['statistik_kelas'] = $stmt->fetchAll();

} catch (PDOException $e) {
    $perkembangan_data = [
        'prestasi_terbaik' => [],
        'perlu_perhatian' => [],
        'statistik_kelas' => []
    ];
}

// Get class data for dashboard
$kelas_list = [];
$kelas_count = [];
try {
    $stmt = $pdo->query("
        SELECT kelas, COUNT(*) as jumlah
        FROM siswa
        WHERE status = 'aktif'
        GROUP BY kelas
        ORDER BY kelas
    ");
    $kelas_data = $stmt->fetchAll();

    foreach ($kelas_data as $data) {
        $kelas_list[] = $data['kelas'];
        $kelas_count[$data['kelas']] = $data['jumlah'];
    }
} catch (PDOException $e) {
    $kelas_list = [];
    $kelas_count = [];
}

// Get chart data for perkembangan siswa
$chart_data = [];
try {
    // Data kehadiran per hari untuk 30 hari terakhir
    $stmt = $pdo->query("
        SELECT
            DATE(a.tanggal) as tanggal,
            s.kelas,
            COUNT(DISTINCT CASE WHEN a.status = 'hadir' THEN a.siswa_id END) as hadir,
            COUNT(DISTINCT s.id) as total_siswa
        FROM siswa s
        LEFT JOIN absensi a ON s.id = a.siswa_id
            AND a.tanggal >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
        WHERE s.status = 'aktif'
        GROUP BY DATE(a.tanggal), s.kelas
        ORDER BY tanggal DESC, s.kelas
    ");
    $attendance_data = $stmt->fetchAll();

    // Organize data by date and class
    foreach ($attendance_data as $data) {
        if ($data['tanggal']) {
            $chart_data[$data['tanggal']][$data['kelas']] = [
                'hadir' => $data['hadir'],
                'total' => $data['total_siswa'],
                'percentage' => $data['total_siswa'] > 0 ? round(($data['hadir'] / $data['total_siswa']) * 100, 1) : 0
            ];
        }
    }

} catch (PDOException $e) {
    $chart_data = [];
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Aplikasi Guru SD</title>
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

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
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

        /* Welcome Section */
        .welcome-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .welcome-section h2 {
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .welcome-section p {
            color: #7f8c8d;
            font-size: 16px;
        }

        /* Menu Shortcuts */
        .menu-shortcuts {
            margin-bottom: 30px;
        }

        /* Shortcuts Grid */
        .shortcuts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .shortcut-btn {
            background: white;
            border: none;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-decoration: none;
            color: #2c3e50;
            transition: all 0.3s ease;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .shortcut-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            color: #2c3e50;
        }

        .shortcut-btn i {
            font-size: 24px;
            color: #3498db;
        }

        .shortcut-btn.perkembangan i {
            color: #e74c3c;
        }

        .shortcut-btn span {
            font-weight: 500;
            font-size: 14px;
        }

        /* Section Title */
        .section-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 15px;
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
            width: 95%;
            max-width: 1200px;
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
            background: linear-gradient(135deg, #e74c3c, #c0392b);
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

        /* Class Grid */
        .class-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .class-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }

        .class-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }

        .class-name {
            font-weight: 600;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .class-count {
            font-size: 24px;
            font-weight: bold;
            color: #3498db;
            margin-bottom: 15px;
        }

        .class-btn {
            background: #3498db;
            color: white;
            padding: 8px 16px;
            border-radius: 5px;
            text-decoration: none;
            font-size: 12px;
            transition: all 0.3s ease;
        }

        .class-btn:hover {
            background: #2980b9;
            color: white;
        }

        /* Perkembangan Button */
        .perkembangan-btn {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(231, 76, 60, 0.3);
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0 auto;
        }

        .perkembangan-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(231, 76, 60, 0.4);
        }

        .perkembangan-btn i {
            font-size: 18px;
        }

        /* Chart Container */
        .chart-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .chart-header {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chart-title {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 18px;
            font-weight: 600;
        }

        .chart-controls {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .kelas-select, .period-select {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid rgba(255, 255, 255, 0.3);
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 14px;
            cursor: pointer;
        }

        .kelas-select option, .period-select option {
            background: #2c3e50;
            color: white;
        }

        .chart-content {
            padding: 25px;
            position: relative;
        }

        .chart-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            padding: 20px 25px;
            background: #f8f9fa;
            border-top: 1px solid #ecf0f1;
        }

        .stat-item {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 20px;
        }

        .stat-info {
            flex: 1;
        }

        .stat-value {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 12px;
            color: #7f8c8d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Progress Cards */
        .progress-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .progress-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .progress-header {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 15px 20px;
            font-weight: 600;
        }

        .progress-content {
            padding: 20px;
        }

        .student-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #ecf0f1;
        }

        .student-item:last-child {
            border-bottom: none;
        }

        .student-info {
            flex: 1;
        }

        .student-name {
            font-weight: 500;
            color: #2c3e50;
        }

        .student-class {
            font-size: 12px;
            color: #7f8c8d;
        }

        .progress-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-excellent {
            background: #d4edda;
            color: #155724;
        }

        .badge-good {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-average {
            background: #fff3cd;
            color: #856404;
        }

        .badge-poor {
            background: #f8d7da;
            color: #721c24;
        }

    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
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
                <h1>Dashboard</h1>
                <div class="user-info">
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                    </div>
                    <div class="user-details">
                        <div style="font-weight: 600;"><?php echo htmlspecialchars($user_info['nama'] ?? 'Admin'); ?></div>
                        <span><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></span>
                    </div>
                </div>
            </div>

            <!-- Content -->
            <div class="content">
                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $stats['total_siswa']; ?></div>
                        <div class="stat-label">Total Siswa</div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-number"><?php echo $stats['total_kelas']; ?></div>
                        <div class="stat-label">Total Kelas</div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-number"><?php echo $stats['hadir_hari_ini']; ?></div>
                        <div class="stat-label">Hadir Hari Ini</div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-number"><?php echo $stats['transaksi_bulan_ini']; ?></div>
                        <div class="stat-label">Transaksi Bulan Ini</div>
                    </div>
                </div>

                <!-- Grafik Perkembangan Siswa -->
                <div class="chart-container">
                    <div class="chart-header">
                        <div class="chart-title">
                            <i class="fas fa-chart-line"></i>
                            Perkembangan Siswa
                        </div>
                        <div class="chart-controls">
                            <select id="kelasFilter" onchange="updateChart()" class="kelas-select">
                                <option value="all">Semua Kelas</option>
                                <?php foreach ($kelas_list as $kelas): ?>
                                    <option value="<?php echo htmlspecialchars($kelas); ?>">Kelas <?php echo htmlspecialchars($kelas); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="periodFilter" onchange="updateChart()" class="period-select">
                                <option value="7">7 Hari Terakhir</option>
                                <option value="30" selected>30 Hari Terakhir</option>
                                <option value="90">3 Bulan Terakhir</option>
                            </select>
                        </div>
                    </div>
                    <div class="chart-content">
                        <canvas id="perkembanganChart" width="800" height="400"></canvas>
                    </div>
                    <div class="chart-stats">
                        <div class="stat-item">
                            <div class="stat-icon" style="background: #3498db;">
                                <i class="fas fa-user-check"></i>
                            </div>
                            <div class="stat-info">
                                <div class="stat-value" id="avgKehadiran">0%</div>
                                <div class="stat-label">Rata-rata Kehadiran</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon" style="background: #27ae60;">
                                <i class="fas fa-trophy"></i>
                            </div>
                            <div class="stat-info">
                                <div class="stat-value" id="topPerformer">-</div>
                                <div class="stat-label">Siswa Terbaik</div>
                            </div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-icon" style="background: #e74c3c;">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <div class="stat-info">
                                <div class="stat-value" id="needAttention">0</div>
                                <div class="stat-label">Perlu Perhatian</div>
                            </div>
                        </div>
                    </div>
                </div>




        </div>
    </div>



    <!-- Modal Perkembangan Siswa -->
    <div id="perkembanganModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-chart-line"></i> Perkembangan Siswa</h3>
                <span class="close" onclick="closePerkembanganModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div class="progress-grid">
                    <!-- Prestasi Terbaik -->
                    <div class="progress-card">
                        <div class="progress-header">
                            <i class="fas fa-trophy"></i> Prestasi Terbaik (30 Hari Terakhir)
                        </div>
                        <div class="progress-content">
                            <?php if (!empty($perkembangan_data['prestasi_terbaik'])): ?>
                                <?php foreach ($perkembangan_data['prestasi_terbaik'] as $siswa): ?>
                                    <div class="student-item">
                                        <div class="student-info">
                                            <div class="student-name"><?php echo htmlspecialchars($siswa['nama']); ?></div>
                                            <div class="student-class">Kelas <?php echo htmlspecialchars($siswa['kelas']); ?></div>
                                        </div>
                                        <div class="progress-badge badge-excellent">
                                            Skor: <?php echo number_format($siswa['skor_progress'], 1); ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; color: #7f8c8d; padding: 20px;">
                                    <i class="fas fa-info-circle"></i><br>
                                    Belum ada data prestasi
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Perlu Perhatian -->
                    <div class="progress-card">
                        <div class="progress-header" style="background: linear-gradient(135deg, #e74c3c, #c0392b);">
                            <i class="fas fa-exclamation-triangle"></i> Perlu Perhatian
                        </div>
                        <div class="progress-content">
                            <?php if (!empty($perkembangan_data['perlu_perhatian'])): ?>
                                <?php foreach ($perkembangan_data['perlu_perhatian'] as $siswa): ?>
                                    <div class="student-item">
                                        <div class="student-info">
                                            <div class="student-name"><?php echo htmlspecialchars($siswa['nama']); ?></div>
                                            <div class="student-class">Kelas <?php echo htmlspecialchars($siswa['kelas']); ?></div>
                                        </div>
                                        <div class="progress-badge badge-poor">
                                            Hadir: <?php echo $siswa['total_hadir']; ?>/30 hari
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div style="text-align: center; color: #7f8c8d; padding: 20px;">
                                    <i class="fas fa-check-circle"></i><br>
                                    Semua siswa dalam kondisi baik
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Statistik Per Kelas -->
                <div class="progress-card">
                    <div class="progress-header" style="background: linear-gradient(135deg, #27ae60, #229954);">
                        <i class="fas fa-chart-bar"></i> Statistik Per Kelas (7 Hari Terakhir)
                    </div>
                    <div class="progress-content">
                        <?php if (!empty($perkembangan_data['statistik_kelas'])): ?>
                            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                                <?php foreach ($perkembangan_data['statistik_kelas'] as $kelas): ?>
                                    <div style="background: #f8f9fa; padding: 15px; border-radius: 8px; border-left: 4px solid #3498db;">
                                        <div style="font-weight: 600; color: #2c3e50; margin-bottom: 8px;">
                                            Kelas <?php echo htmlspecialchars($kelas['kelas']); ?>
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 5px;">
                                            Total Siswa: <?php echo $kelas['total_siswa']; ?>
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d; margin-bottom: 5px;">
                                            Kehadiran: <?php echo $kelas['persentase_kehadiran']; ?>%
                                        </div>
                                        <div style="font-size: 12px; color: #7f8c8d;">
                                            Pembayaran: <?php echo $kelas['siswa_bayar']; ?> siswa
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div style="text-align: center; color: #7f8c8d; padding: 20px;">
                                <i class="fas fa-info-circle"></i><br>
                                Belum ada data statistik kelas
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="text-align: center; margin-top: 20px;">
                    <button onclick="closePerkembanganModal()" class="shortcut-btn" style="background: #6c757d; color: white; max-width: 200px;">
                        <i class="fas fa-times"></i>
                        <span>Tutup</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Chart data from PHP
        const chartData = <?php echo json_encode($chart_data); ?>;
        const kelasList = <?php echo json_encode($kelas_list); ?>;

        let perkembanganChart;

        // Initialize Chart
        function initChart() {
            const ctx = document.getElementById('perkembanganChart').getContext('2d');

            perkembanganChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: [],
                    datasets: []
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                usePointStyle: true,
                                padding: 20
                            }
                        },
                        tooltip: {
                            mode: 'index',
                            intersect: false,
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            },
                            ticks: {
                                callback: function(value) {
                                    return value + '%';
                                }
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    },
                    interaction: {
                        mode: 'nearest',
                        axis: 'x',
                        intersect: false
                    }
                }
            });

            updateChart();
        }

        // Update chart based on filters
        function updateChart() {
            const kelasFilter = document.getElementById('kelasFilter').value;
            const periodFilter = parseInt(document.getElementById('periodFilter').value);

            // Get dates for the period
            const dates = [];
            for (let i = periodFilter - 1; i >= 0; i--) {
                const date = new Date();
                date.setDate(date.getDate() - i);
                dates.push(date.toISOString().split('T')[0]);
            }

            // Prepare datasets
            const datasets = [];
            const colors = ['#e74c3c', '#3498db', '#27ae60', '#f39c12', '#9b59b6', '#1abc9c'];

            if (kelasFilter === 'all') {
                // Show all classes
                kelasList.forEach((kelas, index) => {
                    const data = dates.map(date => {
                        if (chartData[date] && chartData[date][kelas]) {
                            return chartData[date][kelas].percentage;
                        }
                        return 0;
                    });

                    datasets.push({
                        label: 'Kelas ' + kelas,
                        data: data,
                        borderColor: colors[index % colors.length],
                        backgroundColor: colors[index % colors.length] + '20',
                        borderWidth: 3,
                        fill: false,
                        tension: 0.4
                    });
                });
            } else {
                // Show specific class
                const data = dates.map(date => {
                    if (chartData[date] && chartData[date][kelasFilter]) {
                        return chartData[date][kelasFilter].percentage;
                    }
                    return 0;
                });

                datasets.push({
                    label: 'Kelas ' + kelasFilter,
                    data: data,
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
                });
            }

            // Update chart
            perkembanganChart.data.labels = dates.map(date => {
                const d = new Date(date);
                return d.getDate() + '/' + (d.getMonth() + 1);
            });
            perkembanganChart.data.datasets = datasets;
            perkembanganChart.update();

            // Update stats
            updateChartStats();
        }

        // Update statistics
        function updateChartStats() {
            const kelasFilter = document.getElementById('kelasFilter').value;
            const periodFilter = parseInt(document.getElementById('periodFilter').value);

            let totalKehadiran = 0;
            let totalDays = 0;
            let topPerformer = '';
            let maxPercentage = 0;
            let needAttention = 0;

            // Calculate statistics
            Object.keys(chartData).forEach(date => {
                if (kelasFilter === 'all') {
                    Object.keys(chartData[date]).forEach(kelas => {
                        const data = chartData[date][kelas];
                        totalKehadiran += data.percentage;
                        totalDays++;

                        if (data.percentage > maxPercentage) {
                            maxPercentage = data.percentage;
                            topPerformer = 'Kelas ' + kelas;
                        }

                        if (data.percentage < 70) {
                            needAttention++;
                        }
                    });
                } else {
                    if (chartData[date][kelasFilter]) {
                        const data = chartData[date][kelasFilter];
                        totalKehadiran += data.percentage;
                        totalDays++;

                        if (data.percentage > maxPercentage) {
                            maxPercentage = data.percentage;
                            topPerformer = 'Kelas ' + kelasFilter;
                        }

                        if (data.percentage < 70) {
                            needAttention++;
                        }
                    }
                }
            });

            const avgKehadiran = totalDays > 0 ? (totalKehadiran / totalDays).toFixed(1) : 0;

            document.getElementById('avgKehadiran').textContent = avgKehadiran + '%';
            document.getElementById('topPerformer').textContent = topPerformer || '-';
            document.getElementById('needAttention').textContent = needAttention;
        }

        // Real-time updates
        function updateStats() {
            fetch('?ajax=stats')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('total-siswa').textContent = data.total_siswa;
                    document.getElementById('rata-nilai').textContent = data.rata_nilai;
                    document.getElementById('wellness-rendah').textContent = data.wellness_rendah;
                    document.getElementById('belum-bayar').textContent = data.belum_bayar;
                    document.getElementById('hadir-hari-ini').textContent = data.hadir_hari_ini;
                })
                .catch(error => console.error('Error updating stats:', error));
        }

        function updateActivities() {
            fetch('?ajax=recent_activities')
                .then(response => response.json())
                .then(activities => {
                    const activityList = document.getElementById('activity-list');
                    activityList.innerHTML = '';

                    activities.forEach(activity => {
                        const activityItem = document.createElement('div');
                        activityItem.className = 'activity-item';

                        let iconClass = 'fas fa-info';
                        let iconBg = '#666';

                        if (activity.type === 'attendance') {
                            iconClass = 'fas fa-user-check';
                            iconBg = '#4CAF50';
                        } else if (activity.type === 'grade') {
                            iconClass = 'fas fa-star';
                            iconBg = '#2196F3';
                        } else if (activity.type === 'wellness') {
                            iconClass = 'fas fa-heart';
                            iconBg = '#FF9800';
                        }

                        activityItem.innerHTML = `
                            <div class="activity-icon" style="background: ${iconBg}">
                                <i class="${iconClass}"></i>
                            </div>
                            <div class="activity-content">
                                <p>${activity.message}</p>
                                <span class="activity-time">${activity.time}</span>
                            </div>
                        `;

                        activityList.appendChild(activityItem);
                    });
                })
                .catch(error => console.error('Error updating activities:', error));
        }

        // Update every 30 seconds
        setInterval(updateStats, 30000);
        setInterval(updateActivities, 45000);

        // Initial load
        updateActivities();

        // Modal functions
        function openPerkembanganModal() {
            document.getElementById('perkembanganModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closePerkembanganModal() {
            document.getElementById('perkembanganModal').style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('perkembanganModal');
            if (event.target == modal) {
                closePerkembanganModal();
            }
        }
    </script>
</body>
</html>
