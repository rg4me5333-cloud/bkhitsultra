<?php
/**
 * ==========================================
 * LAPORAN LEMBUR - PEGAWAI (KONSISTENSI WAKTU)
 * ROLE : PEGAWAI
 * UPDATE: Menggunakan tanggal_pengajuan dari DB Pengajuan
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
require_once 'koneksi.php';
hanya(['pegawai', 'ketua']);

$user_id = (int)$_SESSION['user_id'];
$nama_pegawai = $_SESSION['nama'] ?? 'Pegawai'; 
$error   = "";
$success = "";

/* ================= CSRF ================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ================= MODE EDIT (REVISI) ================= */
$edit_id  = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editData = null;

if ($edit_id) {
    $qe = mysqli_prepare($koneksi,"
        SELECT * FROM laporan_lembur 
        WHERE id=? AND user_id=? AND status='revisi'
    ");
    mysqli_stmt_bind_param($qe,"ii",$edit_id,$user_id);
    mysqli_stmt_execute($qe);
    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($qe));

    if (!$editData) {
        die('Akses tidak valid atau data tidak ditemukan.');
    }
}

/* ================= SIMPAN / REVISI LAPORAN ================= */
if (isset($_POST['simpan'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Token keamanan tidak valid.');
    }

    $pengajuan_id = (int)$_POST['pengajuan_id'];
    $laporan_text = trim($_POST['laporan_text']);
    $laporan_id   = isset($_POST['laporan_id']) ? (int)$_POST['laporan_id'] : null;
    $file_name = null;

    // Validasi file (Hanya wajib jika laporan baru)
    if (!$editData && empty($_FILES['file_laporan']['name'])) {
        $error = "File bukti pekerjaan (PDF/DOC) wajib diupload!";
    }

    if (!$error && !empty($_FILES['file_laporan']['name'])) {
        $ext     = strtolower(pathinfo($_FILES['file_laporan']['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf','doc','docx'];
        $max     = 5 * 1024 * 1024;

        if (!in_array($ext, $allowed)) {
            $error = "Format file harus PDF / DOC / DOCX";
        } elseif ($_FILES['file_laporan']['size'] > $max) {
            $error = "Ukuran file maksimal 5MB";
        } else {
            $dir = 'uploads/laporan/';
            if (!is_dir($dir)) { mkdir($dir, 0755, true); }
            $file_name = 'laporan_'.$user_id.'_'.time().'.'.$ext;
            move_uploaded_file($_FILES['file_laporan']['tmp_name'], $dir.$file_name);
        }
    }

    if (!$error) {
        if ($laporan_id) {
            // Update Revisi
            $sql = "UPDATE laporan_lembur SET laporan_text=?, file_laporan=IFNULL(?,file_laporan), status='pending', catatan_atasan=NULL, updated_at=NOW() WHERE id=? AND user_id=?";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "ssii", $laporan_text, $file_name, $laporan_id, $user_id);
            $judulNotif = "🔄 Revisi Laporan: " . $nama_pegawai;
        } else {
            // Insert Baru
            $sql = "INSERT INTO laporan_lembur (pengajuan_id, user_id, laporan_text, file_laporan, status, created_at) VALUES (?, ?, ?, ?, 'pending', NOW())";
            $stmt = mysqli_prepare($koneksi, $sql);
            mysqli_stmt_bind_param($stmt, "iiss", $pengajuan_id, $user_id, $laporan_text, $file_name);
            $judulNotif = "📝 Laporan Lembur Baru: " . $nama_pegawai;
        }

        if (mysqli_stmt_execute($stmt)) {
            $success = "Laporan lembur berhasil dikirim dan menunggu verifikasi.";
            
            // Ambil tanggal_pengajuan untuk notifikasi
            $qTgl = mysqli_query($koneksi, "SELECT tanggal_pengajuan FROM pengajuan WHERE id = $pengajuan_id");
            $dTgl = mysqli_fetch_assoc($qTgl);
            $tgl_indo = date('d/m/Y', strtotime($dTgl['tanggal_pengajuan']));
            $pesanNotif = "$nama_pegawai mengirimkan laporan lembur untuk tanggal $tgl_indo.";

            $qAtasan = mysqli_query($koneksi, "SELECT id FROM users WHERE role IN ('atasan', 'admin')");
            while ($atasan = mysqli_fetch_assoc($qAtasan)) {
                $id_penerima = $atasan['id'];
                $insNotif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, status, created_at) VALUES (?, ?, ?, 'belum_dibaca', NOW())");
                mysqli_stmt_bind_param($insNotif, "iss", $id_penerima, $judulNotif, $pesanNotif);
                mysqli_stmt_execute($insNotif);
            }
        } else { 
            $error = "Gagal menyimpan laporan ke database."; 
        }
    }
}

/* ================= DATA PENGAJUAN (MENGGUNAKAN TANGGAL_PENGAJUAN) ================= */
// Query ini mengambil SPKL yang disetujui untuk dipilih di dropdown
$q = mysqli_prepare($koneksi,"
    SELECT p.id, p.tanggal_pengajuan, p.nomor_spkl, COALESCE(l.status, 'Belum Laporan') AS status_laporan 
    FROM pengajuan p 
    LEFT JOIN laporan_lembur l ON p.id = l.pengajuan_id 
    WHERE p.user_id = ? AND p.status = 'disetujui' 
    GROUP BY p.id ORDER BY p.tanggal_pengajuan DESC
");
mysqli_stmt_bind_param($q,"i",$user_id);
mysqli_stmt_execute($q);
$data_pengajuan = mysqli_stmt_get_result($q);

include 'layout/header.php';
?>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 pt-5 pt-md-5 p-md-4 mt-md-3">
        
        <div class="mb-4 d-flex align-items-center">
            <div class="p-3 bg-emerald-soft rounded-4 me-3" style="background: rgba(16, 185, 129, 0.1);">
                <i class="bi bi-file-earmark-text-fill fs-2 text-success"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 title-dark-fix text-success">Laporan Lembur</h4>
                <p class="text-muted-fix mb-0 small">Pilih SPKL berdasarkan tanggal pengajuan dan kirimkan hasil pekerjaan Anda.</p>
            </div>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4 rounded-4"><i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4 rounded-4"><i class="bi bi-check-circle me-2"></i><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 custom-card-main">
            <div class="card-header py-3 border-0 bg-success bg-opacity-10 d-flex align-items-center">
                <h6 class="mb-0 text-success fw-bold title-dark-fix">
                    <i class="bi <?= $editData ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-2"></i>
                    <?= $editData ? 'Revisi Laporan Kerja' : 'Buat Laporan Baru' ?>
                </h6>
            </div>
            
            <div class="card-body p-4 bg-adaptive-card">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <?php if($editData): ?>
                        <input type="hidden" name="laporan_id" value="<?= $editData['id'] ?>">
                        <input type="hidden" name="pengajuan_id" value="<?= $editData['pengajuan_id'] ?>">
                    <?php endif; ?>

                    <div class="row">
                        <div class="col-12 mb-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Pilih SPKL (Berdasarkan Tanggal Pengajuan)</label>
                            <select name="pengajuan_id" class="form-select bg-dark-input rounded-pill border-secondary border-opacity-25 py-2 px-3" required <?= $editData?'disabled':'' ?>>
                                <?php if(mysqli_num_rows($data_pengajuan) == 0): ?>
                                    <option value="">Tidak ada pengajuan yang disetujui</option>
                                <?php else: ?>
                                    <option value="">-- Pilih Nomor SPKL / Tanggal Pengajuan --</option>
                                    <?php 
                                    while($r = mysqli_fetch_assoc($data_pengajuan)): 
                                        $tgl_display = date('d/m/Y', strtotime($r['tanggal_pengajuan']));
                                        $nomor_spkl = $r['nomor_spkl'] ?: '-';
                                        $selected    = ($editData && $editData['pengajuan_id'] == $r['id']) ? 'selected' : '';
                                    ?>
                                    <option value="<?= $r['id'] ?>" <?= $selected ?>>
                                        📄 <?= $nomor_spkl ?> | 📅 Tgl Ajukan: <?= $tgl_display ?> [<?= strtoupper($r['status_laporan']) ?>]
                                    </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-12 mb-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Uraian Hasil Pekerjaan</label>
                            <textarea name="laporan_text" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-4 p-3" rows="5" required placeholder="Tuliskan detail pekerjaan yang telah diselesaikan..."><?= htmlspecialchars($editData['laporan_text'] ?? '') ?></textarea>
                        </div>

                        <div class="col-md-6 mb-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Dokumen Bukti (PDF/DOC)</label>
                            <input type="file" name="file_laporan" class="form-control bg-dark-input rounded-pill border-secondary border-opacity-25">
                            <div class="form-text small opacity-75 mt-2 ms-2 text-muted-fix">Maksimal 5MB. Biarkan kosong jika tidak ingin mengubah file saat revisi.</div>
                        </div>
                    </div>

                    <hr class="opacity-10 mb-4">

                    <div class="d-flex flex-column flex-md-row gap-3 justify-content-between align-items-center">
                        <a href="laporan_riwayat.php" class="btn btn-outline-riwayat rounded-pill px-4 fw-bold">
                            <i class="bi bi-clock-history me-1"></i> Riwayat Laporan
                        </a>
                        <button type="submit" name="simpan" class="btn btn-kuning rounded-pill px-5 fw-bold shadow-sm">
                            <?= $editData ? '<i class="bi bi-send-check-fill me-1"></i> UPDATE REVISI' : '<i class="bi bi-send-fill me-1"></i> KIRIM LAPORAN' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<style>
    .btn-kuning { background-color: #facc15 !important; color: #000 !important; border: none; }
    .btn-kuning:hover { background-color: #eab308 !important; color: #000 !important; }
    .custom-card-main { border-radius: 24px !important; overflow: hidden; }
    .form-select:focus, .form-control:focus { border-color: #10b981 !important; box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.15); }
    .text-muted-fix { color: #6c757d; }
    .bg-dark-input { background-color: #ffffff !important; color: #212529 !important; }
    .btn-outline-riwayat { border: 1px solid #6c757d; color: #6c757d; }

    /* ==========================================
       DARK MODE THEME INTEGRATIONS
    ========================================== */
    
    /* 1. Mengubah Judul dan Ikon Header menjadi Putih */
    body.dark-mode .title-dark-fix { 
        color: #ffffff !important; 
    }
    body.dark-mode .bg-emerald-soft i { 
        color: #ffffff !important; 
    }

    /* 2. Mengubah Background Card dan Input */
    body.dark-mode .bg-adaptive-card { background-color: #064e3b !important; }
    body.dark-mode .bg-dark-input { 
        background-color: rgba(2, 44, 34, 0.5) !important; 
        color: #ffffff !important; 
        border-color: rgba(16, 185, 129, 0.3) !important;
    }

    /* 3. Mengubah Semua Teks Deskripsi & Label menjadi Putih */
    body.dark-mode .text-muted-fix, 
    body.dark-mode label.form-label,
    body.dark-mode .form-text,
    body.dark-mode .card-header h6 { 
        color: #ffffff !important; 
    }

    /* 4. Penyesuaian Tombol Riwayat Laporan */
    body.dark-mode .btn-outline-riwayat { 
        border-color: #ffffff !important; 
        color: #ffffff !important; 
    }
    body.dark-mode .btn-outline-riwayat:hover {
        background-color: #ffffff !important;
        color: #064e3b !important;
    }

    /* 5. Opsional: Memperjelas ikon di dalam header card */
    body.dark-mode .card-header i {
        color: #ffffff !important;
    }
</style>

<?php include 'layout/footer.php'; ?>