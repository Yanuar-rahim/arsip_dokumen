<?php

$koneksi = mysqli_connect(
    "localhost",
    "root",
    "",
    "arsip_dokumen"
);

if (!$koneksi) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

mysqli_set_charset($koneksi, "utf8mb4");

?>