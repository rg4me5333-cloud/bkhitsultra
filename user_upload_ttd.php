<?php
// user_upload_ttd.php
include 'auth.php';
include 'koneksi.php';
hanya('admin');

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['ttd'])) {
    $id_user = $_POST['id_user'];
    $file = $_FILES['ttd'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Validasi Format
    if (!in_array($ext, ['png', 'jpg', 'jpeg'])) {
        $_SESSION['error'] = "Format harus PNG atau JPG!";
        header("Location: admin_user.php"); exit;
    }

    // Buat Folder jika belum ada
    if (!is_dir('assets/ttd')) mkdir('assets/ttd', 0777, true);

    // Nama file unik
    $nama_file = "ttd_" . $id_user . "_" . time() . "." . $ext;
    
    if (move_uploaded_file($file['tmp_name'], 'assets/ttd/' . $nama_file)) {
        // Hapus file lama jika ada
        $old = mysqli_query($koneksi, "SELECT file_ttd FROM users WHERE id = '$id_user'");
        $old_data = mysqli_fetch_assoc($old);
        if ($old_data['file_ttd'] && file_exists('assets/ttd/' . $old_data['file_ttd'])) {
            unlink('assets/ttd/' . $old_data['file_ttd']);
        }

        // Update DB
        mysqli_query($koneksi, "UPDATE users SET file_ttd = '$nama_file' WHERE id = '$id_user'");
        $_SESSION['success'] = "Tanda tangan berhasil diupload!";
    } else {
        $_SESSION['error'] = "Gagal mengupload file.";
    }
}
header("Location: admin_user.php");