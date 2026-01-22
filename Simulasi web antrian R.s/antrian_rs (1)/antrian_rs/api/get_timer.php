<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['error' => 'Invalid ID']);
    exit;
}

// Ambil data antrian
$result = $conn->query("SELECT 
                        id,
                        nomor_antrian,
                        waktu_dipanggil,
                        status,
                        skip_count,
                        is_skipped,
                        TIMESTAMPDIFF(SECOND, waktu_dipanggil, NOW()) as elapsed
                        FROM antrian 
                        WHERE id = $id");

if (!$result || $result->num_rows === 0) {
    echo json_encode([
        'error' => 'Not found',
        'should_reload' => true
    ]);
    exit;
}

$row = $result->fetch_assoc();

// Cek jika sudah di-skip atau status berubah
if ($row['status'] !== 'dipanggil') {
    echo json_encode([
        'success' => true,
        'status_changed' => true,
        'current_status' => $row['status'],
        'should_reload' => true
    ]);
    exit;
}

// Cek jika sudah mencapai max skip
if ($row['skip_count'] >= MAX_SKIP) {
    // Update ke selesai atau hapus
    $conn->query("UPDATE antrian SET status = 'selesai' WHERE id = $id");

    echo json_encode([
        'success' => true,
        'max_skip_reached' => true,
        'should_reload' => true,
        'message' => 'Antrian dibatalkan (max skip tercapai)'
    ]);
    exit;
}

// Hitung remaining time
$elapsed = (int)$row['elapsed'];
$remaining = WAKTU_SKIP - $elapsed;

// Jika timeout dan belum di-skip
if ($remaining <= 0 && $row['status'] === 'dipanggil') {
    // PENTING: Update dengan kondisi WHERE untuk mencegah double skip
    $updateSql = "UPDATE antrian 
                  SET is_skipped = 1, 
                      skip_count = skip_count + 1,
                      status = 'menunggu',
                      waktu_dipanggil = NULL
                  WHERE id = $id 
                  AND status = 'dipanggil'
                  AND is_skipped = 0";

    $updated = $conn->query($updateSql);

    // Cek apakah benar-benar di-update (affected rows > 0)
    if ($conn->affected_rows > 0) {
        echo json_encode([
            'success' => true,
            'timeout' => true,
            'skipped' => true,
            'remaining' => 0,
            'should_reload' => true,
            'message' => 'Antrian di-skip otomatis (1x)'
        ]);
    } else {
        // Sudah di-skip oleh request lain
        echo json_encode([
            'success' => true,
            'already_skipped' => true,
            'should_reload' => true
        ]);
    }
    exit;
}

// Return normal timer data
echo json_encode([
    'success' => true,
    'timeout' => false,
    'remaining' => max(0, $remaining),
    'elapsed' => $elapsed,
    'total' => WAKTU_SKIP,
    'status' => $row['status'],
    'skip_count' => (int)$row['skip_count'],
    'should_reload' => false
], JSON_UNESCAPED_UNICODE);
