<?php
require_once 'db.php';

// Ambil statistik
$stats = [
    'total_hari_ini' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE DATE(waktu_ambil) = CURDATE()")->fetch_assoc()['c'],
    'aktif' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE status != 'selesai'")->fetch_assoc()['c'],
    'menunggu' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE status = 'menunggu'")->fetch_assoc()['c'],
    'skip' => $conn->query("SELECT COUNT(*) as c FROM antrian WHERE skip_count > 0 AND status != 'selesai'")->fetch_assoc()['c'],
    'selesai_hari_ini' => $conn->query("SELECT COUNT(*) as c FROM riwayat_kunjungan WHERE DATE(waktu_selesai) = CURDATE()")->fetch_assoc()['c'],
    'pending_bayar' => $conn->query("SELECT COUNT(*) as c FROM pembayaran WHERE status_bayar = 'pending'")->fetch_assoc()['c']
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Antrian Rumah Sakit</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>🏥 SISTEM ANTRIAN RUMAH SAKIT</h1>

        <!-- Statistik -->
        <div class="stats-box">
            <div class="stat-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>Total Hari Ini</h3>
                <div class="number"><?= $stats['total_hari_ini'] ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Antrian Aktif</h3>
                <div class="number"><?= $stats['aktif'] ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Menunggu Bayar</h3>
                <div class="number"><?= $stats['pending_bayar'] ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>Selesai</h3>
                <div class="number"><?= $stats['selesai_hari_ini'] ?></div>
            </div>
        </div>

        <?php if ($stats['skip'] > 0): ?>
            <div class="warning-box">
                ⚠️ Ada <strong><?= $stats['skip'] ?></strong> antrian yang di-skip dan menunggu dipanggil kembali
            </div>
        <?php endif; ?>

        <!-- Menu Utama -->
        <div class="menu">
            <a href="ambil_antrian.php" class="btn">
                🎫 Ambil Nomor Antrian
            </a>
            <a href="resepsionis.php" class="btn">
                💁 Resepsionis / Pendaftaran
            </a>
            <a href="poli.php" class="btn">
                🏥 Poli Pemeriksaan
            </a>
            <a href="farmasi.php" class="btn">
                💊 Farmasi
            </a>
            <a href="pembayaran.php" class="btn" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);">
                💳 Pembayaran
            </a>
            <a href="monitor.php" class="btn">
                📺 Monitor Antrian
            </a>
            <a href="laporan.php" class="btn warning">
                📊 Laporan & Statistik
            </a>
            <a href="pengaturan.php" class="btn primary">
                ⚙️ Pengaturan Sistem
            </a>
            <a href="reset.php" class="btn danger">
                ♻️ Reset Antrian
            </a>
        </div>

        <div class="info-box" style="margin-top: 30px; text-align: center;">
            <strong>Sistem Auto-Skip Aktif</strong><br>
            Waktu tunggu: <?= WAKTU_SKIP ?> detik (<?= round(WAKTU_SKIP / 60, 1) ?> menit) |
            Max skip: <?= MAX_SKIP ?> kali
        </div>
    </div>
</body>

</html>