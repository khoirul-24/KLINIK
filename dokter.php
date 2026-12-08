<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Deteksi otomatis nama kolom asli di tabel dokter
$kolom_dok = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM dokter");
while ($c = mysqli_fetch_assoc($q_cols)) {
    $kolom_dok[] = $c['Field'];
}
$kol_hp   = in_array('no_hp', $kolom_dok) ? 'no_hp' : (in_array('no_telp', $kolom_dok) ? 'no_telp' : (in_array('telepon', $kolom_dok) ? 'telepon' : ''));
$kol_foto = in_array('foto', $kolom_dok) ? 'foto' : (in_array('foto_dokter', $kolom_dok) ? 'foto_dokter' : '');

// 1. Proses Tambah Dokter (Hanya Admin)
if (isset($_POST['tambah_dokter']) && $_SESSION['role'] == 'admin') {
    $nama_dokter    = mysqli_real_escape_string($conn, $_POST['nama_dokter']);
    $spesialis      = mysqli_real_escape_string($conn, $_POST['spesialis']);
    $no_hp          = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $jadwal_praktik = mysqli_real_escape_string($conn, $_POST['jadwal_praktik']);
    $foto_nama      = '';

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'dokter_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
    }

    $fields = ["nama_dokter", "spesialis", "jadwal_praktik"];
    $values = ["'$nama_dokter'", "'$spesialis'", "'$jadwal_praktik'"];

    if ($kol_hp != '')   { $fields[] = $kol_hp;   $values[] = "'$no_hp'"; }
    if ($kol_foto != '') { $fields[] = $kol_foto; $values[] = "'$foto_nama'"; }

    mysqli_query($conn, "INSERT INTO dokter (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")");
    header("Location: dokter.php?pesan=simpan");
    exit;
}

// 2. Proses Update Dokter (Hanya Admin)
if (isset($_POST['update_dokter']) && $_SESSION['role'] == 'admin') {
    $id_dokter      = (int)$_POST['id_dokter'];
    $nama_dokter    = mysqli_real_escape_string($conn, $_POST['nama_dokter']);
    $spesialis      = mysqli_real_escape_string($conn, $_POST['spesialis']);
    $no_hp          = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $jadwal_praktik = mysqli_real_escape_string($conn, $_POST['jadwal_praktik']);
    $foto_lama      = $_POST['foto_lama'] ?? '';
    $foto_nama      = $foto_lama;

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'dokter_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
        if (!empty($foto_lama) && file_exists('uploads/' . $foto_lama)) {
            unlink('uploads/' . $foto_lama);
        }
    }

    $sets = [
        "nama_dokter = '$nama_dokter'",
        "spesialis = '$spesialis'",
        "jadwal_praktik = '$jadwal_praktik'"
    ];
    if ($kol_hp != '')   { $sets[] = "$kol_hp = '$no_hp'"; }
    if ($kol_foto != '') { $sets[] = "$kol_foto = '$foto_nama'"; }

    mysqli_query($conn, "UPDATE dokter SET " . implode(', ', $sets) . " WHERE id_dokter = '$id_dokter'");
    header("Location: dokter.php?pesan=update");
    exit;
}

// 3. Proses Hapus Dokter (Hanya Admin)
if (isset($_GET['hapus']) && $_SESSION['role'] == 'admin') {
    $id = (int)$_GET['hapus'];
    if ($kol_foto != '') {
        $lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT $kol_foto FROM dokter WHERE id_dokter = '$id'"));
        if (!empty($lama[$kol_foto]) && file_exists('uploads/' . $lama[$kol_foto])) {
            unlink('uploads/' . $lama[$kol_foto]);
        }
    }
    mysqli_query($conn, "DELETE FROM dokter WHERE id_dokter = '$id'");
    header("Location: dokter.php?pesan=hapus");
    exit;
}

// Mode Edit
$edit_data = null;
if (isset($_GET['edit']) && $_SESSION['role'] == 'admin') {
    $id_edit = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM dokter WHERE id_dokter = '$id_edit'"));
}

// Pencarian Dokter
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';
$sql_dokter = "SELECT * FROM dokter";
if ($cari != '') {
    $sql_dokter .= " WHERE nama_dokter LIKE '%$cari%' OR spesialis LIKE '%$cari%' OR jadwal_praktik LIKE '%$cari%'";
    if ($kol_hp != '') $sql_dokter .= " OR $kol_hp LIKE '%$cari%'";
}
$sql_dokter .= " ORDER BY id_dokter ASC";
$data_dokter = mysqli_query($conn, $sql_dokter);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Dokter - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <!-- Header & Pencarian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
            <div>
                <h4 class="text-primary mb-0">Master Data Dokter & Jadwal Praktik</h4>
                <small class="text-muted">Klik foto dokter untuk melihat ukuran penuh langsung di layar</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="m-0">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="cari" class="form-control border-primary" placeholder="Cari Nama Dokter, Poli, Jadwal..." value="<?= htmlspecialchars($cari); ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari != '') : ?>
                            <a href="dokter.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($_SESSION['role'] == 'admin') : ?>
                    <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formDokterBox">
                        <?= $edit_data ? 'Edit Data Dokter' : '+ Tambah Dokter Baru'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifikasi Alert -->
        <?php if (isset($_GET['pesan'])) : ?>
            <div id="notif_dokter" class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php
                if ($_GET['pesan'] == 'simpan') echo "Data dokter baru berhasil ditambahkan!";
                elseif ($_GET['pesan'] == 'update') echo "Data dokter & jadwal berhasil diperbarui!";
                elseif ($_GET['pesan'] == 'hapus') echo "Data dokter berhasil dihapus.";
                ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <script>setTimeout(() => document.getElementById('notif_dokter')?.remove(), 3000);</script>
        <?php endif; ?>

        <!-- Form Input / Edit Terpisah -->
        <?php if ($_SESSION['role'] == 'admin') : ?>
        <?php $val_hp = ($edit_data && $kol_hp != '') ? ($edit_data[$kol_hp] ?? '') : ''; ?>
        <div class="collapse <?= $edit_data ? 'show' : ''; ?> mb-4" id="formDokterBox">
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white py-2 d-flex justify-content-between align-items-center">
                    <strong class="small"><?= $edit_data ? 'Edit Data Dokter' : 'Tambah Dokter Praktik Baru'; ?></strong>
                    <?php if ($edit_data) : ?>
                        <a href="dokter.php" class="btn btn-light btn-sm py-0">Batal Edit</a>
                    <?php endif; ?>
                </div>
                <div class="card-body bg-white">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <?php if ($edit_data) : ?>
                            <input type="hidden" name="id_dokter" value="<?= $edit_data['id_dokter']; ?>">
                            <input type="hidden" name="foto_lama" value="<?= ($kol_foto != '' ? ($edit_data[$kol_foto] ?? '') : ''); ?>">
                        <?php endif; ?>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Nama Lengkap & Gelar</label>
                            <input type="text" name="nama_dokter" class="form-control form-control-sm" placeholder="Contoh: dr. Siti Aminah" value="<?= $edit_data ? htmlspecialchars($edit_data['nama_dokter']) : ''; ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold mb-1">Spesialis / Poli</label>
                            <input type="text" name="spesialis" class="form-control form-control-sm" placeholder="Contoh: Poli Umum / Gigi" value="<?= $edit_data ? htmlspecialchars($edit_data['spesialis']) : ''; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">No. Telepon / HP</label>
                            <input type="text" name="no_hp" class="form-control form-control-sm" placeholder="0812..." value="<?= htmlspecialchars($val_hp); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Jadwal Praktik</label>
                            <input type="text" name="jadwal_praktik" class="form-control form-control-sm" placeholder="Senin - Kamis (08.00 - 14.00)" value="<?= $edit_data ? htmlspecialchars($edit_data['jadwal_praktik']) : ''; ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold mb-1">Foto Profil Dokter (Opsional)</label>
                            <input type="file" name="foto" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-md-6 d-flex align-items-end justify-content-end">
                            <button type="submit" name="<?= $edit_data ? 'update_dokter' : 'tambah_dokter'; ?>" class="btn btn-primary btn-sm px-4">
                                <?= $edit_data ? 'Simpan Perubahan' : 'Simpan Data Dokter'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel Data Dokter -->
        <div class="card border-primary">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0 small">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" style="width: 40px;">No</th>
                            <th class="text-center" style="width: 75px;">Foto</th>
                            <th>Nama Dokter</th>
                            <th>Spesialis / Poli</th>
                            <th>No. HP</th>
                            <th>Jadwal Praktik</th>
                            <?php if ($_SESSION['role'] == 'admin') : ?>
                                <th style="width: 120px;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_dokter) > 0) : ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($data_dokter)) : ?>
                            <?php
                                $hp_row   = ($kol_hp != '') ? ($row[$kol_hp] ?? '-') : '-';
                                $foto_dok = ($kol_foto != '') ? ($row[$kol_foto] ?? '') : '';
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td class="text-center py-1">
                                    <?php if (!empty($foto_dok) && file_exists('uploads/' . $foto_dok)) : ?>
                                        <img src="uploads/<?= htmlspecialchars($foto_dok); ?>" 
                                             onclick="lihatFoto('uploads/<?= htmlspecialchars($foto_dok); ?>', '<?= htmlspecialchars($row['nama_dokter'] . ' (' . $row['spesialis'] . ')', ENT_QUOTES); ?>')" 
                                             class="rounded border shadow-sm" 
                                             style="width: 55px; height: 55px; object-fit: cover; cursor: pointer;" 
                                             title="Klik untuk memperbesar foto">
                                    <?php else : ?>
                                        <span class="badge bg-secondary py-2">No Foto</span>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_dokter']); ?></td>
                                <td><span class="badge bg-info text-dark"><?= htmlspecialchars($row['spesialis']); ?></span></td>
                                <td><?= htmlspecialchars($hp_row ?: '-'); ?></td>
                                <td><?= htmlspecialchars($row['jadwal_praktik']); ?></td>
                                <?php if ($_SESSION['role'] == 'admin') : ?>
                                    <td>
                                        <a href="dokter.php?edit=<?= $row['id_dokter']; ?>" class="btn btn-warning btn-sm py-0">Edit</a>
                                        <a href="dokter.php?hapus=<?= $row['id_dokter']; ?>" class="btn btn-outline-danger btn-sm py-0" onclick="return confirm('Hapus data dokter ini?')">Hapus</a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-3">Belum ada data dokter terdaftar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Popup Preview Foto -->
<div class="modal fade" id="modalPreviewFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title" id="judulPreviewFoto">Foto Dokter</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body text-center bg-light p-3">
                <img id="gambarPreviewFoto" src="" class="img-fluid rounded border shadow-sm" style="max-height: 420px; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function lihatFoto(src, judul) {
    document.getElementById('gambarPreviewFoto').src = src;
    document.getElementById('judulPreviewFoto').innerText = judul;
    new bootstrap.Modal(document.getElementById('modalPreviewFoto')).show();
}
</script>
</body>
</html>