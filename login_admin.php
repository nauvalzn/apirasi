<?php
declare(strict_types=1);
session_start();
require_once 'koneksi.php';
require_once 'helpers.php';

if (isset($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'admin')) {
    header('Location: admin.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = trim((string)($_POST['password'] ?? ''));

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT username, password FROM admin WHERE username = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                $stored = (string)$row['password'];
                $ok = password_verify($password, $stored) || hash_equals($stored, md5($password));

                if ($ok) {
                    $_SESSION['user_id'] = $row['username'];
                    $_SESSION['role'] = 'admin';
                    $_SESSION['username'] = $row['username'];

                    header('Location: admin.php');
                    exit();
                }
            }

            $error = 'Username atau password salah.';
            $stmt->close();
        } else {
            $error = 'Terjadi kesalahan sistem.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin | SMK AL-FALAH</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-body">
<div class="auth-shell row g-0">
    <div class="col-lg-5 left-panel">
        <div class="brand-wrap mb-4">
            <img src="assets/logo.png" class="brand-logo" alt="Logo">
            <div>
                <div class="brand-title">SMK AL-FALAH</div>
                <div class="brand-sub text-white-50">Panel Umpan Balik Aspirasi</div>
            </div>
        </div>

        <div class="hero-kicker"><i class="bi bi-shield-lock-fill"></i> Dashboard Admin</div>
        <div class="hero-title">Kelola aspirasi, status penyelesaian, dan feedback siswa.</div>
        <p class="hero-text">
            Filter laporan berdasarkan tanggal, bulan, siswa, kategori, dan status. Update cepat langsung dari panel admin.
        </p>

        <div class="left-cards">
            <div class="mini-card">
                <div class="mini-icon"><i class="bi bi-funnel"></i></div>
                <div>
                    <div class="mini-title">Filter lengkap</div>
                    <div class="mini-sub">Per tanggal, per bulan, per siswa, dan per kategori.</div>
                </div>
            </div>
            <div class="mini-card">
                <div class="mini-icon"><i class="bi bi-gear-wide-connected"></i></div>
                <div>
                    <div class="mini-title">Kelola data</div>
                    <div class="mini-sub">Ubah status dan feedback pada satu tempat.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7 right-panel">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="section-title" style="font-size:2rem;letter-spacing:-.05em;">Login Admin</h1>
                <p class="section-subtitle mb-0">Masukkan username dan password.</p>
            </div>
            <a href="login.php" class="btn btn-soft btn-sm"><i class="bi bi-person me-1"></i>Siswa</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Masukkan password" required>
            </div>

            <button class="btn btn-primary w-100 py-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Dashboard Admin
            </button>
        </form>

        <div class="mt-4 p-4 rounded-4" style="background:linear-gradient(135deg, rgba(37,99,235,.08), rgba(255,255,255,.92)); border:1px solid rgba(226,232,240,.9);">
            <div class="fw-bold mb-1">Akun demo admin</div>
            <div class="text-muted small">Username: admin — Password: admin123</div>
        </div>
    </div>
</div>
</body>
</html>
