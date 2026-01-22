<?php
require_once 'db.php';

$ticket = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil nomor antrian terbesar dari SEMUA sumber
    // 1. Cek dari antrian aktif
    $query_antrian = $conn->query("SELECT MAX(nomor_antrian) as max_no FROM antrian");
    $max_antrian = $query_antrian->fetch_assoc()['max_no'] ?? 0;

    // 2. Cek dari riwayat kunjungan
    $query_riwayat = $conn->query("SELECT MAX(nomor_antrian) as max_no FROM riwayat_kunjungan");
    $max_riwayat = $query_riwayat->fetch_assoc()['max_no'] ?? 0;

    // 3. Ambil yang paling besar
    $nomor_baru = max($max_antrian, $max_riwayat) + 1;

    // Insert ke database
    $stmt = $conn->prepare("INSERT INTO antrian (nomor_antrian, waktu_ambil, status) 
                            VALUES (?, NOW(), 'menunggu')");
    $stmt->bind_param("i", $nomor_baru);

    if ($stmt->execute()) {
        $ticket = [
            'nomor' => $nomor_baru,
            'waktu' => date('d/m/Y H:i:s')
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ambil Nomor Antrian</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>🎫 AMBIL NOMOR ANTRIAN</h1>

        <?php if ($ticket): ?>
            <div class="success-box">
                ✅ Nomor antrian berhasil diambil!
            </div>

            <div class="ticket-box" id="ticket">
                <h2>🏥 RUMAH SAKIT</h2>
                <h3>TIKET ANTRIAN</h3>

                <div class="ticket-number"><?= $ticket['nomor'] ?></div>

                <p style="font-size: 18px; margin: 20px 0;">
                    <strong>Tanggal:</strong> <?= $ticket['waktu'] ?>
                </p>

                <div class="info-box" style="font-size: 14px; background: #e9f3ff;">
                    ✅ Silakan menunggu panggilan di layar monitor<br>
                    ⏱️ <strong>Waktu tunggu maksimal: <?= round(WAKTU_SKIP / 60) ?> menit</strong><br>
                    ⚠️ Jika tidak hadir saat dipanggil, antrian akan di-skip
                </div>

                <button onclick="window.print()" class="btn primary" style="margin-top: 20px;">
                    🖨️ Cetak Tiket
                </button>
            </div>
        <?php else: ?>
            <div class="info-box">
                Klik tombol di bawah untuk mengambil nomor antrian baru
            </div>
        <?php endif; ?>

        <form method="POST" style="text-align: center; margin: 30px 0;">
            <button type="submit" class="btn primary" style="font-size: 24px; padding: 25px 50px;">
                🎫 AMBIL NOMOR BARU
            </button>
        </form>

        <div class="button-group">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>
</body>

</html>