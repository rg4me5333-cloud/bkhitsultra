<?php
/**
 * ==========================================
 * KONFIGURASI DATABASE - HOSTINGER
 * Sistem Pengajuan Kerja
 * ==========================================
 */

// Set Timezone PHP ke WITA (Kendari/Makassar)
date_default_timezone_set('Asia/Makassar');

// Hostinger biasanya menggunakan 'localhost'
$db_host = "localhost"; 

// Ganti dengan Username MySQL yang Anda buat di Hostinger (Contoh: u1234567_userkerja)
$db_user = "kerja_app"; 

// Ganti dengan Password MySQL yang Anda buat di Hostinger
$db_pass = ""; 

// Ganti dengan Nama Database yang Anda buat di Hostinger (Contoh: u1234567_kerja_app)
$db_name = ""; 

$koneksi = mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$koneksi) {
    // Di produksi, sebaiknya pesan error tidak terlalu detail untuk keamanan
    die("<h3 style='color:red'>Koneksi database gagal</h3>");
}

// Set Timezone Database ke +08:00 (WITA)
mysqli_query($koneksi, "SET time_zone = '+08:00'");

mysqli_set_charset($koneksi, "utf8");