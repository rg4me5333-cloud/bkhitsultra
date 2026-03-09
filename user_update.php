<?php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id       = (int)$_POST['id'];
    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $nip      = trim($_POST['nip']);
    $jabatan  = trim($_POST['jabatan']);
    $role     = $_POST['role'];
    $password = $_POST['password'];

    if ($password !== '') {
        // Update dengan password baru
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET nama=?, username=?, nip=?, jabatan=?, role=?, password=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssssi", $nama, $username, $nip, $jabatan, $role, $hash, $id);
    } else {
        // Update tanpa mengganti password
        $stmt = mysqli_prepare($koneksi, "UPDATE users SET nama=?, username=?, nip=?, jabatan=?, role=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "sssssi", $nama, $username, $nip, $jabatan, $role, $id);
    }

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "✅ Data user berhasil diperbarui";
    } else {
        $_SESSION['error'] = "❌ Gagal memperbarui user";
    }

    header("Location: admin_user.php");
    exit;
}