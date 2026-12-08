<?php
$host = "localhost";
$user = "root";
$pass = ""; // Default password MySQL di Laragon adalah kosong
$db   = "db_klinik";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>