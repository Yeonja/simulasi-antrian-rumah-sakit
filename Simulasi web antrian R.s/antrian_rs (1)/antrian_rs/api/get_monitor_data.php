<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../db.php';

// Auto-skip timeout
autoSkipTimeout($conn);

// Statistik
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE DATE(waktu_ambil) = CURDATE()")->fetch_assoc()['c'] ?? 0,
    'menunggu' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE status = 'menunggu'")->fetch_assoc()['c'] ?? 0,
    'skip' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE skip_count > 0 AND status != 'selesai'")->fetch_assoc()['c'] ?? 0,
    'selesai' => $conn->query("SELECT COUNT(*) as c FROM riwayat_kunjungan WHERE DATE(waktu_selesai) = CURDATE()")->fetch_assoc()['c'] ?? 0
];

// Antrian aktif (15 teratas, prioritas yang dipanggil)
$antrian = [];
$result = $conn->query("SELECT * FROM antrian 
                        WHERE status != 'selesai'
                        ORDER BY 
                            CASE WHEN status = 'dipanggil' THEN 0 ELSE 1 END,
                            id ASC
                        LIMIT 15");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $antrian[] = [
            'id' => (int)$row['id'],
            'nomor_antrian' => (int)$row['nomor_antrian'],
            'nama_pasien' => $row['nama_pasien'],
            'poli_tujuan' => $row['poli_tujuan'],
            'status' => $row['status'],
            'loket' => $row['loket'],
            'skip_count' => (int)$row['skip_count']
        ];
    }
}

// Yang sedang dipanggil (untuk Text-to-Speech)
$calling = null;
$result = $conn->query("SELECT * FROM antrian 
                        WHERE status = 'dipanggil' 
                        ORDER BY waktu_dipanggil DESC 
                        LIMIT 1");

if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $calling = [
        'id' => (int)$row['id'],
        'nomor_antrian' => (int)$row['nomor_antrian'],
        'nama_pasien' => $row['nama_pasien'],
        'poli_tujuan' => $row['poli_tujuan'],
        'loket' => $row['loket'],
        'waktu_dipanggil' => $row['waktu_dipanggil']
    ];
}

// Return JSON
echo json_encode([
    'success' => true,
    'timestamp' => date('Y-m-d H:i:s'),
    'stats' => $stats,
    'antrian' => $antrian,
    'calling' => $calling
], JSON_UNESCAPED_UNICODE);
