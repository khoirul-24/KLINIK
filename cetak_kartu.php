<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';
require 'vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("Error: ID Pasien tidak terbaca di URL (pastikan variabel \$row atau \$p di pasien.php sesuai).");
}

$pasien = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM pasien WHERE id_pasien = '$id'"));
if (!$pasien) {
    die("Error: Data pasien dengan ID $id tidak ditemukan di database.");
}

// Otomatis menyesuaikan nama kolom tanggal lahir & nomor HP dipasien
$raw_tgl   = $pasien['tgl_lahir'] ?? ($pasien['tanggal_lahir'] ?? '');
$tgl_lahir = !empty($raw_tgl) ? date('d-m-Y', strtotime($raw_tgl)) : '-';
$no_hp     = $pasien['no_hp'] ?? ($pasien['no_telp'] ?? ($pasien['telepon'] ?? '-'));
$jk        = $pasien['jenis_kelamin'] ?? ($pasien['jk'] ?? '-');

$logo_html = '';
if (file_exists('assets/logo.png')) {
    $logo_data = base64_encode(file_get_contents('assets/logo.png'));
    $logo_html = '<img src="data:image/png;base64,' . $logo_data . '" style="width: 36px; height: 36px; border-radius: 50%; border: 1.5px solid #fff;">';
}

$html = '
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        @page { margin: 8px; }
        body { font-family: Helvetica, Arial, sans-serif; margin: 0; padding: 0; }
        .kartu {
            width: 100%;
            border: 2px solid #0d6efd;
            border-radius: 8px;
            overflow: hidden;
            background-color: #ffffff;
        }
        .header {
            background-color: #0d6efd;
            color: #ffffff;
            padding: 8px 12px;
        }
        .header table { width: 100%; border-collapse: collapse; }
        .klinik-nama { font-size: 13px; font-weight: bold; }
        .klinik-sub { font-size: 8px; color: #dbeafe; }
        .badge-kartu {
            background-color: #ffffff;
            color: #0d6efd;
            font-size: 8px;
            font-weight: bold;
            padding: 3px 6px;
            border-radius: 4px;
        }
        .isi { padding: 10px 12px; }
        .no-rm-box {
            background-color: #eff6ff;
            border-left: 3px solid #0d6efd;
            padding: 4px 8px;
            margin-bottom: 8px;
            font-size: 11px;
            font-weight: bold;
            color: #0d6efd;
        }
        .tabel-data { width: 100%; border-collapse: collapse; font-size: 9.5px; color: #1e293b; }
        .tabel-data td { padding: 2.5px 0; vertical-align: top; }
        .label { width: 78px; color: #64748b; }
        .footer {
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 5px 12px;
            font-size: 7.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="kartu">
        <div class="header">
            <table>
                <tr>
                    <td style="width: 42px;">' . $logo_html . '</td>
                    <td>
                        <div class="klinik-nama">KLINIK ATARIS</div>
                        <div class="klinik-sub">Jl. Raya Pengasinan, Sawangan - Kota Depok</div>
                    </td>
                    <td style="text-align: right;">
                        <span class="badge-kartu">KARTU BEROBAT</span>
                    </td>
                </tr>
            </table>
        </div>
        <div class="isi">
            <div class="no-rm-box">NO. REKAM MEDIS : ' . htmlspecialchars($pasien['no_rm']) . '</div>
            <table class="tabel-data">
                <tr>
                    <td class="label">Nama Pasien</td>
                    <td><strong>: ' . htmlspecialchars($pasien['nama_pasien']) . '</strong></td>
                </tr>
                <tr>
                    <td class="label">Jenis Kelamin</td>
                    <td>: ' . htmlspecialchars($jk) . '</td>
                </tr>
                <tr>
                    <td class="label">Tgl. Lahir</td>
                    <td>: ' . htmlspecialchars($tgl_lahir) . '</td>
                </tr>
                <tr>
                    <td class="label">No. Telepon</td>
                    <td>: ' . htmlspecialchars($no_hp) . '</td>
                </tr>
                <tr>
                    <td class="label">Alamat</td>
                    <td>: ' . htmlspecialchars($pasien['alamat']) . '</td>
                </tr>
            </table>
        </div>
        <div class="footer">
            Harap bawa kartu ini setiap kali melakukan pemeriksaan di Klinik ATARIS.
        </div>
    </div>
</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper([0, 0, 260, 185], 'landscape');
$dompdf->render();
$dompdf->stream("Kartu_Pasien_" . $pasien['no_rm'] . ".pdf", ["Attachment" => false]);
?>