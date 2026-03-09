<?php
/**
 * ==========================================
 * HALAMAN NOTIFIKASI - UPDATED 2026
 * Fix: Redirection logic FINAL (Laporan Priority + Ketua)
 * ==========================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'auth.php';
require_once 'koneksi.php';

hanya(['pegawai', 'atasan', 'ketua']);

$role    = $_SESSION['role'];
$user_id = (int) $_SESSION['user_id'];

// Logika Update Status (Mark as Read)
$update = mysqli_prepare($koneksi, "UPDATE notifikasi SET status = 'dibaca' WHERE user_id = ? AND status = 'belum_dibaca'");
mysqli_stmt_bind_param($update, "i", $user_id);
mysqli_stmt_execute($update);

include 'layout/header.php';
?>
<style>
    /* 1. Judul Utama "Notifikasi" */
    .statistik-title {
        color: #004d40 !important; /* Hijau Emerald Gelap */
        transition: color 0.3s ease;
    }

    /* 2. Judul di dalam list item (Setuju, Tolak, dll) */
    .notif-item-title {
        color: #004d40 !important;
        transition: color 0.3s ease;
    }

    /* 3. Teks Deskripsi (Pesan Notifikasi) agar lebih kontras di mode terang */
    .text-notif-body {
        color: #333333 !important;
    }

    /* FIX UNTUK MODE GELAP */
    body.dark-mode .statistik-title,
    body.dark-mode .notif-item-title {
        color: #ffffff !important; /* Kembali jadi putih di mode gelap */
    }

    body.dark-mode .text-notif-body {
        color: #e0e0e0 !important; /* Abu-abu terang di mode gelap */
    }

    body.dark-mode .text-muted-fix {
        color: #a0a0a0 !important;
    }
</style>
<main class="main-content-fixed">
    <div class="container-fluid content-inner-wrapper p-3 pt-5 pt-md-5 p-md-4 mt-md-3">
        
        <div class="mb-4">
            <h4 class="fw-bold mb-1 statistik-title">
                <i class="bi bi-bell-fill text-warning me-2"></i>Notifikasi
            </h4>
            <p class="text-muted-fix mb-0 small">
                Informasi terbaru terkait pengajuan & persetujuan
            </p>
        </div>

        <div class="card shadow-sm border-0 overflow-hidden custom-card-notif">
            <div class="card-body p-0">

            <?php
            $stmt = mysqli_prepare($koneksi, "
                SELECT id, judul, pesan, status, created_at 
                FROM notifikasi 
                WHERE user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 50
            ");
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if (mysqli_num_rows($result) === 0) {
                echo '
                <div class="text-center py-5">
                    <i class="bi bi-mailbox2 text-muted-fix opacity-25 d-block mb-2" style="font-size: 4rem;"></i>
                    <h5 class="text-muted-fix fw-normal">Belum ada notifikasi untuk Anda</h5>
                </div>';
            } else {
                echo '<div class="list-group list-group-flush">';

                while ($row = mysqli_fetch_assoc($result)) {
                    $link = '#';
                    $judul = $row['judul'];
                    $pesan = $row['pesan'];
                    $is_new = ($row['status'] === 'belum_dibaca');
                    
                    // ===============================
                    // LOGIKA REDIRECTION (FIX FINAL)
                    // ===============================

                    // 1️⃣ PRIORITAS LAPORAN (HARUS DI ATAS)
                    if (stripos($judul, 'Laporan') !== false) {
                    if ($role === 'pegawai' || $role === 'ketua') {
                        $link = 'laporan_riwayat.php';
                    } else { // atasan
                            $link = 'laporan_persetujuan.php';
                        }
                    }
                    // 2️⃣ LEMBUR / SPKL
                    elseif (stripos($judul, 'Lembur') !== false || stripos($judul, 'SPKL') !== false) {
                            $link = ($role === 'pegawai' || $role === 'ketua') ? 'riwayat.php' : 'persetujuan.php';
                        } 
                    // 3️⃣ CUTI
                    elseif (stripos($judul, 'Cuti') !== false) {
                        if (stripos($judul, 'Pengajuan') !== false || ($role !== 'pegawai' && stripos($pesan, 'menunggu') !== false)) {
                            $link = 'cuti_persetujuan.php';
                        } else {
                            $link = 'riwayat_cuti.php';
                        }
                    }

                    $icon = '<i class="bi bi-info-circle me-2"></i>';
                    if (stripos($judul, 'Setuju') !== false || stripos($judul, 'Berhasil') !== false) {
                        $icon = '<i class="bi bi-check-circle-fill text-success me-2"></i>';
                    } elseif (stripos($judul, 'Tolak') !== false || stripos($judul, 'Revisi') !== false) {
                        $icon = '<i class="bi bi-exclamation-circle-fill text-danger me-2"></i>';
                    }

                    echo '
                    <div class="list-group-item p-4 border-start border-4 '.($is_new ? 'item-unread border-success' : 'border-transparent').' bg-transparent">
                        <div class="row align-items-center">
                            <div class="col-12 col-md-9 mb-3 mb-md-0">
                                <div class="d-flex align-items-center mb-1">
                                    <span class="fw-bold fs-5 notif-item-title me-2">
                                        '.$icon . htmlspecialchars($row['judul']).'
                                    </span>
                                    '.($is_new ? '<span class="badge bg-success rounded-pill" style="font-size:0.65rem;">BARU</span>' : '').'
                                </div>
                                <p class="mb-2 text-notif-body">'.htmlspecialchars($row['pesan']).'</p>
                                <div class="small text-muted-fix d-flex align-items-center">
                                    <i class="bi bi-clock-history me-1"></i>'.date('d M Y • H:i', strtotime($row['created_at'])).'
                                </div>
                            </div>
                            <div class="col-12 col-md-3 text-md-end">
                                <a href="'.$link.'" class="btn btn-premium-action rounded-pill px-4">
                                    Periksa <i class="bi bi-arrow-right-short ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>';
                }
                echo '</div>';
            }
            ?>
            </div>
        </div>

        <div class="mt-4 text-center pb-5">
            <small class="text-muted-fix opacity-75">Notifikasi otomatis dibersihkan oleh sistem setelah 30 hari.</small>
        </div>
    </div>
</main>

<?php include 'layout/footer.php'; ?>