<?php
require_once 'koneksi.php';

if (isset($_POST['tambah_guru'])) {
    $nama  = $_POST['nama'];
    $nip   = $_POST['nip'];
    $mapel = $_POST['mapel'];
    $pass  = password_hash($_POST['password_guru'], PASSWORD_DEFAULT);

    // Insert ke tabel guru
    $stmt = $conn->prepare("INSERT INTO guru (nama, nip, mapel) VALUES (?,?,?)");
    $stmt->bind_param("sss", $nama, $nip, $mapel);
    $stmt->execute();

    // Ambil ID guru yang baru saja dimasukkan
    $guru_id = $conn->insert_id;

    // Insert ke tabel users dengan username = NIP
    $role = 'guru';
    $stmt2 = $conn->prepare("INSERT INTO users (username, password, role, guru_id) VALUES (?,?,?,?)");
    $stmt2->bind_param("sssi", $nip, $pass, $role, $guru_id);
    $stmt2->execute();

    // Kembali ke halaman admin
    header("Location: admin.php");
    exit;
}
?>
