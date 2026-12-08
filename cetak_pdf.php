<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

// Cek nama kolom foto di tabel pasien
$kolom_pas = [];
$q_cols = mysqli_query($conn, "SHOW COLUMNS FROM pasien");
while ($c = mysqli_fetch_assoc($q_cols)) {
    $kolom_pas[] = $c['Field'];
}
$kol_foto_pasien = in_array('foto', $kolom_pas) ? 'foto' : (in_array('foto_pasien', $kolom_pas) ? 'foto_pasien' : '');
$select_foto     = ($kol_foto_pasien != '') ? ", p.$kol_foto_pasien AS foto_pasien" : "";

// filter periode tanggal 
$dari   = isset($_GET['dari']) ? mysqli_real_escape_string($conn, $_GET['dari']) : '';
$sampai = isset($_GET['sampai']) ? mysqli_real_escape_string($conn, $_GET['sampai']) : '';

$kondisi_tgl   = "";
$label_periode = "Semua Periode Pemeriksaan";

if (!empty($dari) && !empty($sampai)) {
    $kondisi_tgl   = " WHERE rm.tgl_periksa BETWEEN '$dari' AND '$sampai' ";
    $label_periode = "Periode: " . date('d-m-Y', strtotime($dari)) . " s/d " . date('d-m-Y', strtotime($sampai));
} elseif (!empty($dari)) {
    $kondisi_tgl   = " WHERE rm.tgl_periksa >= '$dari' ";
    $label_periode = "Periode: Mulai " . date('d-m-Y', strtotime($dari));
} elseif (!empty($sampai)) {
    $kondisi_tgl   = " WHERE rm.tgl_periksa <= '$sampai' ";
    $label_periode = "Periode: Sampai " . date('d-m-Y', strtotime($sampai));
}

$query = mysqli_query($conn, "SELECT rm.*, p.no_rm, p.nama_pasien $select_foto, d.nama_dokter, k.nama_item, byr.total_harga, byr.status_bayar
                              FROM rekam_medis rm
                              JOIN pasien p ON rm.id_pasien = p.id_pasien
                              JOIN dokter d ON rm.id_dokter = d.id_dokter
                              LEFT JOIN pembayaran byr ON rm.id_rm = byr.id_rm
                              LEFT JOIN katalog k ON byr.id_katalog = k.id_katalog
                              $kondisi_tgl
                              ORDER BY rm.id_rm DESC");

// Encode logo & tanda tangan
$logo_html = '';
if (file_exists('assets/logo.png')) {
    $logo_b64  = base64_encode(file_get_contents('assets/logo.png'));
    $logo_html = '<img src="data:image/png;base64,' . $logo_b64 . '" style="width: 55px; height: 55px; border-radius: 50%;">';
}

$ttd_html = '<br><br><br>';
if (file_exists('assets/ttd.png')) {
    $ttd_b64  = base64_encode(file_get_contents('assets/ttd.png'));
    $ttd_html = '<img src="data:image/png;base64,' . $ttd_b64 . '" style="width: 110px; height: auto; margin: 4px 0;">';
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #1e293b; }
        .kop { width: 100%; border-bottom: 2.5px solid #0d6efd; padding-bottom: 8px; margin-bottom: 12px; }
        .kop td { vertical-align: middle; }
        .judul-laporan { text-align: center; margin-bottom: 12px; }
        .judul-laporan h3 { margin: 0; color: #0d6efd; font-size: 15px; }
        .judul-laporan p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.data th { background-color: #0d6efd; color: #ffffff; padding: 6px; border: 1px solid #0b5ed7; font-size: 10px; }
        table.data td { padding: 5px 6px; border: 1px solid #cbd5e1; font-size: 10px; vertical-align: middle; }
        .total-row { background-color: #eff6ff; font-weight: bold; }
        .ttd-box { width: 220px; float: right; text-align: center; font-size: 10.5px; margin-top: 10px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 65px;">' . $logo_html . '</td>
            <td>
                <div style="font-size: 17px; font-weight: bold; color: #0d6efd;">KLINIK ATARIS</div>
                <div style="font-size: 10px; color: #475569;">Jl. Raya Pengasinan, Sawangan, Kota Depok, Jawa Barat</div>
                <div style="font-size: 9.5px; color: #64748b;">Telp: (+62) 8787867710 | Email: khoirulatqiya@gmail.com</div>
            </td>
        </tr>
    </table>

    <div class="judul-laporan">
        <h3>LAPORAN DATA REKAM MEDIS & PENDAPATAN PASIEN</h3>
        <p>' . htmlspecialchars($label_periode) . '</p>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th style="width: 24px;">No</th>
                <th style="width: 44px;">Foto</th>
                <th style="width: 62px;">Tanggal</th>
                <th style="width: 52px;">No. RM</th>
                <th>Nama Pasien</th>
                <th>Dokter Pemeriksa</th>
                <th>Diagnosa</th>
                <th>Obat / Layanan</th>
                <th style="width: 82px;">Total Biaya</th>
                <th style="width: 60px;">Status</th>
            </tr>
        </thead>
        <tbody>';

$no = 1;
$grand_total = 0;

if (mysqli_num_rows($query) > 0) {
    while ($row = mysqli_fetch_assoc($query)) {
        $biaya = (int)($row['total_harga'] ?? 0);
        $grand_total += $biaya;

        // Konversi foto pasien ke Base64 agar tampil di Dompdf
        $foto_td = '<span style="color: #94a3b8; font-size: 9px;">-</span>';
        $nama_file_foto = $row['foto_pasien'] ?? '';
        if (!empty($nama_file_foto) && file_exists('uploads/' . $nama_file_foto)) {
            $path_foto = 'uploads/' . $nama_file_foto;
            $ext_foto  = strtolower(pathinfo($path_foto, PATHINFO_EXTENSION));
            $mime_foto = ($ext_foto == 'png') ? 'image/png' : (($ext_foto == 'webp') ? 'image/webp' : 'image/jpeg');
            $b64_foto  = base64_encode(file_get_contents($path_foto));
            $foto_td   = '<img src="data:' . $mime_foto . ';base64,' . $b64_foto . '" style="width: 34px; height: 34px; border-radius: 4px; border: 1px solid #cbd5e1; object-fit: cover;">';
        }

        $html .= '
            <tr>
                <td style="text-align: center;">' . $no++ . '</td>
                <td style="text-align: center;">' . $foto_td . '</td>
                <td style="text-align: center;">' . date('d-m-Y', strtotime($row['tgl_periksa'])) . '</td>
                <td style="text-align: center;"><strong>' . htmlspecialchars($row['no_rm']) . '</strong></td>
                <td>' . htmlspecialchars($row['nama_pasien']) . '</td>
                <td>' . htmlspecialchars($row['nama_dokter']) . '</td>
                <td>' . htmlspecialchars($row['diagnosa']) . '</td>
                <td>' . htmlspecialchars($row['nama_item'] ?? '-') . '</td>
                <td style="text-align: right;">Rp ' . number_format($biaya, 0, ',', '.') . '</td>
                <td style="text-align: center;">' . htmlspecialchars($row['status_bayar'] ?? '-') . '</td>
            </tr>';
    }
} else {
    $html .= '<tr><td colspan="10" style="text-align: center; padding: 12px; color: #64748b;">Tidak ada data rekam medis pada periode tersebut.</td></tr>';
}

$html .= '
            <tr class="total-row">
                <td colspan="8" style="text-align: right;">TOTAL KESELURUHAN BIAYA :</td>
                <td style="text-align: right;">Rp ' . number_format($grand_total, 0, ',', '.') . '</td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <div class="ttd-box">
        <div>Depok, ' . date('d F Y') . '</div>
        <div>Penanggung Jawab Klinik,</div>
        ' . $ttd_html . '
        <div><strong><u>Khoirul Atqiya</u></strong></div>
        <div style="font-size: 9px; color: #64748b;">NIM. 251011750176</div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();
$dompdf->stream("Laporan_Rekam_Medis_Klinik_Ataris.pdf", ["Attachment" => false]);
?>