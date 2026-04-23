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

$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Count total records
$count_query = "SELECT COUNT(*) as total FROM buku";
if(!empty($search)){
    $count_query .= " WHERE judul LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' 
                     OR penulis LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' 
                     OR penerbit LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}
$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $records_per_page);

// Main query with pagination
$query = "SELECT * FROM buku";
if(!empty($search)){
    $query .= " WHERE judul LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' 
                OR penulis LIKE '%" . mysqli_real_escape_string($conn, $search) . "%' 
                OR penerbit LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}
$query .= " ORDER BY id DESC LIMIT $records_per_page OFFSET $offset";
$data = mysqli_query($conn, $query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Buku</title>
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
        <div class="row mb-3">
            <div class="col-12">
                <h3 class="mb-0">Daftar Buku</h3>
                <p class="text-muted">Pilih buku yang tersedia untuk dipinjam.</p>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-12">
                <form method="GET" class="d-flex" style="max-width: 400px;">
                    <input type="text" name="search" class="form-control me-2" placeholder="Cari berdasarkan judul, penulis, atau penerbit" value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-primary">Cari</button>
                </form>
            </div>
        </div>

        <div class="row">
            <?php while ($b = mysqli_fetch_assoc($data)) { ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100 shadow-sm">
                        <?php if(!empty($b['cover']) && file_exists(dirname(__DIR__) . '/uploads/' . $b['cover'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($b['cover']) ?>" class="card-img-top" alt="Cover <?= htmlspecialchars($b['judul']) ?>" style="height: 260px; object-fit: cover;">
                        <?php else: ?>
                            <div class="bg-secondary text-white d-flex align-items-center justify-content-center" style="height: 260px;">
                                <span>No Cover</span>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title"><?= htmlspecialchars($b['judul']) ?></h5>
                            <p class="card-text mb-1"><strong>Penulis:</strong> <?= htmlspecialchars($b['penulis']) ?></p>
                            <p class="card-text mb-1"><strong>Penerbit:</strong> <?= htmlspecialchars($b['penerbit']) ?></p>
                            <p class="card-text mb-2"><strong>Tahun:</strong> <?= $b['tahun'] ?> | <strong>Stok:</strong> <?= $b['stok'] ?></p>
                            <div class="mt-auto">
                                <?php if($b['stok'] > 0): ?>
                                    <a href="pinjam.php?id=<?= $b['id'] ?>" class="btn btn-primary w-100">Pinjam</a>
                                <?php else: ?>
                                    <button class="btn btn-outline-secondary w-100" disabled>Tidak Tersedia</button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php } ?>
        </div>

        <?php if ($total_pages > 1): ?>
        <nav aria-label="Pagination" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>" aria-label="Previous">
                            <span aria-hidden="true">&laquo;</span>
                        </a>
                    </li>
                <?php endif; ?>

                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>" aria-label="Next">
                            <span aria-hidden="true">&raquo;</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>