<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>🧪 Test Foto Profil</h2>";

try {
    // Get user info with foto
    $stmt = $pdo->prepare("SELECT nama, jabatan, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if (!$user_info) {
        echo "❌ User tidak ditemukan!";
        exit;
    }
    
    echo "<h3>Data User:</h3>";
    echo "<pre>";
    print_r($user_info);
    echo "</pre>";
    
    echo "<h3>Test Avatar Display:</h3>";
    echo "<div style='display: flex; gap: 20px; align-items: center;'>";
    
    // Test 1: Small avatar (like in header)
    echo "<div>";
    echo "<h4>Small Avatar (35px):</h4>";
    echo "<div style='width: 35px; height: 35px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; overflow: hidden; position: relative; border: 2px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
    
    if (!empty($user_info['foto'])) {
        $foto_path = "../uploads/profiles/" . htmlspecialchars($user_info['foto']);
        echo "<img src='$foto_path' style='width: 100%; height: 100%; object-fit: cover; border-radius: 50%;' alt='Profile'>";
        echo "<div style='position: absolute; bottom: 0px; right: 0px; width: 10px; height: 10px; background: #28a745; border-radius: 50%; border: 2px solid white;'></div>";
    } else {
        echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
        echo "<div style='position: absolute; bottom: 0px; right: 0px; width: 10px; height: 10px; background: #28a745; border-radius: 50%; border: 2px solid white;'></div>";
    }
    
    echo "</div>";
    echo "</div>";
    
    // Test 2: Large avatar (like in dropdown)
    echo "<div>";
    echo "<h4>Large Avatar (50px):</h4>";
    echo "<div style='width: 50px; height: 50px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; overflow: hidden; position: relative; border: 3px solid #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15);'>";
    
    if (!empty($user_info['foto'])) {
        $foto_path = "../uploads/profiles/" . htmlspecialchars($user_info['foto']);
        echo "<img src='$foto_path' style='width: 100%; height: 100%; object-fit: cover; border-radius: 50%;' alt='Profile'>";
    } else {
        echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
    }
    
    echo "</div>";
    echo "</div>";
    
    echo "</div>";
    
    // Test 3: Check file existence
    if (!empty($user_info['foto'])) {
        echo "<h3>File Check:</h3>";
        $foto_path = "../uploads/profiles/" . $user_info['foto'];
        echo "Path: $foto_path<br>";
        echo "File exists: " . (file_exists($foto_path) ? "✅ Yes" : "❌ No") . "<br>";
        
        if (file_exists($foto_path)) {
            echo "File size: " . filesize($foto_path) . " bytes<br>";
            echo "MIME type: " . mime_content_type($foto_path) . "<br>";
        }
    }
    
    // Test 4: Raw HTML like in data_siswa.php
    echo "<h3>Raw HTML Test (seperti di data_siswa.php):</h3>";
    echo "<div class='user-avatar' style='width: 35px; height: 35px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; overflow: hidden; position: relative; border: 2px solid #fff; box-shadow: 0 2px 8px rgba(0,0,0,0.1);'>";
    
    if (!empty($user_info['foto'])) {
        echo "<img src='../uploads/profiles/" . htmlspecialchars($user_info['foto']) . "' alt='Profile' style='width: 100%; height: 100%; object-fit: cover; border-radius: 50%;'>";
        echo "<div style='position: absolute; bottom: 0px; right: 0px; width: 10px; height: 10px; background: #28a745; border-radius: 50%; border: 2px solid white;'></div>";
    } else {
        echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
        echo "<div style='position: absolute; bottom: 0px; right: 0px; width: 10px; height: 10px; background: #28a745; border-radius: 50%; border: 2px solid white;'></div>";
    }
    
    echo "</div>";
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage();
}

echo "<br><br>";
echo "<a href='data_siswa.php'>← Kembali ke Data Siswa</a> | ";
echo "<a href='generate_avatar.php'>🎨 Generate Avatar</a> | ";
echo "<a href='debug_foto.php'>🔍 Debug Foto</a>";
?>
