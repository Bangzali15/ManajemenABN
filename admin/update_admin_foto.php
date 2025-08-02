<?php
require_once '../config/database.php';

try {
    // Check if there are any users
    $stmt = $pdo->query("SELECT id, nama, foto FROM users");
    $users = $stmt->fetchAll();
    
    echo "<h2>Update Foto Admin</h2>";
    
    if (empty($users)) {
        echo "❌ Tidak ada user yang ditemukan.";
        exit;
    }
    
    // Check if we have sample photos in uploads/profiles
    $profile_dir = '../uploads/profiles/';
    $sample_photos = [];
    
    if (is_dir($profile_dir)) {
        $files = scandir($profile_dir);
        foreach ($files as $file) {
            if (in_array(strtolower(pathinfo($file, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif'])) {
                $sample_photos[] = $file;
            }
        }
    }
    
    echo "<h3>Daftar Admin:</h3>";
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Nama</th><th>Foto Saat Ini</th><th>Preview</th><th>Aksi</th></tr>";
    
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>" . $user['id'] . "</td>";
        echo "<td>" . htmlspecialchars($user['nama']) . "</td>";
        echo "<td>" . ($user['foto'] ? htmlspecialchars($user['foto']) : 'Belum ada') . "</td>";
        echo "<td>";
        if ($user['foto'] && file_exists($profile_dir . $user['foto'])) {
            echo "<img src='../uploads/profiles/" . htmlspecialchars($user['foto']) . "' style='width: 50px; height: 50px; border-radius: 50%; object-fit: cover;'>";
        } else {
            echo "<div style='width: 50px; height: 50px; border-radius: 50%; background: #3498db; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;'>";
            echo strtoupper(substr($user['nama'], 0, 1));
            echo "</div>";
        }
        echo "</td>";
        echo "<td>";
        
        if (!empty($sample_photos)) {
            echo "<form method='POST' style='display: inline;'>";
            echo "<input type='hidden' name='user_id' value='" . $user['id'] . "'>";
            echo "<select name='foto_file'>";
            echo "<option value=''>Pilih foto...</option>";
            foreach ($sample_photos as $photo) {
                echo "<option value='" . htmlspecialchars($photo) . "'>" . htmlspecialchars($photo) . "</option>";
            }
            echo "</select>";
            echo "<button type='submit' name='update_foto'>Update</button>";
            echo "</form>";
        } else {
            echo "Tidak ada foto sample";
        }
        
        echo "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Handle form submission
    if (isset($_POST['update_foto']) && isset($_POST['user_id']) && isset($_POST['foto_file'])) {
        $user_id = (int)$_POST['user_id'];
        $foto_file = $_POST['foto_file'];
        
        if (!empty($foto_file) && file_exists($profile_dir . $foto_file)) {
            $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
            if ($stmt->execute([$foto_file, $user_id])) {
                echo "<div style='background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
                echo "✅ Foto berhasil diupdate untuk user ID: $user_id";
                echo "</div>";
                echo "<script>setTimeout(function(){ location.reload(); }, 1000);</script>";
            } else {
                echo "<div style='background: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin: 10px 0;'>";
                echo "❌ Gagal mengupdate foto";
                echo "</div>";
            }
        }
    }
    
    echo "<br><h3>Foto Sample yang Tersedia:</h3>";
    if (!empty($sample_photos)) {
        echo "<div style='display: flex; gap: 10px; flex-wrap: wrap;'>";
        foreach ($sample_photos as $photo) {
            echo "<div style='text-align: center;'>";
            echo "<img src='../uploads/profiles/" . htmlspecialchars($photo) . "' style='width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 2px solid #ddd;'>";
            echo "<br><small>" . htmlspecialchars($photo) . "</small>";
            echo "</div>";
        }
        echo "</div>";
    } else {
        echo "<p>Tidak ada foto sample. Upload foto ke folder uploads/profiles/</p>";
    }
    
    echo "<br><br><a href='data_siswa.php'>← Kembali ke Data Siswa</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
