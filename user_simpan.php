<?php
include 'auth.php';
include 'koneksi.php';

hanya('admin');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama     = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $nip      = trim($_POST['nip']);
    $jabatan  = trim($_POST['jabatan']);
    $role     = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Cek Username Duplikat
    $cek = mysqli_prepare($koneksi, "SELECT id FROM users WHERE username = ? LIMIT 1");
    mysqli_stmt_bind_param($cek, "s", $username);
    mysqli_stmt_execute($cek);
    if (mysqli_stmt_get_result($cek)->num_rows > 0) {
        $_SESSION['error'] = "❌ Username sudah digunakan!";
        header("Location: admin_user.php");
        exit;
    }

    // Simpan data
    $sql  = "INSERT INTO users (nama, username, nip, jabatan, role, password) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($koneksi, $sql);
    mysqli_stmt_bind_param($stmt, "ssssss", $nama, $username, $nip, $jabatan, $role, $password);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['success'] = "✅ User berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "❌ Gagal menyimpan data.";
    }
    header("Location: admin_user.php");
    exit;
}