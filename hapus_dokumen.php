<?php
session_start();
require_once __DIR__ . '/auth/koneksi.php';

/* Cek apakah ID ada dan valid */
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id === 0) {
    exit('ID tidak valid');
}

/* Ambil data dokumen berdasarkan ID */
$query = "SELECT * FROM dokumen WHERE id = $id";
$result = mysqli_query($koneksi, $query);
$dokumen = mysqli_fetch_assoc($result);

if (!$dokumen) {
    exit('Dokumen tidak ditemukan');
}

/* Hapus file fisik */
$filePath = __DIR__ . '/uploads/' . basename($dokumen['nama_file']);
if (file_exists($filePath)) {
    unlink($filePath);
}

/* Hapus data dokumen dari database */
$queryDelete = "DELETE FROM dokumen WHERE id = $id";
mysqli_query($koneksi, $queryDelete);

/* Redirect setelah penghapusan */
header('Location: admin/data_dokumen.php'); // Sesuaikan dengan halaman setelah penghapusan
exit;
?>
