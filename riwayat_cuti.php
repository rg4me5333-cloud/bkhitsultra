<?php
require_once 'auth.php';
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['pegawai', 'ketua'])) {
    header("Location: dashboard.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$stmt = mysqli_prepare($koneksi, "SELECT c.*, k.nama as nama_ketua 
    FROM cuti c 
    LEFT JOIN users k ON c.ketua_id = k.id 
    WHERE c.user_id = ? 
    ORDER BY c.tanggal_pengajuan DESC");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$jumlah_data = mysqli_num_rows($result);

include 'layout/header.php';

function badgeColor($status) {
    return match($status) {
        'disetujui' => 'success',
        'ditolak'   => 'danger',
        'pending'   => 'warning',
        default     => 'secondary'
    };
}
?>

<style>
    /* --- TEMA EMERALD & TEAL DEEP --- */
    .main-content-fixed {
        padding-top: 5rem;
        min-height: 100vh;
    }

    .title-adaptive { 
        color: #065f46 !important; 
        letter-spacing: 1px;
        transition: color 0.3s ease;
    } 

    .custom-card {
        border-radius: 24px !important;
        border: none !important;
        overflow: hidden;
    }

    .badge-jenis-cuti {
        background: rgba(20, 184, 166, 0.1);
        color: #0d9488; 
        font-weight: 600;
    }

    .custom-thead {
        background-color: #f0fdf4 !important; 
        border-bottom: 2px solid #d1fae5 !important;
    }
    .custom-thead th {
        color: #064e3b !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        font-size: 0.75rem;
        padding: 1.25rem 1rem !important;
    }

    /* --- DARK MODE FIX --- */
    body.dark-mode .title-adaptive { color: #ffffff !important; }
    body.dark-mode .custom-card {
        background-color: #0f172a !important; 
        border: 1px solid rgba(16, 185, 129, 0.2) !important;
    }
    body.dark-mode .custom-thead { background-color: #1e293b !important; }
    body.dark-mode .custom-thead th { color: #facc15 !important; }
    body.dark-mode .table { color: #f8fafc !important; }
    body.dark-mode .badge-jenis-cuti {
        background: rgba(16, 185, 129, 0.2) !important;
        color: #5eead4 !important;
        border: 1px solid rgba(94, 234, 212, 0.3);
    }
    body.dark-mode .text-muted { color: #94a3b8 !important; }

    .btn-amber {
        background-color: #facc15 !important;
        color: #000 !important;
        border: none;
        transition: all 0.3s ease;
    }
    .btn-amber:hover {
        background-color: #eab308 !important;
        transform: translateY(-2px);
    }
</style>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 p-md-4">
        
        <div class="mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="fw-bold mb-1 title-adaptive text-uppercase">
                    <i class="bi bi-calendar2-check me-2"></i>Riwayat Pengajuan Cuti
                </h4>
                <p class="text-muted mb-0 small">Pantau status verifikasi dan unduh surat cuti Anda.</p>
            </div>
            <a href="cuti_pengajuan.php" class="btn btn-amber rounded-pill px-4 fw-bolder shadow-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> AJUKAN CUTI BARU
            </a>
        </div>

        <?php if($jumlah_data > 0): ?>
            <div class="card shadow-sm custom-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr class="custom-thead text-center">
                                    <th width="150">Tanggal</th>
                                    <th>Jenis Cuti</th>
                                    <th>Lama</th>
                                    <th>Permohonan</th> 
                                    <th>Status Verifikasi</th>
                                    <th>Status Final</th>
                                    <th width="150">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr class="text-center">
                                    <td>
                                        <div class="fw-bold"><?= date('d/m/Y', strtotime($row['tanggal_pengajuan'])) ?></div>
                                        <span class="text-muted small"><?= date('H:i', strtotime($row['tanggal_pengajuan'])) ?> WIB</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-jenis-cuti px-3 py-2 rounded-pill">
                                            <?= htmlspecialchars($row['jenis_cuti']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-bold"><?= $row['lama_cuti'] ?></span>
                                        <small class="text-muted">Hari</small>
                                    </td>
                                    <td>
                                        <a href="cetak_permohonan_cuti.php?id=<?= $row['id'] ?>" 
                                           target="_blank" 
                                           class="btn btn-sm btn-outline-danger rounded-pill px-2 py-1 shadow-sm" 
                                           style="font-size: 0.7rem;">
                                            <i class="bi bi-printer-fill"></i> Cetak PDF
                                        </a>
                                    </td>
                                    <td>
                                        <?php $st_k = $row['status_ketua']; ?>
                                        <span class="badge bg-<?= badgeColor($st_k) ?> rounded-pill px-3 py-2 shadow-sm" style="min-width: 90px; font-size: 0.7rem;">
                                            <?= strtoupper($st_k) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php $st_a = $row['status_atasan']; ?>
                                        <span class="badge bg-<?= badgeColor($st_a) ?> rounded-pill px-3 py-2 shadow-sm" style="min-width: 90px; font-size: 0.7rem;">
                                            <?= strtoupper($st_a) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($row['status_atasan'] === 'disetujui'): ?>
                                            <a href="uploads/cuti/<?= $row['file_cuti'] ?>" class="btn btn-sm btn-primary fw-bold rounded-pill px-3 shadow-sm" target="_blank">
                                                <i class="bi bi-download me-1"></i> Unduh SK
                                            </a>
                                        <?php elseif ($row['status_ketua'] === 'ditolak' || $row['status_atasan'] === 'ditolak'): ?>
                                            <span class="text-danger small fw-bold"><i class="bi bi-x-circle"></i> DITOLAK</span>
                                        <?php else: ?>
                                            <div class="d-flex flex-column align-items-center">
                                                <div class="spinner-border spinner-border-sm text-warning mb-1" role="status"></div>
                                                <span class="small text-warning" style="font-size: 0.65rem;">Proses...</span>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="mt-4">
            <div class="alert border-0 rounded-4 p-3 d-flex align-items-center shadow-sm" style="background: rgba(16, 185, 129, 0.15);">
                <i class="bi bi-info-circle-fill text-success fs-5 me-3"></i>
                <small class="fw-medium title-adaptive">
                    <strong>Catatan:</strong> Surat permohonan dibuat otomatis saat pengajuan. SK Cuti (Final) akan muncul setelah disetujui <strong>Atasan</strong>.
                </small>
            </div>
        </div>

    </div>
</main>

<?php include 'layout/footer.php'; ?>