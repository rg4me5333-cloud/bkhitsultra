<?php
/**
 * ==================================================
 * HALAMAN PENGAJUAN SPKL
 * ROLE : PEGAWAI (SIMPLE VIEW - AUTO DATE)
 * ==================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
require_once 'koneksi.php';

hanya(['pegawai','ketua']);

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$error   = "";

/* ================= CSRF ================= */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/* ==================================================
   PROSES SIMPAN
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Token tidak valid.';
    }

    $tanggal_pengajuan = date('Y-m-d'); 
    $pegawai           = $_POST['pegawai'] ?? [];

    if (empty($pegawai['nama'])) {
        $error = 'Data pengajuan belum lengkap.';
    }

    if (!$error) {
        mysqli_begin_transaction($koneksi);
        try {
            $stmt = mysqli_prepare($koneksi, "INSERT INTO pengajuan (user_id, tanggal_pengajuan, status) VALUES (?, ?, 'pending')");
            mysqli_stmt_bind_param($stmt, "is", $user_id, $tanggal_pengajuan);
            mysqli_stmt_execute($stmt);
            $pengajuan_id = mysqli_insert_id($koneksi);
            mysqli_stmt_close($stmt);

            $stmt_detail = mysqli_prepare($koneksi, "INSERT INTO pengajuan_detail (pengajuan_id, nama, nip, jabatan, gol, tgl_mulai, tgl_selesai, jenis_pekerjaan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            foreach ($pegawai['nama'] as $i => $nama) {
                if (trim($nama) === '') continue;
                $nama_p      = trim($nama);
                $nip         = trim($pegawai['nip'][$i] ?? '');
                $jab         = trim($pegawai['jabatan'][$i] ?? '');
                $gol         = trim($pegawai['gol'][$i] ?? '');
                $tgl_mulai   = trim($pegawai['tgl_mulai'][$i] ?? '');
                $tgl_selesai = trim($pegawai['tgl_selesai'][$i] ?? '');
                $jenis       = trim($pegawai['jenis_pekerjaan'][$i] ?? '');

                mysqli_stmt_bind_param($stmt_detail, "isssssss", $pengajuan_id, $nama_p, $nip, $jab, $gol, $tgl_mulai, $tgl_selesai, $jenis);
                mysqli_stmt_execute($stmt_detail);
            }
            mysqli_stmt_close($stmt_detail);

            $res_atasan = mysqli_query($koneksi, "SELECT id FROM users WHERE role = 'atasan'");
            $nama_pengaju = $_SESSION['nama'] ?? 'Seorang Pegawai';
            $judul_notif = "Pengajuan Lembur Baru";
            $pesan_notif = "$nama_pengaju mengirim pengajuan SPKL baru.";
            
            $stmt_notif = mysqli_prepare($koneksi, "INSERT INTO notifikasi (user_id, judul, pesan, status, created_at) VALUES (?, ?, ?, 'belum_dibaca', NOW())");
            while ($row_atasan = mysqli_fetch_assoc($res_atasan)) {
                $id_atasan = $row_atasan['id'];
                mysqli_stmt_bind_param($stmt_notif, "iss", $id_atasan, $judul_notif, $pesan_notif);
                mysqli_stmt_execute($stmt_notif);
            }
            mysqli_stmt_close($stmt_notif);

            mysqli_commit($koneksi);
            header("Location: riwayat.php?msg=berhasil");
            exit;
        } catch (Exception $e) {
            mysqli_rollback($koneksi);
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}

include 'layout/header.php';
?>

<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper px-0 px-md-4 pt-5 pt-md-5 mt-md-3">
        
        <div class="mb-4 d-flex align-items-center justify-content-between px-3 px-md-0">
            <div class="d-flex align-items-center">
                <div class="p-3 bg-emerald-soft rounded-4 me-3 d-none d-md-block" style="background: rgba(16, 185, 129, 0.1);">
                    <i class="bi bi-file-earmark-plus-fill fs-2 text-success"></i>
                </div>
                <div>
                    <h4 class="fw-bold mb-1 title-dark-fix text-success">Pengajuan SPKL</h4>
                    <p class="text-muted-fix mb-0 small">Sistem Pencatatan Lembur Pegawai</p>
                </div>
            </div>
            <a href="riwayat.php" class="btn btn-outline-secondary rounded-pill px-3 fw-bold btn-sm">
                <i class="bi bi-arrow-left me-1"></i> Batal
            </a>
        </div>

        <?php if ($error): ?>
        <div class="mx-3 alert alert-danger border-0 shadow-sm mb-4 rounded-4">
            <i class="bi bi-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <div class="card shadow-sm border-0 custom-card-main">
            <div class="card-header py-3 border-0 bg-success bg-opacity-10 d-flex justify-content-between align-items-center px-3">
                <h6 class="mb-0 text-success fw-bold title-dark-fix">
                    <i class="bi bi-people-fill me-2"></i>Daftar Pegawai
                </h6>
                <button type="button" class="btn btn-sm btn-kuning rounded-pill px-3 fw-bold d-none d-md-block" onclick="tambahPegawai()">
                    <i class="bi bi-person-plus-fill me-1"></i> Tambah Pegawai
                </button>
            </div>
            
            <div class="card-body p-2 p-md-4 bg-adaptive-card">
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

                    <div class="table-responsive border-0">
                        <table class="table align-middle mb-0">
                            <thead class="bg-success bg-opacity-10 d-none d-md-table-header-group">
                                <tr class="text-success small fw-bold text-center">
                                    <th width="50" class="py-3">No</th>
                                    <th>Nama / NIP</th>
                                    <th>Jabatan / Gol</th>
                                    <th>Jenis Pekerjaan</th>
                                    <th width="240">Waktu Lembur</th>
                                    <th width="50">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pegawai-wrapper">
                                <tr class="bg-adaptive-row">
                                    <td class="text-center no-pegawai fw-bold text-muted-fix d-none d-md-table-cell">1</td>
                                    <td data-label="Nama / NIP">
                                        <input name="pegawai[nama][]" class="form-control bg-dark-input form-control-sm mb-1 fw-bold rounded-3" placeholder="Nama Lengkap" required>
                                        <input name="pegawai[nip][]" class="form-control bg-dark-input form-control-sm rounded-3 border-opacity-25" placeholder="NIP">
                                    </td>
                                    <td data-label="Jabatan / Gol">
                                        <input name="pegawai[jabatan][]" class="form-control bg-dark-input form-control-sm mb-1 rounded-3" placeholder="Jabatan">
                                        <input name="pegawai[gol][]" class="form-control bg-dark-input form-control-sm rounded-3 border-opacity-25" placeholder="Golongan">
                                    </td>
                                    <td data-label="Jenis Pekerjaan">
                                        <textarea name="pegawai[jenis_pekerjaan][]" class="form-control bg-dark-input form-control-sm rounded-3" placeholder="Deskripsi pekerjaan..." style="height: 70px;" required></textarea>
                                    </td>
                                    <td data-label="Waktu Lembur">
                                        <div class="input-group input-group-sm mb-1">
                                            <span class="input-group-text bg-success bg-opacity-10 text-success border-secondary border-opacity-10 fw-bold" style="min-width: 55px; font-size: 10px;">MULAI</span>
                                            <input type="datetime-local" name="pegawai[tgl_mulai][]" class="form-control bg-dark-input" required>
                                        </div>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text bg-success bg-opacity-10 text-success border-secondary border-opacity-10 fw-bold" style="min-width: 55px; font-size: 10px;">AKHIR</span>
                                            <input type="datetime-local" name="pegawai[tgl_selesai][]" class="form-control bg-dark-input" required>
                                        </div>
                                    </td>
                                    <td class="text-center" data-label="Aksi">
                                        <button type="button" class="btn btn-sm btn-outline-danger border-0 w-100 mt-2 mt-md-0" onclick="hapusPegawai(this)">
                                            <i class="bi bi-trash-fill me-1"></i><span class="d-md-none">Hapus Baris</span>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-md-none mt-3 px-2">
                        <button type="button" class="btn btn-kuning w-100 rounded-pill fw-bold" onclick="tambahPegawai()">
                            <i class="bi bi-person-plus-fill me-1"></i> Tambah Pegawai
                        </button>
                    </div>

                    <div class="mt-4 p-3 bg-success bg-opacity-10 rounded-4 d-flex justify-content-between align-items-center flex-wrap gap-3 mx-2">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-shield-check-fill text-success fs-4 me-2"></i>
                            <span class="text-muted-fix small fw-bold">Pastikan data sudah benar.</span>
                        </div>
                        <button type="submit" class="btn btn-kuning px-4 w-100 w-md-auto fw-bold rounded-pill shadow-sm">
                            <i class="bi bi-send-fill me-1"></i> SIMPAN PENGAJUAN
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<style>
    /* Desktop default */
    .custom-card-main { border-radius: 24px !important; overflow: hidden; border: none; }
    
    .btn-kuning {
        background-color: #facc15 !important;
        color: #000 !important;
        border: none;
    }
    .btn-kuning:hover { background-color: #eab308 !important; }

    /* --- DARK MODE CONFIGURATION --- */
    body.dark-mode .bg-adaptive-card { background-color: #064e3b !important; }
    
    /* Judul Pengajuan SPKL jadi Putih */
    body.dark-mode .title-dark-fix { color: #ffffff !important; }
    
    /* PERBAIKAN: Ikon (bi-file-earmark-plus-fill) & Sub-teks (Sistem Pencatatan...) jadi Putih */
    body.dark-mode .bg-emerald-soft i,
    body.dark-mode .text-muted-fix { 
        color: #ffffff !important; 
    }

    body.dark-mode .bg-dark-input { background-color: rgba(2, 44, 34, 0.5) !important; color: white !important; }
    
    /* Label Tabel di Mode Gelap */
    body.dark-mode .table thead tr th {
        color: #ffffff !important;
    }

    /* Badge MULAI/AKHIR di dalam input group */
    body.dark-mode .input-group-text {
        background-color: rgba(16, 185, 129, 0.2) !important;
        color: #ffffff !important;
        border-color: rgba(255, 255, 255, 0.1) !important;
    }
    
    /* --- MOBILE OPTIMIZATION --- */
    @media (max-width: 768px) {
        .custom-card-main { border-radius: 0 !important; }
        .table thead { display: none; }
        
        .table tr { 
            display: block; 
            margin-bottom: 1.2rem; 
            border: 1px solid rgba(16, 185, 129, 0.15); 
            border-radius: 15px; 
            padding: 12px; 
            background: rgba(16, 185, 129, 0.03);
            margin-left: 5px;
            margin-right: 5px;
        }

        body.dark-mode .table tr {
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.1);
        }

        .table td { 
            display: block; 
            text-align: left; 
            border: none !important; 
            padding: 8px 0 !important; 
        }

        .table td::before { 
            content: attr(data-label); 
            display: block;
            font-weight: 800; 
            color: #10b981; 
            font-size: 10px; 
            text-transform: uppercase;
            margin-bottom: 4px;
        }

        /* Warna label di mobile saat dark mode agar lebih kontras */
        body.dark-mode .table td::before {
            color: #34d399;
        }

        .no-pegawai { display: none; }
    }
</style>
<script>
let no = 1;
function tambahPegawai(){
    no++;
    const wrapper = document.getElementById('pegawai-wrapper');
    const newRow = `
    <tr class="bg-adaptive-row">
        <td class="text-center no-pegawai fw-bold text-muted-fix" data-label="No">${no}</td>
        <td data-label="Nama / NIP">
            <input name="pegawai[nama][]" class="form-control bg-dark-input form-control-sm mb-1 fw-bold rounded-3" placeholder="Nama Lengkap" required>
            <input name="pegawai[nip][]" class="form-control bg-dark-input form-control-sm rounded-3 border-opacity-25" placeholder="NIP">
        </td>
        <td data-label="Jabatan / Gol">
            <input name="pegawai[jabatan][]" class="form-control bg-dark-input form-control-sm mb-1 rounded-3" placeholder="Jabatan">
            <input name="pegawai[gol][]" class="form-control bg-dark-input form-control-sm rounded-3 border-opacity-25" placeholder="Golongan">
        </td>
        <td data-label="Jenis Pekerjaan">
            <textarea name="pegawai[jenis_pekerjaan][]" class="form-control bg-dark-input form-control-sm rounded-3" placeholder="Deskripsi pekerjaan..." style="height: 70px;" required></textarea>
        </td>
        <td data-label="Waktu Lembur">
            <div class="input-group input-group-sm mb-1">
                <span class="input-group-text bg-success bg-opacity-10 text-success border-secondary border-opacity-10 fw-bold" style="min-width: 55px; font-size: 10px;">MULAI</span>
                <input type="datetime-local" name="pegawai[tgl_mulai][]" class="form-control bg-dark-input" required>
            </div>
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-success bg-opacity-10 text-success border-secondary border-opacity-10 fw-bold" style="min-width: 55px; font-size: 10px;">AKHIR</span>
                <input type="datetime-local" name="pegawai[tgl_selesai][]" class="form-control bg-dark-input" required>
            </div>
        </td>
        <td class="text-center" data-label="Aksi">
            <button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="hapusPegawai(this)"><i class="bi bi-trash-fill"></i></button>
        </td>
    </tr>`;
    wrapper.insertAdjacentHTML('beforeend', newRow);
}

function hapusPegawai(btn){
    if(document.querySelectorAll('#pegawai-wrapper tr').length > 1) {
        btn.closest('tr').remove();
        document.querySelectorAll('.no-pegawai').forEach((el, i) => el.textContent = i + 1);
        no = document.querySelectorAll('.no-pegawai').length;
    }
}
</script>

<?php include 'layout/footer.php'; ?>