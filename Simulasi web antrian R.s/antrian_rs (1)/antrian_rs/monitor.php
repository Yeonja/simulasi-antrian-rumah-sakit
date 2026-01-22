<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Antrian</title>
    <link rel="stylesheet" href="assets/style.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            background: rgba(255, 255, 255, 0.95);
        }

        .calling-display {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            margin: 20px 0;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            animation: pulse 2s infinite;
        }

        .calling-number {
            font-size: 120px;
            font-weight: bold;
            text-shadow: 3px 3px 6px rgba(0, 0, 0, 0.3);
            margin: 20px 0;
        }

        .calling-location {
            font-size: 36px;
            margin-top: 20px;
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.02);
            }
        }

        table {
            font-size: 18px;
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        th {
            font-size: 20px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:hover {
            background: #f8f9fa;
        }

        tr.calling {
            background: #d1f2eb;
            animation: blink 1.5s infinite;
        }

        @keyframes blink {

            0%,
            100% {
                opacity: 1;
            }

            50% {
                opacity: 0.7;
            }
        }

        .badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-skip {
            background: #ffc107;
            color: #000;
        }

        .badge-new {
            background: #28a745;
            color: white;
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>📺 MONITOR ANTRIAN RUMAH SAKIT</h1>

        <!-- Display Panggilan Aktif -->
        <div id="callingDisplay" style="display: none;">
            <div class="calling-display">
                <div style="font-size: 24px; margin-bottom: 10px;">SEDANG DIPANGGIL</div>
                <div class="calling-number" id="callingNumber">-</div>
                <div class="calling-location" id="callingLocation">-</div>
            </div>
        </div>

        <!-- Statistik -->
        <div class="stats-box">
            <div class="stat-item" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                <h3>Total Hari Ini</h3>
                <div class="number" id="totalHariIni">0</div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Menunggu</h3>
                <div class="number" id="totalMenunggu">0</div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Di-Skip</h3>
                <div class="number" id="totalSkip">0</div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                <h3>Selesai</h3>
                <div class="number" id="totalSelesai">0</div>
            </div>
        </div>

        <!-- Tabel Antrian -->
        <table id="tabelAntrian">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama Pasien</th>
                    <th>Poli</th>
                    <th>Status</th>
                    <th>Loket</th>
                    <th>Skip</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="6" style="text-align: center; padding: 30px;">Memuat data...</td>
                </tr>
            </tbody>
        </table>

        <div class="button-group">
            <a href="index.php" class="btn">⬅️ Kembali</a>
        </div>
    </div>

    <script>
        let lastCalledId = null;
        let speechSupported = 'speechSynthesis' in window;

        // Fungsi Text-to-Speech
        function speak(text) {
            if (!speechSupported) {
                console.log('Text-to-Speech tidak didukung di browser ini');
                return;
            }

            // Cancel speech yang sedang berjalan
            speechSynthesis.cancel();

            // Buat utterance baru
            const msg = new SpeechSynthesisUtterance(text);
            msg.lang = "id-ID";
            msg.rate = 0.9; // Kecepatan bicara (0.1 - 10)
            msg.pitch = 1; // Nada suara (0 - 2)
            msg.volume = 1; // Volume (0 - 1)

            // Coba gunakan voice Indonesia jika tersedia
            const voices = speechSynthesis.getVoices();
            const indonesianVoice = voices.find(voice =>
                voice.lang.includes('id-ID') || voice.lang.includes('id')
            );
            if (indonesianVoice) {
                msg.voice = indonesianVoice;
            }

            // Speak
            speechSynthesis.speak(msg);
        }

        // Load voices (untuk beberapa browser yang perlu waktu load)
        if (speechSupported) {
            speechSynthesis.addEventListener('voiceschanged', () => {
                console.log('Voices loaded:', speechSynthesis.getVoices().length);
            });
        }

        // Fungsi load data dari server
        async function loadData() {
            try {
                const res = await fetch('api/get_monitor_data.php?t=' + Date.now());
                const data = await res.json();

                if (!data.success) {
                    console.error('Error loading data:', data);
                    return;
                }

                // Update statistik
                document.getElementById('totalHariIni').textContent = data.stats.total || 0;
                document.getElementById('totalMenunggu').textContent = data.stats.menunggu || 0;
                document.getElementById('totalSkip').textContent = data.stats.skip || 0;
                document.getElementById('totalSelesai').textContent = data.stats.selesai || 0;

                // Update tabel
                const tbody = document.querySelector('#tabelAntrian tbody');
                if (data.antrian && data.antrian.length > 0) {
                    tbody.innerHTML = data.antrian.map(a => `
                        <tr class="${a.status === 'dipanggil' ? 'calling' : ''}">
                            <td><strong>${a.nomor_antrian}</strong></td>
                            <td>${a.nama_pasien || '-'}</td>
                            <td>${a.poli_tujuan || '-'}</td>
                            <td>${a.status}</td>
                            <td>${a.loket || '-'}</td>
                            <td>${a.skip_count > 0 ? `<span class="badge badge-skip">${a.skip_count}x</span>` : '-'}</td>
                        </tr>
                    `).join('');
                } else {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align: center; padding: 30px;">Tidak ada antrian aktif</td></tr>';
                }

                // Update display panggilan & SUARA
                if (data.calling && data.calling.id) {
                    const calling = data.calling;
                    const displayDiv = document.getElementById('callingDisplay');

                    displayDiv.style.display = 'block';
                    document.getElementById('callingNumber').textContent = calling.nomor_antrian;

                    let lokasi = 'Resepsionis';
                    if (calling.loket === 'poli') {
                        lokasi = `Poli ${calling.poli_tujuan || ''}`;
                    } else if (calling.loket === 'farmasi') {
                        lokasi = 'Farmasi';
                    }
                    document.getElementById('callingLocation').textContent = `Menuju ${lokasi}`;

                    // PANGGIL SUARA jika ID+waktu berbeda (baru dipanggil)
                    // Gunakan kombinasi id + waktu_dipanggil untuk mendeteksi panggilan baru
                    const callKey = calling.id + '_' + calling.waktu_dipanggil;
                    if (callKey !== lastCalledId) {
                        lastCalledId = callKey;

                        // Delay sedikit untuk memastikan UI update dulu
                        setTimeout(() => {
                            const kalimat = `Nomor antrian ${calling.nomor_antrian}, silakan menuju ${lokasi}`;
                            console.log('Speaking:', kalimat);
                            speak(kalimat);
                        }, 500);
                    }
                } else {
                    document.getElementById('callingDisplay').style.display = 'none';
                }

            } catch (error) {
                console.error('Error:', error);
            }
        }

        // Load data pertama kali
        loadData();

        // Auto-refresh setiap 3 detik
        setInterval(loadData, 3000);

        // Test suara saat pertama kali load (opsional)
        setTimeout(() => {
            if (speechSupported) {
                console.log('Text-to-Speech ready');
            } else {
                console.warn('Text-to-Speech tidak didukung');
            }
        }, 1000);
    </script>
</body>

</html>