<?php
include 'auth.php';
include 'koneksi.php';

$user_id = (int) ($_SESSION['user_id'] ?? 0);
$error = $success = "";

/* ===============================
   AMBIL DATA USER
================================ */
$stmt = mysqli_prepare(
    $koneksi,
    "SELECT nama, foto, password FROM users WHERE id=? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);

if (!$res || mysqli_num_rows($res) === 0) {
    die("User tidak ditemukan");
}

$user = mysqli_fetch_assoc($res);

/* ===============================
   FOTO AMAN (ANTI ERROR)
================================ */
$imgDir = 'assets/img/profile/';
$fotoDB = $user['foto'] ?? '';
$foto   = 'default.png';

if ($fotoDB && file_exists($imgDir . $fotoDB)) {
    $foto = $fotoDB;
}

$_SESSION['nama'] = $user['nama'];
$_SESSION['foto'] = $foto;

/* ===============================
   UPDATE FOTO (FIX TOTAL)
================================ */
if (isset($_POST['update_foto'])) {

    if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
        $error = "Pilih foto terlebih dahulu";
    } else {

        $file = $_FILES['foto'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
            $error = "Format foto harus JPG / PNG";
        }
        elseif ($file['size'] > 2 * 1024 * 1024) {
            $error = "Ukuran maksimal 2MB";
        }
        elseif (!getimagesize($file['tmp_name'])) {
            $error = "File bukan gambar valid";
        }
        else {

            if (!is_dir($imgDir)) {
                mkdir($imgDir, 0777, true);
            }

            $newName = 'user_' . $user_id . '_' . time() . '.' . $ext;
            $target  = $imgDir . $newName;

            if (move_uploaded_file($file['tmp_name'], $target)) {

                // Hapus foto lama
                if ($fotoDB && $fotoDB !== 'default.png' && file_exists($imgDir . $fotoDB)) {
                    unlink($imgDir . $fotoDB);
                }

                $up = mysqli_prepare(
                    $koneksi,
                    "UPDATE users SET foto=? WHERE id=?"
                );
                mysqli_stmt_bind_param($up, "si", $newName, $user_id);
                mysqli_stmt_execute($up);

                $_SESSION['foto'] = $newName;
                $foto = $newName;

                $success = "Foto profil berhasil diperbarui";
            } else {
                $error = "Upload foto gagal (cek permission folder)";
            }
        }
    }
}

/* ===============================
   UPDATE PASSWORD
================================ */
if (isset($_POST['update_password'])) {

    $lama  = $_POST['password_lama'] ?? '';
    $baru  = $_POST['password_baru'] ?? '';
    $ulang = $_POST['password_ulang'] ?? '';

    if ($lama === '' || $baru === '' || $ulang === '') {
        $error = "Semua field password wajib diisi";
    }
    elseif (strlen($baru) < 6) {
        $error = "Password minimal 6 karakter";
    }
    elseif ($baru !== $ulang) {
        $error = "Konfirmasi password tidak sama";
    }
    elseif (!password_verify($lama, $user['password'])) {
        $error = "Password lama salah";
    }
    else {

        $hash = password_hash($baru, PASSWORD_DEFAULT);

        $up = mysqli_prepare(
            $koneksi,
            "UPDATE users SET password=? WHERE id=?"
        );
        mysqli_stmt_bind_param($up, "si", $hash, $user_id);
        mysqli_stmt_execute($up);

        $success = "Password berhasil diubah";
    }
}

include 'layout/header.php';
?>

<h4 class="fw-bold mb-3">👤 Profil Saya</h4>

<?php if ($error): ?>
<div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<?php if ($success): ?>
<div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>

<div class="row g-3">

    <!-- FOTO PROFIL -->
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-body">

                <img src="assets/img/profile/<?= htmlspecialchars($foto) ?>"
                     class="rounded-circle mb-3"
                     width="120" height="120"
                     style="object-fit:cover">

                <form method="post" enctype="multipart/form-data">
                    <input type="file" name="foto"
                           class="form-control mb-2"
                           accept="image/png,image/jpeg" required>

                    <button name="update_foto" class="btn btn-primary w-100">
                        Upload Foto
                    </button>
                </form>

            </div>
        </div>
    </div>

    <!-- PASSWORD -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-body">

                <h6 class="fw-bold mb-3">🔐 Ubah Password</h6>

                <form method="post">
                    <input type="password" name="password_lama"
                           class="form-control mb-2"
                           placeholder="Password Lama" required>

                    <input type="password" name="password_baru"
                           class="form-control mb-2"
                           placeholder="Password Baru" required>

                    <input type="password" name="password_ulang"
                           class="form-control mb-3"
                           placeholder="Ulangi Password" required>

                    <button name="update_password" class="btn btn-warning">
                        Simpan Password
                    </button>
                </form>

            </div>
        </div>
    </div>

</div>

<?php include 'layout/footer.php'; ?>
