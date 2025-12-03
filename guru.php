<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'guru') {
    header('Location: login.php');
    exit;
}

$guru_nama   = $_SESSION['guru_nama'];
$guru_mapel  = $_SESSION['guru_mapel'];
$guru_id     = $_SESSION['guru_id'];

$siswa_result = $conn->query("SELECT * FROM siswa ORDER BY nama ASC");

// Proses simpan nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
foreach ($_POST['nilai'] as $siswa_nomor => $data) {
    // Ambil input nilai
    $uts   = isset($data['uts']) ? (int)$data['uts'] : 0;
    $uas   = isset($data['uas']) ? (int)$data['uas'] : 0;
    $tugas = isset($data['tugas']) ? (int)$data['tugas'] : 0;

    // Cek apakah minimal satu nilai diisi
    if ($uts !== 0 || $uas !== 0 || $tugas !== 0) {

        // Cek apakah sudah ada data nilai sebelumnya
        $cek = $conn->prepare("SELECT id FROM nilai WHERE siswa_nomor = ? AND mapel = ?");
        $cek->bind_param("is", $siswa_nomor, $guru_mapel);
        $cek->execute();
        $cek_result = $cek->get_result();

        if ($cek_result->num_rows > 0) {
            // Update jika sudah ada
            $update = $conn->prepare("UPDATE nilai SET uts = ?, uas = ?, tugas = ? WHERE siswa_nomor = ? AND mapel = ?");
            $update->bind_param("iiiis", $uts, $uas, $tugas, $siswa_nomor, $guru_mapel);
            $update->execute();
        } else {
            // Insert jika belum ada
            $insert = $conn->prepare("INSERT INTO nilai (siswa_nomor, mapel, uts, uas, tugas) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param("isiii", $siswa_nomor, $guru_mapel, $uts, $uas, $tugas);
            $insert->execute();
        }
    }
}

    $message = "Nilai berhasil disimpan!";
}

// Fungsi untuk menghitung grade
function getGrade($nilai_akhir) {
    if ($nilai_akhir >= 90) return 'A';
    elseif ($nilai_akhir >= 80) return 'B';
    elseif ($nilai_akhir >= 70) return 'C';
    elseif ($nilai_akhir >= 50) return 'D';
    else return 'E';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
        }
        .header-bar {
            background: linear-gradient(to right, #0066cc, #0099ff);
            padding: 20px;
            color: #fff;
            margin-bottom: 30px;
            border-radius: 0 0 20px 20px;
        }
        .header-bar h2 {
            margin: 0;
            font-weight: bold;
        }
        table input[type=number] {
            width: 80px;
            text-align: center;
        }
        .table thead th {
            background: #0066cc;
            color: #fff;
            vertical-align: middle;
        }
        .btn-save {
            background-color: #28a745;
            color: white;
            font-weight: bold;
        }
        .btn-save:hover {
            background-color: #218838;
        }
        .logout-link {
            color: #fff;
            font-weight: bold;
            text-decoration: none;
            border: 1px solid #fff;
            padding: 5px 12px;
            border-radius: 5px;
            transition: 0.3s;
        }
        .logout-link:hover {
            background-color: #fff;
            color: #0066cc;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header-bar d-flex justify-content-between align-items-center">
        <div>
            <h2>Halo, <?= htmlspecialchars($guru_nama) ?> 👋</h2>
            <p class="mb-0">Mata Pelajaran: <strong><?= htmlspecialchars($guru_mapel) ?></strong></p>
        </div>
        <a href="logout.php" class="logout-link">Logout</a>
    </div>

    <div class="container">
        <?php if (isset($message)): ?>
            <div class="alert alert-success shadow-sm"><?= $message ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white fw-bold">
                    Input & Update Nilai Siswa
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped mb-0 align-middle text-center">
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th>NIS</th>
                                    <th>UTS</th>
                                    <th>UAS</th>
                                    <th>Tugas</th>
                                    <th>Nilai Akhir</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($siswa = $siswa_result->fetch_assoc()): ?>
                                    <?php
                                    $siswa_nomor = $siswa['nomor'];
                                    $stmt = $conn->prepare("SELECT uts, uas, tugas FROM nilai WHERE siswa_nomor = ? AND mapel = ?");
                                    $stmt->bind_param("is", $siswa_nomor, $guru_mapel);
                                    $stmt->execute();
                                    $nilai_result = $stmt->get_result();
                                    $nilai = $nilai_result->fetch_assoc() ?? ['uts' => '', 'uas' => '', 'tugas' => ''];

                                    $uts = (int)$nilai['uts'];
                                    $uas = (int)$nilai['uas'];
                                    $tugas = (int)$nilai['tugas'];
                                    $nilai_akhir = ($uts || $uas || $tugas) ? ($uts + $uas + $tugas) / 3 : 0;
                                    $grade = ($uts || $uas || $tugas) ? getGrade($nilai_akhir) : '';
                                    ?>
                                    <tr>
                                        <td><?= htmlspecialchars($siswa['nama']) ?></td>
                                        <td><?= htmlspecialchars($siswa['nis']) ?></td>
                                        <td><input type="number" class="form-control" name="nilai[<?= $siswa_nomor ?>][uts]" value="<?= $uts ?>" min="0" max="100"></td>
                                        <td><input type="number" class="form-control" name="nilai[<?= $siswa_nomor ?>][uas]" value="<?= $uas ?>" min="0" max="100"></td>
                                        <td><input type="number" class="form-control" name="nilai[<?= $siswa_nomor ?>][tugas]" value="<?= $tugas ?>" min="0" max="100"></td>
                                        <td><?= ($uts || $uas || $tugas) ? round($nilai_akhir, 2) : '-' ?></td>
                                        <td><?= $grade ?></td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-save">💾 Simpan Semua Nilai</button>
                </div>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
