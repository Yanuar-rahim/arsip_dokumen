<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: ../auth/login.php');
    exit;
}
if (($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../user/user_dashboard.php');
    exit;
}

$current = basename($_SERVER['PHP_SELF']);
function nav_link($href, $label, $icon = '') {
    global $current;
    $cls = ($current === $href) ? 'active' : '';
    echo "<a href=\"$href\" class=\"$cls\">" .
         ($icon ? "<span class='icon'>$icon</span>" : '') .
         "<span>$label</span></a>";
}

$q = trim($_GET['q'] ?? '');
$results = [];

if ($q !== '') {
    $q_esc = mysqli_real_escape_string($koneksi, $q);
    $sql = "SELECT * FROM dokumen
            WHERE judul LIKE '%$q_esc%' OR nama_file LIKE '%$q_esc%'
            ORDER BY tanggal_upload DESC";
    $res = mysqli_query($koneksi, $sql);

    if (!$res) {
        $sql = "SELECT * FROM dokumen
                WHERE judul LIKE '%$q_esc%' OR nama_file LIKE '%$q_esc%'";
        $res = mysqli_query($koneksi, $sql);
    }

    if ($res) {
        while ($r = mysqli_fetch_assoc($res)) {
            $results[] = $r;
        }
    }
}

$uploaderCache = [];
function resolveUploaderNameSearch($koneksi, $row, &$cache) {
    if (!empty($row['uploader_id'])) {
        $uid = (int)$row['uploader_id'];
        if (isset($cache[$uid])) return $cache[$uid];
        $r = mysqli_query($koneksi, "SELECT username FROM users WHERE id=$uid LIMIT 1");
        if ($r && $u = mysqli_fetch_assoc($r)) {
            return $cache[$uid] = $u['username'];
        }
    }

    if (!empty($row['user_id'])) {
        $uid = (int)$row['user_id'];
        if (isset($cache[$uid])) return $cache[$uid];
        $r = mysqli_query($koneksi, "SELECT username FROM users WHERE id=$uid LIMIT 1");
        if ($r && $u = mysqli_fetch_assoc($r)) {
            return $cache[$uid] = $u['username'];
        }
    }

    return $row['uploader'] ?? '';
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Cari Dokumen (Admin)</title>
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
    <h1>Cari Dokumen</h1>

    <form method="get">
        <input type="text" name="q"
               value="<?php echo htmlspecialchars($q); ?>"
               placeholder="Cari judul atau nama file">
        <button type="submit">Cari</button>
    </form>

    <?php if ($q === ''): ?>
        <p>Masukkan kata kunci untuk mencari dokumen.</p>
    <?php elseif (!empty($results)): ?>
        <table class="table-list">
            <thead>
            <tr>
                <th>ID</th>
                <th>Judul</th>
                <th>Nama File</th>
                <th>Uploader</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($results as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><?php echo htmlspecialchars($row['judul'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($row['nama_file']); ?></td>
                    <td><?php echo htmlspecialchars(resolveUploaderNameSearch($koneksi, $row, $uploaderCache)); ?></td>
                    <td><?php echo htmlspecialchars($row['tanggal_upload'] ?? '-'); ?></td>
                    <td>
                        <?php if (!empty($row['nama_file'])): ?>
                            <a href="uploads/<?php echo rawurlencode($row['nama_file']); ?>" target="_blank">Unduh</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p>Dokumen tidak ditemukan.</p>
    <?php endif; ?>
</main>

</body>
</html>
