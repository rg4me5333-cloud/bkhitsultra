<?php
/**
 * ==========================================
 * RIWAYAT LAPORAN - PEGAWAI (ADAPTIVE THEME)
 * CLEAN LAYOUT - SPKL BASED
 * ==========================================
 */
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'auth.php';
require_once 'koneksi.php';
hanya(['pegawai', 'ketua']);

$user_id = (int)$_SESSION['user_id'];

// Query data laporan - Update ORDER BY agar data terbaru (ID terbesar) selalu di atas
$q = mysqli_prepare($koneksi, "
    SELECT 
        l.*, 
        p.nomor_spkl
    FROM laporan_lembur l
    JOIN pengajuan p ON l.pengajuan_id = p.id
    WHERE l.user_id = ?
    ORDER BY l.tanggal_kirim DESC, l.id DESC
");
mysqli_stmt_bind_param($q, "i", $user_id);
mysqli_stmt_execute($q);
$data = mysqli_stmt_get_result($q);
$jumlah_data = mysqli_num_rows($data);

include 'layout/header.php';

function badgeStatus($status){
    return match($status){
        'disetujui' => 'success',
        'revisi'    => 'danger',
        'pending'   => 'warning',
        default     => 'secondary'
    };
}
?>

<style>
    /* --- TEMA EMERALD & TEAL DEEP --- */
    .main-content-fixed { padding-top: 5rem; min-height: 100vh; transition: all 0.3s ease; }
    
    /* Judul & Teks */
    .title-adaptive { color: #065f46 !important; letter-spacing: 1px; transition: color 0.3s; }
    .text-uraian { color: #374151; transition: color 0.3s; }
    
    /* Card & Layout */
    .custom-card { border-radius: 24px !important; border: none !important; overflow: hidden; background: #ffffff; }
    .custom-thead { background-color: #f0fdf4 !important; border-bottom: 2px solid #d1fae5 !important; }
    .custom-thead th {
        color: #064e3b !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        font-size: 0.72rem;
        padding: 1.25rem 0.5rem !important;
    }
    
    /* Element Khusus */
    .spkl-badge {
        background: rgba(16, 185, 129, 0.1);
        color: #059669;
        font-weight: 700;
        padding: 0.3rem 0.7rem;
        border-radius: 12px;
        display: inline-block;
        border: 1px solid rgba(16, 185, 129, 0.2);
    }
    .text-kirim { color: #0891b2; font-weight: 600; font-size: 0.8rem; }

    /* Button Styling */
    .btn-amber { background-color: #facc15 !important; color: #000 !important; font-weight: 800; border: none; transition: 0.3s; }
    .btn-amber:hover { background-color: #eab308 !important; transform: translateY(-2px); }
    
    .btn-mint-outline { 
        border: 1.5px solid #10b981; 
        color: #065f46; 
        background: transparent;
        transition: 0.3s;
    }
    .btn-mint-outline:hover { background: #10b981; color: #fff; }
    
    .table td { padding: 1.2rem 0.5rem !important; }

    /* --- DARK MODE (Deep Navy/Slate) --- */
    body.dark-mode .title-adaptive { color: #f8fafc !important; } 
    body.dark-mode .text-muted { color: #a7f3d0 !important; } 
    
    body.dark-mode .custom-thead { background-color: #1e293b !important; border-bottom: 2px solid #334155 !important; }
    body.dark-mode .custom-thead th { color: #facc15 !important; } 
    
    body.dark-mode .table td { border-color: #1e293b !important; }
    body.dark-mode .text-uraian { color: #cbd5e1 !important; } 
    
    body.dark-mode .text-kirim { color: #ffffff !important; } 
    body.dark-mode .spkl-badge {
        background: rgba(255, 255, 255, 0.1);
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.4);
    }

    body.dark-mode .btn-mint-outline {
        border-color: #ffffff !important;
        color: #ffffff !important;
    }
    body.dark-mode .btn-mint-outline:hover {
        background: #ffffff !important;
        color: #1e293b !important;
    }
</style>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 p-md-4">
        
        <div class="mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="fw-bold mb-1 title-adaptive text-uppercase">
                    <i class="bi bi-file-earmark-medical me-2"></i>Riwayat Laporan Kerja
                </h4>
                <p class="text-muted mb-0 small">Daftar laporan berdasarkan referensi nomor SPKL yang sah.</p>
            </div>
            <a href="laporan.php" class="btn btn-amber rounded-pill px-4 shadow-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> BUAT LAPORAN BARU
            </a>
        </div>

        <?php if($jumlah_data > 0): ?>
            <div class="card shadow-sm custom-card d-none d-lg-block">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="custom-thead text-center">
                                    <th width="50">No</th>
                                    <th width="180">Nomor SPKL</th>
                                    <th width="180">Waktu Kirim</th>
                                    <th>Uraian Pekerjaan</th>
                                    <th width="100">Lampiran</th>
                                    <th width="130">Laporan</th>
                                    <th width="110">Status</th>
                                    <th width="100">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php 
                            $no = 1;
                            while($r = mysqli_fetch_assoc($data)): 
                                $st = $r['status'];
                                $tgl_kirim = $r['tanggal_kirim'] ? date('d/m/Y H:i', strtotime($r['tanggal_kirim'])) : '-';
                            ?>
                            <tr class="text-center">
                                <td class="text-muted small fw-bold"><?= $no++ ?></td>
                                
                                <td>
                                    <span class="spkl-badge small"><?= htmlspecialchars($r['nomor_spkl'] ?: '-') ?></span>
                                </td>
                                
                                <td>
                                    <div class="text-kirim"><i class="bi bi-clock me-1"></i><?= $tgl_kirim ?></div>
                                </td>
                                
                                <td class="text-start">
                                    <div class="small text-wrap text-break text-uraian" style="max-width: 300px;">
                                        <?= nl2br(htmlspecialchars($r['laporan_text'])) ?>
                                    </div>
                                </td>
                            
                                <td>
                                    <?php if(!empty($r['file_laporan'])): ?>
                                        <a href="uploads/laporan/<?= $r['file_laporan'] ?>" target="_blank" class="btn btn-sm btn-outline-info rounded-circle" style="width: 32px; height: 32px; padding: 0;" title="Buka Lampiran">
                                            <i class="bi bi-paperclip"></i>
                                        </a>
                                    <?php else: ?>
                                        <i class="bi bi-dash text-muted"></i>
                                    <?php endif; ?>
                                </td>
                                
                                <td>
                                    <?php if($st === 'disetujui'): ?>
                                        <a href="cetak_laporan.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-sm btn-mint-outline rounded-pill px-3 fw-bold small">
                                            <i class="bi bi-printer-fill me-1"></i> Cetak
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Proses...</span>
                                    <?php endif; ?>
                                </td>
                            
                                <td>
                                    <span class="badge bg-<?= badgeStatus($st) ?> rounded-pill px-3 py-2 fw-bold shadow-sm" style="font-size: 0.65rem;">
                                        <?= strtoupper($st) ?>
                                    </span>
                                </td>
                                
                                <td>
                                    <?php if($st === 'revisi'): ?>
                                        <a href="laporan.php?edit=<?= $r['id'] ?>" class="btn btn-sm btn-danger rounded-pill px-3 fw-bold shadow-sm" style="font-size: 0.65rem;">
                                            REVISI
                                        </a>
                                    <?php elseif($st === 'disetujui'): ?>
                                        <span class="text-success small fw-bold"><i class="bi bi-check2-all me-1"></i>Selesai</span>
                                    <?php else: ?>
                                        <i class="bi bi-hourglass text-warning"></i>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>                                
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="d-lg-none">
                <?php mysqli_data_seek($data, 0); while($r = mysqli_fetch_assoc($data)): $st = $r['status']; ?>
                <div class="card custom-card mb-3 shadow-sm border-0">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <span class="spkl-badge small"><?= htmlspecialchars($r['nomor_spkl'] ?: '-') ?></span>
                            <span class="badge bg-<?= badgeStatus($st) ?> rounded-pill px-3"><?= strtoupper($st) ?></span>
                        </div>
                        <div class="text-kirim small mb-2"><i class="bi bi-send me-2"></i>Dikirim: <?= $r['tanggal_kirim'] ? date('d/m/Y H:i', strtotime($r['tanggal_kirim'])) : '-' ?></div>
                        <p class="small text-uraian mb-3"><?= substr($r['laporan_text'], 0, 100) ?>...</p>
                        
                        <div class="d-flex gap-2">
                            <?php if($st === 'disetujui'): ?>
                                <a href="cetak_laporan.php?id=<?= $r['id'] ?>" target="_blank" class="btn btn-mint-outline btn-sm rounded-pill flex-grow-1 fw-bold">
                                    <i class="bi bi-printer-fill me-1"></i> CETAK
                                </a>
                            <?php endif; ?>
                            <?php if(!empty($r['file_laporan'])): ?>
                                <a href="uploads/laporan/<?= $r['file_laporan'] ?>" target="_blank" class="btn btn-outline-info btn-sm rounded-pill flex-grow-1">
                                    <i class="bi bi-paperclip me-1"></i> FILE
                                </a>
                            <?php endif; ?>
                            <?php if($st === 'revisi'): ?>
                                <a href="laporan.php?edit=<?= $r['id'] ?>" class="btn btn-danger btn-sm rounded-pill flex-grow-1 fw-bold">
                                    REVISI
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>

        <?php else: ?>
            <div class="card custom-card shadow-sm py-5 text-center">
                <div class="card-body">
                    <i class="bi bi-clipboard-x display-4 text-muted opacity-50 mb-3"></i>
                    <h5 class="fw-bold text-uraian">Belum Ada Riwayat Laporan</h5>
                    <p class="text-muted small">Silahkan buat laporan berdasarkan SPKL yang tersedia.</p>
                </div>
            </div>
        <?php endif; ?>

    </div>
</main>

<?php include 'layout/footer.php'; ?>