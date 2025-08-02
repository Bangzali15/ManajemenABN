<?php
require_once '../config/database.php';

echo "<h2>Struktur Tabel Users</h2>";

try {
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll();

    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";

    $available_columns = [];
    foreach ($columns as $column) {
        $available_columns[] = $column['Field'];
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "<td>" . $column['Extra'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";

    echo "<h3>Kolom yang Tersedia:</h3>";
    echo "<p><strong>Kolom yang ada:</strong> " . implode(', ', $available_columns) . "</p>";

    $needed_columns = ['role', 'no_hp', 'created_at', 'jabatan'];
    echo "<h3>Status Kolom yang Dibutuhkan:</h3>";
    foreach ($needed_columns as $col) {
        $status = in_array($col, $available_columns) ? "✅ Ada" : "❌ Tidak ada";
        echo "<p><strong>$col:</strong> $status</p>";
    }

    echo "<h3>Sample Data:</h3>";
    $stmt = $pdo->query("SELECT * FROM users LIMIT 3");
    $users = $stmt->fetchAll();

    echo "<table border='1' style='border-collapse: collapse; width: 100%; margin-top: 10px;'>";
    if (!empty($users)) {
        // Header
        echo "<tr>";
        foreach (array_keys($users[0]) as $key) {
            if (!is_numeric($key)) {
                echo "<th>" . $key . "</th>";
            }
        }
        echo "</tr>";

        // Data
        foreach ($users as $user) {
            echo "<tr>";
            foreach ($user as $key => $value) {
                if (!is_numeric($key)) {
                    echo "<td>" . htmlspecialchars($value) . "</td>";
                }
            }
            echo "</tr>";
        }
    }
    echo "</table>";

    echo "<h3>Rekomendasi:</h3>";
    if (!in_array('role', $available_columns)) {
        echo "<p>🔧 Perlu menambahkan kolom 'role' untuk membedakan admin dan user lain</p>";
    }
    if (!in_array('no_hp', $available_columns)) {
        echo "<p>🔧 Perlu menambahkan kolom 'no_hp' untuk menyimpan nomor HP</p>";
    }
    if (!in_array('created_at', $available_columns)) {
        echo "<p>🔧 Perlu menambahkan kolom 'created_at' untuk timestamp</p>";
    }

    echo "<p><a href='tambah_admin.php' style='color: #007bff;'>← Kembali ke Tambah Admin</a></p>";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>

<style>
table { border-collapse: collapse; width: 100%; margin: 10px 0; }
th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
th { background-color: #f2f2f2; }
body { font-family: Arial, sans-serif; margin: 20px; }
</style>
