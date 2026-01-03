<?php
session_start();
include 'auth/koneksi.php';

// Cek apakah user sudah login
if (!isset($_SESSION['id'])) {
    header('Location: auth/login.php');
    exit;
}

$role   = $_SESSION['role'] ?? '';
$userId = (int) $_SESSION['id'];

$filename = 'laporan_dokumen_' . date('Ymd_His') . '.xls';

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=$filename");
echo "\xEF\xBB\xBF"; // Untuk memastikan UTF-8 encoding

// Membuat kondisi WHERE untuk query
$where = [];

if ($role !== 'admin') {
    $where[] = "d.user_id = $userId"; // Filter untuk role selain admin
}

if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($koneksi, $_GET['q']);
    $where[] = "(d.judul LIKE '%$q%' OR d.nama_file LIKE '%$q%')"; // Filter pencarian
}

if (!empty($_GET['from'])) {
    $from = mysqli_real_escape_string($koneksi, $_GET['from']);
    $where[] = "d.tanggal_upload >= '$from'"; // Filter tanggal mulai
}

if (!empty($_GET['to'])) {
    $to = mysqli_real_escape_string($koneksi, $_GET['to']);
    $where[] = "d.tanggal_upload <= '$to'"; // Filter tanggal selesai
}

// Bangun query SQL
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$query = "SELECT d.*, u.username FROM dokumen d LEFT JOIN users u ON d.user_id = u.id $where_sql ORDER BY d.tanggal_upload DESC";

// Eksekusi query
$data = mysqli_query($koneksi, $query);
if (!$data) {
    echo 'Tidak ada data yang ditemukan.';
    exit;
}

// Tampilkan data dalam format Excel
echo "<table border='1'>";
echo "<tr><th>No</th><th>Judul</th><th>Nama File</th><th>Uploader</th><th>Waktu</th></tr>";

$no = 1;
while ($d = mysqli_fetch_assoc($data)) {
    echo "<tr>";
    echo "<td>{$no}</td>";
    echo "<td>" . htmlspecialchars($d['judul']) . "</td>";
    echo "<td>" . htmlspecialchars($d['nama_file']) . "</td>";
    echo "<td>" . htmlspecialchars($d['username']) . "</td>";
    echo "<td>" . htmlspecialchars($d['tanggal_upload']) . "</td>";
    echo "</tr>";

    $no++;
}

echo "</table>";
exit;
?>
