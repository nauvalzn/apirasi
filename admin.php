<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: login.php");
    exit();
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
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

if (!function_exists('fetch_single_int')) {
    function fetch_single_int(mysqli $conn, string $sql): int
    {
        $res = $conn->query($sql);
        if (!$res) {
            return 0;
        }
        $row = $res->fetch_row();
        return isset($row[0]) ? (int)$row[0] : 0;
    }
}

if (!function_exists('short_text')) {
    function short_text(string $text, int $length = 80): string
    {
        if (function_exists('mb_strimwidth')) {
            return mb_strimwidth($text, 0, $length, '...');
        }
        return strlen($text) > $length ? substr($text, 0, $length) . '...' : $text;
    }
}

$admin_name = $_SESSION['user_id'];
$success = '';
$error = '';
$selected_id = (int)($_GET['id'] ?? 0);

if (isset($_GET['success'])) {
    $success = 'Respon berhasil disimpan.';
}

/*
|--------------------------------------------------------------------------
| SIMPAN / UPDATE RESPON
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_respon'])) {
    $id_pelaporan = (int)($_POST['id_pelaporan'] ?? 0);
    $id_kategori   = (int)($_POST['id_kategori'] ?? 0);
    $status        = trim($_POST['status'] ?? 'Menunggu');
    $feedback      = trim($_POST['feedback'] ?? '');

    $allowed_status = ['Menunggu', 'Proses', 'Selesai'];

    if ($id_pelaporan <= 0) {
        $error = 'Data laporan tidak valid.';
    } elseif ($id_kategori <= 0) {
        $error = 'Kategori wajib dipilih.';
    } elseif (!in_array($status, $allowed_status, true)) {
        $error = 'Status tidak valid.';
    } else {
        $cek = $conn->prepare("SELECT id_aspirasi FROM aspirasi WHERE id_pelaporan = ?");
        $cek->bind_param("i", $id_pelaporan);
        $cek->execute();
        $hasil = $cek->get_result();

        if ($hasil && $hasil->num_rows > 0) {
            $stmt = $conn->prepare("
                UPDATE aspirasi
                SET id_kategori = ?, status = ?, feedback = ?
                WHERE id_pelaporan = ?
            ");
            $stmt->bind_param("issi", $id_kategori, $status, $feedback, $id_pelaporan);
        } else {
            $stmt = $conn->prepare("
                INSERT INTO aspirasi (id_pelaporan, id_kategori, status, feedback)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param("iiss", $id_pelaporan, $id_kategori, $status, $feedback);
        }

        if ($stmt->execute()) {
            $stmt->close();
            $cek->close();
            header("Location: admin.php?id=" . $id_pelaporan . "&success=1");
            exit();
        } else {
            $error = 'Gagal menyimpan respon.';
        }

        $stmt->close();
        $cek->close();
    }
}

/*
|--------------------------------------------------------------------------
| DATA KATEGORI
|--------------------------------------------------------------------------
*/
$kategori_result = $conn->query("SELECT id_kategori, ket_kategori FROM kategori ORDER BY ket_kategori ASC");
$kategori_options = [];
if ($kategori_result) {
    while ($kat = $kategori_result->fetch_assoc()) {
        $kategori_options[] = $kat;
    }
}

/*
|--------------------------------------------------------------------------
| LIST AGENDA / LAPORAN
|--------------------------------------------------------------------------
*/
$list_sql = "
    SELECT
        ia.id_pelaporan,
        ia.nis,
        ia.lokasi,
        ia.ket,
        ia.created_at,
        s.kelas,
        COALESCE(a.id_kategori, 0) AS current_id_kategori,
        COALESCE(k.ket_kategori, '-') AS current_kategori,
        COALESCE(a.status, 'Menunggu') AS status,
        a.feedback
    FROM input_aspirasi ia
    INNER JOIN siswa s ON ia.nis = s.nis
    LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
    LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
    ORDER BY ia.id_pelaporan DESC
";

$list_result = $conn->query($list_sql);
if (!$list_result) {
    die('Gagal mengambil data daftar aspirasi.');
}

/*
|--------------------------------------------------------------------------
| DATA TERPILIH
|--------------------------------------------------------------------------
*/
$selected = null;
if ($selected_id > 0) {
    $stmt_selected = $conn->prepare("
        SELECT
            ia.id_pelaporan,
            ia.nis,
            ia.lokasi,
            ia.ket,
            ia.created_at,
            s.kelas,
            COALESCE(a.id_kategori, 0) AS current_id_kategori,
            COALESCE(k.ket_kategori, '-') AS current_kategori,
            COALESCE(a.status, 'Menunggu') AS status,
            COALESCE(a.feedback, '') AS feedback
        FROM input_aspirasi ia
        INNER JOIN siswa s ON ia.nis = s.nis
        LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan
        LEFT JOIN kategori k ON a.id_kategori = k.id_kategori
        WHERE ia.id_pelaporan = ?
        LIMIT 1
    ");
    $stmt_selected->bind_param("i", $selected_id);
    $stmt_selected->execute();
    $selected = $stmt_selected->get_result()->fetch_assoc();
    $stmt_selected->close();
}

/*
|--------------------------------------------------------------------------
| STATISTIK
|--------------------------------------------------------------------------
*/
$total_laporan = fetch_single_int($conn, 'SELECT COUNT(*) FROM input_aspirasi');
$total_menunggu = fetch_single_int($conn, "SELECT COUNT(*) FROM input_aspirasi ia LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan WHERE COALESCE(a.status, 'Menunggu') = 'Menunggu'");
$total_proses   = fetch_single_int($conn, "SELECT COUNT(*) FROM input_aspirasi ia INNER JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan WHERE a.status = 'Proses'");
$total_selesai  = fetch_single_int($conn, "SELECT COUNT(*) FROM input_aspirasi ia INNER JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan WHERE a.status = 'Selesai'");

/*
|--------------------------------------------------------------------------
| TANGGAL
|--------------------------------------------------------------------------
*/
setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'indonesian');
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin | SMK AL-FALAH</title>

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
    --shadow:0 18px 50px rgba(15,23,42,.08);
    --radius:26px;
}

*{box-sizing:border-box}
body{
    font-family:'Inter',sans-serif;
    color:var(--text);
    background:
        radial-gradient(circle at top left, rgba(37,99,235,.10), transparent 30%),
        radial-gradient(circle at bottom right, rgba(16,185,129,.08), transparent 28%),
        var(--bg);
}

.navbar-soft{
    background:rgba(255,255,255,.82);
    backdrop-filter:blur(16px);
    border-bottom:1px solid rgba(226,232,240,.75);
}

.page-shell{max-width:1480px}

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
    box-shadow:0 6px 18px rgba(15,23,42,.08);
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
    background:rgba(255,255,255,.92);
    backdrop-filter:blur(14px);
    border:1px solid rgba(226,232,240,.92);
    box-shadow:var(--shadow);
}

.hero-card{
    border-radius:32px;
    padding:32px;
    position:relative;
    overflow:hidden;
}
.hero-card::after{
    content:"";
    position:absolute;
    inset:auto -120px -120px auto;
    width:280px;
    height:280px;
    background:radial-gradient(circle, rgba(37,99,235,.12), transparent 68%);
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
    transition:.25s ease;
}
.stat-card:hover{transform:translateY(-3px)}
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
}
.badge-kategori{
    background:var(--primary-soft);
    color:#1d4ed8;
}
.badge-nis{
    background:#f8fafc;
    color:#0f172a;
}
.badge-primary-soft{
    background:var(--primary-soft);
    color:#1d4ed8;
}
.badge-success-soft{
    background:var(--success-soft);
    color:#047857;
}
.badge-warning-soft{
    background:var(--warning-soft);
    color:#b45309;
}

.helper-box{
    background:linear-gradient(135deg, rgba(37,99,235,.98), rgba(29,78,216,.98));
    color:#fff;
    border-radius:24px;
    padding:22px;
    box-shadow:0 18px 36px rgba(37,99,235,.16);
}
.icon-chip{
    width:46px;
    height:46px;
    display:grid;
    place-items:center;
    border-radius:14px;
    color:#2563eb;
    box-shadow:0 10px 24px rgba(15,23,42,.08);
}

.table-wrap{
    border:1px solid var(--border);
    border-radius:22px;
    overflow:hidden;
    background:#fff;
}
.table{
    margin:0;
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

.inline-card{
    border-radius:28px;
    padding:26px;
    position:sticky;
    top:92px;
    overflow:hidden;
}
.inline-card::before{
    content:"";
    position:absolute;
    inset:0 auto auto 0;
    width:100%;
    height:8px;
    background:linear-gradient(90deg, #2563eb, #60a5fa, #22c55e);
}
.inline-title{
    font-size:1.05rem;
    font-weight:900;
    letter-spacing:-.03em;
    margin-bottom:8px;
}
.mono-chip{
    display:inline-flex;
    align-items:center;
    gap:8px;
    padding:10px 14px;
    border-radius:999px;
    background:#0f172a;
    color:#fff;
    font-weight:800;
    font-size:.82rem;
}
.detail-list{
    display:grid;
    gap:12px;
    margin-top:18px;
}
.detail-row{
    padding:12px 14px;
    border-radius:16px;
    background:#f8fafc;
    border:1px solid #eef2f7;
}
.detail-label{
    font-size:.72rem;
    text-transform:uppercase;
    letter-spacing:.08em;
    color:var(--muted);
    font-weight:800;
}
.detail-value{
    margin-top:4px;
    font-weight:700;
    line-height:1.5;
    word-break:break-word;
}

.form-label{
    font-weight:800;
    font-size:.8rem;
    color:#334155;
    text-transform:uppercase;
    letter-spacing:.06em;
}
.form-control, .form-select{
    border-radius:16px;
    border:1px solid var(--border);
    padding:12px 14px;
    background:#fbfdff;
}
.form-control:focus, .form-select:focus{
    border-color:var(--primary);
    box-shadow:0 0 0 .25rem rgba(37,99,235,.12);
    background:#fff;
}
.btn-primary{
    background:linear-gradient(135deg, #2563eb, #1d4ed8);
    border:none;
    border-radius:16px;
    font-weight:800;
    padding:12px 16px;
}
.btn-outline-primary{
    border-radius:14px;
    font-weight:800;
}
.btn-dark{
    border-radius:14px;
    font-weight:800;
}
.empty-panel{
    border:1px dashed #cbd5e1;
    border-radius:20px;
    padding:26px;
    text-align:center;
    color:var(--muted);
    background:#fafcff;
}

.alert{
    border-radius:18px;
}

@media (max-width: 1199px){
    .stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width: 991px){
    .inline-card{position:static}
}
@media (max-width: 575px){
    .hero-card, .card-pad{padding:20px}
    .stat-grid{grid-template-columns:1fr}
}
</style>
</head>
<body>

<nav class="navbar navbar-soft sticky-top py-3">
    <div class="container page-shell">
        <div class="brand-wrap">
            <img src="assets/logo.png" class="brand-logo" alt="Logo SMK AL-FALAH">
            <div>
                <div class="brand-title">SMK AL-FALAH</div>
                <div class="brand-sub">Panel Umpan Balik Aspirasi</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <div class="badge-soft badge-kategori">
                <i class="bi bi-person-gear"></i>
                Admin: <?= e($admin_name) ?>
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
                    <i class="bi bi-clipboard-data-fill"></i>
                    Halaman Admin
                </div>
                <h1 class="display-6 fw-bold mb-3" style="letter-spacing:-.05em">
                    Kelola aspirasi, status penyelesaian, dan umpan balik siswa.
                </h1>
                <p class="section-subtitle fs-6">
                    Klik <b>Kelola</b> pada baris laporan untuk membuka data terpilih di panel kanan,
                    lalu pilih kategori, ubah status, dan simpan feedback tanpa pindah halaman.
                </p>
            </div>
            <div class="col-lg-4">
                <div class="helper-box">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-chip bg-white">
                            <i class="bi bi-lightning-charge-fill"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Inline management</div>
                            <div class="small opacity-75">Cepat, rapi, dan langsung tersimpan.</div>
                        </div>
                    </div>
                    <p class="mb-0 small">
                        Tampilan dibuat lebih lembut, modern, dan nyaman dilihat saat presentasi ujikom.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-label">Total Laporan</div>
            <div class="stat-value"><?= (int)$total_laporan ?></div>
            <div class="stat-note">Semua aspirasi yang masuk</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Menunggu</div>
            <div class="stat-value"><?= (int)$total_menunggu ?></div>
            <div class="stat-note">Belum diproses</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Proses</div>
            <div class="stat-value"><?= (int)$total_proses ?></div>
            <div class="stat-note">Sedang ditindaklanjuti</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Selesai</div>
            <div class="stat-value"><?= (int)$total_selesai ?></div>
            <div class="stat-note">Sudah diselesaikan</div>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success border-0 fw-semibold mb-4 shadow-sm">
            <i class="bi bi-check-circle-fill me-2"></i><?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger border-0 fw-semibold mb-4 shadow-sm">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <div class="glass-card card-pad mb-4">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-4">
                    <div>
                        <h2 class="section-title"><i class="bi bi-table text-primary me-2"></i>Daftar Aspirasi</h2>
                        <p class="section-subtitle">Klik tombol kelola pada baris yang ingin diproses.</p>
                    </div>
                    <div class="badge-soft badge-kategori">
                        <i class="bi bi-database"></i>
                        Tersambung ke database
                    </div>
                </div>

                <div class="table-wrap">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th width="80">No</th>
                                    <th>Tanggal</th>
                                    <th>NIS</th>
                                    <th>Kelas</th>
                                    <th>Lokasi</th>
                                    <th>Isi</th>
                                    <th>Kategori</th>
                                    <th>Status</th>
                                    <th width="120">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($list_result->num_rows > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php while ($row = $list_result->fetch_assoc()): ?>
                                        <?php $meta = status_meta($row['status'] ?? 'Menunggu'); ?>
                                        <tr class="<?= $selected_id === (int)$row['id_pelaporan'] ? 'table-primary' : '' ?>">
                                            <td class="fw-bold"><?= $no++ ?></td>
                                            <td>
                                                <div class="fw-bold"><?= e(date('d M Y', strtotime($row['created_at']))) ?></div>
                                                <div class="small text-muted"><?= e(date('H:i', strtotime($row['created_at']))) ?></div>
                                            </td>
                                            <td>
                                                <span class="badge-soft badge-nis">
                                                    <i class="bi bi-person-badge me-1"></i><?= e($row['nis']) ?>
                                                </span>
                                            </td>
                                            <td><?= e($row['kelas']) ?></td>
                                            <td><?= e($row['lokasi']) ?></td>
                                            <td style="min-width:220px"><?= e(short_text($row['ket'], 80)) ?></td>
                                            <td>
                                                <span class="badge-soft badge-kategori">
                                                    <i class="bi bi-tags"></i><?= e($row['current_kategori'] ?: 'Belum dipilih') ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge-soft <?= e($meta['class']) ?>">
                                                    <i class="bi <?= e($meta['icon']) ?>"></i><?= e($meta['label']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="admin.php?id=<?= (int)$row['id_pelaporan'] ?>#kelola" class="btn btn-outline-primary btn-sm w-100">
                                                    Kelola
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5 text-muted">
                                            Belum ada data aspirasi.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5" id="kelola">
            <div class="inline-card">
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                    <div>
                        <div class="inline-title">Kelola Aspirasi</div>
                        <div class="section-subtitle">
                            Pilih kategori, ubah status, dan isi feedback untuk laporan yang dipilih.
                        </div>
                    </div>
                    <div class="badge-soft badge-primary-soft">
                        <i class="bi bi-sliders"></i>
                        Inline management
                    </div>
                </div>

                <?php if ($selected): ?>
                    <?php $selected_meta = status_meta($selected['status'] ?? 'Menunggu'); ?>

                    <div class="mono-chip mb-3">
                        <i class="bi bi-journal-text"></i>
                        Laporan terpilih #<?= (int)$selected['id_pelaporan'] ?>
                    </div>

                    <div class="detail-list">
                        <div class="detail-row">
                            <div class="detail-label">NIS</div>
                            <div class="detail-value"><?= e($selected['nis']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Kelas</div>
                            <div class="detail-value"><?= e($selected['kelas']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Lokasi</div>
                            <div class="detail-value"><?= e($selected['lokasi']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Isi</div>
                            <div class="detail-value"><?= e($selected['ket']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Kategori saat ini</div>
                            <div class="detail-value"><?= e($selected['current_kategori'] ?: 'Belum dipilih') ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Status saat ini</div>
                            <div class="detail-value">
                                <span class="badge-soft <?= e($selected_meta['class']) ?>">
                                    <i class="bi <?= e($selected_meta['icon']) ?>"></i><?= e($selected_meta['label']) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <form method="POST">
                        <input type="hidden" name="id_pelaporan" value="<?= (int)$selected['id_pelaporan'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($kategori_options as $kat): ?>
                                    <option value="<?= (int)$kat['id_kategori'] ?>"
                                        <?= (int)$selected['current_id_kategori'] === (int)$kat['id_kategori'] ? 'selected' : '' ?>>
                                        <?= e($kat['ket_kategori']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                <?php foreach (['Menunggu', 'Proses', 'Selesai'] as $st): ?>
                                    <option value="<?= e($st) ?>" <?= (($selected['status'] ?? 'Menunggu') === $st) ? 'selected' : '' ?>>
                                        <?= e($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Feedback</label>
                            <textarea name="feedback" class="form-control" rows="5" placeholder="Tulis umpan balik untuk siswa..."><?= e($selected['feedback'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" name="simpan_respon" class="btn btn-primary w-100">
                            <i class="bi bi-save2 me-2"></i>Simpan Respon
                        </button>
                    </form>
                <?php else: ?>
                    <div class="empty-panel">
                        <i class="bi bi-arrow-left-circle fs-1 d-block mb-3 text-primary"></i>
                        <div class="fw-bold mb-2">Pilih satu laporan dari daftar</div>
                        <div class="small">
                            Klik tombol <b>Kelola</b> pada tabel sebelah kiri untuk membuka detail laporan di panel ini.
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

</body>
</html>