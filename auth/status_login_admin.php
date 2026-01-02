<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($_SESSION['id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$userId = (int) $_SESSION['id'];
$query = mysqli_query($koneksi, "SELECT username FROM users WHERE id = $userId LIMIT 1");
$user = mysqli_fetch_assoc($query);
$username = $user['username'] ?? 'Unknown';

echo "<div class='status-login'>";
echo "<span>Logged in as Admin: <strong>" . htmlspecialchars($username) . "</strong></span> ";
echo "<a href='logout.php' class='logout-link'>Logout</a>";
echo "</div>";
?></content>
<parameter name="filePath">c:\xampp\htdocs\arsip_dokumen\auth\status_login_admin.php
