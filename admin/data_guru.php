<?php
require_once '../config/database.php';
require_once '../config/session.php';
require_once 'includes/avatar_helper.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$current_page = 'data_guru';

// Debug session data
error_log("Data Guru - Session Data: " . print_r($_SESSION, true));
error_log("Data Guru - User ID: " . ($_SESSION['user_id'] ?? 'not set'));
error_log("Data Guru - User Email: " . ($_SESSION['user_email'] ?? 'not set'));

// Get user info from session
$user_info = [
    'nama' => $_SESSION['user_name'] ?? 'Administrator',
    'jabatan' => $_SESSION['user_jabatan'] ?? 'Administrator',
    'email' => $_SESSION['user_email'] ?? '',
    'username' => $_SESSION['username'] ?? '',
    'foto' => null
];

// Get teachers data
$guru_data = [];
$search = isset($_GET['search']) ? $_GET['search'] : '';
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';

try {
    $query = "SELECT * FROM guru WHERE 1=1";
    $params = [];
    
    if (!empty($search)) {
        $query .= " AND (nama LIKE ? OR nip LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    
    if (!empty($status_filter)) {
        $query .= " AND status = ?";
        $params[] = $status_filter;
    }
    
    $query .= " ORDER BY nama";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $guru_data = $stmt->fetchAll();
} catch (PDOException $e) {
    $guru_data = [];
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_guru'])) {
        $niyag = $_POST['niyag'];
        $nama = $_POST['nama'];
        $status = $_POST['status']; // walikelas atau mapel
        $kelas = $_POST['kelas'];

        $jenis_kelamin = $_POST['jenis_kelamin'];
        $tanggal_lahir = $_POST['tanggal_lahir'];
        $alamat = $_POST['alamat'];
        $no_hp = $_POST['no_hp'];
        $email = $_POST['email'];
        
        try {
            $stmt = $pdo->prepare("
                INSERT INTO guru (nip, nama, status, kelas, jenis_kelamin, tanggal_lahir, alamat, no_hp, email, status_aktif, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())
            ");
            $stmt->execute([$niyag, $nama, $status, $kelas, $jenis_kelamin, $tanggal_lahir, $alamat, $no_hp, $email]);
            
            $success_message = "Data guru berhasil ditambahkan!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $guru_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }
    
    if (isset($_POST['update_status'])) {
        $guru_id = $_POST['guru_id'];
        $status_aktif = $_POST['status_aktif'];
        
        try {
            $stmt = $pdo->prepare("UPDATE guru SET status_aktif = ? WHERE id = ?");
            $stmt->execute([$status_aktif, $guru_id]);
            
            $success_message = "Status guru berhasil diupdate!";
            
            // Refresh data
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $guru_data = $stmt->fetchAll();
            
        } catch (PDOException $e) {
            $error_message = "Error: " . $e->getMessage();
        }
    }

    // Handle import Excel
    if (isset($_POST['import_excel']) && isset($_FILES['excel_file'])) {
        $file = $_FILES['excel_file'];

        if ($file['error'] == 0) {
            $allowed_extensions = ['xlsx', 'xls', 'csv'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            if (in_array($file_extension, $allowed_extensions)) {
                $upload_dir = '../uploads/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }

                $file_path = $upload_dir . 'import_guru_' . time() . '.' . $file_extension;

                if (move_uploaded_file($file['tmp_name'], $file_path)) {
                    // Process the file based on extension
                    $imported_count = 0;
                    $error_count = 0;

                    if ($file_extension == 'csv') {
                        // Handle CSV with better encoding detection
                        $content = file_get_contents($file_path);
                        
                        // Try to detect encoding and convert to UTF-8
                        $encoding = mb_detect_encoding($content, ['UTF-8', 'ISO-8859-1', 'Windows-1252'], true);
                        if ($encoding && $encoding !== 'UTF-8') {
                            $content = mb_convert_encoding($content, 'UTF-8', $encoding);
                            file_put_contents($file_path, $content);
                        }
                        
                        if (($handle = fopen($file_path, "r")) !== FALSE) {
                            $row = 0;
                            $headers_found = false;
                            
                            // Detect delimiter (comma, tab, or semicolon)
                            $first_line = fgets($handle);
                            rewind($handle);
                            
                            $tab_count = substr_count($first_line, "\t");
                            $comma_count = substr_count($first_line, ",");
                            $semicolon_count = substr_count($first_line, ";");
                            
                            if ($semicolon_count > $tab_count && $semicolon_count > $comma_count) {
                                $delimiter = ";";
                                $delimiter_name = "SEMICOLON";
                            } elseif ($tab_count > $comma_count) {
                                $delimiter = "\t";
                                $delimiter_name = "TAB";
                            } else {
                                $delimiter = ",";
                                $delimiter_name = "COMMA";
                            }
                            
                            error_log("Using delimiter: $delimiter_name");
                            
                            while (($data = fgetcsv($handle, 1000, $delimiter)) !== FALSE) {
                                $row++;
                                
                                // Skip empty rows
                                if (empty(array_filter($data))) {
                                    continue;
                                }
                                
                                // Skip header row (first non-empty row)
                                if (!$headers_found) {
                                    $headers_found = true;
                                    error_log("Skipping header row: " . implode(',', $data));
                                    continue;
                                }

                                // Clean and validate data
                                $clean_data = array_map('trim', $data);
                                
                                // Check if we have minimum required data (NIYAG and Nama)
                                if (count($clean_data) >= 2 && !empty($clean_data[0]) && !empty($clean_data[1])) {
                                    try {
                                        // Validate and set default values
                                        $nip = $clean_data[0];
                                        $nama = $clean_data[1];
                                        $status = !empty($clean_data[2]) ? strtolower($clean_data[2]) : 'mapel';
                                        
                                        // Validate status
                                        if (!in_array($status, ['walikelas', 'mapel'])) {
                                            $status = 'mapel';
                                        }
                                        
                                        $kelas = !empty($clean_data[3]) ? $clean_data[3] : '';
                                        $mata_pelajaran = !empty($clean_data[4]) ? $clean_data[4] : '';
                                        $jenis_kelamin = !empty($clean_data[5]) ? strtoupper($clean_data[5]) : 'L';
                                        
                                        // Validate jenis_kelamin
                                        if (!in_array($jenis_kelamin, ['L', 'P'])) {
                                            $jenis_kelamin = 'L';
                                        }
                                        
                                        // Validate tanggal_lahir
                                        $tanggal_lahir = date('Y-m-d');
                                        if (!empty($clean_data[6])) {
                                            $date_input = $clean_data[6];
                                            
                                            // Handle Excel date serial numbers
                                            if (preg_match('/^\d{2}\/\d{1,2}\/\d{2,4}$/', $date_input)) {
                                                $parts = explode('/', $date_input);
                                                if (count($parts) == 3) {
                                                    $day = intval($parts[0]);
                                                    $month = intval($parts[1]);
                                                    $year = intval($parts[2]);
                                                    
                                                    if ($year < 100) {
                                                        $year += ($year > 50) ? 1900 : 2000;
                                                    }
                                                    
                                                    if ($day >= 1 && $day <= 31 && $month >= 1 && $month <= 12 && $year >= 1900) {
                                                        $tanggal_lahir = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                                    }
                                                }
                                            } else {
                                                $date_formats = ['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y/m/d', 'm/d/Y'];
                                                foreach ($date_formats as $format) {
                                                    $date_obj = DateTime::createFromFormat($format, $date_input);
                                                    if ($date_obj && $date_obj->format($format) === $date_input) {
                                                        $tanggal_lahir = $date_obj->format('Y-m-d');
                                                        break;
                                                    }
                                                }
                                            }
                                        }
                                        
                                        $alamat = !empty($clean_data[7]) ? $clean_data[7] : '';
                                        
                                        // Handle phone number (fix scientific notation)
                                        $no_hp = '';
                                        if (!empty($clean_data[8])) {
                                            $phone = $clean_data[8];
                                            if (strpos($phone, 'E+') !== false) {
                                                $phone = number_format(floatval($phone), 0, '', '');
                                            }
                                            $phone = preg_replace('/[^0-9+]/', '', $phone);
                                            $no_hp = $phone;
                                        }
                                        
                                        $email = !empty($clean_data[9]) ? $clean_data[9] : '';
                                        
                                        // Check for duplicate NIP
                                        $check_stmt = $pdo->prepare("SELECT id FROM guru WHERE nip = ?");
                                        $check_stmt->execute([$nip]);
                                        if ($check_stmt->fetch()) {
                                            error_log("Row $row: NIP $nip already exists, skipping");
                                            $error_count++;
                                            continue;
                                        }
                                        
                                        $stmt = $pdo->prepare("
                                            INSERT INTO guru (nip, nama, status, kelas, mata_pelajaran, jenis_kelamin, tanggal_lahir, alamat, no_hp, email, status_aktif, created_at)
                                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aktif', NOW())
                                        ");
                                        $stmt->execute([$nip, $nama, $status, $kelas, $mata_pelajaran, $jenis_kelamin, $tanggal_lahir, $alamat, $no_hp, $email]);
                                        $imported_count++;
                                        error_log("Successfully imported row $row: $nama (NIP: $nip)");
                                    } catch (PDOException $e) {
                                        error_log("Import error row $row: " . $e->getMessage());
                                        $error_count++;
                                    }
                                } else {
                                    error_log("Skipping row $row - missing required data (NIP or Nama): " . implode(',', $clean_data));
                                    $error_count++;
                                }
                            }
                            fclose($handle);
                        }
                    }

                    // Clean up uploaded file
                    unlink($file_path);

                    if ($imported_count > 0) {
                        $success_message = "Berhasil import $imported_count data guru" . ($error_count > 0 ? " ($error_count data gagal/duplikat)" : "");

                        // Refresh data
                        $stmt = $pdo->prepare($query);
                        $stmt->execute($params);
                        $guru_data = $stmt->fetchAll();
                    } else {
                        if ($error_count > 0) {
                            $error_message = "Import gagal: $error_count data bermasalah. Periksa format file, pastikan NIP tidak duplikat, dan data wajib (NIP, Nama) terisi.";
                        } else {
                            $error_message = "Tidak ada data yang berhasil diimport. Pastikan file berisi data di baris ke-2 dan seterusnya dengan format: NIP, Nama, Status, Kelas, Mata Pelajaran, JK, Tanggal Lahir, Alamat, No HP, Email.";
                        }
                    }
                } else {
                    $error_message = "Gagal upload file";
                }
            } else {
                $error_message = "Format file tidak didukung. Gunakan Excel (.xlsx, .xls) atau CSV";
            }
        } else {
            $error_message = "Error upload file";
        }
    }
}

// Handle export Excel
if (isset($_GET['export']) && $_GET['export'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="data_guru_' . date('Y-m-d') . '.xls"');
    header('Cache-Control: max-age=0');

    echo '<table border="1">';
    echo '<tr>';
    echo '<th>NIYAG</th>';
    echo '<th>Nama</th>';
    echo '<th>Status</th>';
    echo '<th>Kelas</th>';
    echo '<th>Mata Pelajaran</th>';
    echo '<th>Jenis Kelamin</th>';
    echo '<th>Tanggal Lahir</th>';
    echo '<th>Alamat</th>';
    echo '<th>No HP</th>';
    echo '<th>Email</th>';
    echo '<th>Status Aktif</th>';
    echo '</tr>';

    foreach ($guru_data as $guru) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($guru['nip']) . '</td>';
        echo '<td>' . htmlspecialchars($guru['nama']) . '</td>';
        echo '<td>' . ($guru['status'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel') . '</td>';
        echo '<td>' . htmlspecialchars($guru['kelas'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($guru['mata_pelajaran'] ?? '') . '</td>';
        echo '<td>' . ($guru['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan') . '</td>';
        echo '<td>' . htmlspecialchars($guru['tanggal_lahir']) . '</td>';
        echo '<td>' . htmlspecialchars($guru['alamat']) . '</td>';
        echo '<td>' . htmlspecialchars($guru['no_hp']) . '</td>';
        echo '<td>' . htmlspecialchars($guru['email']) . '</td>';
        echo '<td>' . htmlspecialchars($guru['status_aktif']) . '</td>';
        echo '</tr>';
    }
    echo '</table>';
    exit;
}

// Handle download template
if (isset($_GET['download_template']) && $_GET['download_template'] == 'excel') {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment;filename="template_import_guru.xls"');
    header('Cache-Control: max-age=0');

    echo '<table border="1">';
    echo '<tr>';
    echo '<th>NIYAG</th>';
    echo '<th>Nama</th>';
    echo '<th>Status</th>';
    echo '<th>Kelas</th>';
    echo '<th>Mata Pelajaran</th>';
    echo '<th>Jenis Kelamin</th>';
    echo '<th>Tanggal Lahir</th>';
    echo '<th>Alamat</th>';
    echo '<th>No HP</th>';
    echo '<th>Email</th>';
    echo '</tr>';

    // Sample data
    echo '<tr>';
    echo '<td>196801011990031001</td>';
    echo '<td>Contoh Nama Guru</td>';
    echo '<td>walikelas</td>';
    echo '<td>1A</td>';
    echo '<td></td>';
    echo '<td>L</td>';
    echo '<td>1968-01-01</td>';
    echo '<td>Jl. Contoh Alamat No. 123</td>';
    echo '<td>081234567890</td>';
    echo '<td>guru@email.com</td>';
    echo '</tr>';

    echo '<tr>';
    echo '<td>197505152005012001</td>';
    echo '<td>Contoh Guru Mapel</td>';
    echo '<td>mapel</td>';
    echo '<td></td>';
    echo '<td>Matematika</td>';
    echo '<td>P</td>';
    echo '<td>1975-05-15</td>';
    echo '<td>Jl. Contoh Alamat No. 456</td>';
    echo '<td>081234567891</td>';
    echo '<td>guru2@email.com</td>';
    echo '</tr>';

    echo '</table>';
    exit;
}

// Mata pelajaran list
$mata_pelajaran_list = [
    'Matematika',
    'Bahasa Indonesia',
    'IPA',
    'IPS',
    'Bahasa Inggris',
    'Pendidikan Agama',
    'PKn',
    'Seni Budaya',
    'Penjaskes',
    'Muatan Lokal'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Guru - Admin Panel</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f8f9fa;
            color: #333;
        }

        .admin-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 250px;
            background: #2c3e50;
            color: white;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
        }

        .sidebar-header {
            padding: 20px;
            background: #34495e;
            border-bottom: 1px solid #3d566e;
        }

        .sidebar-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: white;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            color: rgba(255,255,255,0.8);
            font-size: 12px;
            margin: 0;
        }

        .sidebar-menu {
            padding: 20px 0;
        }

        .menu-item {
            display: block;
            padding: 12px 20px;
            color: #bdc3c7;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }

        .menu-item:hover,
        .menu-item.active {
            background: #007A0E;
            color: white;
            border-left-color: #007A0E;
        }

        .menu-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 0;
        }

        /* Header */
        .header {
            background: white;
            padding: 15px 30px;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            font-size: 24px;
            font-weight: 600;
            color: #2c3e50;
        }

        /* Admin Profile Header Component */
        .admin-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
            position: relative;
        }

        .admin-profile:hover {
            background: #f8f9fa;
        }

        .admin-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .admin-info {
            display: flex;
            flex-direction: column;
        }

        .admin-name {
            font-weight: 600;
            font-size: 14px;
            color: #2c3e50;
        }

        .admin-role {
            font-size: 12px;
            color: #666;
        }

        .btn-dropdown {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 4px;
            border-radius: 4px;
            transition: all 0.3s ease;
        }

        .btn-dropdown:hover {
            background: #e9ecef;
        }

        .dropdown {
            position: relative;
        }

        .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border-radius: 10px;
            z-index: 1000;
            border: 1px solid #e9ecef;
            overflow: hidden;
            margin-top: 5px;
        }

        .dropdown-menu.show {
            display: block;
            animation: dropdownSlide 0.3s ease-out;
        }

        .dropdown-menu a {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .dropdown-menu a:hover {
            background: #f8f9fa;
            color: #007bff;
        }

        .dropdown-menu a i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #3498db;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            overflow: hidden;
            position: relative;
            border: 2px solid #fff;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .user-avatar-large {
            width: 50px;
            height: 50px;
            background: #3498db;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            overflow: hidden;
            position: relative;
            border: 3px solid #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .user-avatar-large img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 50%;
        }

        .online-indicator {
            position: absolute;
            bottom: 0px;
            right: 0px;
            width: 10px;
            height: 10px;
            background: #28a745;
            border-radius: 50%;
            border: 2px solid white;
        }

        .user-details span {
            font-size: 14px;
            color: #666;
        }

        /* User Dropdown */
        .user-dropdown {
            position: relative;
            display: inline-block;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            cursor: pointer;
            padding: 8px 12px;
            border-radius: 8px;
            transition: all 0.3s ease;
        }

        .user-info:hover {
            background: #f8f9fa;
        }

        .dropdown-content {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background-color: white;
            min-width: 200px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.1);
            border-radius: 10px;
            z-index: 1000;
            border: 1px solid #e9ecef;
            overflow: hidden;
            margin-top: 5px;
        }

        .dropdown-content.show {
            display: block;
            animation: dropdownSlide 0.3s ease-out;
        }

        @keyframes dropdownSlide {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .dropdown-header {
            padding: 15px;
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            border-bottom: 1px solid #e9ecef;
        }

        .dropdown-header .user-name {
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 2px;
        }

        .dropdown-header .user-role {
            font-size: 12px;
            opacity: 0.8;
        }

        .dropdown-item {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
            cursor: pointer;
            font-size: 14px;
        }

        .dropdown-item:hover {
            background: #f8f9fa;
            color: #007bff;
        }

        .dropdown-item i {
            width: 20px;
            margin-right: 10px;
            text-align: center;
        }

        .dropdown-item.logout:hover {
            background: #f8d7da;
            color: #721c24;
        }

        .dropdown-divider {
            height: 1px;
            background: #e9ecef;
            margin: 5px 0;
        }

        .dropdown-arrow {
            margin-left: 5px;
            transition: transform 0.3s ease;
            font-size: 12px;
            color: #666;
        }

        .user-dropdown.active .dropdown-arrow {
            transform: rotate(180deg);
        }

        /* Content Area */
        .content {
            padding: 30px;
        }

        /* Search and Filter */
        .search-filter {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            align-items: end;
        }

        .search-group {
            flex: 1;
        }

        .search-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .search-group input,
        .search-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        /* Form Styles */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #2c3e50;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 12px;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 20px;
        }

        .table-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: #2c3e50;
            font-size: 18px;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, #2c3e50, #34495e);
            color: white;
            padding: 16px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 14px;
            white-space: nowrap;
        }

        th:first-child {
            width: 120px;
            text-align: center;
        }

        th:nth-child(2) {
            width: 25%;
        }

        th:nth-child(3) {
            width: 15%;
        }

        th:nth-child(4) {
            width: 20%;
        }

        th:nth-child(5) {
            width: 12%;
        }

        th:nth-child(6) {
            width: 10%;
            text-align: center;
        }

        th:last-child {
            width: 120px;
            text-align: center;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #e9ecef;
            vertical-align: middle;
            font-size: 14px;
        }

        td:first-child {
            text-align: center;
            font-weight: 600;
            color: #666;
            background: #f8f9fa;
        }

        td:nth-child(6) {
            text-align: center;
        }

        td:last-child {
            text-align: center;
        }

        tr:hover {
            background: #f8f9fa;
        }

        tr:last-child td {
            border-bottom: none;
        }

        /* Status Badge Styles */
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            text-align: center;
            min-width: 70px;
            white-space: nowrap;
        }

        .status-aktif {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            box-shadow: 0 2px 4px rgba(39, 174, 96, 0.3);
        }

        .status-nonaktif {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            box-shadow: 0 2px 4px rgba(231, 76, 60, 0.3);
        }

        .status-cuti {
            background: linear-gradient(135deg, #f39c12, #e67e22);
            color: white;
            box-shadow: 0 2px 4px rgba(243, 156, 18, 0.3);
        }

        .status-default {
            background: linear-gradient(135deg, #95a5a6, #7f8c8d);
            color: white;
            box-shadow: 0 2px 4px rgba(149, 165, 166, 0.3);
        }

        /* Mata Pelajaran Badge */
        .mapel-badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 15px;
            font-size: 11px;
            font-weight: 500;
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            margin: 2px;
        }

        .badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .badge-info {
            background: #d1ecf1;
            color: #0c5460;
        }

        .badge-primary {
            background: #cce5ff;
            color: #004085;
        }

        .alert {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Add Teacher Button */
        .btn-add-teacher {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-add-teacher:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        .btn-add-teacher i {
            font-size: 16px;
        }

        /* Header section with buttons */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* Import Button */
        .btn-import {
            background: linear-gradient(135deg, #17a2b8, #138496);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(23, 162, 184, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-import:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(23, 162, 184, 0.4);
        }

        /* Export Button */
        .btn-export {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
            display: flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }

        .btn-export:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
            color: white;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 800px;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: modalSlideIn 0.3s ease;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #007A0E, #28a745);
            color: white;
            padding: 20px 25px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 20px;
            font-weight: 600;
        }

        .close {
            color: white;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .close:hover {
            opacity: 0.7;
            transform: scale(1.1);
        }

        .modal-body {
            padding: 25px;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>SDIT Admin</h2>
                <p>Sistem Informasi Sekolah</p>
            </div>
            <nav class="sidebar-menu">

                <a href="data_siswa.php" class="menu-item">
                    <i class="fas fa-users"></i>
                    Data Siswa
                </a>
                <a href="data_guru.php" class="menu-item active">
                    <i class="fas fa-chalkboard-teacher"></i>
                    Data Guru
                </a>
                <a href="kelola_absensi_guru.php" class="menu-item">
                    <i class="fas fa-clipboard-check"></i>
                    Kelola Absensi Guru
                </a>
                <a href="kelola_akun_guru.php" class="menu-item">
                    <i class="fas fa-user-cog"></i>
                    Kelola Akun Guru
                </a>
                <a href="transkrip.php" class="menu-item">
                    <i class="fas fa-file-alt"></i>
                    Transkrip Nilai
                </a>
                <a href="keuangan.php" class="menu-item">
                    <i class="fas fa-wallet"></i>
                    Keuangan
                </a>
                <a href="tambah_admin.php" class="menu-item">
                    <i class="fas fa-user-plus"></i>
                    Tambah Admin
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-chalkboard-teacher"></i> Data Guru</h1>
                <?php renderAdminHeader('data_guru', $pdo); ?>
            </div>

            <!-- Content -->
            <div class="content">
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Header with Action Buttons -->
                <div class="content-header">
                    <div class="action-buttons">
                        <button type="button" onclick="openAddTeacherModal()" class="btn-add-teacher">
                            <i class="fas fa-plus"></i>
                            <span>Tambah Guru</span>
                        </button>
                        <a href="?export=excel" class="btn-export">
                            <i class="fas fa-file-excel"></i>
                            <span>Export Excel</span>
                        </a>
                        <button type="button" onclick="openImportModal()" class="btn-import">
                            <i class="fas fa-file-import"></i>
                            <span>Import Excel</span>
                        </button>
                    </div>
                    <div></div>
                </div>

                <!-- Search and Filter -->
                <form method="GET" class="search-filter">
                    <div class="search-group">
                        <label for="search">Cari Guru</label>
                        <input type="text" name="search" id="search" placeholder="Nama atau NIYAG..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="search-group">
                        <label for="status">Filter Jabatan</label>
                        <select name="status" id="status">
                            <option value="">Semua Jabatan</option>
                            <option value="walikelas" <?php echo $status_filter == 'walikelas' ? 'selected' : ''; ?>>Wali Kelas</option>
                            <option value="mapel" <?php echo $status_filter == 'mapel' ? 'selected' : ''; ?>>Guru Mapel</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Cari
                    </button>
                </form>

                <!-- Teachers Data -->
                <div class="table-container">
                    <div class="table-header">
                        <h3><i class="fas fa-chalkboard-teacher"></i> Daftar Guru</h3>
                        <div style="color: #666; font-size: 14px;">
                            Total: <?php echo count($guru_data); ?> guru
                        </div>
                    </div>
                    <table>
                        <thead>
                            <tr>
                                <th>NIYAG</th>
                                <th>Nama</th>
                                <th>Kelas</th>
                                <th>Jabatan</th>
                                <th>JK</th>
                                <th>No. HP</th>
                                <th>Status Aktif</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($guru_data)): ?>
                                <tr>
                                    <td colspan="9" style="text-align: center; color: #666; padding: 30px;">
                                        <i class="fas fa-chalkboard-teacher"></i><br>
                                        <?php echo !empty($search) || !empty($status_filter) ? 'Tidak ada guru yang sesuai dengan pencarian' : 'Belum ada data guru'; ?>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($guru_data as $guru): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($guru['nip']); ?></td>
                                        <td>
                                            <div style="font-weight: 600; color: #2c3e50;">
                                                <?php echo htmlspecialchars($guru['nama']); ?>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($guru['kelas'] ?? '-'); ?></td>
                                        <td>
                                            <?php if ($guru['status'] == 'walikelas'): ?>
                                                <span style="background: linear-gradient(135deg, #3498db, #2980b9); color: white; padding: 4px 8px; border-radius: 15px; font-size: 11px; font-weight: 500;">
                                                    Wali Kelas
                                                </span>
                                            <?php else: ?>
                                                <span style="background: linear-gradient(135deg, #17a2b8, #138496); color: white; padding: 4px 8px; border-radius: 15px; font-size: 11px; font-weight: 500;">
                                                    Guru Mapel
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php
                                            $gender_class = strtolower($guru['jenis_kelamin']) == 'l' ? 'gender-l' : 'gender-p';
                                            $gender_text = strtolower($guru['jenis_kelamin']) == 'l' ? 'L' : 'P';
                                            ?>
                                            <span class="gender-badge <?php echo $gender_class; ?>">
                                                <?php echo $gender_text; ?>
                                            </span>
                                        </td>
                                        <td><?php echo htmlspecialchars($guru['no_hp'] ?? '-'); ?></td>
                                        <td>
                                            <?php
                                            $status = strtolower($guru['status_aktif']);
                                            $status_class = 'status-default';
                                            if ($status == 'aktif') {
                                                $status_class = 'status-aktif';
                                            } elseif ($status == 'nonaktif') {
                                                $status_class = 'status-nonaktif';
                                            } elseif ($status == 'cuti') {
                                                $status_class = 'status-cuti';
                                            }
                                            ?>
                                            <span class="status-badge <?php echo $status_class; ?>">
                                                <?php echo ucfirst($guru['status_aktif']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="guru_id" value="<?php echo $guru['id']; ?>">
                                                <select name="status_aktif" onchange="this.form.submit()" class="btn btn-sm">
                                                    <option value="aktif" <?php echo $guru['status_aktif'] == 'aktif' ? 'selected' : ''; ?>>Aktif</option>
                                                    <option value="nonaktif" <?php echo $guru['status_aktif'] == 'nonaktif' ? 'selected' : ''; ?>>Non-Aktif</option>
                                                </select>
                                                <input type="hidden" name="update_status" value="1">
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Teacher Modal -->
    <div id="addTeacherModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user-plus"></i> Tambah Guru Baru</h3>
                <span class="close" onclick="closeAddTeacherModal()">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="addTeacherForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_niyag">NIYAG</label>
                            <input type="text" name="niyag" id="modal_niyag" required>
                        </div>
                        <div class="form-group">
                            <label for="modal_nama">Nama Lengkap</label>
                            <input type="text" name="nama" id="modal_nama" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_status">Jabatan</label>
                            <select name="status" id="modal_status" required onchange="toggleModalFields()">
                                <option value="">Pilih Jabatan</option>
                                <option value="walikelas">Wali Kelas</option>
                                <option value="mapel">Guru Mapel</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="modal_kelas">Kelas</label>
                            <select name="kelas" id="modal_kelas">
                                <option value="">Pilih Kelas</option>
                                <option value="1A">1A</option>
                                <option value="1B">1B</option>
                                <option value="2A">2A</option>
                                <option value="2B">2B</option>
                                <option value="3A">3A</option>
                                <option value="3B">3B</option>
                                <option value="4A">4A</option>
                                <option value="4B">4B</option>
                                <option value="5A">5A</option>
                                <option value="5B">5B</option>
                                <option value="6A">6A</option>
                                <option value="6B">6B</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">

                        <div class="form-group">
                            <label for="modal_jenis_kelamin">Jenis Kelamin</label>
                            <select name="jenis_kelamin" id="modal_jenis_kelamin" required>
                                <option value="">Pilih Jenis Kelamin</option>
                                <option value="L">Laki-laki</option>
                                <option value="P">Perempuan</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_tanggal_lahir">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" id="modal_tanggal_lahir" required>
                        </div>
                        <div class="form-group">
                            <label for="modal_no_hp">No. HP</label>
                            <input type="text" name="no_hp" id="modal_no_hp">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="modal_email">Email</label>
                            <input type="email" name="email" id="modal_email">
                        </div>
                        <div class="form-group">
                            <label for="modal_alamat">Alamat</label>
                            <textarea name="alamat" id="modal_alamat" rows="2" placeholder="Alamat lengkap..."></textarea>
                        </div>
                    </div>
                    <div style="text-align: center; margin-top: 25px;">
                        <button type="button" onclick="closeAddTeacherModal()" class="btn" style="background: #6c757d; color: white; margin-right: 10px;">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" name="tambah_guru" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan Data Guru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Import Excel Modal -->
    <div id="importModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-file-import"></i> Import Data Guru dari Excel</h3>
                <span class="close" onclick="closeImportModal()">&times;</span>
            </div>
            <div class="modal-body">
                <div style="background: #e7f3ff; border: 1px solid #b3d9ff; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <h4 style="color: #0066cc; margin: 0 0 10px 0;">
                        <i class="fas fa-info-circle"></i> Petunjuk Import Excel
                    </h4>
                    <ul style="margin: 0; padding-left: 20px; color: #0066cc;">
                        <li>File harus berformat Excel (.xlsx, .xls) atau CSV (.csv)</li>
                        <li>Baris pertama akan diabaikan (header)</li>
                        <li>Urutan kolom: NIYAG, Nama, Status (walikelas/mapel), Kelas, Mata Pelajaran, Jenis Kelamin (L/P), Tanggal Lahir (YYYY-MM-DD), Alamat, No HP, Email</li>
                        <li>Pastikan data NIYAG tidak duplikat</li>
                        <li>Status: "walikelas" untuk Wali Kelas, "mapel" untuk Guru Mapel</li>
                    </ul>
                </div>

                <div style="background: #fff3cd; border: 1px solid #ffeaa7; border-radius: 8px; padding: 15px; margin-bottom: 20px;">
                    <h4 style="color: #856404; margin: 0 0 10px 0;">
                        <i class="fas fa-download"></i> Template Excel
                    </h4>
                    <p style="margin: 0 0 10px 0; color: #856404;">Download template Excel untuk memudahkan import data:</p>
                    <a href="?download_template=excel" class="btn" style="background: #28a745; color: white; text-decoration: none;">
                        <i class="fas fa-file-excel"></i> Download Template
                    </a>
                </div>

                <form method="POST" enctype="multipart/form-data" id="importForm">
                    <div class="form-group">
                        <label for="excel_file">Pilih File Excel/CSV</label>
                        <input type="file" name="excel_file" id="excel_file" accept=".xlsx,.xls,.csv" required style="width: 100%; padding: 10px; border: 2px dashed #ddd; border-radius: 8px; background: #f9f9f9;">
                    </div>

                    <div style="text-align: center; margin-top: 25px;">
                        <button type="button" onclick="closeImportModal()" class="btn" style="background: #6c757d; color: white; margin-right: 10px;">
                            <i class="fas fa-times"></i> Batal
                        </button>
                        <button type="submit" name="import_excel" class="btn" style="background: #17a2b8; color: white;">
                            <i class="fas fa-upload"></i> Import Data
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function openAddTeacherModal() {
            document.getElementById('addTeacherModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeAddTeacherModal() {
            document.getElementById('addTeacherModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            document.getElementById('addTeacherForm').reset();
        }

        function openImportModal() {
            document.getElementById('importModal').style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function closeImportModal() {
            document.getElementById('importModal').style.display = 'none';
            document.body.style.overflow = 'auto';
            document.getElementById('importForm').reset();
        }

        function toggleModalFields() {
            const status = document.getElementById('modal_status').value;
            const kelasField = document.getElementById('modal_kelas');
            const mapelField = document.getElementById('modal_mata_pelajaran');

            if (status === 'walikelas') {
                kelasField.required = true;
                mapelField.required = false;
            } else if (status === 'mapel') {
                kelasField.required = false;
                mapelField.required = true;
            } else {
                kelasField.required = false;
                mapelField.required = false;
            }
        }

        function toggleFields() {
            const status = document.getElementById('status').value;
            const kelasField = document.getElementById('kelas');
            const mapelField = document.getElementById('mata_pelajaran');

            if (status === 'walikelas') {
                kelasField.required = true;
                mapelField.required = false;
            } else if (status === 'mapel') {
                kelasField.required = false;
                mapelField.required = true;
            } else {
                kelasField.required = false;
                mapelField.required = false;
            }
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const addModal = document.getElementById('addTeacherModal');
            const importModal = document.getElementById('importModal');

            if (event.target == addModal) {
                closeAddTeacherModal();
            }
            if (event.target == importModal) {
                closeImportModal();
            }
        }

        // Header Component Functions
        function toggleDropdown() {
            const dropdown = document.getElementById('adminDropdown');
            if (dropdown) {
                dropdown.classList.toggle('show');
            }
        }

        // Close dropdown when clicking outside
        document.addEventListener('click', function(event) {
            const dropdown = document.getElementById('adminDropdown');
            const profile = document.querySelector('.admin-profile');
            
            if (dropdown && profile && !profile.contains(event.target)) {
                dropdown.classList.remove('show');
            }
        });

        // Logout function
        function logout() {
            if (confirm('Apakah Anda yakin ingin logout?')) {
                window.location.href = '../logout.php';
            }
        }
    </script>
</body>
</html>
