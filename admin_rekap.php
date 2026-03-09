<?php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

// Default filter
$kategori = $_GET['kategori'] ?? 'spkl'; 
$tgl_mulai = $_GET['tgl_mulai'] ?? date('Y-m-01');
$tgl_selesai = $_GET['tgl_selesai'] ?? date('Y-m-t');

include 'layout/header.php';

// Helper badge status
function getStatusBadge($row, $kategori) {
    if ($kategori === 'cuti') {
        if (($row['status_atasan'] ?? '') === 'disetujui') {
            return '<span class="badge bg-success rounded-pill px-3 py-2">DISETUJUI (FINAL)</span>';
        } elseif (($row['status_atasan'] ?? '') === 'tolak' || ($row['status_ketua'] ?? '') === 'tolak') {
            return '<span class="badge bg-danger rounded-pill px-3 py-2">DITOLAK</span>';
        } elseif (($row['status_ketua'] ?? '') === 'disetujui' && ($row['status_atasan'] ?? '') === 'pending') {
            return '<span class="badge bg-info text-dark rounded-pill px-3 py-2">MENUNGGU ATASAN</span>';
        } else {
            return '<span class="badge bg-warning text-dark rounded-pill px-3 py-2">PENDING KETUA</span>';
        }
    }

    $status = $row['status'] ?? 'pending';
    $color = match($status) {
        'disetujui' => 'success',
        'ditolak'   => 'danger',
        'pending'   => 'warning',
        default     => 'secondary'
    };
    $text_class = ($status == 'pending') ? 'text-dark' : '';
    return '<span class="badge bg-'.$color.' '.$text_class.' rounded-pill px-3 py-2">'.strtoupper($status).'</span>';
}
?>

<style>
    /* 1. STATE DEFAULT (MODE TERANG) - PUTIH BERSIH */
    .rekap-wrapper {
        background: transparent !important;
    }

    .card-rekap {
        background-color: #ffffff !important;
        border: 1px solid #dee2e6 !important;
        color: #212529 !important;
    }

    .card-rekap .form-control, 
    .card-rekap .form-select {
        background-color: #ffffff !important;
        color: #212529 !important;
        border: 1px solid #ced4da !important;
    }

    .table-rekap thead th {
        background-color: #f8f9fa !important;
        color: #212529 !important;
    }

    /* 2. STATE DARK MODE - KEMBALI KE HIJAU ORIGINAL TEMA */
    [data-bs-theme="dark"] .card-rekap,
    .dark-mode .card-rekap {
        background-color: #052c24 !important; 
        color: #ffffff !important;
        border: 1px solid #0a4d3f !important;
    }

    [data-bs-theme="dark"] .card-rekap .form-control,
    [data-bs-theme="dark"] .card-rekap .form-select,
    .dark-mode .card-rekap .form-control,
    .dark-mode .card-rekap .form-select {
        background-color: #073b30 !important; 
        color: #ffffff !important;
        border: 1px solid #0d5e4d !important;
    }

    [data-bs-theme="dark"] .table-rekap,
    .dark-mode .table-rekap {
        color: #ffffff !important;
    }

    [data-bs-theme="dark"] .table-rekap thead th,
    .dark-mode .table-rekap thead th {
        background-color: #04241d !important; 
        color: #ffffff !important;
        border-bottom: 2px solid #0d5e4d !important;
    }

    [data-bs-theme="dark"] h4, .dark-mode h4 {
        color: #ffffff !important;
    }
    [data-bs-theme="light"] h4 {
        color: #212529 !important;
    }

    @media print {
        .d-print-none { display: none !important; }
        body { background: white !important; color: black !important; }
    }
</style>

<div class="container-fluid mt-5 pt-4 rekap-wrapper">
    <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
        <h4 class="fw-bold mb-0 text-uppercase">
            <i class="bi bi-pie-chart-fill me-2 text-primary"></i>Rekapitulasi Aktivitas
        </h4>
        <div>
            <a href="admin_rekap_excel.php?kategori=<?= $kategori ?>&tgl_mulai=<?= $tgl_mulai ?>&tgl_selesai=<?= $tgl_selesai ?>" class="btn btn-success btn-sm rounded-pill px-3 shadow-sm">
                <i class="bi bi-file-earmark-excel-fill me-1"></i> Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary btn-sm rounded-pill px-3 shadow-sm ms-2">
                <i class="bi bi-printer-fill me-1"></i> Cetak
            </button>
        </div>
    </div>

    <div class="card card-rekap shadow-sm mb-4 d-print-none rounded-3">
        <div class="card-body p-4">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-bold">KATEGORI</label>
                    <select name="kategori" class="form-select rounded-pill" onchange="this.form.submit()">
                        <option value="spkl" <?= $kategori == 'spkl' ? 'selected' : '' ?>>SPKL (Lembur)</option>
                        <option value="laporan" <?= $kategori == 'laporan' ? 'selected' : '' ?>>Laporan Harian</option>
                        <option value="cuti" <?= $kategori == 'cuti' ? 'selected' : '' ?>>Pengajuan Cuti</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">DARI TANGGAL</label>
                    <input type="date" name="tgl_mulai" class="form-control rounded-pill" value="<?= $tgl_mulai ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-bold">SAMPAI TANGGAL</label>
                    <input type="date" name="tgl_selesai" class="form-control rounded-pill" value="<?= $tgl_selesai ?>">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 rounded-pill fw-bold">
                        <i class="bi bi-filter-left me-1"></i> TERAPKAN FILTER
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-rekap shadow-sm rounded-3 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 table-rekap">
                    <thead>
                        <tr class="text-uppercase small fw-bold">
                            <th class="px-3 py-3 text-center" width="5%">No</th>
                            <th>Nama Pegawai</th>
                            <?php if ($kategori == 'spkl'): ?>
                                <th class="text-center">Tgl Pengajuan</th>
                                <th class="text-center">Nomor SPKL</th>
                            <?php elseif ($kategori == 'laporan'): ?>
                                <th>Tanggal Laporan</th>
                                <th>Uraian</th>
                            <?php else: ?>
                                <th>Jenis Cuti</th>
                                <th>Mulai</th>
                                <th>Selesai</th>
                                <th class="text-center">Lama</th>
                            <?php endif; ?>
                            <th class="text-center">Status</th>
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
                            <tr><td colspan="10" class="text-center py-5 text-muted">Data tidak ditemukan.</td></tr>
                        <?php endif;

                        while ($row = mysqli_fetch_assoc($res)): ?>
                            <tr>
                                <td class="text-center opacity-75 small"><?= $no++ ?></td>
                                <td><span class="fw-bold"><?= htmlspecialchars($row['nama_pegawai'] ?? 'User') ?></span></td>

                                <?php if ($kategori == 'spkl'): ?>
                                    <td class="text-center"><?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary px-3 py-2">
                                            <?= htmlspecialchars($row['nomor_spkl'] ?: '-') ?>
                                        </span>
                                    </td>
                                <?php elseif ($kategori == 'laporan'): ?>
                                    <td class="small"><?= date('d/m/Y', strtotime($row['tgl_input'])) ?></td>
                                    <td class="small">
                                        <?= nl2br(htmlspecialchars($row['laporan_text'] ?? '-')) ?>
                                    </td>
                                <?php else: ?>
                                    <td class="small"><?= htmlspecialchars($row['jenis_cuti']) ?></td>
                                    <td class="small"><?= date('d/m/Y', strtotime($row['tanggal_mulai'])) ?></td>
                                    <td class="small"><?= date('d/m/Y', strtotime($row['tanggal_selesai'])) ?></td>
                                    <td class="text-center"><?= $row['lama_cuti'] ?> Hari</td>
                                <?php endif; ?>

                                <td class="text-center"><?= getStatusBadge($row, $kategori) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'layout/footer.php'; ?>