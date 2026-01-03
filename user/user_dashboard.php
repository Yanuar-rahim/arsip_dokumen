<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

if (!isset($_SESSION['id']) || ($_SESSION['role']) !== 'user') {
    header('Location: ../auth/login.php');
    exit;
}

$userId = (int) $_SESSION['id'];

/* ambil username */
$res = mysqli_query($koneksi, "SELECT username FROM users WHERE id=$userId LIMIT 1");
$user = mysqli_fetch_assoc($res);
$username = $user['username'] ?? '';

/* fungsi ambil dokumen per kategori */
function getDokumen($koneksi, $userId, $extList) {
    $where = [];
    foreach ($extList as $ext) {
        $where[] = "nama_file LIKE '%.$ext'";
    }
    $whereSql = implode(' OR ', $where);

    $sql = "SELECT * FROM dokumen
            WHERE user_id = $userId
            AND ($whereSql)
            ORDER BY tanggal_upload DESC";

    return mysqli_query($koneksi, $sql);
}

/* query per kategori */
$pdf     = getDokumen($koneksi, $userId, ['pdf']);
$excel   = getDokumen($koneksi, $userId, ['xls','xlsx']);
$gambar  = getDokumen($koneksi, $userId, ['jpg','jpeg','png']);
$lainnya = mysqli_query(
    $koneksi,
    "SELECT * FROM dokumen
     WHERE user_id=$userId
     AND nama_file NOT LIKE '%.pdf'
     AND nama_file NOT LIKE '%.xls'
     AND nama_file NOT LIKE '%.xlsx'
     AND nama_file NOT LIKE '%.jpg'
     AND nama_file NOT LIKE '%.jpeg'
     AND nama_file NOT LIKE '%.png'
     ORDER BY tanggal_upload DESC"
);
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>User Dashboard</title>
  <link rel="stylesheet" href="../style.css">
</head>

<body class="user-body">

<header class="top-nav">
  <div class="brand">Arsip Dokumen</div>
  <nav>
    <a href="user_dashboard.php" class="active">Home</a>
    <a href="upload_dokumen_user.php">Upload</a>
    <a href="user_profile.php">Profil</a>
   <a href="../auth/logout.php">Logout</a>
  </nav>
</header>

<main class="container">
  <h1>Dashboard User</h1>
  <p>Halo, <strong><?= htmlspecialchars($username) ?></strong></p>

  <?php
  function renderTable($title, $result) {
      echo "<h2>$title</h2>";
      if (!$result || mysqli_num_rows($result) === 0) {
          echo "<p>Tidak ada dokumen.</p>";
          return;
      }

      echo '<table class="table-list">
            <tr>
              <th>ID</th>
              <th>Judul</th>
              <th>File</th>
              <th>Tanggal</th>
              <th>Aksi</th>
            </tr>';

      while ($row = mysqli_fetch_assoc($result)) {
          echo "<tr>
                <td>{$row['id']}</td>
                <td>".htmlspecialchars($row['judul'])."</td>
                <td>".htmlspecialchars($row['nama_file'])."</td>
                <td>{$row['tanggal_upload']}</td>
                <td>
                  <a href='../admin/uploads/".rawurlencode($row['nama_file'])."' target='_blank'>Unduh</a>
                  <a href='hapus_dokumen.php?id={$row['id']}' onclick=\"return confirm('Hapus dokumen ini?')\">Hapus</a>
                </td>
              </tr>";
      }

      echo '</table>';
  }

  renderTable('📄 Dokumen PDF', $pdf);
  renderTable('📊 Dokumen Excel', $excel);
  renderTable('🖼️ Gambar', $gambar);
  renderTable('📁 Lainnya', $lainnya);
  ?>
</main>

</body>
</html>