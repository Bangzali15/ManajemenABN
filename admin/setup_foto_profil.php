<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

echo "<h2>🔧 Setup Foto Profil</h2>";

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
    
    // Step 3: Generate avatar for current user
    echo "<h3>Step 3: Generate avatar untuk user saat ini</h3>";
    
    $stmt = $pdo->prepare("SELECT nama, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if ($user_info) {
        echo "User: " . htmlspecialchars($user_info['nama']) . "<br>";
        
        if (empty($user_info['foto'])) {
            // Generate simple avatar using GD
            $nama = $user_info['nama'];
            $initials = '';
            $words = explode(' ', trim($nama));
            foreach ($words as $word) {
                if (!empty($word)) {
                    $initials .= strtoupper(substr($word, 0, 1));
                    if (strlen($initials) >= 2) break;
                }
            }
            
            if (empty($initials)) {
                $initials = 'A';
            }
            
            // Create simple avatar
            $size = 200;
            $image = imagecreate($size, $size);
            
            // Colors based on first letter
            $colors = [
                ['bg' => [52, 152, 219], 'text' => [255, 255, 255]], // Blue
                ['bg' => [46, 204, 113], 'text' => [255, 255, 255]], // Green
                ['bg' => [155, 89, 182], 'text' => [255, 255, 255]], // Purple
                ['bg' => [231, 76, 60], 'text' => [255, 255, 255]],  // Red
                ['bg' => [230, 126, 34], 'text' => [255, 255, 255]], // Orange
            ];
            
            $color_index = ord($initials[0]) % count($colors);
            $selected_color = $colors[$color_index];
            
            $bg_color = imagecolorallocate($image, $selected_color['bg'][0], $selected_color['bg'][1], $selected_color['bg'][2]);
            $text_color = imagecolorallocate($image, $selected_color['text'][0], $selected_color['text'][1], $selected_color['text'][2]);
            
            // Fill background
            imagefill($image, 0, 0, $bg_color);
            
            // Add text (using imagestring as fallback)
            $font_size = 5;
            $text_width = imagefontwidth($font_size) * strlen($initials);
            $text_height = imagefontheight($font_size);
            $x = ($size - $text_width) / 2;
            $y = ($size - $text_height) / 2;
            imagestring($image, $font_size, $x, $y, $initials, $text_color);
            
            // Save avatar
            $filename = 'avatar_' . $user_id . '_' . time() . '.png';
            $filepath = $profile_dir . $filename;
            
            if (imagepng($image, $filepath)) {
                echo "✅ Avatar berhasil dibuat: $filename<br>";
                
                // Update database
                $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
                if ($stmt->execute([$filename, $user_id])) {
                    echo "✅ Database berhasil diupdate!<br>";
                } else {
                    echo "❌ Gagal update database<br>";
                }
            } else {
                echo "❌ Gagal menyimpan avatar<br>";
            }
            
            imagedestroy($image);
        } else {
            echo "✅ User sudah memiliki foto: " . htmlspecialchars($user_info['foto']) . "<br>";
        }
    }
    
    // Step 4: Test display
    echo "<h3>Step 4: Test Display</h3>";
    
    $stmt = $pdo->prepare("SELECT nama, foto FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    echo "<div style='display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8f9fa; border-radius: 8px;'>";
    echo "<div style='width: 50px; height: 50px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; overflow: hidden; position: relative; border: 3px solid #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.15);'>";
    
    if (!empty($user_info['foto'])) {
        $foto_path = "../uploads/profiles/" . htmlspecialchars($user_info['foto']);
        if (file_exists("../uploads/profiles/" . $user_info['foto'])) {
            echo "<img src='$foto_path' style='width: 100%; height: 100%; object-fit: cover;' alt='Profile'>";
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
    echo "🎉 <strong>Setup selesai!</strong> Silakan refresh halaman data_siswa.php untuk melihat foto profil.";
    echo "</div>";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<br><br>";
echo "<a href='data_siswa.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Kembali ke Data Siswa</a>";
?>
