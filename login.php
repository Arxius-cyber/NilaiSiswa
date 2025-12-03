<?php
session_start();
require_once 'koneksi.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Karena username pada tabel users untuk siswa = NIS, guru = NIP, admin = username
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $input);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            if ($user['role'] === 'siswa') {
                $_SESSION['siswa_nomor'] = $user['siswa_nomor'] ?? null;
                header("Location: siswa.php");
                exit;

            } elseif ($user['role'] === 'guru') {
                $_SESSION['guru_id'] = $user['guru_id'] ?? null;
                if (!empty($_SESSION['guru_id'])) {
                    $stmt2 = $conn->prepare("SELECT * FROM guru WHERE id = ?");
                    $stmt2->bind_param("i", $_SESSION['guru_id']);
                    $stmt2->execute();
                    $guru = $stmt2->get_result()->fetch_assoc();
                    if ($guru) {
                        $_SESSION['guru_nama'] = $guru['nama'];
                        $_SESSION['guru_mapel'] = $guru['mapel'];
                        header("Location: guru.php");
                        exit;
                    } else {
                        $error = "Data guru tidak ditemukan.";
                    }
                } else {
                    $error = "ID guru tidak ditemukan.";
                }

            } elseif ($user['role'] === 'admin') {
                header("Location: admin.php");
                exit;

            } else {
                $error = "Role tidak valid.";
            }

        } else {
            $error = "Password salah.";
        }
    } else {
        $error = "Akun tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login Pengguna</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      background: linear-gradient(135deg, #6f42c1, #20c997);
      min-height: 100vh;
      display: flex;
      justify-content: center;
      align-items: center;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }
    .login-card {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0,0,0,0.2);
      padding: 40px;
      width: 100%;
      max-width: 420px;
      animation: fadeIn 0.5s ease-in-out;
    }
    .login-card h2 {
      margin-bottom: 30px;
      font-weight: bold;
      text-align: center;
      color: #343a40;
    }
    @keyframes fadeIn {
      from {opacity: 0; transform: translateY(-20px);}
      to {opacity: 1; transform: translateY(0);}
    }
    .form-control:focus {
      border-color: #20c997;
      box-shadow: 0 0 0 0.2rem rgba(32,201,151,.25);
    }
  </style>
</head>
<body>
  <div class="login-card">
    <h2>Login Pengguna</h2>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Masukkan NIS (Siswa) atau NIP (Guru) atau Username Admin</label>
        <input type="text" name="username" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button type="submit" class="btn btn-success w-100">Login</button>
    </form>
    <div class="text-center mt-3">
      <a href="landing.php" class="text-decoration-none">← Kembali ke Halaman Utama</a>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
