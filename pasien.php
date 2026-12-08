<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Deteksi nama kolom asli di tabel pasien agar aman saat INSERT & UPDATE
$kolom_pas = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM pasien");
while ($c = mysqli_fetch_assoc($q_cols)) {
    $kolom_pas[] = $c['Field'];
}
$kol_tgl  = in_array('tgl_lahir', $kolom_pas) ? 'tgl_lahir' : (in_array('tanggal_lahir', $kolom_pas) ? 'tanggal_lahir' : '');
$kol_jk   = in_array('jenis_kelamin', $kolom_pas) ? 'jenis_kelamin' : (in_array('jk', $kolom_pas) ? 'jk' : '');
$kol_hp   = in_array('no_hp', $kolom_pas) ? 'no_hp' : (in_array('no_telp', $kolom_pas) ? 'no_telp' : (in_array('telepon', $kolom_pas) ? 'telepon' : ''));
$kol_foto = in_array('foto', $kolom_pas) ? 'foto' : (in_array('foto_pasien', $kolom_pas) ? 'foto_pasien' : '');

// 1. Proses Tambah Pasien (Hanya Admin)
if (isset($_POST['tambah_pasien']) && $_SESSION['role'] == 'admin') {
    $no_rm         = mysqli_real_escape_string($conn, $_POST['no_rm']);
    $nama_pasien   = mysqli_real_escape_string($conn, $_POST['nama_pasien']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $tgl_lahir     = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $no_hp         = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat']);
    $foto_nama     = '';

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'pasien_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
    }

    $fields = ["no_rm", "nama_pasien", "alamat"];
    $values = ["'$no_rm'", "'$nama_pasien'", "'$alamat'"];

    if ($kol_jk != '') { $fields[] = $kol_jk; $values[] = "'$jenis_kelamin'"; }
    if ($kol_tgl != '' && !empty($tgl_lahir)) { $fields[] = $kol_tgl; $values[] = "'$tgl_lahir'"; }
    if ($kol_hp != '') { $fields[] = $kol_hp; $values[] = "'$no_hp'"; }
    if ($kol_foto != '') { $fields[] = $kol_foto; $values[] = "'$foto_nama'"; }

    mysqli_query($conn, "INSERT INTO pasien (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $values) . ")");
    header("Location: pasien.php?pesan=simpan");
    exit;
}

// 2. Proses Update Pasien (Hanya Admin)
if (isset($_POST['update_pasien']) && $_SESSION['role'] == 'admin') {
    $id_pasien     = (int)$_POST['id_pasien'];
    $no_rm         = mysqli_real_escape_string($conn, $_POST['no_rm']);
    $nama_pasien   = mysqli_real_escape_string($conn, $_POST['nama_pasien']);
    $jenis_kelamin = mysqli_real_escape_string($conn, $_POST['jenis_kelamin']);
    $tgl_lahir     = mysqli_real_escape_string($conn, $_POST['tgl_lahir']);
    $no_hp         = mysqli_real_escape_string($conn, $_POST['no_hp']);
    $alamat        = mysqli_real_escape_string($conn, $_POST['alamat']);
    $foto_lama     = $_POST['foto_lama'] ?? '';
    $foto_nama     = $foto_lama;

    if ($kol_foto != '' && !empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) mkdir('uploads', 0777, true);
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nama = 'pasien_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto_nama);
        if (!empty($foto_lama) && file_exists('uploads/' . $foto_lama)) {
            unlink('uploads/' . $foto_lama);
        }
    }

    $sets = ["no_rm = '$no_rm'", "nama_pasien = '$nama_pasien'", "alamat = '$alamat'"];
    if ($kol_jk != '') { $sets[] = "$kol_jk = '$jenis_kelamin'"; }
    if ($kol_tgl != '' && !empty($tgl_lahir)) { $sets[] = "$kol_tgl = '$tgl_lahir'"; }
    if ($kol_hp != '') { $sets[] = "$kol_hp = '$no_hp'"; }
    if ($kol_foto != '') { $sets[] = "$kol_foto = '$foto_nama'"; }

    mysqli_query($conn, "UPDATE pasien SET " . implode(', ', $sets) . " WHERE id_pasien = '$id_pasien'");
    header("Location: pasien.php?pesan=update");
    exit;
}

// 3. Proses Hapus Pasien (Hanya Admin)
if (isset($_GET['hapus']) && $_SESSION['role'] == 'admin') {
    $id = (int)$_GET['hapus'];
    if ($kol_foto != '') {
        $lama = mysqli_fetch_assoc(mysqli_query($conn, "SELECT $kol_foto FROM pasien WHERE id_pasien = '$id'"));
        if (!empty($lama[$kol_foto]) && file_exists('uploads/' . $lama[$kol_foto])) {
            unlink('uploads/' . $lama[$kol_foto]);
        }
    }
    mysqli_query($conn, "DELETE FROM pasien WHERE id_pasien = '$id'");
    header("Location: pasien.php?pesan=hapus");
    exit;
}

// Mode Edit
$edit_data = null;
if (isset($_GET['edit']) && $_SESSION['role'] == 'admin') {
    $id_edit = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pasien WHERE id_pasien = '$id_edit'"));
}

// Generate No. RM Otomatis
$last_rm = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM pasien"))['total'] + 1;
$auto_rm = 'RM-' . str_pad($last_rm, 3, '0', STR_PAD_LEFT);

// Pencarian Pasien
$cari = isset($_GET['cari']) ? mysqli_real_escape_string($conn, $_GET['cari']) : '';
$sql_pasien = "SELECT * FROM pasien";
if ($cari != '') {
    $sql_pasien .= " WHERE no_rm LIKE '%$cari%' OR nama_pasien LIKE '%$cari%' OR alamat LIKE '%$cari%'";
    if ($kol_hp != '') $sql_pasien .= " OR $kol_hp LIKE '%$cari%'";
}
$sql_pasien .= " ORDER BY id_pasien DESC";
$data_pasien = mysqli_query($conn, $sql_pasien);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pasien - SIM Klinik</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="d-flex">
    <?php include 'sidebar.php'; ?>

    <div class="flex-grow-1 p-4">
        <!-- Header & Pencarian -->
        <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-2 mb-3 gap-2">
            <div>
                <h4 class="text-primary mb-0">Master Data Pasien</h4>
                <small class="text-muted">Klik foto pasien untuk memperbesar tampilan langsung di layar</small>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <form method="GET" class="m-0">
                    <div class="input-group input-group-sm" style="width: 260px;">
                        <input type="text" name="cari" class="form-control border-primary" placeholder="Cari No. RM, Nama, HP..." value="<?= htmlspecialchars($cari); ?>">
                        <button type="submit" class="btn btn-primary">Cari</button>
                        <?php if ($cari != '') : ?>
                            <a href="pasien.php" class="btn btn-outline-secondary">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>
                <?php if ($_SESSION['role'] == 'admin') : ?>
                    <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#formPasienBox">
                        <?= $edit_data ? 'Edit Data Pasien' : '+ Tambah Pasien Baru'; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Notifikasi Alert -->
        <?php if (isset($_GET['pesan'])) : ?>
            <div id="notif_pasien" class="alert alert-success alert-dismissible fade show py-2 small" role="alert">
                <?php
                if ($_GET['pesan'] == 'simpan') echo "Data pasien baru berhasil ditambahkan!";
                elseif ($_GET['pesan'] == 'update') echo "Data pasien berhasil diperbarui!";
                elseif ($_GET['pesan'] == 'hapus') echo "Data pasien berhasil dihapus.";
                ?>
                <button type="button" class="btn-close py-2" data-bs-dismiss="alert"></button>
            </div>
            <script>setTimeout(() => document.getElementById('notif_pasien')?.remove(), 3000);</script>
        <?php endif; ?>

        <!-- Form Input / Edit Terpisah (Collapsible) -->
        <?php if ($_SESSION['role'] == 'admin') : ?>
        <?php
            $val_jk   = ($edit_data && $kol_jk != '') ? ($edit_data[$kol_jk] ?? 'Laki-laki') : 'Laki-laki';
            $val_tgl  = ($edit_data && $kol_tgl != '') ? ($edit_data[$kol_tgl] ?? '') : '';
            $val_hp   = ($edit_data && $kol_hp != '') ? ($edit_data[$kol_hp] ?? '') : '';
        ?>
        <div class="collapse <?= $edit_data ? 'show' : ''; ?> mb-4" id="formPasienBox">
            <div class="card border-primary shadow-sm">
                <div class="card-header bg-primary text-white py-2 d-flex justify-content-between align-items-center">
                    <strong class="small"><?= $edit_data ? 'Edit Identitas Pasien' : 'Registrasi Pasien Baru'; ?></strong>
                    <?php if ($edit_data) : ?>
                        <a href="pasien.php" class="btn btn-light btn-sm py-0">Batal Edit</a>
                    <?php endif; ?>
                </div>
                <div class="card-body bg-white">
                    <form method="POST" enctype="multipart/form-data" class="row g-3">
                        <?php if ($edit_data) : ?>
                            <input type="hidden" name="id_pasien" value="<?= $edit_data['id_pasien']; ?>">
                            <input type="hidden" name="foto_lama" value="<?= ($kol_foto != '' ? ($edit_data[$kol_foto] ?? '') : ''); ?>">
                        <?php endif; ?>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">No. Rekam Medis</label>
                            <input type="text" name="no_rm" class="form-control form-control-sm bg-light fw-bold text-primary" value="<?= $edit_data ? htmlspecialchars($edit_data['no_rm']) : $auto_rm; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Nama Lengkap Pasien</label>
                            <input type="text" name="nama_pasien" class="form-control form-control-sm" placeholder="Contoh: Siti Nurhaliza" value="<?= $edit_data ? htmlspecialchars($edit_data['nama_pasien']) : ''; ?>" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-select form-select-sm" required>
                                <option value="Laki-laki" <?= ($val_jk == 'Laki-laki') ? 'selected' : ''; ?>>Laki-laki</option>
                                <option value="Perempuan" <?= ($val_jk == 'Perempuan') ? 'selected' : ''; ?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">Tanggal Lahir</label>
                            <input type="date" name="tgl_lahir" class="form-control form-control-sm" value="<?= htmlspecialchars($val_tgl); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-bold mb-1">No. Telepon / HP</label>
                            <input type="text" name="no_hp" class="form-control form-control-sm" placeholder="0812..." value="<?= htmlspecialchars($val_hp); ?>">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold mb-1">Alamat Lengkap</label>
                            <input type="text" name="alamat" class="form-control form-control-sm" placeholder="Jl. Raya Sawangan..." value="<?= $edit_data ? htmlspecialchars($edit_data['alamat']) : ''; ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold mb-1">Foto Pasien (Opsional)</label>
                            <input type="file" name="foto" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" name="<?= $edit_data ? 'update_pasien' : 'tambah_pasien'; ?>" class="btn btn-primary btn-sm w-100">
                                <?= $edit_data ? 'Simpan Perubahan' : 'Simpan Data Pasien'; ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Tabel Data Pasien -->
        <div class="card border-primary">
            <div class="card-body p-0 table-responsive">
                <table class="table table-bordered table-hover table-sm align-middle mb-0 small">
                    <thead class="table-primary">
                        <tr>
                            <th class="text-center" style="width: 40px;">No</th>
                            <th class="text-center" style="width: 75px;">Foto</th>
                            <th style="width: 85px;">No. RM</th>
                            <th>Nama Pasien</th>
                            <th style="width: 95px;">Gender</th>
                            <th style="width: 100px;">Tgl. Lahir</th>
                            <th style="width: 115px;">No. HP</th>
                            <th>Alamat</th>
                            <th style="width: 245px;">Aksi & Pintasan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_pasien) > 0) : ?>
                            <?php $no = 1; while ($row = mysqli_fetch_assoc($data_pasien)) : ?>
                            <?php
                                $tgl_row     = ($kol_tgl != '') ? ($row[$kol_tgl] ?? '') : '';
                                $jk_row      = ($kol_jk != '') ? ($row[$kol_jk] ?? '-') : '-';
                                $hp_row      = ($kol_hp != '') ? ($row[$kol_hp] ?? '-') : '-';
                                $foto_pasien = ($kol_foto != '') ? ($row[$kol_foto] ?? '') : '';
                            ?>
                            <tr>
                                <td class="text-center"><?= $no++; ?></td>
                                <td class="text-center py-1">
                                    <?php if (!empty($foto_pasien) && file_exists('uploads/' . $foto_pasien)) : ?>
                                        <img src="uploads/<?= htmlspecialchars($foto_pasien); ?>" 
                                             onclick="lihatFoto('uploads/<?= htmlspecialchars($foto_pasien); ?>', '<?= htmlspecialchars($row['no_rm'] . ' - ' . $row['nama_pasien'], ENT_QUOTES); ?>')" 
                                             class="rounded border shadow-sm" 
                                             style="width: 55px; height: 55px; object-fit: cover; cursor: pointer;" 
                                             title="Klik untuk memperbesar foto">
                                    <?php else : ?>
                                        <span class="badge bg-light text-muted border py-2">No Foto</span>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary"><?= htmlspecialchars($row['no_rm']); ?></span></td>
                                <td class="fw-bold"><?= htmlspecialchars($row['nama_pasien']); ?></td>
                                <td><?= htmlspecialchars($jk_row); ?></td>
                                <td><?= !empty($tgl_row) ? date('d-m-Y', strtotime($tgl_row)) : '-'; ?></td>
                                <td><?= htmlspecialchars($hp_row); ?></td>
                                <td><?= htmlspecialchars($row['alamat']); ?></td>
                                <td>
                                    <a href="cetak_kartu.php?id=<?= $row['id_pasien']; ?>" target="_blank" class="btn btn-outline-primary btn-sm py-0">Kartu</a>
                                    <?php if ($_SESSION['role'] == 'admin') : ?>
                                        <a href="tambah_rm.php?id_pasien=<?= $row['id_pasien']; ?>" class="btn btn-success btn-sm py-0">+ RM</a>
                                        <a href="pasien.php?edit=<?= $row['id_pasien']; ?>" class="btn btn-warning btn-sm py-0">Edit</a>
                                        <a href="pasien.php?hapus=<?= $row['id_pasien']; ?>" class="btn btn-outline-danger btn-sm py-0" onclick="return confirm('Hapus data pasien ini?')">Hapus</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else : ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-3">Belum ada data pasien terdaftar.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Popup Preview Foto (Tampil di Halaman yang Sama) -->
<div class="modal fade" id="modalPreviewFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white py-2">
                <h6 class="modal-title" id="judulPreviewFoto">Foto Pasien</h6>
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