<?php
/**
 * ==========================================
 * PERSETUJUAN LAPORAN
 * Sinkronisasi Layout dengan persetujuan.php
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'auth.php';
require_once 'koneksi.php';

hanya(['admin', 'atasan']);

/* ================= LOGIKA PROSES ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $id      = (int)$_POST['id'];
    $status  = $_POST['aksi']; 
    $catatan = trim($_POST['catatan'] ?? '');

    try {
        mysqli_begin_transaction($koneksi);

        // Update status laporan
        $stmt = mysqli_prepare($koneksi, "UPDATE laporan_lembur SET status=?, catatan_atasan=?, updated_at=NOW() WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssi", $status, $catatan, $id);
        mysqli_stmt_execute($stmt);

        // Ambil info untuk notifikasi
        $qInfo = mysqli_prepare($koneksi, "
            SELECT l.user_id, p.tanggal_pengajuan 
            FROM laporan_lembur l 
            JOIN pengajuan p ON l.pengajuan_id = p.id 
            WHERE l.id=?
        ");
        mysqli_stmt_bind_param($qInfo, "i", $id);
        mysqli_stmt_execute($qInfo);
        $resInfo = mysqli_stmt_get_result($qInfo);
        $info = mysqli_fetch_assoc($resInfo);

        if ($info) {
            $tgl_lembur = date('d/m/Y', strtotime($info['tanggal_pengajuan']));
            $judulNotif = ($status === 'disetujui') ? "✅ Laporan Disetujui" : "✏️ Laporan Perlu Revisi";
            $pesanNotif = ($status === 'disetujui') 
                ? "Laporan lembur Anda tanggal $tgl_lembur telah disetujui." 
                : "Laporan lembur Anda tanggal $tgl_lembur memerlukan revisi. Catatan: " . ($catatan ?: '-');

            $ins = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, status, created_at) VALUES (?, ?, ?, 'belum_dibaca', NOW())");
            mysqli_stmt_bind_param($ins, "iss", $info['user_id'], $judulNotif, $pesanNotif);
            mysqli_stmt_execute($ins);
        }

        mysqli_commit($koneksi);
        header("Location: laporan_persetujuan.php?msg=success");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = "Gagal memproses: " . $e->getMessage();
    }
}

/* ================= QUERY DATA ================= */
$q = mysqli_query($koneksi, "
    SELECT l.*, u.nama, p.tanggal_pengajuan
    FROM laporan_lembur l
    JOIN users u ON l.user_id = u.id
    LEFT JOIN pengajuan p ON l.pengajuan_id = p.id
    ORDER BY CASE WHEN l.status = 'pending' THEN 1 ELSE 2 END, l.created_at DESC
");

include 'layout/header.php';
?>

<style>
    /* Sinkronisasi Tema & Warna */
    :root {
        --emerald-deep: #064e3b;
        --teal-mint: #a7f3d0;
        --amber-accent: #facc15;
        --off-white: #f8fafc;
        --emerald-light: #ecfdf5;
        --natural-dark-bg: #022c22;
        --natural-card-dark: #064e3b;
    }

    .main-content-fixed { transition: all 0.3s ease; }
    .title-main { font-size: 1.5rem !important; color: var(--emerald-deep); letter-spacing: -0.5px; }
    
    .custom-card-24 { 
        border-radius: 24px !important; 
        border: none !important; 
        background-color: #ffffff;
        box-shadow: 0 12px 40px rgba(0,0,0,0.04);
        overflow: hidden;
    }

    .custom-thead { background-color: #f1f5f9 !important; }
    .custom-thead th {
        color: var(--emerald-deep) !important;
        font-weight: 700 !important;
        text-transform: uppercase;
        font-size: 0.8rem;
        padding: 1rem !important;
        border: none !important;
    }

    .text-nama-pegawai { color: var(--emerald-deep); font-weight: 700; font-size: 1rem; }
    .text-isi-tabel { font-size: 0.9rem; color: #334155; }

    .btn-emerald { 
        background-color: #10b981 !important; 
        color: white !important; 
        border-radius: 50px; 
        font-weight: 700; 
        font-size: 0.75rem;
        padding: 8px 20px;
        border: none;
    }

    .btn-berkas { 
        background-color: var(--amber-accent) !important; 
        color: #000 !important; 
        border-radius: 12px;
        padding: 6px 14px;
        font-size: 0.8rem;
        font-weight: 700;
        text-decoration: none;
    }

    /* --- DARK MODE OVERRIDE --- */
    body.dark-mode .custom-card-24, 
    body.dark-mode .mobile-card { 
        background-color: var(--natural-card-dark) !important; 
    }
    
    body.dark-mode .custom-thead { background-color: rgba(2, 44, 34, 0.5) !important; }
    body.dark-mode .custom-thead th { color: var(--amber-accent) !important; }
    body.dark-mode .title-main { color: #ffffff !important; }
    body.dark-mode .text-nama-pegawai { color: var(--teal-mint) !important; }
    body.dark-mode .text-isi-tabel { color: #f1f5f9 !important; }
    body.dark-mode .bg-light-custom { background: rgba(2, 44, 34, 0.4) !important; }
    
    body.dark-mode .bi-shield-check { color: #ffffff !important; }
    body.dark-mode .text-success.small.fw-bold,
    body.dark-mode .text-success.small.fw-bold i {
        color: #ffffff !important;
    }
    body.dark-mode .text-muted { color: rgba(255,255,255,0.6) !important; }

    @media (max-width: 991.98px) {
        .desktop-view { display: none !important; }
        .mobile-view { display: block !important; }
    }
</style>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper px-0 px-md-4 pt-5 pt-md-5 mt-md-3">
        
        <?php if(isset($_GET['msg']) && $_GET['msg'] === 'success'): ?>
            <div class="alert alert-success mx-3 rounded-4 shadow-sm border-0">✅ Berhasil memperbarui status laporan!</div>
        <?php endif; ?>

        <div class="mb-4 d-flex align-items-center justify-content-between px-3 px-md-0">
            <div class="d-flex align-items-center">
                <div class="p-3 rounded-4 me-3 d-none d-md-block" style="background: rgba(16, 185, 129, 0.1); border-radius: 20px !important;">
                    <i class="bi bi-shield-check fs-2 text-success"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1 title-main">Persetujuan Laporan</h4>
                    <p class="text-muted mb-0 small">Review dan validasi hasil kerja harian tim Anda</p>
                </div>
            </div>
        </div>

        <div class="card custom-card-24 desktop-view shadow-sm border-0">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr class="custom-thead text-center">
                                <th width="60">No</th>
                                <th class="text-start">Pegawai</th>
                                <th>Waktu Kirim</th>
                                <th class="text-start">Uraian</th>
                                <th>Lampiran</th>
                                <th>Status</th>
                                <th width="280">Aksi Validasi</th>
                            </tr>
                        </thead>
                        <tbody class="text-isi-tabel">
                            <?php 
                            mysqli_data_seek($q, 0);
                            if (mysqli_num_rows($q) > 0): $no = 1; 
                            ?>
                                <?php while ($r = mysqli_fetch_assoc($q)): ?>
                                    <tr class="text-center">
                                        <td class="fw-bold text-muted small"><?= $no++ ?></td>
                                        <td class="text-start py-3">
                                            <div class="text-nama-pegawai"><?= htmlspecialchars($r['nama']) ?></div>
                                            <?php if(isset($r['tanggal_pengajuan'])): ?>
                                                <div class="text-muted" style="font-size: 0.75rem;">Lembur: <?= date('d/m/Y', strtotime($r['tanggal_pengajuan'])) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="fw-bold"><?= date('d M Y', strtotime($r['tanggal_kirim'])) ?></div>
                                            <div class="text-muted small"><?= date('H:i', strtotime($r['tanggal_kirim'])) ?> WIB</div>
                                        </td>
                                        <td class="text-start">
                                            <div class="text-wrap" style="max-width: 400px; line-height: 1.6; font-size: 0.85rem;">
                                                <?= nl2br(htmlspecialchars($r['laporan_text'])) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if($r['file_laporan']): ?>
                                                <a href="uploads/laporan/<?= $r['file_laporan'] ?>" target="_blank" class="btn-berkas shadow-sm">
                                                    <i class="bi bi-file-earmark-pdf-fill me-1"></i> PDF
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small italic">N/A</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                                $badge_class = match($r['status']) {
                                                    'disetujui' => 'bg-success',
                                                    'revisi'    => 'bg-danger',
                                                    default     => 'bg-warning text-dark'
                                                };
                                            ?>
                                            <span class="badge <?= $badge_class ?> rounded-pill px-3 py-2 text-uppercase" style="font-size: 0.65rem;">
                                                <?= $r['status'] ?>
                                            </span>
                                        </td>
                                        <td class="px-4">
                                            <?php if ($r['status'] == 'pending'): ?>
                                                <form action="" method="POST" class="d-flex flex-column gap-2 py-2">
                                                    <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                                    <input type="text" name="catatan" class="form-control form-control-sm rounded-3" placeholder="Catatan...">
                                                    <div class="d-flex gap-2">
                                                        <button type="submit" name="aksi" value="disetujui" class="btn btn-emerald flex-fill">APPROVE</button>
                                                        <button type="submit" name="aksi" value="revisi" class="btn btn-sm btn-outline-danger flex-fill rounded-pill fw-bold" style="font-size: 0.65rem;">REVISI</button>
                                                    </div>
                                                </form>
                                            <?php else: ?>
                                                <div class="text-success small fw-bold">
                                                    <i class="bi bi-patch-check-fill fs-5"></i><br>Selesai
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="text-center py-5 text-muted">Belum ada laporan masuk.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="mobile-view d-none px-3">
            <?php 
            mysqli_data_seek($q, 0); 
            if (mysqli_num_rows($q) > 0): 
                while ($r = mysqli_fetch_assoc($q)): 
                    $status_class = match($r['status']) {
                        'disetujui' => 'bg-success',
                        'revisi'    => 'bg-danger',
                        default     => 'bg-warning text-dark'
                    };
            ?>
                <div class="card mobile-card custom-card-24 mb-3 shadow-sm">
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <div class="text-nama-pegawai"><?= htmlspecialchars($r['nama']) ?></div>
                                <div class="text-muted small"><?= date('d/m/Y • H:i', strtotime($r['tanggal_kirim'])) ?></div>
                            </div>
                            <span class="badge <?= $status_class ?> px-3 py-2 rounded-pill small"><?= strtoupper($r['status']) ?></span>
                        </div>
                        <div class="p-3 bg-light-custom rounded-4 mb-3">
                            <div class="text-isi-tabel" style="font-size: 0.85rem;">
                                <strong>Uraian:</strong><br>
                                <?= nl2br(htmlspecialchars($r['laporan_text'])) ?>
                            </div>
                        </div>
                        <?php if ($r['status'] == 'pending'): ?>
                            <form action="" method="POST">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <textarea name="catatan" class="form-control form-control-sm mb-2 rounded-3" placeholder="Tambahkan catatan..."></textarea>
                                <div class="row g-2">
                                    <div class="col-6"><button type="submit" name="aksi" value="disetujui" class="btn btn-emerald w-100 py-2">SETUJU</button></div>
                                    <div class="col-6"><button type="submit" name="aksi" value="revisi" class="btn btn-outline-danger w-100 py-2 rounded-pill fw-bold small">REVISI</button></div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; endif; ?>
        </div>
    </div>
</main>

<?php include 'layout/footer.php'; ?>