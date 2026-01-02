<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: ../auth/login.php');
    exit;
}

if (($_SESSION['role'] ?? '') !== 'user') {
    header('Location: ../admin/admin_dashboard.php');
    exit;
}

$id      = (int) $_SESSION['id'];
$error   = '';
$success = '';

$current = basename($_SERVER['PHP_SELF']);

function ulink($href, $label)
{
    global $current;
    $cls = ($current === $href) ? 'active' : '';
    echo "<a href=\"$href\" class=\"$cls\">$label</a>";
}

$res  = mysqli_query($koneksi, "SELECT nama, username FROM users WHERE id = $id LIMIT 1");
$user = mysqli_fetch_assoc($res);

if (!$user) {
    exit('User tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nama     = trim($_POST['nama'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($nama === '') {
        $error = 'Nama tidak boleh kosong.';
    } else {

        $nama = mysqli_real_escape_string($koneksi, $nama);
        $sql  = "UPDATE users SET nama = '$nama'";

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $hash = mysqli_real_escape_string($koneksi, $hash);
            $sql .= ", password = '$hash'";
        }

        $sql .= " WHERE id = $id";

        if (mysqli_query($koneksi, $sql)) {
            $success      = 'Profil berhasil diperbarui.';
            $user['nama'] = $nama;
        } else {
            $error = 'Gagal memperbarui profil.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Profil Pengguna</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="user-body">

<header class="top-nav">
    <div class="brand">Arsip Dokumen</div>
    <nav>
        <?php ulink('user_dashboard.php', 'Home'); ?>
        <?php ulink('upload_dokumen_user.php', 'Upload'); ?>
        <?php ulink('user_profile.php', 'Profil'); ?>
      <?php ulink('../auth/logout.php', 'Logout'); ?>
    </nav>
</header>

<main class="container">
    <h1>Profil Pengguna</h1>

    <?php if ($error): ?>
        <div class="alert error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <form method="post" class="form-box">

        <label>
            Username
            <input
                type="text"
                value="<?php echo htmlspecialchars($user['username']); ?>"
                disabled
            >
        </label>

        <label>
            Nama
            <input
                type="text"
                name="nama"
                value="<?php echo htmlspecialchars($user['nama']); ?>"
                required
            >
        </label>

        <label>
            Password Baru
            <small>(kosongkan jika tidak ingin mengubah)</small>
            <input type="password" name="password">
        </label>

        <button type="submit">Simpan</button>
    </form>
</main>

</body>
</html>