<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$jml_pasien  = mysqli_num_rows(mysqli_query($conn, "SELECT id_pasien FROM pasien"));
$jml_dokter  = mysqli_num_rows(mysqli_query($conn, "SELECT id_dokter FROM dokter"));
$jml_rm      = mysqli_num_rows(mysqli_query($conn, "SELECT id_rm FROM rekam_medis"));
$jml_katalog = mysqli_num_rows(mysqli_query($conn, "SELECT id_katalog FROM katalog"));

$pemasukan_lunas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_harga), 0) AS total FROM pembayaran WHERE status_bayar = 'Lunas'"))['total'];
$tagihan_belum   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pembayaran WHERE status_bayar = 'Belum Lunas'"))['total'];

// Ambil 5 rekam medis terbaru
$rm_terbaru = mysqli_query($conn, "SELECT rm.tgl_periksa, p.nama_pasien, d.nama_dokter, rm.diagnosa 
                                   FROM rekam_medis rm
                                   JOIN pasien p ON rm.id_pasien = p.id_pasien
                                   JOIN dokter d ON rm.id_dokter = d.id_dokter
                                   ORDER BY rm.id_rm DESC LIMIT 5");

// Ambil daftar dokter praktik
$list_dokter = mysqli_query($conn, "SELECT nama_dokter, spesialis, jadwal_praktik, foto FROM dokter ORDER BY id_dokter ASC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <!-- Sidebar Kiri Biru -->
    <?php include 'sidebar.php'; ?>

    <!-- Konten Utama Kanan -->
    <div class="flex-grow-1 p-4">
        <div class="border-bottom pb-2 mb-4">
            <h4 class="text-primary mb-0">Dashboard Utama</h4>
            <small class="text-muted">Selamat datang kembali, <?= htmlspecialchars($_SESSION['nama_petugas']); ?></small>
        </div>

        <!-- 1. Kartu Statistik Datar -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <h6 class="text-muted mb-1 small">Total Pasien Terdaftar</h6>
                        <h2 class="text-primary fw-bold mb-0"><?= $jml_pasien; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <h6 class="text-muted mb-1 small">Total Dokter Praktik</h6>
                        <h2 class="text-primary fw-bold mb-0"><?= $jml_dokter; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <h6 class="text-muted mb-1 small">Total Rekam Medis</h6>
                        <h2 class="text-primary fw-bold mb-0"><?= $jml_rm; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card border-primary">
                    <div class="card-body">
                        <h6 class="text-muted mb-1 small">Item Katalog Obat/Layanan</h6>
                        <h2 class="text-primary fw-bold mb-0"><?= $jml_katalog; ?></h2>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kasir & Keuangan -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card border-success bg-white">
                    <div class="card-body py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold">Total Pemasukan Lunas</small>
                            <h5 class="text-success fw-bold mb-0">Rp <?= number_format($pemasukan_lunas, 0, ',', '.'); ?></h5>
                        </div>
                        <a href="pembayaran.php" class="btn btn-outline-success btn-sm">Buka Kasir</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-warning bg-white">
                    <div class="card-body py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold">Tagihan Belum Lunas</small>
                            <h5 class="text-warning fw-bold mb-0"><?= $tagihan_belum; ?> Transaksi</h5>
                        </div>
                        <a href="pembayaran.php" class="btn btn-outline-warning text-dark btn-sm">Cek Tagihan</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Shortcut -->
        <div class="card border-0 border-start border-primary border-4 bg-white mb-4">
            <div class="card-body py-3">
                <h6 class="fw-bold text-primary mb-1">Akses Cepat Sistem</h6>
                <p class="text-muted small mb-2">Gunakan tombol pintasan di bawah ini untuk mengelola data harian klinik.</p>
                <a href="tambah_rm.php" class="btn btn-primary btn-sm">+ Input Rekam Medis Baru</a>
                <a href="pasien.php" class="btn btn-outline-primary btn-sm">Kelola Data Pasien</a>
                <a href="katalog.php" class="btn btn-outline-primary btn-sm">Katalog Obat & Layanan</a>
                <a href="cetak_pdf.php" target="_blank" class="btn btn-outline-secondary btn-sm">Cetak Laporan PDF</a>
            </div>
        </div>

        <!-- 3. Dua Tabel Ringkasan Bawah -->
        <div class="row g-3 mb-4">
            <div class="col-md-7">
                <div class="card border-primary h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                        <strong class="text-primary small">Kunjungan Data Medis Terbaru</strong>
                        <a href="index.php" class="small text-decoration-none">Lihat Semua &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-sm mb-0 small">
                            <thead class="table-primary">
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Pasien</th>
                                    <th>Dokter</th>
                                    <th>Diagnosa</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($rm_terbaru) > 0) : ?>
                                    <?php while ($r = mysqli_fetch_assoc($rm_terbaru)) : ?>
                                    <tr>
                                        <td><?= $r['tgl_periksa']; ?></td>
                                        <td><?= $r['nama_pasien']; ?></td>
                                        <td><?= $r['nama_dokter']; ?></td>
                                        <td><?= $r['diagnosa']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr><td colspan="4" class="text-center text-muted py-2">Belum ada data kunjungan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="card border-primary h-100">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                        <strong class="text-primary small">Jadwal Dokter Praktik</strong>
                        <a href="dokter.php" class="small text-decoration-none">Kelola &rarr;</a>
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-bordered table-sm align-middle mb-0 small">
                            <thead class="table-primary">
                                <tr>
                                    <th>Dokter</th>
                                    <th>Spesialis</th>
                                    <th>Jadwal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (mysqli_num_rows($list_dokter) > 0) : ?>
                                    <?php while ($d = mysqli_fetch_assoc($list_dokter)) : ?>
                                    <tr>
                                        <td>
                                            <?php if (!empty($d['foto']) && file_exists('uploads/' . $d['foto'])) : ?>
                                                <img src="uploads/<?= $d['foto']; ?>" class="rounded-circle border me-1" style="width: 24px; height: 24px; object-fit: cover;">
                                            <?php endif; ?>
                                            <?= $d['nama_dokter']; ?>
                                        </td>
                                        <td><?= $d['spesialis']; ?></td>
                                        <td><?= $d['jadwal_praktik']; ?></td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else : ?>
                                    <tr><td colspan="3" class="text-center text-muted py-2">Belum ada data dokter.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. Kartu Identitas Mahasiswa -->
        <div class="card border-primary">
            <div class="card-header bg-primary text-white py-2">
                <strong class="small">Informasi Pengembang Aplikasi (Tugas Individu)</strong>
            </div>
            <div class="card-body bg-white py-3">
                <div class="row small">
                    <div class="col-md-6">
                        <table class="table table-borderless table-sm mb-0">
                            <tr>
                                <td class="text-muted" style="width: 130px;">Nama Mahasiswa</td>
                                <td class="fw-bold">: Khoirul Atqiya</td>
                            </tr>
                            <tr>
                                <td class="text-muted">NIM</td>
                                <td class="fw-bold">: 251011750176</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Program Studi</td>
                                <td>: Sistem Informasi S-1</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kelas</td>
                                <td>: 02SIFM001</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless table-sm mb-0">
                            <tr>
                                <td class="text-muted" style="width: 130px;">Universitas</td>
                                <td>: Universitas Pamulang (UNPAM)</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Mata Kuliah</td>
                                <td>: Pemrograman Web 2 (Tugas Individu)</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Judul Project</td>
                                <td>: Sistem Informasi Manajemen Klinik</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Dosen Terkait</td>
                                <td>: AFIF EFENDI, S.Pd., M.M.Pd.</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>
</body>
</html>