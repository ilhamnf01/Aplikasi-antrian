<?php
require_once '../config/koneksi.php';
require_once '../config/functions.php';

session_start();

$nomor_antrian = null;
$error = null;
$success = false;
$selected_loket = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['id_loket'])) {
    try {
        $id_loket = (int)$_POST['id_loket'];
        $nomor_antrian = ambilNomorAntrian($id_loket);
        $success = true;
        
        // Ambil info loket
        $loket_result = query("SELECT * FROM loket WHERE id_loket = $id_loket");
        $selected_loket = fetch($loket_result);
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get semua loket
$loket_list = getAllLoket();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambil Nomor Antrian - <?php echo APP_NAME; ?></title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            overflow-x: hidden;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        .container {
            width: 100%;
            max-width: 1000px;
            position: relative;
            z-index: 10;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
            animation: slideDown 0.8s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            text-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            font-weight: 700;
            letter-spacing: 1px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.95;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        /* Success Message */
        .success-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 50px 40px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.5);
            animation: scaleUp 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
            margin-bottom: 30px;
        }

        @keyframes scaleUp {
            from {
                opacity: 0;
                transform: scale(0.85);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        .success-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: bounceIn 0.8s ease-out;
        }

        @keyframes bounceIn {
            0% {
                transform: scale(0);
            }
            50% {
                transform: scale(1.1);
            }
            100% {
                transform: scale(1);
            }
        }

        .success-icon svg {
            width: 50px;
            height: 50px;
            stroke: white;
            stroke-width: 2;
            fill: none;
            animation: checkmark 0.6s ease-out 0.3s both;
        }

        @keyframes checkmark {
            0% {
                stroke-dasharray: 50;
                stroke-dashoffset: 50;
                opacity: 0;
            }
            100% {
                stroke-dasharray: 50;
                stroke-dashoffset: 0;
                opacity: 1;
            }
        }

        .success-text h2 {
            color: #333;
            font-size: 1.8em;
            margin-bottom: 10px;
        }

        .success-text p {
            color: #666;
            font-size: 1em;
            margin-bottom: 25px;
        }

        .nomor-display {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
            padding: 30px;
            border-radius: 20px;
            margin: 25px 0;
            text-align: center;
            box-shadow: 0 15px 40px rgba(245, 87, 108, 0.4);
            position: relative;
            overflow: hidden;
            animation: slideInUp 0.8s ease-out 0.2s both, glow 2s infinite alternate;
        }

        .nomor-display::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255,255,255,0.1), transparent);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        @keyframes glow {
            0% { box-shadow: 0 15px 40px rgba(245, 87, 108, 0.4); }
            100% { box-shadow: 0 15px 40px rgba(245, 87, 108, 0.6), 0 0 50px rgba(245, 87, 108, 0.3); }
        }

        .nomor-label {
            font-size: 0.9em;
            color: rgba(255, 255, 255, 0.8);
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: 600;
        }

        .nomor-besar {
            font-size: 5em;
            font-weight: 900;
            letter-spacing: 8px;
            color: white;
            animation: slideInUp 0.8s ease-out 0.2s both, numberPulse 1.5s ease-out 1s both;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
        }

        @keyframes numberPulse {
            0% {
                transform: scale(0.8);
                text-shadow: 0 0 20px rgba(255, 255, 255, 0.5);
            }
            50% {
                transform: scale(1.1);
                text-shadow: 0 0 40px rgba(255, 255, 255, 0.8), 0 0 60px rgba(255, 255, 255, 0.6);
            }
            100% {
                transform: scale(1);
                text-shadow: 0 4px 20px rgba(0, 0, 0, 0.3);
            }
        }

        @keyframes slideInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .loket-info {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.3);
            font-size: 0.95em;
            color: rgba(255, 255, 255, 0.9);
        }

        .waktu-info {
            margin-top: 10px;
            font-size: 0.9em;
            color: rgba(255, 255, 255, 0.8);
        }

        .waktu-info strong {
            color: white;
            font-weight: 600;
        }

        .queue-info {
            margin-top: 20px;
            padding: 20px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
            animation: fadeInUp 0.8s ease-out 0.5s both;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .queue-info h3 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.2em;
            text-align: center;
            font-weight: 600;
        }

        .queue-stats {
            display: flex;
            justify-content: space-around;
            margin-bottom: 15px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .stat-item {
            text-align: center;
            color: #555;
            min-width: 80px;
        }

        .stat-number {
            font-size: 1.8em;
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
            color: #667eea;
        }

        .stat-label {
            font-size: 0.9em;
            color: #666;
            font-weight: 500;
        }

        .progress-container {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #4CAF50, #45a049);
            border-radius: 4px;
            animation: progressFill 2s ease-out;
            width: var(--progress);
        }

        @keyframes progressFill {
            from { width: 0%; }
            to { width: var(--progress); }
        }

        .buttons-container {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
        }

        .btn-secondary {
            background: white;
            color: #667eea;
            border: 2px solid #667eea;
        }

        .btn-secondary:hover {
            background: #667eea;
            color: white;
            transform: translateY(-2px);
        }

        /* Loket Cards - Realistis */
        .loket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin: 40px 0;
            max-width: 1000px;
            margin: 40px auto;
        }

        .loket-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(240, 240, 240, 0.9) 100%);
            backdrop-filter: blur(15px);
            border-radius: 25px;
            padding: 35px 30px;
            text-align: center;
            border: 3px solid transparent;
            cursor: pointer;
            transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            animation: fadeInUp 0.6s ease-out;
            position: relative;
            overflow: hidden;
            min-height: 320px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .loket-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #667eea, #764ba2, #f093fb, #4facfe);
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .loket-card.selected::before {
            opacity: 1;
        }

        .loket-card.inactive {
            opacity: 0.5;
            cursor: not-allowed;
            transform: scale(0.95);
        }

        .loket-card.inactive .select-btn {
            background: #ccc !important;
            cursor: not-allowed;
        }

        .loket-card:hover {
            transform: translateY(-10px) scale(1.02);
            border-color: #667eea;
            box-shadow: 0 25px 50px rgba(102, 126, 234, 0.25);
            background: rgba(255, 255, 255, 1);
        }

        .loket-card.selected {
            border-color: #667eea;
            box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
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

        .loket-card:nth-child(1) { animation-delay: 0.1s; }
        .loket-card:nth-child(2) { animation-delay: 0.2s; }
        .loket-card:nth-child(3) { animation-delay: 0.3s; }
        .loket-card:nth-child(4) { animation-delay: 0.4s; }

        .loket-code {
            font-size: 4em;
            font-weight: 900;
            color: #667eea;
            margin-bottom: 15px;
            text-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
            letter-spacing: 2px;
        }

        .loket-card.selected .loket-code {
            color: #667eea;
            animation: pulse 1s ease-in-out;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }

        .loket-name {
            font-size: 1.4em;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .loket-desc {
            color: #666;
            font-size: 0.95em;
            margin-bottom: 20px;
            line-height: 1.4;
            flex-grow: 1;
        }

        .loket-info {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 15px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .info-label {
            color: #555;
            font-weight: 600;
            font-size: 0.9em;
        }

        .info-value {
            color: #333;
            font-weight: 700;
            font-size: 1em;
        }

        .waiting-count {
            color: #ff6b6b;
            font-size: 1.1em;
        }

        .select-btn {
            width: 100%;
            padding: 15px 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 15px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
            position: relative;
            overflow: hidden;
        }

        .select-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
            transition: left 0.5s;
        }

        .select-btn:hover::before {
            left: 100%;
        }

        .select-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        .select-btn:active {
            transform: translateY(-1px);
        }

        .select-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .loket-name {
            font-size: 1.2em;
            color: #333;
            margin-bottom: 5px;
            font-weight: 600;
        }

        .loket-desc {
            font-size: 0.9em;
            color: #999;
            margin-bottom: 20px;
        }

        .loket-card input[type="radio"]:checked ~ .loket-desc {
            color: rgba(255, 255, 255, 0.9);
        }

        .loket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .loket-status {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8em;
            font-weight: 600;
            padding: 4px 8px;
            border-radius: 12px;
            text-transform: uppercase;
        }

        .loket-status.aktif {
            background: rgba(76, 175, 80, 0.1);
            color: #4CAF50;
        }

        .loket-status.tidak {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: currentColor;
            animation: pulse 2s infinite;
        }

        .loket-info {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 20px;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }

        .info-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
        }

        .info-item:last-child {
            margin-bottom: 0;
        }

        .info-label {
            font-size: 0.9em;
            color: #666;
            font-weight: 500;
        }

        .info-value {
            font-size: 1.1em;
            font-weight: 700;
            color: #333;
        }

        .waiting-count {
            color: #ff6b6b;
        }

        .select-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            font-size: 0.95em;
        }

        .loket-card input[type="radio"]:checked ~ .loket-code,
        .loket-card input[type="radio"]:checked ~ .loket-name,
        .loket-card input[type="radio"]:checked ~ .loket-desc,
        .loket-card input[type="radio"]:checked ~ .select-btn {
            color: white;
        }

        .select-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        /* Form */
        .form-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15);
            border: 1px solid rgba(255, 255, 255, 0.5);
            animation: slideUp 0.8s ease-out;
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-title {
            font-size: 1.8em;
            color: #333;
            margin-bottom: 30px;
            text-align: center;
            font-weight: 600;
        }

        /* Error Message */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            animation: slideDown 0.5s ease-out;
        }

        .alert-error {
            background-color: #fee;
            border: 1px solid #fcc;
            color: #c33;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .submit-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
        }

        .submit-btn:active {
            transform: translateY(-1px);
        }

        /* Back Link */
        .back-link {
            text-align: center;
            margin-top: 30px;
        }

        .back-link a {
            color: white;
            text-decoration: none;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .back-link a:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateX(-5px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header h1 {
                font-size: 1.8em;
            }

            .loket-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 15px;
            }

            .form-container {
                padding: 25px;
            }

            .nomor-besar {
                font-size: 2.5em;
            }

            .success-container {
                padding: 30px 20px;
            }
        }

        /* Queue Information Panel */
        .queue-info-panel {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            border-radius: 25px;
            padding: 0;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.2);
            border: 2px solid rgba(102, 126, 234, 0.2);
            margin-top: 30px;
            animation: slideInFromBottom 0.5s ease-out;
            overflow: hidden;
        }

        @keyframes slideInFromBottom {
            from {
                opacity: 0;
                transform: translateY(50px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .panel-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .panel-header h3 {
            margin: 0;
            font-size: 1.3em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .close-panel {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            font-size: 1.2em;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .close-panel:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: scale(1.1);
        }

        .panel-content {
            padding: 25px;
        }

        .selected-loket-info {
            margin-bottom: 25px;
        }

        .loket-summary {
            display: flex;
            align-items: center;
            gap: 20px;
            background: rgba(102, 126, 234, 0.05);
            padding: 20px;
            border-radius: 15px;
            border: 1px solid rgba(102, 126, 234, 0.1);
        }

        .summary-code {
            font-size: 3em;
            font-weight: 900;
            color: #667eea;
            background: rgba(102, 126, 234, 0.1);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
        }

        .summary-details h4 {
            margin: 0 0 5px 0;
            font-size: 1.4em;
            font-weight: 700;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .summary-details p {
            margin: 0;
            color: #666;
            font-size: 1em;
        }

        .queue-details {
            background: rgba(240, 240, 240, 0.5);
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .detail-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .detail-row:last-child {
            border-bottom: none;
        }

        .detail-label {
            color: #555;
            font-weight: 600;
            font-size: 0.95em;
        }

        .detail-value {
            color: #333;
            font-weight: 700;
            font-size: 1.1em;
        }

        .next-number {
            color: #667eea !important;
            font-size: 1.4em !important;
            font-weight: 900 !important;
            text-shadow: 0 2px 10px rgba(102, 126, 234, 0.3);
        }

        .queue-explanation {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 15px;
            padding: 20px;
            font-size: 0.95em;
            line-height: 1.6;
            margin-bottom: 25px;
            display: flex;
            gap: 15px;
            align-items: flex-start;
        }

        .queue-explanation i {
            color: #f57f17;
            font-size: 1.2em;
            margin-top: 2px;
        }

        .queue-explanation strong {
            color: #f57f17;
        }

        .panel-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
        }

        .btn-confirm {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 15px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(78, 205, 196, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-confirm:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(78, 205, 196, 0.4);
        }

        .btn-cancel {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 15px;
            font-size: 1.1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(108, 117, 125, 0.3);
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(108, 117, 125, 0.4);
        }

        .modal-content {
            background: rgba(255, 255, 255, 0.98);
            backdrop-filter: blur(20px);
            margin: 5% auto;
            padding: 0;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: slideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-50px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .modal-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 20px 20px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header h3 {
            margin: 0;
            font-size: 1.4em;
            font-weight: 600;
        }

        .modal-close {
            font-size: 28px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .modal-close:hover {
            transform: scale(1.2);
        }

        .modal-body {
            padding: 25px;
        }

        .loket-confirm-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding: 20px;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 15px;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }

        .confirm-icon {
            font-size: 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .confirm-details h4 {
            margin: 0 0 5px 0;
            color: #333;
            font-size: 1.2em;
            font-weight: 600;
        }

        .confirm-details p {
            margin: 0;
            color: #666;
            font-size: 0.95em;
        }

        .queue-position-info {
            margin-top: 20px;
        }

        .queue-position-info h4 {
            color: #333;
            margin-bottom: 15px;
            font-size: 1.1em;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .position-details {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .position-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 0;
            border-bottom: 1px solid rgba(102, 126, 234, 0.1);
        }

        .position-item:last-child {
            border-bottom: none;
        }

        .position-label {
            color: #555;
            font-weight: 500;
        }

        .position-value {
            color: #333;
            font-weight: 600;
            font-size: 1.1em;
        }

        .next-number {
            color: #667eea !important;
            font-size: 1.2em !important;
            font-weight: 700 !important;
        }

        .queue-explanation {
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 10px;
            padding: 15px;
            font-size: 0.9em;
            line-height: 1.5;
        }

        .queue-explanation strong {
            color: #f57f17;
        }

        #next-number-highlight {
            color: #667eea;
            font-weight: 700;
        }

        .modal-footer {
            padding: 20px 25px;
            background: #f8f9fa;
            border-radius: 0 0 20px 20px;
            display: flex;
            gap: 15px;
            justify-content: flex-end;
        }

        .modal-footer .btn {
            padding: 12px 24px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .modal-footer .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
        }

        .modal-footer .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .modal-footer .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
        }

        .modal-footer .btn-secondary:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .modal-content {
                margin: 10% auto;
                width: 95%;
            }

            .modal-body {
                padding: 20px;
            }

            .loket-confirm-info {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .modal-footer {
                flex-direction: column;
            }

            .modal-footer .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1>🎫 Ambil Nomor Antrian</h1>
            <p>Pilih loket pelayanan yang Anda tuju</p>
        </div>

        <?php if ($success && $nomor_antrian): ?>
            <!-- Success Message -->
            <div class="success-container">
                <div class="success-icon">
                    <svg viewBox="0 0 24 24">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>
                <div class="success-text">
                    <h2>Nomor Antrian Berhasil Diambil</h2>
                    <p>Silakan menunggu di area yang disediakan</p>
                </div>

                <div class="nomor-display">
                    <div class="nomor-label">Nomor Antrian Anda</div>
                    <div class="nomor-besar"><?php echo htmlspecialchars($nomor_antrian); ?></div>
                    <div class="loket-info">
                        <strong>Loket:</strong> <?php echo htmlspecialchars($selected_loket['nama_loket']); ?>
                    </div>
                    <div class="waktu-info">
                        <strong>Waktu Pengambilan:</strong> <span id="current-time"><?php echo date('d/m/Y H:i:s'); ?></span>
                    </div>
                </div>

                <div class="queue-info">
                    <h3>📊 Informasi Antrian</h3>
                    <div class="queue-stats">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo getTotalAntrianHariIni($selected_loket['id_loket']); ?></span>
                            <span class="stat-label">Total Hari Ini</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo getAntrianMenunggu($selected_loket['id_loket']); ?></span>
                            <span class="stat-label">Menunggu</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo estimasiWaktuTunggu($selected_loket['id_loket']); ?>m</span>
                            <span class="stat-label">Estimasi Tunggu</span>
                        </div>
                    </div>
                    <div class="progress-container">
                        <div class="progress-bar" style="--progress: <?php echo getProgressAntrian($selected_loket['id_loket'], $nomor_antrian); ?>%"></div>
                    </div>
                    <p style="color: rgba(255,255,255,0.8); font-size: 0.9em; margin-top: 10px;">
                        📍 Simpan nomor antrian ini dan tunggu panggilan di area yang disediakan
                    </p>
                </div>

                <div class="buttons-container">
                    <a href="index.php" class="btn btn-primary">
                        <span>📋</span> Ambil Nomor Lagi
                    </a>
                    <a href="../index.html" class="btn btn-secondary">
                        <span>🏠</span> Kembali ke Beranda
                    </a>
                </div>
            </div>

        <?php else: ?>
            <!-- Form Container -->
            <div class="form-container">
                <h2 class="form-title">Pilih Loket Pelayanan</h2>

                <?php if ($error): ?>
                    <div class="alert alert-error">
                        ⚠️ <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <div class="loket-grid">
                    <form method="POST" id="antrianForm" style="display: none;">
                        <input type="hidden" name="id_loket" id="selectedLoket" required>
                    </form>

                    <?php foreach ($loket_list as $loket):
                        $menunggu = getAntrianMenunggu($loket['id_loket']);
                        $total_hari_ini = getTotalAntrianHariIni($loket['id_loket']);
                        $estimasi = estimasiWaktuTunggu($loket['id_loket']);
                        $status = $loket['status'];
                        $next_number = generateNomorAntrianPreview($loket['id_loket']);
                    ?>
                        <div class="loket-card <?php echo $status === 'aktif' ? '' : 'inactive'; ?>"
                             id="loket-card-<?php echo $loket['id_loket']; ?>"
                             onclick="selectLoket(<?php echo $loket['id_loket']; ?>, '<?php echo htmlspecialchars($loket['nama_loket']); ?>', '<?php echo htmlspecialchars($loket['deskripsi']); ?>', <?php echo $menunggu; ?>, <?php echo $estimasi; ?>, '<?php echo $next_number; ?>', <?php echo $status === 'aktif' ? 'true' : 'false'; ?>)">

                            <div class="loket-code"><?php echo htmlspecialchars($loket['kode_loket']); ?></div>
                            <div class="loket-name"><?php echo htmlspecialchars($loket['nama_loket']); ?></div>
                            <div class="loket-desc"><?php echo htmlspecialchars($loket['deskripsi']); ?></div>

                            <div class="loket-info">
                                <div class="info-item">
                                    <span class="info-label">Menunggu:</span>
                                    <span class="info-value waiting-count"><?php echo $menunggu; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Total Hari Ini:</span>
                                    <span class="info-value"><?php echo $total_hari_ini; ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Estimasi:</span>
                                    <span class="info-value"><?php echo $estimasi; ?> menit</span>
                                </div>
                            </div>

                            <button type="button" class="select-btn"
                                    <?php echo $status !== 'aktif' ? 'disabled' : ''; ?>>
                                <?php if ($status === 'aktif'): ?>
                                    <i class="fas fa-ticket-alt"></i> Ambil Antrian
                                <?php else: ?>
                                    <i class="fas fa-times-circle"></i> Tidak Aktif
                                <?php endif; ?>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Queue Information Panel -->
                <div class="queue-info-panel" id="queueInfoPanel" style="display: none;">
                    <div class="panel-header">
                        <h3><i class="fas fa-info-circle"></i> Informasi Antrian</h3>
                        <button type="button" class="close-panel" onclick="closeQueuePanel()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="panel-content">
                        <div class="selected-loket-info">
                            <div class="loket-summary">
                                <div class="summary-code" id="summary-code">A</div>
                                <div class="summary-details">
                                    <h4 id="summary-name">Loket Umum</h4>
                                    <p id="summary-desc">Pelayanan umum</p>
                                </div>
                            </div>
                        </div>

                        <div class="queue-details">
                            <div class="detail-row">
                                <span class="detail-label">Nomor Antrian Anda:</span>
                                <span class="detail-value next-number" id="your-number">A001</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Antrian Menunggu:</span>
                                <span class="detail-value" id="queue-waiting">0</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Estimasi Waktu:</span>
                                <span class="detail-value" id="queue-estimasi">0 menit</span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Posisi Anda:</span>
                                <span class="detail-value" id="your-position">1</span>
                            </div>
                        </div>

                        <div class="queue-explanation">
                            <i class="fas fa-lightbulb"></i>
                            <div>
                                <strong>Informasi:</strong> Simpan nomor antrian ini. Petugas akan memanggil nomor Anda saat giliran tiba.
                                Pastikan Anda berada di area tunggu dan memperhatikan layar pemanggilan.
                            </div>
                        </div>

                        <div class="panel-actions">
                            <button type="button" class="btn-confirm" onclick="confirmQueue()">
                                <i class="fas fa-check"></i> Konfirmasi & Ambil Antrian
                            </button>
                            <button type="button" class="btn-cancel" onclick="closeQueuePanel()">
                                <i class="fas fa-times"></i> Batal
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        <?php endif; ?>

        <!-- Back Link -->
        <div class="back-link">
            <a href="../index.html">← Kembali ke Beranda</a>
        </div>
    </div>

    <script>
        let selectedLoketId = null;
        let selectedLoketData = null;

        function selectLoket(loketId, name, desc, waiting, estimasi, nextNumber, isActive) {
            if (!isActive) return;

            // Remove selected class from all cards
            document.querySelectorAll('.loket-card').forEach(card => {
                card.classList.remove('selected');
            });

            // Add selected class to clicked card
            const card = document.getElementById(`loket-card-${loketId}`);
            card.classList.add('selected');

            // Store selected data
            selectedLoketId = loketId;
            selectedLoketData = {
                id: loketId,
                name: name,
                desc: desc,
                waiting: waiting,
                estimasi: estimasi,
                nextNumber: nextNumber
            };

            // Show queue info panel
            showQueuePanel();
        }

        function showQueuePanel() {
            if (!selectedLoketData) return;

            // Update panel content
            document.getElementById('summary-code').textContent = selectedLoketData.nextNumber.charAt(0);
            document.getElementById('summary-name').textContent = selectedLoketData.name;
            document.getElementById('summary-desc').textContent = selectedLoketData.desc;
            document.getElementById('your-number').textContent = selectedLoketData.nextNumber;
            document.getElementById('queue-waiting').textContent = selectedLoketData.waiting;
            document.getElementById('queue-estimasi').textContent = selectedLoketData.estimasi + ' menit';
            document.getElementById('your-position').textContent = (selectedLoketData.waiting + 1);

            // Show panel with animation
            const panel = document.getElementById('queueInfoPanel');
            panel.style.display = 'block';

            // Scroll to panel
            setTimeout(() => {
                panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 100);
        }

        function closeQueuePanel() {
            const panel = document.getElementById('queueInfoPanel');
            panel.style.display = 'none';

            // Remove selected class from all cards
            document.querySelectorAll('.loket-card').forEach(card => {
                card.classList.remove('selected');
            });

            selectedLoketId = null;
            selectedLoketData = null;
        }

        function confirmQueue() {
            if (selectedLoketId) {
                document.getElementById('selectedLoket').value = selectedLoketId;
                document.getElementById('antrianForm').submit();
            }
        }

        // Real-time queue updates
        function updateQueueInfo() {
            fetch('get_queue_info.php')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        data.loket_info.forEach(loket => {
                            const card = document.getElementById(`loket-card-${loket.id_loket}`);
                            if (card) {
                                const waitingElement = card.querySelector('.waiting-count');
                                if (waitingElement) {
                                    const currentCount = parseInt(waitingElement.textContent);
                                    const newCount = parseInt(loket.menunggu);

                                    if (currentCount !== newCount) {
                                        waitingElement.textContent = newCount;
                                        // Add visual feedback for count changes
                                        waitingElement.style.transform = 'scale(1.2)';
                                        waitingElement.style.color = '#ff6b6b';
                                        setTimeout(() => {
                                            waitingElement.style.transform = 'scale(1)';
                                            waitingElement.style.color = '';
                                        }, 500);
                                    }
                                }
                            }
                        });
                    }
                })
                .catch(error => {
                    console.log('Error updating queue info:', error);
                });
        }

        // Update queue info every 10 seconds
        setInterval(updateQueueInfo, 10000);

        // Initial update
        document.addEventListener('DOMContentLoaded', () => {
            updateQueueInfo();
            updateCurrentTime();
        });

        // Update current time every second
        function updateCurrentTime() {
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                const now = new Date();
                const formattedTime = now.toLocaleDateString('id-ID') + ' ' + now.toLocaleTimeString('id-ID');
                timeElement.textContent = formattedTime;
            }
        }

        setInterval(updateCurrentTime, 1000);
    </script>
</body>
</html>
