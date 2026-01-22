<?php
// ============================================
// FILE: pengaturan.php
// ============================================
?>
<?php require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $waktu_skip = (int)$_POST['waktu_skip'];
    $max_skip = (int)$_POST['max_skip'];

    $conn->query("UPDATE konfigurasi SET nilai = '$waktu_skip' WHERE nama_setting = 'waktu_skip_detik'");
    $conn->query("UPDATE konfigurasi SET nilai = '$max_skip' WHERE nama_setting = 'max_skip_count'");

    $message = "✅ Pengaturan berhasil disimpan!";
}

$config = [];
$result = $conn->query("SELECT * FROM konfigurasi");
while ($row = $result->fetch_assoc()) {
    $config[$row['nama_setting']] = $row['nilai'];
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Pengaturan Sistem</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>⚙️ PENGATURAN SISTEM</h1>

        <?php if (isset($message)): ?>
            <div class="success-box"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="card">
                <label>Waktu Skip Otomatis (detik)</label>
                <input type="number" name="waktu_skip" value="<?= $config['waktu_skip_detik'] ?>" min="60" max="600" required>
                <p style="color: #666; font-size: 14px;">Antrian akan di-skip otomatis jika tidak respons dalam waktu ini</p>

                <label>Maksimal Skip per Antrian</label>
                <input type="number" name="max_skip" value="<?= $config['max_skip_count'] ?>" min="1" max="10" required>
                <p style="color: #666; font-size: 14px;">Setelah mencapai limit ini, antrian akan diprioritaskan</p>

                <button type="submit" class="btn primary">💾 Simpan Pengaturan</button>
            </div>
        </form>

        <a href="index.php" class="btn">⬅️ Kembali</a>
    </div>
</body>

</html>