<?php
session_start();
if (isset($_SESSION['login'])) {
    header("Location: dashboard.php");
    exit;
}
include 'koneksi.php';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query($conn, "SELECT * FROM users WHERE username='$username' AND password='$password'");
    if (mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        $_SESSION['login']        = true;
        $_SESSION['nama_petugas'] = $data['nama_petugas'];
        $_SESSION['role']         = $data['role'];
        header("Location: dashboard.php");
        exit;
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - Sistem Informasi Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(rgba(0, 0, 0, 0.35), rgba(0, 0, 0, 0.35)), 
                        url('assets/bg-login.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            image-rendering: pixelated;
            image-rendering: crisp-edges;
        }
        .login-card {
            width: 100%;
            max-width: 360px;
            border-radius: 10px;
            border: 1px solid #0d6efd;
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
        }
    </style>
</head>
<body>
    <div class="card login-card bg-white p-4">
        <div class="text-center mb-3">
            <img src="assets/logo.png" alt="Logo Klinik" class="rounded mb-2" style="width: 50px; height: 50px; object-fit: cover;">
            <h4 class="mb-0 text-primary fw-bold">Login Klinik ATARIS</h4>
        </div>
        <?php if (isset($error)) : ?>
            <div class="alert alert-danger py-2 small text-center"><?= $error; ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label small fw-semibold">Username</label>
                <input type="text" name="username" class="form-control form-control-sm" placeholder="admin / user" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label small fw-semibold">Password</label>
                <input type="password" name="password" class="form-control form-control-sm" placeholder="Masukkan password" required>
            </div>
            <button type="submit" name="login" class="btn btn-primary btn-sm w-100 py-2 fw-semibold">Masuk</button>
        </form>
    </div>
</body>
</html>