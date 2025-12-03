<?php
require 'koneksi.php';

// Ambil data galeri
$result = $conn->query("SELECT * FROM galeri ORDER BY tanggal_upload DESC");
$galeri = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $galeri[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sistem Nilai Siswa</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    header {
      background: linear-gradient(120deg,#0066cc,#33ccff);
      color: #fff;
      padding: 80px 0 40px;
      text-align: center;
    }
    header h1 { font-size: 3rem; font-weight: bold; }
    .carousel-item img {
      height: 500px;
      object-fit: cover;
      border-radius: 8px;
    }
    section { padding: 60px 0; }
    .card:hover {
      transform: scale(1.02);
      transition: 0.3s;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    }
    footer {
      background-color: #343a40;
      color: #ccc;
      padding: 20px 0;
      text-align: center;
    }
  </style>
</head>
<body>

<!-- Bagian Header -->
<header>
  <div class="container">
    <h1>Sistem Nilai Siswa</h1>
    <p class="lead">Pantau nilai, kelola data guru dan siswa dengan mudah</p>
    <a href="login.php" class="btn btn-light btn-lg mt-3 shadow">Masuk Sekarang</a>
  </div>
</header>

<!-- Carousel -->
<section class="bg-light">
  <div class="container">
    <h2 class="text-center mb-4">Galeri Kegiatan</h2>
    <?php if (count($galeri) > 0): ?>
    <div id="galeriCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="3000">
      <div class="carousel-inner">
        <?php foreach ($galeri as $index => $g): ?>
        <div class="carousel-item <?= $index == 0 ? 'active' : '' ?>">
          <img src="uploads/<?= htmlspecialchars($g['file_path']) ?>" class="d-block w-100" alt="<?= htmlspecialchars($g['judul']) ?>">
          <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded p-2">
            <h5><?= htmlspecialchars($g['judul']) ?></h5>
            <p>Diunggah pada <?= htmlspecialchars($g['tanggal_upload']) ?></p>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <button class="carousel-control-prev" type="button" data-bs-target="#galeriCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#galeriCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
      </button>
    </div>
    <?php else: ?>
      <p class="text-center">Belum ada gambar di galeri.</p>
    <?php endif; ?>
  </div>
</section>

<!-- Tentang Sistem -->
<section>
  <div class="container">
    <h2 class="text-center mb-4">Tentang Sistem</h2>
    <div class="row text-center">
      <div class="col-md-4 mb-4">
        <div class="card shadow h-100">
          <div class="card-body">
            <h5 class="card-title text-primary">Admin</h5>
            <p class="card-text">Menambahkan guru dan siswa dengan mudah, serta mengelola data pengguna.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-4">
        <div class="card shadow h-100">
          <div class="card-body">
            <h5 class="card-title text-success">Guru</h5>
            <p class="card-text">Memasukkan nilai siswa dengan antarmuka yang sederhana dan cepat.</p>
          </div>
        </div>
      </div>
      <div class="col-md-4 mb-4">
        <div class="card shadow h-100">
          <div class="card-body">
            <h5 class="card-title text-warning">Siswa</h5>
            <p class="card-text">Melihat nilai mereka sendiri dengan login ke sistem.</p>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer>
  <div class="container">
    <p>&copy; <?= date('Y') ?> Sistem Nilai Siswa. All rights reserved.</p>
  </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Paksa autoplay jika dibutuhkan
var myCarousel = document.querySelector('#galeriCarousel')
if(myCarousel){
  var carousel = new bootstrap.Carousel(myCarousel, {
    interval: 3000, // 3 detik
    ride: 'carousel'
  })
}
</script>
</body>
</html>
