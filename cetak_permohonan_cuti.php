<?php
require_once 'auth.php';
require_once 'koneksi.php';
require_once 'helper.php'; // Berisi fungsi imgBase64()

$id = $_GET['id'];

// 1. Ambil Data Pengajuan Cuti & Data User (termasuk file_ttd)
$stmt = $koneksi->prepare("
    SELECT c.*, u.nama, u.nip, u.file_ttd 
    FROM cuti c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) { 
    die("Data tidak ditemukan."); 
}

// 2. Persiapan Gambar (Logo & TTD)
$logoPath = __DIR__ . '/uploads/logo/logo.png'; 
$logoBase64 = imgBase64($logoPath);

$pathTTD = !empty($data['file_ttd']) ? __DIR__ . '/assets/ttd/' . $data['file_ttd'] : null;
$ttdPengaju = ($pathTTD && file_exists($pathTTD)) ? imgBase64($pathTTD) : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Permohonan Cuti - <?= htmlspecialchars($data['nama']) ?></title>
    <style>
        @page { size: A4; margin: 0; }
        body { 
            font-family: "Times New Roman", serif; 
            line-height: 1.5; 
            background-color: #f4f4f4; 
            margin: 0; 
            padding: 0; 
            font-size: 12pt;
            color: #000;
        }

        .paper {
            width: 210mm;
            min-height: 297mm;
            padding: 30px 45px; 
            margin: 10mm auto;
            background: white;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            box-sizing: border-box;
            position: relative;
            overflow: hidden; /* Mencegah konten keluar dari bayangan kertas di browser */
        }

        /* ================= KOP SURAT ================= */
        .kop {
            text-align: center;
            border-bottom: 2px solid #000;
            padding-bottom: 8px;
            margin-bottom: 20px;
            position: relative;
        }
        .kop img {
            position: absolute;
            left: 0;
            top: -5px;
            width: 85px; 
        }
        .kop-utama { font-size: 16pt; font-weight: bold; }
        .kop-sub { font-size: 12pt; font-weight: bold; line-height: 1.2; }
        .kop small { font-size: 10pt; display: block; margin-top: 4px; }

        /* ================= INFO SURAT ================= */
        .tgl-surat { text-align: right; margin-bottom: 20px; }
        .tabel-info { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .tabel-info td { vertical-align: top; padding: 2px 0; }

        /* ================= ISI SURAT ================= */
        .konten { text-align: justify; }
        .tabel-isi { 
            width: 95%; /* Mengurangi width agar tidak terlalu mepet kanan */
            margin: 15px 0 20px 25px; 
            border-collapse: collapse; 
            table-layout: fixed; /* Memaksa ukuran kolom konsisten */
        }
        .tabel-isi td { 
            vertical-align: top; 
            padding: 4px 0; 
            word-wrap: break-word; /* Memotong kata panjang agar pindah baris */
            overflow-wrap: break-word;
            word-break: break-word;
        }

        /* ================= TANDA TANGAN ================= */
        .ttd-section { width: 100%; margin-top: 30px; }
        .ttd-container {
            float: right;
            width: 280px;
            text-align: center;
        }
        .ttd-space { 
            position: relative;
            height: 85px; 
            margin: 5px 0;
            display: block;
        }
        .img-ttd {
            max-height: 80px;
            width: auto;
        }
        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
            margin-top: 5px;
        }

        @media print {
            body { background: none; }
            .paper { margin: 0; box-shadow: none; width: 100%; padding: 20mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>

    <div class="no-print" style="background: #1a5c37; padding: 15px; text-align: center;">
        <button onclick="window.print()" style="padding: 10px 25px; cursor: pointer; font-weight: bold; border-radius: 4px; border: none; background: #ffffff; color: #1a5c37; box-shadow: 0 2px 5px rgba(0,0,0,0.3);">
            🖨️ CETAK SURAT PERMOHONAN
        </button>
    </div>

    <div class="paper">
        <div class="kop">
            <?php if ($logoBase64): ?>
                <img src="<?= $logoBase64 ?>" alt="Logo">
            <?php endif; ?>
            <div class="kop-utama">BALAI KARANTINA INDONESIA</div>
            <div class="kop-sub">BALAI KARANTINA HEWAN, IKAN DAN TUMBUHAN<br>SULAWESI TENGGARA</div>
            <small>Jl. Prof. Muh. Yamin, Puwatu 93114 Kota Kendari | Telp (0401) 3123988</small>
        </div>

        <div class="tgl-surat">
            Kendari, <?= date('d F Y', strtotime($data['tanggal_pengajuan'])) ?>
        </div>

        <table class="tabel-info">
            <tr>
                <td width="15%">Nomor</td>
                <td width="2%">:</td>
                <td>-</td>
            </tr>
            <tr>
                <td>Lampiran</td>
                <td>:</td>
                <td>1 (Satu) Berkas</td>
            </tr>
            <tr>
                <td>Hal</td>
                <td>:</td>
                <td><b>Permohonan Izin <?= htmlspecialchars($data['jenis_cuti']) ?></b></td>
            </tr>
        </table>

        <div style="margin-top: 20px;">
            Yth. Kepala Balai Karantina Hewan, Ikan dan Tumbuhan<br>
            Sulawesi Tenggara<br>
            di - Tempat
        </div>

        <div class="konten">
            <p style="margin-top: 20px;">Dengan hormat, yang bertanda tangan di bawah ini:</p>
            
            <table class="tabel-isi">
                <tr>
                    <td width="120">Nama</td>
                    <td width="20">:</td>
                    <td><strong><?= htmlspecialchars($data['nama']) ?></strong></td>
                </tr>
                <tr>
                    <td>NIP</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($data['nip']) ?></td>
                </tr>
                <tr>
                    <td>Jenis Cuti</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($data['jenis_cuti']) ?></td>
                </tr>
                <tr>
                    <td>Lama Cuti</td>
                    <td>:</td>
                    <td><?= htmlspecialchars($data['lama_cuti']) ?> Hari</td>
                </tr>
                <tr>
                    <td>Tanggal</td>
                    <td>:</td>
                    <td><?= date('d/m/Y', strtotime($data['tanggal_mulai'])) ?> s/d <?= date('d/m/Y', strtotime($data['tanggal_selesai'])) ?></td>
                </tr>
                <tr>
                    <td>Alasan</td>
                    <td>:</td>
                    <td><?= nl2br(htmlspecialchars($data['alasan_cuti'])) ?></td>
                </tr>
                <tr>
                    <td>Alamat Cuti</td>
                    <td>:</td>
                    <td><?= nl2br(htmlspecialchars($data['alamat_cuti'])) ?></td>
                </tr>
            </table>

            <p style="text-indent: 40px;">Demikian permohonan ini kami sampaikan, atas perhatian dan izin Bapak diucapkan terima kasih.</p>
        </div>

        <div class="ttd-section">
            <div class="ttd-container">
                Hormat kami,<br>
                Pengaju,<br>
                <div class="ttd-space">
                    <?php if ($ttdPengaju): ?>
                        <img src="<?= $ttdPengaju ?>" class="img-ttd">
                    <?php endif; ?>
                </div>
                <div class="nama-pejabat"><?= htmlspecialchars($data['nama']) ?></div>
                NIP. <?= htmlspecialchars($data['nip']) ?>
            </div>
            <div style="clear: both;"></div>
        </div>
    </div>
</body>
</html>