<?php
require_once 'config/koneksi.php';
require_once 'config/functions.php';

header('Content-Type: application/json');

try {
    $loket_list = getAllLoket();
    $loket_info = [];

    foreach ($loket_list as $loket) {
        $menunggu = getAntrianMenunggu($loket['id_loket']);
        $estimasi = estimasiWaktuTunggu($loket['id_loket']);

        $loket_info[] = [
            'id_loket' => $loket['id_loket'],
            'kode_loket' => $loket['kode_loket'],
            'nama_loket' => $loket['nama_loket'],
            'menunggu' => $menunggu,
            'estimasi' => $estimasi,
            'status' => $loket['status']
        ];
    }

    echo json_encode([
        'success' => true,
        'loket_info' => $loket_info
    ]);

} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
?>