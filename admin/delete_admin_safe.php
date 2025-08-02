<?php
require_once '../config/database.php';

echo "<h2>Safe Admin Deletion</h2>";

// Get admin ID from URL parameter
$admin_id = $_GET['id'] ?? null;

if (!$admin_id) {
    echo "<p style='color: red;'>❌ ID admin tidak diberikan!</p>";
    echo "<p>Gunakan: delete_admin_safe.php?id=1</p>";
    exit();
}

try {
    // Check if admin exists
    $stmt = $pdo->prepare("SELECT id, username, nama, email, jabatan FROM users WHERE id = ? AND jabatan IN ('Administrator', 'Admin')");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
    
    if (!$admin) {
        echo "<p style='color: red;'>❌ Admin dengan ID {$admin_id} tidak ditemukan!</p>";
        exit();
    }
    
    echo "<h3>Admin yang akan dihapus:</h3>";
    echo "<p><strong>ID:</strong> {$admin['id']}</p>";
    echo "<p><strong>Username:</strong> {$admin['username']}</p>";
    echo "<p><strong>Nama:</strong> {$admin['nama']}</p>";
    echo "<p><strong>Email:</strong> {$admin['email']}</p>";
    echo "<p><strong>Jabatan:</strong> {$admin['jabatan']}</p>";
    
    // Check related data
    echo "<h3>Mengecek data terkait...</h3>";
    
    $related_tables = [
        'absensi_guru' => 'admin_id',
        'absensi_siswa' => 'admin_id', 
        'log_aktivitas' => 'user_id',
        'transaksi_keuangan' => 'admin_id',
        'laporan_absensi' => 'created_by',
        'notifikasi' => 'user_id'
    ];
    
    $has_related_data = false;
    
    foreach ($related_tables as $table => $column) {
        // Check if table exists
        $stmt = $pdo->query("SHOW TABLES LIKE '{$table}'");
        if ($stmt->rowCount() > 0) {
            // Check if column exists
            $stmt = $pdo->query("SHOW COLUMNS FROM {$table} LIKE '{$column}'");
            if ($stmt->rowCount() > 0) {
                // Count related records
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM {$table} WHERE {$column} = ?");
                $stmt->execute([$admin_id]);
                $count = $stmt->fetch()['count'];
                
                if ($count > 0) {
                    echo "<p style='color: orange;'>⚠️ Tabel '{$table}': {$count} record(s) terkait</p>";
                    $has_related_data = true;
                } else {
                    echo "<p style='color: green;'>✅ Tabel '{$table}': Tidak ada data terkait</p>";
                }
            } else {
                echo "<p style='color: blue;'>ℹ️ Tabel '{$table}': Kolom '{$column}' tidak ada</p>";
            }
        } else {
            echo "<p style='color: blue;'>ℹ️ Tabel '{$table}': Tidak ada</p>";
        }
    }
    
    if ($has_related_data) {
        echo "<h3>Pilihan:</h3>";
        echo "<p><strong>1. Hapus semua data terkait (BERBAHAYA!)</strong></p>";
        echo "<p><a href='delete_admin_force.php?id={$admin_id}' style='color: red;' onclick='return confirm(\"PERHATIAN: Semua data terkait akan dihapus! Lanjutkan?\")'>Hapus Semua Data Terkait</a></p>";
        
        echo "<p><strong>2. Nonaktifkan admin (AMAN)</strong></p>";
        echo "<p><a href='deactivate_admin.php?id={$admin_id}' style='color: orange;'>Nonaktifkan Admin</a></p>";
        
        echo "<p><strong>3. Transfer data ke admin lain</strong></p>";
        echo "<p><a href='transfer_admin_data.php?id={$admin_id}' style='color: blue;'>Transfer Data</a></p>";
        
    } else {
        echo "<h3>✅ Tidak ada data terkait!</h3>";
        echo "<p><a href='delete_admin_confirm.php?id={$admin_id}' style='color: red;' onclick='return confirm(\"Yakin ingin menghapus admin ini?\")'>Hapus Admin</a></p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><p><a href='admin_login.php'>Kembali ke Admin Login</a></p>";
?> 