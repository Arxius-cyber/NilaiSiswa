<?php
require_once 'koneksi.php';

if (isset($_POST['tambah_siswa'])) {
    $nomor = $_POST['nomor'];
    $nis   = $_POST['nis'];
    $nama  = $_POST['nama'];
    $jk    = $_POST['jenis_kelamin'];
    $pass  = password_hash($_POST['password_siswa'], PASSWORD_DEFAULT);

    // Insert ke tabel siswa
    $stmt = $conn->prepare("INSERT INTO siswa (nomor, nis, nama, jenis_kelamin) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $nomor, $nis, $nama, $jk);
    $stmt->execute();

    // Insert ke tabel users (username = NIS)
    $role = 'siswa';
    $stmt2 = $conn->prepare("INSERT INTO users (username, password, role, siswa_nomor) VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("sssi", $nis, $pass, $role, $nomor);
    $stmt2->execute();

    header("Location: admin.php");
    exit;
}
?>
