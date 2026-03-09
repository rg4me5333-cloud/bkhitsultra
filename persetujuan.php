<?php
/**
 * ==========================================
 * PERSETUJUAN PENGAJUAN LEMBUR (SPKL)
 * Akses: ATASAN
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
require_once 'koneksi.php';
require_once __DIR__ . '/ajax/generate_point_b.php'; 

hanya('atasan');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

/* ================= PROSES SETUJU ================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi']) && $_POST['aksi'] === 'setujui') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nomor_spkl = trim($_POST['nomor_spkl']);

    if ($id <= 0) {
        $_SESSION['error'] = "ID Pengajuan tidak terbaca oleh sistem.";
    } elseif (empty($nomor_spkl)) {
        $_SESSION['error'] = "Nomor surat SPKL wajib diisi.";
    } else {
        try {
            mysqli_begin_transaction($koneksi);
            
            $stmt = mysqli_prepare($koneksi, "UPDATE pengajuan SET status = 'disetujui', nomor_spkl = ?, is_read_atasan = 1, approved_by = ?, tanggal_disetujui = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "sii", $nomor_spkl, $_SESSION['user_id'], $id);
            mysqli_stmt_execute($stmt);

            $cek = mysqli_query($koneksi, "SELECT user_id FROM pengajuan WHERE id = $id");
            $p = mysqli_fetch_assoc($cek);

            $pesan = "Pengajuan lembur Anda telah disetujui dengan nomor $nomor_spkl. SPKL dapat diunduh.";
            $notif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, status, created_at) VALUES (?, 'Pengajuan Lembur', ?, 'belum_dibaca', NOW())");
            mysqli_stmt_bind_param($notif, "is", $p['user_id'], $pesan);
            mysqli_stmt_execute($notif);

            if (ob_get_length()) ob_clean(); 
            require_once __DIR__ . '/ajax/generate_spkl.php';
            $generateResult = generateSPKL($id);

            if (!$generateResult) {
                throw new Exception("Gagal membuat file PDF. Periksa izin folder uploads/spkl/");
            }

            mysqli_commit($koneksi);
            header("Location: persetujuan.php?msg=disetujui");
            exit;
        } catch (Exception $e) {
            if (mysqli_errno($koneksi)) mysqli_rollback($koneksi);
            $_SESSION['error'] = "Gagal menyetujui: " . $e->getMessage();
        }
    }
}

/* ================= PROSES TOLAK ================= */
if (isset($_GET['aksi']) && $_GET['aksi'] === 'tolak') {
    $id = (int)$_GET['id'];
    
    try {
        mysqli_begin_transaction($koneksi);
        
        // UPDATE: Menggunakan kolom tanggal_pengajuan
        $cek_p = mysqli_query($koneksi, "SELECT user_id, tanggal_pengajuan FROM pengajuan WHERE id = $id");
        $p = mysqli_fetch_assoc($cek_p);

        if ($p) {
            mysqli_query($koneksi, "UPDATE pengajuan SET status = 'ditolak', is_read_atasan = 1 WHERE id = $id");

            $tgl_spkl = date('d/m/Y', strtotime($p['tanggal_pengajuan']));
            $pesan_tolak = "Mohon maaf, pengajuan lembur Anda untuk tanggal $tgl_spkl telah ditolak.";
            
            $stmt_notif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, status, created_at) VALUES (?, 'Pengajuan Lembur Ditolak', ?, 'belum_dibaca', NOW())");
            mysqli_stmt_bind_param($stmt_notif, "is", $p['user_id'], $pesan_tolak);
            mysqli_stmt_execute($stmt_notif);
        }

        mysqli_commit($koneksi);
        header("Location: persetujuan.php?msg=ditolak");
        exit;
    } catch (Exception $e) {
        mysqli_rollback($koneksi);
        $_SESSION['error'] = "Gagal menolak: " . $e->getMessage();
    }
}

/* ================= QUERY DATA ================= */
// UPDATE: Menghapus subquery waktu lembur dan memanggil tanggal_pengajuan
$sql = "SELECT p.*, u.nama 
        FROM pengajuan p 
        JOIN users u ON p.user_id = u.id 
        ORDER BY p.created_at DESC";
$data = mysqli_query($koneksi, $sql);

include 'layout/header.php';
?>

<style>
    .main-persetujuan-container { padding-top: 6rem !important; padding-bottom: 3rem; }
    .card { border-radius: 24px !important; }
    .text-nama-pegawai { color: #065f46; font-weight: 700; }
    .text-sub-info { color: #64748b; font-size: 0.85rem; }

    /* --- DARK MODE THEME --- */
    body.dark-mode .card { 
        background-color: #064e3b !important; 
        border: 1px solid rgba(255,255,255,0.1) !important; 
    }
    
    /* FIX: Mengubah ikon perisai di JUDUL menjadi putih saat dark mode */
    body.dark-mode .bg-teal-soft i.bi-shield-check {
        color: #ffffff !important;
    }

    /* Mengubah semua teks & ikon di dalam tabel menjadi putih saat dark mode */
    body.dark-mode .table td, 
    body.dark-mode .table td i,
    body.dark-mode .table td span:not(.badge),
    body.dark-mode .text-nama-pegawai,
    body.dark-mode .text-muted { 
        color: #ffffff !important; 
    }

    /* Memastikan badge Nomor SPKL berwarna putih di mode gelap */
    body.dark-mode .badge.bg-primary-subtle {
        background-color: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.3) !important;
    }

    body.dark-mode .table td { 
        border-bottom-color: rgba(255,255,255,0.05); 
    }

    body.dark-mode .table-light { 
        background-color: #022c22 !important; 
    }
    
    body.dark-mode .table-light th { 
        border: none !important; 
        color: #facc15 !important; 
    }

    /* Tombol Lihat PDF: Kuning dengan teks & ikon HITAM agar terbaca */
    body.dark-mode .btn-outline-primary {
        background-color: #ffc107 !important;
        color: #000000 !important;
        border-color: #ffc107 !important;
    }
    
    body.dark-mode .btn-outline-primary i {
        color: #000000 !important;
    }

    .waktu-box {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
        color: #166534;
        padding: 6px 14px;
        border-radius: 12px;
        font-size: 0.9rem;
        display: inline-block;
    }

    body.dark-mode .waktu-box {
        background: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.2) !important;
    }

    body.dark-mode .modal-content { 
        background-color: #0f172a !important; 
        color: #f8fafc !important; 
    }
</style>
<div class="container-fluid main-persetujuan-container px-md-4"> 
    <div class="mb-4 d-flex align-items-center">
        <div class="p-3 bg-teal-soft rounded-4 me-3" style="background: rgba(20, 184, 166, 0.1);">
             <i class="bi bi-shield-check fs-2 text-success"></i>
        </div>
        <div>
            <h4 class="fw-bold mb-1">Persetujuan Pengajuan Lembur</h4>
            <p class="text-muted mb-0">Daftar pemeriksaan Surat Perintah Kerja Lembur (SPKL)</p>
        </div>
    </div>

    <?php if (!empty($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-center text-uppercase small">
                        <tr>
                            <th class="py-3" width="50">No</th>
                            <th class="py-3 text-start">Pegawai Pengaju</th>
                            <th class="py-3">Tanggal Pengajuan</th> <th class="py-3">Nomor SPKL</th>
                            <th class="py-3">Permohonan</th>
                            <th class="py-3">Status</th>
                            <th class="py-3" width="180">Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data) > 0): $no = 1; ?>
                            <?php while ($r = mysqli_fetch_assoc($data)): 
                                if (function_exists('generatePointB')) generatePointB($r['id']); 
                            ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= $no++ ?></td>
                                    <td>
                                        <div class="text-nama-pegawai"><?= htmlspecialchars($r['nama']) ?></div>
                                    </td>
                                    <td class="text-center">
                                        <div class="waktu-box fw-bold shadow-sm">
                                            <i class="bi bi-calendar-check me-1"></i>
                                            <?= date('d/m/Y', strtotime($r['tanggal_pengajuan'])) ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($r['nomor_spkl']): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 rounded-pill fw-bold">
                                                <?= $r['nomor_spkl'] ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">---</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-outline-primary rounded-pill px-3" target="_blank" href="uploads/pendukung/point_b_<?= $r['id'] ?>.pdf">
                                            <i></i> Lihat PDF
                                        </a>
                                    </td>
                                    <td class="text-center">
                                        <?php 
                                            $badge_class = match($r['status']) {
                                                'disetujui' => 'bg-success',
                                                'ditolak'   => 'bg-danger',
                                                default     => 'bg-warning text-dark'
                                            };
                                        ?>
                                        <span class="badge <?= $badge_class ?> px-3 py-2 text-uppercase shadow-sm" style="font-size: 0.7rem;">
                                            <?= $r['status'] ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($r['status'] == 'pending'): ?>
                                            <div class="d-flex gap-2 justify-content-center">
                                                <button class="btn btn-sm btn-success fw-bold px-3 rounded-pill" onclick="bukaModalSetuju(<?= $r['id'] ?>)">SETUJU</button>
                                                <a href="?aksi=tolak&id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-danger fw-bold rounded-pill px-3" onclick="return confirm('Tolak pengajuan ini?')">TOLAK</a>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted fw-bold small text-uppercase"><i class="bi bi-check2-all me-1"></i>Processed</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                    Belum ada data pengajuan masuk.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div> 

<div class="modal fade" id="modalSetuju" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"> 
        <form action="" method="POST" class="modal-content shadow-lg border-0">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2"></i>Input Nomor SPKL</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="id" id="modal_id">
                <input type="hidden" name="aksi" value="setujui">
                <div class="mb-3">
                    <label class="form-label fw-bold">Nomor Surat SPKL</label>
                    <input type="text" name="nomor_spkl" class="form-control form-control-lg border-2 rounded-4" placeholder="Contoh: 118/SPKL/I/2026" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary px-4 rounded-pill" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success px-4 fw-bold rounded-pill">KONFIRMASI SETUJU</button>
            </div>
        </form>
    </div>
</div>

<script>
function bukaModalSetuju(id) {
    document.getElementById('modal_id').value = id;
    var myModal = new bootstrap.Modal(document.getElementById('modalSetuju'));
    myModal.show();
}
</script>

<?php include 'layout/footer.php'; ?>