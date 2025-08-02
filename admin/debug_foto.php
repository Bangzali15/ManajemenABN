<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>🔍 Debug Foto Profil</h2>";

try {
    // 1. Check if foto column exists
    echo "<h3>1. Cek Kolom 'foto' di tabel users:</h3>";
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'foto'");
    $column_exists = $stmt->fetch();
    
    if ($column_exists) {
        echo "✅ Kolom 'foto' sudah ada<br>";
        echo "Type: " . $column_exists['Type'] . "<br>";
        echo "Null: " . $column_exists['Null'] . "<br><br>";
    } else {
        echo "❌ Kolom 'foto' belum ada!<br>";
        echo "<a href='add_foto_column.php'>👉 Klik di sini untuk menambahkan kolom foto</a><br><br>";
    }
    
    // 2. Check current user data
    echo "<h3>2. Data User Saat Ini (ID: $user_id):</h3>";
    if ($column_exists) {
        $stmt = $pdo->prepare("SELECT id, nama, jabatan, foto FROM users WHERE id = ?");
    } else {
        $stmt = $pdo->prepare("SELECT id, nama, jabatan FROM users WHERE id = ?");
    }
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if ($user_info) {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        foreach ($user_info as $key => $value) {
            echo "<tr><td>$key</td><td>" . ($value ? htmlspecialchars($value) : '<em>NULL/Empty</em>') . "</td></tr>";
        }
        echo "</table><br>";
    } else {
        echo "❌ User tidak ditemukan!<br><br>";
    }
    
    // 3. Check uploads/profiles directory
    echo "<h3>3. Cek Folder uploads/profiles:</h3>";
    $profile_dir = '../uploads/profiles/';
    
    if (is_dir($profile_dir)) {
        echo "✅ Folder uploads/profiles ada<br>";
        
        $files = scandir($profile_dir);
        $image_files = [];
        foreach ($files as $file) {
            if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                $image_files[] = $file;
            }
        }
        
        if (!empty($image_files)) {
            echo "📁 File gambar yang tersedia (" . count($image_files) . "):<br>";
            foreach ($image_files as $file) {
                echo "- $file<br>";
            }
        } else {
            echo "📁 Folder kosong (tidak ada file gambar)<br>";
        }
    } else {
        echo "❌ Folder uploads/profiles tidak ada!<br>";
        echo "👉 Membuat folder...<br>";
        if (mkdir($profile_dir, 0755, true)) {
            echo "✅ Folder berhasil dibuat<br>";
        } else {
            echo "❌ Gagal membuat folder<br>";
        }
    }
    
    echo "<br>";
    
    // 4. Test foto path if user has foto
    if ($column_exists && !empty($user_info['foto'])) {
        echo "<h3>4. Test Path Foto:</h3>";
        $foto_path = $profile_dir . $user_info['foto'];
        echo "Path lengkap: $foto_path<br>";
        
        if (file_exists($foto_path)) {
            echo "✅ File foto ada<br>";
            echo "📏 Ukuran: " . filesize($foto_path) . " bytes<br>";
            echo "🖼️ Preview:<br>";
            echo "<img src='../uploads/profiles/" . htmlspecialchars($user_info['foto']) . "' style='width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;'><br>";
        } else {
            echo "❌ File foto tidak ditemukan di path: $foto_path<br>";
        }
    }
    
    // 5. Quick fix - assign sample photo
    if ($column_exists && empty($user_info['foto'])) {
        echo "<h3>5. Quick Fix - Assign Sample Photo:</h3>";
        
        // Check if we have any sample photos
        if (is_dir($profile_dir)) {
            $files = scandir($profile_dir);
            $sample_photo = null;
            
            foreach ($files as $file) {
                if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                    $sample_photo = $file;
                    break;
                }
            }
            
            if ($sample_photo) {
                echo "<form method='POST'>";
                echo "Assign foto sample: <strong>$sample_photo</strong> ";
                echo "<button type='submit' name='assign_sample' value='$sample_photo'>Assign</button>";
                echo "</form>";
                
                if (isset($_POST['assign_sample'])) {
                    $sample_file = $_POST['assign_sample'];
                    $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                    if ($stmt->execute([$sample_file, $user_id])) {
                        echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
                        echo "✅ Foto berhasil di-assign! Refresh halaman untuk melihat perubahan.";
                        echo "</div>";
                        echo "<script>setTimeout(function(){ location.reload(); }, 2000);</script>";
                    }
                }
            } else {
                echo "❌ Tidak ada foto sample di folder uploads/profiles<br>";
                echo "👉 Upload foto ke folder tersebut terlebih dahulu<br>";
            }
        }
    }
    
} catch (PDOException $e) {
    echo "❌ Database Error: " . $e->getMessage();
}

echo "<br><br>";
echo "<a href='data_siswa.php'>← Kembali ke Data Siswa</a> | ";
echo "<a href='update_admin_foto.php'>🖼️ Kelola Foto Admin</a>";
?>
