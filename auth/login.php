<?php
// Pastikan session_start() dipanggil sebelum ada output HTML
session_start();
include "koneksi.php";

$error = '';

if (isset($_POST['login'])) {
    if (empty($_POST['username']) || empty($_POST['password'])) {
        $error = 'Username dan password harus diisi.';
    } else {
        $username = mysqli_real_escape_string($koneksi, $_POST['username']);
        $password = $_POST['password'];

        $data = mysqli_query(
            $koneksi,
            "SELECT id, username, password, role
             FROM users
             WHERE username = '$username'
             LIMIT 1"
        );

        if ($data && mysqli_num_rows($data) === 1) {
            $user = mysqli_fetch_assoc($data);

            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);  // Mengganti session ID untuk mencegah session fixation

                // Menyimpan data ke session
                $_SESSION['id'] = $user['id'];
                $_SESSION['role'] = $user['role'];

                // Redirect berdasarkan role
                if ($user['role'] === 'admin') {
                    header('Location: ../admin/admin_dashboard.php');
                } else {
                    header('Location: ../user/user_dashboard.php');
                }
                exit;
            } else {
                $error = 'Password salah.';
            }
        } else {
            $error = 'Username tidak ditemukan.';
        }
    }
}
?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Login</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body>
    <div class="auth-wrap">
        <div class="auth-grid">

            <div class="auth-illustration">
                <h2>Selamat Datang Kembali</h2>
                <p>Masuk ke akun Anda untuk mengakses arsip dokumen.</p>
                <div class="illus-decor"></div>
            </div>

            <div class="auth-card large">
                <div class="auth-logo">
                    <div class="mark">AD</div>
                    <div class="title">Arsip Dokumen</div>
                </div>

                <h1>Login</h1>

                <?php if ($error): ?>
                    <div style="color:#b00020; margin-top:8px;">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="post" style="margin-top:12px;">
                    <label>
                        Username
                        <input type="text" name="username" required>
                    </label>

                    <label>
                        Password
                        <input type="password" name="password" required>
                    </label>

                    <div style="margin-top:12px; display:flex; gap:8px; align-items:center;">
                        <button class="btn" type="submit" name="login">Masuk</button>
                        <a class="btn ghost" href="register.php">Register</a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</body>

</html>