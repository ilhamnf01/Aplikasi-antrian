<?php
require_once '../config/koneksi.php';
require_once '../config/functions.php';

// Get loket parameter
$id_loket = isset($_GET['loket']) ? (int)$_GET['loket'] : null;
$today = date('Y-m-d');

// Check if this is an AJAX request
$is_ajax = isset($_GET['ajax']) && $_GET['ajax'] == '1';

if ($is_ajax) {
    // Return only the display cards HTML for AJAX updates
    header('Content-Type: text/html; charset=utf-8');

    // Get updated data
    $loket_list = getAllLoket();

    // Build query
    if ($id_loket) {
        $query = "
            SELECT a.*, l.kode_loket, l.nama_loket
            FROM antrian a
            JOIN loket l ON a.id_loket = l.id_loket
            WHERE a.id_loket = $id_loket
            AND a.tanggal = '$today'
            ORDER BY a.waktu_ambil ASC
        ";
    } else {
        $query = "
            SELECT a.*, l.kode_loket, l.nama_loket
            FROM antrian a
            JOIN loket l ON a.id_loket = l.id_loket
            WHERE a.tanggal = '$today'
            ORDER BY l.id_loket, a.waktu_ambil ASC
        ";
    }

    $antrian_result = query($query);
    $antrian_list = fetchAll($antrian_result);

    // Get currently called numbers
    $dipanggil = [];
    foreach ($loket_list as $loket) {
        $dipanggil_query = "
            SELECT * FROM antrian
            WHERE id_loket = {$loket['id_loket']}
            AND status = 'dipanggil'
            AND tanggal = '$today'
            LIMIT 1
        ";
        $result = query($dipanggil_query);
        if (mysqli_num_rows($result) > 0) {
            $dipanggil[$loket['id_loket']] = fetch($result);
        }
    }

    // Output only the display cards
    foreach ($loket_list as $loket):
        $dipanggil_item = isset($dipanggil[$loket['id_loket']]) ? $dipanggil[$loket['id_loket']] : null;
        $is_active = $dipanggil_item ? 'active' : '';
    ?>
        <div class="display-card <?php echo $is_active; ?>" data-loket-id="<?php echo $loket['id_loket']; ?>">
            <div class="loket-name">
                <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($loket['nama_loket']); ?>
            </div>
            <div class="queue-display">
                <?php if ($dipanggil_item): ?>
                    <div class="queue-number" data-queue-number="<?php echo htmlspecialchars($dipanggil_item['nomor_antrian']); ?>">
                        <?php echo htmlspecialchars($dipanggil_item['nomor_antrian']); ?>
                    </div>
                    <div class="queue-label">Sedang Dipanggil</div>
                    <div class="queue-time">
                        <i class="fas fa-clock"></i>
                        <?php echo date('H:i:s', strtotime($dipanggil_item['waktu_panggil'] ?? 'now')); ?>
                    </div>
                <?php else: ?>
                    <div class="no-queue">Menunggu</div>
                    <div class="queue-label">Tidak ada antrian</div>
                    <div class="queue-placeholder">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                <?php endif; ?>
            </div>
            <div class="card-status">
                <div class="status-indicator <?php echo $is_active ? 'active' : 'idle'; ?>"></div>
                <span class="status-text"><?php echo $is_active ? 'Aktif' : 'Siap'; ?></span>
            </div>
        </div>
    <?php endforeach;

    // Also output statistics for AJAX update
    $stats = getStatistikHariIni();
    echo '<!--STATS-->';
    echo '<div class="stat-value">' . $stats['total'] . '</div>';
    echo '<div class="stat-value">' . $stats['menunggu'] . '</div>';
    echo '<div class="stat-value">' . $stats['selesai'] . '</div>';
    echo '<div class="stat-value">' . $stats['lewati'] . '</div>';

    exit;
}

// Get loket list
$loket_list = getAllLoket();

// Build query
if ($id_loket) {
    $query = "
        SELECT a.*, l.kode_loket, l.nama_loket
        FROM antrian a
        JOIN loket l ON a.id_loket = l.id_loket
        WHERE a.id_loket = $id_loket
        AND a.tanggal = '$today'
        ORDER BY a.waktu_ambil ASC
    ";
} else {
    $query = "
        SELECT a.*, l.kode_loket, l.nama_loket
        FROM antrian a
        JOIN loket l ON a.id_loket = l.id_loket
        WHERE a.tanggal = '$today'
        ORDER BY l.id_loket, a.waktu_ambil ASC
    ";
}

$antrian_result = query($query);
$antrian_list = fetchAll($antrian_result);

// Get currently called numbers
$dipanggil = [];
foreach ($loket_list as $loket) {
    $dipanggil_query = "
        SELECT * FROM antrian
        WHERE id_loket = {$loket['id_loket']}
        AND status = 'dipanggil'
        AND tanggal = '$today'
        LIMIT 1
    ";
    $result = query($dipanggil_query);
    if (mysqli_num_rows($result) > 0) {
        $dipanggil[$loket['id_loket']] = fetch($result);
    }
}

// Get statistics
$stats = getStatistikHariIni();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ðŸ“º Display Antrian Modern - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(-45deg, #667eea, #764ba2, #f093fb, #4facfe, #00f2fe, #43e97b, #38f9d7);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            color: white;
            overflow-y: auto;
            position: relative;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><defs><pattern id="particles" width="50" height="50" patternUnits="userSpaceOnUse"><circle cx="25" cy="25" r="2" fill="rgba(255,255,255,0.1)" class="particle"/><circle cx="10" cy="40" r="1.5" fill="rgba(255,255,255,0.08)" class="particle"/><circle cx="40" cy="10" r="1" fill="rgba(255,255,255,0.06)" class="particle"/><circle cx="5" cy="5" r="0.8" fill="rgba(255,255,255,0.04)" class="particle"/></pattern></defs><rect width="100" height="100" fill="url(%23particles)"/></svg>');
            pointer-events: none;
            animation: floatParticles 20s linear infinite;
        }

        @keyframes floatParticles {
            0% { transform: translateY(0px) rotate(0deg); }
            100% { transform: translateY(-100px) rotate(360deg); }
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            position: relative;
            z-index: 10;
        }

        /* Header */
        .header {
            text-align: center;
            margin-bottom: 40px;
            position: relative;
            animation: slideDown 1s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header h1 {
            font-size: 3.5em;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            background: linear-gradient(45deg, #ffffff 0%, #e0e6ff 50%, #ffffff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: textGlow 2s ease-in-out infinite alternate;
        }

        @keyframes textGlow {
            0% {
                text-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
                transform: scale(1);
            }
            50% {
                text-shadow: 0 0 30px rgba(255, 255, 255, 0.8), 0 0 40px rgba(102, 126, 234, 0.3), 0 0 60px rgba(79, 172, 254, 0.2);
                transform: scale(1.02);
            }
            100% {
                text-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
                transform: scale(1);
            }
        }

        .header p {
            font-size: 1.4em;
            opacity: 0.9;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            animation: fadeInUp 1s ease-out 0.3s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .current-time {
            font-size: 1.2em;
            opacity: 0.8;
            margin-top: 10px;
            animation: fadeInUp 1s ease-out 0.6s both;
        }

        /* Main Display - Enhanced Modern Layout */
        .display-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(450px, 1fr));
            gap: 40px;
            margin-bottom: 50px;
            padding: 0 20px;
        }

        .display-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.15) 0%, rgba(255, 255, 255, 0.05) 100%);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border-radius: 30px;
            padding: 50px 40px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.25);
            position: relative;
            overflow: hidden;
            animation: slideInUp 0.8s ease-out both;
            box-shadow:
                0 25px 80px rgba(0, 0, 0, 0.15),
                0 0 40px rgba(255, 255, 255, 0.1),
                inset 0 1px 0 rgba(255, 255, 255, 0.2);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            min-height: 300px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .display-card:hover {
            transform: translateY(-15px) scale(1.03);
            box-shadow:
                0 40px 120px rgba(0, 0, 0, 0.25),
                0 0 60px rgba(255, 255, 255, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.4);
        }

        .display-card.active {
            animation: cardPulse 2s ease-in-out infinite, slideInUp 0.8s ease-out both;
            box-shadow:
                0 30px 100px rgba(255, 107, 107, 0.3),
                0 0 50px rgba(255, 107, 107, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.3);
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(60px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes cardPulse {
            0%, 100% {
                transform: scale(1);
                box-shadow:
                    0 30px 100px rgba(255, 107, 107, 0.3),
                    0 0 50px rgba(255, 107, 107, 0.2);
            }
            50% {
                transform: scale(1.02);
                box-shadow:
                    0 40px 120px rgba(255, 107, 107, 0.4),
                    0 0 70px rgba(255, 107, 107, 0.3);
            }
        }

        /* Queue confetti effect */
        .queue-confetti {
            position: absolute;
            top: 0;
            width: 8px;
            height: 8px;
            border-radius: 50%;
            animation: confettiFall 2s ease-out forwards;
            pointer-events: none;
            z-index: 10;
        }

        @keyframes confettiFall {
            0% {
                transform: translateY(0) rotate(0deg);
                opacity: 1;
            }
            100% {
                transform: translateY(100px) rotate(720deg);
                opacity: 0;
            }
        }

        /* Card flash animation */
        @keyframes cardFlash {
            0% {
                box-shadow:
                    0 25px 80px rgba(0, 0, 0, 0.15),
                    0 0 40px rgba(255, 255, 255, 0.1),
                    0 0 0 0 rgba(255, 255, 255, 1);
            }
            50% {
                box-shadow:
                    0 25px 80px rgba(0, 0, 0, 0.15),
                    0 0 40px rgba(255, 255, 255, 0.1),
                    0 0 0 20px rgba(255, 255, 255, 0.8);
            }
            100% {
                box-shadow:
                    0 25px 80px rgba(0, 0, 0, 0.15),
                    0 0 40px rgba(255, 255, 255, 0.1),
                    0 0 0 0 rgba(255, 255, 255, 0);
            }
        }

        .display-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background:
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.2) 0%, transparent 50%);
            border-radius: 30px;
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .display-card:hover::before {
            opacity: 1;
        }

        .display-card.active::before {
            opacity: 0.8;
            animation: shimmer 3s ease-in-out infinite;
        }

        @keyframes shimmer {
            0%, 100% { opacity: 0.8; }
            50% { opacity: 0.4; }
        }

        .loket-name {
            font-size: 1.8em;
            font-weight: 700;
            margin-bottom: 30px;
            color: rgba(255, 255, 255, 0.95);
            position: relative;
            z-index: 2;
            text-transform: uppercase;
            letter-spacing: 2px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
            padding: 15px 25px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        .loket-name i {
            font-size: 1.2em;
            color: rgba(255, 255, 255, 0.8);
            animation: iconFloat 3s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-5px); }
        }

        .queue-display {
            position: relative;
            z-index: 2;
            width: 100%;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .queue-number {
            font-size: 8em;
            font-weight: 900;
            margin-bottom: 15px;
            text-shadow:
                0 0 20px rgba(255, 255, 255, 0.8),
                0 0 40px rgba(255, 255, 255, 0.6),
                0 0 60px rgba(255, 255, 255, 0.4),
                0 4px 20px rgba(0, 0, 0, 0.3);
            background: linear-gradient(45deg,
                #ffffff 0%,
                #e0e6ff 20%,
                #ffffff 40%,
                #f0f8ff 60%,
                #ffffff 80%,
                #e6f3ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: numberPulse 2s ease-in-out infinite, glowEffect 3s ease-in-out infinite alternate;
            position: relative;
            line-height: 1;
            letter-spacing: -2px;
        }

        .queue-number::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 140%;
            height: 140%;
            background:
                radial-gradient(circle, rgba(255, 255, 255, 0.3) 0%, transparent 50%),
                radial-gradient(circle, rgba(102, 126, 234, 0.2) 0%, transparent 70%);
            border-radius: 50%;
            animation: ripple 3s ease-out infinite;
            pointer-events: none;
            z-index: -1;
        }

        .queue-number::after {
            content: '';
            position: absolute;
            top: -10px;
            left: -10px;
            right: -10px;
            bottom: -10px;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1), rgba(255, 255, 255, 0.05));
            border-radius: 20px;
            filter: blur(20px);
            animation: numberGlow 2s ease-in-out infinite alternate;
            z-index: -1;
        }

        .no-queue {
            font-size: 4em;
            font-weight: 600;
            color: rgba(255, 255, 255, 0.6);
            margin-bottom: 10px;
            animation: fadeInOut 3s ease-in-out infinite;
        }

        @keyframes fadeInOut {
            0%, 100% { opacity: 0.6; }
            50% { opacity: 0.8; }
        }

        .queue-label {
            font-size: 1.4em;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.8);
            text-transform: uppercase;
            letter-spacing: 1px;
            background: rgba(255, 255, 255, 0.1);
            padding: 10px 20px;
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .queue-label::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            animation: shimmerLabel 3s ease-in-out infinite;
        }

        @keyframes shimmerLabel {
            0% { left: -100%; }
            100% { left: 100%; }
        }

        .queue-time {
            font-size: 1.1em;
            color: rgba(255, 255, 255, 0.7);
            margin-top: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 12px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .queue-placeholder {
            font-size: 3em;
            color: rgba(255, 255, 255, 0.4);
            margin-top: 20px;
            animation: placeholderPulse 2s ease-in-out infinite;
        }

        @keyframes placeholderPulse {
            0%, 100% { opacity: 0.4; transform: scale(1); }
            50% { opacity: 0.6; transform: scale(1.05); }
        }

        .card-status {
            position: absolute;
            bottom: 20px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.1);
            padding: 8px 15px;
            border-radius: 20px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .status-indicator {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.4);
            transition: all 0.3s ease;
        }

        .status-indicator.active {
            background: #4ecdc4;
            box-shadow: 0 0 10px rgba(78, 205, 196, 0.6);
            animation: statusPulse 2s ease-in-out infinite;
        }

        .status-indicator.idle {
            background: rgba(255, 255, 255, 0.4);
        }

        @keyframes statusPulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .status-text {
            font-size: 0.9em;
            color: rgba(255, 255, 255, 0.8);
            font-weight: 500;
        }

        @keyframes numberPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        @keyframes glowEffect {
            0% { text-shadow: 0 0 20px rgba(255, 255, 255, 0.5); }
            100% { text-shadow: 0 0 30px rgba(255, 255, 255, 0.8), 0 0 40px rgba(102, 126, 234, 0.3); }
        }

        @keyframes ripple {
            0% { transform: translate(-50%, -50%) scale(0); opacity: 1; }
            100% { transform: translate(-50%, -50%) scale(1); opacity: 0; }
        }

        .queue-label {
            font-size: 1.2em;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 500;
        }

        .no-queue {
            font-size: 3em;
            opacity: 0.6;
            font-style: italic;
        }

        /* Statistics */
        .stats-section {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 40px;
            margin-bottom: 40px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeInUp 1s ease-out 0.8s both;
        }

        .stats-title {
            text-align: center;
            font-size: 2em;
            font-weight: 600;
            margin-bottom: 30px;
            color: white;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            border: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            transform: translateY(-5px) scale(1.02);
            background: rgba(255, 255, 255, 0.15);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            margin: 0 auto 15px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.2) 0%, rgba(255, 255, 255, 0.1) 100%);
        }

        .stat-value {
            font-size: 2.5em;
            font-weight: 700;
            margin-bottom: 5px;
            color: white;
        }

        .stat-label {
            font-size: 0.9em;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Footer */
        .footer {
            text-align: center;
            padding: 30px;
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeInUp 1s ease-out 1s both;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .footer-text {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .footer-stats {
            display: flex;
            gap: 30px;
            flex-wrap: wrap;
        }

        .footer-stat {
            text-align: center;
        }

        .footer-stat-value {
            font-size: 1.5em;
            font-weight: 700;
            color: white;
        }

        .footer-stat-label {
            font-size: 0.8em;
            opacity: 0.7;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        /* Animations */
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-10px); }
            60% { transform: translateY(-5px); }
        }

        .bounce {
            animation: bounce 2s infinite;
        }

        /* Sound notification */
        .sound-indicator {
            position: fixed;
            top: 20px;
            right: 20px;
            background: rgba(255, 107, 107, 0.9);
            color: white;
            padding: 15px 20px;
            border-radius: 15px;
            font-weight: 600;
            display: none;
            animation: slideInRight 0.5s ease-out;
            z-index: 1000;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(100px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        /* Voice indicator for display page */
        .voice-indicator-display {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 0, 0, 0.8);
            backdrop-filter: blur(10px);
            color: white;
            padding: 20px 30px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-size: 1.2em;
            font-weight: 600;
            z-index: 2000;
            animation: voiceIndicatorPulse 1s ease-in-out infinite alternate;
            border: 2px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }

        .voice-icon-display {
            font-size: 1.5em;
            color: #4facfe;
            animation: voiceIconBounce 0.8s ease-in-out infinite;
        }

        .voice-text-display {
            max-width: 400px;
            line-height: 1.4;
        }

        @keyframes voiceIndicatorPulse {
            0% {
                transform: translate(-50%, -50%) scale(1);
                box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            }
            100% {
                transform: translate(-50%, -50%) scale(1.05);
                box-shadow: 0 15px 40px rgba(0, 0, 0, 0.7);
            }
        }

        @keyframes voiceIconBounce {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }

        /* Display Voice Controls */
        .display-voice-controls {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            z-index: 1000;
            min-width: 280px;
            font-size: 0.9em;
        }

        .display-voice-controls .voice-control-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0;
            cursor: pointer;
        }

        .display-voice-controls .voice-control-header i {
            margin-right: 8px;
        }

        .display-voice-controls .voice-control-body {
            padding: 15px;
        }

        .display-voice-controls .control-item {
            margin-bottom: 12px;
        }

        .display-voice-controls .control-item:last-child {
            margin-bottom: 0;
        }

        .display-voice-controls label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .display-voice-controls input[type="checkbox"] {
            margin-right: 8px;
        }

        .display-voice-controls input[type="range"] {
            width: 100%;
            height: 6px;
            border-radius: 3px;
            background: #ddd;
            outline: none;
        }

        .display-voice-controls input[type="range"]::-webkit-slider-thumb {
            appearance: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            cursor: pointer;
        }

        .display-voice-controls .btn {
            width: 100%;
            padding: 8px 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 0.9em;
            transition: all 0.3s ease;
        }

        .display-voice-controls .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }

        .display-voice-controls .btn-warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }

        .display-voice-controls .btn-warning:hover {
            box-shadow: 0 4px 12px rgba(243, 156, 18, 0.3);
        }

        .voice-status-info {
            font-size: 0.8em;
            color: #666;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px 0;
        }

        .voice-status-info i {
            color: #3498db;
        }

        .voice-toggle-btn {
            background: none;
            border: none;
            color: white;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: background 0.3s ease;
        }

        .voice-toggle-btn:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 2.5em;
            }

            .display-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .display-card {
                padding: 30px;
            }

            .queue-number {
                font-size: 4em;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            }

            .footer-content {
                flex-direction: column;
                text-align: center;
            }

            .footer-stats {
                justify-content: center;
            }
        }

        /* Loading animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-tv"></i> Display Antrian</h1>
            <p>Sistem Informasi Antrian Real-Time</p>
            <div class="current-time" id="current-time">
                <i class="fas fa-clock"></i> <?php echo date('l, d F Y - H:i:s'); ?>
            </div>
        </div>

        <!-- Main Display -->
        <div class="display-grid">
            <?php foreach ($loket_list as $loket):
                $dipanggil = isset($dipanggil[$loket['id_loket']]) ? $dipanggil[$loket['id_loket']] : null;
                $is_active = $dipanggil ? 'active' : '';
            ?>
                <div class="display-card <?php echo $is_active; ?>" data-loket-id="<?php echo $loket['id_loket']; ?>">
                    <div class="loket-name">
                        <?php
                        // Tentukan icon berdasarkan jenis loket
                        $icon = 'fas fa-map-marker-alt';
                        if (stripos($loket['nama_loket'], 'Pendaftaran') !== false) {
                            $icon = 'fas fa-user-plus';
                        } elseif (stripos($loket['nama_loket'], 'Pembayaran') !== false) {
                            $icon = 'fas fa-credit-card';
                        } elseif (stripos($loket['nama_loket'], 'Resep') !== false) {
                            $icon = 'fas fa-pills';
                        }
                        ?>
                        <i class="<?php echo $icon; ?>"></i> <?php echo htmlspecialchars($loket['nama_loket']); ?>
                    </div>
                    <div class="queue-display">
                        <?php if ($dipanggil): ?>
                            <div class="queue-number" data-queue-number="<?php echo htmlspecialchars($dipanggil['nomor_antrian']); ?>">
                                <?php echo htmlspecialchars($dipanggil['nomor_antrian']); ?>
                            </div>
                            <div class="queue-label">Sedang Dipanggil</div>
                            <div class="queue-time">
                                <i class="fas fa-clock"></i>
                                <?php echo date('H:i:s', strtotime($dipanggil['waktu_panggil'] ?? 'now')); ?>
                            </div>
                        <?php else: ?>
                            <div class="no-queue">Menunggu</div>
                            <div class="queue-label">Tidak ada antrian</div>
                            <div class="queue-placeholder">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="card-status">
                        <div class="status-indicator <?php echo $is_active ? 'active' : 'idle'; ?>"></div>
                        <span class="status-text"><?php echo $is_active ? 'Aktif' : 'Siap'; ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Statistics -->
        <div class="stats-section">
            <h2 class="stats-title"><i class="fas fa-chart-bar"></i> Statistik Hari Ini</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total Antrian</div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ffa726 0%, #fb8c00 100%);">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['menunggu']; ?></div>
                    <div class="stat-label">Menunggu</div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['selesai']; ?></div>
                    <div class="stat-label">Selesai</div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <div class="stat-value"><?php echo $stats['lewati']; ?></div>
                    <div class="stat-label">Dilewati</div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-content">
                <div class="footer-text">
                    <i class="fas fa-info-circle"></i> Silakan menunggu di area yang disediakan
                </div>
                <div class="footer-stats">
                    <div class="footer-stat">
                        <div class="footer-stat-value"><?php echo $stats['total']; ?></div>
                        <div class="footer-stat-label">Hari Ini</div>
                    </div>
                    <div class="footer-stat">
                        <div class="footer-stat-value"><?php echo $stats['menunggu']; ?></div>
                        <div class="footer-stat-label">Menunggu</div>
                    </div>
                    <div class="footer-stat">
                        <div class="footer-stat-value"><?php echo $stats['selesai']; ?></div>
                        <div class="footer-stat-label">Dilayani</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sound Notification -->
    <div class="sound-indicator" id="sound-notification">
        <i class="fas fa-volume-up"></i> Antrian dipanggil!
    </div>

    <script>
        // Enhanced real-time display synchronization
        let lastUpdate = Date.now();
        let isUpdating = false;

        // Update time every second
        function updateTime() {
            const now = new Date();
            const options = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            };
            document.getElementById('current-time').innerHTML =
                '<i class="fas fa-clock"></i> ' + now.toLocaleDateString('id-ID', options);
        }

        setInterval(updateTime, 1000);

        // Real-time synchronization with AJAX
        async function updateDisplayData() {
            if (isUpdating) return;
            isUpdating = true;

            try {
                const response = await fetch(window.location.href + '?ajax=1&t=' + Date.now());
                const html = await response.text();

                // Parse the HTML to extract queue data
                const parser = new DOMParser();
                const doc = parser.parseFromString(html, 'text/html');

                // Update each display card
                const currentCards = document.querySelectorAll('.display-card');
                const newCards = doc.querySelectorAll('.display-card');

                currentCards.forEach((currentCard, index) => {
                    if (newCards[index]) {
                        const newCard = newCards[index];
                        const currentLoketId = currentCard.dataset.loketId;
                        const newLoketId = newCard.dataset.loketId;

                        if (currentLoketId === newLoketId) {
                            const currentQueueDisplay = currentCard.querySelector('.queue-display');
                            const newQueueDisplay = newCard.querySelector('.queue-display');

                            if (currentQueueDisplay && newQueueDisplay) {
                                // Check if queue data changed
                                const currentNumber = currentCard.querySelector('.queue-number');
                                const newNumber = newCard.querySelector('.queue-number');

                                const currentHasQueue = !!currentNumber;
                                const newHasQueue = !!newNumber;

                                if (currentHasQueue !== newHasQueue ||
                                    (currentNumber && newNumber && currentNumber.textContent.trim() !== newNumber.textContent.trim())) {

                                    // Queue data changed - update with animation
                                    currentQueueDisplay.innerHTML = newQueueDisplay.innerHTML;

                                    // Add visual feedback for changes
                                    if (newHasQueue) {
                                        currentCard.classList.add('active');
                                        playQueueChangeSound();
                                        createQueueChangeEffect(currentCard);
                                        // Add voice announcement for new queue calls
                                        setTimeout(() => {
                                            const loketName = currentCard.querySelector('.loket-name').textContent.trim();
                                            const queueNumber = newNumber.textContent.trim();
                                            const announcement = `Queue number ${queueNumber}, please proceed to counter ${loketName}`;
                                            speakText(announcement, 'en-US');
                                        }, 500); // Small delay after visual effects
                                    } else {
                                        currentCard.classList.remove('active');
                                    }

                                    // Update card status
                                    const statusIndicator = currentCard.querySelector('.status-indicator');
                                    const statusText = currentCard.querySelector('.status-text');
                                    if (statusIndicator && statusText) {
                                        if (newHasQueue) {
                                            statusIndicator.className = 'status-indicator active';
                                            statusText.textContent = 'Aktif';
                                        } else {
                                            statusIndicator.className = 'status-indicator idle';
                                            statusText.textContent = 'Siap';
                                        }
                                    }
                                }
                            }
                        }
                    }
                });

                // Update statistics
                updateStatistics(doc);

            } catch (error) {
                console.error('Error updating display data:', error);
            } finally {
                isUpdating = false;
            }
        }

        // Update statistics section
        function updateStatistics(doc) {
            // Try to extract stats from the HTML comment
            const html = doc.body.innerHTML;
            const statsMatch = html.match(/<!--STATS-->(.*?)<\/div>\s*<div class="stat-value">/s);

            if (statsMatch) {
                const statsHtml = statsMatch[1];
                const statValues = statsHtml.match(/<div class="stat-value">(\d+)<\/div>/g);

                if (statValues) {
                    const currentStats = document.querySelectorAll('.stat-value');
                    statValues.forEach((statHtml, index) => {
                        const match = statHtml.match(/(\d+)/);
                        if (match && currentStats[index]) {
                            const newValue = parseInt(match[1]);
                            const currentValue = parseInt(currentStats[index].textContent);

                            if (newValue !== currentValue) {
                                animateCounter(currentStats[index], currentValue, newValue);
                            }
                        }
                    });
                }
            } else {
                // Fallback: parse from document
                const currentStats = document.querySelectorAll('.stat-value');
                const newStats = doc.querySelectorAll('.stat-value');

                currentStats.forEach((currentStat, index) => {
                    if (newStats[index]) {
                        const newValue = parseInt(newStats[index].textContent);
                        const currentValue = parseInt(currentStat.textContent);

                        if (newValue !== currentValue) {
                            animateCounter(currentStat, currentValue, newValue);
                        }
                    }
                });
            }
        }

        // Animate counter changes
        function animateCounter(element, from, to) {
            const duration = 1000;
            const start = Date.now();

            function update() {
                const now = Date.now();
                const progress = Math.min((now - start) / duration, 1);

                const current = Math.floor(from + (to - from) * progress);
                element.textContent = current;

                if (progress < 1) {
                    requestAnimationFrame(update);
                }
            }

            requestAnimationFrame(update);
        }

        // Play sound for queue changes
        function playQueueChangeSound() {
            if ('speechSynthesis' in window) {
                // Create a subtle beep sound using Web Audio API if available
                try {
                    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                    const oscillator = audioContext.createOscillator();
                    const gainNode = audioContext.createGain();

                    oscillator.connect(gainNode);
                    gainNode.connect(audioContext.destination);

                    oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                    oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);

                    gainNode.gain.setValueAtTime(0.1, audioContext.currentTime);
                    gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.3);

                    oscillator.start(audioContext.currentTime);
                    oscillator.stop(audioContext.currentTime + 0.3);
                } catch (e) {
                    // Fallback: no sound
                    console.log('Audio not available');
                }
            }
        }

        // Create visual effect for queue changes
        function createQueueChangeEffect(card) {
            // Create confetti effect
            for (let i = 0; i < 20; i++) {
                const confetti = document.createElement('div');
                confetti.className = 'queue-confetti';
                confetti.style.left = (Math.random() * 100) + '%';
                confetti.style.backgroundColor = ['#ff6b6b', '#4ecdc4', '#45b7d1', '#f9ca24'][Math.floor(Math.random() * 4)];
                confetti.style.animationDelay = (Math.random() * 0.5) + 's';

                card.appendChild(confetti);

                setTimeout(() => {
                    if (confetti.parentNode) {
                        confetti.remove();
                    }
                }, 2000);
            }

            // Add flash effect
            card.style.animation = 'none';
            setTimeout(() => {
                card.style.animation = 'cardFlash 0.6s ease-out';
            }, 10);
        }

        // Auto update every 3 seconds (more frequent for better sync)
        setInterval(updateDisplayData, 3000);

        // Manual refresh fallback every 30 seconds
        setTimeout(() => {
            location.reload();
        }, 30000);

        // Auto refresh every 10 seconds
        setInterval(() => {
            location.reload();
        }, 10000);

        // Sound notification for called queues
        function showSoundNotification() {
            const notification = document.getElementById('sound-notification');
            notification.style.display = 'block';
            setTimeout(() => {
                notification.style.display = 'none';
            }, 3000);
        }

        // Check for new called queues (you can enhance this with AJAX)
        let lastCalledCount = <?php echo array_sum(array_map(function($l) use ($dipanggil) { return isset($dipanggil[$l['id_loket']]) ? 1 : 0; }, $loket_list)); ?>;

        // Add entrance animation
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.display-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = (index * 0.2) + 's';
            });

            // Animate counters
            animateCounters();

            // Create initial confetti effect for active cards
            setTimeout(() => {
                document.querySelectorAll('.display-card.active').forEach(card => {
                    createQueueChangeEffect(card);
                });
            }, 1000);
        });

        // Animate counter numbers
        function animateCounters() {
            const counters = document.querySelectorAll('.stat-value');
            counters.forEach(counter => {
                const target = parseInt(counter.textContent);
                animateCounter(counter, 0, target);
            });
        }

        // Create confetti effect for called queues
        // Add visual effects for called numbers
        document.querySelectorAll('.queue-number').forEach(number => {
            if (number.textContent.trim() !== 'Tidak ada antrian') {
                number.addEventListener('animationiteration', () => {
                    number.style.animation = 'none';
                    setTimeout(() => {
                        number.style.animation = 'numberPulse 2s ease-in-out infinite';
                    }, 100);
                });
            }
        });
    </script>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-tv"></i> Display Antrian</h1>
            <p>Sistem Informasi Antrian Real-Time</p>
            <div class="current-time" id="current-time">
                <i class="fas fa-clock"></i> <?php echo date('l, d F Y - H:i:s'); ?>
            </div>
        </div>

        <?php if ($id_loket): ?>
            <div class="info-bar">
                Menampilkan antrian untuk: <strong><?php 
                    foreach ($loket_list as $l) {
                        if ($l['id_loket'] == $id_loket) {
                            echo htmlspecialchars($l['nama_loket']);
                        }
                    }
                ?></strong> | <a href="index.php" style="color: white; text-decoration: underline;">Tampilkan Semua</a>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="stats-bar">
            <div class="stat-card">
                <div class="stat-label">Total Antrian</div>
                <div class="stat-value"><?php echo $stats['total'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Selesai Dilayani</div>
                <div class="stat-value"><?php echo $stats['selesai'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Menunggu</div>
                <div class="stat-value"><?php echo $stats['menunggu'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Sedang Dilayani</div>
                <div class="stat-value"><?php echo $stats['dipanggil'] ?? 0; ?></div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="content">
            <!-- Currently Called Numbers -->
            <div class="currently-called">
                <h2 class="section-title">Sedang Dipanggil</h2>
                <div class="call-grid">
                    <?php 
                    $has_called = false;
                    if ($id_loket) {
                        if (isset($dipanggil[$id_loket])) {
                            $has_called = true;
                            $item = $dipanggil[$id_loket];
                    ?>
                        <div class="call-item">
                            <div class="call-loket"><?php echo htmlspecialchars($item['kode_loket']); ?></div>
                            <div class="call-number"><?php echo htmlspecialchars($item['nomor_antrian']); ?></div>
                        </div>
                    <?php
                        }
                    } else {
                        foreach ($loket_list as $loket) {
                            if (isset($dipanggil[$loket['id_loket']])) {
                                $has_called = true;
                                $item = $dipanggil[$loket['id_loket']];
                    ?>
                        <div class="call-item">
                            <div class="call-loket"><?php echo htmlspecialchars($item['kode_loket']); ?></div>
                            <div class="call-number"><?php echo htmlspecialchars($item['nomor_antrian']); ?></div>
                        </div>
                    <?php
                            }
                        }
                    }
                    
                    if (!$has_called) {
                    ?>
                        <div class="no-data">Belum ada nomor yang dipanggil</div>
                    <?php } ?>
                </div>
            </div>

            <!-- Filter Sidebar -->
            <div class="filter-section">
                <div class="filter-title"><i class="fas fa-filter"></i> Filter Loket</div>
                <div class="loket-buttons">
                    <a href="index.php" class="loket-btn <?php echo !$id_loket ? 'active' : ''; ?>"
                       title="Tampilkan semua loket">
                        <i class="fas fa-th-large"></i> Semua Loket
                    </a>
                    <?php foreach ($loket_list as $loket):
                        // Tentukan icon berdasarkan jenis loket
                        $icon = 'fas fa-map-marker-alt';
                        if (stripos($loket['nama_loket'], 'Pendaftaran') !== false) {
                            $icon = 'fas fa-user-plus';
                        } elseif (stripos($loket['nama_loket'], 'Pembayaran') !== false) {
                            $icon = 'fas fa-credit-card';
                        } elseif (stripos($loket['nama_loket'], 'Resep') !== false) {
                            $icon = 'fas fa-pills';
                        }
                    ?>
                        <a href="?loket=<?php echo $loket['id_loket']; ?>"
                           class="loket-btn <?php echo $id_loket == $loket['id_loket'] ? 'active' : ''; ?>"
                           title="<?php echo htmlspecialchars($loket['nama_loket']); ?>">
                            <i class="<?php echo $icon; ?>"></i> <?php echo htmlspecialchars($loket['nama_loket']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Queue List -->
        <div class="queue-list">
            <div class="scroll-indicator">
                <div class="progress"></div>
            </div>
            <button class="auto-scroll-btn" title="Auto Scroll">
                <i class="fas fa-arrow-down"></i>
            </button>
            <h2 class="section-title">Daftar Antrian</h2>
            
            <?php if (count($antrian_list) > 0): ?>
                <?php foreach ($antrian_list as $index => $antrian): ?>
                    <div class="queue-item <?php echo htmlspecialchars($antrian['status']); ?>">
                        <div class="queue-number"><?php echo htmlspecialchars($antrian['nomor_antrian']); ?></div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($antrian['nama_loket']); ?></div>
                            <div style="font-size: 0.85em; color: #999;">Ambil: <?php echo date('H:i', strtotime($antrian['waktu_ambil'])); ?></div>
                        </div>
                        <span class="queue-status status-<?php echo htmlspecialchars($antrian['status']); ?>">
                            <?php 
                            $status_text = [
                                'menunggu' => 'Menunggu',
                                'dipanggil' => 'Dipanggil',
                                'selesai' => 'Selesai',
                                'lewati' => 'Lewati'
                            ];
                            echo $status_text[$antrian['status']];
                            ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-data">Tidak ada antrian untuk ditampilkan</div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Update clock
        function updateClock() {
            const now = new Date();
            const hours = String(now.getHours()).padStart(2, '0');
            const minutes = String(now.getMinutes()).padStart(2, '0');
            const seconds = String(now.getSeconds()).padStart(2, '0');
            document.getElementById('clock').textContent = `${hours}:${minutes}:${seconds}`;
        }

        // Initial update
        updateClock();
        setInterval(updateClock, 1000);

        // Play notification sound for called numbers
        function playNotificationSound() {
            // Create audio context for notification sound
            try {
                const audioContext = new (window.AudioContext || window.webkitAudioContext)();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();

                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);

                oscillator.frequency.setValueAtTime(800, audioContext.currentTime);
                oscillator.frequency.setValueAtTime(600, audioContext.currentTime + 0.1);
                oscillator.frequency.setValueAtTime(800, audioContext.currentTime + 0.2);

                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.5);

                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.5);
            } catch (e) {
                // Fallback: try to play a simple beep
                console.log('Audio notification played');
            }

            // Add Indonesian voice announcement
            speakIndonesianAnnouncement();
        }

        // Enhanced voice announcement with better debugging and fallbacks
        function speakEnglishAnnouncement(testText = null) {
            console.log('🔊 speakEnglishAnnouncement called with testText:', testText);

            // Check if voice is enabled
            if (!displayVoiceEnabled && !testText) {
                console.log('❌ Display voice disabled');
                return;
            }

            // Check Web Speech API support
            if (!('speechSynthesis' in window)) {
                console.error('❌ Web Speech API not supported in this browser');
                alert('Your browser does not support text-to-speech feature. Please use the latest Chrome, Firefox, or Edge.');
                return;
            }

            if (testText) {
                // Test announcement
                speakText(testText, 'en-US');
                return;
            }

            // Get current called queue from display
            const activeCards = document.querySelectorAll('.display-card.active');
            console.log('📋 Found active cards:', activeCards.length);

            if (activeCards.length === 0) {
                console.log('⚠️ No active cards found for voice announcement');
                return;
            }

            activeCards.forEach((card, index) => {
                setTimeout(() => {
                    const loketElement = card.querySelector('.loket-name');
                    const numberElement = card.querySelector('.queue-number');

                    if (loketElement && numberElement) {
                        const loket = loketElement.textContent.trim();
                        const number = numberElement.textContent.trim();

                        // Create English announcement
                        const announcement = `Queue number ${number}, please proceed to counter ${loket}`;
                        console.log(`🔊 Announcing in ${2.5 * index}s: ${announcement}`);

                        speakText(announcement, 'en-US');
                    } else {
                        console.error('❌ Could not find loket or number elements in active card');
                    }
                }, index * 2500);
            });
        }

        function speakText(text, language = 'en-US') {
            console.log('🔊 speakText called with:', text, 'Language:', language);

            try {
                // Cancel any ongoing speech
                speechSynthesis.cancel();
                console.log('🛑 Cancelled any ongoing speech');

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = language;
                utterance.rate = displayVoiceRate;
                utterance.pitch = 1.1;
                utterance.volume = displayVoiceVolume;

                console.log('⚙️ Speech settings:', {
                    lang: utterance.lang,
                    rate: utterance.rate,
                    pitch: utterance.pitch,
                    volume: utterance.volume
                });

                // Get available voices
                const voices = speechSynthesis.getVoices();
                console.log('🎤 Available voices:', voices.length);

                let selectedVoice = null;

                // Try to find voice for the specified language
                if (language === 'en-US') {
                    // English voices
                    selectedVoice = voices.find(voice =>
                        voice.lang === 'en-US' ||
                        voice.lang === 'en-GB' ||
                        voice.name.toLowerCase().includes('english') ||
                        voice.name.toLowerCase().includes('female') && voice.lang.startsWith('en')
                    );

                    if (!selectedVoice) {
                        selectedVoice = voices.find(voice => voice.lang.startsWith('en'));
                    }
                } else {
                    // Indonesian voices (fallback)
                    selectedVoice = voices.find(voice =>
                        voice.lang === 'id-ID' ||
                        voice.lang === 'id' ||
                        voice.name.toLowerCase().includes('indonesia') ||
                        voice.name.toLowerCase().includes('bahasa indonesia')
                    );

                    if (!selectedVoice) {
                        selectedVoice = voices.find(voice =>
                            voice.lang.startsWith('id') ||
                            voice.lang.includes('Indonesia') ||
                            voice.lang.includes('Indonesian')
                        );
                    }
                }

                if (selectedVoice) {
                    utterance.voice = selectedVoice;
                    console.log('✅ Using voice:', selectedVoice.name, 'Language:', selectedVoice.lang);
                } else {
                    console.log('⚠️ Using default voice');
                }

                // Add event listeners
                utterance.onstart = () => {
                    console.log('▶️ Speech started');
                    showVoiceIndicator(text);
                };
                utterance.onend = () => {
                    console.log('⏹️ Speech ended');
                };
                utterance.onerror = (e) => {
                    console.error('❌ Speech error:', e);
                    // Try with default settings if error occurs
                    if (e.error !== 'not-allowed') {
                        console.log('🔄 Retrying with default settings...');
                        utterance.lang = 'en-US';
                        utterance.rate = 1;
                        utterance.pitch = 1;
                        utterance.volume = 0.8;
                        speechSynthesis.speak(utterance);
                    }
                };

                // Add visual feedback
                showVoiceIndicator(text);

                // Speak!
                speechSynthesis.speak(utterance);
                console.log('🔊 Speech synthesis initiated');

            } catch (error) {
                console.error('💥 Error in speakText:', error);
                alert('An error occurred while playing sound. Please refresh the page and try again.');
            }
        }

        // Show voice indicator during announcement
        function showVoiceIndicator(text) {
            // Remove existing indicator
            const existing = document.querySelector('.voice-indicator-display');
            if (existing) existing.remove();

            // Create new indicator
            const indicator = document.createElement('div');
            indicator.className = 'voice-indicator-display';
            indicator.innerHTML = `
                <div class="voice-icon-display">
                    <i class="fas fa-volume-up"></i>
                </div>
                <div class="voice-text-display">${text}</div>
            `;

            document.body.appendChild(indicator);

            // Auto remove after speech ends (assume 5 seconds max)
            setTimeout(() => {
                if (indicator.parentNode) {
                    indicator.remove();
                }
            }, 5000);
        }

        // Add entrance animation for called numbers
        function animateCalledNumbers() {
            const calledItems = document.querySelectorAll('.call-item');
            calledItems.forEach((item, index) => {
                item.style.animationDelay = `${index * 0.2}s`;
                item.classList.add('animate-in');
            });
        }

        // Check for new called numbers and play sound
        let lastCalledCount = 0;
        function checkForNewCalls() {
            const currentCalledCount = document.querySelectorAll('.call-item').length;
            if (currentCalledCount > lastCalledCount) {
                playNotificationSound();
                // Flash the screen briefly
                document.body.style.background = 'linear-gradient(135deg, #ff6b6b 0%, #ee5a24 25%, #f093fb 50%, #4facfe 75%, #00f2fe 100%)';
                setTimeout(() => {
                    document.body.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 75%, #00f2fe 100%)';
                }, 500);
            }
            lastCalledCount = currentCalledCount;
        }

        // Initialize animations
        document.addEventListener('DOMContentLoaded', () => {
            // Check for user interaction requirement (some browsers need this)
            let userInteracted = false;
            const enableVoiceOnInteraction = () => {
                if (!userInteracted) {
                    userInteracted = true;
                    console.log('ðŸ‘† User interaction detected, voice system ready');
                    // Try to load voices after user interaction
                    if ('speechSynthesis' in window) {
                        speechSynthesis.getVoices();
                    }
                }
            };

            // Add listeners for user interaction
            document.addEventListener('click', enableVoiceOnInteraction, { once: true });
            document.addEventListener('keydown', enableVoiceOnInteraction, { once: true });
            document.addEventListener('touchstart', enableVoiceOnInteraction, { once: true });

            // Initialize Web Speech API voices
            if ('speechSynthesis' in window) {
                // Load voices (sometimes loaded asynchronously)
                let voices = [];
                function loadVoices() {
                    voices = speechSynthesis.getVoices();
                    console.log('Display page: Voices loaded:', voices.length);
                    // Log available Indonesian voices
                    const indonesianVoices = voices.filter(voice =>
                        voice.lang.startsWith('id') || voice.lang.includes('Indonesia')
                    );
                    console.log('Available Indonesian voices:', indonesianVoices.length);
                    indonesianVoices.forEach(voice => console.log('Indonesian voice:', voice.name, voice.lang));
                }

                loadVoices();
                if (speechSynthesis.onvoiceschanged !== undefined) {
                    speechSynthesis.onvoiceschanged = loadVoices;
                }
            } else {
                console.warn('Web Speech API not supported in this browser');
                alert('Browser Anda tidak mendukung fitur text-to-speech. Silakan gunakan Chrome, Firefox, atau Edge terbaru untuk fitur suara.');
            }

            animateCalledNumbers();
            checkForNewCalls();
            createDisplayVoiceControls();
            updateVoiceStatusIndicator();
        });

        // Enhanced scrolling functionality
        function initializeScrollFeatures() {
            const queueList = document.querySelector('.queue-list');
            const scrollIndicator = document.querySelector('.scroll-indicator');
            const progressBar = document.querySelector('.progress');
            const autoScrollBtn = document.querySelector('.auto-scroll-btn');

            if (!queueList || !scrollIndicator || !progressBar || !autoScrollBtn) return;

            // Update scroll indicator
            function updateScrollIndicator() {
                const scrollTop = queueList.scrollTop;
                const scrollHeight = queueList.scrollHeight - queueList.clientHeight;
                const scrollPercent = (scrollTop / scrollHeight) * 100;

                progressBar.style.width = `${scrollPercent}%`;

                // Show/hide scroll indicator based on scroll position
                if (scrollTop > 50) {
                    scrollIndicator.classList.add('active');
                    autoScrollBtn.classList.add('active');
                } else {
                    scrollIndicator.classList.remove('active');
                    autoScrollBtn.classList.remove('active');
                }
            }

            // Auto-scroll functionality
            let autoScrollInterval = null;
            function startAutoScroll() {
                if (autoScrollInterval) return;

                autoScrollBtn.classList.add('spinning');
                autoScrollInterval = setInterval(() => {
                    const scrollTop = queueList.scrollTop;
                    const scrollHeight = queueList.scrollHeight - queueList.clientHeight;

                    if (scrollTop >= scrollHeight) {
                        // Reached bottom, scroll back to top
                        queueList.scrollTo({ top: 0, behavior: 'smooth' });
                    } else {
                        // Scroll down
                        queueList.scrollBy({ top: 2, behavior: 'smooth' });
                    }
                }, 50);
            }

            function stopAutoScroll() {
                if (autoScrollInterval) {
                    clearInterval(autoScrollInterval);
                    autoScrollInterval = null;
                    autoScrollBtn.classList.remove('spinning');
                }
            }

            // Event listeners
            queueList.addEventListener('scroll', updateScrollIndicator);

            autoScrollBtn.addEventListener('click', () => {
                if (autoScrollInterval) {
                    stopAutoScroll();
                } else {
                    startAutoScroll();
                }
            });

            // Stop auto-scroll on manual scroll
            queueList.addEventListener('wheel', stopAutoScroll);
            queueList.addEventListener('touchstart', stopAutoScroll);

            // Keyboard navigation
            document.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowDown' && e.ctrlKey) {
                    e.preventDefault();
                    queueList.scrollBy({ top: 100, behavior: 'smooth' });
                } else if (e.key === 'ArrowUp' && e.ctrlKey) {
                    e.preventDefault();
                    queueList.scrollBy({ top: -100, behavior: 'smooth' });
                } else if (e.key === 'Home' && e.ctrlKey) {
                    e.preventDefault();
                    queueList.scrollTo({ top: 0, behavior: 'smooth' });
                } else if (e.key === 'End' && e.ctrlKey) {
                    e.preventDefault();
                    queueList.scrollTo({ top: queueList.scrollHeight, behavior: 'smooth' });
                }
            });

            // Auto-scroll to new items
            function scrollToNewItem() {
                const calledItems = document.querySelectorAll('.queue-item.dipanggil');
                if (calledItems.length > 0) {
                    const lastCalledItem = calledItems[calledItems.length - 1];
                    lastCalledItem.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            }

            // Call scroll to new item after animations
            setTimeout(scrollToNewItem, 1000);

            // Initial update
            updateScrollIndicator();
        }

        // Auto refresh every 3 seconds with smooth transition
        // Voice settings for display page
        let displayVoiceEnabled = localStorage.getItem('displayVoiceEnabled') !== 'false'; // Default true
        let displayVoiceVolume = parseFloat(localStorage.getItem('displayVoiceVolume')) || 0.9;
        let displayVoiceRate = parseFloat(localStorage.getItem('displayVoiceRate')) || 0.75;

        // Create voice controls panel for display page with troubleshooting
        function createDisplayVoiceControls() {
            const controls = document.createElement('div');
            controls.className = 'display-voice-controls';
            controls.innerHTML = `
                <div class="voice-control-header">
                    <i class="fas fa-volume-up"></i>
                    <span>Pengaturan Suara Display</span>
                    <button class="voice-toggle-btn" onclick="toggleVoiceControls()">
                        <i class="fas fa-chevron-down"></i>
                    </button>
                </div>
                <div class="voice-control-body">
                    <div class="control-item">
                        <label>
                            <input type="checkbox" id="display-voice-toggle" ${displayVoiceEnabled ? 'checked' : ''}>
                            Aktifkan Pengumuman Suara
                        </label>
                    </div>
                    <div class="control-item">
                        <label>Volume: <span id="display-volume-value">${Math.round(displayVoiceVolume * 100)}%</span></label>
                        <input type="range" id="display-volume-slider" min="0" max="1" step="0.1" value="${displayVoiceVolume}">
                    </div>
                    <div class="control-item">
                        <label>Kecepatan: <span id="display-rate-value">${displayVoiceRate.toFixed(1)}x</span></label>
                        <input type="range" id="display-rate-slider" min="0.5" max="1.5" step="0.1" value="${displayVoiceRate}">
                    </div>
                    <div class="control-item">
                        <button id="display-test-voice" class="btn btn-secondary">
                            <i class="fas fa-play"></i> Test Voice (English)
                        </button>
                    </div>
                    <div class="control-item">
                        <button id="display-troubleshoot-voice" class="btn btn-warning">
                            <i class="fas fa-wrench"></i> Perbaiki Suara
                        </button>
                    </div>
                    <div class="control-item">
                        <div id="voice-status-info" class="voice-status-info">
                            <i class="fas fa-info-circle"></i>
                            Status: <span id="voice-status-text">Memeriksa...</span>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(controls);

            // Add event listeners
            document.getElementById('display-voice-toggle').addEventListener('change', function() {
                displayVoiceEnabled = this.checked;
                localStorage.setItem('displayVoiceEnabled', displayVoiceEnabled);
                updateVoiceStatusIndicator();
                updateVoiceStatusText();
            });

            document.getElementById('display-volume-slider').addEventListener('input', function() {
                displayVoiceVolume = parseFloat(this.value);
                document.getElementById('display-volume-value').textContent = Math.round(displayVoiceVolume * 100) + '%';
                localStorage.setItem('displayVoiceVolume', displayVoiceVolume);
            });

            document.getElementById('display-rate-slider').addEventListener('input', function() {
                displayVoiceRate = parseFloat(this.value);
                document.getElementById('display-rate-value').textContent = displayVoiceRate.toFixed(1) + 'x';
                localStorage.setItem('displayVoiceRate', displayVoiceRate);
            });

            document.getElementById('display-test-voice').addEventListener('click', function() {
                console.log('🧪 Testing voice...');
                speakEnglishAnnouncement('Voice test: Queue number A001, please proceed to counter 1');
            });

            document.getElementById('display-troubleshoot-voice').addEventListener('click', function() {
                troubleshootVoice();
            });

            // Update status initially
            setTimeout(updateVoiceStatusText, 1000);
        }

        // Voice troubleshooting function
        function troubleshootVoice() {
            console.log('ðŸ”§ Starting voice troubleshooting...');

            let issues = [];
            let solutions = [];

            // Check Web Speech API support
            if (!('speechSynthesis' in window)) {
                issues.push('Browser tidak mendukung Web Speech API');
                solutions.push('Gunakan browser modern seperti Chrome, Firefox, atau Edge versi terbaru');
            } else {
                console.log('âœ… Web Speech API supported');
            }

            // Check voices availability
            const voices = speechSynthesis.getVoices();
            console.log('ðŸŽ­ Available voices:', voices.length);

            if (voices.length === 0) {
                issues.push('Tidak ada voice yang tersedia');
                solutions.push('Refresh halaman atau restart browser');
            }

            // Check Indonesian voices
            const indonesianVoices = voices.filter(voice =>
                voice.lang.startsWith('id') || voice.lang.includes('Indonesia')
            );

            if (indonesianVoices.length === 0) {
                issues.push('Tidak ada voice bahasa Indonesia');
                solutions.push('Voice Indonesia mungkin tidak terinstall. Sistem akan menggunakan fallback English');
            } else {
                console.log('âœ… Indonesian voices available:', indonesianVoices.length);
            }

            // Check if voice is enabled
            if (!displayVoiceEnabled) {
                issues.push('Voice dinonaktifkan');
                solutions.push('Aktifkan toggle "Aktifkan Pengumuman Suara"');
            }

            // Check volume
            if (displayVoiceVolume === 0) {
                issues.push('Volume suara 0%');
                solutions.push('Tingkatkan volume menggunakan slider');
            }

            // Show results
            if (issues.length === 0) {
                alert('âœ… Tidak ada masalah ditemukan! Voice system seharusnya berfungsi.\n\nJika masih tidak ada suara:\nâ€¢ Pastikan volume browser/sistem tidak mute\nâ€¢ Coba refresh halaman\nâ€¢ Pastikan tidak ada aplikasi lain yang menggunakan audio\nâ€¢ Klik dimana saja di halaman untuk mengaktifkan voice');
            } else {
                let message = 'âš ï¸ Masalah ditemukan:\n\n';
                issues.forEach((issue, index) => {
                    message += `${index + 1}. ${issue}\n`;
                    message += `   Solusi: ${solutions[index]}\n\n`;
                });

                // Force enable voice if disabled
                if (!displayVoiceEnabled) {
                    displayVoiceEnabled = true;
                    localStorage.setItem('displayVoiceEnabled', true);
                    document.getElementById('display-voice-toggle').checked = true;
                    updateVoiceStatusIndicator();
                    message += 'âœ… Voice telah diaktifkan secara otomatis\n';
                }

                alert(message);
            }

            // Force test voice
            console.log('ðŸ§ª Force testing voice...');
            setTimeout(() => {
                speakIndonesianAnnouncement('Test troubleshooting: Sistem voice aktif dan siap digunakan');
            }, 1000);
        }

        // Update voice status text
        function updateVoiceStatusText() {
            const statusElement = document.getElementById('voice-status-text');
            if (!statusElement) return;

            if (!('speechSynthesis' in window)) {
                statusElement.textContent = 'Tidak didukung';
                statusElement.style.color = '#e74c3c';
                return;
            }

            const voices = speechSynthesis.getVoices();
            const indonesianVoices = voices.filter(voice =>
                voice.lang.startsWith('id') || voice.lang.includes('Indonesia')
            );

            if (!displayVoiceEnabled) {
                statusElement.textContent = 'Dinonaktifkan';
                statusElement.style.color = '#f39c12';
            } else if (indonesianVoices.length > 0) {
                statusElement.textContent = 'Siap (Indonesia)';
                statusElement.style.color = '#27ae60';
            } else if (voices.length > 0) {
                statusElement.textContent = 'Siap (English)';
                statusElement.style.color = '#3498db';
            } else {
                statusElement.textContent = 'Memuat...';
                statusElement.style.color = '#95a5a6';
            }
        }

        // Toggle voice controls visibility
        function toggleVoiceControls() {
            const body = document.querySelector('.display-voice-controls .voice-control-body');
            const icon = document.querySelector('.voice-toggle-btn i');

            if (body.style.display === 'none') {
                body.style.display = 'block';
                icon.className = 'fas fa-chevron-down';
            } else {
                body.style.display = 'none';
                icon.className = 'fas fa-chevron-up';
            }
        }

        // Update voice status indicator
        function updateVoiceStatusIndicator() {
            const indicator = document.querySelector('.voice-status-display');
            if (indicator) {
                if (displayVoiceEnabled) {
                    indicator.classList.remove('disabled');
                } else {
                    indicator.classList.add('disabled');
                }
            }
        }

        // Modify speakIndonesianAnnouncement to use display settings
        function speakIndonesianAnnouncement(testText = null) {
            if (!displayVoiceEnabled && !testText) {
                console.log('Display voice disabled');
                return;
            }

            let announcementText = testText;
            if (!testText) {
                const calledItems = document.querySelectorAll('.call-item');
                if (calledItems.length === 0) return;

                calledItems.forEach((item, index) => {
                    setTimeout(() => {
                        const loketElement = item.querySelector('.call-loket');
                        const numberElement = item.querySelector('.call-number');

                        if (loketElement && numberElement) {
                            const loket = loketElement.textContent.trim();
                            const number = numberElement.textContent.trim();
                            announcementText = `Nomor antrian ${number}, silakan menuju ke loket ${loket}`;

                            speakText(announcementText);
                        }
                    }, index * 2500);
                });
            } else {
                speakText(announcementText);
            }
        }

        function speakText(text) {
            if ('speechSynthesis' in window) {
                speechSynthesis.cancel();

                const utterance = new SpeechSynthesisUtterance(text);
                utterance.lang = 'id-ID';
                utterance.rate = displayVoiceRate;
                utterance.pitch = 1.1;
                utterance.volume = displayVoiceVolume;

                // Voice selection logic (same as before)
                const voices = speechSynthesis.getVoices();
                let selectedVoice = voices.find(voice =>
                    voice.lang === 'id-ID' || voice.lang === 'id' ||
                    voice.name.toLowerCase().includes('indonesia')
                );

                if (!selectedVoice) {
                    selectedVoice = voices.find(voice =>
                        voice.lang.startsWith('id') || voice.lang.includes('Indonesia')
                    );
                }

                if (!selectedVoice) {
                    selectedVoice = voices.find(voice =>
                        voice.lang.startsWith('en') && voice.name.toLowerCase().includes('female')
                    );
                    if (selectedVoice) {
                        utterance.lang = 'en-US';
                        utterance.text = text.replace('Nomor antrian', 'Queue number').replace('silakan menuju ke loket', 'please proceed to counter');
                    }
                }

                if (selectedVoice) {
                    utterance.voice = selectedVoice;
                }

                utterance.onstart = () => console.log('Display voice started:', text);
                utterance.onend = () => console.log('Display voice ended:', text);
                utterance.onerror = (e) => console.error('Display voice error:', e);

                showVoiceIndicator(text);
                speechSynthesis.speak(utterance);
            }
        }

        // Initialize voice controls
        document.addEventListener('DOMContentLoaded', () => {
            // ... existing code ...
            createDisplayVoiceControls();
            updateVoiceStatusIndicator();
        });

        let refreshCount = 0;
        setInterval(() => {
            // Add fade out effect before refresh
            document.body.style.opacity = '0.7';
            setTimeout(() => {
                location.reload();
            }, 200);
        }, 3000);

        // Initialize scroll features
        document.addEventListener('DOMContentLoaded', initializeScrollFeatures);
    </script>
</body>
</html>
