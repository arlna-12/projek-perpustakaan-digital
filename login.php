<?php
include 'koneksi.php';

if(isset($_SESSION['user'])){
    if($_SESSION['user']['role'] === 'admin'){
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit;
}

if(isset($_POST['login'])){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $username_safe = mysqli_real_escape_string($conn, $username);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username_safe' LIMIT 1");
    $data = mysqli_fetch_assoc($query);

    if($data){
        $storedPassword = $data['password'];
        $authenticated = false;

        if(password_verify($password, $storedPassword)){
            $authenticated = true;
        } elseif(strlen($storedPassword) === 32 && md5($password) === $storedPassword) {
            $authenticated = true;
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($conn, "UPDATE users SET password='$newHash' WHERE id=" . intval($data['id']));
            $data['password'] = $newHash;
        }

        if($authenticated){
            $_SESSION['user'] = $data;

            if($data['role'] === 'admin'){
                header('Location: admin/dashboard.php');
            } else {
                header('Location: user/dashboard.php');
            }
            exit;
        }
    }

    $error = 'Username atau password salah.';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Lirapus</title>
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1f2937, #1cc88a);
        }
        .login-card {
            max-width: 440px;
            margin: 64px auto;
            border-radius: 18px;
        }
        .login-card .card-body {
            padding: 32px;
        }
        .brand-title {
            letter-spacing: 1px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="card shadow-lg login-card">
            <div class="card-body">
                <h2 class="card-title mb-3 brand-title text-center mt-4">Lirapus</h2>
                <p class="text-muted mb-4 text-center mt-4">Silahkan Login!</p>

                <?php if(isset($error)): ?>
                    <div class="alert alert-danger" role="alert"><?= $error; ?></div>
                <?php endif; ?>

                <form method="POST" novalidate>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                    </div>
                    <button type="submit" name="login" class="btn btn-primary w-100">Masuk</button>
                </form>

                <div class="text-center mt-4">
                    <span class="text-muted">Belum punya akun?</span>
                    <a href="register.php">Daftar sekarang</a>
                </div>
                <div class="text-center mt-2">
                    <a href="admin/login.php">Login khusus admin</a>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>