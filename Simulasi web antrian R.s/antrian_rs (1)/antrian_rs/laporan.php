<?php
require_once 'db.php';

// Statistik pembayaran
$total_pendapatan = $conn->query("SELECT SUM(nominal) as total 
                                   FROM pembayaran 
                                   WHERE status_bayar = 'lunas' 
                                   AND DATE(waktu_bayar) = CURDATE()")->fetch_assoc()['total'] ?? 0;

$jumlah_transaksi = $conn->query("SELECT COUNT(*) as c 
                                  FROM pembayaran 
                                  WHERE status_bayar = 'lunas' 
                                  AND DATE(waktu_bayar) = CURDATE()")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Laporan & Statistik</title>
    <link rel="stylesheet" href="assets/style.css">
</head>

<body>
    <div class="container">
        <h1>📊 LAPORAN & STATISTIK</h1>

        <!-- Statistik Pembayaran -->
        <h2>💰 Laporan Pembayaran Hari Ini</h2>
        <div class="stats-box">
            <div class="stat-item" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                <h3>Total Pendapatan</h3>
                <div class="number" style="font-size: 32px;">Rp <?= number_format($total_pendapatan, 0, ',', '.') ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Jumlah Transaksi</h3>
                <div class="number"><?= $jumlah_transaksi ?></div>
            </div>
            <div class="stat-item" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Rata-rata per Transaksi</h3>
                <div class="number" style="font-size: 28px;">
                    Rp <?= $jumlah_transaksi > 0 ? number_format($total_pendapatan / $jumlah_transaksi, 0, ',', '.') : 0 ?>
                </div>
            </div>
        </div>

        <!-- Detail Pembayaran -->
        <h2>💳 Detail Pembayaran Hari Ini</h2>
        <table>
            <thead>
                <tr>
                    <th>Kode Bayar</th>
                    <th>No. Antrian</th>
                    <th>Nama Pasien</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $bayar = $conn->query("SELECT * FROM pembayaran 
                                       WHERE status_bayar = 'lunas' 
                                       AND DATE(waktu_bayar) = CURDATE() 
                                       ORDER BY waktu_bayar DESC");
                if ($bayar->num_rows > 0):
                    while ($row = $bayar->fetch_assoc()): ?>
                        <tr>
                            <td><strong><?= $row['kode_bayar'] ?></strong></td>
                            <td><?= $row['nomor_antrian'] ?></td>
                            <td><?= $row['nama_pasien'] ?></td>
                            <td><strong style="color: #28a745;">Rp <?= number_format($row['nominal'], 0, ',', '.') ?></strong></td>
                            <td><?= $row['metode_bayar'] ?></td>
                            <td><?= date('H:i:s', strtotime($row['waktu_bayar'])) ?></td>
                        </tr>
                    <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="6">Belum ada pembayaran hari ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Antrian yang Di-Skip -->
        <h2 style="margin-top: 40px;">⏭️ Antrian yang Di-Skip</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Poli</th>
                    <th>Status</th>
                    <th>Skip</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $skip = $conn->query("SELECT * FROM antrian WHERE skip_count > 0 ORDER BY skip_count DESC");
                if ($skip->num_rows > 0):
                    while ($row = $skip->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['nomor_antrian'] ?></td>
                            <td><?= $row['nama_pasien'] ?: '-' ?></td>
                            <td><?= $row['poli_tujuan'] ?: '-' ?></td>
                            <td><?= $row['status'] ?></td>
                            <td><span class="badge badge-skip"><?= $row['skip_count'] ?>x</span></td>
                        </tr>
                    <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="5">Tidak ada antrian yang di-skip</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Riwayat Kunjungan -->
        <h2 style="margin-top: 40px;">📋 Riwayat Kunjungan Hari Ini</h2>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Poli</th>
                    <th>Waktu Selesai</th>
                    <th>Pembayaran</th>
                    <th>Status Bayar</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $riwayat = $conn->query("SELECT * FROM riwayat_kunjungan 
                                         WHERE DATE(waktu_selesai) = CURDATE() 
                                         ORDER BY waktu_selesai DESC");
                if ($riwayat->num_rows > 0):
                    while ($row = $riwayat->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['nomor_antrian'] ?></td>
                            <td><?= $row['nama_pasien'] ?></td>
                            <td><?= $row['poli_tujuan'] ?></td>
                            <td><?= date('H:i', strtotime($row['waktu_selesai'])) ?></td>
                            <td><strong>Rp <?= number_format($row['nominal_bayar'], 0, ',', '.') ?></strong></td>
                            <td>
                                <?php if ($row['status_bayar'] === 'lunas'): ?>
                                    <span class="badge badge-new">LUNAS</span>
                                <?php else: ?>
                                    <span class="badge badge-skip">BELUM</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile;
                else: ?>
                    <tr>
                        <td colspan="6">Belum ada riwayat kunjungan hari ini</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <a href="index.php" class="btn">⬅️ Kembali</a>
    </div>
</body>

</html>