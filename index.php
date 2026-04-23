<?php
include 'koneksi.php';

// LOGIN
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

            if($data['role']=='admin'){
                header("Location: admin/dashboard.php");
            } else {
                header("Location: user/dashboard.php");
            }
            exit;
        }
    }

    $error = "Login gagal!";
}

// REGISTER
if(isset($_POST['register'])){
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $nama_safe = mysqli_real_escape_string($conn, $nama);
    $username_safe = mysqli_real_escape_string($conn, $username);
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    $cek = mysqli_query($conn,"SELECT * FROM users WHERE username='$username_safe'");

    if(mysqli_num_rows($cek)>0){
        $error = "Username sudah digunakan!";
    } else {
        mysqli_query($conn,"INSERT INTO users VALUES(NULL,'$nama_safe','$username_safe','$password_hash','user')");
        $success = "Registrasi berhasil! Silakan login.";
    }
}

// AMBIL DATA BUKU
$buku = mysqli_query($conn,"SELECT * FROM buku LIMIT 6");
?>

<!DOCTYPE html>
<html>
<head>
<title>Perpustakaan Digital</title>

<!-- BOOTSTRAP OFFLINE -->
<link rel="stylesheet" href="assets/css/bootstrap.min.css">

<style>
body {
    background: #f5f6fa;
}
.card-hover:hover {
    transform: scale(1.02);
    transition: 0.3s;
}
</style>

</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-dark bg-dark px-4">
    <span class="navbar-brand">Perpustakaan Digital</span>
</nav>

<div class="container mt-4">

<div class="row">

<!-- LEFT: BUKU -->
<div class="col-md-7">
    <h4 class="mb-3">Koleksi Buku</h4>

    <div class="row">

    <?php while($b = mysqli_fetch_assoc($buku)) { ?>
        <div class="col-md-6 mb-3">
            <div class="card card-hover shadow-sm p-3">
                <h5><?= $b['judul']; ?></h5>
                <p class="text-muted"><?= $b['penulis']; ?></p>
                <span class="badge bg-primary">Stok: <?= $b['stok']; ?></span>
            </div>
        </div>
    <?php } ?>

    </div>
</div>

<!-- RIGHT: LOGIN / REGISTER -->
<div class="col-md-5">

<div class="card shadow p-4">

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#login">Login</button>
    </li>
    <li class="nav-item">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#register">Register</button>
    </li>
</ul>

<div class="tab-content">

<!-- LOGIN -->
<div class="tab-pane fade show active" id="login">

<?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>

<form method="POST">
    <input class="form-control mb-2" name="username" placeholder="Username" required>
    <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>

    <button class="btn btn-success w-100" name="login">Login</button>
</form>

</div>

<!-- REGISTER -->
<div class="tab-pane fade" id="register">

<?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>

<form method="POST">
    <input class="form-control mb-2" name="nama" placeholder="Nama" required>
    <input class="form-control mb-2" name="username" placeholder="Username" required>
    <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>

    <button class="btn btn-primary w-100" name="register">Daftar</button>
</form>

</div>

</div>

</div>
</div>

</div>

</div>

<!-- JS OFFLINE -->
<script src="assets/js/bootstrap.bundle.min.js"></script>

</body>
</html>