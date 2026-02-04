<?php
session_start();
include '../config/koneksi.php';
include '../config/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        // Query user dari database
        $result = query("SELECT * FROM users WHERE username = '$username'");
        
        if (mysqli_num_rows($result) > 0) {
            $user = fetch($result);
            
            // Verifikasi password dengan bcrypt
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id_user'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                
                // Redirect berdasarkan role
                if ($user['role'] == 'admin') {
                    header('Location: ../admin/index.php');
                } elseif ($user['role'] == 'petugas') {
                    header('Location: ../petugas/index.php');
                }
                exit;
            } else {
                $error = 'Password salah!';
            }
        } else {
            $error = 'Username tidak ditemukan!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Antrian</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 25%, #f093fb 50%, #4facfe 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            position: relative;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        body::before {
            content: '';
            position: fixed;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px);
            background-size: 50px 50px;
            animation: moveGrid 20s linear infinite;
            z-index: -1;
        }
        
        @keyframes moveGrid {
            0% { transform: translate(0, 0); }
            100% { transform: translate(50px, 50px); }
        }
        
        .login-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            padding: 50px 40px;
            border-radius: 25px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.25), 0 0 100px rgba(102, 126, 234, 0.1);
            width: 100%;
            max-width: 450px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: slideUp 0.8s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .login-header {
            text-align: center;
            margin-bottom: 40px;
        }
        
        .login-logo {
            font-size: 60px;
            margin-bottom: 20px;
            display: block;
            animation: float 3s ease-in-out infinite;
        }
        
        @keyframes float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-15px); }
        }
        
        .login-title {
            font-size: 32px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 10px;
            font-weight: 700;
        }
        
        .login-subtitle {
            font-size: 14px;
            color: #999;
            font-weight: 500;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        label {
            display: block;
            margin-bottom: 10px;
            color: #333;
            font-weight: 600;
            font-size: 14px;
        }
        
        .input-group {
            position: relative;
        }
        
        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            font-size: 20px;
            color: #999;
            transition: color 0.3s ease;
        }
        
        .password-toggle:hover {
            color: #667eea;
        }
        
        .error-message {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
            color: white;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
            animation: shake 0.5s ease;
            box-shadow: 0 10px 30px rgba(255, 107, 107, 0.2);
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-10px); }
            75% { transform: translateX(10px); }
        }
        
        .success-message {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            padding: 15px;
            border-radius: 12px;
            margin-bottom: 25px;
            text-align: center;
            font-weight: 600;
            animation: slideDown 0.5s ease;
            box-shadow: 0 10px 30px rgba(40, 167, 69, 0.2);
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
        
        .login-btn {
            width: 100%;
            padding: 16px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 12px 30px rgba(102, 126, 234, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .login-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.2);
            transition: left 0.5s;
        }
        
        .login-btn:hover::before {
            left: 100%;
        }
        
        .login-btn:hover {
            transform: translateY(-4px);
            box-shadow: 0 18px 45px rgba(102, 126, 234, 0.5);
        }
        
        .login-btn:active {
            transform: translateY(-2px);
        }
        
        .login-footer {
            text-align: center;
            margin-top: 25px;
            padding-top: 25px;
            border-top: 1px solid #e0e0e0;
        }
        
        .footer-text {
            color: #999;
            font-size: 14px;
            margin-bottom: 15px;
        }
        
        .back-link {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: inline-block;
        }
        
        .back-link:hover {
            color: #764ba2;
            transform: translateX(5px);
        }
        
        .demo-info {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(102, 126, 234, 0.2);
            border-radius: 15px;
            padding: 20px;
            margin: 25px 0;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.1);
            animation: slideUp 0.6s ease-out 0.3s both;
        }

        .demo-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid rgba(102, 126, 234, 0.1);
        }

        .demo-icon {
            font-size: 1.5em;
        }

        .demo-title {
            font-size: 1.1em;
            font-weight: 600;
            color: #333;
        }

        .demo-accounts {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-bottom: 20px;
        }

        .account-group h4 {
            margin: 0 0 10px 0;
            color: #667eea;
            font-size: 1em;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .account-details {
            background: rgba(102, 126, 234, 0.05);
            border-radius: 10px;
            padding: 15px;
            border-left: 3px solid #667eea;
        }

        .account-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 8px;
            padding: 5px 0;
        }

        .account-item:last-child {
            margin-bottom: 0;
        }

        .label {
            font-weight: 500;
            color: #555;
            font-size: 0.9em;
        }

        .value {
            font-weight: 600;
            color: #333;
            background: rgba(102, 126, 234, 0.1);
            padding: 4px 8px;
            border-radius: 6px;
            font-family: 'Courier New', monospace;
            font-size: 0.9em;
        }

        .account-desc {
            font-size: 0.85em;
            color: #666;
            margin-top: 8px;
            font-style: italic;
            padding-top: 8px;
            border-top: 1px solid rgba(102, 126, 234, 0.1);
        }

        .demo-note {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 12px 15px;
            background: rgba(255, 193, 7, 0.1);
            border: 1px solid rgba(255, 193, 7, 0.3);
            border-radius: 8px;
            margin-top: 15px;
        }

        .note-icon {
            font-size: 1.2em;
        }

        .note-text {
            font-size: 0.9em;
            color: #856404;
            font-weight: 500;
        }
        
        @media (max-width: 600px) {
            .login-container {
                padding: 35px 25px;
            }
            
            .login-title {
                font-size: 26px;
            }
            
            .login-logo {
                font-size: 50px;
            }
            
            input[type="text"],
            input[type="password"] {
                padding: 14px;
            }
            
            .demo-info {
                padding: 15px;
            }
            
            .demo-accounts {
                gap: 15px;
            }
            
            .account-details {
                padding: 12px;
            }
            
            .account-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 4px;
            }
            
            .value {
                align-self: flex-end;
                margin-top: 4px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <span class="login-logo">🔐</span>
            <h1 class="login-title">Login Sistem</h1>
            <p class="login-subtitle">Smart Queue Management System</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success-message"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <div class="form-group">
                <label for="username">Username</label>
                <input 
                    type="text" 
                    id="username" 
                    name="username" 
                    placeholder="Masukkan username"
                    required
                    autocomplete="username"
                >
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-group">
                    <input 
                        type="password" 
                        id="password" 
                        name="password" 
                        placeholder="Masukkan password"
                        required
                        autocomplete="current-password"
                    >
                    <button type="button" class="password-toggle" onclick="togglePassword()">
                        <span id="password-icon">👁️</span>
                    </button>
                </div>
            </div>
            
            <button type="submit" class="login-btn">Masuk Sistem</button>
        </form>
        
        <div class="demo-info">
            <div class="demo-header">
                <span class="demo-icon">🔐</span>
                <span class="demo-title">Akun Demo untuk Testing</span>
            </div>
            
            <div class="demo-accounts">
                <div class="account-group">
                    <h4>👑 Administrator</h4>
                    <div class="account-details">
                        <div class="account-item">
                            <span class="label">Username:</span>
                            <span class="value">admin</span>
                        </div>
                        <div class="account-item">
                            <span class="label">Password:</span>
                            <span class="value">123456</span>
                        </div>
                        <div class="account-desc">Akses penuh ke semua fitur sistem</div>
                    </div>
                </div>
                
                <div class="account-group">
                    <h4>👨‍💼 Petugas Loket</h4>
                    <div class="account-details">
                        <div class="account-item">
                            <span class="label">Username:</span>
                            <span class="value">petugas_a / petugas_b / petugas_c</span>
                        </div>
                        <div class="account-item">
                            <span class="label">Password:</span>
                            <span class="value">123456</span>
                        </div>
                        <div class="account-desc">Mengelola antrian di loket masing-masing</div>
                    </div>
                </div>
            </div>
            
            <div class="demo-note">
                <span class="note-icon">💡</span>
                <span class="note-text">Gunakan akun demo di atas untuk mencoba fitur sistem antrian</span>
            </div>
        </div>
        
        <div class="login-footer">
            <div class="footer-text">Kembali ke halaman utama</div>
            <a href="../index.html" class="back-link">← Beranda</a>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const passwordIcon = document.getElementById('password-icon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                passwordIcon.textContent = '🙈';
            } else {
                passwordInput.type = 'password';
                passwordIcon.textContent = '👁️';
            }
        }
    </script>
</body>
</html>
