<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Check if user is petugas
if ($_SESSION['role'] != 'petugas') {
    header('Location: ../index.html');
    exit;
}

require_once '../config/koneksi.php';
require_once '../config/functions.php';

$today = date('Y-m-d');

// Get loket list
$loket_list = getAllLoket();

// Handle actions
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'panggil') {
        $id_loket = (int)$_POST['id_loket'];
        $antrian = getAntrianBerikutnya($id_loket);

        if ($antrian) {
            panggilAntrian($antrian['id_antrian'], $id_loket);
            $message = '🎉 Antrian ' . htmlspecialchars($antrian['nomor_antrian']) . ' berhasil dipanggil!';
            $message_type = 'success';
        } else {
            $message = '⚠️ Tidak ada antrian untuk dipanggil di loket ini';
            $message_type = 'warning';
        }
    } elseif ($action == 'selesai') {
        $id_antrian = (int)$_POST['id_antrian'];
        selesaikanAntrian($id_antrian);
        $message = '✅ Antrian selesai dilayani';
        $message_type = 'success';
    } elseif ($action == 'lewati') {
        $id_antrian = (int)$_POST['id_antrian'];
        lewatiAntrian($id_antrian);
        $message = '⏭️ Antrian dilewati';
        $message_type = 'info';
    } elseif ($action == 'reset_harian') {
        // Reset all queues for today
        resetAntrianHarian();
        $message = '🔄 Semua antrian hari ini telah direset';
        $message_type = 'success';
    }
}

// Get semua antrian hari ini per loket
$antrian_info = [];
foreach ($loket_list as $loket) {
    $dipanggil = getAntrianDipanggil($loket['id_loket']);
    $berikutnya = getAntrianBerikutnya($loket['id_loket']);
    $menunggu = getAntrianMenunggu($loket['id_loket']);
    $total_hari_ini = getTotalAntrianHariIni($loket['id_loket']);

    $antrian_info[$loket['id_loket']] = [
        'loket' => $loket,
        'dipanggil' => $dipanggil,
        'berikutnya' => $berikutnya,
        'menunggu' => $menunggu,
        'total_hari_ini' => $total_hari_ini
    ];
}

// Get today's queue list
$queue_query = "
    SELECT a.*, l.nama_loket, l.kode_loket
    FROM antrian a
    JOIN loket l ON a.id_loket = l.id_loket
    WHERE a.tanggal = '$today'
    ORDER BY a.waktu_ambil ASC
";
$queue_list = fetchAll(query($queue_query));

// Get statistics
$stats = [
    'total_hari_ini' => count($queue_list),
    'menunggu' => 0,
    'dipanggil' => 0,
    'selesai' => 0,
    'lewati' => 0
];

foreach ($queue_list as $antrian) {
    $stats[$antrian['status']]++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎯 Petugas - Sistem Antrian Modern - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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
            overflow-x: hidden;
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
            font-size: 2.2em;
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

        .date-time {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 12px 20px;
            border-radius: 15px;
            font-weight: 600;
            font-size: 1.1em;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .reset-btn {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
        }

        .reset-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 107, 0.4);
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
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
        }

        .stat-label {
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Loket Grid */
        .loket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .loket-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .loket-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .loket-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.15);
        }

        .loket-card:hover::before {
            opacity: 1;
        }

        .loket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .loket-title {
            font-size: 1.4em;
            font-weight: 700;
            color: #333;
        }

        .loket-code {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 1.1em;
        }

        .current-called {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0.4); }
            70% { box-shadow: 0 0 0 10px rgba(255, 107, 107, 0); }
            100% { box-shadow: 0 0 0 0 rgba(255, 107, 107, 0); }
        }

        .current-number {
            font-size: 2.5em;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .current-label {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .next-queue {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
            padding: 15px;
            border-radius: 15px;
            margin-bottom: 20px;
            text-align: center;
        }

        .next-number {
            font-size: 2em;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .next-label {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .queue-stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-bottom: 25px;
        }

        .stat-item {
            background: rgba(102, 126, 234, 0.1);
            padding: 15px;
            border-radius: 12px;
            text-align: center;
        }

        .stat-number {
            font-size: 1.8em;
            font-weight: 700;
            color: #667eea;
            display: block;
        }

        .stat-text {
            font-size: 0.8em;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .action-buttons {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
            gap: 10px;
        }

        .btn {
            padding: 12px 20px;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
            text-decoration: none;
            display: inline-block;
            font-size: 0.9em;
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

        .btn-warning {
            background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(255, 167, 38, 0.3);
        }

        .btn-warning:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 167, 38, 0.4);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }

        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }

        /* Queue List */
        .queue-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .section-title {
            font-size: 1.5em;
            font-weight: 700;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .queue-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .queue-table th,
        .queue-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .queue-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-size: 0.8em;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-menunggu { background: #e3f2fd; color: #1976d2; }
        .status-dipanggil { background: #fff3e0; color: #f57c00; }
        .status-selesai { background: #e8f5e8; color: #388e3c; }
        .status-lewati { background: #ffebee; color: #d32f2f; }

        /* Message */
        .message {
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: slideDown 0.5s ease-out;
        }

        .message-success {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
        }

        .message-warning {
            background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);
            color: white;
        }

        .message-info {
            background: linear-gradient(135deg, #42a5f5 0%, #1976d2 100%);
            color: white;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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
                font-size: 1.8em;
            }

            .loket-grid {
                grid-template-columns: 1fr;
            }

            .queue-stats {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }
        }

        /* Voice Controls */
        .voice-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            z-index: 1000;
            min-width: 280px;
            max-width: 320px;
        }

        .voice-control-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .voice-control-header i {
            color: #667eea;
            font-size: 1.2em;
        }

        .voice-control-header span {
            font-weight: 600;
            color: #333;
        }

        .voice-control-body {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .control-item {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .control-item label {
            font-size: 0.9em;
            font-weight: 500;
            color: #555;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .control-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #667eea;
        }

        .control-item input[type="range"] {
            width: 100%;
            height: 6px;
            border-radius: 3px;
            background: #ddd;
            outline: none;
            accent-color: #667eea;
        }

        .control-item input[type="range"]::-webkit-slider-thumb {
            appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #667eea;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(102, 126, 234, 0.3);
        }

        .control-item input[type="range"]::-moz-range-thumb {
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #667eea;
            cursor: pointer;
            border: none;
            box-shadow: 0 2px 6px rgba(102, 126, 234, 0.3);
        }

        /* Voice Indicator */
        .voice-indicator {
            position: fixed;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 25px;
            border-radius: 25px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
            display: flex;
            align-items: center;
            gap: 12px;
            z-index: 1001;
            animation: voicePulse 2s infinite;
            font-weight: 600;
        }

        @keyframes voicePulse {
            0%, 100% { transform: translateX(-50%) scale(1); }
            50% { transform: translateX(-50%) scale(1.05); }
        }

        .voice-icon {
            font-size: 1.5em;
            animation: voiceWave 1.5s infinite;
        }

        @keyframes voiceWave {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }

        .voice-text {
            font-size: 1em;
            white-space: nowrap;
        }

        /* Enhanced button animations */
        .btn-primary:active {
            transform: scale(0.95);
            box-shadow: 0 2px 10px rgba(102, 126, 234, 0.4);
        }

        .btn-success:active {
            transform: scale(0.95);
            box-shadow: 0 2px 10px rgba(76, 205, 196, 0.4);
        }

        .btn-warning:active {
            transform: scale(0.95);
            box-shadow: 0 2px 10px rgba(255, 167, 38, 0.4);
        }

        /* Voice status indicator */
        .voice-status {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #4ecdc4;
            animation: voiceStatusPulse 2s infinite;
        }

        @keyframes voiceStatusPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .voice-status.disabled {
            background: #ff6b6b;
            animation: none;
        }

        /* Voice Status Indicator in Header */
        .voice-status-indicator {
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 12px;
            border-radius: 20px;
            font-size: 0.9em;
            color: white;
            font-weight: 500;
        }

        .voice-status-indicator .voice-status {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: #4ecdc4;
            animation: voiceStatusPulse 2s infinite;
            position: static;
        }

        .voice-status-indicator .voice-status.disabled {
            background: #ff6b6b;
            animation: none;
        }

        .voice-status-text {
            font-size: 0.85em;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-user-tie"></i> Panel Petugas</h1>
                    <p>Kelola antrian pelanggan dengan efisien</p>
                </div>
                <div class="header-actions">
                    <div class="voice-status-indicator">
                        <div class="voice-status" id="voice-status-indicator"></div>
                        <span class="voice-status-text">Suara: <span id="voice-status-text">Aktif</span></span>
                    </div>
                    <div class="date-time" id="current-date-time">
                        <i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i:s'); ?>
                    </div>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="reset_harian">
                        <button type="submit" class="reset-btn" onclick="return confirm('Apakah Anda yakin ingin mereset semua antrian hari ini?')">
                            <i class="fas fa-redo"></i> Reset Harian
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message message-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_hari_ini']; ?></div>
                <div class="stat-label">Total Antrian Hari Ini</div>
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

        <!-- Loket Management -->
        <div class="loket-grid">
            <?php foreach ($antrian_info as $info): ?>
                <div class="loket-card">
                    <div class="loket-header">
                        <div class="loket-title"><?php echo htmlspecialchars($info['loket']['nama_loket']); ?></div>
                        <div class="loket-code"><?php echo htmlspecialchars($info['loket']['kode_loket']); ?></div>
                    </div>

                    <?php if ($info['dipanggil']): ?>
                        <div class="current-called">
                            <div class="current-label">SEDANG DIPANGGIL</div>
                            <div class="current-number"><?php echo htmlspecialchars($info['dipanggil']['nomor_antrian']); ?></div>
                        </div>
                    <?php endif; ?>

                    <?php if ($info['berikutnya']): ?>
                        <div class="next-queue">
                            <div class="next-label">ANTRIAN BERIKUTNYA</div>
                            <div class="next-number"><?php echo htmlspecialchars($info['berikutnya']['nomor_antrian']); ?></div>
                        </div>
                    <?php endif; ?>

                    <div class="queue-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $info['menunggu']; ?></span>
                            <span class="stat-text">Menunggu</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $info['total_hari_ini']; ?></span>
                            <span class="stat-text">Total Hari Ini</span>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <form method="POST" style="display: inline;">
                            <input type="hidden" name="action" value="panggil">
                            <input type="hidden" name="id_loket" value="<?php echo $info['loket']['id_loket']; ?>">
                            <button type="submit" class="btn btn-primary" <?php echo !$info['berikutnya'] ? 'disabled' : ''; ?>>
                                <i class="fas fa-bullhorn"></i> Panggil
                            </button>
                        </form>

                        <?php if ($info['dipanggil']): ?>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="selesai">
                                <input type="hidden" name="id_antrian" value="<?php echo $info['dipanggil']['id_antrian']; ?>">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-check"></i> Selesai
                                </button>
                            </form>

                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="lewati">
                                <input type="hidden" name="id_antrian" value="<?php echo $info['dipanggil']['id_antrian']; ?>">
                                <button type="submit" class="btn btn-warning">
                                    <i class="fas fa-forward"></i> Lewati
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Queue List -->
        <div class="queue-section">
            <h2 class="section-title">
                <i class="fas fa-list"></i> Daftar Antrian Hari Ini
            </h2>

            <div style="overflow-x: auto;">
                <table class="queue-table">
                    <thead>
                        <tr>
                            <th>No. Antrian</th>
                            <th>Loket</th>
                            <th>Waktu Ambil</th>
                            <th>Status</th>
                            <th>Waktu Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queue_list as $antrian): ?>
                            <tr>
                                <td style="font-weight: 600; font-size: 1.1em;"><?php echo htmlspecialchars($antrian['nomor_antrian']); ?></td>
                                <td><?php echo htmlspecialchars($antrian['nama_loket']); ?></td>
                                <td><?php echo date('H:i:s', strtotime($antrian['waktu_ambil'])); ?></td>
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
                                <td><?php echo $antrian['waktu_selesai'] ? date('H:i:s', strtotime($antrian['waktu_selesai'])) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // Update current time
        function updateDateTime() {
            const now = new Date();
            const formatted = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
            document.getElementById('current-date-time').innerHTML = '<i class="fas fa-clock"></i> ' + formatted;
        }

        setInterval(updateDateTime, 1000);

        // Voice settings
        let voiceEnabled = localStorage.getItem('voiceEnabled') !== 'false'; // Default true
        let voiceVolume = parseFloat(localStorage.getItem('voiceVolume')) || 0.8;
        let voiceRate = parseFloat(localStorage.getItem('voiceRate')) || 0.8;

        // Load voices (sometimes loaded asynchronously)
        let voices = [];
        function loadVoices() {
            voices = speechSynthesis.getVoices();
            console.log('Voices loaded:', voices.length);
        }

        if ('speechSynthesis' in window) {
            loadVoices();
            if (speechSynthesis.onvoiceschanged !== undefined) {
                speechSynthesis.onvoiceschanged = loadVoices;
            }
        }

        // Indonesian voice announcement function
        function speakIndonesianAnnouncement(text, priority = false) {
            if (!voiceEnabled) {
                console.log('Voice disabled');
                return Promise.resolve(); // Return promise for consistency
            }

            return new Promise((resolve) => {
                if ('speechSynthesis' in window) {
                    // Cancel any ongoing speech if this is high priority
                    if (priority) {
                        speechSynthesis.cancel();
                    }

                    const utterance = new SpeechSynthesisUtterance(text);
                    utterance.lang = 'id-ID'; // Indonesian language
                    utterance.rate = voiceRate; // Speed
                    utterance.pitch = 1;
                    utterance.volume = voiceVolume;

                    // Try to use an Indonesian voice if available
                    console.log('Available voices:', voices.length);

                    const indonesianVoice = voices.find(voice =>
                        voice.lang.startsWith('id') ||
                        voice.lang.includes('Indonesia') ||
                        voice.name.toLowerCase().includes('indonesia') ||
                        voice.name.toLowerCase().includes('indo')
                    );

                    if (indonesianVoice) {
                        utterance.voice = indonesianVoice;
                        console.log('Using Indonesian voice:', indonesianVoice.name);
                    } else {
                        console.log('No Indonesian voice found, using default voice');
                        // Keep the Indonesian text but use default voice
                        utterance.lang = 'en-US'; // Fallback language
                    }

                    // Add event listeners for debugging
                    utterance.onstart = () => console.log('Speech started:', text);
                    utterance.onend = () => {
                        console.log('Speech ended:', text);
                        resolve();
                    };
                    utterance.onerror = (e) => {
                        console.error('Speech error:', e);
                        resolve(); // Resolve even on error
                    };

                    // Add visual feedback
                    showVoiceIndicator(text);

                    speechSynthesis.speak(utterance);
                } else {
                    console.error('Web Speech API not supported');
                    resolve();
                }
            });
        }

        // Show voice indicator
        function showVoiceIndicator(text) {
            // Remove existing indicator
            const existing = document.querySelector('.voice-indicator');
            if (existing) existing.remove();

            // Create new indicator
            const indicator = document.createElement('div');
            indicator.className = 'voice-indicator';
            indicator.innerHTML = `
                <div class="voice-icon">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="voice-text">${text}</div>
            `;

            document.body.appendChild(indicator);

            // Auto remove after speech ends
            setTimeout(() => {
                if (indicator.parentNode) {
                    indicator.remove();
                }
            }, 3000);
        }

        // Enhanced queue calling with better announcements
        function callQueue(loketCard) {
            const nextQueueElement = loketCard.querySelector('.next-number');
            const loketNameElement = loketCard.querySelector('.loket-title');
            const loketCodeElement = loketCard.querySelector('.loket-code');

            if (nextQueueElement && loketNameElement) {
                const queueNumber = nextQueueElement.textContent.trim();
                const loketName = loketNameElement.textContent.trim();
                const loketCode = loketCodeElement ? loketCodeElement.textContent.trim() : '';

                // Create comprehensive Indonesian announcement
                const announcement = `Nomor antrian ${queueNumber}, silakan ke ${loketName}`;

                // Add visual feedback to the button
                const callButton = loketCard.querySelector('button[type="submit"]');
                if (callButton) {
                    callButton.style.transform = 'scale(0.95)';
                    callButton.style.boxShadow = '0 4px 20px rgba(255, 107, 107, 0.6)';
                    callButton.innerHTML = '<i class="fas fa-volume-up"></i> Memanggil...';
                }

                // Speak the announcement and return promise
                return speakIndonesianAnnouncement(announcement, true).then(() => {
                    // Reset button after speech
                    if (callButton) {
                        callButton.style.transform = '';
                        callButton.style.boxShadow = '';
                        callButton.innerHTML = '<i class="fas fa-bullhorn"></i> Panggil';
                    }
                });
            }
            return Promise.resolve();
        }

        // Voice control panel
        function createVoiceControls() {
            const controls = document.createElement('div');
            controls.className = 'voice-controls';
            controls.innerHTML = `
                <div class="voice-control-header">
                    <i class="fas fa-volume-up"></i>
                    <span>Pengaturan Suara</span>
                </div>
                <div class="voice-control-body">
                    <div class="control-item">
                        <label>
                            <input type="checkbox" id="voice-toggle" ${voiceEnabled ? 'checked' : ''}>
                            Aktifkan Pengumuman Suara
                        </label>
                    </div>
                    <div class="control-item">
                        <label>Volume: <span id="volume-value">${Math.round(voiceVolume * 100)}%</span></label>
                        <input type="range" id="volume-slider" min="0" max="1" step="0.1" value="${voiceVolume}">
                    </div>
                    <div class="control-item">
                        <label>Kecepatan: <span id="rate-value">${voiceRate.toFixed(1)}x</span></label>
                        <input type="range" id="rate-slider" min="0.5" max="1.5" step="0.1" value="${voiceRate}">
                    </div>
                    <div class="control-item">
                        <button id="test-voice" class="btn btn-secondary">
                            <i class="fas fa-play"></i> Test Suara
                        </button>
                    </div>
                </div>
            `;

            document.body.appendChild(controls);

            // Add event listeners
            document.getElementById('voice-toggle').addEventListener('change', function() {
                voiceEnabled = this.checked;
                localStorage.setItem('voiceEnabled', voiceEnabled);
                updateVoiceStatusIndicator();
            });

            document.getElementById('volume-slider').addEventListener('input', function() {
                voiceVolume = parseFloat(this.value);
                document.getElementById('volume-value').textContent = Math.round(voiceVolume * 100) + '%';
                localStorage.setItem('voiceVolume', voiceVolume);
            });

            document.getElementById('rate-slider').addEventListener('input', function() {
                voiceRate = parseFloat(this.value);
                document.getElementById('rate-value').textContent = voiceRate.toFixed(1) + 'x';
                localStorage.setItem('voiceRate', voiceRate);
            });

            document.getElementById('test-voice').addEventListener('click', function() {
                speakIndonesianAnnouncement('Ini adalah pengujian suara sistem antrian', true);
            });
        }

        // Update voice status indicator
        function updateVoiceStatusIndicator() {
            const indicator = document.getElementById('voice-status-indicator');
            const text = document.getElementById('voice-status-text');

            if (indicator && text) {
                if (voiceEnabled) {
                    indicator.classList.remove('disabled');
                    text.textContent = 'Aktif';
                } else {
                    indicator.classList.add('disabled');
                    text.textContent = 'Nonaktif';
                }
            }
        }

        // Initialize voice controls
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Voice enabled:', voiceEnabled);
            console.log('Voice volume:', voiceVolume);
            console.log('Voice rate:', voiceRate);
            console.log('Speech synthesis supported:', 'speechSynthesis' in window);

            createVoiceControls();
            updateVoiceStatusIndicator();

            // Enhanced button event listeners
            document.querySelectorAll('form button[type="submit"]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const action = this.form.querySelector('input[name="action"]').value;
                    const loketCard = this.closest('.loket-card');

                    if (action === 'panggil') {
                        // Prevent form submission
                        e.preventDefault();

                        // Call queue and wait for voice announcement to complete
                        callQueue(loketCard).then(() => {
                            // Submit form after voice announcement completes
                            this.form.submit();
                        });

                    } else if (action === 'selesai') {
                        speakIndonesianAnnouncement('Antrian selesai dilayani');
                    } else if (action === 'lewati') {
                        speakIndonesianAnnouncement('Antrian dilewati, memproses antrian berikutnya');
                    }
                });
            });
        });

        // Auto refresh queue data every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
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
            backdrop-filter: blur(10px);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            font-size: 2em;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            font-weight: 700;
        }

        .header-right {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .user-info {
            text-align: right;
            font-size: 0.9em;
        }

        .user-info strong {
            display: block;
            font-size: 1.1em;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .logout-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(102, 126, 234, 0.3);
        }

        /* Message */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideDown 0.5s ease-out;
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-success {
            background: rgba(0, 153, 0, 0.1);
            border: 1px solid #00990066;
            color: #009900;
        }

        /* Loket Cards */
        .loket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .loket-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 2px solid transparent;
            transition: all 0.3s ease;
            animation: slideUp 0.6s ease-out;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .loket-card:nth-child(1) { animation-delay: 0.1s; }
        .loket-card:nth-child(2) { animation-delay: 0.2s; }
        .loket-card:nth-child(3) { animation-delay: 0.3s; }

        .loket-card:hover {
            transform: translateY(-5px);
            border-color: #667eea;
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
        }

        .loket-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }

        .loket-code {
            font-size: 2em;
            font-weight: 700;
            color: white;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            width: 70px;
            height: 70px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }

        .loket-name {
            flex: 1;
        }

        .loket-name h3 {
            font-size: 1.2em;
            color: #333;
            margin-bottom: 5px;
        }

        .loket-name p {
            color: #999;
            font-size: 0.9em;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header { flex-direction: column; text-align: center; }
            .header-right { justify-content: center; width: 100%; }
            .loket-grid { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
            .btn { width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-user-tie"></i> Panel Petugas</h1>
                    <p>Kelola antrian pelanggan dengan efisien</p>
                </div>
                <div class="header-actions">
                    <div class="voice-status-indicator">
                        <div class="voice-status" id="voice-status-indicator"></div>
                        <span class="voice-status-text">Suara: <span id="voice-status-text">Aktif</span></span>
                    </div>
                    <div class="date-time" id="current-date-time">
                        <i class="fas fa-clock"></i> <?php echo date('d/m/Y H:i:s'); ?>
                    </div>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="action" value="reset_harian">
                        <button type="submit" class="reset-btn" onclick="return confirm('Apakah Anda yakin ingin mereset semua antrian hari ini?')">
                            <i class="fas fa-redo"></i> Reset Harian
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Message -->
        <?php if ($message): ?>
            <div class="message message-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?php echo $stats['total_hari_ini']; ?></div>
                <div class="stat-label">Total Antrian Hari Ini</div>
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

        <!-- Loket Cards -->
        <div class="loket-grid">
            <?php foreach ($antrian_info as $info): ?>
                <div class="loket-card">
                    <div class="loket-header">
                        <div class="loket-code"><?php echo htmlspecialchars($info['loket']['kode_loket']); ?></div>
                        <div class="loket-info">
                            <h3><?php echo htmlspecialchars($info['loket']['nama_loket']); ?></h3>
                            <p><?php echo htmlspecialchars($info['loket']['deskripsi']); ?></p>
                        </div>
                    </div>

                    <div class="status-section">
                        <div class="status-item">
                            <div class="status-label">Sedang Dipanggil</div>
                            <div class="status-value">
                                <?php if ($info['dipanggil']): ?>
                                    <div class="current-queue"><?php echo htmlspecialchars($info['dipanggil']['nomor_antrian']); ?></div>
                                <?php else: ?>
                                    <div class="no-queue">Belum ada yang dipanggil</div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="status-item">
                            <div class="status-label">Berikutnya</div>
                            <div class="status-value">
                                <?php if ($info['berikutnya']): ?>
                                    <div class="next-queue"><?php echo htmlspecialchars($info['berikutnya']['nomor_antrian']); ?></div>
                                <?php else: ?>
                                    <div class="no-queue">Semua antrian sudah selesai</div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="action-buttons">
                        <form method="POST">
                            <input type="hidden" name="action" value="panggil">
                            <input type="hidden" name="id_loket" value="<?php echo $info['loket']['id_loket']; ?>">
                            <button type="submit" class="btn btn-call">
                                <i class="fas fa-bullhorn"></i> Panggil
                            </button>
                        </form>

                        <?php if ($info['dipanggil']): ?>
                            <form method="POST">
                                <input type="hidden" name="action" value="selesai">
                                <input type="hidden" name="id_antrian" value="<?php echo $info['dipanggil']['id_antrian']; ?>">
                                <button type="submit" class="btn btn-complete">
                                    <i class="fas fa-check"></i> Selesai
                                </button>
                            </form>

                            <form method="POST">
                                <input type="hidden" name="action" value="lewati">
                                <input type="hidden" name="id_antrian" value="<?php echo $info['dipanggil']['id_antrian']; ?>">
                                <button type="submit" class="btn btn-skip">
                                    <i class="fas fa-forward"></i> Lewati
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Queue List -->
        <div class="queue-list">
            <h2><i class="fas fa-list"></i> Daftar Antrian Hari Ini</h2>
            <div class="queue-table-container">
                <table class="queue-table">
                    <thead>
                        <tr>
                            <th>No. Antrian</th>
                            <th>Loket</th>
                            <th>Waktu Ambil</th>
                            <th>Status</th>
                            <th>Waktu Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queue_list as $antrian): ?>
                            <tr>
                                <td style="font-weight: 600; font-size: 1.1em;"><?php echo htmlspecialchars($antrian['nomor_antrian']); ?></td>
                                <td><?php echo htmlspecialchars($antrian['nama_loket']); ?></td>
                                <td><?php echo date('H:i:s', strtotime($antrian['waktu_ambil'])); ?></td>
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
                                <td><?php echo $antrian['waktu_selesai'] ? date('H:i:s', strtotime($antrian['waktu_selesai'])) : '-'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Voice Controls -->
    <div class="voice-controls">
        <div class="voice-control-header">
            <i class="fas fa-volume-up"></i>
            <span>Pengaturan Suara</span>
        </div>
        <div class="voice-control-body">
            <div class="control-item">
                <label>
                    <input type="checkbox" id="voice-toggle" checked>
                    Aktifkan Pengumuman Suara
                </label>
            </div>
            <div class="control-item">
                <label>Volume: <span id="volume-value">80%</span></label>
                <input type="range" id="volume-slider" min="0" max="1" step="0.1" value="0.8">
            </div>
            <div class="control-item">
                <label>Kecepatan: <span id="rate-value">0.8x</span></label>
                <input type="range" id="rate-slider" min="0.5" max="1.5" step="0.1" value="0.8">
            </div>
            <div class="control-item">
                <button id="test-voice" class="btn btn-secondary">
                    <i class="fas fa-play"></i> Test Suara
                </button>
            </div>
        </div>
    </div>

    <script>
        // Update current time
        function updateDateTime() {
            const now = new Date();
            const formatted = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
            document.getElementById('current-date-time').innerHTML = '<i class="fas fa-clock"></i> ' + formatted;
        }

        setInterval(updateDateTime, 1000);

        // Voice settings
        let voiceEnabled = localStorage.getItem('voiceEnabled') !== 'false'; // Default true
        let voiceVolume = parseFloat(localStorage.getItem('voiceVolume')) || 0.8;
        let voiceRate = parseFloat(localStorage.getItem('voiceRate')) || 0.8;

        // Indonesian voice announcement function
        function speakIndonesianAnnouncement(text, priority = false) {
            if (!voiceEnabled) return;

            if ('speechSynthesis' in window) {
                // Cancel any ongoing speech if this is high priority
                if (priority) {
                    speechSynthesis.cancel();
                }

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID'; // Indonesian language
                utterance.rate = voiceRate; // Speed
                utterance.pitch = 1;
                utterance.volume = voiceVolume;

                // Try to use an Indonesian voice if available
                const voices = speechSynthesis.getVoices();
                const indonesianVoice = voices.find(voice =>
                    voice.lang.startsWith('id') ||
                    voice.lang.includes('Indonesia') ||
                    voice.name.toLowerCase().includes('indonesia')
                );

                if (indonesianVoice) {
                    utterance.voice = indonesianVoice;
                }

                // Add visual feedback
                showVoiceIndicator(text);

                speechSynthesis.speak(utterance);
            }
        }

        // Show voice indicator
        function showVoiceIndicator(text) {
            // Remove existing indicator
            const existing = document.querySelector('.voice-indicator');
            if (existing) existing.remove();

            // Create new indicator
            const indicator = document.createElement('div');
            indicator.className = 'voice-indicator';
            indicator.innerHTML = `
                <div class="voice-icon">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="voice-text">${text}</div>
            `;

            document.body.appendChild(indicator);

            // Auto remove after speech ends
            setTimeout(() => {
                if (indicator.parentNode) {
                    indicator.remove();
                }
            }, 3000);
        }

        // Call queue function with voice announcement
        function callQueue(loketCard) {
            const loketCode = loketCard.querySelector('.loket-code').textContent;
            const currentQueue = loketCard.querySelector('.current-queue');
            const nextQueue = loketCard.querySelector('.next-queue');

            let announcementText = '';

            if (currentQueue) {
                const queueNumber = currentQueue.textContent;
                announcementText = `Nomor antrian ${queueNumber}, silakan ke ${loketCode}`;
            } else if (nextQueue) {
                const queueNumber = nextQueue.textContent;
                announcementText = `Nomor antrian ${queueNumber}, silakan ke ${loketCode}`;
            }

            if (announcementText) {
                speakIndonesianAnnouncement(announcementText, true);
            }
        }

        // Initialize voice controls
        document.addEventListener('DOMContentLoaded', function() {
            // Update voice status indicator
            function updateVoiceStatus() {
                const indicator = document.getElementById('voice-status-indicator');
                const text = document.getElementById('voice-status-text');

                if (voiceEnabled) {
                    indicator.classList.add('active');
                    indicator.classList.remove('inactive');
                    text.textContent = 'Aktif';
                } else {
                    indicator.classList.add('inactive');
                    indicator.classList.remove('active');
                    text.textContent = 'Nonaktif';
                }
            }

            updateVoiceStatus();

            // Voice toggle
            document.getElementById('voice-toggle').addEventListener('change', function() {
                voiceEnabled = this.checked;
                localStorage.setItem('voiceEnabled', voiceEnabled);
                updateVoiceStatus();
            });

            // Volume slider
            document.getElementById('volume-slider').addEventListener('input', function() {
                voiceVolume = parseFloat(this.value);
                localStorage.setItem('voiceVolume', voiceVolume);
                document.getElementById('volume-value').textContent = Math.round(voiceVolume * 100) + '%';
            });

            // Rate slider
            });

            // Initialize slider values
            document.getElementById('volume-slider').value = voiceVolume;
            document.getElementById('rate-slider').value = voiceRate;
            document.getElementById('volume-value').textContent = Math.round(voiceVolume * 100) + '%';
            document.getElementById('rate-value').textContent = voiceRate.toFixed(1) + 'x';
            document.getElementById('voice-toggle').checked = voiceEnabled;
        });

        // Auto refresh every 30 seconds
        setInterval(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>
