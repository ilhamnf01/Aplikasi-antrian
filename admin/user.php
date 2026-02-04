<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/koneksi.php';
require_once '../config/functions.php';

$message = '';
$error = '';
$edit_mode = false;
$user_data = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_user = isset($_POST['id_user']) ? (int)$_POST['id_user'] : null;
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $role = $_POST['role'];
    $status = $_POST['status'];
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($nama_lengkap) || empty($role)) {
        $error = 'Username, nama lengkap, dan role tidak boleh kosong';
    } else {
        if ($id_user) {
            // Update user
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $query = "
                    UPDATE users
                    SET username = '$username', nama_lengkap = '$nama_lengkap', email = '$email',
                        role = '$role', status = '$status', password = '$password_hash'
                    WHERE id_user = $id_user
                ";
            } else {
                $query = "
                    UPDATE users
                    SET username = '$username', nama_lengkap = '$nama_lengkap', email = '$email',
                        role = '$role', status = '$status'
                    WHERE id_user = $id_user
                ";
            }
            if (query($query)) {
                $message = 'User berhasil diperbarui';
            } else {
                $error = 'Gagal memperbarui user';
            }
        } else {
            // Add new user
            if (empty($password)) {
                $error = 'Password tidak boleh kosong untuk user baru';
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $query = "
                    INSERT INTO users (username, password, nama_lengkap, email, role, status)
                    VALUES ('$username', '$password_hash', '$nama_lengkap', '$email', '$role', '$status')
                ";
                if (query($query)) {
                    $message = 'User berhasil ditambahkan';
                } else {
                    $error = 'Gagal menambahkan user (Username mungkin sudah terdaftar)';
                }
            }
        }
    }
}

// Handle delete user
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    // Prevent deleting self
    if ($delete_id == $_SESSION['user_id']) {
        $error = 'Anda tidak dapat menghapus akun sendiri';
    } else {
        $query_delete = "DELETE FROM users WHERE id_user = $delete_id";
        if (query($query_delete)) {
            $message = 'User berhasil dihapus';
        } else {
            $error = 'Gagal menghapus user';
        }
    }
    // Redirect to remove query parameter
    header('Location: user.php');
    exit;
}

// Handle edit mode
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM users WHERE id_user = $edit_id";
    $edit_result = query($edit_query);
    
    if (mysqli_num_rows($edit_result) > 0) {
        $user_data = fetch($edit_result);
        $edit_mode = true;
    } else {
        $error = 'User tidak ditemukan';
    }
}

// Get all users
$users = fetchAll(query("SELECT * FROM users ORDER BY id_user DESC"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Kelola User - Sistem Antrian Modern</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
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
        .container { max-width: 1200px; margin: 0 auto; padding: 20px; }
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
        .header p { color: #666; font-size: 1.1em; }
        .header-actions { display: flex; gap: 15px; align-items: center; }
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
        .add-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 15px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }
        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }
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
        .message-error {
            background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%);
            color: white;
        }
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
            display: none;
        }
        .form-section.show { display: block; animation: slideIn 0.5s ease-out; }
        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }
        .form-group { display: flex; flex-direction: column; }
        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
            font-size: 0.9em;
        }
        .form-group input, .form-group select {
            padding: 12px 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 12px;
            font-size: 0.95em;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }
        .form-group input:focus, .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        .form-actions {
            display: flex;
            gap: 15px;
            justify-content: flex-end;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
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
        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(108, 117, 125, 0.3);
        }
        .btn-secondary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(108, 117, 125, 0.4);
        }
        .user-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }
        .user-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .user-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }
        .user-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid rgba(102, 126, 234, 0.2);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        .user-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }
        .user-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }
        .user-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        .user-name {
            font-size: 1.3em;
            font-weight: 600;
            color: #333;
        }
        .user-role {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
            text-transform: capitalize;
        }
        .user-info { margin-bottom: 15px; }
        .user-info-item {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            color: #666;
            font-size: 0.9em;
        }
        .user-status {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8em;
            font-weight: 600;
            text-transform: uppercase;
            margin-bottom: 15px;
        }
        .status-aktif {
            background: rgba(76, 175, 80, 0.1);
            color: #388e3c;
        }
        .status-tidak-aktif {
            background: rgba(244, 67, 54, 0.1);
            color: #d32f2f;
        }
        .user-actions { display: flex; gap: 10px; }
        .btn-small {
            padding: 8px 16px;
            font-size: 0.85em;
            border-radius: 8px;
        }
        .role-admin { background: linear-gradient(135deg, #ff6b6b 0%, #ee5a52 100%); }
        .role-petugas { background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%); }
        .role-admin { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .table-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            overflow: hidden;
            margin-top: 20px;
        }
        table { width: 100%; border-collapse: collapse; }
        thead {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 15px;
            border-bottom: 1px solid #f0f0f0;
        }
        tbody tr:hover { background: #f9f9f9; }
        .role-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75em;
            font-weight: 600;
            background: #e6f2ff;
            color: #0066cc;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 0.75em;
            font-weight: 600;
        }
        .status-aktif {
            background: #e6ffe6;
            color: #009900;
        }
        .status-nonaktif {
            background: #ffe6e6;
            color: #cc0000;
        }
        @media (max-width: 768px) {
            .container { padding: 15px; }
            .header-content { flex-direction: column; text-align: center; }
            .header h1 { font-size: 2em; }
            .form-grid { grid-template-columns: 1fr; }
            .user-grid { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column; }
            .header-actions { flex-direction: column; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div>
                    <h1><i class="fas fa-users"></i> Kelola User</h1>
                    <p>Manajemen pengguna sistem antrian</p>
                </div>
                <div class="header-actions">
                    <a href="index.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                    <a href="#" class="add-btn" onclick="showForm()">
                        <i class="fas fa-plus"></i> Tambah User
                    </a>
                </div>
            </div>
        </div>

        <!-- Messages -->
        <?php if ($message): ?>
            <div class="message message-success">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="message message-error">
                <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <!-- Form Section -->
        <?php if (!$edit_mode || ($edit_mode && $user_data)): ?>
        <div class="form-section" id="userForm">
            <h2 class="form-title">
                <i class="fas fa-edit"></i> <?php echo $edit_mode ? 'Edit User' : 'Tambah User Baru'; ?>
            </h2>
            <form method="POST">
                <?php if ($edit_mode && $user_data): ?>
                    <input type="hidden" name="id_user" value="<?php echo $user_data['id_user']; ?>">
                <?php endif; ?>

                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" value="<?php echo $edit_mode && $user_data ? htmlspecialchars($user_data['username'] ?? '') : ''; ?>" placeholder="Username unik" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Lengkap</label>
                        <input type="text" name="nama_lengkap" value="<?php echo $edit_mode && $user_data ? htmlspecialchars($user_data['nama_lengkap'] ?? '') : ''; ?>" placeholder="Nama lengkap user" required>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" value="<?php echo $edit_mode && $user_data ? htmlspecialchars($user_data['email'] ?? '') : ''; ?>" placeholder="email@domain.com">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" required>
                            <option value="admin" <?php echo ($edit_mode && $user_data && ($user_data['role'] ?? '') == 'admin') ? 'selected' : ''; ?>>Admin</option>
                            <option value="petugas" <?php echo ($edit_mode && $user_data && ($user_data['role'] ?? '') == 'petugas') ? 'selected' : ''; ?>>Petugas</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" required>
                            <option value="aktif" <?php echo ($edit_mode && $user_data && ($user_data['status'] ?? '') == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="tidak aktif" <?php echo ($edit_mode && $user_data && ($user_data['status'] ?? '') == 'tidak aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Password <?php echo $edit_mode ? '(Kosongkan jika tidak ingin mengubah)' : ''; ?></label>
                        <input type="password" name="password" placeholder="<?php echo $edit_mode ? 'Biarkan kosong untuk password lama' : 'Password baru'; ?>" <?php echo !$edit_mode ? 'required' : ''; ?>>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="hideForm()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $edit_mode ? 'Update' : 'Simpan'; ?> User
                    </button>
                </div>
            </form>
        </div>
        <?php endif; ?>

        <!-- User List -->
        <div class="user-section">
            <h2 class="user-title"><i class="fas fa-list"></i> Daftar User (<?php echo count($users); ?>)</h2>
            <div class="user-grid">
                <?php foreach ($users as $user): ?>
                    <div class="user-card">
                        <div class="user-header">
                            <div class="user-name"><?php echo htmlspecialchars($user['nama_lengkap'] ?? 'Nama tidak tersedia'); ?></div>
                            <div class="user-role role-<?php echo $user['role']; ?>"><?php echo ucfirst($user['role']); ?></div>
                        </div>

                        <div class="user-info">
                            <div class="user-info-item">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['username']); ?>
                            </div>
                            <?php if (!empty($user['email'])): ?>
                                <div class="user-info-item">
                                    <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user['email']); ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="user-status status-<?php echo str_replace(' ', '-', strtolower($user['status'])); ?>">
                            <i class="fas fa-circle"></i> <?php echo ucfirst($user['status']); ?>
                        </div>

                        <div class="user-actions">
                            <a href="?edit=<?php echo $user['id_user']; ?>" class="btn btn-primary btn-small">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <?php if ($user['id_user'] != $_SESSION['user_id']): ?>
                                <a href="?delete=<?php echo $user['id_user']; ?>" class="btn btn-secondary btn-small" onclick="return confirm('Apakah Anda yakin ingin menghapus user ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- User Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                            <td><?php echo htmlspecialchars($user['nama_lengkap'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($user['email'] ?? '-'); ?></td>
                            <td>
                                <span class="role-badge"><?php echo ucfirst(htmlspecialchars($user['role'])); ?></span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo htmlspecialchars($user['status']); ?>">
                                    <?php echo ucfirst(htmlspecialchars($user['status'])); ?>
                                </span>
                            </td>
                            <td>
                                <a href="?edit=<?php echo $user['id_user']; ?>" class="btn btn-primary btn-small">Edit</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function showForm() {
            document.getElementById('userForm').classList.add('show');
            document.querySelector('.add-btn').style.display = 'none';
        }

        function hideForm() {
            document.getElementById('userForm').classList.remove('show');
            document.querySelector('.add-btn').style.display = 'inline-flex';
        }

        // Show form if edit mode and user data is available
        <?php if ($edit_mode && $user_data): ?>
            showForm();
        <?php endif; ?>

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(msg => {
                msg.style.opacity = '0';
                setTimeout(() => msg.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
