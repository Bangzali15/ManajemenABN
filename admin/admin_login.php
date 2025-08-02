<?php
session_start();
require_once '../config/database.php';

$error_message = '';
$success_message = '';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: data_siswa.php');
    exit();
}

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_input = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login_input) || empty($password)) {
        $error_message = 'Username/Email dan password harus diisi!';
    } else {
        try {
            // Debug: Log login attempt
            error_log("Admin Login Attempt - Username: " . $login_input);
            
            // Check if status column exists
            $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'status'");
            $status_column_exists = $stmt->rowCount() > 0;
            
            // Check user credentials (only admin users)
            if ($status_column_exists) {
                $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan, status FROM users WHERE (username = ? OR email = ?) AND jabatan IN ('Administrator', 'Admin')");
            } else {
                $stmt = $pdo->prepare("SELECT id, username, nama, email, password, jabatan FROM users WHERE (username = ? OR email = ?) AND jabatan IN ('Administrator', 'Admin')");
            }
            $stmt->execute([$login_input, $login_input]);
            $user = $stmt->fetch();

            // Debug: Log user found
            if ($user) {
                error_log("Admin Login - User found: " . $user['username'] . " | Jabatan: " . $user['jabatan']);
            } else {
                error_log("Admin Login - User not found or not admin");
            }

            if ($user && password_verify($password, $user['password'])) {
                // Check if user is active (if status field exists)
                if ($status_column_exists && isset($user['status']) && $user['status'] == 'tidak_aktif') {
                    $error_message = 'Akun admin Anda tidak aktif. Hubungi super administrator!';
                    error_log("Admin Login - User account inactive: " . $user['username']);
                } else {
                    // Set session variables
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['nama'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_jabatan'] = $user['jabatan'];
                    $_SESSION['username'] = $user['username'];

                    error_log("Admin Login - Success: " . $user['username'] . " logged in successfully");
                    error_log("Admin Login - Session Data: " . print_r($_SESSION, true));
                    error_log("Admin Login - User ID: " . $user['id'] . " | Email: " . $user['email']);
                    
                    // Force session write
                    session_write_close();
                    session_start();
                    
                    // Verify session was saved
                    error_log("Admin Login - After session write: " . print_r($_SESSION, true));
                    
                    // Redirect to admin dashboard
                    header('Location: data_siswa.php');
                    exit();
                }
            } else {
                $error_message = 'Username/Email atau password salah, atau Anda bukan admin!';
                error_log("Admin Login - Failed: Invalid credentials for " . $login_input);
            }
        } catch (PDOException $e) {
            $error_message = 'Terjadi kesalahan sistem. Silakan coba lagi!';
            error_log("Admin Login - Database Error: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SDIT</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-container {
            background: white;
            border-radius: 25px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            width: 1000px;
            max-width: 95vw;
            height: 650px;
            display: flex;
            position: relative;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .left-section {
            flex: 1;
            background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            border-right: 1px solid rgba(0, 0, 0, 0.05);
        }

        .right-section {
            flex: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #8e44ad 100%);
            padding: 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            position: relative;
            overflow: hidden;
            position: relative;
        }

        /* .curved-divider removed */

        .logo {
            position: absolute;
            top: 40px;
            left: 40px;
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 10;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .logo-icon:hover {
            transform: scale(1.1);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .logo-text {
            font-size: 16px;
            color: #2c3e50;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 40px;
        }

        .welcome-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .welcome-subtitle {
            color: #7f8c8d;
            font-size: 1rem;
        }

        .signin-section {
            text-align: center;
        }

        .signin-title {
            font-size: 3rem;
            font-weight: 800;
            color: white;
            margin-bottom: 8px;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
            letter-spacing: 2px;
        }

        .signin-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            margin-bottom: 50px;
            font-weight: 300;
            letter-spacing: 1px;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-control {
            width: 100%;
            padding: 18px 25px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.15);
            color: white;
            font-size: 16px;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .form-control::placeholder {
            color: rgba(255, 255, 255, 0.8);
            font-weight: 300;
        }

        .form-control:focus {
            outline: none;
            border-color: rgba(255, 255, 255, 0.9);
            background: rgba(255, 255, 255, 0.25);
            box-shadow: 0 0 20px rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .input-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: rgba(255, 255, 255, 0.7);
            font-size: 18px;
        }

        .form-control.with-icon {
            padding-left: 50px;
        }

        .btn-login {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%);
            border: none;
            border-radius: 15px;
            color: white;
            font-size: 18px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 25px;
            box-shadow: 0 8px 25px rgba(39, 174, 96, 0.3);
            letter-spacing: 1px;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #219a52 0%, #27ae60 100%);
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(39, 174, 96, 0.4);
        }

        .forgot-password {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 14px;
        }

        .forgot-password:hover {
            color: white;
        }

        .copyright {
            position: absolute;
            bottom: 20px;
            right: 20px;
            color: rgba(255, 255, 255, 0.7);
            font-size: 12px;
        }

        .alert {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
            font-size: 14px;
        }

        .alert-danger {
            background: rgba(231, 76, 60, 0.9);
            color: white;
        }

        .alert-success {
            background: rgba(46, 204, 113, 0.9);
            color: white;
        }

        .background-icons {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0.1;
            pointer-events: none;
        }

        .bg-icon {
            position: absolute;
            color: white;
            font-size: 24px;
        }

        .bg-icon:nth-child(1) { top: 20%; left: 20%; }
        .bg-icon:nth-child(2) { top: 40%; right: 25%; }
        .bg-icon:nth-child(3) { bottom: 30%; left: 15%; }
        .bg-icon:nth-child(4) { bottom: 20%; right: 20%; }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
                height: auto;
                width: 100%;
                max-width: 400px;
            }
            
            .left-section, .right-section {
                flex: none;
                padding: 30px 20px;
            }
            
            /* .curved-divider removed */
            
            .welcome-title, .signin-title {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Left Section -->
        <div class="left-section">
            <div class="logo">
                <div class="logo-icon">
                    <img src="../assets/images/sdit.png" alt="Logo" style="width: 25px; height: 25px; object-fit: contain;">
                </div>
                <div class="logo-text">Admin Portal</div>
            </div>
            
            <div class="welcome-text">
                <img src="../assets/images/admin.jpeg" alt="SDIT Logo" style="width: 100%; height: 350px; object-fit: cover; border-radius: 20px; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2); margin-bottom: 40px; transition: all 0.3s ease; filter: brightness(1.05) contrast(1.1);">
            </div>
        </div>

        <!-- Curved Divider removed -->

        <!-- Right Section -->
        <div class="right-section">
            <!-- Background Icons -->
            <div class="background-icons">
                <i class="fas fa-key bg-icon"></i>
                <i class="fas fa-lock bg-icon"></i>
                <i class="fas fa-user-shield bg-icon"></i>
                <i class="fas fa-at bg-icon"></i>
            </div>

            <div class="signin-section">
                <div class="signin-title">SIGN IN</div>
                <div class="signin-subtitle">TO ACCESS THE PORTAL</div>

                <?php if ($error_message): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success_message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="form-group">
                        <i class="fas fa-user input-icon"></i>
                        <input type="text" name="login" class="form-control with-icon" 
                               placeholder="Enter User Name Here" 
                               value="<?php echo htmlspecialchars($_POST['login'] ?? ''); ?>" required>
                    </div>

                    <div class="form-group">
                        <i class="fas fa-eye input-icon"></i>
                        <input type="password" name="password" class="form-control with-icon" 
                               placeholder="Enter Password" required>
                    </div>

                    <button type="submit" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>

                    <div class="text-center">
                        <a href="#!" class="forgot-password" onclick="alert('Hubungi super admin untuk reset password')">
                            Forget Password?
                        </a>
                        <br><br>
                        <a href="check_admin_setup.php" style="color: rgba(255, 255, 255, 0.6); font-size: 12px; text-decoration: none;">
                            Database Setup
                        </a>
                    </div>
                </form>
            </div>

            <div class="copyright">
                Copyright © <?php echo date('Y'); ?> SDIT Admin Portal. All rights reserved.
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    <script>
        // Add loading effect to login button
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.querySelector('form');
            const loginButton = document.querySelector('.btn-login');
            
            loginForm.addEventListener('submit', function() {
                loginButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
                loginButton.disabled = true;
            });

            // Security warning for admin access
            console.log('%cSTOP!', 'color: red; font-size: 50px; font-weight: bold;');
            console.log('%cIni adalah portal admin yang aman. Jangan masukkan informasi login Anda jika diminta oleh orang lain.', 'color: red; font-size: 16px;');
        });
    </script>
</body>
</html>
