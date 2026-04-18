<?php
declare(strict_types=1);
session_start();
require_once 'koneksi.php';
require_once 'helpers.php';

if (isset($_SESSION['user_id']) && (($_SESSION['role'] ?? '') === 'siswa')) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = trim((string)($_POST['nis'] ?? ''));
    $kelas = trim((string)($_POST['kelas'] ?? ''));

    if ($nis === '' || $kelas === '') {
        $error = 'NIS dan kelas wajib diisi.';
    } elseif (!ctype_digit($nis)) {
        $error = 'NIS harus berupa angka.';
    } else {
        $stmt = $conn->prepare('SELECT nis, kelas FROM siswa WHERE nis = ? AND kelas = ? LIMIT 1');
        if ($stmt) {
            $nisInt = (int)$nis;
            $stmt->bind_param('is', $nisInt, $kelas);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($row = $result->fetch_assoc()) {
                $_SESSION['user_id'] = (int)$row['nis'];
                $_SESSION['kelas'] = $row['kelas'];
                $_SESSION['role'] = 'siswa';

                header('Location: index.php');
                exit();
            }

            $error = 'NIS atau kelas tidak cocok.';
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
    <title>Login Siswa | SMK AL-FALAH</title>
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
                <div class="brand-sub text-white-50">Portal Aspirasi Siswa</div>
            </div>
        </div>

        <div class="hero-kicker"><i class="bi bi-chat-dots-fill"></i> Form Aspirasi Siswa</div>
        <div class="hero-title">Sampaikan laporan sarana sekolah dengan cepat dan rapi.</div>
        <p class="hero-text">
            Akses halaman siswa untuk mengirim aspirasi, melihat histori laporan, status penyelesaian, dan feedback dari admin.
        </p>

        <div class="left-cards">
            <div class="mini-card">
                <div class="mini-icon"><i class="bi bi-person-badge"></i></div>
                <div>
                    <div class="mini-title">Login sederhana</div>
                    <div class="mini-sub">Gunakan NIS dan kelas sesuai data siswa.</div>
                </div>
            </div>
            <div class="mini-card">
                <div class="mini-icon"><i class="bi bi-clock-history"></i></div>
                <div>
                    <div class="mini-title">Histori otomatis</div>
                    <div class="mini-sub">Semua laporan tersimpan dan dapat dipantau kembali.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7 right-panel">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="section-title" style="font-size:2rem;letter-spacing:-.05em;">Login Siswa</h1>
                <p class="section-subtitle mb-0">Masukkan NIS dan kelas.</p>
            </div>
            <a href="login_admin.php" class="btn btn-soft btn-sm"><i class="bi bi-shield-lock me-1"></i>Admin</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">NIS</label>
                <input type="text" name="nis" class="form-control" placeholder="Masukkan NIS" value="<?= e($_POST['nis'] ?? '') ?>" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Kelas</label>
                <input type="text" name="kelas" class="form-control" placeholder="Contoh: XII RPL 1" value="<?= e($_POST['kelas'] ?? '') ?>" required>
            </div>

            <button class="btn btn-primary w-100 py-3">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk ke Dashboard
            </button>
        </form>

        <div class="mt-4 p-4 rounded-4" style="background:linear-gradient(135deg, rgba(37,99,235,.08), rgba(255,255,255,.92)); border:1px solid rgba(226,232,240,.9);">
            <div class="fw-bold mb-1">Contoh data demo</div>
            <div class="text-muted small">NIS: 12345 — Kelas: XII RPL 1</div>
        </div>
    </div>
</div>
</body>
</html>
