<?php
include '../../koneksi.php';

if(!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin'){
    header('Location: ../login.php');
    exit;
}

$id = (int)$_GET['id'] ?? 0;

// Verify member exists and is not admin
$check = mysqli_query($conn, "SELECT id, role FROM users WHERE id=$id AND role='user'");
if(mysqli_num_rows($check) > 0) {
    // Check if member has active transactions
    $check_transactions = mysqli_query($conn, "SELECT id FROM transaksi WHERE user_id=$id AND status='pinjam'");
    if(mysqli_num_rows($check_transactions) > 0) {
        // Redirect with error message
        header("Location: index.php?error=member_has_active_loans");
        exit;
    }

    mysqli_query($conn, "DELETE FROM users WHERE id=$id AND role='user'");
}

header("Location: index.php?success=1");
exit;
?>