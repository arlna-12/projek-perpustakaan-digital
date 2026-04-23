<?php
include '../koneksi.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];
$error = '';
$success = '';

// Handle book return
if(isset($_POST['kembalikan']) && isset($_POST['transaksi_id'])) {
    $transaksi_id = (int)$_POST['transaksi_id'];

    // Get transaction data
    $trans_query = mysqli_query($conn, "
        SELECT t.*, b.judul, b.id as buku_id
        FROM transaksi t
        JOIN buku b ON t.buku_id = b.id
        WHERE t.id = $transaksi_id AND t.user_id = $user_id AND t.status = 'pinjam'
    ");
    $trans = mysqli_fetch_assoc($trans_query);

    if($trans) {
        // Update transaction status
        $update_query = "UPDATE transaksi SET
            status = 'kembali',
            tanggal_kembali = CURDATE()
            WHERE id = $transaksi_id";

        if(mysqli_query($conn, $update_query)) {
            // Restore book stock
            mysqli_query($conn, "UPDATE buku SET stok = stok + 1 WHERE id = " . $trans['buku_id']);
            $success = 'Berhasil mengembalikan buku "' . htmlspecialchars($trans['judul']) . '"!';
        } else {
            $error = 'Gagal mengembalikan buku: ' . mysqli_error($conn);
        }
    } else {
        $error = 'Data transaksi tidak ditemukan!';
    }
}

// Get user's borrowed books
$search = isset($_GET['search']) ? $_GET['search'] : '';
$query = "
    SELECT t.id, t.tanggal_pinjam, t.tanggal_kembali, b.judul, b.cover,
           DATEDIFF(CURDATE(), t.tanggal_kembali) as days_overdue
    FROM transaksi t
    JOIN buku b ON t.buku_id = b.id
    WHERE t.user_id = $user_id AND t.status = 'pinjam'
";
if(!empty($search)){
    $query .= " AND b.judul LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}
$query .= " ORDER BY t.tanggal_kembali ASC";
$borrowed_books = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kembalikan Buku - Lirapus</title>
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
                        <a class="nav-link" href="buku.php">Daftar Buku</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" aria-current="page" href="riwayat.php">Riwayat</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning fw-bold" href="kembali.php">
                            Kembalikan Buku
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
                <h3 class="mb-3">Kembalikan Buku</h3>

                <form method="GET" class="d-flex mb-3" style="max-width: 400px;">
                    <input type="text" name="search" class="form-control me-2" placeholder="Cari berdasarkan judul buku" value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary">Cari</button>
                </form>

                <?php if($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong>Error!</strong> <?= $error ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <strong>Berhasil!</strong> <?= $success ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if(mysqli_num_rows($borrowed_books) > 0): ?>
                    <div class="row">
                        <?php while($book = mysqli_fetch_assoc($borrowed_books)): ?>
                            <div class="col-md-6 mb-4">
                                <div class="card shadow-sm h-100">
                                    <div class="row g-0 h-100">
                                        <div class="col-md-4">
                                            <?php if(!empty($book['cover']) && file_exists(dirname(__DIR__) . '/uploads/' . $book['cover'])): ?>
                                                <img src="../uploads/<?= htmlspecialchars($book['cover']) ?>" class="img-fluid rounded-start h-100" alt="Cover" style="object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white d-flex align-items-center justify-content-center h-100">
                                                    <span>No Cover</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="card-body d-flex flex-column h-100">
                                                <h5 class="card-title"><?= htmlspecialchars($book['judul']) ?></h5>
                                                <p class="card-text mb-1">
                                                    <strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($book['tanggal_pinjam'])) ?>
                                                </p>
                                                <p class="card-text mb-1">
                                                    <strong>Batas Kembali:</strong> <?= date('d/m/Y', strtotime($book['tanggal_kembali'])) ?>
                                                </p>
                                                <p class="card-text mb-3">
                                                    <?php if($book['days_overdue'] > 0): ?>
                                                        <span class="badge bg-danger">Terlambat <?= $book['days_overdue'] ?> hari</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-info">Tersisa <?= abs($book['days_overdue']) ?> hari</span>
                                                    <?php endif; ?>
                                                </p>
                                                <div class="mt-auto">
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="transaksi_id" value="<?= $book['id'] ?>">
                                                        <button type="submit" name="kembalikan" class="btn btn-success w-100"
                                                                onclick="return confirm('Yakin ingin mengembalikan buku ini?')">
                                                            Kembalikan Buku
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center" role="alert">
                        <h4 class="alert-heading">Tidak Ada Buku Dipinjam</h4>
                        <p>Anda tidak memiliki buku yang sedang dipinjam saat ini.</p>
                        <hr>
                        <a href="buku.php" class="btn btn-primary">Pinjam Buku Sekarang</a>
                    </div>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="dashboard.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
                    <a href="riwayat.php" class="btn btn-info ms-2">Lihat Riwayat</a>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>