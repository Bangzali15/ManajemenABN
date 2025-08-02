<?php
session_start();
require_once '../config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Create uploads/profiles directory if not exists
$profile_dir = '../uploads/profiles/';
if (!is_dir($profile_dir)) {
    mkdir($profile_dir, 0755, true);
}

// Get user info
$stmt = $pdo->prepare("SELECT nama FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_info = $stmt->fetch();

if (!$user_info) {
    echo "User tidak ditemukan!";
    exit;
}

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

// Colors based on first letter
$colors = [
    ['bg' => '#3498db', 'text' => '#ffffff'], // Blue
    ['bg' => '#2ecc71', 'text' => '#ffffff'], // Green
    ['bg' => '#9b59b6', 'text' => '#ffffff'], // Purple
    ['bg' => '#e74c3c', 'text' => '#ffffff'], // Red
    ['bg' => '#e67e22', 'text' => '#ffffff'], // Orange
    ['bg' => '#1abc9c', 'text' => '#ffffff'], // Turquoise
    ['bg' => '#34495e', 'text' => '#ffffff'], // Dark Gray
    ['bg' => '#f39c12', 'text' => '#ffffff'], // Yellow
];

$color_index = ord($initials[0]) % count($colors);
$selected_color = $colors[$color_index];

// Create SVG avatar
$svg_content = '<?xml version="1.0" encoding="UTF-8"?>
<svg width="200" height="200" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
    <circle cx="100" cy="100" r="100" fill="' . $selected_color['bg'] . '"/>
    <text x="100" y="120" font-family="Arial, sans-serif" font-size="80" font-weight="bold" text-anchor="middle" fill="' . $selected_color['text'] . '">' . $initials . '</text>
</svg>';

// Save SVG file
$filename = 'avatar_' . $user_id . '_' . time() . '.svg';
$filepath = $profile_dir . $filename;

if (file_put_contents($filepath, $svg_content)) {
    echo "<h2>✅ Avatar SVG berhasil dibuat!</h2>";
    echo "<p>File: $filename</p>";
    echo "<p>Path: $filepath</p>";
    
    // Show preview
    echo "<h3>Preview:</h3>";
    echo "<img src='../uploads/profiles/$filename' style='width: 100px; height: 100px; border-radius: 50%; border: 2px solid #ddd;'>";
    
    // Update database
    try {
        $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
        if ($stmt->execute([$filename, $user_id])) {
            echo "<h3>✅ Database berhasil diupdate!</h3>";
            echo "<div style='background: #d4edda; color: #155724; padding: 15px; border-radius: 5px; margin: 10px 0;'>";
            echo "🎉 <strong>Berhasil!</strong> Avatar SVG telah dibuat dan disimpan. Silakan refresh halaman data_siswa.php untuk melihat perubahan.";
            echo "</div>";
        } else {
            echo "<h3>❌ Gagal update database</h3>";
        }
    } catch (PDOException $e) {
        echo "<h3>❌ Error update database: " . $e->getMessage() . "</h3>";
        echo "<p>Mungkin kolom 'foto' belum ada. <a href='setup_foto_simple.php'>Klik di sini untuk setup</a></p>";
    }
    
} else {
    echo "<h2>❌ Gagal menyimpan avatar SVG</h2>";
}

echo "<br><br>";
echo "<a href='data_siswa.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>← Kembali ke Data Siswa</a>";
echo " | ";
echo "<a href='setup_foto_simple.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Setup Foto</a>";
?>
