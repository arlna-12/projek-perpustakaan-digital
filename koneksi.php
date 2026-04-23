<?php
$conn = mysqli_connect("localhost","root","","lirapus");

if(!$conn){
    die("Koneksi gagal: " . mysqli_connect_error());
}

session_start();
?>