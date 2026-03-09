<?php
include 'auth.php';
include 'koneksi.php';

// ======================
// KHUSUS ADMIN
// ======================
hanya('admin');

// ======================
// VALIDASI PARAMETER
// ======================
if (!isset($_GET['id'])) {
    header("Location: admin_user.php");
    exit;
}

$id = intval($_GET['id']);

// ======================
// CEGAH HAPUS AKUN SENDIRI
// ======================
if ($id === $_SESSION['user_id']) {
    echo "
    <script>
        alert('⛔ Tidak bisa menghapus akun sendiri');
        window.location='admin_user.php';
    </script>";
    exit;
}

// ======================
// CEK DATA ADA
// ======================
$cek = mysqli_query($koneksi, "
    SELECT id FROM users 
    WHERE id = $id
    LIMIT 1
");

if (mysqli_num_rows($cek) === 0) {
    header("Location: admin_user.php");
    exit;
}

// ======================
// EKSEKUSI HAPUS
// ======================
mysqli_query($koneksi, "DELETE FROM users WHERE id = $id");

// ======================
// REDIRECT
// ======================
header("Location: admin_user.php");
exit;
