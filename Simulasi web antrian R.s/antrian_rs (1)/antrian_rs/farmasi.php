<?php
require_once 'db.php';
autoSkipTimeout($conn);

$message = '';
$messageType = '';
$redirect = false;

// Proses Panggil - PENTING: Update waktu_dipanggil untuk trigger suara
if (isset($_POST['panggil'])) {
    $id = (int)$_POST['id'];

    // Update dengan waktu_dipanggil NOW() untuk trigger suara di monitor
    $conn->query("UPDATE antrian SET 
                  status = 'dipanggil', 
                  loket = 'farmasi',
                  waktu_dipanggil = NOW(),
                  updated_at = NOW()
                  WHERE id = $id");

    // Get nomor antrian untuk suara
    $result = $conn->query("SELECT nomor_antrian FROM antrian WHERE id = $id");
    $nomor = $result->fetch_assoc()['nomor_antrian'] ?? '';
    
    // Redirect dengan parameter suara
    header("Location: farmasi.php?panggil_suara=$nomor");
    exit;
}

// Proses Skip
if (isset($_POST['skip'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE antrian SET 
                  is_skipped = 1, 
                  skip_count = skip_count + 1, 
                  status = 'menunggu', 
                  waktu_dipanggil = NULL 
                  WHERE id = $id");
    $message = "⏭️ Pasien di-skip.";
    $messageType = 'warning';
}

// Proses Selesai dengan Pembayaran
if (isset($_POST['selesai'])) {
    try {
        $id = (int)$_POST['id'];
        $nominal = isset($_POST['nominal_bayar']) ? (float)$_POST['nominal_bayar'] : 0;

        if ($nominal <= 0) {
            throw new Exception("Nominal pembayaran harus diisi!");
        }

        // Ambil data pasien
        $data = $conn->query("SELECT * FROM antrian WHERE id = $id")->fetch_assoc();

        if (!$data) {
            throw new Exception("Data antrian tidak ditemukan!");
        }

        // Generate kode bayar unik
        $kode_bayar = "PAY-" . date('Ymd') . "-" . str_pad($data['nomor_antrian'], 4, "0", STR_PAD_LEFT);

        // 1. Insert ke pembayaran
        $sql_bayar = "INSERT INTO pembayaran 
                      (antrian_id, nomor_antrian, nama_pasien, nominal, kode_bayar, status_bayar) 
                      VALUES (
                          0,
                          {$data['nomor_antrian']},
                          '" . $conn->real_escape_string($data['nama_pasien']) . "',
                          $nominal,
                          '$kode_bayar',
                          'pending'
                      )";

        if (!$conn->query($sql_bayar)) {
            throw new Exception("Error insert pembayaran: " . $conn->error);
        }

        // 2. Insert ke riwayat
        $sql_riwayat = "INSERT INTO riwayat_kunjungan 
                        (nomor_antrian, nama_pasien, poli_tujuan, waktu_masuk, waktu_selesai, total_skip, nominal_bayar, status_bayar) 
                        VALUES (
                            {$data['nomor_antrian']},
                            '" . $conn->real_escape_string($data['nama_pasien']) . "',
                            '" . $conn->real_escape_string($data['poli_tujuan']) . "',
                            '{$data['waktu_ambil']}',
                            NOW(),
                            {$data['skip_count']},
                            $nominal,
                            'belum'
                        )";

        if (!$conn->query($sql_riwayat)) {
            throw new Exception("Error insert riwayat: " . $conn->error);
        }

        // 3. Hapus dari antrian aktif
        if (!$conn->query("DELETE FROM antrian WHERE id = $id")) {
            throw new Exception("Error delete antrian: " . $conn->error);
        }

        // Set flag untuk auto-reload
        $redirect = true;
        $message = "✅ Pasien <strong>{$data['nama_pasien']}</strong> selesai! Kode: <strong>$kode_bayar</strong>";
        $messageType = 'success';
    } catch (Exception $e) {
        $message = "❌ Error: " . $e->getMessage();
        $messageType = 'error';
    }
}

// Ambil daftar antrian farmasi
$result = $conn->query("SELECT * FROM antrian 
                        WHERE loket = 'farmasi'
                        ORDER BY 
                            CASE WHEN status = 'dipanggil' THEN 0 ELSE 1 END,
                            CASE WHEN is_skipped = 0 THEN 0 ELSE 1 END,
                            skip_count ASC,
                            id ASC");
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farmasi</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>💊 FARMASI</h1>

        <?php if ($message && !$redirect): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="card">
                    <h2>
                        <?= $row['nomor_antrian'] ?> - <?= htmlspecialchars($row['nama_pasien']) ?>
                        <?php if ($row['skip_count'] > 0): ?>
                            <span class="badge badge-skip">Skip: <?= $row['skip_count'] ?>x</span>
                        <?php endif; ?>
                        <?php if ($row['status'] === 'dipanggil'): ?>
                            <span class="badge badge-new">SEDANG DIPANGGIL</span>
                        <?php endif; ?>
                    </h2>

                    <p><strong>Poli:</strong> <?= htmlspecialchars($row['poli_tujuan']) ?></p>
                    <p><strong>Alamat:</strong> <?= htmlspecialchars($row['alamat']) ?></p>
                    <p><strong>No. Telepon:</strong> <?= htmlspecialchars($row['telepon']) ?></p>

                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">

                        <?php if ($row['status'] === 'dipanggil'): ?>
                            <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 12px; margin: 20px 0;">
                                <label style="color: white; font-size: 18px; margin-bottom: 10px; display: block;">
                                    💰 Total Pembayaran
                                </label>
                                <input type="number"
                                    name="nominal_bayar"
                                    placeholder="Contoh: 150000"
                                    min="1000"
                                    step="1000"
                                    required
                                    autofocus
                                    style="font-size: 28px; font-weight: bold; color: #28a745; padding: 15px; width: 100%; border-radius: 8px; border: none;">
                                <p style="color: white; font-size: 14px; margin-top: 10px; opacity: 0.9;">
                                    💡 Tekan Enter atau klik tombol untuk proses
                                </p>
                            </div>
                        <?php endif; ?>

                        <div class="button-group">
                            <?php if ($row['status'] !== 'dipanggil'): ?>
                                <button type="submit" name="panggil" class="btn primary">
                                    📣 Panggil Pasien
                                </button>
                            <?php else: ?>
                                <button type="submit" name="selesai" class="btn" style="background: #28a745; font-size: 20px; padding: 20px;">
                                    ✅ Selesai & Proses Pembayaran
                                </button>
                                <button type="submit" name="skip" class="btn danger">
                                    ⏭️ Skip
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="info-box">
                ℹ️ Belum ada pasien di Farmasi.
            </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>

    <?php if ($redirect): ?>
        <script>
            setTimeout(function() {
                window.location.href = 'farmasi.php';
            }, 1500);
        </script>
    <?php endif; ?>

    <script>
        // Text-to-Speech
        function speak(text) {
            if (!('speechSynthesis' in window)) return;
            speechSynthesis.cancel();
            const msg = new SpeechSynthesisUtterance(text);
            msg.lang = "id-ID";
            msg.rate = 0.9;
            msg.pitch = 1;
            msg.volume = 1;
            const voices = speechSynthesis.getVoices();
            const idVoice = voices.find(v => v.lang.includes('id'));
            if (idVoice) msg.voice = idVoice;
            speechSynthesis.speak(msg);
        }

        // Load voices dan cek parameter suara
        if ('speechSynthesis' in window) {
            speechSynthesis.addEventListener('voiceschanged', () => {});
            
            // Cek parameter URL untuk trigger suara setelah halaman load
            window.addEventListener('load', function() {
                const urlParams = new URLSearchParams(window.location.search);
                const nomorPanggil = urlParams.get('panggil_suara');
                if (nomorPanggil) {
                    // Hapus parameter dari URL tanpa reload
                    window.history.replaceState({}, document.title, window.location.pathname);
                    // Putar suara dengan delay untuk memastikan voices loaded
                    setTimeout(() => {
                        speak(`Nomor antrian ${nomorPanggil}, silakan menuju Farmasi`);
                    }, 300);
                }
            });
        }
    </script>
</body>

</html>