<?php
require_once 'db.php';

$message = '';
$messageType = '';

// Proses Bayar
if (isset($_POST['bayar'])) {
    $id = (int)$_POST['id'];
    $metode = $conn->real_escape_string($_POST['metode_bayar']);

    // Update status bayar
    $conn->query("UPDATE pembayaran SET 
                  status_bayar = 'lunas',
                  metode_bayar = '$metode',
                  waktu_bayar = NOW()
                  WHERE id = $id");

    // Update riwayat
    $data = $conn->query("SELECT nomor_antrian FROM pembayaran WHERE id = $id")->fetch_assoc();
    if ($data) {
        $conn->query("UPDATE riwayat_kunjungan SET 
                      status_bayar = 'lunas' 
                      WHERE nomor_antrian = {$data['nomor_antrian']}");
    }

    $message = "✅ Pembayaran berhasil dicatat sebagai LUNAS!";
    $messageType = 'success';
}

// Proses Batal
if (isset($_POST['batal'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE pembayaran SET status_bayar = 'batal' WHERE id = $id");
    $message = "❌ Pembayaran dibatalkan.";
    $messageType = 'warning';
}

// Ambil daftar pembayaran pending
$result = $conn->query("SELECT * FROM pembayaran 
                        WHERE status_bayar = 'pending' 
                        ORDER BY id ASC");

// Ambil riwayat pembayaran hari ini
$riwayat = $conn->query("SELECT * FROM pembayaran 
                         WHERE status_bayar IN ('lunas', 'batal')
                         AND DATE(waktu_dibuat) = CURDATE()
                         ORDER BY waktu_bayar DESC 
                         LIMIT 10");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        .payment-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin: 20px 0;
            text-align: center;
        }

        .qr-container {
            background: white;
            padding: 20px;
            border-radius: 10px;
            display: inline-block;
            margin: 20px 0;
        }

        .kode-bayar {
            font-size: 24px;
            font-weight: bold;
            background: rgba(255, 255, 255, 0.2);
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            letter-spacing: 2px;
        }

        .nominal-besar {
            font-size: 36px;
            font-weight: bold;
            margin: 15px 0;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>💳 PEMBAYARAN</h1>

        <?php if ($message): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <h2>Menunggu Pembayaran</h2>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="payment-card">
                    <h2 style="color: white;">🎫 Antrian #<?= $row['nomor_antrian'] ?></h2>
                    <h3 style="color: white;"><?= $row['nama_pasien'] ?></h3>

                    <div class="kode-bayar">
                        Kode: <?= $row['kode_bayar'] ?>
                    </div>

                    <div class="nominal-besar">
                        Rp <?= number_format($row['nominal'], 0, ',', '.') ?>
                    </div>

                    <!-- QR Code Container -->
                    <div class="qr-container">
                        <div id="qrcode-<?= $row['id'] ?>"></div>
                    </div>

                    <script>
                        // Generate URL untuk konfirmasi bayar
                        const baseUrl = window.location.origin + window.location.pathname.replace('pembayaran.php', '');
                        const konfirmasiUrl = baseUrl + 'konfirmasi_bayar.php?kode=<?= urlencode($row['kode_bayar']) ?>';
                        
                        new QRCode(document.getElementById("qrcode-<?= $row['id'] ?>"), {
                            text: konfirmasiUrl,
                            width: 200,
                            height: 200,
                            colorDark: "#000000",
                            colorLight: "#ffffff",
                            correctLevel: QRCode.CorrectLevel.H
                        });
                    </script>

                    <p style="margin-top: 20px; font-size: 14px; opacity: 0.9;">
                        📱 Scan QR Code untuk konfirmasi pembayaran<br>
                        atau tunjukkan kode di atas ke kasir
                    </p>


                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="info-box">
                ✅ Tidak ada pembayaran yang menunggu.
            </div>
        <?php endif; ?>

        <!-- Riwayat Pembayaran Hari Ini -->
        <h2 style="margin-top: 40px;">📊 Riwayat Pembayaran Hari Ini</h2>

        <?php if ($riwayat->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>No. Antrian</th>
                        <th>Nama</th>
                        <th>Nominal</th>
                        <th>Metode</th>
                        <th>Status</th>
                        <th>Waktu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $riwayat->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['kode_bayar'] ?></td>
                            <td><strong><?= $row['nomor_antrian'] ?></strong></td>
                            <td><?= $row['nama_pasien'] ?></td>
                            <td><strong>Rp <?= number_format($row['nominal'], 0, ',', '.') ?></strong></td>
                            <td><?= $row['metode_bayar'] ?: '-' ?></td>
                            <td>
                                <?php if ($row['status_bayar'] === 'lunas'): ?>
                                    <span class="badge badge-new">LUNAS</span>
                                <?php else: ?>
                                    <span class="badge badge-max">BATAL</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $row['waktu_bayar'] ? date('H:i', strtotime($row['waktu_bayar'])) : '-' ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="info-box">Belum ada riwayat pembayaran hari ini.</div>
        <?php endif; ?>

        <div class="button-group" style="margin-top: 30px;">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>
</body>

</html>