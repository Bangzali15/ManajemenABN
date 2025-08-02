<?php
// Start session manually
session_start();

// Include database
require_once '../config/database.php';

// Simple login check
if (!isset($_SESSION['user_id'])) {
    echo "Session not found. Redirecting to login...";
    echo "<script>setTimeout(function(){ window.location.href = '../login.php'; }, 2000);</script>";
    exit();
}

echo "<!-- Debug: User ID = " . $_SESSION['user_id'] . " -->";
echo "<!-- Debug: Role = " . ($_SESSION['role'] ?? 'not set') . " -->";

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// Get user info
try {
    $stmt = $pdo->prepare("SELECT nama, jabatan, role FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if (!$user_info) {
        echo "User not found in database";
        exit();
    }
    
    echo "<!-- Debug: User found = " . $user_info['nama'] . ", Role = " . $user_info['role'] . " -->";
    
} catch (PDOException $e) {
    echo "Database error: " . $e->getMessage();
    exit();
}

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
        }

        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid #34495e;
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

        .menu-item:hover {
            background: #34495e;
            color: white;
            border-left-color: #3498db;
        }

        .menu-item.active {
            background: #34495e;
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
            color: #2c3e50;
            font-size: 24px;
            font-weight: 600;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }

        .user-details span {
            display: block;
            font-size: 12px;
            color: #666;
        }

        /* Content */
        .content {
            padding: 30px;
        }

        /* Form Styles */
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
            transition: border-color 0.3s ease;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #3498db;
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
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        /* Alert Styles */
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
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }

        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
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
                <a href="tambah_admin_fix.php" class="menu-item active">
                    <i class="fas fa-user-plus"></i>
                    Tambah Admin
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1>Tambah Admin</h1>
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
                    <h3 style="margin-bottom: 20px; color: #2c3e50;">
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
                                    <option value="Administrator" <?php echo (($_POST['jabatan'] ?? '') == 'Administrator') ? 'selected' : ''; ?>>Administrator</option>
                                    <option value="Kepala Sekolah" <?php echo (($_POST['jabatan'] ?? '') == 'Kepala Sekolah') ? 'selected' : ''; ?>>Kepala Sekolah</option>
                                    <option value="Wakil Kepala Sekolah" <?php echo (($_POST['jabatan'] ?? '') == 'Wakil Kepala Sekolah') ? 'selected' : ''; ?>>Wakil Kepala Sekolah</option>
                                    <option value="Staff TU" <?php echo (($_POST['jabatan'] ?? '') == 'Staff TU') ? 'selected' : ''; ?>>Staff TU</option>
                                    <option value="Operator" <?php echo (($_POST['jabatan'] ?? '') == 'Operator') ? 'selected' : ''; ?>>Operator</option>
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
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Admin
                        </button>
                    </form>
                </div>

                <!-- Daftar Admin -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-users-cog"></i> Daftar Admin</h3>
                    </div>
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
                                        <i class="fas fa-inbox"></i><br>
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
            </div>
        </div>
    </div>

    <script>
        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Password dan konfirmasi password tidak cocok!');
                return false;
            }

            if (password.length < 6) {
                e.preventDefault();
                alert('Password minimal 6 karakter!');
                return false;
            }
        });
    </script>
</body>
</html>
