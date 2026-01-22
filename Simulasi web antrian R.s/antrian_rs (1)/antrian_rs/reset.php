<?php
require_once 'db.php';

$message = '';
$messageType = '';

// Reset Semua Data
if (isset($_POST['reset_all'])) {
    try {
        // Disable foreign key checks
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");

        // Hapus semua data
        $conn->query("TRUNCATE TABLE pembayaran");
        $conn->query("TRUNCATE TABLE riwayat_kunjungan");
        $conn->query("TRUNCATE TABLE antrian");

        // Enable foreign key checks
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        $message = "✅ Semua data berhasil direset! (Antrian, Riwayat, Pembayaran)";
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Reset Hanya Antrian Aktif
if (isset($_POST['reset_antrian'])) {
    try {
        // Disable foreign key checks
        $conn->query("SET FOREIGN_KEY_CHECKS = 0");

        // Hapus pembayaran yang terkait dengan antrian aktif
        $conn->query("DELETE FROM pembayaran WHERE status_bayar = 'pending'");

        // Hapus antrian aktif
        $conn->query("DELETE FROM antrian");

        // Enable foreign key checks
        $conn->query("SET FOREIGN_KEY_CHECKS = 1");

        // Reset auto increment
        $conn->query("ALTER TABLE antrian AUTO_INCREMENT = 1");

        $message = "✅ Antrian aktif berhasil direset! (Riwayat tetap tersimpan)";
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Reset Hanya Pembayaran Pending
if (isset($_POST['reset_pembayaran'])) {
    try {
        $conn->query("DELETE FROM pembayaran WHERE status_bayar = 'pending'");
        $message = "✅ Pembayaran pending berhasil dihapus!";
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Ambil statistik
$stats = [
    'antrian_aktif' => $conn->query("SELECT COUNT(*) as c FROM antrian")->fetch_assoc()['c'],
    'pembayaran_pending' => $conn->query("SELECT COUNT(*) as c FROM pembayaran WHERE status_bayar = 'pending'")->fetch_assoc()['c'],
    'riwayat' => $conn->query("SELECT COUNT(*) as c FROM riwayat_kunjungan")->fetch_assoc()['c']
];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Sistem</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>♻️ RESET SISTEM</h1>

        <?php if ($message): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="warning-box">
            ⚠️ <strong>PERHATIAN!</strong><br>
            Operasi reset tidak dapat dibatalkan. Pastikan Anda sudah backup data jika diperlukan.
        </div>

        <!-- Statistik Data -->
        <div class="stats-box" style="margin: 30px 0;">
            <div class="stat-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>Antrian Aktif</h3>
                <div class="number"><?= $stats['antrian_aktif'] ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Pembayaran Pending</h3>
                <div class="number"><?= $stats['pembayaran_pending'] ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Riwayat Tersimpan</h3>
                <div class="number"><?= $stats['riwayat'] ?></div>
            </div>
        </div>

        <!-- Reset Antrian Aktif -->
        <form method="POST" onsubmit="return confirm('⚠️ Yakin reset ANTRIAN AKTIF? Ini akan menghapus:\n- Semua antrian yang belum selesai\n- Pembayaran pending\n\nRiwayat kunjungan TETAP tersimpan.')">
            <div class="card">
                <h3>🔄 Reset Antrian Aktif</h3>
                <p style="color: #666;">Menghapus semua antrian yang belum selesai dan pembayaran pending. Riwayat kunjungan tetap tersimpan.</p>
                <ul style="text-align: left; margin: 15px 0; color: #666;">
                    <li>✅ Nomor antrian kembali ke 1</li>
                    <li>✅ Semua antrian aktif dihapus</li>
                    <li>✅ Pembayaran pending dihapus</li>
                    <li>❌ Riwayat TIDAK dihapus</li>
                </ul>
                <button type="submit" name="reset_antrian" class="btn danger">
                    ♻️ Reset Antrian Aktif (<?= $stats['antrian_aktif'] ?> data)
                </button>
            </div>
        </form>

        <!-- Reset Pembayaran Pending -->
        <form method="POST" onsubmit="return confirm('Yakin hapus semua pembayaran pending?')">
            <div class="card">
                <h3>💳 Reset Pembayaran Pending</h3>
                <p style="color: #666;">Menghapus hanya pembayaran yang statusnya pending (belum lunas).</p>
                <button type="submit" name="reset_pembayaran" class="btn danger">
                    🗑️ Hapus Pembayaran Pending (<?= $stats['pembayaran_pending'] ?> data)
                </button>
            </div>
        </form>

        <!-- Reset Semua Data -->
        <form method="POST" onsubmit="return confirm('⛔ YAKIN RESET SEMUA DATA?\n\nIni akan menghapus:\n✗ Semua antrian\n✗ Semua riwayat kunjungan\n✗ Semua pembayaran\n\n⚠️ TIDAK BISA DIBATALKAN!')">
            <div class="card" style="border: 3px solid #dc3545;">
                <h3 style="color: #dc3545;">⛔ RESET SEMUA DATA</h3>
                <p style="color: #dc3545; font-weight: bold;">PERINGATAN: Ini akan menghapus SEMUA data termasuk riwayat kunjungan!</p>
                <ul style="text-align: left; margin: 15px 0; color: #dc3545;">
                    <li>✗ Semua antrian aktif</li>
                    <li>✗ Semua riwayat kunjungan</li>
                    <li>✗ Semua data pembayaran</li>
                    <li>✗ Total: <?= $stats['antrian_aktif'] + $stats['riwayat'] ?> data akan dihapus</li>
                </ul>
                <button type="submit" name="reset_all" class="btn danger" style="background: #dc3545; font-size: 18px; padding: 20px;">
                    🗑️ RESET SEMUA DATA (<?= $stats['antrian_aktif'] + $stats['riwayat'] ?> data)
                </button>
            </div>
        </form>

        <div class="button-group" style="margin-top: 30px;">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>
</body>

</html>