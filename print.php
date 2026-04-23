<?php
include '../../koneksi.php';

// stok terbanyak
$stok = mysqli_query($conn, "SELECT * FROM buku ORDER BY stok DESC LIMIT 10");

// paling sering dipinjam
$populer = mysqli_query($conn, "
SELECT buku.judul, buku.penulis, buku.penerbit, COUNT(transaksi.buku_id) as total
FROM transaksi
JOIN buku ON transaksi.buku_id = buku.id
GROUP BY transaksi.buku_id
ORDER BY total DESC
LIMIT 10
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Buku - Lirapus</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        h3 {
            text-align: center;
            margin-bottom: 30px;
            color: #2c3e50;
        }
        h4 {
            margin-top: 30px;
            margin-bottom: 15px;
            color: #34495e;
            border-bottom: 2px solid #3498db;
            padding-bottom: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        th {
            background-color: #f8f9fa;
            font-weight: bold;
            color: #2c3e50;
        }
        tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        tr:hover {
            background-color: #e9ecef;
        }
        .no-data {
            text-align: center;
            padding: 20px;
            color: #6c757d;
            font-style: italic;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
        }
        @media print {
            body {
                margin: 0;
                padding: 15px;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

<h3>Laporan Rekap Buku Lirapus</h3>
<p style="text-align: center; margin-bottom: 30px;">Tanggal: <?= date('d/m/Y H:i:s') ?></p>

<h4> Buku dengan Stok Terbanyak</h4>
<table>
    <thead>
        <tr>
            <th style="width: 5%">No</th>
            <th style="width: 40%">Judul Buku</th>
            <th style="width: 25%">Penulis</th>
            <th style="width: 20%">Penerbit</th>
            <th style="width: 10%">Stok</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        $stok_data = mysqli_fetch_all($stok, MYSQLI_ASSOC);
        if(count($stok_data) > 0) {
            foreach($stok_data as $s) {
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($s['judul']) ?></td>
            <td><?= htmlspecialchars($s['penulis']) ?></td>
            <td><?= htmlspecialchars($s['penerbit']) ?></td>
            <td><strong><?= $s['stok'] ?></strong></td>
        </tr>
        <?php
            }
        } else {
        ?>
        <tr>
            <td colspan="5" class="no-data">Tidak ada data buku</td>
        </tr>
        <?php } ?>
    </tbody>
</table>

<h4>⭐ Buku Paling Banyak Disukai User (Paling Sering Dipinjam)</h4>
<table>
    <thead>
        <tr>
            <th style="width: 5%">No</th>
            <th style="width: 35%">Judul Buku</th>
            <th style="width: 25%">Penulis</th>
            <th style="width: 20%">Penerbit</th>
            <th style="width: 15%">Jumlah Peminjaman</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        $populer_data = mysqli_fetch_all($populer, MYSQLI_ASSOC);
        if(count($populer_data) > 0) {
            foreach($populer_data as $p) {
        ?>
        <tr>
            <td><?= $no++ ?></td>
            <td><?= htmlspecialchars($p['judul']) ?></td>
            <td><?= htmlspecialchars($p['penulis']) ?></td>
            <td><?= htmlspecialchars($p['penerbit']) ?></td>
            <td><strong><?= $p['total'] ?> kali</strong></td>
        </tr>
        <?php
            }
        } else {
        ?>
        <tr>
            <td colspan="5" class="no-data">Belum ada data peminjaman</td>
        </tr>
        <?php } ?>
    </tbody>
</table>

<div class="footer">
    <p>Laporan ini dibuat secara otomatis oleh Sistem Lirapus</p>
    <p>Dicetak pada: <?= date('d F Y, H:i:s') ?></p>
</div>

<script>
window.print();
</script>

</body>
</html>