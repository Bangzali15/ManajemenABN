<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Tambah Admin</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f8f9fa;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .alert-info {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input, select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }
        .btn {
            background: #007bff;
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
        }
        .btn:hover {
            background: #0056b3;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🧪 Test Tambah Admin</h1>
        
        <div class="alert alert-info">
            <strong>Info:</strong> Ini adalah halaman test untuk memastikan tidak ada redirect ke index.php
        </div>

        <?php
        // Start session
        session_start();
        
        echo "<div class='alert alert-success'>";
        echo "<strong>Session Status:</strong> " . (isset($_SESSION['user_id']) ? "Logged in (ID: " . $_SESSION['user_id'] . ")" : "Not logged in");
        echo "</div>";
        
        // Simple form processing
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            echo "<div class='alert alert-success'>";
            echo "<strong>Form submitted successfully!</strong><br>";
            echo "Nama: " . htmlspecialchars($_POST['nama'] ?? '') . "<br>";
            echo "Email: " . htmlspecialchars($_POST['email'] ?? '') . "<br>";
            echo "Username: " . htmlspecialchars($_POST['username'] ?? '') . "<br>";
            echo "Jabatan: " . htmlspecialchars($_POST['jabatan'] ?? '') . "<br>";
            echo "</div>";
        }
        ?>

        <h2>Form Tambah Admin</h2>
        <form method="POST">
            <div class="row">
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
            
            <div class="row">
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
            
            <div class="row">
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
            
            <div class="form-group">
                <label for="no_hp">No. HP</label>
                <input type="text" name="no_hp" id="no_hp" 
                       value="<?php echo htmlspecialchars($_POST['no_hp'] ?? ''); ?>"
                       placeholder="08xxxxxxxxxx">
            </div>
            
            <button type="submit" class="btn">
                💾 Test Submit Form
            </button>
        </form>

        <hr style="margin: 30px 0;">
        
        <h2>Navigation Test</h2>
        <p>Test link ke halaman lain:</p>
        <a href="test_redirect.php" class="btn" style="text-decoration: none; margin-right: 10px;">🔍 Test Redirect</a>
        <a href="debug_session.php" class="btn" style="text-decoration: none; margin-right: 10px;">🐛 Debug Session</a>
        <a href="kelola_absensi_guru.php" class="btn" style="text-decoration: none;">⬅️ Kembali ke Kelola Absensi</a>
        
        <hr style="margin: 30px 0;">
        
        <h2>Debug Info</h2>
        <p><strong>Current URL:</strong> <?php echo $_SERVER['REQUEST_URI']; ?></p>
        <p><strong>Script Name:</strong> <?php echo $_SERVER['SCRIPT_NAME']; ?></p>
        <p><strong>HTTP Host:</strong> <?php echo $_SERVER['HTTP_HOST']; ?></p>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <p><strong>User ID:</strong> <?php echo $_SESSION['user_id']; ?></p>
            <p><strong>Role:</strong> <?php echo $_SESSION['role'] ?? 'not set'; ?></p>
        <?php else: ?>
            <p style="color: orange;"><strong>Warning:</strong> No user_id in session</p>
        <?php endif; ?>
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
            
            // Show loading
            const btn = document.querySelector('.btn[type="submit"]');
            btn.innerHTML = '⏳ Processing...';
            btn.disabled = true;
        });
        
        console.log('Test page loaded successfully - no redirect occurred');
    </script>
</body>
</html>
