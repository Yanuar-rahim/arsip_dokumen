<?php
require_once __DIR__ . '/../auth/koneksi.php';

$admins = [
    ['nama' => 'Putri', 'username' => 'admin01', 'password' => '115577'],
    ['nama' => 'Yusni', 'username' => 'admin02', 'password' => '1256'],
    ['nama' => 'Iin',   'username' => 'admin03',   'password' => '0512'],
];

foreach ($admins as $u) {
    $nama = mysqli_real_escape_string($koneksi, $u['nama']);
    $username = mysqli_real_escape_string($koneksi, $u['username']);
    $plain = $u['password'];
    $check = mysqli_query($koneksi, "SELECT id FROM users WHERE username = '$username' LIMIT 1");
    if ($check && mysqli_num_rows($check) > 0) {
        echo "Username '$username' sudah ada. Dilewati.\n";
        continue;
    }

    $hash = password_hash($plain, PASSWORD_DEFAULT);
    $hashEsc = mysqli_real_escape_string($koneksi, $hash);

    $sql = "INSERT INTO users (nama, username, password, role) VALUES ('$nama', '$username', '$hashEsc', 'admin')";
    if (mysqli_query($koneksi, $sql)) {
        echo "Berhasil menambahkan admin: $username (password: $plain)\n";
    } else {
        echo "Gagal menambahkan $username: " . mysqli_error($koneksi) . "\n";
    }
}

echo "\nSelesai. Untuk keamanan, hapus atau rename file insert_admins.php setelah berhasil.\n";

?>
