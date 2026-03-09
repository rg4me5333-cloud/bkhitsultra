<?php
/**
 * ==================================================
 * AUTH & ROLE GUARD (FINAL – HARDENED)
 * Digunakan di SEMUA halaman protected
 * ==================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ==================================================
   SESSION HARDENING (AMAN & PROFESIONAL)
================================================== */
if (!isset($_SESSION['__initiated'])) {
    session_regenerate_id(true); // cegah session hijacking
    $_SESSION['__initiated'] = true;
}

/* ==================================================
   WAJIB LOGIN
================================================== */
if (
    empty($_SESSION['user_id']) ||
    empty($_SESSION['role'])
) {
    header("Location: login.php");
    exit;
}

/* ==================================================
   BATASI AKSES ROLE
   Contoh:
   hanya('admin');
   hanya(['admin','pegawai']);
================================================== */
function hanya($role_diizinkan)
{
    if (empty($_SESSION['role'])) {
        header("Location: login.php");
        exit;
    }

    $role_user = $_SESSION['role'];

    if (is_array($role_diizinkan)) {
        if (!in_array($role_user, $role_diizinkan, true)) {
            aksesDitolak();
        }
    } else {
        if ($role_user !== $role_diizinkan) {
            aksesDitolak();
        }
    }
}

/* ==================================================
   CSRF TOKEN (SIAP DIPAKAI FORM)
================================================== */
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_verify($token)
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/* ==================================================
   HALAMAN AKSES DITOLAK (403)
================================================== */
function aksesDitolak()
{
    http_response_code(403);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <title>Akses Ditolak</title>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light d-flex align-items-center justify-content-center" style="height:100vh">

        <div class="card shadow border-0" style="max-width:420px">
            <div class="card-body text-center p-4">
                <h3 class="text-danger mb-3">⛔ Akses Ditolak</h3>
                <p class="text-muted mb-4">
                    Anda tidak memiliki izin untuk mengakses halaman ini.
                </p>
                <a href="dashboard.php" class="btn btn-primary w-100">
                    Kembali ke Dashboard
                </a>
            </div>
        </div>

    </body>
    </html>
    <?php
    exit;
}
