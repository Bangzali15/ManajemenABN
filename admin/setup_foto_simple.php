<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>🔧 Setup Foto Profil (Simple)</h2>";

try {
    // Step 1: Add foto column if not exists
    echo "<h3>Step 1: Menambahkan kolom 'foto' ke tabel users</h3>";
    
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'foto'");
    $column_exists = $stmt->fetch();
    
    if (!$column_exists) {
        $sql = "ALTER TABLE users ADD COLUMN foto VARCHAR(255) NULL AFTER email";
        $pdo->exec($sql);
        echo "✅ Kolom 'foto' berhasil ditambahkan!<br>";
    } else {
        echo "✅ Kolom 'foto' sudah ada.<br>";
    }
    
    // Step 2: Create uploads/profiles directory
    echo "<h3>Step 2: Membuat folder uploads/profiles</h3>";
    
    $profile_dir = '../uploads/profiles/';
    if (!is_dir($profile_dir)) {
        if (mkdir($profile_dir, 0755, true)) {
            echo "✅ Folder uploads/profiles berhasil dibuat!<br>";
        } else {
            echo "❌ Gagal membuat folder uploads/profiles<br>";
        }
    } else {
        echo "✅ Folder uploads/profiles sudah ada.<br>";
    }
    
    // Step 3: Check GD extension
    echo "<h3>Step 3: Check GD Extension</h3>";
    
    if (extension_loaded('gd')) {
        echo "✅ GD extension sudah aktif.<br>";
    } else {
        echo "❌ GD extension tidak aktif.<br>";
        echo "<div style='background: #fff3cd; color: #856404; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
        echo "<strong>Cara mengaktifkan GD extension:</strong><br>";
        echo "1. Buka file php.ini (biasanya di C:\\xampp\\php\\php.ini)<br>";
        echo "2. Cari baris ;extension=gd<br>";
        echo "3. Hapus tanda ; di depannya menjadi extension=gd<br>";
        echo "4. Restart Apache<br>";
        echo "</div>";
    }
    
    // Step 4: Use existing sample photo or create placeholder
    echo "<h3>Step 4: Setup foto untuk user saat ini</h3>";
    
    $stmt = $pdo->prepare("SELECT nama, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if ($user_info) {
        echo "User: " . htmlspecialchars($user_info['nama']) . "<br>";
        
        if (empty($user_info['foto'])) {
            // Check if there are existing photos in uploads/profiles
            $existing_photos = [];
            if (is_dir($profile_dir)) {
                $files = scandir($profile_dir);
                foreach ($files as $file) {
                    if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                        $existing_photos[] = $file;
                    }
                }
            }
            
            if (!empty($existing_photos)) {
                echo "<h4>Foto yang tersedia:</h4>";
                echo "<form method='POST'>";
                echo "<div style='display: flex; gap: 10px; flex-wrap: wrap; margin: 10px 0;'>";
                
                foreach ($existing_photos as $photo) {
                    echo "<div style='text-align: center; border: 2px solid #ddd; border-radius: 8px; padding: 10px;'>";
                    echo "<img src='../uploads/profiles/$photo' style='width: 80px; height: 80px; border-radius: 50%; object-fit: cover;'><br>";
                    echo "<input type='radio' name='selected_photo' value='$photo' id='photo_$photo'>";
                    echo "<label for='photo_$photo' style='font-size: 12px;'>" . substr($photo, 0, 15) . "</label>";
                    echo "</div>";
                }
                
                echo "</div>";
                echo "<button type='submit' name='assign_photo' style='background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer;'>Gunakan Foto Terpilih</button>";
                echo "</form>";
                
                if (isset($_POST['assign_photo']) && isset($_POST['selected_photo'])) {
                    $selected_photo = $_POST['selected_photo'];
                    if (in_array($selected_photo, $existing_photos)) {
                        $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                        if ($stmt->execute([$selected_photo, $user_id])) {
                            echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
                            echo "✅ Foto berhasil di-assign!";
                            echo "</div>";
                            echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
                        }
                    }
                }
            } else {
                echo "<div style='background: #f8d7da; color: #721c24; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "<strong>Tidak ada foto sample.</strong><br>";
                echo "Silakan upload foto ke folder uploads/profiles/ atau aktifkan GD extension untuk generate avatar otomatis.";
                echo "</div>";
                
                // Create a simple placeholder file
                echo "<h4>Membuat placeholder:</h4>";
                $placeholder_content = "PLACEHOLDER_" . $user_id;
                $placeholder_file = "placeholder_" . $user_id . ".txt";
                
                if (file_put_contents($profile_dir . $placeholder_file, $placeholder_content)) {
                    echo "✅ Placeholder dibuat: $placeholder_file<br>";
                    
                    $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                    if ($stmt->execute([$placeholder_file, $user_id])) {
                        echo "✅ Database diupdate dengan placeholder!<br>";
                    }
                }
            }
        } else {
            echo "✅ User sudah memiliki foto: " . htmlspecialchars($user_info['foto']) . "<br>";
            
            // Show current photo
            $foto_path = "../uploads/profiles/" . $user_info['foto'];
            if (file_exists($foto_path)) {
                echo "<div style='margin: 10px 0;'>";
                echo "<strong>Foto saat ini:</strong><br>";
                if (in_array(strtolower(pathinfo($user_info['foto'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                    echo "<img src='$foto_path' style='width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;'>";
                } else {
                    echo "<div style='width: 100px; height: 100px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; border: 2px solid #ddd;'>";
                    echo strtoupper(substr($user_info['nama'], 0, 1));
                    echo "</div>";
                }
                echo "</div>";
            }
        }
    }
    
    // Step 5: Test display
    echo "<h3>Step 5: Test Display</h3>";
    
    $stmt = $pdo->prepare("SELECT nama, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    echo "<div style='display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;'>";
    echo "<div style='width: 50px; height: 50px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; overflow: hidden; position: relative; border: 3px solid #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15);'>";
    
    if (!empty($user_info['foto'])) {
        $foto_path = "../uploads/profiles/" . htmlspecialchars($user_info['foto']);
        if (file_exists("../uploads/profiles/" . $user_info['foto'])) {
            if (in_array(strtolower(pathinfo($user_info['foto'], PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                echo "<img src='$foto_path' style='width: 100%; height: 100%; object-fit: cover;' alt='Profile'>";
            } else {
                echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
            }
        } else {
            echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
        }
    } else {
        echo strtoupper(substr($user_info['nama'] ?? 'A', 0, 1));
    }
    
    echo "</div>";
    echo "<div>";
    echo "<div style='font-weight: 600;'>" . htmlspecialchars($user_info['nama']) . "</div>";
    echo "<div style='color: #666; font-size: 14px;'>Administrator</div>";
    echo "</div>";
    echo "</div>";
    
    echo "<br>";
    echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
    echo "🎉 <strong>Setup selesai!</strong> Silakan refresh halaman data_siswa.php untuk melihat perubahan.";
    echo "</div>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<br><br>";
echo "<a href='data_siswa.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Kembali ke Data Siswa</a>";
?>
