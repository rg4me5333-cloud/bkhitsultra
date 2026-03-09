<?php
require_once 'auth.php';
require_once 'koneksi.php';

// Pastikan hanya Ketua dan Atasan yang bisa mengakses
if ($_SESSION['role'] !== 'ketua' && $_SESSION['role'] !== 'atasan') {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

if ($role === 'ketua') {
    $sql = "SELECT c.*, u.nama as nama_pegawai 
            FROM cuti c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.ketua_id = '$user_id' 
            ORDER BY c.tanggal_pengajuan DESC";
} else {
    $sql = "SELECT c.*, u.nama as nama_pegawai 
            FROM cuti c 
            JOIN users u ON c.user_id = u.id 
            WHERE c.status_ketua = 'disetujui' 
            ORDER BY c.tanggal_pengajuan DESC";
}

$query = mysqli_query($koneksi, $sql);

include 'layout/header.php';
?>
<style>
    .main-content-fixed {
        padding-top: 6rem !important;
        padding-bottom: 3rem;
        min-height: 100vh;
    }
    .card { border-radius: 24px !important; }
    .text-nama-pegawai { color: #065f46; font-weight: 700; }
    .text-sub-info { color: #64748b; font-size: 0.85rem; }
    .bg-teal-soft { background: rgba(20, 184, 166, 0.1); }
    .bg-mint-light { background-color: #a7f3d0; color: #064e3b; }
    
    .col-alasan {
        max-width: 250px;
        word-wrap: break-word;
        word-break: break-word;
        white-space: normal;
        text-align: left;
        line-height: 1.4;
    }

    /* DARK MODE */
    body.dark-mode .text-nama-pegawai,
    body.dark-mode .table td,
    body.dark-mode .fw-bold,
    body.dark-mode h4,
    body.dark-mode .text-sub-info { 
        color: #f8fafc !important; 
    }
    
    body.dark-mode .card { 
        background-color: #064e3b !important; 
        border: 1px solid rgba(255, 255, 255, 0.1) !important; 
    }
    body.dark-mode .table-light { 
        background-color: #022c22 !important; 
        color: #facc15 !important; 
    }
    
    body.dark-mode .bg-teal-soft { 
        background: #022c22 !important; 
        border: 1px solid rgba(16, 185, 129, 0.2);
    }

    /* --- PERUBAHAN DI SINI: Ikon Perisai jadi Putih --- */
    body.dark-mode .bi-shield-check, 
    body.dark-mode .bi-info-circle-fill { 
        color: #ffffff !important; 
    }

    body.dark-mode .text-dark.fw-medium { 
        color: #f8fafc !important; 
    }
    body.dark-mode .text-muted { 
        color: #cbd5e1 !important; 
    }
</style>

<main class="main-content-fixed">
    <div class="container-fluid px-md-4">
        
        <div class="mb-4 d-flex align-items-center">
            <div class="p-3 bg-teal-soft rounded-4 me-3">
                 <i class="bi bi-shield-check fs-2 text-success"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1">Persetujuan Cuti Pegawai</h4>
                <p class="text-muted mb-0 small">
                    Mode Akses: <span class="badge bg-warning text-dark rounded-pill px-3"><?= ucfirst($role) ?></span>
                </p>
            </div>
        </div>

        <div class="card shadow-sm border-0 overflow-hidden">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-center text-uppercase small">
                            <tr>
                                <th class="py-3 ps-4 text-start">Pegawai & Tanggal</th>
                                <th class="py-3">Jenis Cuti</th>
                                <th class="py-3">Durasi</th>
                                <th class="py-3">Alasan</th>
                                <th class="py-3">Lampiran</th> 
                                <th class="py-3 pe-4">Tindakan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($query) > 0): ?>
                                <?php while ($row = mysqli_fetch_assoc($query)): ?>
                                    <tr class="text-center">
                                        <td class="ps-4 text-start">
                                            <div class="text-nama-pegawai"><?= htmlspecialchars($row['nama_pegawai']) ?></div>
                                            <div class="text-sub-info">Diajukan: <?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-mint-light rounded-pill px-3">
                                                <?= htmlspecialchars($row['jenis_cuti']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="fw-bold"><?= $row['lama_cuti'] ?></span>
                                            <small class="text-muted">Hari</small>
                                        </td>
                                        <td>
                                            <div class="col-alasan small">
                                                <?= nl2br(htmlspecialchars($row['alasan_cuti'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="cetak_permohonan_cuti.php?id=<?= $row['id'] ?>" 
                                               target="_blank" 
                                               class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 shadow-sm"
                                               style="font-size: 0.75rem;">
                                                 <i class="bi bi-file-earmark-pdf-fill"></i> Lihat Permohonan
                                            </a>
                                        </td>
                                        <td class="pe-4">
                                            <div class="d-flex gap-2 justify-content-center">
                                                <?php 
                                                $is_processed = false;
                                                $status_display = '';

                                                if ($role === 'ketua') {
                                                    if ($row['status_ketua'] !== 'pending') {
                                                        $is_processed = true;
                                                        $status_display = $row['status_ketua'];
                                                    }
                                                } else { 
                                                    if ($row['status_atasan'] !== 'pending') {
                                                        $is_processed = true;
                                                        $status_display = $row['status_atasan'];
                                                    }
                                                }

                                                if (!$is_processed): ?>
                                                    <a href="ajax/proses_approval_cuti.php?id=<?= $row['id'] ?>&aksi=setuju" 
                                                       class="btn btn-sm btn-success fw-bold px-3 rounded-pill shadow-sm"
                                                       onclick="return confirm('Setujui pengajuan ini?')">
                                                        SETUJU
                                                    </a>
                                                    <a href="ajax/proses_approval_cuti.php?id=<?= $row['id'] ?>&aksi=tolak" 
                                                       class="btn btn-sm btn-outline-danger fw-bold px-3 rounded-pill"
                                                       onclick="return confirm('Tolak pengajuan ini?')">
                                                        TOLAK
                                                    </a>
                                                <?php else: ?>
                                                    <?php if ($status_display === 'disetujui'): ?>
                                                        <span class="badge bg-success rounded-pill px-3">
                                                            <i class="bi bi-check-circle-fill"></i> Selesai (Disetujui)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger rounded-pill px-3">
                                                            <i class="bi bi-x-circle-fill"></i> Selesai (Ditolak)
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted opacity-50">
                                        <i class="bi bi-inbox fs-2 d-block mb-2 text-success"></i>
                                        Belum ada antrean persetujuan cuti.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mt-4">
            <div class="alert bg-teal-soft border-0 rounded-4 p-3 d-flex align-items-center">
                <i class="bi bi-info-circle-fill text-success fs-5 me-3"></i>
                <small class="text-dark fw-medium">
                    <?php if($role === 'ketua'): ?>
                        <strong>Perhatian:</strong> Silakan cek file PDF di kolom <strong>Lampiran</strong> untuk memverifikasi detail pengajuan sebelum memberikan persetujuan.
                    <?php else: ?>
                        <strong>Perhatian:</strong> Sebagai Atasan, Anda memberikan persetujuan <strong>FINAL</strong> setelah diverifikasi oleh Ketua.
                    <?php endif; ?>
                </small>
            </div>
        </div>

    </div>
</main>

<?php include 'layout/footer.php'; ?>