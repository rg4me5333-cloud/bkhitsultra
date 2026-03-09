<?php
require_once 'auth.php';
require_once 'koneksi.php';

// Izinkan pegawai dan ketua untuk mengakses halaman ini
if (!in_array($_SESSION['role'], ['pegawai', 'ketua'])) {
    header("Location: dashboard.php");
    exit;
}

// Ambil daftar Ketua Tim untuk dropdown
$qKetua = mysqli_query($koneksi, "SELECT id, nama, jabatan FROM users WHERE role = 'ketua'");

include 'layout/header.php';
?>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 pt-5 pt-md-5 p-md-4 mt-md-3">
        
        <div class="mb-4 d-flex align-items-center">
            <div class="p-3 bg-emerald-soft rounded-4 me-3" style="background: rgba(16, 185, 129, 0.1);">
                <i class="bi bi-calendar-check-fill fs-2 text-success title-dark-fix"></i>
            </div>
            <div>
                <h4 class="fw-bold mb-1 title-dark-fix">Pengajuan Cuti</h4>
                <p class="text-muted-fix mb-0 small">Lengkapi formulir untuk menghasilkan dokumen permohonan cuti otomatis.</p>
            </div>
        </div>

        <div class="card shadow-sm border-0 custom-card-main mb-5">
            <div class="card-header py-3 border-0 bg-success bg-opacity-10 d-flex align-items-center">
                <h6 class="mb-0 fw-bold title-dark-fix">
                    <i class="bi bi-pencil-square me-2"></i>Formulir Permintaan Cuti
                </h6>
            </div>

            <div class="card-body p-4 bg-adaptive-card">
                <form action="ajax/save_cuti.php" method="POST">
                    
                    <div class="alert border-0 mb-4 d-flex align-items-center rounded-4 custom-alert-fix" style="background-color: rgba(16, 185, 129, 0.05);">
                        <i class="bi bi-info-circle-fill fs-4 text-success title-dark-fix me-3"></i>
                        <div>
                            <strong class="title-dark-fix d-block">Identitas Dokumen</strong>
                            <small class="text-muted-fix">Data di bawah ini akan dicetak langsung ke dalam format surat PDF resmi.</small>
                        </div>
                    </div>
                    
                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">NIP</label>
                            <input type="text" name="manual_nip" class="form-control bg-dark-input rounded-pill border-secondary border-opacity-25 py-2 px-3" placeholder="Masukkan NIP" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Jabatan</label>
                            <input type="text" name="manual_jabatan" class="form-control bg-dark-input rounded-pill border-secondary border-opacity-25 py-2 px-3" placeholder="Contoh: Pranata Komputer" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Unit Kerja</label>
                            <input type="text" name="manual_unit_kerja" class="form-control bg-dark-input rounded-pill border-secondary border-opacity-25 py-2 px-3" placeholder="Contoh: Balai Karantina" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Masa Kerja</label>
                            <input type="text" name="manual_masa_kerja" class="form-control bg-dark-input rounded-pill border-secondary border-opacity-25 py-2 px-3" placeholder="Contoh: 5 Tahun" required>
                        </div>
                    </div>

                    <hr class="my-4 opacity-10">

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Verifikator I (Ketua Tim)</label>
                            <?php if ($_SESSION['role'] === 'ketua'): ?>
                                <div class="input-group">
                                    <span class="input-group-text bg-dark-input border-secondary border-opacity-25 text-success title-dark-fix rounded-start-pill">
                                        <i class="bi bi-shield-check"></i>
                                    </span>
                                    <input type="text" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-end-pill" value="Persetujuan Mandiri (Level Ketua)" readonly style="opacity: 0.8;">
                                </div>
                                <input type="hidden" name="ketua_id" value="<?= $_SESSION['user_id'] ?>">
                            <?php else: ?>
                                <select name="ketua_id" class="form-select bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required>
                                    <option value="">-- Pilih Ketua Tim --</option>
                                    <?php while($k = mysqli_fetch_assoc($qKetua)): ?>
                                        <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama']) ?></option>
                                    <?php endwhile; ?>
                                </select>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Jenis Cuti</label>
                            <select name="jenis_cuti" class="form-select bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required>
                                <option value="Cuti Tahunan">Cuti Tahunan</option>
                                <option value="Cuti Besar">Cuti Besar</option>
                                <option value="Cuti Sakit">Cuti Sakit</option>
                                <option value="Cuti Melahirkan">Cuti Melahirkan</option>
                                <option value="Cuti Karena Alasan Penting">Cuti Karena Alasan Penting</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Alasan Cuti</label>
                        <textarea name="alasan_cuti" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-4 p-3" rows="3" required placeholder="Jelaskan alasan cuti secara detail..."></textarea>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Lama Cuti (Hari)</label>
                            <div class="input-group">
                                <input type="number" name="lama_cuti" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-start-pill py-2 px-3" placeholder="3" min="1" required>
                                <span class="input-group-text bg-transparent text-muted-fix small border-secondary border-opacity-25 rounded-end-pill">Hari</span>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Tanggal Mulai</label>
                            <input type="date" id="tgl_mulai" name="tanggal_mulai" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Tanggal Selesai</label>
                            <input type="date" id="tgl_selesai" name="tanggal_selesai" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required>
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-muted-fix small text-uppercase mb-2">Alamat & No. Telepon Selama Cuti</label>
                        <div class="row g-2">
                            <div class="col-md-8">
                                <input type="text" name="alamat_cuti" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required placeholder="Alamat Lengkap">
                            </div>
                            <div class="col-md-4">
                                <input type="tel" name="telp" class="form-control bg-dark-input border-secondary border-opacity-25 rounded-pill py-2 px-3" required placeholder="No. HP Aktif">
                            </div>
                        </div>
                    </div>

                    <hr class="mt-4 mb-4 opacity-10">

                    <div class="d-flex flex-column flex-md-row gap-3 justify-content-between align-items-center">
                        <a href="dashboard.php" class="btn btn-outline-secondary rounded-pill px-4 fw-bold">
                           <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                        <button type="submit" class="btn btn-warning rounded-pill px-5 shadow-sm fw-bold btn-amber-accent text-dark">
                            <i class="bi bi-send-fill me-2"></i> KIRIM PENGAJUAN
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<style>
    /* --- INTEGRASI TEMA --- */
    .custom-card-main {
        border-radius: 24px !important;
        overflow: hidden;
    }

    .form-select, .form-control {
        transition: all 0.3s ease;
    }

    .form-select:focus, .form-control:focus {
        border-color: #10b981 !important; 
        box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.15);
    }

    /* Warna default di mode terang (Emerald) */
    .title-dark-fix { color: #059669 !important; }
    .text-muted-fix { color: #6c757d; }
    .bg-dark-input { background-color: #ffffff !important; color: #212529 !important; }

    .btn-amber-accent {
        background-color: #facc15 !important;
        border: none;
        color: #000 !important;
    }
    
    .btn-amber-accent:hover {
        background-color: #eab308 !important;
        transform: translateY(-2px);
    }

    /* --- MODE GELAP (DARK MODE) --- */
    /* Menggunakan selector yang sangat spesifik untuk memaksa warna putih */
    body.dark-mode .title-dark-fix,
    body.dark-mode .title-dark-fix i,
    body.dark-mode h4.title-dark-fix,
    body.dark-mode strong.title-dark-fix { 
        color: #ffffff !important; 
    }
    
    body.dark-mode .custom-card-main {
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
    }

    body.dark-mode .bg-adaptive-card { 
        background-color: #064e3b !important; 
    }

    body.dark-mode .bg-dark-input { 
        background-color: rgba(2, 44, 34, 0.5) !important; 
        color: #ffffff !important; 
        border-color: rgba(16, 185, 129, 0.3) !important;
    }

    body.dark-mode .custom-alert-fix {
        background-color: rgba(255, 255, 255, 0.1) !important;
    }

    body.dark-mode .text-muted-fix, 
    body.dark-mode label.form-label,
    body.dark-mode .input-group-text,
    body.dark-mode .alert small { 
        color: #ffffff !important; 
    }
</style>

<script>
const tglMulai = document.getElementById('tgl_mulai');
const tglSelesai = document.getElementById('tgl_selesai');

tglMulai.addEventListener('change', () => {
    tglSelesai.min = tglMulai.value;
});
</script>

<?php include 'layout/footer.php'; ?>