<?php
session_start();

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../config/koneksi.php';
require_once '../config/functions.php';

$message = '';
$error = '';
$edit_mode = false;
$loket_data = null;

// Get all loket
$loket_list = getAllLoket();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_loket = isset($_POST['id_loket']) ? (int)$_POST['id_loket'] : null;
    $kode_loket = mysqli_real_escape_string($conn, $_POST['kode_loket']);
    $nama_loket = mysqli_real_escape_string($conn, $_POST['nama_loket']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $status = $_POST['status'];

    if (empty($kode_loket) || empty($nama_loket)) {
        $error = 'Kode loket dan nama loket tidak boleh kosong';
    } else {
        if ($id_loket) {
            // Update
            $query_update = "
                UPDATE loket
                SET kode_loket = '$kode_loket', nama_loket = '$nama_loket', 
                    deskripsi = '$deskripsi', status = '$status'
                WHERE id_loket = $id_loket
            ";
            if (query($query_update)) {
                $message = 'Loket berhasil diperbarui';
                $loket_list = getAllLoket();
            } else {
                $error = 'Gagal memperbarui loket';
            }
        } else {
            // Insert
            $query_insert = "
                INSERT INTO loket (kode_loket, nama_loket, deskripsi, status)
                VALUES ('$kode_loket', '$nama_loket', '$deskripsi', '$status')
            ";
            if (query($query_insert)) {
                $message = 'Loket berhasil ditambahkan';
                $loket_list = getAllLoket();
            } else {
                $error = 'Gagal menambahkan loket';
            }
        }
    }
}

// Handle delete loket
if (isset($_GET['delete'])) {
    $delete_id = (int)$_GET['delete'];
    $query_delete = "DELETE FROM loket WHERE id_loket = $delete_id";
    if (query($query_delete)) {
        $message = 'Loket berhasil dihapus';
        $loket_list = getAllLoket();
    } else {
        $error = 'Gagal menghapus loket';
    }
    // Redirect to remove query parameter
    header('Location: loket.php');
    exit;
}

// Handle edit mode
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $query_edit = "SELECT * FROM loket WHERE id_loket = $edit_id";
    $result_edit = mysqli_query($conn, $query_edit);
    if ($result_edit && mysqli_num_rows($result_edit) > 0) {
        $loket_data = mysqli_fetch_assoc($result_edit);
        $edit_mode = true;
    } else {
        $error = 'Loket tidak ditemukan';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏢 Kelola Loket - Sistem Antrian Modern</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f7fa; color: #333; }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 10px; margin-bottom: 30px; }
        .back-btn { color: white; text-decoration: none; margin-right: 20px; }
        .back-btn:hover { text-decoration: underline; }
        .form-container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin-bottom: 30px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group textarea, .form-group select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 6px; font-size: 1em; }
        .form-group textarea { resize: vertical; min-height: 80px; }
        .button-group { display: flex; gap: 10px; }
        .btn { padding: 12px 24px; border: none; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.3s ease; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(102,126,234,0.3); }
        .btn-secondary { background: #f0f0f0; color: #333; border: 2px solid #ddd; }
        .btn-secondary:hover { background: #e0e0e0; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; }
        .alert-success { background: #e6ffe6; color: #009900; border-left: 4px solid #009900; }
        .alert-error { background: #ffe6e6; color: #cc0000; border-left: 4px solid #cc0000; }
        .table-container { background: white; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); overflow: hidden; }
        table { width: 100%; border-collapse: collapse; }
        thead { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        th { padding: 15px; text-align: left; font-weight: 600; }
        td { padding: 15px; border-bottom: 1px solid #f0f0f0; }
        tbody tr:hover { background: #f9f9f9; }
        .btn-small { padding: 6px 12px; font-size: 0.85em; }
        .status-badge { display: inline-block; padding: 6px 12px; border-radius: 6px; font-size: 0.75em; font-weight: 600; }
        .status-aktif { background: #e6ffe6; color: #009900; }
        .status-nonaktif { background: #ffe6e6; color: #cc0000; }
        @media (max-width: 768px) { .form-container { padding: 15px; } table { font-size: 0.85em; } th, td { padding: 10px; } }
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
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Form Section */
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

        .form-section.show {
            display: block;
            animation: slideIn 0.5s ease-out;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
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

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #555;
            font-size: 0.9em;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 12px 15px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 12px;
            font-size: 0.95em;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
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

        .btn-success {
            background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(78, 205, 196, 0.3);
        }

        .btn-success:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(78, 205, 196, 0.4);
        }

        /* Loket Grid */
        .loket-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .loket-title {
            font-size: 1.5em;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .loket-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 20px;
        }

        .loket-card {
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid rgba(102, 126, 234, 0.2);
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
            height: 4px;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        }

        .loket-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .loket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .loket-name {
            font-size: 1.3em;
            font-weight: 600;
            color: #333;
        }

        .loket-code {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.9em;
        }

        .loket-desc {
            color: #666;
            margin-bottom: 15px;
            line-height: 1.5;
        }

        .loket-status {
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

        .loket-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .loket-stat {
            text-align: center;
            padding: 10px;
            background: rgba(255, 255, 255, 0.5);
            border-radius: 10px;
        }

        .loket-stat-value {
            font-size: 1.2em;
            font-weight: 700;
            color: #667eea;
            display: block;
        }

        .loket-stat-label {
            font-size: 0.7em;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .loket-actions {
            display: flex;
            gap: 10px;
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 0.85em;
            border-radius: 8px;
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

            .form-grid {
                grid-template-columns: 1fr;
            }

            .loket-grid {
                grid-template-columns: 1fr;
            }

            .form-actions {
                flex-direction: column;
            }

            .header-actions {
                flex-direction: column;
                width: 100%;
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
                    <h1><i class="fas fa-building"></i> Kelola Loket</h1>
                    <p>Konfigurasi loket pelayanan antrian</p>
                </div>
                <div class="header-actions">
                    <a href="index.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i> Dashboard
                    </a>
                    <a href="#" class="add-btn" onclick="showForm()">
                        <i class="fas fa-plus"></i> Tambah Loket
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
        <div class="form-section" id="loketForm">
            <h2 class="form-title">
                <i class="fas fa-edit"></i> <?php echo $edit_mode ? 'Edit Loket' : 'Tambah Loket Baru'; ?>
            </h2>
            <form method="POST">
                <?php if ($edit_mode && $loket_data): ?>
                    <input type="hidden" name="id_loket" value="<?php echo $loket_data['id_loket']; ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Kode Loket</label>
                        <input type="text" name="kode_loket" value="<?php echo $edit_mode ? htmlspecialchars($loket_data['kode_loket']) : ''; ?>" placeholder="Contoh: A, B, C" required>
                    </div>
                    <div class="form-group">
                        <label>Nama Loket</label>
                        <input type="text" name="nama_loket" value="<?php echo $edit_mode ? htmlspecialchars($loket_data['nama_loket']) : ''; ?>" placeholder="Contoh: Loket Umum" required>
                    </div>
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" required>
                            <option value="aktif" <?php echo ($edit_mode && $loket_data['status'] == 'aktif') ? 'selected' : ''; ?>>Aktif</option>
                            <option value="tidak aktif" <?php echo ($edit_mode && $loket_data['status'] == 'tidak aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <textarea name="deskripsi" placeholder="Jelaskan jenis pelayanan di loket ini"><?php echo $edit_mode ? htmlspecialchars($loket_data['deskripsi']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="hideForm()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> <?php echo $edit_mode ? 'Update' : 'Simpan'; ?> Loket
                    </button>
                </div>
            </form>
        </div>

        <!-- Loket List -->
        <div class="loket-section">
            <h2 class="loket-title"><i class="fas fa-list"></i> Daftar Loket (<?php echo count($loket_list); ?>)</h2>
            <div class="loket-grid">
                <?php foreach ($loket_list as $loket):
                    $performa = getPerformaLoket($loket['id_loket']);
                ?>
                    <div class="loket-card">
                        <div class="loket-header">
                            <div class="loket-name"><?php echo htmlspecialchars($loket['nama_loket']); ?></div>
                            <div class="loket-code"><?php echo htmlspecialchars($loket['kode_loket']); ?></div>
                        </div>

                        <div class="loket-desc"><?php echo htmlspecialchars($loket['deskripsi']); ?></div>

                        <div class="loket-status status-<?php echo str_replace(' ', '-', strtolower($loket['status'])); ?>">
                            <i class="fas fa-circle"></i> <?php echo ucfirst($loket['status']); ?>
                        </div>

                        <div class="loket-stats">
                            <div class="loket-stat">
                                <span class="loket-stat-value"><?php echo $performa['total']; ?></span>
                                <span class="loket-stat-label">Total Hari Ini</span>
                            </div>
                            <div class="loket-stat">
                                <span class="loket-stat-value"><?php echo $performa['selesai']; ?></span>
                                <span class="loket-stat-label">Selesai</span>
                            </div>
                            <div class="loket-stat">
                                <span class="loket-stat-value"><?php echo $performa['rata_waktu']; ?>m</span>
                                <span class="loket-stat-label">Rata Waktu</span>
                            </div>
                        </div>

                        <div class="loket-actions">
                            <a href="?edit=<?php echo $loket['id_loket']; ?>" class="btn btn-primary btn-small">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="?delete=<?php echo $loket['id_loket']; ?>" class="btn btn-secondary btn-small" onclick="return confirm('Apakah Anda yakin ingin menghapus loket ini?')">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <script>
        function showForm() {
            document.getElementById('loketForm').classList.add('show');
            document.querySelector('.add-btn').style.display = 'none';
        }

        function hideForm() {
            document.getElementById('loketForm').classList.remove('show');
            document.querySelector('.add-btn').style.display = 'inline-flex';
        }

        // Show form if edit mode
        <?php if ($edit_mode): ?>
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
