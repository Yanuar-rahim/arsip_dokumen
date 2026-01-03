<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

/* ================== AUTH ================== */
if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

/* ================== NAV ================== */
$current = basename($_SERVER['PHP_SELF']);
function nav_link($href, $label, $icon = '') {
    global $current;
    $active = ($current === $href) ? 'active' : '';
    echo "<a href='$href' class='$active'>
            <span class='icon'>$icon</span>
            <span>$label</span>
          </a>";
}

/* ================== DATA ================== */
$sql = "
    SELECT d.id, d.judul, d.nama_file, d.tanggal_upload, u.username
    FROM dokumen d
    LEFT JOIN users u ON d.user_id = u.id
    ORDER BY d.tanggal_upload DESC, d.id DESC
";
$result = mysqli_query($koneksi, $sql);

/* ================== GROUPING ================== */
$groups = [
    'PDF'     => [],
    'Excel'   => [],
    'Gambar'  => [],
    'Lainnya' => []
];

while ($row = mysqli_fetch_assoc($result)) {
    $ext = strtolower(pathinfo($row['nama_file'], PATHINFO_EXTENSION));

    if ($ext === 'pdf') {
        $groups['PDF'][] = $row;
    } elseif (in_array($ext, ['xls', 'xlsx'])) {
        $groups['Excel'][] = $row;
    } elseif (in_array($ext, ['jpg', 'jpeg', 'png'])) {
        $groups['Gambar'][] = $row;
    } else {
        $groups['Lainnya'][] = $row;
    }
}

/* ================== TABLE RENDER ================== */
?>

<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Data Dokumen</title>
    <link rel="stylesheet" href="../style.css">
</head>

<body class="admin-body">

<div class="sidebar">
    <div class="sidebar-header">Admin Panel</div>
    <nav class="sidebar-nav">
        <?php nav_link('admin_dashboard.php', 'Dashboard', '🏠'); ?>
        <?php nav_link('upload_dokumen_admin.php', 'Upload Dokumen', '📁'); ?>
        <?php nav_link('data_dokumen.php', 'Data Dokumen', '🗂️'); ?>
        <?php nav_link('search_dokumen_admin.php', 'Cari', '🔎'); ?>
        <?php nav_link('admin_profile.php', 'Profil', '👤'); ?>
        <?php nav_link('../auth/logout.php', 'Logout', '🚪'); ?>
    </nav>
</div>

<main class="main-content container">
    <h1>Data Dokumen</h1>

    <?php
    // Cek jika ada data yang ditampilkan
    $isDataAvailable = false;

    // Perulangan untuk menampilkan grup dokumen
    $docGroups = ['PDF', 'Excel', 'Gambar', 'Lainnya'];
    while ($group = array_shift($docGroups)) {
        // Ambil dokumen untuk setiap grup
        $rows = $groups[$group];
        if (empty($rows)) continue;

        $isDataAvailable = true; // Menandakan ada data yang ditemukan

        echo "<h3>Dokumen $group</h3>";
        echo "<table class='table-list'>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Nama File</th>
                    <th>Uploader</th>
                    <th>Tanggal</th>
                    <th width='180'>Aksi</th>
                </tr>
            </thead>
            <tbody>";

        // Loop untuk menampilkan setiap baris dokumen
        foreach ($rows as $r) {
            echo "<tr>
                <td>{$r['id']}</td>
                <td>" . substr($r['judul'], 0, 20) . "...</td>
                <td>" . substr($r['nama_file'], 0, 30) . "...</td>
                <td>" . htmlspecialchars($r['username'] ?? '-') . "</td>
                <td>" . htmlspecialchars($r['tanggal_upload'] ?? '-') . "</td>
                <td class='aksi'>
                    <a class='btn-unduh' href='uploads/" . rawurlencode($r['nama_file']) . "' target='_blank'>Unduh</a>
                    <a class='btn-hapus' href='../hapus_dokumen.php?id={$r['id']}' onclick=\"return confirm('Yakin hapus dokumen ini?')\">Hapus</a>
                </td>
            </tr>";
        }

        echo "</tbody></table><br>";
    }

    // Jika tidak ada data yang ditampilkan, tampilkan pesan
    if (!$isDataAvailable) {
        echo "<p>Tidak ada dokumen tersimpan.</p>";
    }
    ?>

</main>

</body>
</html>
