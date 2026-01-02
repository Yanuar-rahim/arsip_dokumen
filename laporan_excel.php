<?php
session_start();
require_once __DIR__ . '/auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: auth/login.php');
    exit;
}

$role   = $_SESSION['role'] ?? '';
$userId = (int) $_SESSION['id'];

$filename = 'laporan_dokumen_' . date('Ymd_His') . '.xls';

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=$filename");
echo "\xEF\xBB\xBF";

$where = [];

// filter role
if ($role !== 'admin') {
    $where[] = "(d.user_id = $userId)";
}

// filter pencarian
if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($koneksi, $_GET['q']);
    $where[] = "(d.judul LIKE '%$q%' OR d.nama_file LIKE '%$q%')";
}

// filter tanggal
if (!empty($_GET['from'])) {
    $from = mysqli_real_escape_string($koneksi, $_GET['from']);
    $where[] = "d.tanggal_upload >= '$from'";
}

if (!empty($_GET['to'])) {
    $to = mysqli_real_escape_string($koneksi, $_GET['to']);
    $where[] = "d.tanggal_upload <= '$to'";
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

echo "<table border='1'>";
echo "<tr>
        <th>No</th>
        <th>Judul</th>
        <th>Nama File</th>
        <th>Uploader</th>
        <th>Waktu</th>
      </tr>";

$no = 1;

$query = "
    SELECT *
    FROM dokumen
    " . ($where_sql ? $where_sql : '') . "
    ORDER BY tanggal_upload DESC
";

$data = mysqli_query($koneksi, $query);
if (!$data) {
    $data = mysqli_query($koneksi, "SELECT * FROM dokumen ORDER BY id DESC");
}

$uploaderCache = [];

while ($d = mysqli_fetch_assoc($data)) {

    // validasi ulang manual (tetap dipertahankan)
    if (!empty($_GET['q'])) {
        $q = strtolower($_GET['q']);
        if (
            stripos($d['judul'] ?? '', $q) === false &&
            stripos($d['nama_file'] ?? '', $q) === false
        ) {
            continue;
        }
    }

    if (!empty($_GET['from']) && isset($d['tanggal_upload'])) {
        if ($d['tanggal_upload'] < $_GET['from']) {
            continue;
        }
    }

    if (!empty($_GET['to']) && isset($d['tanggal_upload'])) {
        if ($d['tanggal_upload'] > $_GET['to']) {
            continue;
        }
    }

    if ($role !== 'admin') {
        if (!isset($d['user_id']) || (int) $d['user_id'] !== $userId) {
            continue;
        }
    }

    // ambil uploader
    $uploader = '';
    if (!empty($d['user_id'])) {
        $uid = (int) $d['user_id'];

        if (isset($uploaderCache[$uid])) {
            $uploader = $uploaderCache[$uid];
        } else {
            $r = mysqli_query(
                $koneksi,
                "SELECT username FROM users WHERE id = $uid LIMIT 1"
            );

            if ($r && $ru = mysqli_fetch_assoc($r)) {
                $uploaderCache[$uid] = $ru['username'];
                $uploader = $ru['username'];
            }
        }
    }

    echo "<tr>";
    echo "<td>{$no}</td>";
    echo "<td>" . htmlspecialchars($d['judul'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($d['nama_file'] ?? '') . "</td>";
    echo "<td>" . htmlspecialchars($uploader) . "</td>";
    echo "<td>" . htmlspecialchars($d['tanggal_upload'] ?? '') . "</td>";
    echo "</tr>";

    $no++;
}

echo "</table>";
exit;