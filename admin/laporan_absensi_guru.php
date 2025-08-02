<?php
require_once '../config/database.php';
require_once '../config/session.php';

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: admin_login.php');
    exit();
}

$report_type = $_GET['type'] ?? 'daily';
$date = $_GET['date'] ?? date('Y-m-d');
$month = $_GET['month'] ?? date('Y-m');
$semester = $_GET['semester'] ?? '1';
$year = $_GET['year'] ?? date('Y');

// Generate report data
$report_data = [];
$report_title = '';
$period = '';

if ($report_type === 'daily') {
    $report_title = 'Laporan Absensi Guru Harian';
    $period = date('d F Y', strtotime($date));
    
    $query = "
        SELECT 
            a.*, g.nama, g.nip, g.kelas
        FROM absensi_guru a
        JOIN guru g ON a.guru_id = g.id
        WHERE DATE(a.tanggal) = ?
        ORDER BY a.tanggal DESC, a.waktu_masuk DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$date]);
    $report_data = $stmt->fetchAll();
    
} elseif ($report_type === 'monthly') {
    $start_date = $month . '-01';
    $end_date = date('Y-m-t', strtotime($start_date));
    $report_title = 'Laporan Absensi Guru Bulanan';
    $period = date('F Y', strtotime($start_date));
    
    $query = "
        SELECT 
            g.nama, g.nip, g.kelas, g.status,
            COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
            COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
            COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
            COUNT(a.id) as total_absensi
        FROM guru g
        LEFT JOIN absensi_guru a ON g.id = a.guru_id 
            AND DATE(a.tanggal) BETWEEN ? AND ?
        WHERE g.status_aktif = 'aktif'
        GROUP BY g.id, g.nama, g.nip, g.kelas, g.status
        ORDER BY g.nama
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $report_data = $stmt->fetchAll();
    
} else {
    // Semester report
    if ($semester == '1') {
        $start_date = $year . '-07-01';
        $end_date = $year . '-12-31';
        $period = "Semester 1 (Juli - Desember $year)";
    } else {
        $start_date = $year . '-01-01';
        $end_date = $year . '-06-30';
        $period = "Semester 2 (Januari - Juni $year)";
    }
    
    $report_title = 'Laporan Absensi Guru Per Semester';
    
    $query = "
        SELECT 
            g.nama, g.nip, g.kelas, g.status,
            COUNT(CASE WHEN a.status = 'hadir' THEN 1 END) as hadir,
            COUNT(CASE WHEN a.status = 'sakit' THEN 1 END) as sakit,
            COUNT(CASE WHEN a.status = 'izin' THEN 1 END) as izin,
            COUNT(CASE WHEN a.status = 'alpha' THEN 1 END) as alpha,
            COUNT(a.id) as total_absensi
        FROM guru g
        LEFT JOIN absensi_guru a ON g.id = a.guru_id 
            AND DATE(a.tanggal) BETWEEN ? AND ?
        WHERE g.status_aktif = 'aktif'
        GROUP BY g.id, g.nama, g.nip, g.kelas, g.status
        ORDER BY g.nama
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $report_data = $stmt->fetchAll();
}

// Calculate totals
$total_hadir = array_sum(array_column($report_data, 'hadir'));
$total_sakit = array_sum(array_column($report_data, 'sakit'));
$total_izin = array_sum(array_column($report_data, 'izin'));
$total_alpha = array_sum(array_column($report_data, 'alpha'));
$total_all = $total_hadir + $total_sakit + $total_izin + $total_alpha;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $report_title; ?> - SDIT</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: white;
            color: #333;
            line-height: 1.4;
        }

        .report-container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .report-header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #2c3e50;
            padding-bottom: 20px;
        }

        .report-header h1 {
            font-size: 24px;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .report-header h2 {
            font-size: 18px;
            color: #666;
            margin-bottom: 5px;
        }

        .report-header p {
            color: #888;
            font-size: 14px;
        }

        .summary-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            border-left: 4px solid #3498db;
        }

        .stat-card.hadir { border-left-color: #27ae60; }
        .stat-card.sakit { border-left-color: #3498db; }
        .stat-card.izin { border-left-color: #f39c12; }
        .stat-card.alpha { border-left-color: #e74c3c; }

        .stat-number {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }

        .stat-label {
            font-size: 12px;
            color: #666;
            text-transform: uppercase;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
            background: white;
        }

        th {
            background: #2c3e50;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
        }

        td {
            padding: 10px 8px;
            border-bottom: 1px solid #e9ecef;
            font-size: 12px;
        }

        tr:nth-child(even) {
            background: #f8f9fa;
        }

        .text-center { text-align: center; }
        .text-right { text-align: right; }

        .total-row {
            background: #e9ecef !important;
            font-weight: bold;
        }

        .print-btn {
            background: #3498db;
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-bottom: 20px;
        }

        .print-btn:hover {
            background: #2980b9;
        }

        @media print {
            .print-btn { display: none; }
            body { font-size: 11px; }
            .report-container { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="report-container">
        <button class="print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Cetak Laporan
        </button>

        <div class="report-header">
            <h1><?php echo $report_title; ?></h1>
            <h2>SDIT - Sistem Informasi Sekolah</h2>
            <p><?php echo $period; ?></p>
            <p>Dicetak pada: <?php echo date('d F Y H:i'); ?></p>
        </div>

        <div class="summary-stats">
            <div class="stat-card hadir">
                <div class="stat-number"><?php echo $total_hadir; ?></div>
                <div class="stat-label">Total Hadir</div>
            </div>
            <div class="stat-card sakit">
                <div class="stat-number"><?php echo $total_sakit; ?></div>
                <div class="stat-label">Total Sakit</div>
            </div>
            <div class="stat-card izin">
                <div class="stat-number"><?php echo $total_izin; ?></div>
                <div class="stat-label">Total Izin</div>
            </div>
            <div class="stat-card alpha">
                <div class="stat-number"><?php echo $total_alpha; ?></div>
                <div class="stat-label">Total Alpha</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <?php if ($report_type === 'daily'): ?>
                        <th>No</th>
                        <th>Tanggal</th>
                        <th>Nama Guru</th>
                        <th>NIYAG</th>
                        <th>Kelas</th>
                        <th class="text-center">Waktu Masuk</th>
                        <th class="text-center">Jadwal Keluar</th>
                        <th class="text-center">Status</th>
                        <th class="text-center">Foto</th>
                    <?php else: ?>
                        <th>No</th>
                        <th>Nama Guru</th>
                        <th>NIYAG</th>
                        <th>Kelas</th>
                        <th>Jabatan</th>
                        <th class="text-center">Hadir</th>
                        <th class="text-center">Sakit</th>
                        <th class="text-center">Izin</th>
                        <th class="text-center">Alpha</th>
                        <th class="text-center">Total</th>
                        <th class="text-center">%</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($report_data)): ?>
                    <tr>
                        <td colspan="<?php echo $report_type === 'daily' ? '9' : '11'; ?>" class="text-center">Tidak ada data untuk periode ini</td>
                    </tr>
                <?php else: ?>
                    <?php $no = 1; foreach ($report_data as $data): ?>
                        <tr>
                            <?php if ($report_type === 'daily'): ?>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td><?php echo date('d/m/Y', strtotime($data['tanggal'])); ?></td>
                                <td><?php echo htmlspecialchars($data['nama']); ?></td>
                                <td><?php echo htmlspecialchars($data['nip'] ?? '-'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($data['kelas'] ?? '-'); ?></td>
                                <td class="text-center"><?php echo $data['waktu_masuk'] ? date('H:i', strtotime($data['waktu_masuk'])) : '-'; ?></td>
                                <td class="text-center"><?php echo $data['jadwal_keluar'] ? date('H:i', strtotime($data['jadwal_keluar'])) : '-'; ?></td>
                                <td class="text-center">
                                    <span style="padding: 4px 8px; border-radius: 12px; font-size: 11px; font-weight: 500; 
                                        <?php 
                                        switch($data['status']) {
                                            case 'hadir': echo 'background: #d4edda; color: #155724;'; break;
                                            case 'sakit': echo 'background: #d1ecf1; color: #0c5460;'; break;
                                            case 'izin': echo 'background: #fff3cd; color: #856404;'; break;
                                            case 'alpha': echo 'background: #f8d7da; color: #721c24;'; break;
                                            default: echo 'background: #e2e3e5; color: #383d41;';
                                        }
                                        ?>">
                                        <?php echo strtoupper($data['status']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php if ($data['foto_path']): ?>
                                        <img src="../<?php echo $data['foto_path']; ?>" alt="Foto" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover;">
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            <?php else: ?>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td><?php echo htmlspecialchars($data['nama']); ?></td>
                                <td><?php echo htmlspecialchars($data['nip'] ?? '-'); ?></td>
                                <td class="text-center"><?php echo htmlspecialchars($data['kelas'] ?? '-'); ?></td>
                                <td><?php echo $data['status'] == 'walikelas' ? 'Wali Kelas' : 'Guru Mapel'; ?></td>
                                <td class="text-center"><?php echo $data['hadir']; ?></td>
                                <td class="text-center"><?php echo $data['sakit']; ?></td>
                                <td class="text-center"><?php echo $data['izin']; ?></td>
                                <td class="text-center"><?php echo $data['alpha']; ?></td>
                                <td class="text-center"><?php echo $data['total_absensi']; ?></td>
                                <td class="text-center">
                                    <?php 
                                    $percentage = $data['total_absensi'] > 0 ? round(($data['hadir'] / $data['total_absensi']) * 100, 1) : 0;
                                    echo $percentage . '%';
                                    ?>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($report_type !== 'daily'): ?>
                        <tr class="total-row">
                            <td colspan="5" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-center"><strong><?php echo $total_hadir; ?></strong></td>
                            <td class="text-center"><strong><?php echo $total_sakit; ?></strong></td>
                            <td class="text-center"><strong><?php echo $total_izin; ?></strong></td>
                            <td class="text-center"><strong><?php echo $total_alpha; ?></strong></td>
                            <td class="text-center"><strong><?php echo $total_all; ?></strong></td>
                            <td class="text-center">
                                <strong>
                                    <?php 
                                    $total_percentage = $total_all > 0 ? round(($total_hadir / $total_all) * 100, 1) : 0;
                                    echo $total_percentage . '%';
                                    ?>
                                </strong>
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr class="total-row">
                            <td colspan="8" class="text-right"><strong>TOTAL</strong></td>
                            <td class="text-center"><strong><?php echo count($report_data); ?> guru</strong></td>
                        </tr>
                    <?php endif; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div style="margin-top: 50px; display: flex; justify-content: space-between;">
            <div>
                <p>Mengetahui,</p>
                <p>Kepala Sekolah</p>
                <br><br><br>
                <p>_____________________</p>
            </div>
            <div>
                <p><?php echo date('d F Y'); ?></p>
                <p>Administrator</p>
                <br><br><br>
                <p>_____________________</p>
            </div>
        </div>
    </div>
</body>
</html>