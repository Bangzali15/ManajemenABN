<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Debug session data
error_log("Profile - Session Data: " . print_r($_SESSION, true));
error_log("Profile - User ID: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("Profile - User Email: " . ($_SESSION['user_email'] ?? 'not set'));

// Get user info from session and database
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null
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
}

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $jabatan = trim($_POST['jabatan']);
    $no_hp = trim($_POST['no_hp']);

    if (empty($nama) || empty($email) || empty($username)) {
        $error_message = "Nama, email, dan username wajib diisi!";
    } else {
        try {
            // Check if username or email is used by other users
            $stmt = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $user_id]);

            if ($stmt->fetch()) {
                $error_message = "Username atau email sudah digunakan!";
            } else {
                // Handle profile picture upload
                $profile_picture = null;
                if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == 0) {
                    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                    $max_size = 5 * 1024 * 1024; // 5MB

                    if (!in_array($_FILES['profile_picture']['type'], $allowed_types)) {
                        $error_message = "Format file tidak didukung! Gunakan JPG, PNG, atau GIF.";
                    } elseif ($_FILES['profile_picture']['size'] > $max_size) {
                        $error_message = "Ukuran file terlalu besar! Maksimal 5MB.";
                    } else {
                        // Create upload directory if not exists
                        $upload_dir = '../uploads/profiles/';
                        if (!file_exists($upload_dir)) {
                            mkdir($upload_dir, 0777, true);
                        }

                        // Generate unique filename
                        $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
                        $profile_picture = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
                        $upload_path = $upload_dir . $profile_picture;

                        if (!move_uploaded_file($_FILES['profile_picture']['tmp_name'], $upload_path)) {
                            $error_message = "Gagal mengupload gambar!";
                            $profile_picture = null;
                        } else {
                            // Delete old profile picture if exists
                            if (!empty($user_info['profile_picture']) && file_exists($upload_dir . $user_info['profile_picture'])) {
                                unlink($upload_dir . $user_info['profile_picture']);
                            }
                        }
                    }
                }

                if (empty($error_message)) {
                    // Update user profile
                    $stmt = $pdo->query("SHOW COLUMNS FROM users");
                    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);

                    $update_columns = ['nama = ?', 'email = ?', 'username = ?'];
                    $update_values = [$nama, $email, $username];

                    if (in_array('jabatan', $columns) && !empty($jabatan)) {
                        $update_columns[] = 'jabatan = ?';
                        $update_values[] = $jabatan;
                    }

                    if (in_array('no_hp', $columns)) {
                        $update_columns[] = 'no_hp = ?';
                        $update_values[] = $no_hp;
                    }

                    // Add profile picture to update if uploaded
                    if ($profile_picture && in_array('profile_picture', $columns)) {
                        $update_columns[] = 'profile_picture = ?';
                        $update_values[] = $profile_picture;
                    }

                    $update_values[] = $user_id;

                    $sql = "UPDATE users SET " . implode(', ', $update_columns) . " WHERE id = ?";
                    $stmt = $pdo->prepare($sql);

                    if ($stmt->execute($update_values)) {
                        $success_message = "Profil berhasil diupdate!";
                        // Refresh user info
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$user_id]);
                        $user_info = $stmt->fetch();
                    } else {
                        $error_message = "Gagal mengupdate profil!";
                    }
                }
            }
        } catch (PDOException $e) {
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
    <title>Setting Profil - Admin Panel</title>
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
            max-width: 800px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .back-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-btn:hover {
            background: #5a6268;
        }

        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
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
        .form-group select {
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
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
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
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

        /* Profile Picture Upload */
        .profile-picture-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }

        .profile-picture-container {
            position: relative;
            display: inline-block;
            margin-bottom: 15px;
        }

        .profile-picture-preview {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid #3498db;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 48px;
            font-weight: 600;
        }

        .profile-picture-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
            cursor: pointer;
        }

        .profile-picture-container:hover .profile-picture-overlay {
            opacity: 1;
        }

        .profile-picture-overlay i {
            color: white;
            font-size: 24px;
        }

        .upload-btn {
            background: #28a745;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 12px;
            margin-top: 10px;
        }

        .upload-btn:hover {
            background: #218838;
        }

        .file-input {
            display: none;
        }

        .upload-info {
            font-size: 12px;
            color: #666;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="tambah_admin.php" class="back-btn">
                <i class="fas fa-arrow-left"></i>
                Kembali
            </a>
            <div>
                <h1>Setting Profil</h1>
                <p style="color: #666; margin: 5px 0 0 0;">Kelola informasi profil Anda</p>
            </div>
        </div>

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

        <div class="form-container">
            <h3 style="margin-bottom: 20px; color: #2c3e50;">
                <i class="fas fa-user-cog"></i> Informasi Profil
            </h3>
            <form method="POST" enctype="multipart/form-data">
                <!-- Profile Picture Section -->
                <div class="profile-picture-section">
                    <h4 style="margin-bottom: 15px; color: #2c3e50;">Foto Profil</h4>
                    <div class="profile-picture-container" onclick="document.getElementById('profile_picture').click()">
                        <?php if (!empty($user_info['profile_picture']) && file_exists('../uploads/profiles/' . $user_info['profile_picture'])): ?>
                            <img src="../uploads/profiles/<?php echo htmlspecialchars($user_info['profile_picture']); ?>"
                                 alt="Profile Picture" class="profile-picture-preview" id="profilePreview">
                        <?php else: ?>
                            <div class="profile-picture-preview" id="profilePreview">
                                <?php echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                        <div class="profile-picture-overlay">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                    <br>
                    <input type="file" name="profile_picture" id="profile_picture" class="file-input"
                           accept="image/*" onchange="previewImage(this)">
                    <button type="button" class="upload-btn" onclick="document.getElementById('profile_picture').click()">
                        <i class="fas fa-upload"></i> Pilih Foto
                    </button>
                    <div class="upload-info">
                        Format: JPG, PNG, GIF | Maksimal: 5MB
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap *</label>
                        <input type="text" name="nama" id="nama" required 
                               value="<?php echo htmlspecialchars($user_info['nama'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" name="email" id="email" required 
                               value="<?php echo htmlspecialchars($user_info['email'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" name="username" id="username" required 
                               value="<?php echo htmlspecialchars($user_info['username'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan</label>
                        <input type="text" name="jabatan" id="jabatan" 
                               value="<?php echo htmlspecialchars($user_info['jabatan'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp">No. HP</label>
                        <input type="text" name="no_hp" id="no_hp" 
                               value="<?php echo htmlspecialchars($user_info['no_hp'] ?? ''); ?>">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Simpan Perubahan
                </button>
            </form>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('profilePreview');
            const file = input.files[0];

            if (file) {
                // Validate file type
                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Format file tidak didukung! Gunakan JPG, PNG, atau GIF.');
                    input.value = '';
                    return;
                }

                // Validate file size (5MB)
                if (file.size > 5 * 1024 * 1024) {
                    alert('Ukuran file terlalu besar! Maksimal 5MB.');
                    input.value = '';
                    return;
                }

                const reader = new FileReader();
                reader.onload = function(e) {
                    // Create img element if not exists
                    if (preview.tagName !== 'IMG') {
                        const img = document.createElement('img');
                        img.className = 'profile-picture-preview';
                        img.id = 'profilePreview';
                        img.alt = 'Profile Picture';
                        preview.parentNode.replaceChild(img, preview);
                    }
                    document.getElementById('profilePreview').src = e.target.result;
                };
                reader.readAsDataURL(file);
            }
        }

        // Auto-hide success message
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
