<?php
session_start();
require_once __DIR__ . '/auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: auth/login.php');
    exit;
}

$id     = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$userId = isset($_SESSION['id']) ? (int) $_SESSION['id'] : 0;
$role   = $_SESSION['role'] ?? '';

$q   = mysqli_query($koneksi, "SELECT * FROM dokumen WHERE id = $id");
$dok = mysqli_fetch_assoc($q);

if (!$dok) {
    exit('Dokumen tidak ditemukan');
}

if ($role !== 'admin' && $dok['user_id'] != $userId) {
    exit('Akses ditolak');
}

// hapus file fisik (validasi nama file)
if (!empty($dok['nama_file'])) {
    $safeName = basename($dok['nama_file']);
    $file     = __DIR__ . '/uploads/' . $safeName;

    if (file_exists($file)) {
        unlink($file);
    }
}

mysqli_query($koneksi, "DELETE FROM dokumen WHERE id = $id");

header(
    'Location: ' .
    ($role === 'admin' ? 'data_dokumen.php' : 'user_dashboard.php')
);
exit;