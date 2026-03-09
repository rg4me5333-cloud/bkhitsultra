<?php
include 'auth.php';
include 'koneksi.php';

// HANYA ADMIN
hanya('admin');

// VALIDASI ID
if (!isset($_GET['id'])) {
    header("Location: admin_user.php");
    exit;
}

$user_id = intval($_GET['id']);

// CEGAH RESET DIRI SENDIRI
if ($user_id == $_SESSION['user_id']) {
    header("Location: admin_user.php");
    exit;
}

// PASSWORD DEFAULT
$password_default = "123456";
$password_hash = password_hash($password_default, PASSWORD_DEFAULT);

// UPDATE PASSWORD
$query = mysqli_query($koneksi, "
    UPDATE users 
    SET password='$password_hash'
    WHERE id='$user_id'
");

if ($query) {
    $_SESSION['success'] = "Password berhasil direset ke: 123456";
} else {
    $_SESSION['error'] = "Gagal reset password";
}

header("Location: admin_user.php");
exit;
