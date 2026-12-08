<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Cek nama kolom kode & foto di tabel katalog agar aman dari perbedaan nama kolom
$kolom_kat = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM katalog");
while ($c = mysqli_fetch_assoc($q_cols)) {
    $kolom_kat[] = $c['Field'];
}
$kol_kode = in_array('kode_item', $kolom_kat) ? 'kode_item' : (in_array('kode', $kolom_kat) ? 'kode' : '');
$kol_foto = in_array('foto', $kolom_kat) ? 'foto' : (in_array('gambar', $kolom_kat) ? 'gambar' : '');

// 1. Proses Tambah Katalog (Hanya Admin)
if (isset($_POST['tambah_katalog']) && $_SESSION['role'] == 'admin') {
    $kode_val  = mysqli_real_escape_string($conn, $_POST['kode_item']);
    $nama_item = mysqli_real_escape_string($conn, $_POST['nama_item']);
    $kategori  = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga     = (int)$_POST['harga'];
    $stok      = ($kategori == 'Layanan') ? 999 : (int)$_POST['stok'];
    $foto_nama = '';

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'kat_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
    }

    $fields = "nama_item, kategori, harga, stok";
    $values = "'$nama_item', '$kategori', '$harga', '$stok'";
    if ($kol_kode != '') {
        $fields = "$kol_kode, " . $fields;
        $values = "'$kode_val', " . $values;
    }
    if ($kol_foto != '') {
        $fields .= ", $kol_foto";
        $values .= ", '$foto_nama'";
    }

    mysqli_query($conn, "INSERT INTO katalog ($fields) VALUES ($values)");
    header("Location: katalog.php?pesan=simpan");
    exit;
}

// 2. Proses Update Katalog (Hanya Admin)
if (isset($_POST['update_katalog']) && $_SESSION['role'] == 'admin') {
    $id_katalog = (int)$_POST['id_katalog'];
    $kode_val   = mysqli_real_escape_string($conn, $_POST['kode_item']);
    $nama_item  = mysqli_real_escape_string($conn, $_POST['nama_item']);
    $kategori   = mysqli_real_escape_string($conn, $_POST['kategori']);
    $harga      = (int)$_POST['harga'];
    $stok       = ($kategori == 'Layanan') ? 999 : (int)$_POST['stok'];
    $foto_lama  = $_POST['foto_lama'] ?? '';
    $foto_nama  = $foto_lama;

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'kat_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
        if (!empty($foto_lama) && file_exists('uploads/' . $foto_lama)) {
            unlink('uploads/' . $foto_lama);
        }
    }

    $set_sql = "nama_item = '$nama_item', kategori = '$kategori', harga = '$harga', stok = '$stok'";
    if ($kol_kode != '') $set_sql .= ", $kol_kode = '$kode_val'";
    if ($kol_foto != '') $set_sql .= ", $kol_foto = '$foto_nama'";

    mysqli_query($conn, "UPDATE katalog SET $set_sql WHERE id_katalog = '$id_katalog'");
    header("Location: katalog.php?pesan=update");
    exit;
}

// 3. Proses Hapus Katalog (Hanya Admin)
if (isset($_GET['hapus']) && $_SESSION['role'] == 'admin') {
    $id = (int)$_GET['hapus'];
    if ($kol_foto != '') {
        $lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT $kol_foto FROM katalog WHERE id_katalog = '$id'"));
        if (!empty($lama[$kol_foto]) && file_exists('uploads/' . $lama[$kol_foto])) {
            unlink('uploads/' . $lama[$kol_foto]);
        }
    }
    mysqli_query($conn, "DELETE FROM katalog WHERE id_katalog = '$id'");
    header("Location: katalog.php?pesan=hapus");
    exit;
}

// Mode Edit
$edit_data = null;
if (isset($_GET['edit']) && $_SESSION['role'] == 'admin') {
    $id_edit = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM katalog WHERE id_katalog = '$id_edit'"));
}

// Saran Kode Obat Berikutnya
$jml_obat = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM katalog WHERE kategori = 'Obat'"))['total'] + 1;
$auto_kode = 'OBT-' . str_pad($jml_obat, 3, '0', STR_PAD_LEFT);

// Pencarian Katalog
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';
$sql_kat = "SELECT * FROM katalog";
if ($cari != '') {
    $sql_kat .= " WHERE nama_item LIKE '%$cari%' OR kategori LIKE '%$cari%'";
    if ($kol_kode != '') $sql_kat .= " OR $kol_kode LIKE '%$cari%'";
}
$sql_kat .= " ORDER BY kategori ASC, id_katalog DESC";
$data_katalog = mysqli_query($conn, $sql_kat);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Katalog Obat & Layanan - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <!-- Header & Pencarian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
            <div>
                <h4 class="text-primary mb-0">Kelola Katalog Obat & Layanan</h4>
                <small class="text-muted">Daftar harga obat, tarif tindakan medis, dan pemantauan stok apotek</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="m-0">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="cari" class="form-control border-primary" placeholder="Cari Kode, Nama Obat, Layanan..." value="<?= htmlspecialchars($cari); ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari != '') : ?>
                            <a href="katalog.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($_SESSION['role'] == 'admin') : ?>
                    <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formKatalogBox">
                        <?= $edit_data ? 'Edit Item Katalog' : '+ Tambah Obat / Layanan'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifikasi Alert -->
        <?php if (isset($_GET['pesan'])) : ?>
            <div id="notif_kat" class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php
                if ($_GET['pesan'] == 'simpan') echo "Item obat / layanan baru berhasil ditambahkan ke katalog!";
                elseif ($_GET['pesan'] == 'update') echo "Data katalog & stok berhasil diperbarui!";
                elseif ($_GET['pesan'] == 'hapus') echo "Item berhasil dihapus dari katalog.";
                ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <script>setTimeout(() => document.getElementById('notif_kat')?.remove(), 3000);</script>
        <?php endif; ?>

        <!-- Form Input / Edit Terpisah (Collapsible) -->
        <?php if ($_SESSION['role'] == 'admin') : ?>
        <div class="collapse <?= $edit_data ? 'show' : ''; ?> mb-4" id="formKatalogBox">
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white py-2 d-flex justify-content-between align-items-center">
                    <strong class="small"><?= $edit_data ? 'Edit Item Obat / Layanan' : 'Tambah Obat / Layanan Baru'; ?></strong>
                    <?php if ($edit_data) : ?>
                        <a href="katalog.php" class="btn btn-light btn-sm py-0">Batal Edit</a>
                    <?php endif; ?>
                </div>
                <div class="card-body bg-white">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <?php if ($edit_data) : ?>
                            <input type="hidden" name="id_katalog" value="<?= $edit_data['id_katalog']; ?>">
                            <input type="hidden" name="foto_lama" value="<?= ($kol_foto != '' ? ($edit_data[$kol_foto] ?? '') : ''); ?>">
                        <?php endif; ?>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Kode Item</label>
                            <input type="text" name="kode_item" class="form-control form-control-sm bg-light fw-bold text-primary" value="<?= $edit_data && $kol_kode != '' ? htmlspecialchars($edit_data[$kol_kode]) : $auto_kode; ?>" placeholder="OBT-004">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Nama Obat / Layanan</label>
                            <input type="text" name="nama_item" class="form-control form-control-sm" placeholder="Contoh: Asam Mefenamat 500mg" value="<?= $edit_data ? htmlspecialchars($edit_data['nama_item']) : ''; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Kategori</label>
                            <select name="kategori" id="kat_kategori" class="form-select form-select-sm" onchange="cekKategori()">
                                <option value="Obat" <?= ($edit_data && $edit_data['kategori'] == 'Obat') ? 'selected' : ''; ?>>Obat</option>
                                <option value="Layanan" <?= ($edit_data && $edit_data['kategori'] == 'Layanan') ? 'selected' : ''; ?>>Layanan</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Harga Satuan (Rp)</label>
                            <input type="number" name="harga" class="form-control form-control-sm" placeholder="15000" value="<?= $edit_data ? $edit_data['harga'] : ''; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Stok</label>
                            <input type="number" name="stok" id="kat_stok" class="form-control form-control-sm" placeholder="30" value="<?= $edit_data ? $edit_data['stok'] : '20'; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">Foto Kemasan / Layanan (Opsional)</label>
                            <input type="file" name="foto" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-md-6 d-flex align-items-end justify-content-end">
                            <button type="submit" name="<?= $edit_data ? 'update_katalog' : 'tambah_katalog'; ?>" class="btn btn-primary btn-sm px-4">
                                <?= $edit_data ? 'Simpan Perubahan' : 'Simpan Katalog'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel Katalog -->
        <div class="card border-primary">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0 small">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" style="width: 40px;">No</th>
                            <th class="text-center" style="width: 55px;">Foto</th>
                            <th style="width: 90px;">Kode</th>
                            <th>Nama Obat / Layanan</th>
                            <th class="text-center" style="width: 95px;">Kategori</th>
                            <th style="width: 120px;">Harga Satuan</th>
                            <th class="text-center" style="width: 75px;">Stok</th>
                            <?php if ($_SESSION['role'] == 'admin') : ?>
                                <th style="width: 120px;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_katalog) > 0) : ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($data_katalog)) : ?>
                            <?php
                                $kode_tampil = ($kol_kode != '' && !empty($row[$kol_kode])) ? $row[$kol_kode] : 'ITEM-' . $row['id_katalog'];
                                $foto_tampil = ($kol_foto != '') ? ($row[$kol_foto] ?? '') : '';
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td class="text-center">
                                    <?php if (!empty($foto_tampil) && file_exists('uploads/' . $foto_tampil)) : ?>
                                        <img src="uploads/<?= $foto_tampil; ?>" class="rounded border" style="width: 32px; height: 32px; object-fit: cover;">
                                    <?php else : ?>
                                        <span class="badge bg-light text-muted border">No Img</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($kode_tampil); ?></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_item']); ?></td>
                                <td class="text-center">
                                    <span class="badge <?= ($row['kategori'] == 'Obat') ? 'bg-primary' : 'bg-info text-dark'; ?>">
                                        <?= htmlspecialchars($row['kategori']); ?>
                                    </span>
                                </td>
                                <td>Rp <?= number_format($row['harga'], 0, ',', '.'); ?></td>
                                <td class="text-center fw-bold">
                                    <?php if ($row['kategori'] == 'Layanan') : ?>
                                        <span class="text-primary fs-6">&infin;</span>
                                    <?php else : ?>
                                        <span class="<?= ($row['stok'] <= 5) ? 'text-danger' : 'text-dark'; ?>"><?= $row['stok']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($_SESSION['role'] == 'admin') : ?>
                                    <td>
                                        <a href="katalog.php?edit=<?= $row['id_katalog']; ?>" class="btn btn-warning btn-sm py-0">Edit</a>
                                        <a href="katalog.php?hapus=<?= $row['id_katalog']; ?>" class="btn btn-outline-danger btn-sm py-0" onclick="return confirm('Hapus item ini dari katalog?')">Hapus</a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-3">Belum ada data obat atau layanan.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function cekKategori() {
    const kat = document.getElementById('kat_kategori').value;
    const stokInput = document.getElementById('kat_stok');
    if (kat === 'Layanan') {
        stokInput.value = 999;
        stokInput.readOnly = true;
    } else {
        stokInput.value = 20;
        stokInput.readOnly = false;
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>