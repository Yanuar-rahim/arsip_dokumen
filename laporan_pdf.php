<?php

session_start();
include 'auth/koneksi.php';

// if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'admin') {
//     header('Location: auth/login.php');
//     exit;
// }

// Membuat kondisi WHERE untuk query
$where = [];

// Filter berdasarkan pencarian kata kunci
if (!empty($_GET['q'])) {
    $q = mysqli_real_escape_string($koneksi, $_GET['q']);
    $where[] = "(judul LIKE '%$q%' OR nama_file LIKE '%$q%')";
}

// Filter berdasarkan tanggal mulai
if (!empty($_GET['from'])) {
    $from = mysqli_real_escape_string($koneksi, $_GET['from']);
    $where[] = "tanggal_upload >= '$from'";
}

// Filter berdasarkan tanggal selesai
if (!empty($_GET['to'])) {
    $to = mysqli_real_escape_string($koneksi, $_GET['to']);
    $where[] = "tanggal_upload <= '$to'";
}

// Bangun query SQL dengan kondisi WHERE
$where_sql = '';
if (count($where) > 0) {
    $where_sql = 'WHERE ' . implode(' AND ', $where);
}

// Query untuk mengambil data dokumen berdasarkan filter
$query = "SELECT * FROM dokumen $where_sql ORDER BY tanggal_upload DESC";

// Eksekusi query
$res = mysqli_query($koneksi, $query);
if (!$res || mysqli_num_rows($res) == 0) {
    echo 'Tidak ada data yang ditemukan.';
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Dokumen</title>

    <style>
        /* Styling untuk halaman sebelum dicetak */
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        h1 {
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        table, th, td {
            border: 1px solid black;
        }
        th, td {
            padding: 8px;
            text-align: left;
        }

        /* Styling untuk tampilan cetak */
        @media print {
            body {
                margin: 0;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                font-size: 12px;
            }
            th, td {
                padding: 6px;
                text-align: left;
            }
        }
    </style>
</head>
<body>

    <h1>Laporan Dokumen</h1>
    
    <button class="no-print" onclick="window.print();">Cetak Laporan</button>
    <button class="no-print" onclick="window.history.back();">Kembali</button>

    <table>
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
            <?php
            $no = 1;
            while ($row = mysqli_fetch_assoc($res)) {
                // Ambil uploader
                $uploader = '';
                if (!empty($row['user_id'])) {
                    $uid = (int) $row['user_id'];
                    $r = mysqli_query($koneksi, "SELECT username FROM users WHERE id = $uid LIMIT 1");
                    if ($r && $ru = mysqli_fetch_assoc($r)) {
                        $uploader = $ru['username'];
                    }
                }

                echo '<tr>';
                echo '<td>' . $no++ . '</td>';
                echo '<td>' . htmlspecialchars($row['judul'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($row['nama_file'] ?? '') . '</td>';
                echo '<td>' . htmlspecialchars($uploader) . '</td>';
                echo '<td>' . htmlspecialchars($row['tanggal_upload'] ?? '') . '</td>';
                echo '</tr>';
            }
            ?>
        </tbody>
    </table>

</body>
</html>
