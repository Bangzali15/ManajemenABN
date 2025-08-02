<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Function to generate avatar with initials
function generateAvatar($name, $size = 200) {
    $initials = '';
    $words = explode(' ', trim($name));
    foreach ($words as $word) {
        if (!empty($word)) {
            $initials .= strtoupper(substr($word, 0, 1));
            if (strlen($initials) >= 2) break;
        }
    }
    
    if (empty($initials)) {
        $initials = 'A';
    }
    
    // Create image
    $image = imagecreate($size, $size);
    
    // Colors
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
    
    // Add text
    $font_size = $size * 0.4;
    $font_file = null; // Use default font
    
    // Calculate text position
    $text_box = imagettfbbox($font_size, 0, $font_file, $initials);
    if ($text_box === false) {
        // Fallback to imagestring if TTF not available
        $font_size = 5;
        $text_width = imagefontwidth($font_size) * strlen($initials);
        $text_height = imagefontheight($font_size);
        $x = ($size - $text_width) / 2;
        $y = ($size - $text_height) / 2;
        imagestring($image, $font_size, $x, $y, $initials, $text_color);
    } else {
        $text_width = $text_box[4] - $text_box[0];
        $text_height = $text_box[1] - $text_box[5];
        $x = ($size - $text_width) / 2;
        $y = ($size - $text_height) / 2 + $text_height;
        imagettftext($image, $font_size, 0, $x, $y, $text_color, $font_file, $initials);
    }
    
    return $image;
}

$user_id = $_SESSION['user_id'];

echo "<h2>🎨 Generate Avatar</h2>";

try {
    // Get user info
    $stmt = $pdo->prepare("SELECT nama FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user_info = $stmt->fetch();
    
    if (!$user_info) {
        echo "❌ User tidak ditemukan!";
        exit;
    }
    
    $nama = $user_info['nama'];
    echo "<p>Generating avatar untuk: <strong>" . htmlspecialchars($nama) . "</strong></p>";
    
    // Create uploads/profiles directory if not exists
    $profile_dir = '../uploads/profiles/';
    if (!is_dir($profile_dir)) {
        mkdir($profile_dir, 0755, true);
    }
    
    // Generate avatar
    $avatar = generateAvatar($nama);
    
    // Save avatar
    $filename = 'avatar_' . $user_id . '_' . time() . '.png';
    $filepath = $profile_dir . $filename;
    
    if (imagepng($avatar, $filepath)) {
        echo "✅ Avatar berhasil dibuat: $filename<br>";
        echo "📁 Path: $filepath<br>";
        echo "🖼️ Preview:<br>";
        echo "<img src='../uploads/profiles/$filename' style='width: 100px; height: 100px; border-radius: 50%; border: 2px solid #ddd;'><br><br>";
        
        // Update user foto in database
        try {
            $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
            if ($stmt->execute([$filename, $user_id])) {
                echo "✅ Database berhasil diupdate!<br>";
                echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
                echo "🎉 <strong>Berhasil!</strong> Avatar telah dibuat dan disimpan. Silakan refresh halaman data_siswa.php untuk melihat perubahan.";
                echo "</div>";
            } else {
                echo "❌ Gagal update database<br>";
            }
        } catch (PDOException $e) {
            echo "❌ Error update database: " . $e->getMessage() . "<br>";
            echo "💡 Mungkin kolom 'foto' belum ada. <a href='add_foto_column.php'>Klik di sini untuk menambahkan kolom</a><br>";
        }
    } else {
        echo "❌ Gagal menyimpan avatar<br>";
    }
    
    // Clean up
    imagedestroy($avatar);
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}

echo "<br><br>";
echo "<a href='data_siswa.php'>← Kembali ke Data Siswa</a> | ";
echo "<a href='debug_foto.php'>🔍 Debug Foto</a>";
?>
