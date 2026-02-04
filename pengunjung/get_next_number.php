<?php
require_once 'functions.php';

header('Content-Type: application/json');

if (!isset($_GET['id_loket'])) {
    echo json_encode(['success' => false, 'error' => 'ID loket tidak diberikan']);
    exit;
}

$id_loket = (int)$_GET['id_loket'];

try {
    // Get next number without actually creating the record
    $today = date('Y-m-d');

    // Get nomor terakhir hari ini
    $result = query("
        SELECT MAX(CAST(SUBSTRING(nomor_antrian, -3) AS UNSIGNED)) as max_nomor
        FROM antrian
        WHERE id_loket = $id_loket AND tanggal = '$today'
    ");

    $row = fetch($result);
    $max_nomor = $row['max_nomor'] ?? 0;
    $next_nomor = $max_nomor + 1;

    // Get kode loket
    $loket_result = query("SELECT kode_loket FROM loket WHERE id_loket = $id_loket");
    $loket = fetch($loket_result);

    if (!$loket) {
        echo json_encode(['success' => false, 'error' => 'Loket tidak ditemukan']);
        exit;
    }

    // Format: KODE-NOMOR (contoh: A-001)
    $nextNumber = $loket['kode_loket'] . '-' . str_pad($next_nomor, 3, '0', STR_PAD_LEFT);

    echo json_encode([
        'success' => true,
        'nextNumber' => $nextNumber,
        'loket' => $loket['kode_loket']
    ]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>