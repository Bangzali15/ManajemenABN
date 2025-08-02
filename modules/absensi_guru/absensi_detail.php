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

$user_id = $_SESSION['user_id'];
$guru_id = $_GET['guru_id'] ?? '';
$kelas = $_GET['kelas'] ?? '';

if (empty($guru_id) || empty($kelas)) {
    header('Location: ../../absensi_guru.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $jadwal_keluar = $_POST['jadwal_keluar'] ?? '';
    
    // Handle photo upload
    $foto_path = null;
    if (isset($_FILES['foto_absensi']) && $_FILES['foto_absensi']['error'] == 0) {
        $upload_dir = '../../assets/images/absensi/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = 'jpg';
        $filename = 'absensi_' . $guru_id . '_' . date('Y-m-d_H-i-s') . '.' . $file_extension;
        $foto_path = 'assets/images/absensi/' . $filename;
        
        if (move_uploaded_file($_FILES['foto_absensi']['tmp_name'], $upload_dir . $filename)) {
            file_put_contents('debug_absensi.txt', "Foto berhasil disimpan: $foto_path\n", FILE_APPEND);
        } else {
            file_put_contents('debug_absensi.txt', "Gagal menyimpan foto\n", FILE_APPEND);
            $foto_path = null;
        }
    }
    
    if ($action == 'absen_masuk') {
        try {
            // Debug: Tampilkan data yang diterima
            file_put_contents('debug_absensi.txt', "POST Data: " . print_r($_POST, true) . "\n", FILE_APPEND);
            file_put_contents('debug_absensi.txt', "Guru ID: $guru_id\n", FILE_APPEND);
            file_put_contents('debug_absensi.txt', "Jadwal keluar: $jadwal_keluar\n", FILE_APPEND);
            
            // Insert new record dengan waktu sekarang dan jadwal keluar
            $today_date = date('Y-m-d');
            $current_time = date('Y-m-d H:i:s');
            
            // Ensure all required columns exist
            try {
                $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS jadwal_keluar TIME NULL");
                $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS created_by INT NULL");
                $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS updated_by INT NULL");
                $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS keterangan_admin TEXT NULL");
                $pdo->exec("ALTER TABLE absensi_guru ADD COLUMN IF NOT EXISTS foto_path VARCHAR(255) NULL");
            } catch (PDOException $e) {
                // Columns might already exist
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO absensi_guru (guru_id, tanggal, status, waktu_masuk, jadwal_keluar, foto_path, keterangan)
                VALUES (?, ?, 'hadir', ?, ?, ?, 'Absen masuk via kamera')
                ON DUPLICATE KEY UPDATE 
                waktu_masuk = VALUES(waktu_masuk), 
                jadwal_keluar = VALUES(jadwal_keluar),
                foto_path = VALUES(foto_path),
                keterangan = VALUES(keterangan)
            ");
            $result = $stmt->execute([$guru_id, $today_date, $current_time, $jadwal_keluar, $foto_path]);
            
            file_put_contents('debug_absensi.txt', "Using date: $today_date\n", FILE_APPEND);
            
            if ($result) {
                $success_message = "Absen masuk berhasil!";
                file_put_contents('debug_absensi.txt', "SUCCESS: Data berhasil disimpan\n", FILE_APPEND);
                
                // Redirect to absensi_guru.php after successful attendance
                header('Location: ../../absensi_guru.php?success=1');
                exit();
            } else {
                $error_message = "Gagal menyimpan data";
                file_put_contents('debug_absensi.txt', "FAILED: Gagal menyimpan data\n", FILE_APPEND);
            }
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
            file_put_contents('debug_absensi.txt', "ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    } elseif ($action == 'absen_keluar') {
        try {
            $today_date = date('Y-m-d');
            $current_time = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("
                UPDATE absensi_guru 
                SET waktu_keluar = ?, keterangan = CONCAT(IFNULL(keterangan, ''), ' - Absen keluar manual'), updated_by = ?, updated_at = NOW()
                WHERE guru_id = ? AND DATE(tanggal) = ?
            ");
            $result = $stmt->execute([$current_time, $user_id, $guru_id, $today_date]);
            
            if ($result) {
                $success_message = "Absen keluar berhasil!";
                file_put_contents('debug_absensi.txt', "KELUAR SUCCESS: Guru ID $guru_id\n", FILE_APPEND);
                
                // Redirect to absensi_guru.php after successful checkout
                header('Location: ../../absensi_guru.php?success=2');
                exit();
            } else {
                $error_message = "Gagal absen keluar";
            }
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
            file_put_contents('debug_absensi.txt', "KELUAR ERROR: " . $e->getMessage() . "\n", FILE_APPEND);
        }
    }
}

// Ambil data guru
$stmt = $pdo->prepare("SELECT * FROM guru WHERE id = ?");
$stmt->execute([$guru_id]);
$guru = $stmt->fetch();

if (!$guru) {
    header('Location: ../../absensi_guru.php');
    exit();
}

// Ambil data absensi hari ini
$stmt = $pdo->prepare("SELECT * FROM absensi_guru WHERE guru_id = ? AND DATE(tanggal) = CURDATE()");
$stmt->execute([$guru_id]);
$absensi_today = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absensi - <?php echo htmlspecialchars($guru['nama']); ?></title>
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
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
        }

        .card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            padding: 25px;
            margin-bottom: 30px;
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

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .alert.success {
            background: #e8f5e8;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .alert.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }

        .camera-container {
            text-align: center;
            margin-bottom: 30px;
        }

        #video {
            width: 100%;
            max-width: 400px;
            height: 300px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            background: #000;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
        }

        .btn-primary {
            background: #28a745;
            color: white;
        }

        .btn-primary:hover {
            background: #218838;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .camera-controls {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px 0;
            flex-wrap: wrap;
        }

        .status-info {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .status-info h3 {
            color: #333;
            margin-bottom: 15px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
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

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .camera-controls {
                flex-direction: column;
                align-items: center;
            }
            
            .btn {
                width: 100%;
                max-width: 300px;
            }
        }
    </style>
</head>
<body>
    <a href="../../absensi_guru.php" class="back-btn">
        <i class="fas fa-arrow-left"></i>
    </a>

    <div class="header">
        <h1><i class="fas fa-camera"></i> Absensi Guru</h1>
        <p><?php echo htmlspecialchars($guru['nama']); ?> - <?php echo date('d F Y'); ?></p>
    </div>

    <div class="container">
        <?php if (!empty($success_message)): ?>
            <div class="alert success">
                <i class="fas fa-check-circle"></i>
                <?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="alert error">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <!-- Debug POST -->
        <?php if ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
            <div style="background: #fff3cd; padding: 10px; border-radius: 5px; margin-bottom: 20px; font-size: 12px;">
                <strong>Debug POST:</strong> <?php echo json_encode($_POST); ?>
            </div>
        <?php endif; ?>

        <!-- Status Absensi Hari Ini -->
        <?php if ($absensi_today): ?>
            <div class="status-info">
                <h3><i class="fas fa-info-circle"></i> Status Absensi Hari Ini</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="label">Waktu Masuk</div>
                        <div class="value"><?php echo $absensi_today['waktu_masuk'] ? date('H:i', strtotime($absensi_today['waktu_masuk'])) : '-'; ?></div>
                    </div>
                    <div class="info-item">
                        <div class="label">Jadwal Keluar</div>
                        <div class="value"><?php echo $absensi_today['jadwal_keluar'] ? date('H:i', strtotime($absensi_today['jadwal_keluar'])) : '-'; ?></div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Form Jadwal & Absensi -->
        <div class="card">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-clock"></i> Jadwal & Absensi
            </h3>
            
            <form method="POST" id="absensiForm">
                <div class="form-group">
                    <label for="jadwal_keluar">Jadwal Keluar:</label>
                    <input type="time" name="jadwal_keluar" id="jadwal_keluar" 
                           value="<?php echo $absensi_today['jadwal_keluar'] ?? '15:00'; ?>" required>
                </div>

                <div style="text-align: center; color: #666; font-size: 14px; margin-top: 15px;">
                    <?php if (!$absensi_today): ?>
                        <i class="fas fa-info-circle"></i> Gunakan kamera di bawah untuk absen masuk
                    <?php elseif ($absensi_today && $absensi_today['waktu_keluar']): ?>
                        <i class="fas fa-check-circle"></i> Absensi hari ini sudah lengkap
                    <?php else: ?>
                        <i class="fas fa-info-circle"></i> Absen masuk sudah tercatat
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- Kamera Absensi -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-camera"></i> Absensi dengan Kamera</h3>
            </div>
            
            <!-- Tampilan awal - hanya ikon kamera -->
            <div id="camera-start-screen" style="text-align: center; padding: 30px 0;">
                <div style="width: 120px; height: 120px; margin: 0 auto 20px; background: #28a745; border-radius: 50%; display: flex; align-items: center; justify-content: center; box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3); cursor: pointer;" id="cameraIcon">
                    <i class="fas fa-camera" style="font-size: 60px; color: white;"></i>
                </div>
                <h3 style="margin-bottom: 10px; color: #333;">Absensi dengan Kamera</h3>
                <p style="color: #666; margin-bottom: 20px;">Tap ikon kamera untuk memulai</p>
                <button id="initCamera" class="btn btn-primary" style="padding: 10px 20px; font-size: 16px;">
                    <i class="fas fa-play"></i> Mulai Kamera
                </button>
            </div>
            
            <!-- Tampilan kamera fullscreen - awalnya tersembunyi -->
            <div id="camera-view" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: #000; z-index: 9999;">
                <!-- Header bar -->
                <div class="header-bar" style="position: absolute; top: 0; left: 0; right: 0; height: 50px; background: rgba(0,0,0,0.7); display: flex; align-items: center; padding: 0 15px; z-index: 10;">
                    <button id="closeCamera" style="background: none; border: none; color: white; font-size: 24px; cursor: pointer;">
                        <i class="fas fa-times"></i>
                    </button>
                    <span style="color: white; margin-left: 15px; font-size: 18px;">Absensi Guru - <?php echo htmlspecialchars($guru['nama']); ?></span>
                </div>
                
                <!-- Camera view -->
                <div style="position: relative; width: 100%; height: 100%; display: flex; flex-direction: column; justify-content: center; padding-top: 50px; box-sizing: border-box;">
                    <div class="camera-container" style="width: 100%; max-width: 640px; margin: 0 auto 20px; position: relative;">
                        <video id="video" autoplay playsinline style="width: 100%; border-radius: 10px; border: 2px solid #28a745;"></video>
                        <canvas id="faceCanvas" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; border-radius: 10px;"></canvas>
                    </div>
                    
                    <div class="camera-overlay" id="camera-overlay" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; color: white; z-index: 5;">
                        <div id="overlay-text">Mendeteksi wajah...</div>
                    </div>
                    
                    <div id="recognition-result" class="recognition-result" style="display: none; margin: 15px auto; width: 80%; max-width: 640px; text-align: center; padding: 15px; border-radius: 10px; background: #f5f5f5; z-index: 20;">
                        <div id="result-text"></div>
                    </div>
                    
                    <!-- Camera controls -->
                    <div class="camera-controls" style="display: flex; justify-content: center; gap: 15px; margin-top: 15px;">
                        <button id="capturePhoto" class="btn btn-primary" style="padding: 10px 20px; font-size: 16px;">
                            <i class="fas fa-camera"></i> Ambil Foto
                        </button>
                    </div>
                </div>
            </div>
        </div>


    </div>

    <style>
        .camera-overlay {
            display: none;
            padding: 15px 25px;
            background: rgba(0, 0, 0, 0.7);
            border-radius: 30px;
            animation: pulse 1.5s infinite;
        }
        
        .camera-overlay.active {
            display: block;
        }
        
        @keyframes pulse {
            0% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -50%) scale(1.05); }
            100% { transform: translate(-50%, -50%) scale(1); }
        }
        
        .recognition-result {
            padding: 15px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 16px;
        }
        
        .recognition-result.success {
            background: #e8f5e9;
            color: #2e7d32;
            border: 1px solid #4caf50;
        }
        
        .recognition-result.error {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #f44336;
        }
        
        .recognition-result.loading {
            background: #e3f2fd;
            color: #1565c0;
            border: 1px solid #2196f3;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .card-header h3 {
            margin: 0;
            color: #333;
            font-size: 18px;
            display: flex;
            align-items: center;
        }
        
        .card-header h3 i {
            margin-right: 10px;
            color: #28a745;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Camera functionality
            const video = document.getElementById('video');
            const initCameraBtn = document.getElementById('initCamera');
            const cameraOverlay = document.getElementById('camera-overlay');
            const recognitionResult = document.getElementById('recognition-result');
            const resultText = document.getElementById('result-text');
            const cameraStartScreen = document.getElementById('camera-start-screen');
            const cameraView = document.getElementById('camera-view');
            let stream = null;
            
            // Init camera - tampilkan layar kamera fullscreen
            if (initCameraBtn) {
                initCameraBtn.addEventListener('click', function() {
                    if (cameraView) {
                        cameraView.style.display = 'block';
                        document.body.style.overflow = 'hidden'; // Mencegah scroll
                        startCamera();
                    }
                });
            }
            
            // Juga aktifkan kamera saat mengklik ikon kamera
            const cameraIcon = document.getElementById('cameraIcon');
            if (cameraIcon) {
                cameraIcon.addEventListener('click', function() {
                    if (cameraView) {
                        cameraView.style.display = 'block';
                        document.body.style.overflow = 'hidden'; // Mencegah scroll
                        startCamera();
                    }
                });
            }
            
            // Close camera dengan tombol X
            const closeCamera = document.getElementById('closeCamera');
            if (closeCamera) {
                closeCamera.addEventListener('click', function() {
                    stopCamera();
                    if (cameraView) cameraView.style.display = 'none';
                    document.body.style.overflow = ''; // Kembalikan scroll
                });
            }
            
            // Capture photo and save attendance
            const capturePhoto = document.getElementById('capturePhoto');
            if (capturePhoto) {
                capturePhoto.addEventListener('click', async function() {
                    if (video && video.srcObject) {
                        // Show loading
                        if (recognitionResult) {
                            recognitionResult.style.display = 'block';
                            recognitionResult.className = 'recognition-result loading';
                        }
                        // Get schedule values
                        const jadwalKeluar = document.getElementById('jadwal_keluar').value;
                        
                        // Kamera hanya untuk absen masuk
                        let action = 'absen_masuk';
                        let message = 'Absensi masuk';
                        
                        if (resultText) resultText.innerHTML = `<i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i> Mengenali wajah dan menyimpan ${message}...`;
                        
                        // Capture photo from video
                        const canvas = document.createElement('canvas');
                        const context = canvas.getContext('2d');
                        canvas.width = video.videoWidth;
                        canvas.height = video.videoHeight;
                        context.drawImage(video, 0, 0, canvas.width, canvas.height);
                        
                        // Convert to blob
                        canvas.toBlob(function(blob) {
                            // Save attendance via AJAX
                            const formData = new FormData();
                            formData.append('action', action);
                            formData.append('jadwal_keluar', jadwalKeluar);
                            formData.append('foto_absensi', blob, 'absensi_' + Date.now() + '.jpg');
                            
                            fetch(window.location.href, {
                                method: 'POST',
                                body: formData
                            }).then(response => {
                            
                                if (response.ok) {
                                    if (recognitionResult) {
                                        recognitionResult.className = 'recognition-result success';
                                    }
                                    if (resultText) resultText.innerHTML = `<i class="fas fa-check-circle" style="margin-right: 10px;"></i> ${message} <?php echo htmlspecialchars($guru['nama']); ?> berhasil disimpan!`;
                                    
                                    // Auto close after 2 seconds and redirect back
                                    setTimeout(function() {
                                        if (cameraView) cameraView.style.display = 'none';
                                        stopCamera();
                                        document.body.style.overflow = '';
                                        // Redirect back to class page
                                        window.location.href = 'kelas.php?kelas=' + encodeURIComponent('<?php echo $kelas; ?>');
                                    }, 2000);
                                } else {
                                    throw new Error('HTTP ' + response.status);
                                }
                            }).catch(error => {
                                if (recognitionResult) {
                                    recognitionResult.className = 'recognition-result error';
                                }
                                if (resultText) resultText.innerHTML = '<i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i> Error: ' + error.message;
                            });
                        }, 'image/jpeg', 0.8);
                    }
                });
            }
            
            // Start camera
            async function startCamera() {
                try {
                    // Try different camera constraints
                    let constraints = { video: true };
                    
                    // First try with basic video
                    try {
                        stream = await navigator.mediaDevices.getUserMedia(constraints);
                    } catch (e) {
                        // If that fails, try with specific constraints
                        constraints = { 
                            video: { 
                                width: { ideal: 640 },
                                height: { ideal: 480 }
                            } 
                        };
                        stream = await navigator.mediaDevices.getUserMedia(constraints);
                    }
                    
                    if (video) {
                        video.srcObject = stream;
                    }
                    
                    if (recognitionResult) {
                        recognitionResult.style.display = 'block';
                        recognitionResult.className = 'recognition-result';
                    }
                    if (resultText) resultText.innerHTML = '<i class="fas fa-info-circle" style="margin-right: 10px;"></i> Kamera aktif. Arahkan wajah ke kamera dan tap tombol untuk mengambil foto.';
                    
                } catch (err) {
                    console.error('Error accessing camera:', err);
                    if (recognitionResult) {
                        recognitionResult.style.display = 'block';
                        recognitionResult.className = 'recognition-result error';
                    }
                    
                    let errorMsg = 'Tidak dapat mengakses kamera. ';
                    if (err.name === 'NotFoundError') {
                        errorMsg += 'Kamera tidak ditemukan. Pastikan kamera terpasang dan tidak digunakan aplikasi lain.';
                    } else if (err.name === 'NotAllowedError') {
                        errorMsg += 'Akses kamera ditolak. Klik ikon kamera di address bar dan izinkan akses.';
                    } else {
                        errorMsg += err.message;
                    }
                    
                    if (resultText) resultText.innerHTML = '<i class="fas fa-exclamation-triangle" style="color: #F44336; margin-right: 10px;"></i> ' + errorMsg;
                    
                    // Add manual attendance option
                    setTimeout(() => {
                        if (resultText) {
                            resultText.innerHTML += '<br><br><button onclick="manualAttendance()" class="btn btn-warning" style="margin-top: 10px;"><i class="fas fa-hand-paper"></i> Absen Manual</button>';
                        }
                    }, 1000);
                }
            }
            
            // Manual attendance function
            window.manualAttendance = async function() {
                if (recognitionResult) {
                    recognitionResult.className = 'recognition-result loading';
                }
                if (resultText) resultText.innerHTML = '<i class="fas fa-spinner fa-spin" style="margin-right: 10px;"></i> Menyimpan absensi manual...';
                
                const jadwalKeluar = document.getElementById('jadwal_keluar').value;
                
                try {
                    const formData = new FormData();
                    formData.append('action', 'absen_masuk');
                    formData.append('jadwal_keluar', jadwalKeluar);
                    
                    const response = await fetch(window.location.href, {
                        method: 'POST',
                        body: formData
                    });
                    
                    if (response.ok) {
                        if (recognitionResult) {
                            recognitionResult.className = 'recognition-result success';
                        }
                        if (resultText) resultText.innerHTML = '<i class="fas fa-check-circle" style="margin-right: 10px;"></i> Absensi manual berhasil disimpan!';
                        
                        setTimeout(function() {
                            if (cameraView) cameraView.style.display = 'none';
                            document.body.style.overflow = '';
                            window.location.href = 'kelas.php?kelas=' + encodeURIComponent('<?php echo $kelas; ?>');
                        }, 2000);
                    } else {
                        throw new Error('Gagal menyimpan absensi');
                    }
                } catch (error) {
                    if (recognitionResult) {
                        recognitionResult.className = 'recognition-result error';
                    }
                    if (resultText) resultText.innerHTML = '<i class="fas fa-exclamation-triangle" style="margin-right: 10px;"></i> Error: ' + error.message;
                }
            }
            
            function stopCamera() {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    if (video) video.srcObject = null;
                    stream = null;
                }
            }
        });
    </script>
</body>
</html>