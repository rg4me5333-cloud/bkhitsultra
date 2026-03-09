<?php
include 'auth.php';
include 'koneksi.php';

hanya(['admin', 'pegawai', 'atasan', 'ketua']);

$user_id = (int) $_SESSION['user_id'];
$role    = $_SESSION['role'];

/* ===============================
    DATA USER & STATISTIK
================================ */
$stmt = mysqli_prepare($koneksi, "SELECT nama, foto FROM users WHERE id=? LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

$whereUser = ($role === 'pegawai') ? "WHERE user_id = $user_id" : "";

$totalUser = ($role === 'admin') ? (mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM users"))['total'] ?? 0) : 0;
$totalSPKL = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM pengajuan $whereUser"))['total'] ?? 0;
$totalLaporan = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM laporan_lembur $whereUser"))['total'] ?? 0;
$totalCuti = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) total FROM cuti $whereUser"))['total'] ?? 0;

$queryInfo = mysqli_query($koneksi, "SELECT p.*, u.nama as nama_admin FROM pengumuman p LEFT JOIN users u ON p.admin_id = u.id ORDER BY p.id DESC LIMIT 1");
$info = mysqli_fetch_assoc($queryInfo);

/* ===============================
    LOGIC GRAFIK
================================ */
$bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
$dataSPKL = array_fill(0, 12, 0);
$dataLaporan = array_fill(0, 12, 0);
$dataCuti = array_fill(0, 12, 0);

$resG1 = mysqli_query($koneksi, "SELECT MONTH(tanggal_pengajuan) bln, COUNT(*) total FROM pengajuan $whereUser ".($whereUser?"AND":"WHERE")." YEAR(tanggal_pengajuan)=YEAR(CURDATE()) GROUP BY MONTH(tanggal_pengajuan)");
while($r = mysqli_fetch_assoc($resG1)) { $dataSPKL[(int)$r['bln']-1] = (int)$r['total']; }

$resG2 = mysqli_query($koneksi, "SELECT MONTH(created_at) bln, COUNT(*) total FROM laporan_lembur $whereUser ".($whereUser?"AND":"WHERE")." YEAR(created_at)=YEAR(CURDATE()) GROUP BY MONTH(created_at)");
while($r = mysqli_fetch_assoc($resG2)) { $dataLaporan[(int)$r['bln']-1] = (int)$r['total']; }

$resG3 = mysqli_query($koneksi, "SELECT MONTH(tanggal_pengajuan) bln, COUNT(*) total FROM cuti $whereUser ".($whereUser?"AND":"WHERE")." YEAR(tanggal_pengajuan)=YEAR(CURDATE()) GROUP BY MONTH(tanggal_pengajuan)");
while($r = mysqli_fetch_assoc($resG3)) { $dataCuti[(int)$r['bln']-1] = (int)$r['total']; }

include 'layout/header.php';
?>

<style>
    :root {
        --bg-body: #f0fdf4; 
        --dash-card: #ffffff;
        --text-main: #064e3b; 
        --border-color: #d1fae5;
        --dash-shadow: 0 10px 25px -5px rgba(6, 78, 59, 0.05);
        --brand-lime: #84cc16;
        --brand-yellow: #facc15; 
        --dash-grad: linear-gradient(135deg, #064e3b 0%, #059669 100%);
        --dynamic-accent: #111827;     
        --stat-label-color: #374151;   
        --icon-color: #064e3b; 
        --info-text: #1f2937;
        --title-color: #000000; /* Hitam di mode terang */
    }

    body.dark-mode {
        --bg-body: #022c22; 
        --dash-card: #064e3b; 
        --text-main: #ffffff; 
        --border-color: #065f46;
        --dash-shadow: 0 15px 35px -5px rgba(0, 0, 0, 0.4);
        --brand-yellow: #facc15;       
        --dynamic-accent: #ffffff;     
        --stat-label-color: #a7f3d0;   
        --icon-color: #ffffff; 
        --info-text: #ecfdf5;
        --title-color: var(--brand-yellow); /* Kuning di mode gelap */
    }

    body { 
        background-color: var(--bg-body) !important; 
        color: var(--text-main); 
        transition: all 0.4s ease; 
        font-family: 'Inter', sans-serif;
        overflow-x: hidden;
    }

    .dashboard-wrapper { padding: 10px 15px; margin-top: 60px; }

    .welcome-banner {
        background: var(--dash-grad);
        color: white;
        padding: 30px;
        border-radius: 24px;
        margin-bottom: 25px;
        box-shadow: 0 20px 40px -10px rgba(0, 0, 0, 0.2);
        border: none;
    }

    #liveClock {
        font-size: 3rem; 
        font-weight: 800;
        letter-spacing: -1px;
        line-height: 1;
        text-shadow: 0 4px 12px rgba(0,0,0,0.2);
    }

    .stat-card, .content-card {
        background: var(--dash-card);
        border: 1px solid var(--border-color);
        border-radius: 24px;
        padding: 25px;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        box-shadow: var(--dash-shadow);
        height: 100%;
        text-align: center;
    }

    .icon-box {
        width: 45px; height: 45px; border-radius: 12px;
        display: flex; align-items: center; justify-content: center;
        font-size: 20px; margin: 0 auto 12px auto;
        background: rgba(132, 204, 22, 0.2); 
        color: var(--icon-color);
    }

    .stat-value { 
        font-size: 24px; font-weight: 800; 
        color: var(--dynamic-accent); 
        line-height: 1.2;
    }
    
    .stat-label { 
        font-size: 10px; font-weight: 700; 
        color: var(--stat-label-color); 
        text-transform: uppercase; letter-spacing: 0.5px; 
    }

    @media (max-width: 768px) {
        .dashboard-wrapper { padding: 5px 5px; }
        .welcome-banner { padding: 20px; text-align: center; flex-direction: column !important; }
        #liveClock { font-size: 2.2rem; margin-top: 10px; }
        
        .col-custom-mobile {
            flex: 0 0 33.333333%;
            max-width: 33.333333%;
            padding-left: 5px;
            padding-right: 5px;
        }

        .stat-card { padding: 15px 5px; border-radius: 16px; }
        .icon-box { width: 35px; height: 35px; font-size: 16px; margin-bottom: 8px; }
        .stat-value { font-size: 18px; }
        .stat-label { font-size: 8px; letter-spacing: 0; }
        .content-card { padding: 20px; border-radius: 20px; text-align: left; }
    }

    .card-title-custom { 
        font-size: 1.1rem; font-weight: 800; 
        color: var(--title-color) !important;
        margin-bottom: 1.5rem; display: flex; align-items: center; 
    }

    .info-alert {
        background: rgba(250, 204, 21, 0.1);
        border-left: 5px solid var(--brand-yellow);
        border-radius: 18px; padding: 15px;
        text-align: left;
    }

    .info-alert p { color: var(--info-text) !important; font-size: 0.85rem; line-height: 1.5; }
</style>

<div class="dashboard-wrapper">
    <div class="welcome-banner d-flex justify-content-between align-items-center">
        <div>
            <h1 class="fw-bold mb-1" style="font-size: 1.8rem; letter-spacing: -1px;">
                Selamat Datang, <?= explode(' ', htmlspecialchars($user['nama']))[0] ?>
            </h1>
            <p class="mb-0 opacity-90 small text-white">
                Wujudkan integritas & kinerja unggul di BKHIT Sulawesi Tenggara hari ini
            </p>
        </div>
        <div class="text-md-end mt-3 mt-md-0">
            <div id="liveClock" class="text-white">00:00:00</div>
            <div class="fw-bold small" style="color: var(--brand-lime)"><?= date('d M Y') ?></div>
        </div>
    </div>

    <div class="row g-2 g-md-3 mb-4 justify-content-center">
        <div class="<?php echo ($role === 'admin') ? 'col-3 col-md-3' : 'col-custom-mobile col-md-4'; ?>">
            <div class="stat-card">
                <div class="icon-box"><i class="bi bi-lightning-fill"></i></div>
                <div class="stat-value"><?= $totalSPKL ?></div>
                <div class="stat-label">SPKL</div>
            </div>
        </div>

        <div class="<?php echo ($role === 'admin') ? 'col-3 col-md-3' : 'col-custom-mobile col-md-4'; ?>">
            <div class="stat-card">
                <div class="icon-box"><i class="bi bi-file-earmark-check-fill"></i></div>
                <div class="stat-value"><?= $totalLaporan ?></div>
                <div class="stat-label">Laporan</div>
            </div>
        </div>

        <div class="<?php echo ($role === 'admin') ? 'col-3 col-md-3' : 'col-custom-mobile col-md-4'; ?>">
            <div class="stat-card">
                <div class="icon-box"><i class="bi bi-calendar-event-fill"></i></div>
                <div class="stat-value"><?= $totalCuti ?></div>
                <div class="stat-label">Cuti</div>
            </div>
        </div>

        <?php if ($role === 'admin'): ?>
        <div class="col-3 col-md-3">
            <div class="stat-card">
                <div class="icon-box"><i class="bi bi-people-fill"></i></div>
                <div class="stat-value"><?= $totalUser ?></div>
                <div class="stat-label">Staff</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-4">
            <div class="content-card">
                <h5 class="card-title-custom"><i class="bi bi-megaphone-fill me-2"></i> Info Terbaru</h5>
                <?php if ($info): ?>
                    <div class="info-alert">
                        <h6 class="fw-bold mb-2" style="color: var(--brand-yellow); font-size: 0.9rem;"><?= htmlspecialchars($info['judul']) ?></h6>
                        <p class="mb-0"><?= nl2br(htmlspecialchars(substr($info['isi_pengumuman'], 0, 100))) ?>...</p>
                    </div>
                <?php else: ?>
                    <div class="text-center py-4 opacity-50 small">
                        <i class="bi bi-chat-dots fs-2"></i>
                        <p class="mt-2">Tidak ada info.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <div class="content-card">
                <h5 class="card-title-custom"><i class="bi bi-bar-chart-line-fill me-2"></i> Tren <?= date('Y') ?></h5>
                <div style="height: 250px;"><canvas id="grafikUtama"></canvas></div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    function updateClock() {
        const el = document.getElementById('liveClock');
        if(el) {
            const now = new Date();
            el.textContent = now.getHours().toString().padStart(2, '0') + ':' + 
                             now.getMinutes().toString().padStart(2, '0') + ':' + 
                             now.getSeconds().toString().padStart(2, '0');
        }
    }
    setInterval(updateClock, 1000);
    updateClock();

    initChart();
    const observer = new MutationObserver(() => initChart());
    observer.observe(document.body, { attributes: true, attributeFilter: ['class'] });
});

function initChart() {
    const ctx = document.getElementById('grafikUtama');
    if(!ctx) return;
    const chartCtx = ctx.getContext('2d');
    const isDark = document.body.classList.contains('dark-mode');
    
    const colorLabel = isDark ? '#a7f3d0' : '#064e3b'; 
    const gridColor = isDark ? 'rgba(255, 255, 255, 0.05)' : 'rgba(0, 0, 0, 0.03)';

    // Gradient tanpa mengubah warna dasar
    const g1 = chartCtx.createLinearGradient(0, 0, 0, 300);
    g1.addColorStop(0, '#0d9488'); g1.addColorStop(1, '#064e3b');

    const g2 = chartCtx.createLinearGradient(0, 0, 0, 300);
    g2.addColorStop(0, '#84cc16'); g2.addColorStop(1, '#4d7c0f');

    const g3 = chartCtx.createLinearGradient(0, 0, 0, 300);
    g3.addColorStop(0, '#facc15'); g3.addColorStop(1, '#a16207');

    if (window.myChart) window.myChart.destroy();
    window.myChart = new Chart(chartCtx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($bulan) ?>,
            datasets: [
                { label: 'SPKL', data: <?= json_encode($dataSPKL) ?>, backgroundColor: g1, borderRadius: 6 },
                { label: 'Laporan', data: <?= json_encode($dataLaporan) ?>, backgroundColor: g2, borderRadius: 6 },
                { label: 'Cuti', data: <?= json_encode($dataCuti) ?>, backgroundColor: g3, borderRadius: 6 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { 
                legend: { 
                    align: 'end',
                    labels: { color: colorLabel, usePointStyle: true, font: { size: 11, weight: '600' } } 
                },
                tooltip: {
                    backgroundColor: isDark ? '#064e3b' : '#ffffff',
                    titleColor: isDark ? '#ffffff' : '#000000',
                    bodyColor: isDark ? '#ecfdf5' : '#4b5563',
                    borderColor: isDark ? '#065f46' : '#d1fae5',
                    borderWidth: 1,
                    displayColors: true,
                    usePointStyle: true
                }
            },
            scales: {
                y: { ticks: { color: colorLabel, font: { size: 10 } }, grid: { color: gridColor } },
                x: { ticks: { color: colorLabel, font: { size: 10 } }, grid: { display: false } }
            }
        }
    });
}
</script>

<?php include 'layout/footer.php'; ?>