<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Jakarta');
require_once 'koneksi.php';
require_once 'helpers.php';

require_login('siswa');

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('status_meta')) {
    function status_meta(string $status): array
    {
        $map = [
            'Menunggu' => ['label' => 'Menunggu', 'class' => 'badge-warning-soft', 'icon' => 'bi-hourglass-split'],
            'Proses'   => ['label' => 'Proses', 'class' => 'badge-primary-soft', 'icon' => 'bi-gear-wide-connected'],
            'Selesai'  => ['label' => 'Selesai', 'class' => 'badge-success-soft', 'icon' => 'bi-check2-circle'],
        ];

        return $map[$status] ?? $map['Menunggu'];
    }
}

$nis = (int) ($_SESSION['user_id'] ?? 0);
$kelas = (string) ($_SESSION['kelas'] ?? '');
$success = flash_get('success');
$error = flash_get('error');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kirim_pengaduan'])) {
    $lokasi = trim((string) ($_POST['lokasi'] ?? ''));
    $ket = trim((string) ($_POST['ket'] ?? ''));
    $id_kategori = (int) ($_POST['id_kategori'] ?? 0); // ✅ TAMBAHAN PENTING

    $foto = null;
if ($lokasi === '') {
    $error = 'Lokasi tidak boleh kosong.';
} elseif ($ket === '') {
    $error = 'Isi aspirasi tidak boleh kosong.';
} elseif ($id_kategori <= 0) {
    $error = 'Kategori wajib dipilih.';
    } else {
        if (isset($_FILES['foto']) && ($_FILES['foto']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                $error = 'Gagal mengunggah gambar.';
            } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                $error = 'Ukuran gambar maksimal 2MB.';
            } else {
                $imageInfo = @getimagesize($_FILES['foto']['tmp_name']);
                $allowedMime = ['image/jpeg', 'image/png'];
                

                if ($imageInfo === false || !in_array(($imageInfo['mime'] ?? ''), $allowedMime, true)) {
                    $error = 'Format gambar harus JPG atau PNG.';
                } else {
                    $ext = (($imageInfo['mime'] ?? '') === 'image/png') ? 'png' : 'jpg';
                    $foto = 'foto_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

                    if (!is_dir('uploads')) {
                        mkdir('uploads', 0755, true);
                    }

                    if (!move_uploaded_file($_FILES['foto']['tmp_name'], 'uploads/' . $foto)) {
                        $error = 'Gagal menyimpan gambar.';
                        $foto = null;
                    }
                }
            }
        }

        if ($error === '' || $error === null) {
$stmt = $conn->prepare('INSERT INTO input_aspirasi (nis, lokasi, ket, foto) VALUES (?, ?, ?, ?)');
if ($stmt) {
$stmt->bind_param('isss', $nis, $lokasi, $ket, $foto);                if ($stmt->execute()) {
                    flash_set('success', 'Aspirasi berhasil dikirim.');
                    header('Location: index.php');
                    exit();
                }
                $error = 'Gagal mengirim aspirasi.';
                $stmt->close();
            } else {
                $error = 'Terjadi kesalahan sistem.';
            }
        }
    }
}   

$stmt = $conn->prepare("
    SELECT
        ia.id_pelaporan,
        ia.nis,
        ia.lokasi,
        ia.ket,
        ia.created_at,
        s.kelas,
        a.status,
        a.feedback,
        k.ket_kategori
    FROM input_aspirasi ia
    JOIN siswa s ON ia.nis = s.nis
    LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
LEFT JOIN kategori k ON a.id_kategori = k.id_kategori    WHERE ia.nis = ?
    ORDER BY ia.id_pelaporan DESC
");$kategori_options = [];
$kat_res = $conn->query("SELECT id_kategori, ket_kategori FROM kategori ORDER BY ket_kategori ASC");

if ($kat_res) {
    while ($row = $kat_res->fetch_assoc()) {
        $kategori_options[] = $row;
    }
}
$data = [];
if ($stmt) {
    $stmt->bind_param('i', $nis);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $data[] = $row;
    }
    $stmt->close();
}

$total_laporan = count($data);
$total_menunggu = 0;
$total_proses = 0;
$total_selesai = 0;
foreach ($data as $row) {
    $status = (string) ($row['status'] ?? 'Menunggu');
    if ($status === 'Proses') {
        $total_proses++;
    } elseif ($status === 'Selesai') {
        $total_selesai++;
    } else {
        $total_menunggu++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa | SMK AL-FALAH</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root{
            --bg:#f4f7fb;
            --card:#ffffff;
            --text:#0f172a;
            --muted:#64748b;
            --border:#e2e8f0;
            --primary:#2563eb;
            --primary-soft:#eff6ff;
            --success-soft:#ecfdf5;
            --warning-soft:#fffbeb;
            --shadow:0 10px 24px rgba(15,23,42,.06);
            --shadow-hover:0 14px 28px rgba(15,23,42,.08);
        }

        *{box-sizing:border-box}
        html{scroll-behavior:smooth}

        body{
            font-family:'Inter',sans-serif;
            color:var(--text);
            background:
                linear-gradient(rgba(244,247,251,.94), rgba(244,247,251,.94)),
                url('assets/bg-sekolah.jpg') center center / cover no-repeat;
            background-attachment: scroll;
            min-height:100vh;
        }

        body::before{
            content:'';
            position:fixed;
            inset:0;
            background:linear-gradient(135deg, rgba(37,99,235,.04), transparent 45%);
            pointer-events:none;
            z-index:-1;
        }

        .navbar-soft{
            background:rgba(255,255,255,.92);
            border-bottom:1px solid rgba(226,232,240,.9);
            box-shadow:0 6px 18px rgba(15,23,42,.04);
        }

        .page-shell{max-width:1500px}

        .brand-wrap{
            display:flex;
            align-items:center;
            gap:14px;
        }

        .brand-logo{
            width:54px;
            height:54px;
            object-fit:contain;
            border-radius:16px;
            background:#fff;
            padding:8px;
            box-shadow:0 6px 16px rgba(15,23,42,.08);
        }

        .brand-title{
            font-weight:900;
            letter-spacing:-.04em;
            font-size:1rem;
            line-height:1.1;
        }

        .brand-sub{
            color:var(--muted);
            font-size:.85rem;
            margin-top:2px;
        }

        .hero-card,
        .glass-card,
        .stat-card,
        .inline-card{
            background:rgba(255,255,255,.96);
            border:1px solid rgba(226,232,240,.95);
            box-shadow:var(--shadow);
        }

        .hero-card{
            border-radius:32px;
            padding:32px;
            position:relative;
            overflow:hidden;
        }

        .hero-card::after{
            content:'';
            position:absolute;
            inset:auto -120px -120px auto;
            width:260px;
            height:260px;
            background:radial-gradient(circle, rgba(37,99,235,.10), transparent 68%);
            pointer-events:none;
        }

        .hero-card::before{
            content:'';
            position:absolute;
            inset:0;
            background:linear-gradient(135deg, rgba(37,99,235,.03), transparent 45%);
            pointer-events:none;
        }

        .stat-grid{
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:18px;
        }

        .stat-card{
            border-radius:24px;
            padding:22px;
            transition:transform .18s ease, box-shadow .18s ease;
        }

        .stat-card:hover{
            transform:translateY(-2px);
            box-shadow:var(--shadow-hover);
        }

        .stat-label{
            font-size:.78rem;
            text-transform:uppercase;
            letter-spacing:.08em;
            color:var(--muted);
            font-weight:800;
        }

        .stat-value{
            font-size:2rem;
            font-weight:900;
            letter-spacing:-.05em;
            margin-top:8px;
        }

        .stat-note{
            color:var(--muted);
            font-size:.9rem;
            margin-top:4px;
        }

        .card-pad{padding:26px}

        .section-title{
            font-size:1.1rem;
            font-weight:900;
            letter-spacing:-.03em;
            margin:0;
        }

        .section-subtitle{
            color:var(--muted);
            margin:6px 0 0;
            font-size:.95rem;
        }

        .badge-soft{
            display:inline-flex;
            align-items:center;
            gap:8px;
            padding:10px 14px;
            border-radius:999px;
            font-weight:800;
            font-size:.82rem;
            border:1px solid rgba(226,232,240,.95);
            line-height:1;
        }

        .badge-kategori{background:var(--primary-soft);color:#1d4ed8}
        .badge-nis{background:#f8fafc;color:#0f172a}
        .badge-primary-soft{background:var(--primary-soft);color:#1d4ed8}
        .badge-success-soft{background:var(--success-soft);color:#047857}
        .badge-warning-soft{background:var(--warning-soft);color:#b45309}

        .helper-box{
            background:linear-gradient(135deg, rgba(37,99,235,.98), rgba(29,78,216,.98));
            color:#fff;
            border-radius:24px;
            padding:22px;
            box-shadow:0 14px 28px rgba(37,99,235,.16);
        }

        .icon-chip{
            width:46px;
            height:46px;
            display:grid;
            place-items:center;
            border-radius:14px;
            color:#2563eb;
            background:#fff;
            box-shadow:0 8px 18px rgba(15,23,42,.06);
            flex:0 0 auto;
        }

        .table-wrap{
            border:1px solid var(--border);
            border-radius:22px;
            overflow:hidden;
            background:#fff;
            box-shadow:0 8px 20px rgba(15,23,42,.04);
        }

        .table{
            margin:0;
            table-layout:fixed;
        }

        .table thead th{
            background:#f8fafc;
            color:#475569;
            text-transform:uppercase;
            font-size:.72rem;
            letter-spacing:.08em;
            padding:16px 14px;
            border-bottom:1px solid var(--border);
            white-space:nowrap;
        }

        .table tbody td{
            padding:15px 14px;
            vertical-align:middle;
            border-color:#eef2f7;
            font-size:.95rem;
        }

        .table-hover tbody tr:hover{
            background:#fcfdff;
        }

        .alert{
            border-radius:18px;
        }

        .form-label{
            font-weight:800;
            font-size:.8rem;
            color:#334155;
            text-transform:uppercase;
            letter-spacing:.06em;
        }

        .form-control,
        .form-select{
            border-radius:16px;
            border:1px solid var(--border);
            padding:12px 14px;
            background:#fbfdff;
            box-shadow:none;
        }

        .form-control:focus,
        .form-select:focus{
            border-color:var(--primary);
            box-shadow:0 0 0 .22rem rgba(37,99,235,.12);
            background:#fff;
        }

        .btn-primary{
            background:linear-gradient(135deg, #2563eb, #1d4ed8);
            border:none;
            border-radius:16px;
            font-weight:800;
            padding:12px 16px;
            box-shadow:0 10px 18px rgba(37,99,235,.16);
        }

        .btn-primary:hover{
            filter:brightness(1.02);
            box-shadow:0 12px 20px rgba(37,99,235,.18);
        }

        .btn-outline-primary{
            border-radius:14px;
            font-weight:800;
        }

        .btn-dark{
            border-radius:14px;
            font-weight:800;
        }

        @media (max-width: 1199px){
            .stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
        }

        @media (max-width: 767px){
            .table thead th,
            .table tbody td{
                font-size:.9rem;
                padding:12px 10px;
            }

            .hero-card,
            .card-pad{
                padding:20px;
            }
        }

        @media (max-width: 575px){
            .stat-grid{grid-template-columns:1fr}
            .brand-title{font-size:.95rem}
        }
    </style>
</head>
<body>
<nav class="navbar navbar-soft sticky-top py-3">
    <div class="container page-shell">
        <div class="brand-wrap">
            <img src="assets/logo.png" class="brand-logo" alt="Logo SMK AL-FALAH">
            <div>
                <div class="brand-title">SMK AL-FALAH NAGREG</div>
                <div class="brand-sub">Portal Pengaduan</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
            <div class="badge-soft badge-kategori">
                <i class="bi bi-person-badge"></i>
                NIS: <?= e($nis) ?>
            </div>
            <a href="logout.php" class="btn btn-dark btn-sm px-3">
                <i class="bi bi-box-arrow-right me-1"></i>Logout
            </a>
        </div>
    </div>
</nav>

<div class="container page-shell py-4 py-lg-5">
    <div class="hero-card mb-4">
        <div class="row g-4 align-items-center position-relative" style="z-index:1">
            <div class="col-lg-8">
                <div class="badge-soft badge-kategori mb-3">
                    <i class="bi bi-megaphone-fill"></i>
                    Halaman Form Pengaduan Siswa
                </div>
                <h1 class="display-6 fw-bold mb-3" style="letter-spacing:-.05em">
                    Sampaikan pengaduan sarana sekolah dengan cepat, rapi, dan mudah dipantau.
                </h1>
                <p class="section-subtitle fs-6 mb-0">
                    Kirim pengaduan atau masukan terkait sarana dan prasarana sekolah. Setiap laporan tersimpan dengan histori, status, dan feedback dari admin.
                </p>
            </div>
            <div class="col-lg-4">
                <div class="helper-box">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-chip">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Histori otomatis</div>
                            <div class="small opacity-75">Semua laporan Anda tersimpan.</div>
                        </div>
                    </div>
                    <div class="small opacity-75">
                        Pantau progres perbaikan secara langsung dari dashboard ini.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-label">Total Laporan</div>
            <div class="stat-value"><?= (int) $total_laporan ?></div>
            <div class="stat-note">Semua pengaduan yang pernah dikirim</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Menunggu</div>
            <div class="stat-value"><?= (int) $total_menunggu ?></div>
            <div class="stat-note">Belum diproses admin</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proses</div>
            <div class="stat-value"><?= (int) $total_proses ?></div>
            <div class="stat-note">Sedang ditindaklanjuti</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Selesai</div>
            <div class="stat-value"><?= (int) $total_selesai ?></div>
            <div class="stat-note">Sudah diselesaikan</div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="glass-card card-pad mb-4">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                    <div>
                        <h2 class="section-title"><i class="bi bi-send-check text-primary me-2"></i>Buat Pengaduan Baru</h2>
                        <p class="section-subtitle">Tuliskan lokasi dan isi pengaduan dengan jelas agar mudah dipahami admin.</p>
                    </div>
                    <span class="badge-soft badge-kategori"><i class="bi bi-shield-check"></i>Aktif</span>
                </div>

                <?php if ($success): ?>
                    <div class="alert alert-success border-0 fw-semibold shadow-sm">
                        <i class="bi bi-check-circle-fill me-2"></i><?= e($success) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger border-0 fw-semibold shadow-sm">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" autocomplete="off">
                    <div class="mb-3">
                        <label class="form-label">Lokasi Kejadian / Ruangan</label>
                        <input type="text" name="lokasi" class="form-control" placeholder="Contoh: Lab Komputer 2" value="<?= e($_POST['lokasi'] ?? '') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Isi Pengaduan</label>
                        <textarea name="ket" class="form-control" rows="5" placeholder="Ceritakan masalah atau masukan yang ingin disampaikan..." required><?= e($_POST['ket'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
    <label class="form-label">Kategori</label>
    <select name="id_kategori" class="form-select" required>
        <option value="">Pilih kategori</option>
        <?php foreach ($kategori_options as $kat): ?>
            <option value="<?= (int)$kat['id_kategori'] ?>" <?= ((int)($_POST['id_kategori'] ?? 0) === (int)$kat['id_kategori']) ? 'selected' : '' ?>>
                <?= e($kat['ket_kategori']) ?>
            </option>
        <?php endforeach; ?>
    </select>
</div>
                    <div class="mb-4">
                        <label class="form-label">Upload Gambar (Opsional)</label>
                        <input type="file" name="foto" class="form-control" accept="image/jpeg,image/png" onchange="previewImage(event)">
                        <div class="mt-3">
                            <img id="preview" src="#" alt="Preview" style="display:none; max-width:100%; border-radius:16px; border:1px solid #e2e8f0; box-shadow:0 8px 18px rgba(15,23,42,.08);">
                        </div>
                    </div>
                    <button type="submit" name="kirim_pengaduan" class="btn btn-primary w-100 py-3">
                        <i class="bi bi-send me-2"></i>Kirim Pengaduan
                    </button>
                </form>
            </div>

            <div class="glass-card card-pad">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                    <div>
                        <h2 class="section-title"><i class="bi bi-clock-history text-primary me-2"></i>Riwayat Laporan Anda</h2>
                        <p class="section-subtitle">Status, kategori, dan feedback dari admin tampil di sini.</p>
                    </div>
                    <span class="badge-soft badge-kategori"><i class="bi bi-database"></i>Histori</span>
                </div>

                <div class="table-wrap">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Lokasi</th>
                                    <th>Isi Pengaduan</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th>Feedback</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($data)): ?>
                                    <?php foreach ($data as $row): ?>
                                        <?php
                                            $meta = status_meta((string) ($row['status'] ?? 'Menunggu'));
                                            $date = !empty($row['created_at']) ? date('d M Y', strtotime((string) $row['created_at'])) : '-';
                                            $time = !empty($row['created_at']) ? date('H:i', strtotime((string) $row['created_at'])) : '-';
                                        ?>
                                        <tr>
                                            <td style="width:140px">
                                                <div class="fw-bold"><?= e($date) ?></div>
                                                <div class="small text-muted"><?= e($time) ?></div>
                                            </td>
                                            <td style="width:170px"><?= e($row['lokasi']) ?></td>
                                            <td style="min-width:280px"><?= e($row['ket']) ?></td>
                                            <td style="width:170px">
                                                <span class="badge-soft badge-kategori">
                                                    <i class="bi bi-tags"></i><?= e($row['ket_kategori'] ?? 'Belum ditentukan') ?>
                                                </span>
                                            </td>
                                            <td style="width:140px">
                                                <span class="badge-soft <?= e($meta['class']) ?>">
                                                    <i class="bi <?= e($meta['icon']) ?>"></i><?= e($meta['label']) ?>
                                                </span>
                                            </td>
                                            <td style="min-width:260px">
                                                <?php if (!empty($row['feedback'])): ?>
                                                    <?= e($row['feedback']) ?>
                                                <?php else: ?>
                                                    <span class="text-muted">Belum ada feedback</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">Belum ada riwayat laporan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="glass-card card-pad mb-4">
                <h2 class="section-title mb-3"><i class="bi bi-list-ol text-primary me-2"></i>Panduan Singkat</h2>
                <div class="d-grid gap-3">
                    <div class="d-flex gap-3">
                        <div class="icon-chip"><i class="bi bi-1-circle-fill"></i></div>
                        <div>
                            <div class="fw-bold">Tulis detail</div>
                            <div class="small text-muted">Jelaskan masalah dengan jelas dan singkat.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="icon-chip"><i class="bi bi-2-circle-fill"></i></div>
                        <div>
                            <div class="fw-bold">Kirim laporan</div>
                            <div class="small text-muted">Pengaduan Anda akan diproses melalui dashboard admin.</div>
                        </div>
                    </div>
                    <div class="d-flex gap-3">
                        <div class="icon-chip"><i class="bi bi-3-circle-fill"></i></div>
                        <div>
                            <div class="fw-bold">Pantau status</div>
                            <div class="small text-muted">Lihat feedback dan progres perbaikan.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="hero-card">
                <div class="badge-soft badge-kategori mb-3"><i class="bi bi-lightning-charge-fill"></i>Info</div>
                <h3 class="h5 fw-bold mb-2">Pengaduan Sekolah</h3>
                <p class="text-muted mb-0">
                    Sampaikan pengaduan sekolah dengan mudah dan pantau statusnya secara langsung.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
function previewImage(event) {
    const input = event.target;
    const preview = document.getElementById('preview');

    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.src = '#';
        preview.style.display = 'none';
    }
}
</script>
</body>
</html>