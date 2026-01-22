<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../db.php';

// Jalankan auto-skip
$skipped = autoSkipTimeout($conn);

// Ambil antrian yang baru di-skip
$result = $conn->query("SELECT * FROM antrian 
                        WHERE is_skipped = 1 
                        AND updated_at >= DATE_SUB(NOW(), INTERVAL 5 SECOND)
                        ORDER BY updated_at DESC 
                        LIMIT 1");

$last_skipped = null;
if ($result && $result->num_rows > 0) {
    $last_skipped = $result->fetch_assoc();
}

echo json_encode([
    'success' => true,
    'skipped_count' => $skipped,
    'last_skipped' => $last_skipped,
    'timestamp' => date('Y-m-d H:i:s')
], JSON_UNESCAPED_UNICODE);
