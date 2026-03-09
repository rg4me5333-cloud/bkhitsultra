<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'auth.php';
require_once 'koneksi.php';
require_once __DIR__ . '/dompdf/autoload.inc.php'; 

use Dompdf\Dompdf;
use Dompdf\Options;

// Fungsi Konversi Gambar ke Base64 agar terbaca Dompdf
function imgBase64($path) {
    if (!$path || !file_exists($path)) return null;
    $type = pathinfo($path, PATHINFO_EXTENSION);
    $data = file_get_contents($path);
    return 'data:image/' . $type . ';base64,' . base64_encode($data);
}

if (!isset($_GET['id'])) die("ID Laporan tidak ditemukan.");
$id = (int)$_GET['id'];

// 1. Ambil data laporan - Diupdate untuk mengambil tanggal_kirim sebagai referensi waktu
$query = mysqli_query($koneksi, "
    SELECT 
        l.*, 
        p.nomor_spkl,
        u.nama, 
        u.jabatan, 
        u.nip
    FROM laporan_lembur l
    JOIN pengajuan p ON l.pengajuan_id = p.id
    JOIN users u ON l.user_id = u.id
    WHERE l.id = $id
    LIMIT 1
");
$data_db = mysqli_fetch_assoc($query);

if (!$data_db || $data_db['status'] !== 'disetujui') die("Laporan belum disetujui atau data tidak ditemukan.");

// 2. Ambil data Kepala Balai
$query_kb = mysqli_query($koneksi, "SELECT nama, nip, file_ttd FROM users WHERE jabatan LIKE 'Kepala Balai%' LIMIT 1");
$kepala = mysqli_fetch_assoc($query_kb);

// 3. Pengaturan Path Gambar
$pathLogo = $_SERVER['DOCUMENT_ROOT'] . '/uploads/logo/logo.png';
$pathStempel = $_SERVER['DOCUMENT_ROOT'] . '/uploads/logo/stempel.png';
$pathTTD  = (!empty($kepala['file_ttd'])) ? $_SERVER['DOCUMENT_ROOT'] . '/assets/ttd/' . $kepala['file_ttd'] : null;

$logoBase64 = imgBase64($pathLogo);
$ttdBase64  = imgBase64($pathTTD);
$stempelBase64 = imgBase64($pathStempel);

// Format Tanggal Indonesia
$bulan_indo = [
    'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
    'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
    'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
];

// Logika Waktu berdasarkan tanggal_kirim
$tgl_kirim_raw = $data_db['tanggal_kirim'];
$tgl_pelaksanaan = strtr(date('d F Y', strtotime($tgl_kirim_raw)), $bulan_indo);
$jam_pengiriman  = date('H:i', strtotime($tgl_kirim_raw));

// Tanggal Persetujuan (Kendari, ...)
$tgl_persetujuan = strtr(date('d F Y', strtotime($tgl_kirim_raw)), $bulan_indo);

$protocol = isset($_SERVER['HTTPS']) ? 'https' : 'http';
$url_verifikasi = $protocol . "://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
$qr_api = "https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=" . urlencode($url_verifikasi);

// ==========================================================
// LOGIKA DOWNLOAD PDF
// ==========================================================
if (isset($_GET['download']) && $_GET['download'] == '1') {
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('defaultFont', 'serif');
    $dompdf = new Dompdf($options);

    ob_start();
    ?>
    <style>
        body { font-family: "Times New Roman", serif; font-size: 11pt; line-height: 1.5; color: #000; margin: 0; }
        .kop { text-align: center; border-bottom: 2px solid #000; padding-bottom: 8px; margin-bottom: 15px; position: relative; }
        .kop img { position: absolute; left: 0; top: -10px; width: 75px; }
        .kop-h1 { font-size: 14pt; font-weight: bold; margin: 0; }
        .kop-h2 { font-size: 12pt; font-weight: bold; margin: 0; }
        .kop-p { font-size: 8.5pt; margin: 0; } 
        
        .judul { text-align: center; font-weight: bold; font-size: 12pt; margin: 20px 0; text-transform: uppercase; border-bottom: 1px solid #000; display: inline-block; width: 100%; padding-bottom: 5px; }
        
        .table-isi { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .table-isi td { padding: 3px 0; vertical-align: top; font-size: 11pt; }
        
        .uraian-container { 
            width: 100%; 
            text-align: justify; 
            min-height: 50px; 
            font-size: 11pt; 
            line-height: 1.6; 
            word-wrap: break-word; 
            margin-top: 5px;
        }

        .footer-table { width: 100%; margin-top: 30px; border-collapse: collapse; }
        .footer-table td { vertical-align: top; text-align: center; }
        
        .ttd-container { height: 85px; position: relative; margin: 5px 0; width: 100%; }
        .img-stempel { position: absolute; width: 130px; left: 50%; margin-left: -135px; top: -10px; z-index: 1; opacity: 0.8; }
        .img-ttd { position: relative; max-height: 70px; width: auto; z-index: 2; }
    </style>
    
    <div class="kop">
        <?php if ($logoBase64): ?><img src="<?= $logoBase64 ?>"><?php endif; ?>
        <div class="kop-h2">BALAI KARANTINA INDONESIA</div>
        <div class="kop-h1">BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN<br>SULAWESI TENGGARA</div>
        <div class="kop-p">Jl. Prof. Muh. Yamin, Puwatu 93114 Kota Kendari | Telp (0401) 3123988</div>
    </div>

    <div class="judul">LEMBAR PERSETUJUAN LAPORAN HASIL KERJA LEMBUR</div>

    <table class="table-isi">
        <tr><td width="25%">Nama Pegawai</td><td width="2%">:</td><td><b><?= htmlspecialchars($data_db['nama']) ?></b></td></tr>
        <tr><td>NIP</td><td>:</td><td><?= htmlspecialchars($data_db['nip'] ?? '-') ?></td></tr>
        <tr><td>Jabatan</td><td>:</td><td><?= htmlspecialchars($data_db['jabatan'] ?? '-') ?></td></tr>
        <tr><td>Nomor SPKL</td><td>:</td><td><?= htmlspecialchars($data_db['nomor_spkl'] ?? '-') ?></td></tr>
        <tr><td>Hari / Tanggal</td><td>:</td><td><?= $tgl_pelaksanaan ?></td></tr>
        <tr><td>Waktu Pengiriman</td><td>:</td><td>Pukul <?= $jam_pengiriman ?> WITA</td></tr>
    </table>

    <p style="margin-top:15px; font-weight:bold; margin-bottom:8px;">Uraian Pekerjaan / Aktivitas:</p>
    <div class="uraian-container">
        <?= nl2br(htmlspecialchars($data_db['laporan_text'])) ?>
    </div>

    <table class="footer-table">
        <tr>
            <td width="40%">
                <div style="margin-top: 20px;">
                    <img src="<?= $qr_api ?>" width="85">
                    <div style="font-size: 7.5pt; margin-top:5px; font-style: italic;">Laporan ini telah disetujui secara digital melalui Sistem SPKL</div>
                </div>
            </td>
            <td width="10%">&nbsp;</td>
            <td width="50%">
                Kendari, <?= $tgl_persetujuan ?><br>
                Kepala Balai,<br>
                <div class="ttd-container">
                    <?php if ($stempelBase64): ?>
                        <img src="<?= $stempelBase64 ?>" class="img-stempel">
                    <?php endif; ?>
                    <?php if ($ttdBase64): ?>
                        <img src="<?= $ttdBase64 ?>" class="img-ttd">
                    <?php endif; ?>
                </div>
                <b><u><?= htmlspecialchars($kepala['nama'] ?? 'drh. A. Azhar') ?></u></b><br>
                NIP. <?= htmlspecialchars($kepala['nip'] ?? '198303152009011008') ?>
            </td>
        </tr>
    </table>
    <?php
    $html = ob_get_clean();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("Laporan_Lembur_".$data_db['nama'].".pdf", ["Attachment" => 1]);
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan - <?= htmlspecialchars($data_db['nama']) ?></title>
    <style>
        body { font-family: "Times New Roman", serif; background: #f4f7f6; padding: 20px 0; margin: 0; color: #333; }
        .container { width: 210mm; min-height: 297mm; margin: 0 auto; padding: 15mm 20mm; background: #fff; box-shadow: 0 0 15px rgba(0,0,0,0.1); box-sizing: border-box; }
        .kop { text-align: center; border-bottom: 3px double #000; padding-bottom: 12px; margin-bottom: 25px; position: relative; }
        .kop img { position: absolute; left: 0; top: -5px; width: 90px; }
        .kop-h1 { font-size: 16pt; font-weight: bold; margin: 0; line-height: 1.2; }
        .kop-h2 { font-size: 13pt; font-weight: bold; margin: 0; }
        .kop-p { font-size: 10pt; margin-top: 8px; }
        
        .judul { text-align: center; margin: 30px 0; font-weight: bold; font-size: 13pt; text-transform: uppercase; }
        
        .isi-table { width: 100%; border-collapse: collapse; font-size: 12pt; }
        .isi-table td { padding: 8px 0; vertical-align: top; }
        
        .report-uraian { 
            width: 100%; 
            min-height: 100px; 
            text-align: justify; 
            font-size: 12pt; 
            line-height: 1.8; 
            margin-top: 10px; 
            word-wrap: break-word;
        }
        
        .footer-grid { width: 100%; margin-top: 50px; border-collapse: collapse; }
        .footer-grid td { vertical-align: top; text-align: center; }
        .ttd-box-web { height: 100px; position: relative; display: flex; align-items: center; justify-content: center; }
        .img-stempel-web { position: absolute; width: 140px; opacity: 0.8; left: 50%; margin-left: -160px; top: -5px; z-index: 1; }
        .img-ttd-web { position: relative; max-height: 80px; z-index: 10; }

        .no-print { text-align: center; margin-bottom: 30px; position: fixed; top: 20px; left: 50%; transform: translateX(-50%); z-index: 1000; width: 100%; }
        .btn { padding: 10px 20px; background: #2c3e50; color: #fff; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-weight: bold; margin: 0 5px; display: inline-block; }
        @media print { .no-print { display: none; } .container { box-shadow: none; padding: 10mm; width: 100%; margin: 0; } }
    </style>
</head>
<body>

<div class="no-print">
    <button onclick="window.print()" class="btn" style="background: #27ae60;">🖨️ CETAK SEKARANG</button>
    <a href="?id=<?= $id ?>&download=1" class="btn" style="background: #2980b9;">📥 SIMPAN PDF</a>
    <a href="laporan_riwayat.php" class="btn" style="background: #c0392b;">✖️ KEMBALI</a>
</div>

<div class="container">
    <div class="kop">
        <?php if ($logoBase64): ?><img src="<?= $logoBase64 ?>"><?php endif; ?>
        <div class="kop-h1">BALAI KARANTINA INDONESIA</div>
        <div class="kop-h2">BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN<br>SULAWESI TENGGARA</div>
        <div class="kop-p">Jl. Prof. Muh. Yamin, Puwatu 93114 Kota Kendari | Telp (0401) 3123988</div>
    </div>

    <div class="judul">LEMBAR PERSETUJUAN LAPORAN HASIL KERJA LEMBUR</div>

    <table class="isi-table">
        <tr><td width="25%">Nama Pegawai</td><td width="2%">:</td><td><b><?= htmlspecialchars($data_db['nama']) ?></b></td></tr>
        <tr><td>NIP</td><td>:</td><td><?= htmlspecialchars($data_db['nip'] ?? '-') ?></td></tr>
        <tr><td>Jabatan</td><td>:</td><td><?= htmlspecialchars($data_db['jabatan'] ?? '-') ?></td></tr>
        <tr><td>Nomor SPKL</td><td>:</td><td><?= htmlspecialchars($data_db['nomor_spkl'] ?? '-') ?></td></tr>
        <tr><td>Hari / Tanggal</td><td>:</td><td><?= $tgl_pelaksanaan ?></td></tr>
        <tr><td>Waktu Pengiriman</td><td>:</td><td>Pukul <?= $jam_pengiriman ?> WITA</td></tr>
    </table>

    <p style="margin-top:25px; font-weight:bold; margin-bottom:5px;">Uraian Pekerjaan / Aktivitas:</p>
    <div class="report-uraian">
        <?= nl2br(htmlspecialchars($data_db['laporan_text'])) ?>
    </div>

    <table class="footer-grid">
        <tr>
            <td width="45%">
                <div style="margin-top: 30px;">
                    <img src="<?= $qr_api ?>" width="100">
                    <p style="font-size: 8pt; color: #555; margin-top: 10px; font-style: italic;">Laporan ini telah disetujui secara digital melalui Sistem SPKL</p>
                </div>
            </td>
            <td width="5%">&nbsp;</td>
            <td width="50%">
                <p>Kendari, <?= $tgl_persetujuan ?></p>
                <p style="font-weight: bold; margin-bottom:0;">Kepala Balai,</p>
                <div class="ttd-box-web">
                    <?php if ($stempelBase64): ?>
                        <img src="<?= $stempelBase64 ?>" class="img-stempel-web">
                    <?php endif; ?>
                    <?php if ($ttdBase64): ?>
                        <img src="<?= $ttdBase64 ?>" class="img-ttd-web">
                    <?php endif; ?>
                </div>
                <p style="margin-top:5px;"><b><u><?= htmlspecialchars($kepala['nama'] ?? 'drh. A. Azhar') ?></u></b><br>NIP. <?= htmlspecialchars($kepala['nip'] ?? '198303152009011008') ?></p>
            </td>
        </tr>
    </table>
</div>

</body>
</html>