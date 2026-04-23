<?php
include '../koneksi.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'user') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user']['id'];

// Get filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'semua';
$search = isset($_GET['search']) ? $_GET['search'] : '';

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$records_per_page = 10;
$offset = ($page - 1) * $records_per_page;

// Build query based on filter
$query = "
    SELECT t.*, b.judul, b.cover
    FROM transaksi t
    JOIN buku b ON t.buku_id = b.id
    WHERE t.user_id = $user_id
";

if(!empty($search)){
    $query .= " AND b.judul LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}

switch($filter) {
    case 'mingguan':
        $query .= " AND YEARWEEK(t.tanggal_pinjam, 1) = YEARWEEK(CURDATE(), 1)";
        break;
    case 'bulanan':
        $query .= " AND MONTH(t.tanggal_pinjam) = MONTH(CURDATE()) AND YEAR(t.tanggal_pinjam) = YEAR(CURDATE())";
        break;
    case 'dipinjam':
        $query .= " AND t.status = 'pinjam'";
        break;
    case 'dikembalikan':
        $query .= " AND t.status = 'kembali'";
        break;
    case 'terlambat':
        $query .= " AND t.status = 'kembali' AND t.tanggal_kembali > t.tanggal_pinjam";
        break;
}

$count_query = "
    SELECT COUNT(*)
    FROM transaksi t
    JOIN buku b ON t.buku_id = b.id
    WHERE t.user_id = $user_id
";

if(!empty($search)){
    $count_query .= " AND b.judul LIKE '%" . mysqli_real_escape_string($conn, $search) . "%'";
}

switch($filter) {
    case 'mingguan':
        $count_query .= " AND YEARWEEK(t.tanggal_pinjam, 1) = YEARWEEK(CURDATE(), 1)";
        break;
    case 'bulanan':
        $count_query .= " AND MONTH(t.tanggal_pinjam) = MONTH(CURDATE()) AND YEAR(t.tanggal_pinjam) = YEAR(CURDATE())";
        break;
    case 'dipinjam':
        $count_query .= " AND t.status = 'pinjam'";
        break;
    case 'dikembalikan':
        $count_query .= " AND t.status = 'kembali'";
        break;
    case 'terlambat':
        $count_query .= " AND t.status = 'kembali' AND t.tanggal_kembali > t.tanggal_pinjam";
        break;
}

$count_result = mysqli_query($conn, $count_query);
$total_records = mysqli_fetch_assoc($count_result)['COUNT(*)'];
$total_pages = ceil($total_records / $records_per_page);

$query .= " ORDER BY t.tanggal_pinjam DESC LIMIT $records_per_page OFFSET $offset";

$data = mysqli_query($conn, $query);

// Get statistics
$stats = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(CASE WHEN status = 'pinjam' THEN 1 END) as dipinjam,
        COUNT(CASE WHEN status = 'kembali' THEN 1 END) as dikembalikan,
        COUNT(CASE WHEN status = 'kembali' AND tanggal_kembali > tanggal_pinjam THEN 1 END) as terlambat
    FROM transaksi
    WHERE user_id = $user_id
"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Peminjaman - Lirapus</title>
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
                <h3 class="mb-3">Riwayat Peminjaman</h3>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center border-primary">
                            <div class="card-body">
                                <h5 class="card-title text-primary"><?= $stats['dipinjam'] ?></h5>
                                <p class="card-text">Sedang Dipinjam</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-success">
                            <div class="card-body">
                                <h5 class="card-title text-success"><?= $stats['dikembalikan'] ?></h5>
                                <p class="card-text">Sudah Dikembalikan</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-danger">
                            <div class="card-body">
                                <h5 class="card-title text-danger"><?= $stats['terlambat'] ?></h5>
                                <p class="card-text">Terlambat</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center border-info">
                            <div class="card-body">
                                <h5 class="card-title text-info"><?= $stats['dipinjam'] + $stats['dikembalikan'] ?></h5>
                                <p class="card-text">Total Transaksi</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filter Buttons -->
                <div class="mb-3">
                    <strong>Filter:</strong>
                    <a href="?filter=semua&search=<?= urlencode($search) ?>" class="btn btn-outline-primary btn-sm <?= $filter == 'semua' ? 'active' : '' ?>">Semua</a>
                    <a href="?filter=mingguan&search=<?= urlencode($search) ?>" class="btn btn-outline-primary btn-sm <?= $filter == 'mingguan' ? 'active' : '' ?>">Mingguan</a>
                    <a href="?filter=bulanan&search=<?= urlencode($search) ?>" class="btn btn-outline-primary btn-sm <?= $filter == 'bulanan' ? 'active' : '' ?>">Bulanan</a>
                    <a href="?filter=dipinjam&search=<?= urlencode($search) ?>" class="btn btn-outline-warning btn-sm <?= $filter == 'dipinjam' ? 'active' : '' ?>">Sedang Dipinjam</a>
                    <a href="?filter=dikembalikan&search=<?= urlencode($search) ?>" class="btn btn-outline-success btn-sm <?= $filter == 'dikembalikan' ? 'active' : '' ?>">Sudah Dikembalikan</a>
                    <a href="?filter=terlambat&search=<?= urlencode($search) ?>" class="btn btn-outline-danger btn-sm <?= $filter == 'terlambat' ? 'active' : '' ?>">Terlambat</a>
                </div>

                <!-- Search Bar -->
                <div class="mb-3">
                    <form method="GET" class="d-flex" style="max-width: 400px;">
                        <input type="hidden" name="filter" value="<?= $filter ?>">
                        <input type="text" name="search" class="form-control me-2" placeholder="Cari berdasarkan judul buku" value="<?= htmlspecialchars($search) ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                    </form>
                </div>

                <?php if(mysqli_num_rows($data) > 0): ?>
                    <div class="row">
                        <?php while($row = mysqli_fetch_assoc($data)):
                            // Calculate status and overdue info
                            $status_text = $row['status'] === 'kembali' ? 'Dikembalikan' : 'Dipinjam';
                            $status_class = $row['status'] === 'kembali' ? 'success' : 'warning';
                            $keterangan = '-';

                            if($row['status'] === 'pinjam') {
                                $today = new DateTime();
                                $return_date = new DateTime($row['tanggal_kembali']);
                                $interval = $today->diff($return_date);
                                $days = $interval->days;

                                if($interval->invert) {
                                    $keterangan = "Terlambat $days hari";
                                    $status_class = 'danger';
                                } else {
                                    $keterangan = "$days hari lagi";
                                }
                            } elseif($row['status'] === 'kembali' && $row['tanggal_kembali'] > $row['tanggal_pinjam']) {
                                $pinjam_date = new DateTime($row['tanggal_pinjam']);
                                $return_date = new DateTime($row['tanggal_kembali']);
                                $interval = $pinjam_date->diff($return_date);
                                $days = $interval->days;
                                $keterangan = "Terlambat $days hari";
                                $status_class = 'danger';
                            }
                        ?>
                            <div class="col-md-6 mb-4">
                                <div class="card shadow-sm h-100">
                                    <div class="row g-0 h-100">
                                        <div class="col-md-4">
                                            <?php if(!empty($row['cover']) && file_exists(dirname(__DIR__) . '/uploads/' . $row['cover'])): ?>
                                                <img src="../uploads/<?= htmlspecialchars($row['cover']) ?>" class="img-fluid rounded-start h-100" alt="Cover" style="object-fit: cover;">
                                            <?php else: ?>
                                                <div class="bg-secondary text-white d-flex align-items-center justify-content-center h-100">
                                                    <span>No Cover</span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-md-8">
                                            <div class="card-body d-flex flex-column h-100">
                                                <h5 class="card-title"><?= htmlspecialchars($row['judul']) ?></h5>
                                                <div class="mb-2">
                                                    <span class="badge bg-<?= $status_class ?>">
                                                        <?= $status_text ?>
                                                    </span>
                                                    <?php if($keterangan !== '-'): ?>
                                                        <span class="badge bg-light text-dark ms-1">
                                                            <?= $keterangan ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <p class="card-text mb-1">
                                                    <strong>Tanggal Pinjam:</strong> <?= date('d/m/Y', strtotime($row['tanggal_pinjam'])) ?>
                                                </p>
                                                <p class="card-text mb-1">
                                                    <strong>Batas Kembali:</strong> <?= date('d/m/Y', strtotime($row['tanggal_kembali'])) ?>
                                                </p>
                                                <?php if($row['status'] === 'kembali' && $row['tanggal_kembali']): ?>
                                                    <p class="card-text mb-0">
                                                        <strong>Tanggal Kembali:</strong> <?= date('d/m/Y', strtotime($row['tanggal_kembali'])) ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info text-center" role="alert">
                        <h4 class="alert-heading">Tidak Ada Data</h4>
                        <p>Tidak ada riwayat peminjaman dengan filter yang dipilih.</p>
                        <hr>
                        <a href="?filter=semua" class="btn btn-primary">Lihat Semua Riwayat</a>
                        <a href="buku.php" class="btn btn-success ms-2">Pinjam Buku Sekarang</a>
                    </div>
                <?php endif; ?>

                <?php if ($total_pages > 1): ?>
                <nav aria-label="Pagination" class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page - 1 ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>" aria-label="Previous">
                                    <span aria-hidden="true">&laquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>

                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <li class="page-item">
                                <a class="page-link" href="?page=<?= $page + 1 ?>&filter=<?= $filter ?>&search=<?= urlencode($search) ?>" aria-label="Next">
                                    <span aria-hidden="true">&raquo;</span>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>

                <div class="mt-4">
                    <a href="dashboard.php" class="btn btn-secondary">← Kembali ke Dashboard</a>
                    <?php if($stats['dipinjam'] > 0): ?>
                        <a href="kembali.php" class="btn btn-warning ms-2">Kembalikan Buku</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>