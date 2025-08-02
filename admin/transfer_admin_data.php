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

// Get admin to be deleted
$admin_to_delete = null;
if (isset($_GET['admin_id'])) {
    $admin_id = (int)$_GET['admin_id'];
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin_to_delete = $stmt->fetch();
}

// Get list of other admins for transfer
$stmt = $pdo->prepare("SELECT id, nama, username FROM users WHERE id != ? ORDER BY nama");
$stmt->execute([$admin_id ?? 0]);
$other_admins = $stmt->fetchAll();

// Handle transfer and delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transfer_to'])) {
    $admin_id = (int)$_POST['admin_id'];
    $transfer_to = (int)$_POST['transfer_to'];
    
    if ($admin_id == $user_id) {
        $error_message = "Anda tidak dapat menghapus akun Anda sendiri!";
    } else {
        try {
            $pdo->beginTransaction();
            
            // Transfer data to new admin
            $tables_to_update = [
                'absensi' => 'created_by',
                'siswa' => 'created_by',
                'kelas' => 'created_by',
                'mata_pelajaran' => 'created_by',
                'jadwal_pelajaran' => 'created_by',
                'nilai' => 'created_by',
                'pengumuman' => 'created_by',
                'laporan' => 'created_by'
            ];
            
            $transferred_count = 0;
            foreach ($tables_to_update as $table => $column) {
                try {
                    $stmt = $pdo->prepare("UPDATE $table SET $column = ? WHERE $column = ?");
                    $result = $stmt->execute([$transfer_to, $admin_id]);
                    if ($result) {
                        $transferred_count += $stmt->rowCount();
                    }
                } catch (PDOException $e) {
                    // Table might not exist, continue
                    continue;
                }
            }
            
            // Now delete the admin
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$admin_id]);
            
            $pdo->commit();
            
            header('Location: tambah_admin.php?success=4&transferred=' . $transferred_count);
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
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
    <title>Transfer Data Admin</title>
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

        .warning-card {
            border-left: 4px solid #f39c12;
            background: #fef9e7;
        }

        .danger-card {
            border-left: 4px solid #e74c3c;
            background: #fdf2f2;
        }

        h1, h2, h3 {
            color: #2c3e50;
            margin-bottom: 15px;
        }

        .admin-info {
            background: #e9ecef;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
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

        select, input {
            width: 100%;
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
            margin-right: 10px;
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn:hover {
            opacity: 0.9;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .steps {
            list-style: none;
            counter-reset: step-counter;
        }

        .steps li {
            counter-increment: step-counter;
            margin-bottom: 15px;
            padding-left: 40px;
            position: relative;
        }

        .steps li::before {
            content: counter(step-counter);
            position: absolute;
            left: 0;
            top: 0;
            background: #3498db;
            color: white;
            width: 25px;
            height: 25px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <h1><i class="fas fa-exchange-alt"></i> Transfer Data Admin</h1>
            <p>Sebelum menghapus admin, Anda perlu mentransfer data yang terkait ke admin lain.</p>
        </div>

        <?php if ($error_message): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($admin_to_delete): ?>
            <div class="card warning-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Admin yang akan dihapus:</h3>
                <div class="admin-info">
                    <strong><?php echo htmlspecialchars($admin_to_delete['nama']); ?></strong><br>
                    Username: <?php echo htmlspecialchars($admin_to_delete['username']); ?><br>
                    Email: <?php echo htmlspecialchars($admin_to_delete['email']); ?>
                </div>
            </div>

            <div class="card">
                <h3><i class="fas fa-cogs"></i> Langkah-langkah:</h3>
                <ol class="steps">
                    <li>Pilih admin tujuan untuk transfer data</li>
                    <li>Sistem akan memindahkan semua data terkait</li>
                    <li>Admin akan dihapus setelah transfer selesai</li>
                </ol>
            </div>

            <div class="card">
                <form method="POST">
                    <input type="hidden" name="admin_id" value="<?php echo $admin_to_delete['id']; ?>">
                    
                    <div class="form-group">
                        <label for="transfer_to">Transfer data ke admin:</label>
                        <select name="transfer_to" id="transfer_to" required>
                            <option value="">-- Pilih Admin --</option>
                            <?php foreach ($other_admins as $admin): ?>
                                <option value="<?php echo $admin['id']; ?>">
                                    <?php echo htmlspecialchars($admin['nama']) . ' (' . htmlspecialchars($admin['username']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-exchange-alt"></i> Transfer & Hapus Admin
                    </button>
                    <a href="tambah_admin.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Batal
                    </a>
                </form>
            </div>

            <div class="card danger-card">
                <h3><i class="fas fa-exclamation-triangle"></i> Peringatan!</h3>
                <p>Tindakan ini tidak dapat dibatalkan. Pastikan Anda telah memilih admin tujuan yang tepat untuk transfer data.</p>
            </div>
        <?php else: ?>
            <div class="card">
                <p>Admin tidak ditemukan. <a href="tambah_admin.php">Kembali ke daftar admin</a></p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
