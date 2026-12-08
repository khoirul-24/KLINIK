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

$id = (int)$_GET['id'];
$rm = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM rekam_medis WHERE id_rm = '$id'"));
$byr = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pembayaran WHERE id_rm = '$id' ORDER BY id_bayar DESC LIMIT 1"));

$pasien  = mysqli_query($conn, "SELECT * FROM pasien ORDER BY nama_pasien ASC");
$dokter  = mysqli_query($conn, "SELECT * FROM dokter ORDER BY nama_dokter ASC");
$katalog = mysqli_query($conn, "SELECT * FROM katalog ORDER BY kategori ASC, nama_item ASC");

if (isset($_POST['update'])) {
    $id_pasien     = (int)$_POST['id_pasien'];
    $id_dokter     = (int)$_POST['id_dokter'];
    $tgl_periksa   = $_POST['tgl_periksa'];
    $keluhan       = mysqli_real_escape_string($conn, $_POST['keluhan']);
    $diagnosa      = mysqli_real_escape_string($conn, $_POST['diagnosa']);
    $tindakan_obat = mysqli_real_escape_string($conn, $_POST['tindakan_obat']);
    $foto_lama     = $_POST['foto_lama'];

    // Data tagihan katalog
    $id_katalog   = (int)$_POST['id_katalog'];
    $jumlah       = (int)$_POST['jumlah'];
    $status_bayar = $_POST['status_bayar'];

    // Cek upload foto lampiran baru
    if (!empty($_FILES['foto_rm']['name'])) {
        if (!empty($foto_lama) && file_exists('uploads/' . $foto_lama)) {
            unlink('uploads/' . $foto_lama);
        }
        $ext = pathinfo($_FILES['foto_rm']['name'], PATHINFO_EXTENSION);
        $nama_foto = 'rm_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto_rm']['tmp_name'], 'uploads/' . $nama_foto);
    } else {
        $nama_foto = $foto_lama;
    }

    // 1. Update tabel rekam_medis
    $query = "UPDATE rekam_medis SET 
              id_pasien='$id_pasien', 
              id_dokter='$id_dokter', 
              tgl_periksa='$tgl_periksa', 
              keluhan='$keluhan', 
              diagnosa='$diagnosa', 
              tindakan_obat='$tindakan_obat',
              foto_rm='$nama_foto' 
              WHERE id_rm='$id'";

    if (mysqli_query($conn, $query)) {
        // 2. Sinkronkan data pembayaran & stok katalog
        if ($id_katalog > 0) {
            $item = mysqli_fetch_assoc(mysqli_query($conn, "SELECT harga, kategori FROM katalog WHERE id_katalog = '$id_katalog'"));
            $total_harga = $item['harga'] * $jumlah;
            $uang_bayar  = ($status_bayar == 'Lunas') ? $total_harga : 0;

            if ($byr) {
                // Kembalikan stok obat lama jika item sebelumnya adalah Obat
                $item_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT kategori FROM katalog WHERE id_katalog = '{$byr['id_katalog']}'"));
                if ($item_lama && $item_lama['kategori'] == 'Obat') {
                    mysqli_query($conn, "UPDATE katalog SET stok = stok + {$byr['jumlah']} WHERE id_katalog = '{$byr['id_katalog']}'");
                }

                // Update transaksi pembayaran yang sudah ada
                mysqli_query($conn, "UPDATE pembayaran SET 
                                     id_katalog='$id_katalog', jumlah='$jumlah', total_harga='$total_harga', 
                                     uang_bayar='$uang_bayar', status_bayar='$status_bayar', tgl_bayar='$tgl_periksa' 
                                     WHERE id_bayar='{$byr['id_bayar']}'");
            } else {
                // Buat transaksi pembayaran baru jika sebelumnya belum ada
                $no_invoice = 'INV-' . date('Ymd') . '-' . rand(100, 999);
                mysqli_query($conn, "INSERT INTO pembayaran (no_invoice, id_rm, id_katalog, jumlah, total_harga, uang_bayar, kembalian, status_bayar, tgl_bayar) 
                                     VALUES ('$no_invoice', '$id', '$id_katalog', '$jumlah', '$total_harga', '$uang_bayar', 0, '$status_bayar', '$tgl_periksa')");
            }

            // Kurangi stok obat terbaru jika kategori Obat
            if ($item['kategori'] == 'Obat') {
                mysqli_query($conn, "UPDATE katalog SET stok = GREATEST(0, stok - $jumlah) WHERE id_katalog = '$id_katalog'");
            }
        } elseif ($byr) {
            // Jika admin mengubah item menjadi "0 / Tidak ada", hapus tagihan dan kembalikan stok
            $item_lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT kategori FROM katalog WHERE id_katalog = '{$byr['id_katalog']}'"));
            if ($item_lama && $item_lama['kategori'] == 'Obat') {
                mysqli_query($conn, "UPDATE katalog SET stok = stok + {$byr['jumlah']} WHERE id_katalog = '{$byr['id_katalog']}'");
            }
            mysqli_query($conn, "DELETE FROM pembayaran WHERE id_bayar='{$byr['id_bayar']}'");
        }

        header("Location: index.php");
        exit;
    } else {
        echo "Gagal memperbarui data: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit Rekam Medis - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container my-4" style="max-width: 680px;">
    <div class="card border-primary">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Edit Rekam Medis & Tagihan Pasien</h5>
        </div>
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="foto_lama" value="<?= $rm['foto_rm'] ?? ''; ?>">

                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Pasien</label>
                        <select name="id_pasien" class="form-select form-select-sm" required>
                            <?php while ($p = mysqli_fetch_assoc($pasien)) : ?>
                                <option value="<?= $p['id_pasien']; ?>" <?= ($p['id_pasien'] == $rm['id_pasien']) ? 'selected' : ''; ?>>
                                    <?= $p['no_rm']; ?> - <?= $p['nama_pasien']; ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Dokter Pemeriksa</label>
                        <select name="id_dokter" class="form-select form-select-sm" required>
                            <?php while ($d = mysqli_fetch_assoc($dokter)) : ?>
                                <option value="<?= $d['id_dokter']; ?>" <?= ($d['id_dokter'] == $rm['id_dokter']) ? 'selected' : ''; ?>>
                                    <?= $d['nama_dokter']; ?> (<?= $d['spesialis']; ?>)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Tanggal Periksa</label>
                        <input type="date" name="tgl_periksa" class="form-control form-control-sm" value="<?= $rm['tgl_periksa']; ?>" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-bold">Keluhan</label>
                        <input type="text" name="keluhan" class="form-control form-control-sm" value="<?= htmlspecialchars($rm['keluhan']); ?>" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Diagnosa</label>
                    <input type="text" name="diagnosa" id="input_diagnosa" class="form-control form-control-sm" value="<?= htmlspecialchars($rm['diagnosa']); ?>" required>
                    <div class="mt-1">
                        <small class="text-muted me-1">Terapkan resep cepat:</small>
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11px;" onclick="pilihDiagnosa('Batuk Pilek')">Batuk Pilek</button>
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11px;" onclick="pilihDiagnosa('Demam')">Demam</button>
                        <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 11px;" onclick="pilihDiagnosa('Sakit Gigi')">Sakit Gigi</button>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label class="form-label small fw-bold mb-0">Catatan Tindakan / Aturan Minum Obat</label>
                        <span id="badge_auto" class="badge bg-success d-none" style="font-size: 11px;">Otomatis Diperbarui</span>
                    </div>
                    <textarea name="tindakan_obat" id="input_resep" class="form-control form-control-sm" rows="2" required><?= htmlspecialchars($rm['tindakan_obat']); ?></textarea>
                </div>

                <!-- BAGIAN EDIT TAGIHAN KATALOG -->
                <div class="p-3 mb-3 bg-white border border-primary rounded">
                    <strong class="text-primary small d-block mb-2">Rincian Biaya Obat / Layanan (Sinkron Kasir & PDF)</strong>
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label small mb-1">Item Katalog</label>
                            <select name="id_katalog" id="pilih_katalog" class="form-select form-select-sm" onchange="hitungEstimasi()">
                                <option value="0" data-harga="0">-- Tidak Ada / Kosongkan --</option>
                                <?php while ($k = mysqli_fetch_assoc($katalog)) : ?>
                                    <option value="<?= $k['id_katalog']; ?>" 
                                            data-harga="<?= $k['harga']; ?>" 
                                            data-nama="<?= strtolower($k['nama_item']); ?>"
                                            <?= (($byr['id_katalog'] ?? 0) == $k['id_katalog']) ? 'selected' : ''; ?>>
                                        [<?= $k['kategori']; ?>] <?= $k['nama_item']; ?> - Rp <?= number_format($k['harga'], 0, ',', '.'); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Qty</label>
                            <input type="number" name="jumlah" id="qty_katalog" class="form-control form-control-sm" value="<?= $byr['jumlah'] ?? 1; ?>" min="1" oninput="hitungEstimasi()">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Total Biaya</label>
                            <input type="text" id="estimasi_biaya" class="form-control form-control-sm bg-light fw-bold text-primary" value="Rp <?= number_format($byr['total_harga'] ?? 0, 0, ',', '.'); ?>" readonly>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">Status</label>
                            <select name="status_bayar" class="form-select form-select-sm">
                                <option value="Lunas" <?= (($byr['status_bayar'] ?? 'Lunas') == 'Lunas') ? 'selected' : ''; ?>>Lunas</option>
                                <option value="Belum Lunas" <?= (($byr['status_bayar'] ?? '') == 'Belum Lunas') ? 'selected' : ''; ?>>Belum</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-bold">Foto Lampiran Pemeriksaan / Resep <small class="text-muted fw-normal">(Kosongkan jika tidak diganti)</small></label>
                    <?php if (!empty($rm['foto_rm']) && file_exists('uploads/' . $rm['foto_rm'])) : ?>
                        <div class="mb-2">
                            <img id="preview" src="uploads/<?= $rm['foto_rm']; ?>" alt="Lampiran Saat Ini" class="rounded border" style="max-height: 130px; object-fit: cover;">
                        </div>
                    <?php else : ?>
                        <div class="mb-2">
                            <img id="preview" src="#" alt="Preview Foto" class="rounded border d-none" style="max-height: 130px; object-fit: cover;">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="foto_rm" class="form-control form-control-sm" accept="image/*" onchange="previewGambar(event)">
                </div>

                <div class="d-flex justify-content-between pt-2 border-top">
                    <a href="index.php" class="btn btn-outline-secondary btn-sm">Kembali</a>
                    <button type="submit" name="update" class="btn btn-primary btn-sm px-4">Update Rekam Medis & Tagihan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
const aturanResep = [
    {
        kataKunci: ['batuk', 'pilek', 'flu', 'ispa'],
        resep: 'Konsultasi Dokter + Paracetamol 500mg (3x1 sesudah makan), Obat Batuk Pilek & Vitamin C',
        cariObat: 'paracetamol'
    },
    {
        kataKunci: ['demam', 'panas'],
        resep: 'Pemeriksaan Suhu Tubuh + Paracetamol 500mg (3x1 sesudah makan), Kompres air hangat',
        cariObat: 'paracetamol'
    },
    {
        kataKunci: ['gigi', 'karang gigi'],
        resep: 'Pemeriksaan Gigi + Amoxicillin 500mg (3x1 dihabiskan) & Pereda Nyeri',
        cariObat: 'amoxicillin'
    }
];

function pilihDiagnosa(teks) {
    document.getElementById('input_diagnosa').value = teks;
    const diagnosa = teks.toLowerCase();
    const kolomResep = document.getElementById('input_resep');
    const selectKatalog = document.getElementById('pilih_katalog');
    const badge = document.getElementById('badge_auto');

    for (let i = 0; i < aturanResep.length; i++) {
        if (aturanResep[i].kataKunci.some(kata => diagnosa.includes(kata))) {
            kolomResep.value = aturanResep[i].resep;
            badge.classList.remove('d-none');

            for (let j = 0; j < selectKatalog.options.length; j++) {
                const namaItem = selectKatalog.options[j].getAttribute('data-nama') || '';
                if (namaItem.includes(aturanResep[i].cariObat)) {
                    selectKatalog.selectedIndex = j;
                    hitungEstimasi();
                    break;
                }
            }
            break;
        }
    }
}

function hitungEstimasi() {
    const select = document.getElementById('pilih_katalog');
    const harga = parseInt(select.options[select.selectedIndex].getAttribute('data-harga')) || 0;
    const qty = parseInt(document.getElementById('qty_katalog').value) || 0;
    document.getElementById('estimasi_biaya').value = 'Rp ' + (harga * qty).toLocaleString('id-ID');
}

function previewGambar(event) {
    const preview = document.getElementById('preview');
    const file = event.target.files[0];
    if (file) {
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    }
}
</script>
</body>
</html>