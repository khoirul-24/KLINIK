<?php
session_start();
if (!isset($_SESSION['login']) || $_SESSION['role'] != 'admin') {
    header("Location: index.php");
    exit;
}
include 'koneksi.php';

// Cek daftar kolom asli yang ada di tabel rekam_medis
$kolom_rm = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM rekam_medis");
while ($c = mysqli_fetch_assoc($q_cols)) {
    $kolom_rm[] = $c['Field'];
}
$ada_tindakan = in_array('tindakan', $kolom_rm);
$ada_obat_kol = in_array('obat', $kolom_rm);

// Tangkap ID Pasien jika datang dari tombol "+ RM" di halaman pasien.php
$selected_pasien = isset($_GET['id_pasien']) ? (int)$_GET['id_pasien'] : 0;

// Ambil riwayat diagnosa terakhir pasien tersebut (jika ada) untuk pre-fill otomatis
$last_keluhan  = '';
$last_diagnosa = '';
$last_tindakan = '';
if ($selected_pasien > 0) {
    $q_last = mysqli_query($conn, "SELECT * FROM rekam_medis WHERE id_pasien = '$selected_pasien' ORDER BY id_rm DESC LIMIT 1");
    if ($row_last = mysqli_fetch_assoc($q_last)) {
        $last_keluhan  = $row_last['keluhan'] ?? '';
        $last_diagnosa = $row_last['diagnosa'] ?? '';
        $last_tindakan = $row_last['tindakan'] ?? ($row_last['obat'] ?? '');
    }
}

// Proses Simpan Rekam Medis & Otomatis Buat Tagihan + Kurangi Stok Obat
if (isset($_POST['simpan_rm'])) {
    $id_pasien    = (int)$_POST['id_pasien'];
    $id_dokter    = (int)$_POST['id_dokter'];
    $tgl_periksa  = mysqli_real_escape_string($conn, $_POST['tgl_periksa']);
    $keluhan      = mysqli_real_escape_string($conn, $_POST['keluhan']);
    $diagnosa     = mysqli_real_escape_string($conn, $_POST['diagnosa']);
    $tindakan     = mysqli_real_escape_string($conn, $_POST['tindakan']);
    $id_katalog   = (int)$_POST['id_katalog'];
    $jumlah       = (int)$_POST['jumlah'];
    $status_bayar = mysqli_real_escape_string($conn, $_POST['status_bayar']);

    // Upload lampiran pemeriksaan (opsional)
    $foto_lampiran = '';
    if (!empty($_FILES['foto_lampiran']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto_lampiran']['name'], PATHINFO_EXTENSION);
        $foto_lampiran = 'rm_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto_lampiran']['tmp_name'], 'uploads/' . $foto_lampiran);
    }

    // 1. Susun query INSERT menyesuaikan kolom yang tersedia di tabel rekam_medis
    if ($ada_tindakan) {
        $sql_rm = "INSERT INTO rekam_medis (id_pasien, id_dokter, tgl_periksa, keluhan, diagnosa, tindakan, foto_lampiran) 
                   VALUES ('$id_pasien', '$id_dokter', '$tgl_periksa', '$keluhan', '$diagnosa', '$tindakan', '$foto_lampiran')";
    } elseif ($ada_obat_kol) {
        $sql_rm = "INSERT INTO rekam_medis (id_pasien, id_dokter, tgl_periksa, keluhan, diagnosa, obat, foto_lampiran) 
                   VALUES ('$id_pasien', '$id_dokter', '$tgl_periksa', '$keluhan', '$diagnosa', '$tindakan', '$foto_lampiran')";
    } else {
        $sql_rm = "INSERT INTO rekam_medis (id_pasien, id_dokter, tgl_periksa, keluhan, diagnosa, foto_lampiran) 
                   VALUES ('$id_pasien', '$id_dokter', '$tgl_periksa', '$keluhan', '$diagnosa', '$foto_lampiran')";
    }

    if (mysqli_query($conn, $sql_rm)) {
        $id_rm_baru = mysqli_insert_id($conn);

        // 2. Sinkronisasi otomatis ke tabel pembayaran & stok katalog
        if ($id_katalog > 0) {
            $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT harga, kategori FROM katalog WHERE id_katalog = '$id_katalog'"));
            $total_harga = $item['harga'] * $jumlah;
            $uang_bayar  = ($status_bayar == 'Lunas') ? $total_harga : 0;
            $no_invoice  = 'INV-' . date('Ymd') . '-' . rand(100, 999);

            mysqli_query($conn, "INSERT INTO pembayaran (no_invoice, id_rm, id_katalog, jumlah, total_harga, uang_bayar, kembalian, status_bayar, tgl_bayar) 
                                 VALUES ('$no_invoice', '$id_rm_baru', '$id_katalog', '$jumlah', '$total_harga', '$uang_bayar', 0, '$status_bayar', '$tgl_periksa')");

            if ($item['kategori'] == 'Obat') {
                mysqli_query($conn, "UPDATE katalog SET stok = GREATEST(0, stok - $jumlah) WHERE id_katalog = '$id_katalog'");
            }
        }

        header("Location: index.php?pesan=simpan");
        exit;
    }
}

$list_pasien  = mysqli_query($conn, "SELECT * FROM pasien ORDER BY no_rm ASC");
$list_dokter  = mysqli_query($conn, "SELECT * FROM dokter ORDER BY nama_dokter ASC");
$list_katalog = mysqli_query($conn, "SELECT * FROM katalog ORDER BY kategori ASC, id_katalog ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Input Rekam Medis - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
            <div>
                <h4 class="text-primary mb-0">Input Rekam Medis & Resep Pasien</h4>
                <small class="text-muted">Pilih pasien, gunakan template diagnosa cepat atau isi manual, lalu tentukan dokter</small>
            </div>
            <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
        </div>

        <div class="card border-primary shadow-sm">
            <div class="card-body bg-white">
                <form method="POST" enctype="multipart/form-data" class="row g-3">
                    <!-- Baris 1: Pasien, Dokter, Tanggal -->
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Pasien Terdaftar</label>
                        <select name="id_pasien" class="form-select form-select-sm border-primary" required>
                            <option value="">-- Pilih Pasien --</option>
                            <?php while ($p = mysqli_fetch_assoc($list_pasien)) : ?>
                                <option value="<?= $p['id_pasien']; ?>" <?= ($selected_pasien == $p['id_pasien']) ? 'selected' : ''; ?>>
                                    <?= htmlspecialchars($p['no_rm'] . ' - ' . $p['nama_pasien']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Dokter Pemeriksa</label>
                        <select name="id_dokter" class="form-select form-select-sm border-primary" required>
                            <option value="">-- Pilih Dokter --</option>
                            <?php while ($d = mysqli_fetch_assoc($list_dokter)) : ?>
                                <option value="<?= $d['id_dokter']; ?>">
                                    <?= htmlspecialchars($d['nama_dokter'] . ' (' . $d['spesialis'] . ')'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold mb-1">Tanggal Periksa</label>
                        <input type="date" name="tgl_periksa" class="form-control form-control-sm" value="<?= date('Y-m-d'); ?>" required>
                    </div>

                    <!-- Shortcut Template Diagnosa Cepat -->
                    <div class="col-12">
                        <div class="p-2 bg-light border rounded d-flex flex-wrap align-items-center gap-2">
                            <span class="small fw-bold text-primary">Template Diagnosa Cepat:</span>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0" onclick="isiTemplate('Demam tinggi, pusing, dan badan pegal sejak 2 hari lalu', 'Febris / Demam Viral', 'Kompres hangat, istirahat cukup, minum obat penurun panas 3x1 sesudah makan')">Demam / Flu</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0" onclick="isiTemplate('Batuk berdahak, pilek, dan tenggorokan nyeri saat menelan', 'ISPA / Faringitis Akut', 'Perbanyak minum air hangat dan konsumsi obat batuk/antibiotik sesuai dosis')">Batuk & ISPA</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0" onclick="isiTemplate('Nyeri perih di ulu hati, mual, dan perut kembung', 'Gastritis Akut / Dispepsia', 'Hindari makanan pedas/asam, makan teratur porsi kecil, minum obat lambung')">Maag / Lambung</button>
                            <button type="button" class="btn btn-outline-primary btn-sm py-0" onclick="isiTemplate('Gigi geraham berlubang terasa nyeri berdenyut dan gusi bengkak', 'Pulpitis Akut / Karies Gigi', 'Pembersihan area gigi berlubang dan pemberian obat pereda nyeri')">Sakit Gigi</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0" onclick="isiTemplate('', '', '')">Kosongkan</button>
                        </div>
                    </div>

                    <!-- Baris 2: Keluhan, Diagnosa, Tindakan -->
                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Keluhan Pasien</label>
                        <textarea name="keluhan" id="input_keluhan" rows="2" class="form-control form-control-sm" placeholder="Keluhan utama pasien..." required><?= htmlspecialchars($last_keluhan); ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Hasil Diagnosa</label>
                        <textarea name="diagnosa" id="input_diagnosa" rows="2" class="form-control form-control-sm" placeholder="Diagnosa penyakit..." required><?= htmlspecialchars($last_diagnosa); ?></textarea>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small fw-bold mb-1">Catatan Resep / Tindakan</label>
                        <textarea name="tindakan" id="input_tindakan" rows="2" class="form-control form-control-sm" placeholder="Aturan minum obat / tindakan..." required><?= htmlspecialchars($last_tindakan); ?></textarea>
                    </div>

                    <!-- Baris 3: Obat / Layanan & Status Pembayaran -->
                    <div class="col-md-5">
                        <label class="form-label small fw-bold mb-1">Obat / Layanan (Otomatis Masuk Tagihan Kasir)</label>
                        <select name="id_katalog" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Obat / Layanan --</option>
                            <?php while ($k = mysqli_fetch_assoc($list_katalog)) : ?>
                                <?php $kode = $k['kode_item'] ?? ($k['kode'] ?? ''); ?>
                                <option value="<?= $k['id_katalog']; ?>">
                                    <?= $kode ? "[$kode] " : ""; ?><?= htmlspecialchars($k['nama_item']); ?> - Rp <?= number_format($k['harga'], 0, ',', '.'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Jumlah (Qty)</label>
                        <input type="number" name="jumlah" class="form-control form-control-sm" value="1" min="1" required>
                    </div>

                    <div class="col-md-2">
                        <label class="form-label small fw-bold mb-1">Status Tagihan</label>
                        <select name="status_bayar" class="form-select form-select-sm">
                            <option value="Lunas">Lunas</option>
                            <option value="Belum Lunas">Belum Lunas</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small fw-bold mb-1">Lampiran Hasil Lab/Resep (Opsional)</label>
                        <input type="file" name="foto_lampiran" class="form-control form-control-sm" accept="image/*">
                    </div>

                    <div class="col-12 text-end border-top pt-3">
                        <button type="submit" name="simpan_rm" class="btn btn-primary btn-sm px-4">Simpan Rekam Medis & Buat Tagihan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function isiTemplate(keluhan, diagnosa, tindakan) {
    document.getElementById('input_keluhan').value  = keluhan;
    document.getElementById('input_diagnosa').value = diagnosa;
    document.getElementById('input_tindakan').value = tindakan;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>