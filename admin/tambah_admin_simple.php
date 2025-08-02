<?php
require_once '../config/database.php';
session_start();

// Cek apakah user sudah login (tanpa role checking ketat)
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'tambah_admin';

// Get user info
$stmt = $pdo->prepare("SELECT nama, jabatan FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $jabatan = trim($_POST['jabatan']);
    $no_hp = trim($_POST['no_hp']);
    
    // Validasi
    if (empty($nama) || empty($email) || empty($username) || empty($password) || empty($jabatan)) {
        $error_message = "Semua field wajib diisi!";
    } elseif ($password !== $confirm_password) {
        $error_message = "Password dan konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error_message = "Password minimal 6 karakter!";
    } else {
        try {
            // Cek apakah username atau email sudah ada
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->fetch()) {
                $error_message = "Username atau email sudah digunakan!";
            } else {
                // Hash password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Insert admin baru
                $stmt = $pdo->prepare("
                    INSERT INTO users (nama, email, username, password, role, jabatan, no_hp, created_at) 
                    VALUES (?, ?, ?, ?, 'admin', ?, ?, NOW())
                ");
                
                if ($stmt->execute([$nama, $email, $username, $hashed_password, $jabatan, $no_hp])) {
                    $success_message = "Admin baru berhasil ditambahkan!";
                    // Reset form
                    $_POST = array();
                } else {
                    $error_message = "Gagal menambahkan admin!";
                }
            }
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
}

// Get list of existing admins
$admin_list = [];
try {
    $stmt = $pdo->query("
        SELECT id, nama, email, username, jabatan, no_hp, created_at 
        FROM users 
        WHERE role = 'admin' 
        ORDER BY created_at DESC
    ");
    $admin_list = $stmt->fetchAll();
} catch (PDOException $e) {
    $admin_list = [];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Admin - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f8f9fa;
            color: #333;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        .form-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            padding: 30px;
            margin-bottom: 30px;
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
            background: #3498db;
            color: white;
        }

        .btn:hover {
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

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Tambah Admin</h1>
            <p>Kelola admin sistem</p>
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

        <!-- Form Tambah Admin -->
        <div class="form-container">
            <h3 style="margin-bottom: 20px;">
                <i class="fas fa-user-plus"></i> Tambah Admin Baru
            </h3>
            <form method="POST">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap *</label>
                        <input type="text" name="nama" id="nama" required 
                               value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>"
                               placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" name="email" id="email" required 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                               placeholder="admin@example.com">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" name="username" id="username" required 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                               placeholder="Masukkan username">
                    </div>
                    <div class="form-group">
                        <label for="jabatan">Jabatan *</label>
                        <select name="jabatan" id="jabatan" required>
                            <option value="">Pilih Jabatan</option>
                            <option value="Administrator">Administrator</option>
                            <option value="Kepala Sekolah">Kepala Sekolah</option>
                            <option value="Wakil Kepala Sekolah">Wakil Kepala Sekolah</option>
                            <option value="Staff TU">Staff TU</option>
                            <option value="Operator">Operator</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" name="password" id="password" required 
                               placeholder="Minimal 6 karakter">
                    </div>
                    <div class="form-group">
                        <label for="confirm_password">Konfirmasi Password *</label>
                        <input type="password" name="confirm_password" id="confirm_password" required 
                               placeholder="Ulangi password">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="no_hp">No. HP</label>
                        <input type="text" name="no_hp" id="no_hp" 
                               value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ''); ?>"
                               placeholder="08xxxxxxxxxx">
                    </div>
                </div>
                <button type="submit" class="btn">
                    <i class="fas fa-save"></i> Simpan Admin
                </button>
            </form>
        </div>

        <!-- Daftar Admin -->
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Jabatan</th>
                    <th>No. HP</th>
                    <th>Terdaftar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($admin_list)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center; color: #666; padding: 30px;">
                            Belum ada data admin
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $no = 1;
                    foreach ($admin_list as $admin): 
                    ?>
                        <tr>
                            <td><?php echo $no++; ?></td>
                            <td><?php echo htmlspecialchars($admin['nama']); ?></td>
                            <td><?php echo htmlspecialchars($admin['username']); ?></td>
                            <td><?php echo htmlspecialchars($admin['email']); ?></td>
                            <td><?php echo htmlspecialchars($admin['jabatan']); ?></td>
                            <td><?php echo htmlspecialchars($admin['no_hp'] ?: '-'); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($admin['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
