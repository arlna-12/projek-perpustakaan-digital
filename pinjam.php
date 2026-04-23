<?php
include '../koneksi.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$id_buku = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$error = '';
$success = '';

// Check if book exists and is available
if($id_buku > 0) {
    $book_check = mysqli_query($conn, "SELECT * FROM buku WHERE id = $id_buku");
    $book = mysqli_fetch_assoc($book_check);

    if(!$book) {
        $error = 'Buku tidak ditemukan!';
    } elseif($book['stok'] <= 0) {
        $error = 'Buku tidak tersedia (stok habis)!';
    } else {
        // Check if user already borrowed this book and hasn't returned it
        $existing_loan = mysqli_query($conn, "
            SELECT id FROM transaksi
            WHERE user_id = $user_id
            AND buku_id = $id_buku
            AND status = 'pinjam'
        ");

        if(mysqli_num_rows($existing_loan) > 0) {
            $error = 'Anda sudah meminjam buku ini dan belum mengembalikannya!';
        } else {
            // Check if user has overdue books
            $overdue_check = mysqli_query($conn, "
                SELECT COUNT(*) as overdue_count FROM transaksi
                WHERE user_id = $user_id
                AND status = 'pinjam'
                AND tanggal_kembali < CURDATE()
            ");
            $overdue = mysqli_fetch_assoc($overdue_check)['overdue_count'];

            if($overdue > 0) {
                $error = 'Anda memiliki ' . $overdue . ' buku yang terlambat dikembalikan. Harap kembalikan terlebih dahulu!';
            } else {
                // Proceed with borrowing
                $tanggal_pinjam = date('Y-m-d');
                $tanggal_kembali = date('Y-m-d', strtotime('+7 days')); // Default 7 days loan

                $query = "INSERT INTO transaksi (user_id, buku_id, tanggal_pinjam, tanggal_kembali, status)
                         VALUES ($user_id, $id_buku, '$tanggal_pinjam', '$tanggal_kembali', 'pinjam')";

                if(mysqli_query($conn, $query)) {
                    // Update book stock
                    mysqli_query($conn, "UPDATE buku SET stok = stok - 1 WHERE id = $id_buku");
                    $success = 'Berhasil meminjam buku "' . htmlspecialchars($book['judul']) . '"!';
                } else {
                    $error = 'Gagal meminjam buku: ' . mysqli_error($conn);
                }
            }
        }
    }
} else {
    $error = 'ID buku tidak valid!';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pinjam Buku - Lirapus</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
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
                        <a class="nav-link" href="dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="buku.php">Daftar Buku</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="riwayat.php">Riwayat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger btn btn-danger btn-sm" href="../logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Pinjam Buku</h4>
                    </div>
                    <div class="card-body text-center">
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>Error!</strong> <?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <a href="buku.php" class="btn btn-secondary">← Kembali ke Daftar Buku</a>
                        <?php elseif($success): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <strong>Berhasil!</strong> <?= $success ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                            <div class="mt-3">
                                <p><strong>Detail Peminjaman:</strong></p>
                                <p>Tanggal Pinjam: <strong><?= date('d/m/Y') ?></strong></p>
                                <p>Tanggal Kembali: <strong><?= date('d/m/Y', strtotime('+7 days')) ?></strong></p>
                                <p class="text-muted">Harap kembalikan buku tepat waktu untuk menghindari denda.</p>
                            </div>
                            <div class="mt-3">
                                <a href="dashboard.php" class="btn btn-success me-2">Ke Dashboard</a>
                                <a href="buku.php" class="btn btn-primary">Pinjam Buku Lain</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>