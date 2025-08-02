<?php
require_once '../config/database.php';

echo "<!DOCTYPE html>";
echo "<html><head><title>Setup Profile Picture</title>";
echo "<style>body{font-family:Arial,sans-serif;margin:20px;} .success{color:green;} .error{color:red;} .info{color:blue;}</style>";
echo "</head><body>";

echo "<h2>🔧 Setup Profile Picture Feature</h2>";

try {
    // 1. Cek dan tambahkan kolom profile_picture
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    $profile_picture_exists = $stmt->fetch();
    
    if (!$profile_picture_exists) {
        echo "<p class='info'>📝 Menambahkan kolom 'profile_picture' ke tabel users...</p>";
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) NULL");
        echo "<p class='success'>✅ Kolom 'profile_picture' berhasil ditambahkan!</p>";
    } else {
        echo "<p class='success'>✅ Kolom 'profile_picture' sudah ada.</p>";
    }
    
    // 2. Buat direktori upload
    $upload_dir = '../uploads/';
    $profiles_dir = '../uploads/profiles/';
    
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
        echo "<p class='success'>✅ Direktori 'uploads' berhasil dibuat!</p>";
    } else {
        echo "<p class='success'>✅ Direktori 'uploads' sudah ada.</p>";
    }
    
    if (!file_exists($profiles_dir)) {
        mkdir($profiles_dir, 0777, true);
        echo "<p class='success'>✅ Direktori 'uploads/profiles' berhasil dibuat!</p>";
    } else {
        echo "<p class='success'>✅ Direktori 'uploads/profiles' sudah ada.</p>";
    }
    
    // 3. Buat file .htaccess untuk keamanan
    $htaccess_content = "# Prevent direct access to PHP files\n";
    $htaccess_content .= "<Files \"*.php\">\n";
    $htaccess_content .= "    Order Deny,Allow\n";
    $htaccess_content .= "    Deny from all\n";
    $htaccess_content .= "</Files>\n\n";
    $htaccess_content .= "# Allow only image files\n";
    $htaccess_content .= "<FilesMatch \"\\.(jpg|jpeg|png|gif)$\">\n";
    $htaccess_content .= "    Order Allow,Deny\n";
    $htaccess_content .= "    Allow from all\n";
    $htaccess_content .= "</FilesMatch>\n";
    
    file_put_contents($profiles_dir . '.htaccess', $htaccess_content);
    echo "<p class='success'>✅ File .htaccess untuk keamanan berhasil dibuat!</p>";
    
    // 4. Test upload directory permissions
    if (is_writable($profiles_dir)) {
        echo "<p class='success'>✅ Direktori upload memiliki permission yang benar.</p>";
    } else {
        echo "<p class='error'>❌ Direktori upload tidak memiliki permission write!</p>";
        echo "<p class='info'>💡 Jalankan: chmod 777 " . realpath($profiles_dir) . "</p>";
    }
    
    // 5. Tampilkan struktur tabel
    echo "<h3>📋 Struktur Tabel Users:</h3>";
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr style='background: #f0f0f0;'><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr>";
    
    foreach ($columns as $column) {
        $highlight = ($column['Field'] == 'profile_picture') ? "style='background-color: #ffffcc;'" : "";
        echo "<tr $highlight>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . ($column['Default'] ?: 'NULL') . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>🎯 Next Steps:</h3>";
    echo "<ol>";
    echo "<li>✅ Database setup complete</li>";
    echo "<li>✅ Upload directories created</li>";
    echo "<li>✅ Security files in place</li>";
    echo "<li>🔗 <a href='profile.php'>Test Profile Picture Upload</a></li>";
    echo "<li>🔗 <a href='tambah_admin.php'>Go to Admin Management</a></li>";
    echo "</ol>";
    
    echo "<div style='background: #e7f3ff; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<h4>📝 Features Added:</h4>";
    echo "<ul>";
    echo "<li>✅ Profile picture upload in profile.php</li>";
    echo "<li>✅ Avatar display in admin dropdown</li>";
    echo "<li>✅ Avatar display in admin table</li>";
    echo "<li>✅ Image validation (type & size)</li>";
    echo "<li>✅ Automatic old image cleanup</li>";
    echo "<li>✅ Fallback to initials if no image</li>";
    echo "</ul>";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<p class='error'>❌ Database Error: " . $e->getMessage() . "</p>";
} catch (Exception $e) {
    echo "<p class='error'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "</body></html>";
?>
