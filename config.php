<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "sistem_elearning";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

session_start();

function redirect($role) {
    header("Location: $role/dashboard.php");
    exit();
}

// Fungsi Tanggal Indonesia Global
function tanggal_indo() {
    $hari = ["Minggu", "Senin", "Selasa", "Rabu", "Kamis", "Jumat", "Sabtu"];
    $bulan = ["", "Januari", "Februari", "Maret", "April", "Mei", "Juni", "Juli", "Agustus", "September", "Oktober", "November", "Desember"];
    return $hari[date('w')] . ", " . date('j') . " " . $bulan[date('n')] . " " . date('Y');
}
?>
