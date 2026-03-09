<?php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

// Ambil data lengkap termasuk kolom file_ttd
$stmt = mysqli_prepare($koneksi, "SELECT id, nama, username, nip, jabatan, role, file_ttd FROM users ORDER BY id DESC");
mysqli_stmt_execute($stmt);
$data = mysqli_stmt_get_result($stmt);

include 'layout/header.php';
?>

<h4 class="fw-bold mb-3">👤 Manajemen User</h4>

<?php if (!empty($_SESSION['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm">
        <?= $_SESSION['success'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php unset($_SESSION['success']); endif; ?>

<?php if (!empty($_SESSION['error'])): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
        <?= $_SESSION['error'] ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php unset($_SESSION['error']); endif; ?>

<div class="card mb-4 shadow-sm border-0">
    <div class="card-body">
        <h6 class="fw-bold mb-3 text-success">➕ Tambah User Baru</h6>
        <form method="POST" action="user_simpan.php" autocomplete="off">
            <div class="row g-2">
                <div class="col-md-3"><input type="text" name="nama" class="form-control" placeholder="Nama Lengkap" required></div>
                <div class="col-md-2"><input type="text" name="username" class="form-control" placeholder="Username" required></div>
                <div class="col-md-2"><input type="text" name="nip" class="form-control" placeholder="NIP"></div>
                <div class="col-md-2"><input type="text" name="jabatan" class="form-control" placeholder="Jabatan"></div>
                <div class="col-md-2">
                    <select name="role" class="form-select" required>
                        <option value="">Role</option>
                        <option value="pegawai">Pegawai</option>
                        <option value="atasan">Atasan</option>
                        <option value="ketua">Ketua</option> 
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-md-2 mt-2"><input type="password" name="password" class="form-control" placeholder="Password" required></div>
                <div class="col-md-2 mt-2 d-grid"><button class="btn btn-success shadow-sm">Simpan</button></div>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="row mb-3 g-2">
            <div class="col-md-4">
                <input type="text" id="filterCari" class="form-control" placeholder="🔍 Cari nama, username, atau NIP...">
            </div>
            <div class="col-md-3">
                <select id="filterRole" class="form-select">
                    <option value="">🔎 Semua Role</option>
                    <option value="pegawai">Pegawai</option>
                    <option value="atasan">Atasan</option>
                    <option value="ketua">Ketua</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" id="tabelUser">
                <thead class="table-light">
                    <tr>
                        <th width="5%">No</th>
                        <th>Nama & Username</th>
                        <th>NIP & Jabatan</th>
                        <th>Role</th>
                        <th width="30%">Tanda Tangan (TTD)</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php $no = 1; while ($u = mysqli_fetch_assoc($data)): ?>
                    <tr class="user-row" data-role="<?= $u['role'] ?>">
                        <td><?= $no++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($u['nama']) ?></strong><br>
                            <small class="text-muted">@<?= htmlspecialchars($u['username']) ?></small>
                        </td>
                        <td>
                            <?= $u['nip'] ?: '-' ?><br>
                            <small class="text-success fw-bold text-uppercase" style="font-size: 11px;"><?= htmlspecialchars($u['jabatan'] ?: '-') ?></small>
                        </td>
                        <td>
                            <span class="badge bg-warning text-dark px-3"><?= strtoupper($u['role']) ?></span>
                        </td>
                        
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="ttd-box">
                                    <?php if ($u['file_ttd']): ?>
                                        <div class="position-relative d-inline-block">
                                            <img src="assets/ttd/<?= $u['file_ttd'] ?>" style="height: 40px; width: 75px; object-fit: contain;" class="border rounded bg-white p-1 shadow-sm">
                                            <a href="user_hapus_ttd.php?id=<?= $u['id'] ?>" 
                                               class="btn btn-danger position-absolute top-0 start-100 translate-middle rounded-circle d-flex align-items-center justify-content-center shadow-sm" 
                                               style="width: 18px; height: 18px; padding: 0; font-size: 9px; border: 1.5px solid #fff;" 
                                               onclick="return confirm('Hapus tanda tangan ini?')">✕</a>
                                        </div>
                                    <?php else: ?>
                                        <div class="border rounded bg-white text-center d-flex align-items-center justify-content-center shadow-sm" style="height: 40px; width: 75px; border-style: dashed !important; border-color: #dee2e6 !important;">
                                            <small style="font-size: 8px; font-weight: 800; color: #6c757d !important; letter-spacing: 0.5px;">KOSONG</small>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form action="user_upload_ttd.php" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-1">
                                    <input type="hidden" name="id_user" value="<?= $u['id'] ?>">
                                    <input type="file" name="ttd" class="form-control form-control-sm" accept="image/png, image/jpeg" required style="font-size: 10px; width: 130px; height: 31px;">
                                    <button type="submit" class="btn btn-sm btn-success shadow-sm d-flex align-items-center justify-content-center" style="height: 31px; padding: 0 10px;">
                                        <small class="fw-bold" style="font-size: 10px;">UPLOAD</small>
                                    </button>
                                </form>
                            </div>
                        </td>

                        <td class="text-center">
                            <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                <div class="d-inline-flex align-items-center bg-white border shadow-sm rounded-pill overflow-hidden" style="padding: 2px 6px;">
                                    <a href="user_edit.php?id=<?= $u['id'] ?>" class="btn btn-sm text-warning border-0" title="Edit" style="background: transparent; padding: 5px 10px;">
                                        <i class="bi bi-pencil-fill" style="font-size: 14px;"></i>
                                    </a>
                                    
                                    <div style="width: 1px; height: 16px; background-color: #dee2e6; margin: 0 2px;"></div>
                                    
                                    <a href="user_hapus.php?id=<?= $u['id'] ?>" onclick="return confirm('Hapus user?')" class="btn btn-sm text-danger border-0" title="Hapus" style="background: transparent; padding: 5px 10px;">
                                        <i class="bi bi-trash-fill" style="font-size: 14px;"></i>
                                    </a>
                                </div>
                            <?php else: ?>
                                <span class="badge rounded-pill bg-light text-muted fw-normal border px-3 py-2" style="font-size: 11px;">Akun Anda</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const inputCari = document.getElementById('filterCari');
    const inputRole = document.getElementById('filterRole');
    const rows = document.querySelectorAll('.user-row');

    function filterTable() {
        const cari = inputCari.value.toLowerCase();
        const role = inputRole.value.toLowerCase();

        rows.forEach(row => {
            const text = row.innerText.toLowerCase();
            const dataRole = row.getAttribute('data-role').toLowerCase();
            const matchCari = text.includes(cari);
            const matchRole = role === "" || dataRole === role;
            row.style.display = (matchCari && matchRole) ? "" : "none";
        });
    }

    inputCari.addEventListener('keyup', filterTable);
    inputRole.addEventListener('change', filterTable);
});
</script>

<?php include 'layout/footer.php'; ?>