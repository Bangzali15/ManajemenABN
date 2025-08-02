<?php
require_once 'config/database.php';
require_once 'config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$guru_id = $_GET['guru_id'] ?? null;
if (!$guru_id) {
    header('Location: absensi_guru.php');
    exit();
}

// Ambil data guru
$stmt = $pdo->prepare("SELECT * FROM guru WHERE id = ?");
$stmt->execute([$guru_id]);
$guru = $stmt->fetch();

if (!$guru) {
    header('Location: absensi_guru.php');
    exit();
}

$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $status = $_POST['status'];
    $keterangan = $_POST['keterangan'] ?? '';
    
    try {
        // Check if already absent today
        $today = date('Y-m-d');
        $stmt = $pdo->prepare("SELECT id FROM absensi_guru WHERE guru_id = ? AND DATE(tanggal) = ?");
        $stmt->execute([$guru_id, $today]);
        
        if ($stmt->fetch()) {
            $error = 'Anda sudah melakukan absensi hari ini!';
        } else {
            // Insert attendance record
            $stmt = $pdo->prepare("
                INSERT INTO absensi_guru (guru_id, tanggal, status, waktu_masuk, keterangan, created_at) 
                VALUES (?, NOW(), ?, NOW(), ?, NOW())
            ");
            $stmt->execute([$guru_id, $status, $keterangan]);
            
            $message = 'Absensi berhasil disimpan!';
        }
    } catch (PDOException $e) {
        $error = 'Terjadi kesalahan: ' . $e->getMessage();
    }
}

// Check today's attendance
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT * FROM absensi_guru WHERE guru_id = ? AND DATE(tanggal) = ?");
$stmt->execute([$guru_id, $today]);
$today_attendance = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi Guru - <?php echo htmlspecialchars($guru['nama']); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
        }

        .back-btn {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 10px;
            border-radius: 50%;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .back-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }

        .guru-info {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .guru-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #28a745;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 15px;
            color: white;
            font-size: 32px;
        }

        .absen-form {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            outline: none;
            border-color: #28a745;
            box-shadow: 0 0 0 3px rgba(40, 167, 69, 0.1);
        }

        .status-options {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .status-option {
            position: relative;
        }

        .status-option input[type="radio"] {
            display: none;
        }

        .status-option label {
            display: block;
            padding: 15px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .status-option input[type="radio"]:checked + label {
            border-color: #28a745;
            background: #28a745;
            color: white;
        }

        .btn-submit {
            width: 100%;
            padding: 15px;
            background: #28a745;
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .btn-submit:hover {
            background: #218838;
            transform: translateY(-2px);
        }

        .btn-submit:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
        }

        .alert {
            padding: 15px;
            border-radius: 10px;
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

        .attendance-status {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }

        .status-badge {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 25px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .status-hadir {
            background: #d4edda;
            color: #155724;
        }

        .status-sakit {
            background: #fff3cd;
            color: #856404;
        }

        .status-izin {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-alpha {
            background: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 480px) {
            .status-options {
                grid-template-columns: 1fr;
            }
            
            .container {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <a href="absensi_guru.php" class="back-btn">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h1><i class="fas fa-user-check"></i> Absensi Guru</h1>
        <p><?php echo date('d F Y'); ?></p>
    </div>

    <div class="container">
        <div class="guru-info">
            <div class="guru-avatar">
                <i class="fas fa-user"></i>
            </div>
            <h2><?php echo htmlspecialchars($guru['nama']); ?></h2>
            <p>
                <?php if ($guru['nip']): ?>
                    NIYAG: <?php echo htmlspecialchars($guru['nip']); ?><br>
                <?php endif; ?>
                <?php echo $guru['status'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel'; ?>
                <?php if ($guru['kelas']): ?>
                    • Kelas <?php echo htmlspecialchars($guru['kelas']); ?>
                <?php endif; ?>
            </p>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($today_attendance): ?>
            <div class="attendance-status">
                <h3>Status Absensi Hari Ini</h3>
                <div class="status-badge status-<?php echo $today_attendance['status']; ?>">
                    <?php echo strtoupper($today_attendance['status']); ?>
                </div>
                <p><strong>Waktu:</strong> <?php echo date('H:i', strtotime($today_attendance['waktu_masuk'])); ?></p>
                <?php if ($today_attendance['keterangan']): ?>
                    <p><strong>Keterangan:</strong> <?php echo htmlspecialchars($today_attendance['keterangan']); ?></p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <form method="POST" class="absen-form">
                <h3 style="margin-bottom: 20px; text-align: center;">
                    <i class="fas fa-clipboard-check"></i> Form Absensi
                </h3>

                <div class="form-group">
                    <label>Status Kehadiran</label>
                    <div class="status-options">
                        <div class="status-option">
                            <input type="radio" id="hadir" name="status" value="hadir" required>
                            <label for="hadir">
                                <i class="fas fa-check"></i><br>
                                Hadir
                            </label>
                        </div>
                        <div class="status-option">
                            <input type="radio" id="sakit" name="status" value="sakit" required>
                            <label for="sakit">
                                <i class="fas fa-thermometer-half"></i><br>
                                Sakit
                            </label>
                        </div>
                        <div class="status-option">
                            <input type="radio" id="izin" name="status" value="izin" required>
                            <label for="izin">
                                <i class="fas fa-hand-paper"></i><br>
                                Izin
                            </label>
                        </div>
                        <div class="status-option">
                            <input type="radio" id="alpha" name="status" value="alpha" required>
                            <label for="alpha">
                                <i class="fas fa-times"></i><br>
                                Alpha
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="keterangan">Keterangan (Opsional)</label>
                    <textarea name="keterangan" id="keterangan" class="form-control" rows="3" placeholder="Masukkan keterangan jika diperlukan..."></textarea>
                </div>

                <button type="submit" class="btn-submit">
                    <i class="fas fa-save"></i> Simpan Absensi
                </button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>