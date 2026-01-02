<?php
session_start();
include '../auth/koneksi.php';

// Pastikan session sudah ada dan role adalah 'admin'
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit; // Pastikan proses berhenti setelah redirect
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

/* ================== DASHBOARD DATA ================== */
$totalDokumen = mysqli_fetch_row(
    mysqli_query($koneksi, "SELECT COUNT(*) FROM dokumen")
)[0] ?? 0;

$totalUser = mysqli_fetch_row(
    mysqli_query($koneksi, "SELECT COUNT(*) FROM users WHERE role='user'")
)[0] ?? 0;

$latest = mysqli_query($koneksi, "
    SELECT d.id, d.judul, d.nama_file, d.tanggal_upload, u.username
    FROM dokumen d
    LEFT JOIN users u ON d.user_id = u.id
    ORDER BY d.tanggal_upload DESC, d.id DESC
    LIMIT 5
");
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Admin Dashboard</title>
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

    <div class="dashboard-hero">
        <h1>Admin Dashboard</h1>
        <p>Kelola arsip dokumen dan aktivitas pengguna dengan mudah.</p>
    </div>

    <!-- STAT -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon">
                <svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M14 4.5V14a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V2a2 2 0 0 1 2-2h5.5L14 4.5zm-3 0A1.5 1.5 0 0 1 9.5 3V1H4a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1V4.5h-2z"/>
                </svg>
            </div>
            <h2><?= $totalDokumen ?></h2>
            <p>Total Dokumen</p>
        </div>
        <div class="stat-card">
            <div class="stat-icon">
                <svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16">
                    <path d="M3 14s-1 0-1-1 1-4 6-4 6 3 6 4-1 1-1 1H3zm5-6a3 3 0 1 0 0-6 3 3 0 0 0 0 6z"/>
                </svg>
            </div>
            <h2><?= $totalUser ?></h2>
            <p>Total User</p>
        </div>
    </div>

    <!-- LATEST -->
    <h2>Dokumen Terbaru</h2>

    <?php if ($latest && mysqli_num_rows($latest) > 0): ?>
        <table class="table-list">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Judul</th>
                    <th>Uploader</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = mysqli_fetch_assoc($latest)): ?>
                <tr>
                    <td><?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['judul'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['username'] ?? '-') ?></td>
                    <td><?= htmlspecialchars($row['tanggal_upload']) ?></td>
                    <td>
                        <a href="uploads/<?= rawurlencode($row['nama_file']) ?>" target="_blank">
                            Unduh
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>

        <p style="margin-top:10px">
            <a href="data_dokumen.php">Lihat semua dokumen →</a>
        </p>
    <?php else: ?>
        <p>Belum ada dokumen.</p>
    <?php endif; ?>

</main>

</body>
</html>
