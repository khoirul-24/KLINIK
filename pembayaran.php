<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// 1. Proses Simpan Transaksi Pembayaran Manual (Hanya Admin)
if (isset($_POST['simpan_bayar']) && $_SESSION['role'] == 'admin') {
    $no_invoice   = 'INV-' . date('Ymd') . '-' . rand(100, 999);
    $id_rm        = $_POST['id_rm'];
    $id_katalog   = $_POST['id_katalog'];
    $jumlah       = $_POST['jumlah'];
    $uang_bayar   = $_POST['uang_bayar'];
    $status_bayar = $_POST['status_bayar'];
    $tgl_bayar    = date('Y-m-d');

    $q_item      = mysqli_query($conn, "SELECT harga, kategori FROM katalog WHERE id_katalog = '$id_katalog'");
    $item        = mysqli_fetch_assoc($q_item);
    $total_harga = $item['harga'] * $jumlah;
    $kembalian   = ($uang_bayar >= $total_harga) ? ($uang_bayar - $total_harga) : 0;

    $query = "INSERT INTO pembayaran (no_invoice, id_rm, id_katalog, jumlah, total_harga, uang_bayar, kembalian, status_bayar, tgl_bayar) 
              VALUES ('$no_invoice', '$id_rm', '$id_katalog', '$jumlah', '$total_harga', '$uang_bayar', '$kembalian', '$status_bayar', '$tgl_bayar')";

    if (mysqli_query($conn, $query)) {
        if ($item['kategori'] == 'Obat') {
            mysqli_query($conn, "UPDATE katalog SET stok = stok - $jumlah WHERE id_katalog = '$id_katalog'");
        }
        header("Location: pembayaran.php?pesan=simpan");
        exit;
    }
}

// 2. Proses Pelunasan Cepat (Hanya Admin)
if (isset($_GET['lunasi']) && $_SESSION['role'] == 'admin') {
    $id = $_GET['lunasi'];
    mysqli_query($conn, "UPDATE pembayaran SET status_bayar = 'Lunas', uang_bayar = total_harga, kembalian = 0 WHERE id_bayar = '$id'");
    header("Location: pembayaran.php?pesan=lunas");
    exit;
}

// 3. Proses Hapus Transaksi (Hanya Admin)
if (isset($_GET['hapus']) && $_SESSION['role'] == 'admin') {
    $id = $_GET['hapus'];
    mysqli_query($conn, "DELETE FROM pembayaran WHERE id_bayar = '$id'");
    header("Location: pembayaran.php?pesan=hapus");
    exit;
}

// Hitung Ringkasan Keuangan Atas
$q_lunas     = mysqli_query($conn, "SELECT SUM(total_harga) AS total FROM pembayaran WHERE status_bayar = 'Lunas'");
$total_lunas = mysqli_fetch_assoc($q_lunas)['total'] ?? 0;

$q_belum     = mysqli_query($conn, "SELECT SUM(total_harga) AS total, COUNT(*) AS jml FROM pembayaran WHERE status_bayar = 'Belum Lunas'");
$data_belum  = mysqli_fetch_assoc($q_belum);
$total_belum = $data_belum['total'] ?? 0;
$jml_belum   = $data_belum['jml'] ?? 0;

// Ambil Data Dropdown Form
$list_rm = mysqli_query($conn, "SELECT rm.id_rm, p.no_rm, p.nama_pasien, rm.diagnosa 
                                FROM rekam_medis rm 
                                JOIN pasien p ON rm.id_pasien = p.id_pasien 
                                ORDER BY rm.id_rm DESC");
$list_katalog = mysqli_query($conn, "SELECT * FROM katalog ORDER BY kategori ASC, nama_item ASC");

// Filter & Pencarian Riwayat Pembayaran
$cari   = isset($_GET['cari']) ? $_GET['cari'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : '';

$sql_bayar = "SELECT byr.*, p.no_rm, p.nama_pasien, k.nama_item, k.kategori 
              FROM pembayaran byr
              JOIN rekam_medis rm ON byr.id_rm = rm.id_rm
              JOIN pasien p ON rm.id_pasien = p.id_pasien
              JOIN katalog k ON byr.id_katalog = k.id_katalog
              WHERE 1=1";

if ($cari != '') {
    $sql_bayar .= " AND (byr.no_invoice LIKE '%$cari%' 
                    OR p.nama_pasien LIKE '%$cari%' 
                    OR p.no_rm LIKE '%$cari%' 
                    OR k.nama_item LIKE '%$cari%')";
}
if ($status != '') {
    $sql_bayar .= " AND byr.status_bayar = '$status'";
}
$sql_bayar .= " ORDER BY byr.id_bayar DESC";
$data_bayar = mysqli_query($conn, $sql_bayar);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Pembayaran & Kasir - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <!-- Header & Pencarian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
            <div>
                <h4 class="text-primary mb-0">Transaksi Pembayaran & Kasir</h4>
                <small class="text-muted">Kelola tagihan pasien, pelunasan transaksi, dan cetak struk pembayaran</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="m-0">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="cari" class="form-control border-primary" placeholder="Cari Invoice, No. RM, Pasien..." value="<?= $cari; ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari != '' || $status != '') { ?>
                            <a href="pembayaran.php" class="btn btn-outline-secondary">Reset</a>
                        <?php } ?>
                    </div>
                </form>
                <?php if ($_SESSION['role'] == 'admin') { ?>
                    <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formKasirBox">
                        + Input Kasir Manual
                    </button>
                <?php } ?>
            </div>
        </div>

        <!-- Notifikasi Alert Hijau -->
        <?php if (isset($_GET['pesan'])) { ?>
            <div id="alert_notif" class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php
                if ($_GET['pesan'] == 'simpan') echo "Transaksi pembayaran baru berhasil dicatat!";
                elseif ($_GET['pesan'] == 'lunas') echo "Status tagihan berhasil diperbarui menjadi Lunas!";
                elseif ($_GET['pesan'] == 'hapus') echo "Riwayat transaksi berhasil dihapus.";
                ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <script>setTimeout(() => document.getElementById('alert_notif')?.remove(), 3000);</script>
        <?php } ?>

        <!-- Ringkasan Saldo & Filter Cepat Status -->
        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card border-success bg-white">
                    <div class="card-body py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold">TOTAL PEMASUKAN LUNAS</small>
                            <h5 class="text-success fw-bold mb-0">Rp <?= number_format($total_lunas, 0, ',', '.'); ?></h5>
                        </div>
                        <a href="pembayaran.php?status=Lunas" class="btn btn-outline-success btn-sm">Filter Lunas</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card border-warning bg-white">
                    <div class="card-body py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <small class="text-muted fw-bold">TAGIHAN BELUM LUNAS (<?= $jml_belum; ?> TRANSAKSI)</small>
                            <h5 class="text-warning fw-bold mb-0">Rp <?= number_format($total_belum, 0, ',', '.'); ?></h5>
                        </div>
                        <a href="pembayaran.php?status=Belum+Lunas" class="btn btn-outline-warning text-dark btn-sm">Filter Belum Lunas</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Input Pembayaran Manual -->
        <?php if ($_SESSION['role'] == 'admin') { ?>
        <div class="collapse mb-4" id="formKasirBox">
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white py-2">
                    <strong class="small">Input Pembayaran Pasien Baru (Kasir Manual)</strong>
                </div>
                <div class="card-body bg-white">
                    <form method="POST" class="row g-2 align-items-end">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Data Pemeriksaan Pasien</label>
                            <select name="id_rm" class="form-select form-select-sm" required>
                                <option value="">-- Pilih Pasien & Diagnosa --</option>
                                <?php while ($r = mysqli_fetch_assoc($list_rm)) { ?>
                                    <option value="<?= $r['id_rm']; ?>">
                                        <?= $r['no_rm']; ?> - <?= $r['nama_pasien']; ?> (<?= $r['diagnosa']; ?>)
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Item Katalog (Obat / Layanan)</label>
                            <select name="id_katalog" id="pilih_item" class="form-select form-select-sm" onchange="hitungTotal()" required>
                                <option value="" data-harga="0">-- Pilih Obat / Layanan --</option>
                                <?php while ($k = mysqli_fetch_assoc($list_katalog)) { ?>
                                    <option value="<?= $k['id_katalog']; ?>" data-harga="<?= $k['harga']; ?>">
                                        [<?= $k['kategori']; ?>] <?= $k['nama_item']; ?> - Rp <?= number_format($k['harga'], 0, ',', '.'); ?>
                                    </option>
                                <?php } ?>
                            </select>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label small fw-bold mb-1">Qty</label>
                            <input type="number" name="jumlah" id="jumlah" class="form-control form-control-sm" value="1" min="1" oninput="hitungTotal()" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Total Tagihan</label>
                            <input type="text" id="tampil_total" class="form-control form-control-sm bg-light fw-bold text-primary" value="Rp 0" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Uang Bayar (Rp)</label>
                            <input type="number" name="uang_bayar" id="uang_bayar" class="form-control form-control-sm" placeholder="0" oninput="hitungTotal()" required>
                        </div>
                        <div class="col-md-1">
                            <label class="form-label small fw-bold mb-1">Status</label>
                            <select name="status_bayar" class="form-select form-select-sm">
                                <option value="Lunas">Lunas</option>
                                <option value="Belum Lunas">Belum</option>
                            </select>
                        </div>
                        <div class="col-12 d-flex justify-content-between align-items-center mt-2 pt-2 border-top">
                            <span class="small text-muted">Kembalian: <strong id="tampil_kembalian" class="text-success">Rp 0</strong></span>
                            <button type="submit" name="simpan_bayar" class="btn btn-primary btn-sm px-4">Proses Pembayaran</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php } ?>

        <!-- Tabel Riwayat Pembayaran -->
        <div class="card border-primary">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0 small">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" style="width: 40px;">No</th>
                            <th>No. Invoice</th>
                            <th>Tanggal</th>
                            <th>Pasien</th>
                            <th>Item Obat / Layanan</th>
                            <th class="text-center">Qty</th>
                            <th>Total Bayar</th>
                            <th class="text-center">Status</th>
                            <th style="width: 175px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (mysqli_num_rows($data_bayar) > 0) {
                            $no = 1;
                            while ($row = mysqli_fetch_assoc($data_bayar)) {
                                $warna_badge = ($row['status_bayar'] == 'Lunas') ? 'bg-success' : 'bg-warning text-dark';
                        ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td><strong class="text-primary"><?= $row['no_invoice']; ?></strong></td>
                                <td><?= date('d-m-Y', strtotime($row['tgl_bayar'])); ?></td>
                                <td><strong><?= $row['no_rm']; ?></strong> - <?= $row['nama_pasien']; ?></td>
                                <td><?= $row['nama_item']; ?> <small class="text-muted">(<?= $row['kategori']; ?>)</small></td>
                                <td class="text-center"><?= $row['jumlah']; ?></td>
                                <td class="fw-bold">Rp <?= number_format($row['total_harga'], 0, ',', '.'); ?></td>
                                <td class="text-center">
                                    <span class="badge <?= $warna_badge; ?>"><?= $row['status_bayar']; ?></span>
                                </td>
                                <td>
                                    <a href="cetak_struk.php?id=<?= $row['id_bayar']; ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0">Struk PDF</a>
                                    <?php if ($_SESSION['role'] == 'admin' && $row['status_bayar'] == 'Belum Lunas') { ?>
                                        <a href="pembayaran.php?lunasi=<?= $row['id_bayar']; ?>" class="btn btn-success btn-sm py-0" onclick="return confirm('Tandai tagihan ini sudah Lunas?')">Lunasi</a>
                                    <?php } ?>
                                    <?php if ($_SESSION['role'] == 'admin') { ?>
                                        <a href="pembayaran.php?hapus=<?= $row['id_bayar']; ?>" class="btn btn-outline-danger btn-sm py-0" onclick="return confirm('Hapus riwayat transaksi ini?')">Hapus</a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php
                            }
                        } else {
                        ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">Belum ada data transaksi pembayaran.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function hitungTotal() {
    const select = document.getElementById('pilih_item');
    const harga = parseInt(select.options[select.selectedIndex].getAttribute('data-harga')) || 0;
    const qty = parseInt(document.getElementById('jumlah').value) || 0;
    const bayar = parseInt(document.getElementById('uang_bayar').value) || 0;

    const total = harga * qty;
    const kembali = bayar >= total ? (bayar - total) : 0;

    document.getElementById('tampil_total').value = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('tampil_kembalian').innerText = 'Rp ' + kembali.toLocaleString('id-ID');
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>