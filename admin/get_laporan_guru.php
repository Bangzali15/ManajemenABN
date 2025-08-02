<?php
require_once '../config/session.php';
require_once '../config/database.php';

// Debug: Log session info
error_log("Session data: " . print_r($_SESSION, true));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    error_log("No user_id in session");
    http_response_code(403);
    exit(json_encode(['error' => 'Not logged in', 'session' => $_SESSION]));
}

// Get user info to check if admin
try {
    $stmt = $pdo->prepare("SELECT jabatan FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user_info = $stmt->fetch();

    // Debug: Log user info
    error_log("User ID: " . $_SESSION['user_id'] . ", Jabatan: " . ($user_info ? $user_info['jabatan'] : 'not found'));

    // Allow access for admin or if no specific role restriction needed
    if (!$user_info) {
        http_response_code(403);
        exit(json_encode(['error' => 'User not found in database']));
    }

    // For now, allow all logged-in users to access reports
    // Later can be restricted to admin only if needed

} catch (PDOException $e) {
    error_log("Database error in get_laporan_guru.php: " . $e->getMessage());
    http_response_code(500);
    exit(json_encode(['error' => 'Database connection error']));
}

$type = $_GET['type'] ?? '';

if ($type === 'bulanan') {
    $bulan = $_GET['bulan'] ?? date('n');
    $tahun = $_GET['tahun'] ?? date('Y');
    $kelas = $_GET['kelas'] ?? '';

    // Get monthly report data
    try {
        // Get teachers for selected class or all teachers
        if (!empty($kelas)) {
            $stmt = $pdo->prepare("SELECT id, nama, nip FROM guru WHERE kelas = ? AND status_aktif = 'aktif' ORDER BY nama");
            $stmt->execute([$kelas]);
        } else {
            $stmt = $pdo->prepare("SELECT id, nama, nip FROM guru WHERE status_aktif = 'aktif' ORDER BY nama");
            $stmt->execute();
        }
        $teachers = $stmt->fetchAll();
        
        // Get attendance data for the month
        if (!empty($kelas)) {
            $stmt = $pdo->prepare("
                SELECT
                    g.id as guru_id,
                    g.nama,
                    g.nip,
                    COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
                    COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
                    COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
                    COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
                    COUNT(a.id) as total_absensi
                FROM guru g
                LEFT JOIN absensi_guru a ON g.id = a.guru_id
                    AND MONTH(a.tanggal) = ?
                    AND YEAR(a.tanggal) = ?
                WHERE g.kelas = ? AND g.status_aktif = 'aktif'
                GROUP BY g.id, g.nama, g.nip
                ORDER BY g.nama
            ");
            $stmt->execute([$bulan, $tahun, $kelas]);
        } else {
            $stmt = $pdo->prepare("
                SELECT
                    g.id as guru_id,
                    g.nama,
                    g.nip,
                    COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
                    COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
                    COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
                    COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
                    COUNT(a.id) as total_absensi
                FROM guru g
                LEFT JOIN absensi_guru a ON g.id = a.guru_id
                    AND MONTH(a.tanggal) = ?
                    AND YEAR(a.tanggal) = ?
                WHERE g.status_aktif = 'aktif'
                GROUP BY g.id, g.nama, g.nip
                ORDER BY g.nama
            ");
            $stmt->execute([$bulan, $tahun]);
        }
        $attendance_data = $stmt->fetchAll();
        
        // Calculate working days in month
        $working_days = getWorkingDaysInMonth($bulan, $tahun);
        
        // Calculate summary
        $summary = [
            'total_hadir' => 0,
            'total_izin' => 0,
            'total_sakit' => 0,
            'total_alpha' => 0,
            'total_guru' => count($teachers),
            'working_days' => $working_days
        ];
        
        foreach ($attendance_data as $data) {
            $summary['total_hadir'] += $data['hadir'];
            $summary['total_izin'] += $data['izin'];
            $summary['total_sakit'] += $data['sakit'];
            $summary['total_alpha'] += $data['alpha'];
        }
        
        $bulan_names = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        
        echo generateMonthlyReport($attendance_data, $summary, $bulan_names[$bulan], $tahun, $working_days);

    } catch (PDOException $e) {
        error_log("Database error in get_laporan_guru.php: " . $e->getMessage());
        echo '<div style="text-align: center; padding: 40px; color: #dc3545;"><i class="fas fa-exclamation-triangle"></i><br>Terjadi kesalahan saat memuat data laporan.<br><small>Error: ' . htmlspecialchars($e->getMessage()) . '</small></div>';
    }
    
} elseif ($type === 'semester') {
    $semester = $_GET['semester'] ?? '1';
    $tahun_ajaran = $_GET['tahun_ajaran'] ?? date('Y');
    $kelas = $_GET['kelas'] ?? '';
    
    // Determine date range for semester
    if ($semester == '1') {
        // Semester 1: July - December
        $start_date = $tahun_ajaran . '-07-01';
        $end_date = $tahun_ajaran . '-12-31';
        $semester_name = 'Semester 1 (Juli - Desember)';
    } else {
        // Semester 2: January - June (next year)
        $next_year = $tahun_ajaran + 1;
        $start_date = $next_year . '-01-01';
        $end_date = $next_year . '-06-30';
        $semester_name = 'Semester 2 (Januari - Juni)';
    }
    
    try {
        // Get semester report data
        if (!empty($kelas)) {
            $stmt = $pdo->prepare("
                SELECT
                    g.id as guru_id,
                    g.nama,
                    g.nip,
                    COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
                    COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
                    COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
                    COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
                    COUNT(a.id) as total_absensi
                FROM guru g
                LEFT JOIN absensi_guru a ON g.id = a.guru_id
                    AND a.tanggal BETWEEN ? AND ?
                WHERE g.kelas = ? AND g.status_aktif = 'aktif'
                GROUP BY g.id, g.nama, g.nip
                ORDER BY g.nama
            ");
            $stmt->execute([$start_date, $end_date, $kelas]);
        } else {
            $stmt = $pdo->prepare("
                SELECT
                    g.id as guru_id,
                    g.nama,
                    g.nip,
                    COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
                    COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
                    COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
                    COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
                    COUNT(a.id) as total_absensi
                FROM guru g
                LEFT JOIN absensi_guru a ON g.id = a.guru_id
                    AND a.tanggal BETWEEN ? AND ?
                WHERE g.status_aktif = 'aktif'
                GROUP BY g.id, g.nama, g.nip
                ORDER BY g.nama
            ");
            $stmt->execute([$start_date, $end_date]);
        }
        $attendance_data = $stmt->fetchAll();
        
        // Calculate working days in semester
        $working_days = getWorkingDaysInRange($start_date, $end_date);
        
        // Calculate summary
        $summary = [
            'total_hadir' => 0,
            'total_izin' => 0,
            'total_sakit' => 0,
            'total_alpha' => 0,
            'total_guru' => count($attendance_data),
            'working_days' => $working_days
        ];
        
        foreach ($attendance_data as $data) {
            $summary['total_hadir'] += $data['hadir'];
            $summary['total_izin'] += $data['izin'];
            $summary['total_sakit'] += $data['sakit'];
            $summary['total_alpha'] += $data['alpha'];
        }
        
        echo generateSemesterReport($attendance_data, $summary, $semester_name, $tahun_ajaran, $working_days);

    } catch (PDOException $e) {
        error_log("Database error in get_laporan_guru.php (semester): " . $e->getMessage());
        echo '<div style="text-align: center; padding: 40px; color: #dc3545;"><i class="fas fa-exclamation-triangle"></i><br>Terjadi kesalahan saat memuat data laporan semester.<br><small>Error: ' . htmlspecialchars($e->getMessage()) . '</small></div>';
    }
} else {
    echo '<div style="text-align: center; padding: 40px; color: #6c757d;"><i class="fas fa-info-circle"></i><br>Tipe laporan tidak valid.<br><small>Parameter yang diterima: ' . htmlspecialchars($type) . '</small></div>';
}

function getWorkingDaysInMonth($month, $year) {
    $working_days = 0;
    $days_in_month = cal_days_in_month(CAL_GREGORIAN, $month, $year);
    
    for ($day = 1; $day <= $days_in_month; $day++) {
        $date = mktime(0, 0, 0, $month, $day, $year);
        $day_of_week = date('N', $date); // 1 = Monday, 7 = Sunday
        
        // Count Monday to Friday as working days
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            $working_days++;
        }
    }
    
    return $working_days;
}

function getWorkingDaysInRange($start_date, $end_date) {
    $working_days = 0;
    $current = strtotime($start_date);
    $end = strtotime($end_date);
    
    while ($current <= $end) {
        $day_of_week = date('N', $current);
        
        // Count Monday to Friday as working days
        if ($day_of_week >= 1 && $day_of_week <= 5) {
            $working_days++;
        }
        
        $current = strtotime('+1 day', $current);
    }
    
    return $working_days;
}

function generateMonthlyReport($data, $summary, $bulan_name, $tahun, $working_days) {
    $total_possible = $summary['total_guru'] * $working_days;
    $attendance_rate = $total_possible > 0 ? round(($summary['total_hadir'] / $total_possible) * 100, 1) : 0;
    
    ob_start();
    ?>
    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card hadir">
            <div class="summary-number"><?php echo $summary['total_hadir']; ?></div>
            <div class="summary-label">Total Hadir</div>
            <div class="percentage"><?php echo $attendance_rate; ?>% dari target</div>
        </div>
        <div class="summary-card izin">
            <div class="summary-number"><?php echo $summary['total_izin']; ?></div>
            <div class="summary-label">Total Izin</div>
        </div>
        <div class="summary-card sakit">
            <div class="summary-number"><?php echo $summary['total_sakit']; ?></div>
            <div class="summary-label">Total Sakit</div>
        </div>
        <div class="summary-card alpha">
            <div class="summary-number"><?php echo $summary['total_alpha']; ?></div>
            <div class="summary-label">Total Alpha</div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="report-table">
        <div class="report-table-header">
            <h4><i class="fas fa-table"></i> Detail Absensi <?php echo $bulan_name . ' ' . $tahun; ?></h4>
            <small>Hari kerja dalam bulan ini: <?php echo $working_days; ?> hari</small>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>NIP</th>
                        <th>Nama Guru</th>
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpha</th>
                        <th>Total</th>
                        <th>Persentase Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): 
                        $percentage = $working_days > 0 ? round(($row['hadir'] / $working_days) * 100, 1) : 0;
                        $percentage_class = $percentage >= 90 ? 'text-success' : ($percentage >= 75 ? 'text-warning' : 'text-danger');
                    ?>
                        <tr>
                            <td style="font-family: monospace;"><?php echo htmlspecialchars($row['nip']); ?></td>
                            <td style="text-align: left; font-weight: 500;"><?php echo htmlspecialchars($row['nama']); ?></td>
                            <td><span class="badge badge-success"><?php echo $row['hadir']; ?></span></td>
                            <td><span class="badge badge-warning"><?php echo $row['izin']; ?></span></td>
                            <td><span class="badge badge-info"><?php echo $row['sakit']; ?></span></td>
                            <td><span class="badge badge-danger"><?php echo $row['alpha']; ?></span></td>
                            <td style="font-weight: 600;"><?php echo $row['total_absensi']; ?></td>
                            <td>
                                <span class="<?php echo $percentage_class; ?>" style="font-weight: 600;">
                                    <?php echo $percentage; ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    return ob_get_clean();
}

function generateSemesterReport($data, $summary, $semester_name, $tahun_ajaran, $working_days) {
    $total_possible = $summary['total_guru'] * $working_days;
    $attendance_rate = $total_possible > 0 ? round(($summary['total_hadir'] / $total_possible) * 100, 1) : 0;
    
    ob_start();
    ?>
    <!-- Summary Cards -->
    <div class="summary-cards">
        <div class="summary-card hadir">
            <div class="summary-number"><?php echo $summary['total_hadir']; ?></div>
            <div class="summary-label">Total Hadir</div>
            <div class="percentage"><?php echo $attendance_rate; ?>% dari target</div>
        </div>
        <div class="summary-card izin">
            <div class="summary-number"><?php echo $summary['total_izin']; ?></div>
            <div class="summary-label">Total Izin</div>
        </div>
        <div class="summary-card sakit">
            <div class="summary-number"><?php echo $summary['total_sakit']; ?></div>
            <div class="summary-label">Total Sakit</div>
        </div>
        <div class="summary-card alpha">
            <div class="summary-number"><?php echo $summary['total_alpha']; ?></div>
            <div class="summary-label">Total Alpha</div>
        </div>
    </div>

    <!-- Report Table -->
    <div class="report-table">
        <div class="report-table-header">
            <h4><i class="fas fa-chart-bar"></i> Detail Absensi <?php echo $semester_name; ?></h4>
            <small>Tahun Ajaran <?php echo $tahun_ajaran . '/' . ($tahun_ajaran + 1); ?> - Hari kerja: <?php echo $working_days; ?> hari</small>
        </div>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>NIP</th>
                        <th>Nama Guru</th>
                        <th>Hadir</th>
                        <th>Izin</th>
                        <th>Sakit</th>
                        <th>Alpha</th>
                        <th>Total</th>
                        <th>Persentase Kehadiran</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($data as $row): 
                        $percentage = $working_days > 0 ? round(($row['hadir'] / $working_days) * 100, 1) : 0;
                        $percentage_class = $percentage >= 90 ? 'text-success' : ($percentage >= 75 ? 'text-warning' : 'text-danger');
                    ?>
                        <tr>
                            <td style="font-family: monospace;"><?php echo htmlspecialchars($row['nip']); ?></td>
                            <td style="text-align: left; font-weight: 500;"><?php echo htmlspecialchars($row['nama']); ?></td>
                            <td><span class="badge badge-success"><?php echo $row['hadir']; ?></span></td>
                            <td><span class="badge badge-warning"><?php echo $row['izin']; ?></span></td>
                            <td><span class="badge badge-info"><?php echo $row['sakit']; ?></span></td>
                            <td><span class="badge badge-danger"><?php echo $row['alpha']; ?></span></td>
                            <td style="font-weight: 600;"><?php echo $row['total_absensi']; ?></td>
                            <td>
                                <span class="<?php echo $percentage_class; ?>" style="font-weight: 600;">
                                    <?php echo $percentage; ?>%
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
?>
