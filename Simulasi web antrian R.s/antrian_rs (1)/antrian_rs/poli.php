<?php
require_once 'db.php';
autoSkipTimeout($conn);

$message = '';
$messageType = '';

// Proses Panggil - PENTING: Update waktu_dipanggil untuk trigger suara
if (isset($_POST['panggil'])) {
    $id = (int)$_POST['id'];

    // Update dengan waktu_dipanggil NOW() untuk trigger suara di monitor
    $conn->query("UPDATE antrian SET 
                  status = 'dipanggil',
                  loket = 'poli',
                  waktu_dipanggil = NOW(),
                  updated_at = NOW()
                  WHERE id = $id");

    // Get nomor antrian dan poli untuk suara
    $result = $conn->query("SELECT nomor_antrian, poli_tujuan FROM antrian WHERE id = $id");
    $row = $result->fetch_assoc();
    $nomor = $row['nomor_antrian'] ?? '';
    $poli = urlencode($row['poli_tujuan'] ?? '');
    
    // Redirect dengan parameter suara
    header("Location: poli.php?panggil_suara=$nomor&poli=$poli");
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

// Proses Selesai
if (isset($_POST['selesai'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE antrian SET 
                  status = 'menunggu', 
                  loket = 'farmasi', 
                  is_skipped = 0, 
                  waktu_dipanggil = NULL 
                  WHERE id = $id");
    $message = "✅ Selesai, dikirim ke Farmasi!";
    $messageType = 'success';
}

// Ambil daftar antrian poli
$result = $conn->query("SELECT * FROM antrian 
                        WHERE loket = 'poli' 
                        AND status != 'selesai' 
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
    <title>Poli Pemeriksaan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>🏥 POLI PEMERIKSAAN</h1>

        <?php if ($message): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="card">
                    <h2>
                        <?= $row['nomor_antrian'] ?> - <?= htmlspecialchars($row['nama_pasien']) ?>
                        <?php if ($row['skip_count'] > 0): ?>
                            <span class="badge badge-skip">Skip: <?= $row['skip_count'] ?>x</span>
                        <?php endif; ?>
                        <?php if ($row['status'] === 'dipanggil'): ?>
                            <span class="badge badge-new">DIPANGGIL</span>
                        <?php endif; ?>
                    </h2>

                    <p><strong>Poli:</strong> <?= htmlspecialchars($row['poli_tujuan']) ?></p>
                    <p><strong>No. Telepon:</strong> <?= htmlspecialchars($row['telepon']) ?></p>
                    <p><strong>Alamat:</strong> <?= htmlspecialchars($row['alamat']) ?></p>

                    <form method="POST">
                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                        <div class="button-group">
                            <?php if ($row['status'] !== 'dipanggil'): ?>
                                <button type="submit" name="panggil" class="btn primary">
                                    📣 Panggil Pasien
                                </button>
                            <?php else: ?>
                                <button type="submit" name="selesai" class="btn primary">
                                    ✅ Selesai (Kirim ke Farmasi)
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
                ℹ️ Belum ada pasien di Poli.
            </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>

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
                const poli = urlParams.get('poli');
                if (nomorPanggil) {
                    // Hapus parameter dari URL tanpa reload
                    window.history.replaceState({}, document.title, window.location.pathname);
                    // Putar suara dengan delay untuk memastikan voices loaded
                    setTimeout(() => {
                        speak(`Nomor antrian ${nomorPanggil}, silakan menuju Poli ${poli || ''}`);
                    }, 300);
                }
            });
        }
    </script>
</body>

</html>