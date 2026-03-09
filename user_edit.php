<?php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

$id = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$user = mysqli_stmt_get_result($stmt)->fetch_assoc();

if (!$user) {
    $_SESSION['error'] = "User tidak ditemukan";
    header("Location: admin_user.php");
    exit;
}

include 'layout/header.php';
?>

<h4 class="fw-bold mb-3">✏️ Edit User: <?= htmlspecialchars($user['nama']) ?></h4>

<div class="card shadow-sm border-0 col-md-8">
    <div class="card-body">
        <form method="POST" action="user_update.php">
            <input type="hidden" name="id" value="<?= $user['id'] ?>">

            <div class="mb-3">
                <label class="form-label fw-bold">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($user['nama']) ?>" required>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Username</label>
                    <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">NIP</label>
                    <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($user['nip']) ?>">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Jabatan</label>
                    <input type="text" name="jabatan" class="form-control" value="<?= htmlspecialchars($user['jabatan']) ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label fw-bold">Role</label>
                    <select name="role" class="form-select" required>
                        <?php $roles = ['pegawai', 'atasan', 'ketua', 'admin']; 
                        foreach($roles as $r): ?>
                            <option value="<?= $r ?>" <?= $user['role'] == $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="mb-3 p-3 bg-light rounded">
                <label class="form-label fw-bold">Ganti Password</label>
                <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin diubah">
            </div>

            <div class="pt-2">
                <button class="btn btn-primary px-4">💾 Update Data</button>
                <a href="admin_user.php" class="btn btn-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>

<?php include 'layout/footer.php'; ?>