<?php
session_start();
require 'koneksi.php';

/* ==================================================
   JIKA SUDAH LOGIN → DASHBOARD
================================================== */
if (!empty($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

/* ==================================================
   INIT RATE LIMIT
================================================== */
if (!isset($_SESSION['login_attempt'])) {
    $_SESSION['login_attempt'] = 0;
}
/* ==================================================
   CSRF TOKEN
================================================== */
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

/* ==================================================
   PROSES LOGIN
================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* ---------- VALIDASI CSRF ---------- */
    if (
        empty($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        $error = "Token keamanan tidak valid";
    }

    /* ---------- CEK RATE LIMIT ---------- */
    elseif ($_SESSION['login_attempt'] >= 5) {
        $error = "Terlalu banyak percobaan login. Silakan refresh halaman.";
    }

    else {

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === "" || $password === "") {
            $error = "Username dan password wajib diisi";
        } else {

            /* ---------- QUERY AMAN ---------- */
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT id, nama, username, password, role 
                 FROM users 
                 WHERE username = ? 
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($stmt, "s", $username);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {

                $user = mysqli_fetch_assoc($result);

                if (password_verify($password, $user['password'])) {

                    /* ---------- LOGIN SUKSES ---------- */
                    $_SESSION['login_attempt'] = 0;

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['nama']    = $user['nama'];
                    $_SESSION['role']    = $user['role'];

                    unset($_SESSION['csrf_token']); // reset token

                    header("Location: dashboard.php");
                    exit;
                }
            }

            /* ---------- LOGIN GAGAL ---------- */
            $_SESSION['login_attempt']++;
            $error = "Username atau password salah";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login | Sistem E-Kinerja Balai Karantina Hewan, Ikan dan Tumbuhan<br>
            Sulawesi Tenggara</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link rel="icon" type="image/png" href="uploads/logo/logo.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex justify-content-center align-items-center" style="height:100vh">

<div class="card shadow" style="width:380px;border-radius:16px">
    <div class="card-body p-4">

        <div class="text-center mb-3">
            <img src="uploads/logo/logo.png" alt="Logo Instansi" style="width:90px;">
        </div>

        <h5 class="text-center fw-bold mb-1">Sistem E-Kinerja</h5>
        <p class="text-center text-muted mb-4" style="font-size:13px">
            Balai Karantina Hewan, Ikan dan Tumbuhan<br>
            Sulawesi Tenggara
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger text-center py-2">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" autocomplete="off">

            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

            <div class="mb-3">
                <input type="text"
                       name="username"
                       class="form-control"
                       placeholder="Username"
                       required autofocus>
            </div>

            <div class="mb-3">
                <input type="password"
                       name="password"
                       class="form-control"
                       placeholder="Password"
                       required>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Login
            </button>

        </form>

    </div>
</div>

</body>
</html>