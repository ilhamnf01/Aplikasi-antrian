<?php
// Helper functions untuk Aplikasi Antrian

function query($query) {
    global $conn;
    $result = mysqli_query($conn, $query);
    
    if (!$result) {
        die("Query Error: " . mysqli_error($conn));
    }
    
    return $result;
}

function fetch($result) {
    return mysqli_fetch_assoc($result);
}

function fetchAll($result) {
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

// Get semua loket
function getAllLoket() {
    $result = query("SELECT * FROM loket ORDER BY id_loket ASC");
    return fetchAll($result);
}

// Generate nomor antrian
function generateNomorAntrian($id_loket) {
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
    
    // Format: KODE-NOMOR (contoh: A-001)
    return $loket['kode_loket'] . '-' . str_pad($next_nomor, 3, '0', STR_PAD_LEFT);
}

// Ambil nomor antrian
function ambilNomorAntrian($id_loket) {
    $nomor_antrian = generateNomorAntrian($id_loket);
    $today = date('Y-m-d');
    $jam_ambil = date('H:i:s');
    
    $query_insert = "
        INSERT INTO antrian (id_loket, nomor_antrian, status, tanggal, waktu_ambil)
        VALUES ($id_loket, '$nomor_antrian', 'menunggu', '$today', '$jam_ambil')
    ";
    
    $result = query($query_insert);
    
    if ($result) {
        return $nomor_antrian;
    }
    
    throw new Exception("Gagal menyimpan nomor antrian");
}

// Get antrian yang sedang dipanggil
function getAntrianDipanggil($id_loket) {
    $today = date('Y-m-d');
    
    $result = query("
        SELECT * FROM antrian
        WHERE id_loket = $id_loket
        AND status = 'dipanggil'
        AND tanggal = '$today'
        LIMIT 1
    ");
    
    if (mysqli_num_rows($result) > 0) {
        return fetch($result);
    }
    
    return null;
}

// Get antrian berikutnya
function getAntrianBerikutnya($id_loket) {
    $today = date('Y-m-d');
    
    $result = query("
        SELECT * FROM antrian
        WHERE id_loket = $id_loket
        AND status = 'menunggu'
        AND tanggal = '$today'
        ORDER BY waktu_ambil ASC
        LIMIT 1
    ");
    
    if (mysqli_num_rows($result) > 0) {
        return fetch($result);
    }
    
    return null;
}

// Panggil antrian
function panggilAntrian($id_antrian, $id_loket) {
    $jam_panggil = date('H:i:s');
    
    $query_update = "
        UPDATE antrian
        SET status = 'dipanggil', waktu_panggil = '$jam_panggil'
        WHERE id_antrian = $id_antrian
    ";
    
    return query($query_update);
}

// Selesaikan antrian
function selesaikanAntrian($id_antrian) {
    $jam_selesai = date('H:i:s');
    
    $query_update = "
        UPDATE antrian
        SET status = 'selesai', waktu_selesai = '$jam_selesai'
        WHERE id_antrian = $id_antrian
    ";
    
    return query($query_update);
}

// Lewati antrian
function lewatiAntrian($id_antrian) {
    $query_update = "
        UPDATE antrian
        SET status = 'lewati'
        WHERE id_antrian = $id_antrian
    ";
    
    return query($query_update);
}

// Get statistik hari ini
function getStatistikHariIni($id_loket = null) {
    $today = date('Y-m-d');
    $where = $id_loket ? "AND id_loket = $id_loket" : "";
    
    $result = query("
        SELECT
            COUNT(*) as total,
            SUM(CASE WHEN status = 'selesai' THEN 1 ELSE 0 END) as selesai,
            SUM(CASE WHEN status = 'menunggu' THEN 1 ELSE 0 END) as menunggu,
            SUM(CASE WHEN status = 'dipanggil' THEN 1 ELSE 0 END) as dipanggil,
            SUM(CASE WHEN status = 'lewati' THEN 1 ELSE 0 END) as lewati
        FROM antrian
        WHERE tanggal = '$today' $where
    ");
    
    return fetch($result);
}

// Get total antrian hari ini untuk loket tertentu
function getTotalAntrianHariIni($id_loket) {
    $today = date('Y-m-d');
    $result = query("SELECT COUNT(*) as total FROM antrian WHERE id_loket = $id_loket AND tanggal = '$today'");
    $row = fetch($result);
    return $row['total'];
}

// Get jumlah antrian menunggu
function getAntrianMenunggu($id_loket) {
    $today = date('Y-m-d');
    $result = query("SELECT COUNT(*) as menunggu FROM antrian WHERE id_loket = $id_loket AND tanggal = '$today' AND status = 'menunggu'");
    $row = fetch($result);
    return $row['menunggu'];
}

// Estimasi waktu tunggu (dalam menit)
function estimasiWaktuTunggu($id_loket) {
    $menunggu = getAntrianMenunggu($id_loket);
    // Asumsi rata-rata 5 menit per pelanggan
    $estimasi = $menunggu * 5;
    return max(1, $estimasi); // Minimal 1 menit
}

// Get progress antrian (persentase)
function getProgressAntrian($id_loket, $nomor_antrian) {
    $today = date('Y-m-d');
    
    // Get total antrian hari ini
    $total_result = query("SELECT COUNT(*) as total FROM antrian WHERE id_loket = $id_loket AND tanggal = '$today'");
    $total_row = fetch($total_result);
    $total = $total_row['total'];
    
    if ($total == 0) return 0;
    
    // Get posisi antrian ini
    $posisi_result = query("
        SELECT COUNT(*) as posisi 
        FROM antrian 
        WHERE id_loket = $id_loket 
        AND tanggal = '$today' 
        AND waktu_ambil <= (
            SELECT waktu_ambil 
            FROM antrian 
            WHERE nomor_antrian = '$nomor_antrian' 
            AND id_loket = $id_loket 
            AND tanggal = '$today'
        )
    ");
    $posisi_row = fetch($posisi_result);
    $posisi = $posisi_row['posisi'];
    
    // Hitung progress (berapa persen sudah dilayani)
    $progress = (($total - $posisi + 1) / $total) * 100;
    return min(100, max(0, $progress));
}

// Reset antrian harian (untuk testing/development)
function resetAntrianHarian() {
    $today = date('Y-m-d');
    query("DELETE FROM antrian WHERE tanggal = '$today'");
}

// Get rata-rata waktu layanan per loket
function getRataRataWaktuLayanan($id_loket = null, $tanggal = null) {
    $tanggal = $tanggal ?? date('Y-m-d');
    $where = "WHERE status = 'selesai' AND tanggal = '$tanggal'";
    if ($id_loket) {
        $where .= " AND id_loket = $id_loket";
    }

    $query = "
        SELECT AVG(TIMESTAMPDIFF(MINUTE, waktu_ambil, waktu_selesai)) as avg_waktu
        FROM antrian
        $where
    ";

    $result = query($query);
    $row = fetch($result);
    return round($row['avg_waktu'] ?? 0);
}

// Generate preview nomor antrian untuk loket tertentu (tanpa menyimpan)
function generateNomorAntrianPreview($id_loket) {
    $today = date('Y-m-d');

    // Get kode loket
    $loket_result = query("SELECT kode_loket FROM loket WHERE id_loket = $id_loket");
    $loket = fetch($loket_result);
    $kode_loket = $loket['kode_loket'];

    // Get nomor terakhir hari ini
    $result = query("
        SELECT MAX(CAST(SUBSTRING(nomor_antrian, 2) AS UNSIGNED)) as max_nomor
        FROM antrian
        WHERE id_loket = $id_loket AND tanggal = '$today' AND nomor_antrian LIKE '$kode_loket%'
    ");

    $row = fetch($result);
    $max_nomor = $row['max_nomor'] ?? 0;
    $next_nomor = $max_nomor + 1;

    // Format nomor antrian
    return $kode_loket . str_pad($next_nomor, 3, '0', STR_PAD_LEFT);
}

// Get performa loket (total antrian, selesai, rata waktu)
function getPerformaLoket($id_loket) {
    $today = date('Y-m-d');

    // Get total antrian hari ini
    $total_result = query("SELECT COUNT(*) as total FROM antrian WHERE id_loket = $id_loket AND tanggal = '$today'");
    $total_row = fetch($total_result);
    $total = $total_row['total'];

    // Get jumlah yang selesai
    $selesai_result = query("SELECT COUNT(*) as selesai FROM antrian WHERE id_loket = $id_loket AND tanggal = '$today' AND status = 'selesai'");
    $selesai_row = fetch($selesai_result);
    $selesai = $selesai_row['selesai'];

    // Get rata-rata waktu layanan
    $rata_waktu = getRataRataWaktuLayanan($id_loket, $today);

    return [
        'total' => $total,
        'selesai' => $selesai,
        'rata_waktu' => $rata_waktu
    ];
}
?>
