<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: ../auth/login.php');
    exit;
}
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../user/user_dashboard.php');
    exit;
}

$current = basename($_SERVER['PHP_SELF']);
function nav_link($href, $label, $icon = '') {
    global $current;
    $cls = ($current === $href) ? 'active' : '';
    echo "<a href=\"$href\" class=\"$cls\">
            <span class='icon'>$icon</span>
            <span>$label</span>
          </a>";
}

$id = (int) $_SESSION['id'];
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = isset($_POST['nama']) ? mysqli_real_escape_string($koneksi, $_POST['nama']) : '';
    $password = $_POST['password'] ?? '';

    if ($nama === '') {
        $error = 'Nama tidak boleh kosong.';
    } else {
        $sets = "nama='$nama'";
        if ($password !== '') {
            $pw = mysqli_real_escape_string(
                $koneksi,
                password_hash($password, PASSWORD_DEFAULT)
            );
            $sets .= ", password='$pw'";
        }

        if (mysqli_query($koneksi, "UPDATE users SET $sets WHERE id=$id")) {
            $success = 'Profil berhasil diperbarui.';
        } else {
            $error = 'Gagal memperbarui profil.';
        }
    }
}

$res = mysqli_query($koneksi, "SELECT id, nama, username, role FROM users WHERE id=$id LIMIT 1");
$user = $res ? mysqli_fetch_assoc($res) : null;
if (!$user) {
    exit('User tidak ditemukan.');
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil Admin</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body class="admin-body">

<div class="sidebar">
    <div class="sidebar-header">Admin Panel</div>
    <nav class="sidebar-nav">
        <?php nav_link('admin_dashboard.php','Dashboard','🏠'); ?>
        <?php nav_link('upload_dokumen_admin.php','Upload Dokumen','📁'); ?>
        <?php nav_link('data_dokumen.php','Data Dokumen','🗂️'); ?>
        <?php nav_link('search_dokumen_admin.php','Cari Dokumen','🔎'); ?>
        <?php nav_link('admin_profile.php','Profil','👤'); ?>
        <?php nav_link('../auth/logout.php','Logout','🚪'); ?>
    </nav>
</div>

<main class="main-content container">
    <h1>Profil Admin</h1>

    <?php if ($error): ?>
        <div style="color:red"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div style="color:green"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="post">
        <div>
            <label>Username<br>
                <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled>
            </label>
        </div>

        <div>
            <label>Nama<br>
                <input type="text" name="nama" value="<?= htmlspecialchars($user['nama']) ?>" required>
            </label>
        </div>

        <div>
            <label>Password baru (kosongkan jika tidak diubah)<br>
                <input type="password" name="password">
            </label>
        </div>

        <div style="margin-top:10px">
            <button type="submit">Simpan</button>
        </div>
    </form>
</main>

</body>
</html>
