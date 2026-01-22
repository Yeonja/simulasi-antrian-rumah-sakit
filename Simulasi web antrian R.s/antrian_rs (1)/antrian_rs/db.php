<?php
// Set timezone Indonesia
date_default_timezone_set('Asia/Jakarta');

// Konfigurasi Database
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'antrian_rs');

// Koneksi ke database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset dan timezone MySQL
$conn->set_charset("utf8mb4");
$conn->query("SET time_zone = '+07:00'");

// Fungsi untuk mendapatkan konfigurasi
function getConfig($conn, $nama_setting, $default = '')
{
    $stmt = $conn->prepare("SELECT nilai FROM konfigurasi WHERE nama_setting = ?");
    $stmt->bind_param("s", $nama_setting);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($row = $result->fetch_assoc()) {
        return $row['nilai'];
    }
    return $default;
}

// Load konfigurasi
define('WAKTU_SKIP', (int)getConfig($conn, 'waktu_skip_detik', 180));
define('MAX_SKIP', (int)getConfig($conn, 'max_skip_count', 3));
define('BATCH_SIZE', (int)getConfig($conn, 'batch_size', 10));

// ============================================
// FUNGSI AUTO-SKIP (FIXED - NO DUPLICATE)
// ============================================
function autoSkipTimeout($conn)
{
    $waktu_skip = WAKTU_SKIP;
    $max_skip = MAX_SKIP;

    // Update dengan kondisi ketat untuk mencegah double skip
    $sql = "UPDATE antrian 
            SET is_skipped = 1, 
                skip_count = skip_count + 1,
                status = 'menunggu',
                waktu_dipanggil = NULL
            WHERE status = 'dipanggil' 
            AND waktu_dipanggil IS NOT NULL 
            AND TIMESTAMPDIFF(SECOND, waktu_dipanggil, NOW()) >= $waktu_skip
            AND skip_count < $max_skip
            AND is_skipped = 0";

    $conn->query($sql);
    $affected = $conn->affected_rows;

    // Hapus antrian yang sudah max skip
    $conn->query("UPDATE antrian 
                  SET status = 'selesai' 
                  WHERE skip_count >= $max_skip 
                  AND status != 'selesai'");

    return $affected;
}

// Fungsi untuk mendapatkan antrian berikutnya
function getNextQueue($conn, $loket = null)
{
    // Auto-skip timeout dulu
    autoSkipTimeout($conn);

    $loketCondition = "";
    if ($loket) {
        $loketCondition = "AND (loket = '$loket' OR loket IS NULL)";
    }

    // Cari antrian normal yang belum di-skip
    $sql = "SELECT * FROM antrian 
            WHERE status = 'menunggu' 
            AND is_skipped = 0 
            AND skip_count < " . MAX_SKIP . "
            $loketCondition
            ORDER BY id ASC 
            LIMIT 1";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    // Jika tidak ada, ambil yang di-skip (tapi belum max)
    $sql = "SELECT * FROM antrian 
            WHERE status = 'menunggu' 
            AND is_skipped = 1 
            AND skip_count < " . MAX_SKIP . "
            $loketCondition
            ORDER BY skip_count ASC, id ASC 
            LIMIT 1";

    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}
