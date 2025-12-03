<?php
require 'koneksi.php';
if (!isset($_GET['nomor'])) {
    header("Location: admin.php");
    exit;
}
$nomor = $_GET['nomor'];

// Hapus akun login siswa terkait
$stmt1 = $conn->prepare("DELETE FROM users WHERE siswa_nomor = ?");
$stmt1->bind_param("i", $nomor);
$stmt1->execute();

// Hapus data siswa
$stmt2 = $conn->prepare("DELETE FROM siswa WHERE nomor = ?");
$stmt2->bind_param("i", $nomor);
$stmt2->execute();

header("Location: admin.php");
exit;
?>
