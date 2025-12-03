<?php
session_start();
require_once 'koneksi.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Proses tambah guru
if (isset($_POST['tambah_guru'])) {
    $nama = $_POST['nama'];
    $nip = $_POST['nip'];
    $mapel = $_POST['mapel'];

    // 1. Insert ke tabel guru
    $stmt = $conn->prepare("INSERT INTO guru (nama, nip, mapel) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $nama, $nip, $mapel);
    $stmt->execute();

    // Ambil id guru terakhir
    $guru_id = $conn->insert_id;

    // 2. Buat akun login untuk guru
    $username = strtolower($nip); // contoh: username pakai NIP
    $password_default = password_hash('123456', PASSWORD_DEFAULT); // default password
    $role = 'guru';

    $stmtUser = $conn->prepare("INSERT INTO users (username, password, role, guru_id) VALUES (?, ?, ?, ?)");
    $stmtUser->bind_param("sssi", $username, $password_default, $role, $guru_id);
    $stmtUser->execute();

    header("Location: admin.php");
    exit;
}

// Ambil nomor absen terbesar
$result = $conn->query("SELECT MAX(nomor) AS max_nomor FROM siswa");
$rowMax = $result->fetch_assoc();
$nextNomor = ($rowMax['max_nomor'] ?? 0) + 1;


// Proses update siswa
if (isset($_POST['update_siswa'])) {
    $nomor = $_POST['nomor_edit'];
    $nis = $_POST['nis_edit'];
    $nama = $_POST['nama_edit'];
    $jk = $_POST['jk_edit'];

    // Update tabel siswa
    $stmt = $conn->prepare("UPDATE siswa SET nis=?, nama=?, jenis_kelamin=? WHERE nomor=?");
    $stmt->bind_param("sssi", $nis, $nama, $jk, $nomor);
    $stmt->execute();

    // Update username di tabel users berdasarkan siswa_nomor
    $stmt2 = $conn->prepare("UPDATE users SET username=? WHERE siswa_nomor=?");
    $stmt2->bind_param("si", $nis, $nomor); // username = nis
    $stmt2->execute();

    header("Location: admin.php");
    exit;
}


// Proses update guru
if (isset($_POST['update_guru'])) {
    $id = $_POST['id_edit'];
    $nama = $_POST['nama_edit_guru'];
    $nip = $_POST['nip_edit_guru'];
    $mapel = $_POST['mapel_edit_guru'];

    // Update tabel guru
    $stmt = $conn->prepare("UPDATE guru SET nama=?, nip=?, mapel=? WHERE id=?");
    $stmt->bind_param("sssi", $nama, $nip, $mapel, $id);
    $stmt->execute();

    // Update username di tabel users berdasarkan guru_id
    $stmt2 = $conn->prepare("UPDATE users SET username=? WHERE guru_id=?");
    $stmt2->bind_param("si", $nip, $id); // username = NIP guru
    $stmt2->execute();

    header("Location: admin.php");
    exit;
}




// Ambil data siswa dan guru
$siswa = $conn->query("SELECT * FROM siswa");
$guru = $conn->query("SELECT * FROM guru");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin - Data Siswa dan Guru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
    <h3>Dashboard Admin</h3>
    <div class="d-flex align-items-center">
        <button class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#modalSiswa">+ Tambah Siswa</button>
        <button class="btn btn-success me-2" data-bs-toggle="modal" data-bs-target="#modalGuru">+ Tambah Guru</button>
        <a href="logout.php" class="btn btn-danger">Logout</a>
        <a href="manage_galeri.php" class="btn btn-info">Kelola Galeri</a>

    </div>
</div>


    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            Data Siswa
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Nomor</th>
            <th>NIS</th>
            <th>Nama</th>
            <th>Jenis Kelamin</th>
            <th>Aksi</th> <!-- Tambah kolom aksi -->
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $siswa->fetch_assoc()): ?>
            <tr>
                <td><?= $row['nomor'] ?></td>
                <td><?= $row['nis'] ?></td>
                <td><?= $row['nama'] ?></td>
                <td><?= $row['jenis_kelamin'] == 'L' ? 'Laki-laki' : 'Perempuan' ?></td>
                <td>
                    <!-- Tombol Edit -->
                    <button 
                        class="btn btn-sm btn-warning btn-edit-siswa"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditSiswa"
                        data-nomor="<?= $row['nomor'] ?>"
                        data-nis="<?= $row['nis'] ?>"
                        data-nama="<?= $row['nama'] ?>"
                        data-jk="<?= $row['jenis_kelamin'] ?>">
                        Edit
                    </button>
                    
                    <!-- Tombol Hapus -->
                    <a href="hapus_siswa.php?nomor=<?= $row['nomor'] ?>" 
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Yakin ingin menghapus siswa ini?');">
                        Hapus
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white">
            Data Guru
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>ID</th>
            <th>Nama</th>
            <th>NIP</th>
            <th>Mata Pelajaran</th>
            <th>Aksi</th> <!-- Kolom baru -->
        </tr>
    </thead>
    <tbody>
        <?php while ($row = $guru->fetch_assoc()): ?>
            <tr>
                <td><?= $row['id'] ?></td>
                <td><?= $row['nama'] ?></td>
                <td><?= $row['nip'] ?></td>
                <td><?= $row['mapel'] ?></td>
                <td>
                    <!-- Tombol Edit -->
                    <button 
                        class="btn btn-sm btn-warning btn-edit-guru"
                        data-bs-toggle="modal"
                        data-bs-target="#modalEditGuru"
                        data-id="<?= $row['id'] ?>"
                        data-nama="<?= $row['nama'] ?>"
                        data-nip="<?= $row['nip'] ?>"
                        data-mapel="<?= $row['mapel'] ?>">
                        Edit
                    </button>

                    <!-- Tombol Hapus -->
                    <a href="hapus_guru.php?id=<?= $row['id'] ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Yakin ingin menghapus guru ini?');">
                       Hapus
                    </a>
                </td>
            </tr>
        <?php endwhile; ?>
    </tbody>
</table>

        </div>
    </div>
</div>

<!-- Modal Tambah Siswa -->
<div class="modal fade" id="modalSiswa" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" action="proses_tambah_siswa.php" class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Tambah Siswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <!-- Nomor absen otomatis -->
        <div class="mb-3">
          <label class="form-label">Nomor Absen</label>
          <input type="text" name="nomor" class="form-control" value="<?= $nextNomor ?>" readonly>
          <small class="text-muted">Nomor absen otomatis terisi</small>
        </div>

        <!-- NIS sebagai username -->
        <div class="mb-3">
          <label class="form-label">NIS</label>
          <input type="text" name="nis" class="form-control" required>
          <small class="text-muted">NIS juga digunakan sebagai username login</small>
        </div>

        <!-- Nama -->
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control" required>
        </div>

        <!-- Jenis Kelamin -->
        <div class="mb-3">
          <label class="form-label">Jenis Kelamin</label>
          <select name="jenis_kelamin" class="form-select" required>
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
          </select>
        </div>

        <!-- Password -->
        <div class="mb-3">
          <label class="form-label">Password Login</label>
          <input type="password" name="password_siswa" class="form-control" required>
          <small class="text-muted">Password untuk akun login siswa</small>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" name="tambah_siswa" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>


<!-- Modal Tambah Guru -->
<div class="modal fade" id="modalGuru" tabindex="-1">
  <div class="modal-dialog">
    <!-- arahkan ke file proses_tambah_guru.php -->
    <form method="POST" action="proses_tambah_guru.php" class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title">Tambah Guru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">NIP</label>
          <input type="text" name="nip" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mata Pelajaran</label>
          <input type="text" name="mapel" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Password Login</label>
          <input type="password" name="password_guru" class="form-control" required>
          <small class="text-muted">Password untuk akun login guru</small>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="tambah_guru" class="btn btn-success">Simpan</button>
      </div>
    </form>
  </div>
</div>



<!-- Modal Edit Siswa -->
<div class="modal fade" id="modalEditSiswa" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title">Edit Siswa</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="nomor_edit" id="edit_nomor">
        <div class="mb-3">
          <label class="form-label">NIS</label>
          <input type="text" name="nis_edit" id="edit_nis" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama_edit" id="edit_nama" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Jenis Kelamin</label>
          <select name="jk_edit" id="edit_jk" class="form-select" required>
            <option value="L">Laki-laki</option>
            <option value="P">Perempuan</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="update_siswa" class="btn btn-warning">Update</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Edit Guru -->
<div class="modal fade" id="modalEditGuru" tabindex="-1">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <div class="modal-header bg-warning text-white">
        <h5 class="modal-title">Edit Guru</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id_edit" id="edit_id_guru">
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input type="text" name="nama_edit_guru" id="edit_nama_guru" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">NIP</label>
          <input type="text" name="nip_edit_guru" id="edit_nip_guru" class="form-control" required>
        </div>
        <div class="mb-3">
          <label class="form-label">Mata Pelajaran</label>
          <input type="text" name="mapel_edit_guru" id="edit_mapel_guru" class="form-control" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" name="update_guru" class="btn btn-warning">Update</button>
      </div>
    </form>
  </div>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.btn-edit-siswa').forEach(btn => {
  btn.addEventListener('click', function() {
    document.getElementById('edit_nomor').value = this.dataset.nomor;
    document.getElementById('edit_nis').value = this.dataset.nis;
    document.getElementById('edit_nama').value = this.dataset.nama;
    document.getElementById('edit_jk').value = this.dataset.jk;
  });
});
</script>
<script>
document.querySelectorAll('.btn-edit-guru').forEach(btn => {
  btn.addEventListener('click', function() {
    document.getElementById('edit_id_guru').value = this.dataset.id;
    document.getElementById('edit_nama_guru').value = this.dataset.nama;
    document.getElementById('edit_nip_guru').value = this.dataset.nip;
    document.getElementById('edit_mapel_guru').value = this.dataset.mapel;
  });
});
</script>

</body>
</html>
