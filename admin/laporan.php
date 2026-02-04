<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/koneksi.php';
require_once '../config/functions.php';

// Get loket list
$loket_list = getAllLoket();
$id_loket = isset($_GET['loket']) ? (int)$_GET['loket'] : null;
$tanggal_filter = isset($_GET['tanggal']) ? $_GET['tanggal'] : date('Y-m-d');

// Build query
$where = "WHERE a.tanggal = '$tanggal_filter'";
if ($id_loket) {
    $where .= " AND a.id_loket = $id_loket";
}

$query = "
    SELECT a.*, l.nama_loket, l.kode_loket
    FROM antrian a
    JOIN loket l ON a.id_loket = l.id_loket
    $where
    ORDER BY a.waktu_ambil ASC
";

$antrian_list = fetchAll(query($query));

// Calculate statistics
$stats = [];
foreach (['menunggu', 'dipanggil', 'selesai', 'lewati'] as $status) {
    $count_query = query("
        SELECT COUNT(*) as count FROM antrian a
        $where AND a.status = '$status'
    ");
    $row = fetch($count_query);
    $stats[$status] = $row['count'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - <?php echo APP_NAME; ?></title>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📊 Laporan Lengkap - Sistem Antrian Modern</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 75%, #00f2fe 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            color: #333;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.3);
            position: relative;
            overflow: hidden;
        }

        .header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="grain" width="100" height="100" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="1" fill="rgba(102,126,234,0.1)"/><circle cx="75" cy="75" r="1" fill="rgba(102,126,234,0.1)"/><circle cx="50" cy="10" r="0.5" fill="rgba(102,126,234,0.1)"/></pattern></defs><rect width="100" height="100" fill="url(%23grain)"/></svg>');
            opacity: 0.3;
        }

        .header-content {
            position: relative;
            z-index: 1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-size: 2.5em;
            font-weight: 700;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 5px;
        }

        .header p {
            color: #666;
            font-size: 1.1em;
        }

        .header-actions {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .back-btn {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .back-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }

        /* Filters */
        .filters-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .filters-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filters-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            align-items: end;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
        }

        .filter-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
            font-size: 0.9em;
        }

        .filter-group input,
        .filter-group select {
            padding: 12px 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 12px;
            font-size: 0.95em;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .filter-group input:focus,
        .filter-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .filter-actions {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95em;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .btn-success {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(78, 205, 196, 0.4);
        }

        /* Statistics Cards */
        .stats-section {
            margin-bottom: 30px;
        }

        .stats-title {
            font-size: 1.8em;
            font-weight: 600;
            margin-bottom: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            margin-bottom: 15px;
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: 700;
            margin-bottom: 5px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Charts Section */
        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .chart-title {
            font-size: 1.4em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            text-align: center;
        }

        /* Table Section */
        .table-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .table-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, 0.1);
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .data-table th,
        .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .data-table th {
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8em;
        }

        .data-table tbody tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }

        .status-menunggu { background: rgba(255, 167, 38, 0.1); color: #ff6f00; }
        .status-dipanggil { background: rgba(33, 150, 243, 0.1); color: #1976d2; }
        .status-selesai { background: rgba(76, 175, 80, 0.1); color: #388e3c; }
        .status-lewati { background: rgba(158, 158, 158, 0.1); color: #616161; }

        /* Performance Section */
        .performance-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .performance-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .performance-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .performance-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-radius: 15px;
            padding: 20px;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }

        .performance-loket {
            font-size: 1.2em;
            font-weight: 600;
            margin-bottom: 15px;
            color: #333;
        }

        .performance-metrics {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }

        .metric-item {
            text-align: center;
        }

        .metric-value {
            font-size: 1.5em;
            font-weight: 700;
            color: #667eea;
        }

        .metric-label {
            font-size: 0.8em;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .header h1 {
                font-size: 2em;
            }

            .filters-form {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .charts-section {
                grid-template-columns: 1fr;
            }

            .performance-grid {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            body {
                background: white !important;
            }

            .filters-section,
            .charts-section,
            .btn {
                display: none !important;
            }

            .table-section {
                box-shadow: none;
                border: 1px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-chart-line"></i> Laporan Lengkap</h1>
                    <p>Analisis mendalam performa sistem antrian</p>
                </div>
                <div class="header-actions">
                    <a href="index.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filters-section">
            <h2 class="filters-title"><i class="fas fa-filter"></i> Filter Data</h2>
            <form method="GET" class="filters-form">
                <div class="filter-group">
                    <label><i class="fas fa-calendar"></i> Tanggal</label>
                    <input type="date" name="tanggal" value="<?php echo $tanggal_filter; ?>">
                </div>
                <div class="filter-group">
                    <label><i class="fas fa-map-marker-alt"></i> Loket</label>
                    <select name="loket">
                        <option value="">Semua Loket</option>
                        <?php foreach ($loket_list as $loket): ?>
                            <option value="<?php echo $loket['id_loket']; ?>" <?php echo $id_loket == $loket['id_loket'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($loket['nama_loket']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Terapkan Filter
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-success">
                        <i class="fas fa-print"></i> Cetak Laporan
                    </button>
                </div>
            </form>
        </div>

        <!-- Statistics -->
        <div class="stats-section">
            <h2 class="stats-title"><i class="fas fa-chart-bar"></i> Ringkasan Statistik</h2>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo array_sum($stats); ?></div>
                    <div class="stat-label">Total Antrian</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['menunggu']; ?></div>
                    <div class="stat-label">Menunggu</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['selesai']; ?></div>
                    <div class="stat-label">Selesai</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['lewati']; ?></div>
                    <div class="stat-label">Dilewati</div>
                </div>
            </div>
        </div>

        <!-- Charts -->
        <div class="charts-section">
            <div class="chart-card">
                <h3 class="chart-title">Distribusi Status Antrian</h3>
                <canvas id="statusChart" width="400" height="300"></canvas>
            </div>
            <div class="chart-card">
                <h3 class="chart-title">Tren Antrian per Jam</h3>
                <canvas id="hourlyChart" width="400" height="300"></canvas>
            </div>
        </div>

        <!-- Performance by Loket -->
        <div class="performance-section">
            <h2 class="performance-title"><i class="fas fa-trophy"></i> Performa per Loket</h2>
            <div class="performance-grid">
                <?php foreach ($loket_list as $loket):
                    $performa = getPerformaLoket($loket['id_loket']);
                ?>
                    <div class="performance-card">
                        <div class="performance-loket"><?php echo htmlspecialchars($loket['nama_loket']); ?></div>
                        <div class="performance-metrics">
                            <div class="metric-item">
                                <div class="metric-value"><?php echo $performa['total']; ?></div>
                                <div class="metric-label">Total</div>
                            </div>
                            <div class="metric-item">
                                <div class="metric-value"><?php echo $performa['selesai']; ?></div>
                                <div class="metric-label">Selesai</div>
                            </div>
                            <div class="metric-item">
                                <div class="metric-value"><?php echo $performa['rata_waktu']; ?>m</div>
                                <div class="metric-label">Rata Waktu</div>
                            </div>
                            <div class="metric-item">
                                <div class="metric-value"><?php echo $performa['total'] > 0 ? round(($performa['selesai'] / $performa['total']) * 100) : 0; ?>%</div>
                                <div class="metric-label">Efisiensi</div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Data Table -->
        <div class="table-section">
            <h2 class="table-title"><i class="fas fa-table"></i> Detail Antrian</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>No. Antrian</th>
                            <th>Loket</th>
                            <th>Waktu Ambil</th>
                            <th>Status</th>
                            <th>Waktu Selesai</th>
                            <th>Durasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($antrian_list as $antrian):
                            $durasi = '';
                            if ($antrian['waktu_selesai'] && $antrian['waktu_ambil']) {
                                $start = strtotime($antrian['waktu_ambil']);
                                $end = strtotime($antrian['waktu_selesai']);
                                $diff = $end - $start;
                                $durasi = gmdate('H:i:s', $diff);
                            }
                        ?>
                            <tr>
                                <td style="font-weight: 600; font-size: 1.1em;"><?php echo htmlspecialchars($antrian['nomor_antrian']); ?></td>
                                <td><?php echo htmlspecialchars($antrian['nama_loket']); ?></td>
                                <td><?php echo date('d/m/Y H:i:s', strtotime($antrian['tanggal'] . ' ' . $antrian['waktu_ambil'])); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $antrian['status']; ?>">
                                        <?php
                                        $status_labels = [
                                            'menunggu' => 'Menunggu',
                                            'dipanggil' => 'Dipanggil',
                                            'selesai' => 'Selesai',
                                            'lewati' => 'Dilewati'
                                        ];
                                        echo $status_labels[$antrian['status']] ?? $antrian['status'];
                                        ?>
                                    </span>
                                </td>
                                <td><?php echo $antrian['waktu_selesai'] ? date('d/m/Y H:i:s', strtotime($antrian['tanggal'] . ' ' . $antrian['waktu_selesai'])) : '-'; ?></td>
                                <td><?php echo $durasi ?: '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Status Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        const statusChart = new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: ['Menunggu', 'Dipanggil', 'Selesai', 'Dilewati'],
                datasets: [{
                    data: [<?php echo $stats['menunggu']; ?>, <?php echo $stats['dipanggil']; ?>, <?php echo $stats['selesai']; ?>, <?php echo $stats['lewati']; ?>],
                    backgroundColor: [
                        '#ffa726',
                        '#42a5f5',
                        '#4ecdc4',
                        '#ff6b6b'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // Hourly Chart (mock data - you can replace with real data)
        const hourlyCtx = document.getElementById('hourlyChart').getContext('2d');
        const hourlyChart = new Chart(hourlyCtx, {
            type: 'line',
            data: {
                labels: ['08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00'],
                datasets: [{
                    label: 'Jumlah Antrian',
                    data: [5, 12, 8, 15, 20, 18, 14, 10, 6],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Add print styles
        const printStyles = `
            @media print {
                body { background: white !important; }
                .filters-section, .charts-section, .btn { display: none !important; }
                .table-section { box-shadow: none; border: 1px solid #000; }
            }
        `;

        const style = document.createElement('style');
        style.textContent = printStyles;
        document.head.appendChild(style);
    </script>
</body>
</html>
