<?php
// Memulai Output Buffering untuk mencegah karakter liar sebelum header
ob_start();

include 'auth.php';
include 'koneksi.php';
hanya('admin');

$kategori = $_GET['kategori'] ?? 'spkl'; 
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-t');

// Nama file dinamis
$filename = "Rekap_" . strtoupper($kategori) . "_" . date('d-m-Y', strtotime($tgl_mulai)) . "_sd_" . date('d-m-Y', strtotime($tgl_selesai)) . ".xls";

// Header untuk memicu download Excel
header("Content-type: application/vnd-ms-excel");
header("Content-Disposition: attachment; filename=$filename");
header("Pragma: no-cache");
header("Expires: 0");

// Tentukan jumlah colspan untuk header berdasarkan kategori agar rapi
$colspan = match($kategori) {
    'spkl' => '5',
    'laporan' => '5',
    'cuti' => '7',
    default => '5'
};
?>

<table border="1">
    <thead>
        <tr>
            <th colspan="<?= $colspan ?>" style="font-size: 16px; font-weight: bold; text-align: center;">
                REKAPITULASI <?= strtoupper($kategori == 'laporan' ? 'Laporan Harian' : ($kategori == 'spkl' ? 'SPKL (Lembur)' : 'Cuti')) ?>
            </th>
        </tr>
        <tr>
            <th colspan="<?= $colspan ?>" style="text-align: center;">
                Periode: <?= date('d/m/Y', strtotime($tgl_mulai)) ?> s/d <?= date('d/m/Y', strtotime($tgl_selesai)) ?>
            </th>
        </tr>
        <tr style="background-color: #f2f2f2; font-weight: bold;">
            <th>No</th>
            <th>Nama Pegawai</th>
            <?php if ($kategori == 'spkl'): ?>
                <th>Tanggal Pengajuan</th>
                <th>Nomor SPKL</th>
            <?php elseif ($kategori == 'laporan'): ?>
                <th>Tanggal Laporan</th>
                <th>Uraian</th>
            <?php else: ?>
                <th>Jenis Cuti</th>
                <th>Mulai</th>
                <th>Selesai</th>
                <th>Lama (Hari)</th>
            <?php endif; ?>
            <th>Status</th>
        </tr>
    </thead>
    <tbody>
        <?php
        $no = 1;
        if ($kategori == 'spkl') {
            $sql = "SELECT p.*, u.nama as nama_pegawai FROM pengajuan p 
                    JOIN users u ON p.user_id = u.id 
                    WHERE p.tanggal_pengajuan BETWEEN ? AND ? 
                    ORDER BY p.tanggal_pengajuan DESC";
        } elseif ($kategori == 'laporan') {
            $sql = "SELECT l.*, u.nama as nama_pegawai, l.created_at as tgl_input FROM laporan_lembur l 
                    JOIN users u ON l.user_id = u.id 
                    WHERE DATE(l.created_at) BETWEEN ? AND ? 
                    ORDER BY l.created_at DESC";
        } else {
            $sql = "SELECT c.*, u.nama as nama_pegawai FROM cuti c 
                    JOIN users u ON c.user_id = u.id 
                    WHERE DATE(c.tanggal_pengajuan) BETWEEN ? AND ? 
                    ORDER BY c.tanggal_pengajuan DESC";
        }

        $stmt = mysqli_prepare($koneksi, $sql);
        mysqli_stmt_bind_param($stmt, "ss", $tgl_mulai, $tgl_selesai);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($res) == 0): ?>
            <tr>
                <td colspan="<?= $colspan ?>" align="center">Tidak ada data ditemukan.</td>
            </tr>
        <?php endif;

        while ($row = mysqli_fetch_assoc($res)): ?>
            <tr>
                <td align="center"><?= $no++ ?></td>
                <td><?= htmlspecialchars($row['nama_pegawai'] ?? 'User') ?></td>

                <?php if ($kategori == 'spkl'): ?>
                    <td align="center"><?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?></td>
                    <td align="center"><?= $row['nomor_spkl'] ?: '-' ?></td>
                    <td align="center"><?= strtoupper($row['status'] ?? 'PENDING') ?></td>

                <?php elseif ($kategori == 'laporan'): ?>
                    <td align="center"><?= date('d/m/Y', strtotime($row['tgl_input'])) ?></td>
                    <td><?= strip_tags($row['laporan_text'] ?? '-') ?></td>
                    <td align="center"><?= strtoupper($row['status'] ?? 'PENDING') ?></td>

                <?php else: ?>
                    <td><?= htmlspecialchars($row['jenis_cuti']) ?></td>
                    <td align="center"><?= date('d/m/Y', strtotime($row['tanggal_mulai'])) ?></td>
                    <td align="center"><?= date('d/m/Y', strtotime($row['tanggal_selesai'])) ?></td>
                    <td align="center"><?= $row['lama_cuti'] ?></td>
                    <td align="center">
                        <?php 
                        // Logika status khusus cuti agar sama dengan tampilan web
                        if (($row['status_atasan'] ?? '') === 'disetujui') echo "DISETUJUI (FINAL)";
                        elseif (($row['status_atasan'] ?? '') === 'tolak' || ($row['status_ketua'] ?? '') === 'tolak') echo "DITOLAK";
                        elseif (($row['status_ketua'] ?? '') === 'disetujui' && ($row['status_atasan'] ?? '') === 'pending') echo "MENUNGGU ATASAN";
                        else echo "PENDING KETUA";
                        ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php
ob_end_flush();
?>