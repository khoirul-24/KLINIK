<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Pencarian data rekam medis
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';
$sql = "SELECT rm.*, p.no_rm, p.nama_pasien, d.nama_dokter, k.nama_item, byr.total_harga, byr.status_bayar
        FROM rekam_medis rm
        JOIN pasien p ON rm.id_pasien = p.id_pasien
        JOIN dokter d ON rm.id_dokter = d.id_dokter
        LEFT JOIN pembayaran byr ON rm.id_rm = byr.id_rm
        LEFT JOIN katalog k ON byr.id_katalog = k.id_katalog";

if ($cari != '') {
    $sql .= " WHERE p.nama_pasien LIKE '%$cari%' 
              OR p.no_rm LIKE '%$cari%' 
              OR d.nama_dokter LIKE '%$cari%' 
              OR rm.diagnosa LIKE '%$cari%'";
}
$sql .= " ORDER BY rm.id_rm DESC";
$data_rm = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekam Medis - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <!-- Header & Pencarian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
            <h4 class="text-primary mb-0">Data Rekam Medis Pasien</h4>
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="m-0">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="cari" class="form-control border-primary" placeholder="Cari No. RM, Pasien, Diagnosa..." value="<?= htmlspecialchars($cari); ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari != '') : ?>
                            <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($_SESSION['role'] == 'admin') : ?>
                    <a href="tambah_rm.php" class="btn btn-primary btn-sm">+ Tambah Rekam Medis</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifikasi Alert Otomatis -->
        <?php if (isset($_GET['pesan'])) : ?>
            <div id="notif_rm" class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php
                if ($_GET['pesan'] == 'simpan') echo "Data rekam medis & tagihan pasien berhasil disimpan!";
                elseif ($_GET['pesan'] == 'update') echo "Data rekam medis & tagihan berhasil diperbarui!";
                elseif ($_GET['pesan'] == 'hapus') echo "Data rekam medis berhasil dihapus.";
                ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <script>setTimeout(() => document.getElementById('notif_rm')?.remove(), 3000);</script>
        <?php endif; ?>


<!-- Popup Notifikasi Toast Hijau (Pojok Kanan Atas) -->
<?php if (isset($_GET['pesan'])) : ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
        <div id="toastBerhasil" class="toast align-items-center text-bg-success border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body fw-semibold">
                    &#10004;
                    <?php
                    if ($_GET['pesan'] == 'simpan') echo "Data baru berhasil disimpan!";
                    elseif ($_GET['pesan'] == 'update') echo "Perubahan data berhasil disimpan!";
                    elseif ($_GET['pesan'] == 'hapus') echo "Data berhasil dihapus!";
                    ?>
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            var toastEl = document.getElementById('toastBerhasil');
            if (toastEl) {
                var toast = new bootstrap.Toast(toastEl, { delay: 3000 });
                toast.show();
            }
        });
    </script>
<?php endif; ?>


        <!-- Filter Periode Laporan PDF -->
        <form action="cetak_pdf.php" method="GET" target="_blank" class="d-flex flex-wrap align-items-center gap-2 mb-3 bg-white p-2 border border-primary rounded">
            <span class="small fw-bold text-primary">Laporan PDF:</span>
            <input type="date" name="dari" class="form-control form-control-sm" style="width: 145px;" title="Dari Tanggal">
            <span class="small text-muted">s/d</span>
            <input type="date" name="sampai" class="form-control form-control-sm" style="width: 145px;" title="Sampai Tanggal">
            <button type="submit" class="btn btn-outline-primary btn-sm">Cetak PDF Periode</button>
            <a href="cetak_pdf.php" target="_blank" class="btn btn-primary btn-sm">Cetak Semua PDF</a>
        </form>

        <!-- Tabel Rekam Medis -->
        <div class="card border-primary">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-sm align-middle mb-0 small">
                    <thead class="table-primary">
                        <tr>
                            <th>No</th>
                            <th>Tanggal</th>
                            <th>No. RM</th>
                            <th>Pasien</th>
                            <th>Dokter</th>
                            <th>Diagnosa</th>
                            <th>Obat / Layanan</th>
                            <th>Total Biaya</th>
                            <th>Status</th>
                            <th>Lampiran</th>
                            <?php if ($_SESSION['role'] == 'admin') : ?>
                                <th>Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_rm) > 0) : ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($data_rm)) : ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= date('d-m-Y', strtotime($row['tgl_periksa'])); ?></td>
                                <td><strong class="text-primary"><?= $row['no_rm']; ?></strong></td>
                                <td><?= htmlspecialchars($row['nama_pasien']); ?></td>
                                <td><?= htmlspecialchars($row['nama_dokter']); ?></td>
                                <td><?= htmlspecialchars($row['diagnosa']); ?></td>
                                <td><?= htmlspecialchars($row['nama_item'] ?? '-'); ?></td>
                                <td class="fw-bold">Rp <?= number_format($row['total_harga'] ?? 0, 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <?php if (!empty($row['status_bayar'])) : ?>
                                        <span class="badge <?= ($row['status_bayar'] == 'Lunas') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?= $row['status_bayar']; ?>
                                        </span>
                                    <?php else : ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!empty($row['foto_lampiran']) && file_exists('uploads/' . $row['foto_lampiran'])) : ?>
                                        <a href="uploads/<?= $row['foto_lampiran']; ?>" target="_blank" class="btn btn-outline-info btn-sm py-0">Lihat</a>
                                    <?php else : ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($_SESSION['role'] == 'admin') : ?>
                                    <td>
                                        <a href="edit_rm.php?id=<?= $row['id_rm']; ?>" class="btn btn-warning btn-sm py-0">Edit</a>
                                        <a href="hapus_rm.php?id=<?= $row['id_rm']; ?>" class="btn btn-danger btn-sm py-0" onclick="return confirm('Yakin hapus data rekam medis ini?')">Hapus</a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="11" class="text-center text-muted py-3">Belum ada data rekam medis.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>