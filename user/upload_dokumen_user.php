<?php
session_start();
include '../auth/koneksi.php';

if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? 'user') !== 'user') {
    header('Location: ../auth/login.php');
    exit;
}

$userId = (int) $_SESSION['id'];
$role   = 'user';
$error  = '';

$current = basename($_SERVER['PHP_SELF']);
function active($file) {
    global $current;
    return $current === $file ? 'active' : '';
}

/* ===== LOGIC UPLOAD (DIUBAH UNTUK BEBERAPA FILE) ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!isset($_FILES['file']) || $_FILES['file']['error'][0] !== UPLOAD_ERR_OK) {
        $error = 'Upload gagal. File tidak valid.';
    } else {
        // Loop untuk menangani beberapa file
        $uploadDir = '../admin/uploads';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        foreach ($_FILES['file']['tmp_name'] as $key => $tmpName) {
            $original = basename($_FILES['file']['name'][$key]);
            $ext      = strtolower(pathinfo($original, PATHINFO_EXTENSION));
            $safe     = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($original, PATHINFO_FILENAME));
            $newName  = $safe . '_' . time() . ($ext ? ".$ext" : '');
            $target   = $uploadDir . '/' . $newName;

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
                // Simpan ke database untuk setiap file yang berhasil diupload
                $nama_file = mysqli_real_escape_string($koneksi, $newName);
                $judul     = mysqli_real_escape_string($koneksi, $original);
                $tanggal   = date('Y-m-d');

                $sql = "INSERT INTO dokumen (nama_file, judul, user_id, tanggal_upload)
                        VALUES ('$nama_file','$judul',$userId,'$tanggal')";

                if (!mysqli_query($koneksi, $sql)) {
                    unlink($target);
                    $error = 'Gagal menyimpan ke database.';
                    break;
                }
            }
        }

        if (empty($error)) {
            header('Location: user_dashboard.php');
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

<body class="user-body">

<header class="top-nav">
  <div class="brand">Arsip Dokumen</div>
  <nav>
    <a href="user_dashboard.php" class="<?php echo active('user_dashboard.php'); ?>">Home</a>
    <a href="upload_dokumen_user.php" class="<?php echo active('upload_dokumen_user.php'); ?>">Upload</a>
    <a href="user_profile.php">Profil</a>
    <a href="../auth/logout.php">Logout</a>
  </nav>
</header>

<main class="container">

  <h1>Upload Dokumen</h1>

  <?php if ($error): ?>
    <div style="color:red"><?php echo htmlspecialchars($error); ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Pilih File
      <input type="file" name="file[]" multiple required>
    </label>
    <button type="submit">Upload</button>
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
