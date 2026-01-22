<?php
// Matikan error display untuk production (opsional)
// error_reporting(E_ALL & ~E_WARNING);

require_once 'db.php';

// Auto-skip saat halaman dibuka
autoSkipTimeout($conn);

$message = '';
$messageType = '';

// Proses Panggil
if (isset($_POST['panggil'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE antrian SET 
                  status = 'dipanggil',
                  loket = 'resepsionis',
                  waktu_dipanggil = NOW(),
                  is_skipped = 0
                  WHERE id = $id");
    
    // Get nomor antrian untuk suara
    $result = $conn->query("SELECT nomor_antrian FROM antrian WHERE id = $id");
    $nomor = $result->fetch_assoc()['nomor_antrian'] ?? '';
    
    // Redirect dengan parameter suara
    header("Location: resepsionis.php?panggil_suara=$nomor");
    exit;
}

// Proses Skip Manual
if (isset($_POST['skip'])) {
    $id = (int)$_POST['id'];
    $conn->query("UPDATE antrian SET 
                  is_skipped = 1,
                  skip_count = skip_count + 1,
                  status = 'menunggu',
                  loket = 'resepsionis',
                  waktu_dipanggil = NULL
                  WHERE id = $id");
    $message = "⏭️ Antrian di-skip manual.";
    $messageType = 'warning';

    // Redirect untuk refresh
    header("Location: resepsionis.php");
    exit;
}

// Proses Simpan Data
if (isset($_POST['simpan'])) {
    $id = (int)$_POST['id'];
    $nama = $conn->real_escape_string(trim($_POST['nama']));
    $alamat = $conn->real_escape_string(trim($_POST['alamat']));
    $telepon = $conn->real_escape_string(trim($_POST['telepon']));
    $poli = $conn->real_escape_string($_POST['poli']);

    // Validasi input
    if (empty($nama) || empty($alamat) || empty($telepon) || empty($poli)) {
        $message = "❌ Semua field harus diisi!";
        $messageType = 'error';
    } else {
        $conn->query("UPDATE antrian SET 
                      nama_pasien = '$nama',
                      alamat = '$alamat',
                      telepon = '$telepon',
                      poli_tujuan = '$poli',
                      status = 'menunggu',
                      loket = 'poli',
                      is_skipped = 0,
                      waktu_dipanggil = NULL
                      WHERE id = $id");

        $message = "✅ Data pasien berhasil disimpan dan dikirim ke Poli $poli!";
        $messageType = 'success';
    }
}

// Ambil antrian
$antrian = null;

// 1. Cek yang sedang dipanggil
$current = $conn->query("SELECT * FROM antrian 
                         WHERE status = 'dipanggil' 
                         AND loket = 'resepsionis'
                         AND nama_pasien IS NULL
                         AND skip_count < " . MAX_SKIP . "
                         ORDER BY waktu_dipanggil DESC 
                         LIMIT 1");

if ($current && $current->num_rows > 0) {
    $antrian = $current->fetch_assoc();
} else {
    // 2. Ambil antrian berikutnya yang belum di-skip
    $next = $conn->query("SELECT * FROM antrian 
                          WHERE status = 'menunggu'
                          AND nama_pasien IS NULL
                          AND (loket IS NULL OR loket = 'resepsionis')
                          AND is_skipped = 0
                          AND skip_count < " . MAX_SKIP . "
                          ORDER BY id ASC 
                          LIMIT 1");

    if ($next && $next->num_rows > 0) {
        $antrian = $next->fetch_assoc();
    } else {
        // 3. Ambil yang di-skip tapi belum max
        $skipped = $conn->query("SELECT * FROM antrian 
                                 WHERE status = 'menunggu'
                                 AND nama_pasien IS NULL
                                 AND loket = 'resepsionis'
                                 AND is_skipped = 1
                                 AND skip_count < " . MAX_SKIP . "
                                 ORDER BY skip_count ASC, id ASC 
                                 LIMIT 1");
        if ($skipped && $skipped->num_rows > 0) {
            $antrian = $skipped->fetch_assoc();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resepsionis / Pendaftaran</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>💁 RESEPSIONIS / PENDAFTARAN</h1>

        <?php if ($message): ?>
            <div class="<?= $messageType ?>-box">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if ($antrian): ?>
            <div class="card">
                <h2>
                    Nomor Antrian: <?= $antrian['nomor_antrian'] ?>
                    <?php if ($antrian['skip_count'] > 0): ?>
                        <span class="badge badge-skip">Skip: <?= $antrian['skip_count'] ?>x</span>
                    <?php endif; ?>
                </h2>

                <p><strong>Waktu Ambil:</strong> <?= date('d/m/Y H:i:s', strtotime($antrian['waktu_ambil'])) ?></p>
                <p><strong>Status:</strong> <span class="badge badge-new"><?= strtoupper($antrian['status']) ?></span></p>

                <?php if ($antrian['status'] === 'dipanggil' && $antrian['waktu_dipanggil']): ?>
                    <div class="timer-box" id="timerBox">
                        ⏱️ Waktu tersisa: <span id="countdown">menghitung...</span>
                    </div>

                    <script>
                        const antrianId = <?= $antrian['id'] ?>;
                        const waktuSkip = <?= WAKTU_SKIP ?>;

                        let serverInterval = null;
                        let localInterval = null;
                        let lastRemaining = waktuSkip;
                        let isProcessing = false;

                        async function checkServer() {
                            if (isProcessing) return;

                            try {
                                const response = await fetch(`api/get_timer.php?id=${antrianId}&t=${Date.now()}`);
                                const data = await response.json();

                                if (data.should_reload || data.skipped || data.max_skip_reached) {
                                    isProcessing = true;
                                    stopAllTimers();

                                    if (data.skipped) {
                                        showNotification('⏭️ Antrian di-skip otomatis!');
                                    } else if (data.max_skip_reached) {
                                        showNotification('❌ Antrian dibatalkan (max skip)');
                                    }

                                    setTimeout(() => {
                                        window.location.href = 'resepsionis.php';
                                    }, 1500);
                                    return;
                                }

                                if (data.success && !data.error) {
                                    lastRemaining = data.remaining;
                                    updateDisplay(lastRemaining);
                                }

                            } catch (error) {
                                console.error('Timer error:', error);
                            }
                        }

                        function updateDisplay(seconds) {
                            const countdownEl = document.getElementById('countdown');
                            const timerBox = document.getElementById('timerBox');

                            if (!countdownEl || isProcessing) return;

                            if (seconds <= 0) {
                                countdownEl.textContent = 'WAKTU HABIS!';
                                timerBox.classList.add('warning');

                                if (!isProcessing) {
                                    isProcessing = true;
                                    checkServer();
                                }
                                return;
                            }

                            const minutes = Math.floor(seconds / 60);
                            const secs = seconds % 60;
                            countdownEl.textContent = minutes + ':' + secs.toString().padStart(2, '0');

                            if (seconds < 60) {
                                timerBox.classList.add('warning');
                            }
                        }

                        function localCountdown() {
                            if (lastRemaining > 0 && !isProcessing) {
                                lastRemaining--;
                                updateDisplay(lastRemaining);
                            }
                        }

                        function showNotification(message) {
                            const notif = document.createElement('div');
                            notif.style.cssText = `
                        position: fixed;
                        top: 20px;
                        right: 20px;
                        background: #f8d7da;
                        color: #721c24;
                        padding: 15px 25px;
                        border-radius: 10px;
                        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
                        z-index: 9999;
                        font-weight: bold;
                    `;
                            notif.textContent = message;
                            document.body.appendChild(notif);
                        }

                        function stopAllTimers() {
                            if (serverInterval) {
                                clearInterval(serverInterval);
                                serverInterval = null;
                            }
                            if (localInterval) {
                                clearInterval(localInterval);
                                localInterval = null;
                            }
                        }

                        function startTimers() {
                            checkServer();
                            serverInterval = setInterval(checkServer, 2000);
                            localInterval = setInterval(localCountdown, 1000);
                        }

                        startTimers();
                        window.addEventListener('beforeunload', stopAllTimers);
                    </script>
                <?php endif; ?>

                <form method="POST" onsubmit="return confirmAction(event)">
                    <input type="hidden" name="id" value="<?= $antrian['id'] ?>">

                    <?php if ($antrian['status'] === 'dipanggil'): ?>
                        <label>Nama Pasien *</label>
                        <input type="text" name="nama" required autofocus>

                        <label>Alamat *</label>
                        <textarea name="alamat" rows="3" required></textarea>

                        <label>No Telepon *</label>
                        <input type="tel" name="telepon" required>

                        <label>Poli Tujuan *</label>
                        <select name="poli" required>
                            <option value="">-- Pilih Poli --</option>
                            <option value="Umum">Poli Umum</option>
                            <option value="Gigi">Poli Gigi</option>
                            <option value="Anak">Poli Anak</option>
                            <option value="Mata">Poli Mata</option>
                            <option value="THT">Poli THT</option>
                        </select>

                        <div class="button-group">
                            <button type="submit" name="simpan" class="btn primary">
                                💾 Simpan & Kirim ke Poli
                            </button>
                            <button type="submit" name="skip" class="btn danger">
                                ⏭️ Skip Manual
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="button-group">
                            <button type="submit" name="panggil" class="btn primary">
                                📣 Panggil Pasien
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        <?php else: ?>
            <div class="info-box">
                ℹ️ Tidak ada antrian baru untuk pendaftaran.
            </div>
        <?php endif; ?>

        <div class="button-group">
            <a href="index.php" class="btn">⬅️ Kembali</a>
            <a href="resepsionis.php" class="btn primary">🔄 Refresh</a>
        </div>
    </div>

    <script>
        function confirmAction(e) {
            if (e.submitter && e.submitter.name === 'skip') {
                return confirm('Yakin ingin skip antrian ini?');
            }
            return true;
        }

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
                        speak(`Nomor antrian ${nomorPanggil}, silakan menuju Resepsionis`);
                    }, 300);
                }
            });
        }
    </script>
</body>

</html>