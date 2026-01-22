<?php
// ============================================
// FILE: scanner.php
// ============================================
?>
<?php require_once 'db.php';

$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['barcode'])) {
    $barcode = $conn->real_escape_string($_POST['barcode']);
    $hasil = $conn->query("SELECT * FROM antrian WHERE barcode = '$barcode'")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Scanner Barcode</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>📷 SCANNER BARCODE</h1>

        <form method="POST">
            <label>Scan atau Ketik Barcode</label>
            <input type="text" name="barcode" placeholder="RSA-YYYYMMDD-XXXXX" autofocus required>
            <button type="submit" class="btn primary">🔍 Cari</button>
        </form>

        <?php if ($hasil): ?>
            <div class="card">
                <h2>✅ Data Ditemukan</h2>
                <p><strong>Nomor:</strong> <?= $hasil['nomor_antrian'] ?></p>
                <p><strong>Nama:</strong> <?= $hasil['nama_pasien'] ?: '<i>Belum diisi</i>' ?></p>
                <p><strong>Poli:</strong> <?= $hasil['poli_tujuan'] ?: '-' ?></p>
                <p><strong>Status:</strong> <?= $hasil['status'] ?></p>
                <p><strong>Skip:</strong> <?= $hasil['skip_count'] ?> kali</p>
            </div>
        <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <div class="error-box">❌ Barcode tidak ditemukan!</div>
        <?php endif; ?>

        <a href="index.php" class="btn">⬅️ Kembali</a>
    </div>
</body>

</html>