<?php
session_start();

// 1. Cek login
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

// 2. Tolak akses jika bukan admin
if ($_SESSION['role'] != 'admin') {
    echo "<script>alert('Akses ditolak! Anda login sebagai User.'); window.location='index.php';</script>";
    exit;
}

include 'koneksi.php';

$id = mysqli_real_escape_string($conn, $_GET['id']);

// Hapus file foto lampiran di folder uploads jika ada
$cek = mysqli_fetch_assoc(mysqli_query($conn, "SELECT foto_rm FROM rekam_medis WHERE id_rm = '$id'"));
if (!empty($cek['foto_rm']) && file_exists('uploads/' . $cek['foto_rm'])) {
    unlink('uploads/' . $cek['foto_rm']);
}

mysqli_query($conn, "DELETE FROM rekam_medis WHERE id_rm = '$id'");

header("Location: index.php");
exit;
?>