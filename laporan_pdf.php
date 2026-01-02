<?php

use Dompdf\Dompdf;

session_start();
require_once __DIR__ . '/auth/koneksi.php';

if (!isset($_SESSION['id'])) {
    header('Location: auth/login.php');
    exit;
}

$role   = $_SESSION['role'] ?? '';
$userId = (int) $_SESSION['id'];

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

$query = "
    SELECT *
    FROM dokumen
    " . ($where_sql ? $where_sql : '') . "
    ORDER BY tanggal_upload DESC
";

$res = mysqli_query($koneksi, $query);
if (!$res) {
    $res = mysqli_query($koneksi, "SELECT * FROM dokumen ORDER BY id DESC");
}

// cek dompdf
if (file_exists(__DIR__ . '/vendor/autoload.php')) {

    require_once __DIR__ . '/vendor/autoload.php';

    $html  = '<h1>Laporan Dokumen</h1>';
    $html .= '<table border="1" cellpadding="6" cellspacing="0" width="100%">';
    $html .= '
        <thead>
            <tr>
                <th>No</th>
                <th>Judul</th>
                <th>Nama File</th>
                <th>Uploader</th>
                <th>Waktu</th>
            </tr>
        </thead>
        <tbody>
    ';

    $no = 1;
    $uploaderCache = [];

    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {

            // validasi ulang manual
            if (!empty($_GET['q'])) {
                $q = strtolower($_GET['q']);
                if (
                    stripos($row['judul'] ?? '', $q) === false &&
                    stripos($row['nama_file'] ?? '', $q) === false
                ) {
                    continue;
                }
            }

            if (!empty($_GET['from']) && isset($row['tanggal_upload'])) {
                if ($row['tanggal_upload'] < $_GET['from']) {
                    continue;
                }
            }

            if (!empty($_GET['to']) && isset($row['tanggal_upload'])) {
                if ($row['tanggal_upload'] > $_GET['to']) {
                    continue;
                }
            }

            if ($role !== 'admin') {
                if (!isset($row['user_id']) || (int) $row['user_id'] !== $userId) {
                    continue;
                }
            }

            // ambil uploader
            $uploader = '';
            if (!empty($row['user_id'])) {
                $uid = (int) $row['user_id'];

                if (isset($uploaderCache[$uid])) {
                    $uploader = $uploaderCache[$uid];
                } else {
                    $r = mysqli_query(
                        $koneksi,
                        "SELECT username FROM users WHERE id = $uid LIMIT 1"
                    );
                    if ($r && $ru = mysqli_fetch_assoc($r)) {
                        $uploader = $ru['username'];
                        $uploaderCache[$uid] = $uploader;
                    }
                }
            }

            $html .= '<tr>';
            $html .= '<td>' . $no++ . '</td>';
            $html .= '<td>' . htmlspecialchars($row['judul'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($row['nama_file'] ?? '') . '</td>';
            $html .= '<td>' . htmlspecialchars($uploader) . '</td>';
            $html .= '<td>' . htmlspecialchars($row['tanggal_upload'] ?? '') . '</td>';
            $html .= '</tr>';
        }
    }

    $html .= '</tbody></table>';

    $dompdf = new Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();

    $filename = 'laporan_dokumen_' . date('Ymd_His') . '.pdf';
    $dompdf->stream($filename, ['Attachment' => 1]);
    exit;

} else {

    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>Export PDF</h1>';
    echo '<p>Dompdf tidak ditemukan.</p>';
    echo '<p>Jalankan perintah berikut di folder project:</p>';
    echo '<pre>composer require dompdf/dompdf</pre>';
    echo '<p>Pastikan folder <code>vendor</code> ada di root project.</p>';
    echo '<p><a href="data_dokumen.php">Kembali</a></p>';
    exit;
}