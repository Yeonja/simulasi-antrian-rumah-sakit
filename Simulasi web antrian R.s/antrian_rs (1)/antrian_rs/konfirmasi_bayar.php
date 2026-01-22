<?php
require_once 'db.php';

$message = '';
$messageType = '';
$pembayaran = null;

// Ambil kode bayar dari URL
$kode = isset($_GET['kode']) ? $conn->real_escape_string($_GET['kode']) : '';

if (empty($kode)) {
    $message = "❌ Kode pembayaran tidak ditemukan!";
    $messageType = 'error';
} else {
    // Cari data pembayaran
    $result = $conn->query("SELECT * FROM pembayaran WHERE kode_bayar = '$kode'");
    
    if ($result && $result->num_rows > 0) {
        $pembayaran = $result->fetch_assoc();
        
        // Cek apakah sudah lunas
        if ($pembayaran['status_bayar'] === 'lunas') {
            $message = "✅ Pembayaran ini sudah LUNAS!";
            $messageType = 'success';
        } elseif ($pembayaran['status_bayar'] === 'batal') {
            $message = "❌ Pembayaran ini sudah DIBATALKAN!";
            $messageType = 'error';
        }
    } else {
        $message = "❌ Data pembayaran tidak ditemukan!";
        $messageType = 'error';
    }
}

// Proses konfirmasi pembayaran
if (isset($_POST['konfirmasi']) && $pembayaran && $pembayaran['status_bayar'] === 'pending') {
    $id = (int)$pembayaran['id'];
    $metode = $conn->real_escape_string($_POST['metode_bayar']);
    
    // Update status bayar
    $conn->query("UPDATE pembayaran SET 
                  status_bayar = 'lunas',
                  metode_bayar = '$metode',
                  waktu_bayar = NOW()
                  WHERE id = $id");
    
    // Update riwayat
    $conn->query("UPDATE riwayat_kunjungan SET 
                  status_bayar = 'lunas' 
                  WHERE nomor_antrian = {$pembayaran['nomor_antrian']}");
    
    // Redirect untuk refresh data
    header("Location: konfirmasi_bayar.php?kode=$kode&success=1");
    exit;
}

// Cek jika ada success parameter
if (isset($_GET['success']) && $_GET['success'] == '1') {
    $message = "✅ Pembayaran berhasil dikonfirmasi! Terima kasih.";
    $messageType = 'success';
    // Re-fetch data
    if ($kode) {
        $result = $conn->query("SELECT * FROM pembayaran WHERE kode_bayar = '$kode'");
        if ($result && $result->num_rows > 0) {
            $pembayaran = $result->fetch_assoc();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 500px;
            text-align: center;
        }

        .payment-info {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 30px;
            border-radius: 15px;
            margin: 20px 0;
        }

        .nominal-besar {
            font-size: 42px;
            font-weight: bold;
            margin: 20px 0;
        }

        .kode-bayar {
            font-size: 18px;
            background: rgba(255, 255, 255, 0.2);
            padding: 10px 20px;
            border-radius: 8px;
            margin: 10px 0;
            letter-spacing: 1px;
        }

        .status-badge {
            display: inline-block;
            padding: 10px 25px;
            border-radius: 30px;
            font-size: 18px;
            font-weight: bold;
            margin: 20px 0;
        }

        .status-lunas {
            background: #28a745;
            color: white;
        }

        .status-pending {
            background: #ffc107;
            color: #000;
        }

        .status-batal {
            background: #dc3545;
            color: white;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>💳 Konfirmasi Pembayaran</h1>

        <?php if ($message): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($pembayaran): ?>
            <div class="payment-info">
                <h2 style="margin-bottom: 20px;">🏥 RS Antrian</h2>
                
                <p style="font-size: 18px; margin-bottom: 10px;">
                    <strong>No. Antrian:</strong> <?= $pembayaran['nomor_antrian'] ?>
                </p>
                
                <p style="font-size: 20px; margin-bottom: 15px;">
                    <strong><?= htmlspecialchars($pembayaran['nama_pasien']) ?></strong>
                </p>
                
                <div class="kode-bayar">
                    <?= $pembayaran['kode_bayar'] ?>
                </div>
                
                <div class="nominal-besar">
                    Rp <?= number_format($pembayaran['nominal'], 0, ',', '.') ?>
                </div>
                
                <div class="status-badge status-<?= $pembayaran['status_bayar'] ?>">
                    <?= strtoupper($pembayaran['status_bayar']) ?>
                </div>
            </div>

            <?php if ($pembayaran['status_bayar'] === 'pending'): ?>
                <div class="card">
                    <h3>Pilih Metode Pembayaran</h3>
                    <form method="POST">
                        <select name="metode_bayar" required style="width: 100%; padding: 15px; font-size: 18px; margin: 15px 0; border-radius: 10px; border: 2px solid #667eea;">
                            <option value="">-- Pilih Metode --</option>
                            <option value="Tunai">💵 Tunai</option>
                            <option value="QRIS">📱 QRIS</option>
                            <option value="BPJS">🏥 BPJS</option>
                        </select>
                        
                        <button type="submit" name="konfirmasi" class="btn primary" style="width: 100%; padding: 20px; font-size: 20px;">
                            ✅ Konfirmasi Pembayaran
                        </button>
                    </form>
                </div>
            <?php elseif ($pembayaran['status_bayar'] === 'lunas'): ?>
                <div class="success-box">
                    <strong>✅ Pembayaran Sudah Lunas</strong><br>
                    Metode: <?= $pembayaran['metode_bayar'] ?><br>
                    Waktu: <?= $pembayaran['waktu_bayar'] ? date('d/m/Y H:i', strtotime($pembayaran['waktu_bayar'])) : '-' ?>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="error-box">
                Tidak dapat menemukan data pembayaran.<br>
                Pastikan Anda scan QR Code yang benar.
            </div>
        <?php endif; ?>

        <div class="button-group" style="margin-top: 30px;">
            <a href="index.php" class="btn">⬅️ Kembali ke Menu Utama</a>
        </div>
    </div>
</body>

</html>
