<?php
include 'koneksi.php';

if(isset($_POST['register'])){
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $nama_safe = mysqli_real_escape_string($conn, $nama);
    $username_safe = mysqli_real_escape_string($conn, $username);
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $cek = mysqli_query($conn, "SELECT * FROM users WHERE username='$username_safe'");

    if(mysqli_num_rows($cek) > 0){
        $error = 'Username sudah digunakan.';
    } else {
        mysqli_query($conn, "INSERT INTO users VALUES(NULL, '$nama_safe', '$username_safe', '$password_hash', 'user')");
        $success = 'Registrasi berhasil. Silakan login.';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar | Perpustakaan Digital</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1f2937, #1cc88a);
        }
        .register-card {
            max-width: 460px;
            margin: 64px auto;
            border-radius: 18px;
        }
        .register-card .card-body {
            padding: 32px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-lg register-card">
            <div class="card-body">
                <h2 class="card-title mb-3">Daftar Akun Baru</h2>
                <p class="text-muted mb-4">Buat akun user untuk meminjam dan melihat koleksi buku.</p>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= $error; ?></div>
                <?php endif; ?>
                <?php if(isset($success)): ?>
                    <div class="alert alert-success" role="alert"><?= $success; ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" class="form-control" placeholder="Masukkan nama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" name="register" class="btn btn-success w-100">Daftar</button>
                </form>

                <div class="text-center mt-4">
                    <span class="text-muted">Sudah punya akun?</span>
                    <a href="login.php">Login</a>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
