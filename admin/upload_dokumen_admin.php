<?php
session_start();
require_once __DIR__ . '/../auth/koneksi.php';

if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

$userId = (int) $_SESSION['id'];
$role   = 'admin';
$error  = '';

/* ===== LOGIC UPLOAD (SAMA, DENGAN PENYESUAIAN UNTUK BEBERAPA FILE) ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['file']) || $_FILES['file']['error'][0] !== UPLOAD_ERR_OK) {
        $error = 'Upload gagal. File tidak valid.';
    } else {

        $uploadDir = __DIR__ . '/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Loop untuk memproses setiap file yang diupload
        foreach ($_FILES['file']['tmp_name'] as $key => $tmpName) {
            $original = basename($_FILES['file']['name'][$key]);
            $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $safe     = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($original, PATHINFO_FILENAME));
            $newName  = $safe . '_' . time() . ($ext ? ".$ext" : '');
            $target   = $uploadDir . '/' . $newName;

            // Validasi file
            $allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','txt'];
            if (!in_array($ext, $allowed)) {
                $error = 'Tipe file tidak diizinkan.';
                break;
            } elseif ($_FILES['file']['size'][$key] > 10 * 1024 * 1024) {
                $error = 'Ukuran file melebihi 10MB.';
                break;
            } elseif (!move_uploaded_file($tmpName, $target)) {
                $error = 'Gagal memindahkan file.';
                break;
            } else {
                // Menyimpan nama file ke dalam database
                $nama_file = mysqli_real_escape_string($koneksi, $newName);
                $judul     = mysqli_real_escape_string($koneksi, $original);
                $tanggal   = date('Y-m-d');

                $sql = "INSERT INTO dokumen (nama_file, judul, user_id, tanggal_upload, role)
                        VALUES ('$nama_file','$judul',$userId,'$tanggal', 'admin')";

                if (!mysqli_query($koneksi, $sql)) {
                    unlink($target); // Hapus file jika gagal simpan ke DB
                    $error = 'Gagal menyimpan ke database.';
                    break;
                }
            }
        }

        // Jika tidak ada error, redirect ke dashboard admin
        if (empty($error)) {
            header('Location: admin_dashboard.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <title>Upload Dokumen</title>
  <link rel="stylesheet" href="../style.css">
</head>

<body class="admin-body">

<div class="sidebar">
  <div class="sidebar-header">Admin Panel</div>
  <nav class="sidebar-nav">
    <a href="admin_dashboard.php">🏠 Dashboard</a>
    <a href="upload_dokumen_admin.php">📁 Upload Dokumen</a>
    <a href="data_dokumen.php">🗂️ Data Dokumen</a>
    <a href="search_dokumen_admin.php">🔎 Cari Dokumen</a>
    <a href="admin_profile.php">👤 Profil</a>
    <a href="../auth/logout.php">🚪 Logout</a>
  </nav>
</div>

<main class="main-content container">
  <h1>Upload Dokumen</h1>

  <?php if ($error): ?>
    <div style="color:red"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data" style="display: flex; flex-direction: column; gap: 20px;">
    <label>Pilih File : <br>
      <input type="file" name="file[]" multiple required>
    </label>
    <div>
      <button type="submit">Upload</button>
    </div>
  </form>

  <hr>

  <h2>Export Laporan</h2>
  <form method="get" style="display: flex; flex-direction: column; gap: 20px;">
    <input type="text" name="q" placeholder="kata kunci">
    <input type="date" name="from">
    <input type="date" name="to">
    <div>
      <button formaction="../laporan_excel.php">Excel</button>
      <button formaction="../laporan_pdf.php">PDF</button>
    </div>
  </form>
</main>

</body>
</html>
