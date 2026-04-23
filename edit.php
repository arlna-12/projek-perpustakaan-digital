<?php
include '../../koneksi.php';

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin'){
    header('Location: ../login.php');
    exit;
}

$id = (int)$_GET['id'] ?? 0;
$data = mysqli_query($conn, "SELECT * FROM users WHERE id=$id AND role='user'");
$row = mysqli_fetch_assoc($data);

if(!$row) {
    header('Location: index.php');
    exit;
}

$error = '';

if (isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = $_POST['password'];

    if(empty($nama) || empty($username)) {
        $error = 'Nama dan username harus diisi!';
    } else {
        // Check if username already exists (excluding current user)
        $check = mysqli_query($conn, "SELECT id FROM users WHERE username='$username' AND id != $id");
        if(mysqli_num_rows($check) > 0) {
            $error = 'Username sudah digunakan!';
        } else {
            if(!empty($password)) {
                // Update with new password
                if(strlen($password) < 6) {
                    $error = 'Password minimal 6 karakter!';
                } else {
                    $hashed_password = md5($password);
                    $query = "UPDATE users SET nama='$nama', username='$username', password='$hashed_password' WHERE id=$id AND role='user'";
                }
            } else {
                // Update without changing password
                $query = "UPDATE users SET nama='$nama', username='$username' WHERE id=$id AND role='user'";
            }

            if(empty($error) && mysqli_query($conn, $query)) {
                header("Location: index.php?success=1");
                exit;
            } elseif(empty($error)) {
                $error = 'Error: ' . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Anggota - Admin</title>
    <link rel="stylesheet" href="../../assets/css/bootstrap.min.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-dark px-3">
        <span class="navbar-brand">Admin Panel - Edit Anggota</span>
        <a href="../../logout.php" class="btn btn-danger">Logout</a>
    </nav>

    <div class="container mt-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">
                        <h4 class="mb-0">Edit Anggota</h4>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>Error!</strong> <?= $error ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <div class="mb-3">
                                <label for="nama" class="form-label">Nama Lengkap</label>
                                <input type="text" id="nama" name="nama" class="form-control" value="<?= htmlspecialchars($row['nama']) ?>" required>
                            </div>
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($row['username']) ?>" required>
                                <div class="form-text">Username harus unik</div>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">Password Baru (Opsional)</label>
                                <input type="password" id="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password" minlength="6">
                                <div class="form-text">Minimal 6 karakter. Kosongkan jika tidak ingin mengubah password</div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" name="update" class="btn btn-warning">Update</button>
                                <a href="index.php" class="btn btn-secondary">Kembali</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>