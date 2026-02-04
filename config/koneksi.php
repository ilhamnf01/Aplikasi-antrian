<?php
// Database configuration
$host = 'localhost';
$user = 'root';
$password = '';
$database = 'db_antrian';

// Koneksi ke database
$conn = mysqli_connect($host, $user, $password, $database);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset
mysqli_set_charset($conn, 'utf8');

// Define constants jika belum ada
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Aplikasi Antrian');
}

if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0');
}

if (!defined('DB_CONNECTION')) {
    define('DB_CONNECTION', $conn);
}
?>
