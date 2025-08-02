<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Get user info
try {
    $stmt = $pdo->prepare("SELECT nama, jabatan, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
} catch (PDOException $e) {
    $stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    $user_info['foto'] = null;
}

// Handle file upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['foto_profil'])) {
    $upload_dir = '../uploads/profiles/';
    
    // Create directory if not exists
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }
    
    $file = $_FILES['foto_profil'];
    
    // Validate file
    if ($file['error'] == UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($file['type'], $allowed_types)) {
            $error_message = "Tipe file tidak diizinkan. Gunakan JPG, PNG, atau GIF.";
        } elseif ($file['size'] > $max_size) {
            $error_message = "Ukuran file terlalu besar. Maksimal 5MB.";
        } else {
            // Generate unique filename
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user_id . '_' . time() . '.' . $extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                // Delete old photo if exists
                if (!empty($user_info['foto']) && file_exists($upload_dir . $user_info['foto'])) {
                    unlink($upload_dir . $user_info['foto']);
                }
                
                // Update database
                try {
                    $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                    if ($stmt->execute([$filename, $user_id])) {
                        $success_message = "Foto profil berhasil diupload!";
                        $user_info['foto'] = $filename; // Update local variable
                    } else {
                        $error_message = "Gagal menyimpan ke database.";
                    }
                } catch (PDOException $e) {
                    $error_message = "Error database: " . $e->getMessage();
                }
            } else {
                $error_message = "Gagal mengupload file.";
            }
        }
    } else {
        $error_message = "Error upload: " . $file['error'];
    }
}

// Handle delete photo
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_foto'])) {
    if (!empty($user_info['foto'])) {
        $upload_dir = '../uploads/profiles/';
        if (file_exists($upload_dir . $user_info['foto'])) {
            unlink($upload_dir . $user_info['foto']);
        }
        
        try {
            $stmt = $pdo->prepare("UPDATE users SET foto = NULL WHERE id = ?");
            if ($stmt->execute([$user_id])) {
                $success_message = "Foto profil berhasil dihapus!";
                $user_info['foto'] = null;
            }
        } catch (PDOException $e) {
            $error_message = "Error database: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Foto Profil</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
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
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 20px;
        }

        h1 {
            color: #2c3e50;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .current-photo {
            text-align: center;
            margin: 20px 0;
        }

        .photo-preview {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 15px;
            border: 4px solid #e9ecef;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #3498db;
            color: white;
            font-size: 48px;
            font-weight: 600;
        }

        .photo-preview img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: #2c3e50;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 2px dashed #ddd;
            border-radius: 8px;
            background: #f8f9fa;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        input[type="file"]:hover {
            border-color: #3498db;
            background: #e3f2fd;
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
            margin-right: 10px;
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

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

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

        .upload-info {
            background: #e7f3ff;
            border: 1px solid #b3d9ff;
            border-radius: 8px;
            padding: 15px;
            margin: 15px 0;
        }

        .upload-info h4 {
            color: #0066cc;
            margin-bottom: 10px;
        }

        .upload-info ul {
            margin: 0;
            padding-left: 20px;
            color: #0066cc;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1><i class="fas fa-camera"></i> Upload Foto Profil</h1>
            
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

            <div class="current-photo">
                <h3>Foto Profil Saat Ini</h3>
                <div class="photo-preview">
                    <?php if (!empty($user_info['foto'])): ?>
                        <?php 
                        $foto_path = "../uploads/profiles/" . htmlspecialchars($user_info['foto']);
                        if (file_exists("../uploads/profiles/" . $user_info['foto'])): 
                        ?>
                            <img src="<?php echo $foto_path; ?>" alt="Profile">
                        <?php else: ?>
                            <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                    <?php endif; ?>
                </div>
                <p><strong><?php echo htmlspecialchars($user_info['nama']); ?></strong></p>
                <p><?php echo htmlspecialchars($user_info['jabatan'] ?? 'Administrator'); ?></p>
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="foto_profil">Pilih Foto Baru:</label>
                    <input type="file" name="foto_profil" id="foto_profil" accept="image/*" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload Foto
                </button>

                <?php if (!empty($user_info['foto'])): ?>
                    <button type="submit" name="delete_foto" class="btn btn-danger" 
                            onclick="return confirm('Apakah Anda yakin ingin menghapus foto profil?')">
                        <i class="fas fa-trash"></i> Hapus Foto
                    </button>
                <?php endif; ?>

                <a href="data_siswa.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </form>

            <div class="upload-info">
                <h4><i class="fas fa-info-circle"></i> Informasi Upload</h4>
                <ul>
                    <li>Format yang didukung: JPG, PNG, GIF</li>
                    <li>Ukuran maksimal: 5MB</li>
                    <li>Disarankan ukuran: 200x200 pixel atau lebih</li>
                    <li>Foto akan otomatis dipotong menjadi lingkaran</li>
                </ul>
            </div>
        </div>
    </div>

    <script>
        // Preview image before upload
        document.getElementById('foto_profil').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.querySelector('.photo-preview');
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                };
                reader.readAsDataURL(file);
            }
        });
    </script>
</body>
</html>
