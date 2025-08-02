<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'absensi_guru';

// Handle success messages from attendance
$success_message = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case '1':
            $success_message = 'Absen masuk berhasil!';
            break;
        case '2':
            $success_message = 'Absen keluar berhasil!';
            break;
    }
}

// Ambil data guru berdasarkan user yang login
$current_user_name = $_SESSION['user_name'] ?? $_SESSION['username'] ?? '';

// Cari guru yang sesuai dengan nama user yang login
$stmt = $pdo->prepare("SELECT * FROM guru WHERE nama = ? AND status_aktif = 'aktif'");
$stmt->execute([$current_user_name]);
$guru_list = $stmt->fetchAll();

// Jika tidak ditemukan berdasarkan nama, coba cari berdasarkan username
if (empty($guru_list) && !empty($_SESSION['username'])) {
    $stmt = $pdo->prepare("SELECT * FROM guru WHERE nama LIKE ? AND status_aktif = 'aktif'");
    $stmt->execute(['%' . $_SESSION['username'] . '%']);
    $guru_list = $stmt->fetchAll();
}

// Ambil data absensi hari ini
$today = date('Y-m-d');
$absensi_today = [];
try {
    $stmt = $pdo->prepare("SELECT guru_id, status, waktu_masuk, jadwal_keluar FROM absensi_guru WHERE DATE(tanggal) = ?");
    $stmt->execute([$today]);
    $absensi_data = $stmt->fetchAll();
    
    foreach ($absensi_data as $absensi) {
        $absensi_today[$absensi['guru_id']] = $absensi;
    }
} catch (PDOException $e) {
    // Handle error silently
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pilih Kelas - Absensi Guru</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/dashboard.css" rel="stylesheet">
    <style>
        body {
            padding-bottom: 70px; /* Memberikan ruang untuk bottom nav */
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .guru-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 15px;
            overflow: hidden;
        }

        .guru-header {
            padding: 15px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .guru-info h3 {
            color: #333;
            font-size: 18px;
            margin-bottom: 5px;
        }

        .guru-info p {
            color: #666;
            font-size: 14px;
            margin: 0;
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-hadir {
            background: #d4edda;
            color: #155724;
        }

        .status-tidak-hadir {
            background: #f8d7da;
            color: #721c24;
        }

        .guru-body {
            padding: 20px;
        }

        .absensi-info {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }
        
        @media (max-width: 768px) {
            .absensi-info {
                grid-template-columns: repeat(3, 1fr);
                gap: 10px;
            }
            
            .info-item .label {
                font-size: 11px;
            }
            
            .info-item .value {
                font-size: 14px;
            }
        }

        .info-item {
            text-align: center;
        }

        .info-item .label {
            font-size: 12px;
            color: #666;
            margin-bottom: 5px;
        }

        .info-item .value {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }
        
        .kelas-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .kelas-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .kelas-card-header {
            background: #28a745;
            color: white;
            padding: 15px;
            text-align: center;
            font-size: 20px;
            font-weight: bold;
        }
        
        .kelas-card-body {
            padding: 20px;
            text-align: center;
        }
        
        .kelas-card-body .count {
            font-size: 24px;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        
        .kelas-card-body .label {
            color: #666;
            margin-bottom: 15px;
        }
        
        .kelas-card-body .btn {
            display: inline-block;
            padding: 8px 15px;
            background: #28a745;
            color: white;
            border-radius: 5px;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .kelas-card-body .btn:hover {
            background: #218838;
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background: #218838;
        }
        
        .btn-primary i {
            font-size: 16px;
        }
    </style>
</head>
<body>
    <div class="main-content">
        <!-- Header Absensi Guru -->
        <div style="margin-bottom: 30px;">
            <!-- Header Background with Wave -->
            <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); height: 180px; border-radius: 0 0 30px 30px; position: relative; overflow: hidden;">
                <div style="position: absolute; bottom: 0; left: 0; width: 100%; height: 40px;">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1440 320" style="position: absolute; bottom: 0;">
                        <path fill="#ffffff" fill-opacity="1" d="M0,224L48,213.3C96,203,192,181,288,181.3C384,181,480,203,576,202.7C672,203,768,181,864,181.3C960,181,1056,203,1152,202.7C1248,203,1344,181,1392,170.7L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z"></path>
                    </svg>
                </div>
                
                <!-- Teacher Icons Background -->
                <div style="position: absolute; top: 10px; right: 20px; opacity: 0.2;">
                    <i class="fas fa-chalkboard-teacher" style="font-size: 40px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-user-check" style="font-size: 35px; color: white; margin-right: 15px;"></i>
                    <i class="fas fa-clipboard-check" style="font-size: 30px; color: white;"></i>
                </div>
                
                <!-- Content Overlay -->
                <div style="position: absolute; top: 0; left: 0; width: 100%; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start;">
                    <div>
                        <h1 style="color: white; font-size: 28px; margin: 0; font-weight: bold; text-shadow: 1px 1px 3px rgba(0,0,0,0.2);">
                            <i class="fas fa-chalkboard-teacher" style="margin-right: 10px;"></i>Absensi Guru
                        </h1>
                        <p style="color: white; margin: 5px 0 0; font-size: 14px; font-weight: 500; opacity: 0.9;">
                            Daftar Guru dan Status Absensi Hari Ini
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="container">
            <?php if ($success_message): ?>
                <div style="background: #d4edda; color: #155724; padding: 15px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #c3e6cb;">
                    <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                </div>
            <?php endif; ?>
            
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2><i class="fas fa-chalkboard-teacher"></i> Daftar Guru</h2>
            </div>
            
            <?php if (empty($guru_list)): ?>
                <div class="empty-state">
                    <i class="fas fa-user-times"></i>
                    <h3>Tidak Ada Data Guru</h3>
                    <p>Belum ada guru yang terdaftar.</p>
                </div>
            <?php else: ?>
                <?php foreach ($guru_list as $guru): ?>
                    <div class="guru-card">
                        <div class="guru-header">
                            <div class="guru-info">
                                <a href="modules/absensi_guru/absensi_detail.php?guru_id=<?php echo $guru['id']; ?>&kelas=<?php echo urlencode($guru['kelas'] ?? 'Semua'); ?>" style="text-decoration: none; color: inherit;">
                                    <h3 style="cursor: pointer; transition: color 0.3s ease;" onmouseover="this.style.color='#28a745'" onmouseout="this.style.color='#333'">
                                        <i class="fas fa-camera" style="margin-right: 8px; color: #28a745;"></i>
                                        <?php echo htmlspecialchars($guru['nama']); ?> (ID: <?php echo $guru['id']; ?>)
                                    </h3>
                                </a>
                                <p>
                                    <?php if ($guru['nip']): ?>
                                        NIYAG: <?php echo htmlspecialchars($guru['nip']); ?> • 
                                    <?php endif; ?>
                                    <?php echo $guru['status'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel'; ?>
                                    <?php if ($guru['kelas']): ?>
                                        • Kelas <?php echo htmlspecialchars($guru['kelas']); ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div>
                                <?php 
                                $absensi = $absensi_today[$guru['id']] ?? null;
                                if ($absensi && is_array($absensi)): 
                                ?>
                                    <span class="status-badge status-hadir">
                                        <i class="fas fa-check"></i> Hadir
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge status-tidak-hadir">
                                        <i class="fas fa-times"></i> Belum Absen
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <?php if ($absensi && is_array($absensi)): ?>
                            <div class="guru-body">
                                <div class="absensi-info">
                                    <div class="info-item">
                                        <div class="label">Waktu Masuk</div>
                                        <div class="value">
                                            <?php echo $absensi['waktu_masuk'] ? date('H:i', strtotime($absensi['waktu_masuk'])) : '-'; ?>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <div class="label">Jadwal Keluar</div>
                                        <div class="value">
                                            <?php echo $absensi['jadwal_keluar'] ? date('H:i', strtotime($absensi['jadwal_keluar'])) : '-'; ?>
                                        </div>
                                    </div>
                                    <div class="info-item">
                                        <div class="label">Status</div>
                                        <div class="value">
                                            <?php echo ucfirst($absensi['status']); ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Bottom Navigation -->
    <nav class="bottom-nav">
        <a href="index.php" class="nav-item">
            <i class="fas fa-home"></i>
            <span>Home</span>
        </a>
        <a href="absen.php" class="nav-item">
            <i class="fas fa-user-check"></i>
            <span>Absensi</span>
        </a>
        <a href="absensi_guru.php" class="nav-item active">
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Guru</span>
        </a>
        <a href="nilai.php" class="nav-item">
            <i class="fas fa-chart-line"></i>
            <span>Nilai</span>
        </a>
        <a href="profile.php" class="nav-item">
            <i class="fas fa-user"></i>
            <span>Profile</span>
        </a>
    </nav>

    <style>
        .bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background: white;
            display: flex;
            justify-content: space-around;
            padding: 10px 0;
            border-top: 1px solid #E0E0E0;
            box-shadow: 0 -2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }
        
        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-decoration: none;
            color: #999;
            font-size: 12px;
            padding: 8px;
            transition: all 0.3s ease;
        }
        
        .nav-item.active {
            color: #28a745;
            background: rgba(40, 167, 69, 0.1);
            border-radius: 12px;
            transform: scale(1.05);
        }
        
        .nav-item.active i {
            color: #28a745;
            filter: drop-shadow(0 2px 4px rgba(40, 167, 69, 0.3));
        }
        
        .nav-item i {
            font-size: 20px;
            margin-bottom: 4px;
        }
        
        .nav-item:hover:not(.active) {
            color: #20c997;
        }
    </style>
</body>
</html>