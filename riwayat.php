<?php
/**
 * ==========================================
 * RIWAYAT PENGAJUAN LEMBUR (SPKL)
 * Akses: PEGAWAI (PURE EMERALD THEME)
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
require_once 'koneksi.php';

// PERBAIKAN: Gunakan file_exists sebelum require agar tidak layar putih jika file hilang
$generatorPath = __DIR__ . '/ajax/generate_point_b.php';
if (file_exists($generatorPath)) {
    require_once $generatorPath;
}

hanya(['pegawai','ketua']);

$user_id = (int) $_SESSION['user_id'];

/* ==========================
    LOGIKA FILTER
========================== */
$status = $_GET['status'] ?? 'all';
$bulan  = $_GET['bulan']  ?? '';
$tahun  = $_GET['tahun']  ?? '';

$where  = ["user_id = ?"];
$params = [$user_id];
$types  = "i";

if (in_array($status, ['pending','disetujui','ditolak'], true)) {
    $where[]  = "status = ?";
    $params[] = $status;
    $types   .= "s";
}

if ($bulan !== '' && is_numeric($bulan)) {
    $where[]  = "MONTH(tanggal_pengajuan) = ?";
    $params[] = (int)$bulan;
    $types   .= "i";
}

if ($tahun !== '' && is_numeric($tahun)) {
    $where[]  = "YEAR(tanggal_pengajuan) = ?";
    $params[] = (int)$tahun;
    $types   .= "i";
}

$whereSQL = 'WHERE ' . implode(' AND ', $where);

/* ==========================
    QUERY
========================== */
$sql = "SELECT id, tanggal_pengajuan, status, nomor_spkl 
        FROM pengajuan $whereSQL ORDER BY created_at DESC";

$stmt = mysqli_prepare($koneksi, $sql);
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$data  = mysqli_stmt_get_result($stmt);
$total = mysqli_num_rows($data);

include 'layout/header.php';
?>

<style>
    .main-content-fixed { padding-top: 5rem; min-height: 100vh; }
    .title-adaptive { color: #059669 !important; letter-spacing: 0.5px; } 
    .custom-card { border-radius: 24px !important; border: none !important; overflow: hidden; background-color: #ffffff; }
    .custom-thead { background-color: #ecfdf5 !important; border-bottom: 2px solid #10b981 !important; }
    .custom-thead th { color: #064e3b !important; font-weight: 700 !important; text-transform: uppercase; font-size: 0.75rem; padding: 1.25rem 1rem !important; }
    .form-select-custom { border-radius: 50px; border: 1px solid #10b981; padding: 0.4rem 1rem; background-color: #ffffff; }

    /* Dark Mode Fix */
    body.dark-mode .title-adaptive, body.dark-mode .fw-bold { color: #f8fafc !important; }
    body.dark-mode .custom-card { background-color: #064e3b !important; border: 1px solid rgba(255, 255, 255, 0.1) !important; }
    body.dark-mode .custom-thead { background-color: #022c22 !important; }
    body.dark-mode .custom-thead th { color: #facc15 !important; }
    body.dark-mode .table { color: #ffffff !important; }
    body.dark-mode .text-muted-fix { color: #cbd5e1 !important; }

    .btn-amber { background-color: #facc15 !important; color: #000000 !important; border: none; font-weight: 800; border-radius: 50px; }
    .btn-emerald { background-color: #10b981 !important; color: white !important; border: none; border-radius: 50px; }
    
    .text-emerald-focus { color: #059669 !important; }
    body.dark-mode .text-emerald-focus { color: #ffffff !important; }

    .btn-pdf-view { border-radius: 50px; font-size: 0.75rem; font-weight: 600; }
</style>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 p-md-4">
        
        <div class="mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h4 class="fw-bold mb-1 title-adaptive text-uppercase">
                    <i class="bi bi-clock-history me-2"></i>Riwayat Pengajuan Lembur
                </h4>
                <p class="text-muted-fix mb-0 small">Pantau status SPKL dan periode pengajuan Anda.</p>
            </div>
            <a href="pengajuan.php" class="btn btn-amber px-4 shadow-sm">
                <i class="bi bi-plus-circle-fill me-1"></i> AJUKAN BARU
            </a>
        </div>

        <div class="card shadow-sm custom-card mb-4">
            <div class="card-body p-4">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="small fw-bold mb-2 title-adaptive">STATUS</label>
                        <select name="status" class="form-select form-select-sm form-select-custom">
                            <option value="all">Semua Status</option>
                            <option value="pending" <?= $status==='pending'?'selected':'' ?>>Menunggu</option>
                            <option value="disetujui" <?= $status==='disetujui'?'selected':'' ?>>Disetujui</option>
                            <option value="ditolak" <?= $status==='ditolak'?'selected':'' ?>>Ditolak</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold mb-2 title-adaptive">BULAN</label>
                        <select name="bulan" class="form-select form-select-sm form-select-custom">
                            <option value="">Semua Bulan</option>
                            <?php for ($i=1;$i<=12;$i++): ?>
                                <option value="<?= $i ?>" <?= ($bulan==$i)?'selected':'' ?>>
                                    <?= date('F', mktime(0,0,0,$i,1)) ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="small fw-bold mb-2 title-adaptive">TAHUN</label>
                        <select name="tahun" class="form-select form-select-sm form-select-custom">
                            <option value="">Semua Tahun</option>
                            <?php for ($y=date('Y');$y>=date('Y')-5;$y--): ?>
                                <option value="<?= $y ?>" <?= ($tahun==$y)?'selected':'' ?>><?= $y ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-emerald btn-sm w-100 fw-bold py-2 shadow-sm">
                            <i class="bi bi-filter me-1"></i> FILTER
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm custom-card">
            <div class="card-header border-0 py-3 bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-bold title-adaptive"><i class="bi bi-table me-2"></i>DATA PENGAJUAN</span>
                <span class="badge rounded-pill px-3 py-2" style="background: rgba(16, 185, 129, 0.1); color: #10b981;">
                    Total: <?= $total ?>
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="custom-thead text-center">
                                <th width="60">NO</th>
                                <th>TGL PENGAJUAN</th>
                                <th>NOMOR SPKL</th>
                                <th>PERMOHONAN</th>
                                <th>STATUS</th>
                                <th width="100">AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($total === 0): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-muted-fix"></i>
                                    <span class="text-muted-fix">Data tidak ditemukan.</span>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php $no=1; while ($r = mysqli_fetch_assoc($data)): 
                                    // PERBAIKAN: Generate file PDF di sini
                                    if (function_exists('generatePointB')) {
                                        generatePointB($r['id']);
                                    }
                                    
                                    $s = $r['status'];
                                    $badge = ($s == 'disetujui') ? 'success' : (($s == 'ditolak') ? 'danger' : 'warning');
                                    $label = ($s == 'pending') ? 'MENUNGGU' : strtoupper($s);
                                ?>
                                <tr class="text-center">
                                    <td class="text-muted-fix"><?= $no++ ?></td>
                                    <td class="fw-bold"><?= date('d/m/Y', strtotime($r['tanggal_pengajuan'])) ?></td>
                                    <td>
                                        <div class="fw-bold text-emerald-focus">
                                            <?= $r['nomor_spkl'] ?: '<span class="fw-normal text-muted-fix small">-</span>' ?>
                                        </div>
                                    </td>
                                    <td>
                                        <a class="btn btn-sm btn-outline-primary btn-pdf-view px-3" target="_blank" href="uploads/pendukung/point_b_<?= $r['id'] ?>.pdf">
                                            <i class="bi bi-file-earmark-pdf me-1"></i> Lihat
                                        </a>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?= $badge ?> rounded-pill px-3 py-2 shadow-sm" style="min-width: 90px; font-size: 0.65rem;">
                                            <?= $label ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($s === 'disetujui'): ?>
                                            <a href="ajax/download_spkl.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-info fw-bold rounded-pill px-2 text-white shadow-sm">
                                                Unduh SPKL
                                            </a>
                                        <?php else: ?>
                                            <span class="small text-muted-fix opacity-50"><i class="bi bi-lock-fill"></i></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div> 
</main>

<?php include 'layout/footer.php'; ?>