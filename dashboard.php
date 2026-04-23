<?php
include '../koneksi.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

// Get user statistics
$user_id = $_SESSION['user']['id'];
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(CASE WHEN status = 'pinjam' THEN 1 END) as dipinjam,
        COUNT(CASE WHEN status = 'kembali' THEN 1 END) as dikembalikan,
        COUNT(*) as total_transaksi
    FROM transaksi
    WHERE user_id = $user_id
"));

// Check for overdue books
$overdue_query = mysqli_query($conn, "
    SELECT COUNT(*) as overdue_count
    FROM transaksi
    WHERE user_id = $user_id
    AND status = 'pinjam'
    AND tanggal_kembali < CURDATE()
");
$overdue = mysqli_fetch_assoc($overdue_query)['overdue_count'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard User - Lirapus</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <style>
        .stat-card { text-align: center; padding: 20px; border-left: 4px solid; margin-bottom: 20px; }
        .stat-card.borrowed { border-color: #3498db; background-color: #ecf0f1; }
        .stat-card.returned { border-color: #2ecc71; background-color: #d5f4e6; }
        .stat-card.total { border-color: #e74c3c; background-color: #fadbd8; }
        .stat-number { font-size: 32px; font-weight: bold; }
        .alert-overdue { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-expand-lg navbar-dark bg-success">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">Lirapus</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="buku.php">Daftar Buku</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php">Riwayat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-bold" href="kembali.php">
                            Kembalikan Buku (<?= $stats['dipinjam'] ?>)
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger btn btn-danger btn-sm" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <h2 class="mb-3">Selamat datang, <?= htmlspecialchars($_SESSION['user']['nama']); ?>!</h2>

                <?php if($overdue > 0): ?>
                    <div class="alert alert-overdue alert-dismissible fade show" role="alert">
                        <strong>Peringatan!</strong> Anda memiliki <?= $overdue ?> buku yang terlambat dikembalikan.
                        <a href="kembali.php" class="alert-link">Kembalikan sekarang</a>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card stat-card borrowed">
                            <div class="stat-number text-primary">
                                <?= $stats['dipinjam'] ?>
                            </div>
                            <p class="mb-0">Buku Dipinjam</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card returned">
                            <div class="stat-number text-success">
                                <?= $stats['dikembalikan'] ?>
                            </div>
                            <p class="mb-0">Buku Dikembalikan</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stat-card total">
                            <div class="stat-number text-danger">
                                <?= $stats['total_transaksi'] ?>
                            </div>
                            <p class="mb-0">Total Transaksi</p>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Pinjam Buku</h5>
                            </div>
                            <div class="card-body">
                                <p>Lihat koleksi buku yang tersedia dan pinjam buku favorit Anda.</p>
                                <a href="buku.php" class="btn btn-primary">Lihat Daftar Buku</a>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Riwayat Peminjaman</h5>
                            </div>
                            <div class="card-body">
                                <p>Lihat semua riwayat peminjaman dan pengembalian buku Anda.</p>
                                <a href="riwayat.php" class="btn btn-success">Lihat Riwayat</a>
                            </div>
                        </div>
                    </div>
                </div>

                <?php if($stats['dipinjam'] > 0): ?>
                    <div class="row mt-4">
                        <div class="col-12">
                            <div class="card shadow-sm">
                                <div class="card-header bg-warning text-dark">
                                    <h5 class="mb-0">Buku yang Sedang Dipinjam</h5>
                                </div>
                                <div class="card-body">
                                    <p>Anda memiliki <?= $stats['dipinjam'] ?> buku yang sedang dipinjam.</p>
                                    <a href="kembali.php" class="btn btn-warning">Kembalikan Buku</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>