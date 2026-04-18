<?php
declare(strict_types=1);
session_start();
require_once 'koneksi.php';
require_once 'helpers.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nis = trim((string)($_POST['nis'] ?? ''));
    $kelas = trim((string)($_POST['kelas'] ?? ''));

    if ($nis === '' || $kelas === '') {
        $error = 'NIS dan kelas wajib diisi.';
    } elseif (!ctype_digit($nis)) {
        $error = 'NIS harus berupa angka.';
    } else {
        $check = $conn->prepare('SELECT nis FROM siswa WHERE nis = ? LIMIT 1');
        if ($check) {
            $nisInt = (int)$nis;
            $check->bind_param('i', $nisInt);
            $check->execute();
            $exists = $check->get_result();

            if ($exists->num_rows > 0) {
                $error = 'NIS sudah terdaftar.';
            } else {
                $stmt = $conn->prepare('INSERT INTO siswa (nis, kelas) VALUES (?, ?)');
                if ($stmt) {
                    $stmt->bind_param('is', $nisInt, $kelas);
                    if ($stmt->execute()) {
                        $success = 'Registrasi berhasil. Silakan login.';
                        $_POST = [];
                    } else {
                        $error = 'Gagal menyimpan data siswa.';
                    }
                    $stmt->close();
                } else {
                    $error = 'Terjadi kesalahan sistem.';
                }
            }

            $check->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register Siswa | SMK AL-FALAH</title>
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
                <div class="brand-sub text-white-50">Registrasi Siswa</div>
            </div>
        </div>

        <div class="hero-kicker"><i class="bi bi-person-plus-fill"></i> Daftar Siswa</div>
        <div class="hero-title">Tambahkan data siswa agar bisa masuk ke portal aspirasi.</div>
        <p class="hero-text">
            Halaman ini membantu menyiapkan data siswa ke tabel `siswa` sehingga bisa login menggunakan NIS dan kelas.
        </p>
    </div>

    <div class="col-lg-7 right-panel">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h1 class="section-title" style="font-size:2rem;letter-spacing:-.05em;">Register Siswa</h1>
                <p class="section-subtitle mb-0">Isi NIS dan kelas.</p>
            </div>
            <a href="login.php" class="btn btn-soft btn-sm"><i class="bi bi-box-arrow-in-right me-1"></i>Login</a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success"><i class="bi bi-check-circle-fill me-2"></i><?= e($success) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">NIS</label>
                <input type="text" name="nis" class="form-control" placeholder="Contoh: 12345" value="<?= e($_POST['nis'] ?? '') ?>" required>
            </div>

            <div class="mb-4">
                <label class="form-label">Kelas</label>
                <input type="text" name="kelas" class="form-control" placeholder="Contoh: XII RPL 1" value="<?= e($_POST['kelas'] ?? '') ?>" required>
            </div>

            <button class="btn btn-primary w-100 py-3">
                <i class="bi bi-save2 me-2"></i>Simpan Data Siswa
            </button>
        </form>
    </div>
</div>
</body>
</html>
