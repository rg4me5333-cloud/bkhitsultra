<?php
include 'auth.php';
include 'koneksi.php';

// Proteksi tingkat tinggi: Hanya user dengan role 'admin' yang bisa menjalankan file ini
hanya('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitasi input untuk mencegah SQL Injection
    $judul = mysqli_real_escape_string($koneksi, $_POST['judul']);
    $kategori = mysqli_real_escape_string($koneksi, $_POST['kategori']);
    $isi_pengumuman = mysqli_real_escape_string($koneksi, $_POST['isi_pengumuman']);
    $admin_id = $_SESSION['user_id'];

    // Cek apakah sudah ada baris di tabel pengumuman
    $cek = mysqli_query($koneksi, "SELECT id FROM pengumuman LIMIT 1");
    
    if (mysqli_fetch_assoc($cek)) {
        // Jika sudah ada, update baris yang ada
        $query = "UPDATE pengumuman SET 
                  judul = '$judul', 
                  kategori = '$kategori', 
                  isi_pengumuman = '$isi_pengumuman', 
                  admin_id = '$admin_id', 
                  updated_at = NOW()";
    } else {
        // Jika belum ada data sama sekali, insert baru
        $query = "INSERT INTO pengumuman (judul, kategori, isi_pengumuman, admin_id) 
                  VALUES ('$judul', '$kategori', '$isi_pengumuman', '$admin_id')";
    }

    if (mysqli_query($koneksi, $query)) {
        $_SESSION['swal_success'] = "Pengumuman berhasil diperbarui!";
    } else {
        $_SESSION['swal_error'] = "Gagal memperbarui database: " . mysqli_error($koneksi);
    }
}

// Kembali ke dashboard
header("Location: dashboard.php");
exit;