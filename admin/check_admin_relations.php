<?php
session_start();
require_once '../config/database.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

if (!isset($_GET['admin_id'])) {
    echo json_encode(['error' => 'Admin ID required']);
    exit();
}

$admin_id = (int)$_GET['admin_id'];
$user_id = $_SESSION['user_id'];

// Prevent self-deletion
if ($admin_id == $user_id) {
    echo json_encode([
        'has_relations' => true,
        'relations' => ['Anda tidak dapat menghapus akun Anda sendiri']
    ]);
    exit();
}

try {
    $relations = [];
    
    // Check absensi table
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM absensi WHERE created_by = ?");
        $stmt->execute([$admin_id]);
        $count = $stmt->fetch()['count'];
        if ($count > 0) {
            $relations[] = "Data Absensi ($count record)";
        }
    } catch (PDOException $e) {
        // Table might not exist, skip
    }
    
    // Check siswa table
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM siswa WHERE created_by = ?");
        $stmt->execute([$admin_id]);
        $count = $stmt->fetch()['count'];
        if ($count > 0) {
            $relations[] = "Data Siswa ($count record)";
        }
    } catch (PDOException $e) {
        // Table might not exist, skip
    }
    
    // Check kelas table
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM kelas WHERE created_by = ?");
        $stmt->execute([$admin_id]);
        $count = $stmt->fetch()['count'];
        if ($count > 0) {
            $relations[] = "Data Kelas ($count record)";
        }
    } catch (PDOException $e) {
        // Table might not exist, skip
    }
    
    // Check mata_pelajaran table
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM mata_pelajaran WHERE created_by = ?");
        $stmt->execute([$admin_id]);
        $count = $stmt->fetch()['count'];
        if ($count > 0) {
            $relations[] = "Data Mata Pelajaran ($count record)";
        }
    } catch (PDOException $e) {
        // Table might not exist, skip
    }
    
    // Check other possible tables with foreign key references
    $other_tables = [
        'jadwal_pelajaran' => 'created_by',
        'nilai' => 'created_by',
        'pengumuman' => 'created_by',
        'laporan' => 'created_by'
    ];
    
    foreach ($other_tables as $table => $column) {
        try {
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM $table WHERE $column = ?");
            $stmt->execute([$admin_id]);
            $count = $stmt->fetch()['count'];
            if ($count > 0) {
                $relations[] = "Data " . ucwords(str_replace('_', ' ', $table)) . " ($count record)";
            }
        } catch (PDOException $e) {
            // Table or column might not exist, skip
            continue;
        }
    }
    
    echo json_encode([
        'has_relations' => !empty($relations),
        'relations' => $relations
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
