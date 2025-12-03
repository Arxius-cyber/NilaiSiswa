<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'siswa') {
    header('Location: login.php');
    exit;
}

$siswa_nomor = $_SESSION['siswa_nomor'];

// Ambil data siswa
$stmt = $conn->prepare("SELECT * FROM siswa WHERE nomor = ?");
$stmt->bind_param("i", $siswa_nomor);
$stmt->execute();
$result_siswa = $stmt->get_result();
$siswa = $result_siswa->fetch_assoc();

// Ambil nilai siswa
$stmt_nilai = $conn->prepare("SELECT * FROM nilai WHERE siswa_nomor = ?");
$stmt_nilai->bind_param("i", $siswa_nomor);
$stmt_nilai->execute();
$nilai_result = $stmt_nilai->get_result();

// Fungsi untuk menentukan grade
function getGrade($nilai) {
    if ($nilai >= 90) return 'A';
    elseif ($nilai >= 80) return 'B';
    elseif ($nilai >= 70) return 'C';
    elseif ($nilai >= 50) return 'D';
    else return 'E';
}

// Fungsi untuk warna grade
function getGradeColor($grade) {
    switch ($grade) {
        case 'A': return 'success';
        case 'B': return 'primary';
        case 'C': return 'info';
        case 'D': return 'warning';
        case 'E': return 'danger';
        default: return 'secondary';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS -->
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .profile-card {
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            transition: all 0.3s ease;
        }
        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 25px rgba(0,0,0,0.15);
        }
        .profile-icon {
            font-size: 3rem;
            color: #4154f1;
        }
        .nav-pills .nav-link.active {
            background-color: #4154f1;
        }
        .table-responsive {
            border-radius: 10px;
            overflow: hidden;
        }
        .grade-badge {
            font-size: 0.9rem;
            font-weight: 600;
            min-width: 40px;
            display: inline-block;
        }
        .logout-btn {
            transition: all 0.3s ease;
        }
        .logout-btn:hover {
            transform: scale(1.05);
        }
    </style>
</head>
<body>
    <div class="container py-5">
        <div class="row mb-4">
            <div class="col-md-8 mx-auto">
                <div class="profile-card bg-white p-4">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            <i class="fas fa-user-circle profile-icon"></i>
                        </div>
                        <div class="col-md-10">
                            <h2 class="mb-1"><?= htmlspecialchars($siswa['nama']) ?></h2>
                            <p class="text-muted mb-2">
                                <i class="fas fa-id-card me-2"></i>NIS: <?= htmlspecialchars($siswa['nis']) ?>
                                <span class="mx-3">|</span>
                                <i class="fas fa-venus-mars me-2"></i>
                                <?= ($siswa['jenis_kelamin'] === 'L') ? 'Laki-laki' : 'Perempuan' ?>
                            </p>
                            <div class="d-flex align-items-center">
                                <span class="badge bg-primary me-2">Siswa</span>
                                <small class="text-muted">
                                    <i class="fas fa-calendar-day me-1"></i> <?= date('d F Y') ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-8 mx-auto">
                <ul class="nav nav-pills mb-4 justify-content-center" id="pills-tab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="pills-nilai-tab" data-bs-toggle="pill" data-bs-target="#pills-nilai" type="button" role="tab" aria-controls="pills-nilai" aria-selected="true">
                            <i class="fas fa-book me-2"></i>Daftar Nilai
                        </button>
                    </li>

                </ul>

                <div class="tab-content" id="pills-tabContent">
                    <div class="tab-pane fade show active" id="pills-nilai" role="tabpanel" aria-labelledby="pills-nilai-tab">
                        <div class="card border-0 shadow-sm">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th><i class="fas fa-book-open me-2"></i>Mata Pelajaran</th>
                                                <th><i class="fas fa-pen-fancy me-2"></i>UTS</th>
                                                <th><i class="fas fa-pen-square me-2"></i>UAS</th>
                                                <th><i class="fas fa-tasks me-2"></i>Tugas</th>
                                                <th><i class="fas fa-calculator me-2"></i>Rata-rata</th>
                                                <th><i class="fas fa-star me-2"></i>Grade</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($nilai_result->num_rows > 0): ?>
                                                <?php while ($row = $nilai_result->fetch_assoc()): ?>
                                                    <?php
                                                        $rata = round(($row['uts'] + $row['uas'] + $row['tugas']) / 3, 2);
                                                        $grade = getGrade($rata);
                                                        $gradeColor = getGradeColor($grade);
                                                    ?>
                                                    <tr>
                                                        <td><?= htmlspecialchars($row['mapel']) ?></td>
                                                        <td><?= $row['uts'] ?></td>
                                                        <td><?= $row['uas'] ?></td>
                                                        <td><?= $row['tugas'] ?></td>
                                                        <td><?= $rata ?></td>
                                                        <td>
                                                            <span class="badge rounded-pill bg-<?= $gradeColor ?> grade-badge">
                                                                <?= $grade ?>
                                                            </span>
                                                        </td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="6" class="text-center py-4 text-muted">
                                                        <i class="fas fa-info-circle me-2"></i>Belum ada data nilai
                                                    </td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-md-8 mx-auto text-center">
                <a href="logout.php" class="btn btn-outline-danger logout-btn">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Contoh chart (akan diimplementasi lebih lanjut)
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('gradeChart').getContext('2d');
            // Ini hanya contoh, data aktual bisa diambil dari PHP
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['A', 'B', 'C', 'D', 'E'],
                    datasets: [{
                        label: 'Distribusi Grade',
                        data: [3, 4, 2, 1, 0],
                        backgroundColor: [
                            '#28a745',
                            '#007bff',
                            '#17a2b8',
                            '#ffc107',
                            '#dc3545'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>