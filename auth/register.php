<?php
require_once __DIR__ . '/koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_POST['nama'], $_POST['username'], $_POST['password'])) {
        $error = 'Semua field harus diisi.';
    } else {
        $nama     = mysqli_real_escape_string($koneksi, $_POST['nama']);
        $username = mysqli_real_escape_string($koneksi, $_POST['username']);

        // cek apakah username sudah ada
        $r = mysqli_query(
            $koneksi,
            "SELECT id FROM users WHERE username = '$username' LIMIT 1"
        );

        if ($r && mysqli_num_rows($r) > 0) {
            $error = 'Username sudah digunakan.';
        } else {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $role     = 'user';

            $query = "
                INSERT INTO users (id, nama, username, password, role)
                VALUES (NULL, '$nama', '$username', '$password', '$role')
            ";

            if (!mysqli_query($koneksi, $query)) {
                $error = 'Register error: ' . mysqli_error($koneksi);
            } else {
                header('Location: login.php');
                exit;
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Register</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>
    <div class="auth-wrap">
        <div class="auth-grid">

            <div class="auth-illustration">
                <h2>Gabung Sekarang</h2>
                <p>
                    Buat akun untuk mulai menyimpan dan mengatur arsip
                    dokumen Anda dengan aman.
                </p>
                <div class="illus-decor"></div>
            </div>

            <div class="auth-card large">
                <div class="auth-logo">
                    <div class="mark">AD</div>
                    <div class="title">Arsip Dokumen</div>
                </div>

                <h1>Register</h1>

                <?php if ($error): ?>
                    <div style="color:#b00020; margin-top:8px;">
                        <?= htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form method="post" style="margin-top:12px;">
                    <label>
                        Nama
                        <input type="text" name="nama" required>
                    </label>

                    <label>
                        Username
                        <input type="text" name="username" required>
                    </label>

                    <label>
                        Password
                        <input type="password" name="password" required>
                    </label>

                    <div style="margin-top:12px; display:flex; gap:8px; align-items:center;">
                        <button class="btn" type="submit">Daftar</button>
                        <a class="btn ghost" href="login.php">Login</a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</body>
</html>