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

        .voice-indicator.error {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.3);
            animation: voiceError 2s infinite;
        }

        @keyframes voicePulse {
            0%, 100% { transform: translateX(-50%) scale(1); }
            50% { transform: translateX(-50%) scale(1.05); }
        }

        @keyframes voiceError {
            0%, 100% { transform: translateX(-50%) scale(1); }
            25% { transform: translateX(-50%) scale(1.02); }
            50% { transform: translateX(-50%) scale(1); }
            75% { transform: translateX(-50%) scale(1.02); }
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

        /* Voice indicator notification */
        .voice-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            padding: 15px 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            z-index: 10000;
            max-width: 300px;
            animation: slideInRight 0.3s ease;
            border-left: 4px solid #667eea;
        }

        .voice-indicator.error {
            border-left-color: #ff6b6b;
            background: rgba(255, 107, 107, 0.1);
        }

        .voice-indicator .voice-icon {
            font-size: 1.2em;
            margin-right: 10px;
        }

        .voice-indicator .voice-text {
            font-weight: 600;
            color: #333;
        }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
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
        let voicesLoaded = false;

        // Initialize speech synthesis
        function initSpeechSynthesis() {
            if ('speechSynthesis' in window) {
                // Load voices initially
                let voices = speechSynthesis.getVoices();
                console.log('Initial voices loaded:', voices.length);

                // Some browsers load voices asynchronously
                if (speechSynthesis.onvoiceschanged !== undefined) {
                    speechSynthesis.onvoiceschanged = () => {
                        voices = speechSynthesis.getVoices();
                        voicesLoaded = true;
                        console.log('Voices loaded asynchronously:', voices.length);
                        voices.forEach(voice => {
                            if (voice.lang.includes('id') || voice.name.toLowerCase().includes('indonesia')) {
                                console.log('Indonesian voice available:', voice.name, voice.lang);
                            }
                        });
                    };
                } else {
                    voicesLoaded = true;
                }

                // Enable speech synthesis on user interaction and reload voices
                const enableSpeech = () => {
                    // Reload voices after user interaction
                    setTimeout(() => {
                        const updatedVoices = speechSynthesis.getVoices();
                        if (updatedVoices.length > voices.length) {
                            console.log('Additional voices loaded after interaction:', updatedVoices.length);
                            voices = updatedVoices;
                        }
                        voicesLoaded = true;
                        console.log('Speech synthesis enabled on user interaction');
                    }, 100);

                    document.removeEventListener('click', enableSpeech);
                    document.removeEventListener('touchstart', enableSpeech);
                };

                document.addEventListener('click', enableSpeech);
                document.addEventListener('touchstart', enableSpeech);
            }
        }

        // Indonesian voice announcement function
        function speakIndonesianAnnouncement(text, priority = false) {
            console.log('speakIndonesianAnnouncement called with text:', text);

            if (!voiceEnabled) {
                console.log('Voice is disabled');
                showVoiceIndicator('❌ Suara dinonaktifkan - aktifkan di pengaturan', true);
                return;
            }

            if (!('speechSynthesis' in window)) {
                console.error('Speech synthesis not supported in this browser');
                showVoiceIndicator('❌ Browser tidak mendukung suara', true);
                alert('Browser Anda tidak mendukung fitur text-to-speech. Silakan gunakan browser modern seperti Chrome atau Firefox.');
                return;
            }

            if (!voicesLoaded) {
                console.warn('Voices not loaded yet, forcing load...');
                speechSynthesis.getVoices(); // Force load voices
                voicesLoaded = true;
            }

            // Cancel any ongoing speech if this is high priority
            if (priority) {
                speechSynthesis.cancel();
            }

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'id-ID'; // Indonesian language
            utterance.volume = voiceVolume;
            utterance.rate = voiceRate;
                text: text,
                lang: utterance.lang,
                rate: utterance.rate,
                pitch: utterance.pitch,
                volume: utterance.volume,
                voice: selectedVoice ? selectedVoice.name : 'default'
            });

            // Try to use the best Indonesian voice available
            const voices = speechSynthesis.getVoices();
            console.log('Available voices:', voices.map(v => `${v.name} (${v.lang})`));

            // Prioritize Indonesian voices in order of preference
            let selectedVoice = null;

            // First priority: Indonesian voices
            selectedVoice = voices.find(voice =>
                voice.lang === 'id-ID' ||
                voice.lang === 'id' ||
                voice.lang.startsWith('id') ||
                voice.name.toLowerCase().includes('indonesia') ||
                voice.name.toLowerCase().includes('bahasa indonesia') ||
                voice.name.toLowerCase().includes('indo')
            );

            // Second priority: Any voice that can handle Indonesian text
            if (!selectedVoice) {
                selectedVoice = voices.find(voice =>
                    voice.lang.includes('en') && voice.name.toLowerCase().includes('female')
                );
            }

            // Third priority: Any English voice as fallback
            if (!selectedVoice) {
                selectedVoice = voices.find(voice => voice.lang.startsWith('en'));
            }

            // Fourth priority: Default voice
            if (!selectedVoice && voices.length > 0) {
                selectedVoice = voices[0];
            }

            if (selectedVoice) {
                utterance.voice = selectedVoice;
                utterance.lang = selectedVoice.lang.startsWith('id') ? 'id-ID' : selectedVoice.lang;
                console.log('Selected voice:', selectedVoice.name, 'Language:', selectedVoice.lang);
            } else {
                console.warn('No suitable voice found, using browser default');
                utterance.lang = 'id-ID'; // Keep Indonesian text even with default voice
            }

            // Additional settings for clearer speech
            utterance.voiceURI = selectedVoice ? selectedVoice.voiceURI : '';
            utterance.localService = true; // Prefer local voices over remote

            console.log('Speech settings:', {
                text: text,
                lang: utterance.lang,
                rate: utterance.rate,
                pitch: utterance.pitch,
                volume: utterance.volume,
                voice: selectedVoice ? selectedVoice.name : 'default'
            });

            // Add event listeners for better feedback
            utterance.onstart = () => {
                console.log('Speech started successfully');
                showVoiceIndicator(`🔊 ${text}`, false);
            };

            utterance.onend = () => {
                console.log('Speech ended successfully');
                // Keep indicator for a moment then hide
                setTimeout(() => {
                    const indicator = document.querySelector('.voice-indicator');
                    if (indicator) indicator.remove();
                }, 1000);
            };

            utterance.onerror = (event) => {
                console.error('Speech error:', event.error);
                showVoiceIndicator('❌ Error suara - coba lagi', true);
            };

            try {
                speechSynthesis.speak(utterance);
                console.log('Speech synthesis initiated for:', text);
            } catch (error) {
                console.error('Error speaking:', error);
                showVoiceIndicator('❌ Gagal memutar suara', true);
            }
        }

        // Show voice indicator with status
        function showVoiceIndicator(text, isError = false) {
            // Remove existing indicator
            const existing = document.querySelector('.voice-indicator');
            if (existing) existing.remove();

            // Create new indicator
            const indicator = document.createElement('div');
            indicator.className = `voice-indicator ${isError ? 'error' : ''}`;
            indicator.innerHTML = `
                <div class="voice-icon">
                    <i class="fas ${isError ? 'fa-exclamation-triangle' : 'fa-volume-up'}"></i>
                </div>
                <div class="voice-text">${text}</div>
            `;

            document.body.appendChild(indicator);

            // Auto remove after speech ends (longer for errors)
            setTimeout(() => {
                if (indicator.parentNode) {
                    indicator.remove();
                }
            }, isError ? 5000 : 3000);
        }

        // Enhanced queue calling with clear Indonesian announcements
        function callQueue(loketCard) {
            const nextQueueElement = loketCard.querySelector('.next-queue .next-number');
            const loketCodeElement = loketCard.querySelector('.loket-code');
            const loketNameElement = loketCard.querySelector('.loket-title');

            if (nextQueueElement && loketCodeElement && loketNameElement) {
                const queueNumber = nextQueueElement.textContent.trim();
                const loketCode = loketCodeElement.textContent.trim();
                const loketName = loketNameElement.textContent.trim();

                // Create clear and fluent Indonesian announcement
                // Format: "Nomor antrian [number], silakan menuju [loket]"
                const announcement = `Nomor antrian ${queueNumber}, silakan menuju ${loketName}`;

                console.log('Calling queue:', announcement);

                // Add visual feedback to the button
                const callButton = loketCard.querySelector('button[type="submit"]');
                if (callButton) {
                    callButton.style.transform = 'scale(0.95)';
                    callButton.style.boxShadow = '0 4px 20px rgba(255, 107, 107, 0.6)';
                    callButton.innerHTML = '<i class="fas fa-volume-up"></i> Memanggil...';
                    callButton.disabled = true; // Disable button during announcement
                }

                // Speak the announcement
                speakIndonesianAnnouncement(announcement, true);

                // Reset button after speech (with delay)
                setTimeout(() => {
                    if (callButton) {
                        callButton.style.transform = '';
                        callButton.style.boxShadow = '';
                        callButton.innerHTML = '<i class="fas fa-bullhorn"></i> Panggil';
                        callButton.disabled = false;
                    }
                }, 3000);

                return true;
            }

            console.warn('Could not find queue elements for announcement');
            return false;
        }

        // Voice diagnosis function
        function diagnoseVoiceSystem() {
            console.log('=== VOICE SYSTEM DIAGNOSIS ===');

            let diagnosis = '=== DIAGNOSA SISTEM SUARA ===\n\n';

            // Check 1: Browser support
            const speechSupported = 'speechSynthesis' in window;
            diagnosis += `1. Dukungan Browser: ${speechSupported ? '✅ Didukung' : '❌ Tidak didukung'}\n`;
            console.log('Speech synthesis supported:', speechSupported);

            if (!speechSupported) {
                diagnosis += '   Browser Anda tidak mendukung Web Speech API.\n';
                diagnosis += '   Solusi: Gunakan Chrome, Firefox, atau Edge versi terbaru.\n\n';
                alert(diagnosis);
                return;
            }

            // Check 2: Voice enabled setting
            diagnosis += `2. Suara Diaktifkan: ${voiceEnabled ? '✅ Ya' : '❌ Tidak'}\n`;
            console.log('Voice enabled:', voiceEnabled);

            if (!voiceEnabled) {
                diagnosis += '   Suara dinonaktifkan dalam pengaturan.\n';
                diagnosis += '   Solusi: Aktifkan checkbox "Aktifkan Pengumuman Suara".\n\n';
            }

            // Check 3: Available voices
            const voices = speechSynthesis.getVoices();
            diagnosis += `3. Suara Tersedia: ${voices.length} suara ditemukan\n`;
            console.log('Available voices:', voices.length, voices);

            const indonesianVoices = voices.filter(v =>
                v.lang.startsWith('id') ||
                v.name.toLowerCase().includes('indonesia') ||
                v.name.toLowerCase().includes('indo')
            );

            diagnosis += `   Suara Indonesia: ${indonesianVoices.length} suara\n`;
            if (indonesianVoices.length > 0) {
                diagnosis += `   ✅ Ditemukan: ${indonesianVoices.map(v => v.name).join(', ')}\n`;
            } else {
                diagnosis += `   ⚠️ Tidak ada suara Indonesia, akan menggunakan suara default\n`;
            }

            // Check 4: User interaction
            diagnosis += `4. Interaksi Pengguna: ${voicesLoaded ? '✅ Sudah berinteraksi' : '❌ Belum berinteraksi'}\n`;
            console.log('Voices loaded:', voicesLoaded);

            if (!voicesLoaded) {
                diagnosis += '   Browser memerlukan interaksi pengguna sebelum suara bisa diputar.\n';
                diagnosis += '   Solusi: Klik di mana saja di halaman terlebih dahulu.\n\n';
            }

            // Check 5: Current speech status
            const speaking = speechSynthesis.speaking;
            const pending = speechSynthesis.pending;
            diagnosis += `5. Status Speech: Speaking=${speaking}, Pending=${pending}\n`;
            console.log('Speech status - Speaking:', speaking, 'Pending:', pending);

            if (speaking) {
                diagnosis += '   ⚠️ Speech sedang berlangsung, mungkin ada antrian suara.\n';
            }

            // Check 6: Volume and rate settings
            diagnosis += `6. Pengaturan Suara:\n`;
            diagnosis += `   Volume: ${Math.round(voiceVolume * 100)}%\n`;
            diagnosis += `   Kecepatan: ${voiceRate.toFixed(1)}x\n`;

            // Recommendations
            diagnosis += '\n=== REKOMENDASI PERBAIKAN ===\n';

            if (!voiceEnabled) {
                diagnosis += '• Aktifkan suara dengan mencentang "Aktifkan Pengumuman Suara"\n';
            }

            if (!voicesLoaded) {
                diagnosis += '• Klik di mana saja di halaman untuk mengaktifkan speech synthesis\n';
            }

            if (indonesianVoices.length === 0) {
                diagnosis += '• Suara Indonesia tidak tersedia, sistem akan menggunakan suara default\n';
                diagnosis += '• Untuk suara Indonesia terbaik, gunakan Chrome dengan extension suara\n';
            }

            if (voiceVolume === 0) {
                diagnosis += '• Naikkan volume suara dari 0%\n';
            }

            diagnosis += '• Klik "Muat Ulang Suara" untuk memuat ulang daftar suara\n';
            diagnosis += '• Klik "Test Suara" untuk menguji pemutaran suara\n';
            diagnosis += '• Periksa Console Browser (F12) untuk log detail\n';

            // Show diagnosis
            console.log(diagnosis);
            alert(diagnosis);

            // Additional test
            console.log('Testing speech synthesis...');
            try {
                const testUtterance = new SpeechSynthesisUtterance('Test suara sistem');
                testUtterance.volume = 0.1; // Quiet test
                speechSynthesis.speak(testUtterance);
                console.log('Test speech initiated successfully');
            } catch (error) {
                console.error('Test speech failed:', error);
                alert('❌ Test suara gagal: ' + error.message);
            }
        }

        // Voice control panel
        function createVoiceControls() {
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
                    <div class="control-item">
                        <button id="reload-voices" class="btn btn-secondary">
                            <i class="fas fa-sync"></i> Muat Ulang Suara
                        </button>
                    </div>
                    <div class="control-item">
                        <button id="diagnose-voice" class="btn btn-secondary">
                            <i class="fas fa-stethoscope"></i> Diagnosa Suara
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
                const testTexts = [
                    'Selamat datang di sistem antrian',
                    'Nomor antrian A001, silakan menuju Loket 1',
                    'Terima kasih atas kunjungan Anda'
                ];

                let currentIndex = 0;

                const speakNext = () => {
                    if (currentIndex < testTexts.length) {
                        speakIndonesianAnnouncement(testTexts[currentIndex], true);
                        currentIndex++;

                        // Speak next text after a delay
                        setTimeout(speakNext, 2500);
                    } else {
                        // Reset button
                        const btn = document.getElementById('test-voice');
                        btn.innerHTML = '<i class="fas fa-play"></i> Test Suara';
                        btn.disabled = false;
                    }
                };

                // Update button to show testing
                const btn = this;
                btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Testing...';
                btn.disabled = true;

                // Start speaking test texts
                speakNext();
            });

            document.getElementById('reload-voices').addEventListener('click', function() {
                // Force reload voices
                speechSynthesis.getVoices();
                voicesLoaded = true;

                // Show available voices in console
                const voices = speechSynthesis.getVoices();
                console.log('Available voices after reload:', voices.map(v => `${v.name} (${v.lang})`));

                // Count Indonesian voices
                const indonesianVoices = voices.filter(v =>
                    v.lang.startsWith('id') ||
                    v.name.toLowerCase().includes('indonesia') ||
                    v.name.toLowerCase().includes('indo')
                );

                if (indonesianVoices.length > 0) {
                    console.log('Indonesian voices found:', indonesianVoices.map(v => v.name));
                    alert(`Berhasil memuat ulang suara! Ditemukan ${indonesianVoices.length} suara Indonesia.`);
                } else {
                    console.warn('No Indonesian voices found');
                    alert('Suara Indonesia tidak ditemukan. Sistem akan menggunakan suara default browser.');
                }

                // Update button text temporarily
                const btn = this;
                const originalText = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Dimuat Ulang';
                btn.disabled = true;
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }, 2000);
            });

            document.getElementById('diagnose-voice').addEventListener('click', function() {
                diagnoseVoiceSystem();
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
            // Initialize speech synthesis
            initSpeechSynthesis();

            console.log('Voice enabled:', voiceEnabled);
            console.log('Voice volume:', voiceVolume);
            console.log('Voice rate:', voiceRate);
            console.log('Speech synthesis supported:', 'speechSynthesis' in window);

            createVoiceControls();
            updateVoiceStatusIndicator();

            // Enhanced button event listeners with better feedback
            document.querySelectorAll('form button[type="submit"]').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    const action = this.form.querySelector('input[name="action"]').value;
                    const loketCard = this.closest('.loket-card');
                    const originalHTML = this.innerHTML;

                    // Add loading state immediately
                    this.style.transform = 'scale(0.95)';
                    this.disabled = true;

                    if (action === 'panggil') {
                        // Prevent form submission briefly to allow voice announcement
                        e.preventDefault();

                        // Show calling state
                        this.innerHTML = '<i class="fas fa-volume-up fa-spin"></i> Memanggil...';
                        this.style.background = 'linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%)';
                        this.style.boxShadow = '0 4px 20px rgba(255, 107, 107, 0.6)';

                        // Call queue function (synchronous)
                        const success = callQueue(loketCard);

                        if (success) {
                            // Submit form after voice announcement delay
                            setTimeout(() => {
                                this.form.submit();
                            }, 2500); // Wait 2.5 seconds for voice to complete
                        } else {
                            // If callQueue failed, submit immediately with error feedback
                            this.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Error';
                            this.style.background = 'linear-gradient(135deg, #dc3545 0%, #c82333 100%)';
                            setTimeout(() => {
                                this.form.submit();
                            }, 1000);
                        }

                    } else if (action === 'selesai') {
                        // Show processing state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
                        this.style.background = 'linear-gradient(135deg, #28a745 0%, #20c997 100%)';

                        // Speak announcement
                        speakIndonesianAnnouncement('Antrian selesai dilayani');

                        // Submit after short delay
                        setTimeout(() => {
                            this.form.submit();
                        }, 1500);

                    } else if (action === 'lewati') {
                        // Show processing state
                        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Melewati...';
                        this.style.background = 'linear-gradient(135deg, #ffc107 0%, #e0a800 100%)';

                        // Speak announcement
                        speakIndonesianAnnouncement('Antrian dilewati, memproses antrian berikutnya');

                        // Submit after short delay
                        setTimeout(() => {
                            this.form.submit();
                        }, 1500);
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
