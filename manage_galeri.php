<?php
session_start();
require 'koneksi.php';

// Pastikan hanya admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = "";

// === Hapus Gambar ===
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];

    // ambil file_path
    $get = $conn->prepare("SELECT file_path FROM galeri WHERE id = ?");
    $get->bind_param("i", $id);
    $get->execute();
    $res = $get->get_result();
    if ($row = $res->fetch_assoc()) {
        $file = "uploads/" . $row['file_path'];
        if (file_exists($file)) unlink($file);
    }

    $del = $conn->prepare("DELETE FROM galeri WHERE id = ?");
    $del->bind_param("i", $id);
    $del->execute();
    $message = "✅ Data galeri berhasil dihapus!";
}

// === Proses Edit ===
if (isset($_POST['edit_galeri'])) {
    $id = (int)$_POST['id_edit'];
    $judul = trim($_POST['judul_edit']);

    // Jika ada file baru
    if (!empty($_FILES['file_gambar_edit']['name'])) {
        $tmp_name = $_FILES['file_gambar_edit']['tmp_name'];
        $nama_file = basename($_FILES['file_gambar_edit']['name']);
        $target_dir = "uploads/";
        $target_file = $target_dir . $nama_file;
        $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];

        if (in_array($ext, $allowed) && $_FILES['file_gambar_edit']['size'] <= 2*1024*1024) {
            // Hapus file lama
            $get = $conn->prepare("SELECT file_path FROM galeri WHERE id = ?");
            $get->bind_param("i", $id);
            $get->execute();
            $res = $get->get_result();
            if ($row = $res->fetch_assoc()) {
                $file = "uploads/" . $row['file_path'];
                if (file_exists($file)) unlink($file);
            }

            move_uploaded_file($tmp_name, $target_file);
            $stmt = $conn->prepare("UPDATE galeri SET judul = ?, file_path = ? WHERE id = ?");
            $stmt->bind_param("ssi", $judul, $nama_file, $id);
            $stmt->execute();
            $message = "✅ Data galeri berhasil diupdate!";
        } else {
            $message = "❌ File tidak valid (maks 2MB, tipe jpg/png/gif).";
        }
    } else {
        $stmt = $conn->prepare("UPDATE galeri SET judul = ? WHERE id = ?");
        $stmt->bind_param("si", $judul, $id);
        $stmt->execute();
        $message = "✅ Judul galeri berhasil diupdate!";
    }
}

// === Upload Gambar Baru ===
if (isset($_POST['upload'])) {
    $judul = trim($_POST['judul']);
    $tanggal = date('Y-m-d');

    if (!empty($_FILES['file_gambar']['name'])) {
        $tmp_name = $_FILES['file_gambar']['tmp_name'];
        $nama_file = basename($_FILES['file_gambar']['name']);
        $target_dir = "uploads/";
        $target_file = $target_dir . $nama_file;
        $ext = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','gif'];

        if (in_array($ext, $allowed) && $_FILES['file_gambar']['size'] <= 2*1024*1024) {
            if (move_uploaded_file($tmp_name, $target_file)) {
                $stmt = $conn->prepare("INSERT INTO galeri (judul, file_path, tanggal_upload) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $judul, $nama_file, $tanggal);
                $stmt->execute();
                $message = "✅ Gambar berhasil diupload!";
            } else {
                $message = "❌ Gagal memindahkan file.";
            }
        } else {
            $message = "❌ File tidak valid (maks 2MB, tipe jpg/png/gif).";
        }
    } else {
        $message = "❌ Silakan pilih file gambar.";
    }
}

// === Pagination & Search ===
$per_page = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$start = ($page - 1) * $per_page;

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$where = "";
if ($search !== "") {
    $where = "WHERE judul LIKE ?";
    $stmt_count = $conn->prepare("SELECT COUNT(*) FROM galeri $where");
    $like = "%$search%";
    $stmt_count->bind_param("s", $like);
    $stmt_count->execute();
    $stmt_count->bind_result($total_rows);
    $stmt_count->fetch();
    $stmt_count->close();

    $stmt_data = $conn->prepare("SELECT * FROM galeri $where ORDER BY tanggal_upload DESC LIMIT ?, ?");
    $stmt_data->bind_param("sii", $like, $start, $per_page);
} else {
    $count_res = $conn->query("SELECT COUNT(*) as cnt FROM galeri");
    $total_rows = $count_res->fetch_assoc()['cnt'];
    $stmt_data = $conn->prepare("SELECT * FROM galeri ORDER BY tanggal_upload DESC LIMIT ?, ?");
    $stmt_data->bind_param("ii", $start, $per_page);
}

$stmt_data->execute();
$data = $stmt_data->get_result();
$galeri = [];
while ($row = $data->fetch_assoc()) {
    $galeri[] = $row;
}
$total_pages = ceil($total_rows / $per_page);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Galeri</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <h2 class="mb-3">Manajemen Galeri</h2>
  <?php if ($message): ?>
    <div class="alert alert-info"><?= $message ?></div>
  <?php endif; ?>

  <!-- Form Upload -->
  <form action="" method="POST" enctype="multipart/form-data" class="card p-3 mb-4 shadow-sm">
    <h5>Upload Gambar Baru</h5>
    <div class="mb-2">
      <label class="form-label">Judul</label>
      <input type="text" name="judul" class="form-control" required>
    </div>
    <div class="mb-2">
      <label class="form-label">File Gambar</label>
      <input type="file" name="file_gambar" class="form-control" accept="image/*" required>
      <small class="text-muted">Maks 2MB (jpg/png/gif)</small>
    </div>
    <button type="submit" name="upload" class="btn btn-primary">Upload</button>
    <a href="admin.php" class="btn btn-secondary">Kembali</a>
  </form>

  <!-- Search -->
  <form class="d-flex mb-3">
    <input type="text" name="q" class="form-control me-2" placeholder="Cari judul..." value="<?= htmlspecialchars($search) ?>">
    <button class="btn btn-outline-primary">Cari</button>
  </form>

  <!-- Tabel Data -->
  <div class="card shadow-sm">
    <div class="card-header">Daftar Galeri</div>
    <div class="table-responsive">
      <table class="table table-bordered table-hover m-0">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Judul</th>
            <th>Gambar</th>
            <th>Tanggal Upload</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($galeri) > 0): ?>
            <?php foreach($galeri as $g): ?>
              <tr>
                <td><?= $g['id'] ?></td>
                <td><?= htmlspecialchars($g['judul']) ?></td>
                <td><img src="uploads/<?= htmlspecialchars($g['file_path']) ?>" style="height:60px"></td>
                <td><?= $g['tanggal_upload'] ?></td>
                <td>
                  <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $g['id'] ?>">Edit</button>
                  <a href="?hapus=<?= $g['id'] ?>" onclick="return confirm('Yakin hapus data ini?')" class="btn btn-sm btn-danger">Hapus</a>
                </td>
              </tr>

              <!-- Modal Edit -->
              <div class="modal fade" id="editModal<?= $g['id'] ?>" tabindex="-1">
                <div class="modal-dialog">
                  <form method="POST" enctype="multipart/form-data" class="modal-content">
                    <div class="modal-header bg-warning">
                      <h5 class="modal-title">Edit Galeri</h5>
                      <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                      <input type="hidden" name="id_edit" value="<?= $g['id'] ?>">
                      <div class="mb-3">
                        <label class="form-label">Judul</label>
                        <input type="text" name="judul_edit" class="form-control" value="<?= htmlspecialchars($g['judul']) ?>" required>
                      </div>
                      <div class="mb-3">
                        <label class="form-label">Ganti Gambar (opsional)</label>
                        <input type="file" name="file_gambar_edit" class="form-control" accept="image/*">
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="submit" name="edit_galeri" class="btn btn-warning">Simpan</button>
                    </div>
                  </form>
                </div>
              </div>

            <?php endforeach; ?>
          <?php else: ?>
            <tr><td colspan="5" class="text-center">Belum ada data.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Pagination -->
  <nav class="mt-3">
    <ul class="pagination justify-content-center">
      <?php for($i=1;$i<=$total_pages;$i++): ?>
        <li class="page-item <?= ($i==$page?'active':'') ?>">
          <a class="page-link" href="?page=<?= $i ?>&q=<?= urlencode($search) ?>"><?= $i ?></a>
        </li>
      <?php endfor; ?>
    </ul>
  </nav>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
