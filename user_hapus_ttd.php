<?php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

if (isset($_GET['id'])) {
    $id = mysqli_real_escape_string($koneksi, $_GET['id']);

    // 1. Cari nama file lama di database
    $query_cek = mysqli_query($koneksi, "SELECT file_ttd FROM users WHERE id = '$id'");
    $data = mysqli_fetch_assoc($query_cek);

    if ($data && $data['file_ttd']) {
        $path_file = "assets/ttd/" . $data['file_ttd'];

        // 2. Hapus file fisik dari folder assets/ttd/
        if (file_exists($path_file)) {
            unlink($path_file);
        }

        // 3. Kosongkan kolom file_ttd di database
        $update = mysqli_query($koneksi, "UPDATE users SET file_ttd = NULL WHERE id = '$id'");

        if ($update) {
            $_SESSION['success'] = "Tanda tangan berhasil dihapus.";
        } else {
            $_SESSION['error'] = "Gagal memperbarui database.";
        }
    } else {
        $_SESSION['error'] = "Tanda tangan memang sudah kosong.";
    }
}

// Kembali ke halaman manajemen user
header("Location: admin_user.php");
exit;