<?php
$halaman = basename($_SERVER['PHP_SELF']);
?>
<div class="d-flex flex-column flex-shrink-0 p-3 text-white" style="width: 240px; height: 100vh; position: sticky; top: 0; background-color: #0d6efd;">
    <!-- AREA LOGO KLINIK -->
    <a href="dashboard.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
        <img src="assets/logo.png" alt="Logo Klinik" class="rounded me-2" style="width: 40px; height: 40px; object-fit: cover; flex-shrink: 0;">
        <div>
            <span class="fs-5 fw-bold d-block lh-1">KLINIK ATARIS</span>
            <small class="text-white-50" style="font-size: 11px;">Lekas Sembuh :3</small>
        </div>
    </a>
    <hr class="border-light opacity-50">

    <!-- MENU NAVIGASI KIRI -->
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item mb-1">
            <a href="dashboard.php" class="nav-link <?= ($halaman == 'dashboard.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Dashboard
            </a>
        </li>
        <li class="nav-item mb-1">
            <a href="index.php" class="nav-link <?= ($halaman == 'index.php' || $halaman == 'tambah_rm.php' || $halaman == 'edit_rm.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Rekam Medis
            </a>
        </li>
        <li class="nav-item mb-1">
            <a href="pasien.php" class="nav-link <?= ($halaman == 'pasien.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Data Pasien
            </a>
        </li>
        <li class="nav-item mb-1">
            <a href="dokter.php" class="nav-link <?= ($halaman == 'dokter.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Data Dokter
            </a>
        </li>
        <li class="nav-item mb-1">
            <a href="katalog.php" class="nav-link <?= ($halaman == 'katalog.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Katalog Obat & Layanan
            </a>
        </li>
        <li class="nav-item mb-1">
            <a href="pembayaran.php" class="nav-link <?= ($halaman == 'pembayaran.php') ? 'active bg-white text-primary fw-bold' : 'text-white'; ?>">
                Pembayaran
            </a>
        </li>
    </ul>

    <hr class="border-light opacity-50">
    <!-- INFO PETUGAS, ROLE & LOGOUT -->
    <div class="small mb-2 text-white-50">
        Petugas: <strong class="text-white"><?= $_SESSION['nama_petugas']; ?></strong><br>
        Akses: <span class="badge bg-light text-primary text-uppercase"><?= $_SESSION['role'] ?? 'user'; ?></span>
    </div>
    <a href="logout.php" class="btn btn-outline-light btn-sm w-100">Logout</a>
</div>