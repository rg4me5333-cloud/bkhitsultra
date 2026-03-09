<?php
// generate_cuti_pdf.php
require_once 'auth.php';
require_once 'ajax/generate_cuti.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    // Generate file baru setiap kali klik untuk memastikan data TTD paling update
    $filename = generateCutiPDF($id);
    
    if ($filename) {
        // Redirect ke file fisik PDF-nya
        header("Location: uploads/cuti/" . $filename);
        exit;
    } else {
        echo "Gagal membuat dokumen PDF.";
    }
} else {
    echo "ID Pengajuan tidak valid.";
}