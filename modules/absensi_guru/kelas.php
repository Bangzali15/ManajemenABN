<?php
// Set timezone Indonesia
date_default_timezone_set('Asia/Jakarta');

require_once '../../config/database.php';
require_once '../../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../login.php');
    exit();
}

$kelas = $_GET['kelas'] ?? '';
if (empty($kelas)) {
    header('Location: ../../absensi_guru.php');
    exit();
}

// Cek dan buat tabel guru jika belum ada
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'guru'");
    if ($stmt->rowCount() == 0) {
        $sql = "
        CREATE TABLE guru (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nama VARCHAR(255) NOT NULL,
            nip VARCHAR(50) NULL,
            kelas VARCHAR(10) NULL,
            mata_pelajaran VARCHAR(100) NULL,
            status_aktif ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )
        ";
        $pdo->exec($sql);
        
        // Insert sample data
        $sample_guru = [
            ['Budi Santoso, S.Pd', '123456789', '1A', 'Matematika'],
            ['Siti Nurhaliza, S.Pd', '123456790', '1B', 'Bahasa Indonesia'],
            ['Ahmad Fauzi, S.Pd', '123456791', '2A', 'IPA'],
            ['Dewi Sartika, S.Pd', '123456792', '2B', 'IPS'],
            ['Rudi Hermawan, S.Pd', '123456793', '3A', 'Bahasa Inggris'],
            ['Maya Sari, S.Pd', '123456794', '3B', 'Seni Budaya']
        ];
        
        foreach ($sample_guru as $guru) {
            $stmt = $pdo->prepare("INSERT INTO guru (nama, nip, kelas, mata_pelajaran) VALUES (?, ?, ?, ?)");
            $stmt->execute($guru);
        }
    }
} catch (PDOException $e) {
    // Tabel mungkin sudah ada atau error lain
}

// Ambil data guru berdasarkan kelas
try {
    if ($kelas == 'Semua Guru') {
        $stmt = $pdo->query("SELECT * FROM guru WHERE status_aktif = 'aktif' ORDER BY nama");
    } else {
        $stmt = $pdo->prepare("SELECT * FROM guru WHERE kelas = ? AND status_aktif = 'aktif' ORDER BY nama");
        $stmt->execute([$kelas]);
    }
    $guru_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_list = [];
}

// Ensure absensi_guru table exists with all required columns
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'absensi_guru'");
    if ($stmt->rowCount() == 0) {
        $sql = "
        CREATE TABLE absensi_guru (
            id INT AUTO_INCREMENT PRIMARY KEY,
            guru_id INT NOT NULL,
            tanggal DATE NOT NULL,
            jadwal_masuk TIME NULL,
            jadwal_keluar TIME NULL,
            waktu_masuk DATETIME NULL,
            waktu_keluar DATETIME NULL,
            status ENUM('hadir', 'sakit', 'izin', 'alpha') DEFAULT 'hadir',
            keterangan TEXT NULL,
            keterangan_admin TEXT NULL,
            foto_path VARCHAR(255) NULL,
            created_by INT NULL,
            updated_by INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_guru_date (guru_id, tanggal)
        )
        ";
        $pdo->exec($sql);
    }
    
    // Ensure all columns exist
    $columns_to_add = [
        'keterangan_admin TEXT NULL',
        'foto_path VARCHAR(255) NULL',
        'created_by INT NULL',
        'updated_by INT NULL'
    ];
    
    foreach ($columns_to_add as $column) {
        try {
            $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN $column");
        } catch (PDOException $e) {
            // Column might already exist
        }
    }
    
} catch (PDOException $e) {
    // Table might already exist or other error
}

// Set tanggal hari ini
$today = date('Y-m-d');

// Get today's attendance data
$absensi_today = [];

// Get attendance data for today only
foreach ($guru_list as $guru) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM absensi_guru WHERE guru_id = ? AND DATE(tanggal) = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$guru['id'], $today]);
        $result = $stmt->fetch();
        $absensi_today[$guru['id']] = $result;
    } catch (PDOException $e) {
        $absensi_today[$guru['id']] = false;
    }
}

// Check if we need to refresh (coming back from attendance submission)
if (isset($_GET['refresh']) && $_GET['refresh'] == '1') {
    echo '<script>setTimeout(function(){ window.location.href = "kelas.php?kelas=' . urlencode($kelas) . '"; }, 1000);</script>';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Guru - <?php echo htmlspecialchars($kelas); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            background: #f5f5f5;
            padding-bottom: 70px;
        }

        .header {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 20px;
            text-align: center;
        }

        .header h1 {
            font-size: 24px;
            margin-bottom: 5px;
        }

        .header p {
            opacity: 0.9;
            font-size: 14px;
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

        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.9);
            color: #28a745;
            padding: 10px;
            border-radius: 50%;
            text-decoration: none;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            z-index: 1000;
        }

        .back-btn:hover {
            background: white;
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
        
        th, td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .status-badge {
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            text-align: center;
            min-width: 60px;
        }
        
        .status-hadir {
            background: #e8f5e8;
            color: #2e7d32;
        }
        
        .status-sakit {
            background: #fff8e1;
            color: #f57f17;
        }
        
        .status-izin {
            background: #e3f2fd;
            color: #1565c0;
        }
        
        .status-alpha {
            background: #ffebee;
            color: #c62828;
        }

        .btn {
            padding: 10px 15px;
            border-radius: 5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        
        .btn-primary {
            background: #28a745;
            color: white;
        }
        
        .btn-primary:hover {
            background: #218838;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <a href="../../absensi_guru.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
    </a>

    <div class="header">
        <h1><i class="fas fa-chalkboard-teacher"></i> Absensi Guru</h1>
        <p><?php echo htmlspecialchars($kelas); ?> - <?php echo date('d F Y'); ?></p>
    </div>

    <div class="container">


        <?php if (empty($guru_list)): ?>
            <div class="empty-state">
                <i class="fas fa-user-times"></i>
                <h3>Tidak Ada Data Guru</h3>
                <p>Belum ada guru yang terdaftar untuk kelas ini.</p>
            </div>
        <?php else: ?>
            <?php foreach ($guru_list as $guru): ?>
                <div class="guru-card">
                    <div class="guru-header">
                        <div class="guru-info">
                            <a href="absensi_detail.php?guru_id=<?php echo $guru['id']; ?>&kelas=<?php echo urlencode($kelas); ?>" style="text-decoration: none; color: inherit;">
                                <h3 style="cursor: pointer; transition: color 0.3s ease;" onmouseover="this.style.color='#28a745'" onmouseout="this.style.color='#333'">
                                    <i class="fas fa-camera" style="margin-right: 8px; color: #28a745;"></i>
                                    <?php echo htmlspecialchars($guru['nama']); ?> (ID: <?php echo $guru['id']; ?>)
                                </h3>
                            </a>
                            <p>
                                <?php if ($guru['nip']): ?>
                                    NIP: <?php echo htmlspecialchars($guru['nip']); ?> • 
                                <?php endif; ?>
                                <?php echo htmlspecialchars($guru['mata_pelajaran'] ?? 'Guru Kelas'); ?>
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
                                        <?php 
                                        if (isset($absensi['jadwal_keluar']) && $absensi['jadwal_keluar']) {
                                            echo date('H:i', strtotime($absensi['jadwal_keluar']));
                                        } else {
                                            echo '-';
                                        }
                                        ?>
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
</body>
</html>