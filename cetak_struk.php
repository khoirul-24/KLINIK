<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}

require 'vendor/autoload.php';
include 'koneksi.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$id = (int)$_GET['id'];
$sql = "SELECT byr.*, p.no_rm, p.nama_pasien, d.nama_dokter, rm.diagnosa, k.kode_item, k.nama_item, k.kategori, k.harga 
        FROM pembayaran byr
        JOIN rekam_medis rm ON byr.id_rm = rm.id_rm
        JOIN pasien p ON rm.id_pasien = p.id_pasien
        JOIN dokter d ON rm.id_dokter = d.id_dokter
        JOIN katalog k ON byr.id_katalog = k.id_katalog
        WHERE byr.id_bayar = '$id'";
$data = mysqli_fetch_assoc(mysqli_query($conn, $sql));

// Konversi Logo & TTD ke Base64
$logo_html = '';
if (file_exists('assets/logo.png')) {
    $base64_logo = 'data:image/png;base64,' . base64_encode(file_get_contents('assets/logo.png'));
    $logo_html = '<img src="' . $base64_logo . '" style="width: 48px; height: 48px; border-radius: 6px;">';
}

$ttd_html = '<div style="height: 55px;"></div>';
if (file_exists('assets/ttd.png')) {
    $base64_ttd = 'data:image/png;base64,' . base64_encode(file_get_contents('assets/ttd.png'));
    $ttd_html = '<div style="height: 55px; text-align: center;"><img src="' . $base64_ttd . '" style="height: 50px; object-fit: contain;"></div>';
}

$nama_kasir = $_SESSION['nama_petugas'] ?? 'Petugas Kasir';

$html = '
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Helvetica, Arial, sans-serif; font-size: 11px; color: #212529; }
        .kop { width: 100%; border-bottom: 2px solid #0d6efd; padding-bottom: 8px; margin-bottom: 12px; }
        .title { font-size: 15px; font-weight: bold; color: #0d6efd; margin: 0; }
        .info-table { width: 100%; margin-bottom: 12px; font-size: 11px; }
        .item-table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        .item-table th { background-color: #0d6efd; color: #fff; padding: 7px; text-align: left; border: 1px solid #0b5ed7; }
        .item-table td { padding: 7px; border: 1px solid #dee2e6; }
        .ttd-box { width: 200px; text-align: center; float: right; margin-top: 10px; }
    </style>
</head>
<body>
    <table class="kop">
        <tr>
            <td style="width: 58px;">' . $logo_html . '</td>
            <td>
                <p class="title">KWITANSI PEMBAYARAN — KLINIK ATARIS</p>
                <span style="font-size: 9.5px; color: #6c757d;">Jl. Syamsul Bahri Handayani No. 67, Depok • Telp: (+62) 0878-7386-7710</span>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td><strong>No. Invoice:</strong> ' . $data['no_invoice'] . '</td>
            <td style="text-align: right;"><strong>Tanggal:</strong> ' . date('d-m-Y', strtotime($data['tgl_bayar'])) . '</td>
        </tr>
        <tr>
            <td><strong>Pasien:</strong> ' . $data['no_rm'] . ' - ' . htmlspecialchars($data['nama_pasien']) . '</td>
            <td style="text-align: right;"><strong>Dokter:</strong> ' . htmlspecialchars($data['nama_dokter']) . '</td>
        </tr>
        <tr>
            <td colspan="2"><strong>Diagnosa:</strong> ' . htmlspecialchars($data['diagnosa']) . '</td>
        </tr>
    </table>

    <table class="item-table">
        <thead>
            <tr>
                <th>Kode</th>
                <th>Item Obat / Layanan</th>
                <th>Harga Satuan</th>
                <th style="text-align: center;">Qty</th>
                <th style="text-align: right;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>' . $data['kode_item'] . '</td>
                <td>' . htmlspecialchars($data['nama_item']) . ' (' . $data['kategori'] . ')</td>
                <td>Rp ' . number_format($data['harga'], 0, ',', '.') . '</td>
                <td style="text-align: center;">' . $data['jumlah'] . '</td>
                <td style="text-align: right;"><strong>Rp ' . number_format($data['total_harga'], 0, ',', '.') . '</strong></td>
            </tr>
            <tr>
                <td colspan="4" style="text-align: right;"><strong>Total Tagihan</strong></td>
                <td style="text-align: right;"><strong>Rp ' . number_format($data['total_harga'], 0, ',', '.') . '</strong></td>
            </tr>
            <tr>
                <td colspan="4" style="text-align: right;">Uang Tunai</td>
                <td style="text-align: right;">Rp ' . number_format($data['uang_bayar'], 0, ',', '.') . '</td>
            </tr>
            <tr>
                <td colspan="4" style="text-align: right;">Kembalian</td>
                <td style="text-align: right;">Rp ' . number_format($data['kembalian'], 0, ',', '.') . '</td>
            </tr>
        </tbody>
    </table>

    <p><strong>Status Pembayaran:</strong> ' . strtoupper($data['status_bayar']) . '</p>

    <div class="ttd-box">
        Depok, ' . date('d-m-Y') . '<br>
        Kasir / Petugas Klinik,
        ' . $ttd_html . '
        <strong><u>' . htmlspecialchars($nama_kasir) . '</u></strong>
    </div>
</body>
</html>';

$options = new Options();
$options->set('isRemoteEnabled', true);

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A5', 'landscape');
$dompdf->render();
$dompdf->stream("Kwitansi_" . $data['no_invoice'] . ".pdf", ["Attachment" => false]);
?>