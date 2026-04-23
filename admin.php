<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
include 'koneksi.php';

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit();
}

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

if (!function_exists('fetch_single_int')) {
    function fetch_single_int(mysqli $conn, string $sql): int
    {
        $res = $conn->query($sql);
        if (!$res) {
            return 0;
        }
        $row = $res->fetch_row();
        return isset($row[0]) ? (int) $row[0] : 0;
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
if (!function_exists('time_ago')) {
    function time_ago(string $datetime): string
    {
        $time = strtotime($datetime);
        if (!$time) {
            return '-';
        }

        $diff = time() - $time;

        if ($diff < 60) {
            return 'Baru saja';
        }

        if ($diff < 3600) {
            $menit = floor($diff / 60);
            return $menit . ' menit lalu';
        }

        if ($diff < 86400) {
            $jam = floor($diff / 3600);
            return $jam . ' jam lalu';
        }

        if ($diff < 604800) {
            $hari = floor($diff / 86400);
            return $hari . ' hari lalu';
        }

        return date('d M Y', $time);
    }
}

$admin_name   = $_SESSION['user_id'];
$success      = '';
$error        = '';
$selected_id  = (int) ($_GET['id'] ?? 0);
$filter_status = trim($_GET['status'] ?? '');

$allowed_status = ['Menunggu', 'Proses', 'Selesai'];

if ($filter_status !== '' && !in_array($filter_status, $allowed_status, true)) {
    $filter_status = '';
}
$tanggal_awal = trim($_GET['tanggal_awal'] ?? '');
$tanggal_akhir = trim($_GET['tanggal_akhir'] ?? '');

$valid_date = static function (string $date): bool {
    return $date === '' || (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
};

if (!$valid_date($tanggal_awal)) {
    $tanggal_awal = '';
}
if (!$valid_date($tanggal_akhir)) {
    $tanggal_akhir = '';
}

if ($tanggal_awal !== '' && $tanggal_akhir !== '' && $tanggal_awal > $tanggal_akhir) {
    [$tanggal_awal, $tanggal_akhir] = [$tanggal_akhir, $tanggal_awal];
}

if (isset($_GET['success'])) {
    $success = 'Respon berhasil disimpan.';
}

/*
|--------------------------------------------------------------------------
| SIMPAN / UPDATE RESPON
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_respon'])) {
    $id_pelaporan = (int) ($_POST['id_pelaporan'] ?? 0);
    $id_kategori  = (int) ($_POST['id_kategori'] ?? 0);
    $status       = trim($_POST['status'] ?? 'Menunggu');
    $feedback     = trim($_POST['feedback'] ?? '');

    if ($id_pelaporan <= 0) {
        $error = 'Data laporan tidak valid.';
    } elseif ($id_kategori <= 0) {
        $error = 'Kategori wajib dipilih.';
    } elseif (!in_array($status, $allowed_status, true)) {
        $error = 'Status tidak valid.';
    } else {
        $cek = $conn->prepare('SELECT id_aspirasi FROM aspirasi WHERE id_pelaporan = ?');
        if (!$cek) {
            $error = 'Gagal menyiapkan pengecekan data.';
        } else {
            $cek->bind_param('i', $id_pelaporan);
            $cek->execute();
            $hasil = $cek->get_result();

            if ($hasil && $hasil->num_rows > 0) {
                $stmt = $conn->prepare('UPDATE aspirasi SET id_kategori = ?, status = ?, feedback = ? WHERE id_pelaporan = ?');
                if (!$stmt) {
                    $error = 'Gagal menyiapkan update data.';
                } else {
                    $stmt->bind_param('issi', $id_kategori, $status, $feedback, $id_pelaporan);
                }
            } else {
                $stmt = $conn->prepare('INSERT INTO aspirasi (id_pelaporan, id_kategori, status, feedback) VALUES (?, ?, ?, ?)');
                if (!$stmt) {
                    $error = 'Gagal menyiapkan insert data.';
                } else {
                    $stmt->bind_param('iiss', $id_pelaporan, $id_kategori, $status, $feedback);
                }
            }

            if (empty($error) && isset($stmt) && $stmt->execute()) {
                $stmt->close();
                $cek->close();
                header('Location: admin.php?id=' . $id_pelaporan . '&success=1');
                exit();
            }

            if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            $cek->close();

            if ($error === '') {
                $error = 'Gagal menyimpan respon.';
            }
        }
    }
}
/*
|--------------------------------------------------------------------------
| HAPUS PENGADUAN
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_pengaduan'])) {
    $id_pelaporan = (int) ($_POST['id_pelaporan'] ?? 0);

    if ($id_pelaporan <= 0) {
        $error = 'Data laporan tidak valid.';
    } else {
        $conn->begin_transaction();

        try {
            $stmt1 = $conn->prepare('DELETE FROM aspirasi WHERE id_pelaporan = ?');
            if (!$stmt1) {
                throw new Exception('Gagal menyiapkan hapus respon.');
            }
            $stmt1->bind_param('i', $id_pelaporan);
            $stmt1->execute();
            $stmt1->close();

            $stmt2 = $conn->prepare('DELETE FROM input_aspirasi WHERE id_pelaporan = ?');
            if (!$stmt2) {
                throw new Exception('Gagal menyiapkan hapus pengaduan.');
            }
            $stmt2->bind_param('i', $id_pelaporan);
            $stmt2->execute();
            $stmt2->close();

            $conn->commit();
            header('Location: admin.php?success=1');
            exit();
        } catch (Throwable $e) {
            $conn->rollback();
            $error = 'Gagal menghapus pengaduan.';
        }
    }
}
/*
|--------------------------------------------------------------------------
| DATA KATEGORI
|--------------------------------------------------------------------------
*/
$kategori_result = $conn->query('SELECT id_kategori, ket_kategori FROM kategori ORDER BY ket_kategori ASC');
$kategori_options = [];
if ($kategori_result) {
    while ($kat = $kategori_result->fetch_assoc()) {
        $kategori_options[] = $kat;
    }
}

/*
|--------------------------------------------------------------------------
| LIST PENGADUAN
|--------------------------------------------------------------------------
*/
$list_sql = "
    SELECT
        ia.id_pelaporan,
        ia.nis,
        ia.lokasi,
        ia.ket,
        ia.foto,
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
    WHERE 1=1
";

$list_params = [];
$list_types = '';

if ($filter_status !== '') {
    $list_sql .= " AND COALESCE(a.status, 'Menunggu') = ?";
    $list_params[] = $filter_status;
    $list_types .= 's';
}
if ($tanggal_awal !== '') {
    $list_sql .= " AND ia.created_at >= ?";
    $list_params[] = $tanggal_awal . ' 00:00:00';
    $list_types .= 's';
}

if ($tanggal_akhir !== '') {
    $list_sql .= " AND ia.created_at <= ?";
    $list_params[] = $tanggal_akhir . ' 23:59:59';
    $list_types .= 's';
}

$list_sql .= " ORDER BY ia.id_pelaporan DESC";

$list_stmt = $conn->prepare($list_sql);
if (!$list_stmt) {
    die('Gagal mengambil data daftar pengaduan.');
}

if (!empty($list_params)) {
    $bind = [$list_types];
    foreach ($list_params as $key => $value) {
        $bind[] = &$list_params[$key];
    }
    call_user_func_array([$list_stmt, 'bind_param'], $bind);
}

$list_stmt->execute();
$list_result = $list_stmt->get_result();
if (!$list_result) {
    die('Gagal mengambil data daftar pengaduan.');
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
            ia.foto,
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
    if ($stmt_selected) {
        $stmt_selected->bind_param('i', $selected_id);
        $stmt_selected->execute();
        $selected = $stmt_selected->get_result()->fetch_assoc();
        $stmt_selected->close();
    }
}

/*
|--------------------------------------------------------------------------
| STATISTIK
|--------------------------------------------------------------------------
*/
$total_laporan  = fetch_single_int($conn, 'SELECT COUNT(*) FROM input_aspirasi');
$total_menunggu = fetch_single_int(
    $conn,
    "SELECT COUNT(*) 
     FROM input_aspirasi ia 
     LEFT JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan 
     WHERE COALESCE(a.status, 'Menunggu') = 'Menunggu'"
);
$total_proses   = fetch_single_int(
    $conn,
    "SELECT COUNT(*) 
     FROM input_aspirasi ia 
     INNER JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan 
     WHERE a.status = 'Proses'"
);
$total_selesai  = fetch_single_int(
    $conn,
    "SELECT COUNT(*) 
     FROM input_aspirasi ia 
     INNER JOIN aspirasi a ON ia.id_pelaporan = a.id_pelaporan 
     WHERE a.status = 'Selesai'"
);

setlocale(LC_TIME, 'id_ID.utf8', 'id_ID', 'indonesian');
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin | Pengaduan Sekolah</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/light.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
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
.summary-title{
    font-weight:800;
    line-height:1.5;
    margin-bottom:6px;
}

.summary-meta{
    display:flex;
    gap:8px;
}

.meta-item{
    display:inline-flex;
    align-items:center;
    gap:6px;
    background:#f8fafc;
    border:1px solid #eef2f7;
    padding:6px 10px;
    border-radius:999px;
    font-size:.8rem;
    color:#475569;
    font-weight:600;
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
.date-filter-wrap{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    align-items:end;
}

.date-filter-box{
    min-width:180px;
    flex:1 1 180px;
}

.date-filter-label{
    display:block;
    margin-bottom:8px;
    font-size:.8rem;
    font-weight:800;
    color:#334155;
    text-transform:uppercase;
    letter-spacing:.06em;
}

.date-input-wrap{
    position:relative;
}

.date-input-wrap i{
    position:absolute;
    left:14px;
    top:50%;
    transform:translateY(-50%);
    color:#94a3b8;
    pointer-events:none;
    z-index:2;
}

.date-picker{
    padding-left:42px !important;
    border-radius:16px !important;
    background:#fbfdff !important;
    cursor:pointer;
}

.flatpickr-calendar{
    border-radius:18px !important;
    box-shadow:0 20px 45px rgba(15,23,42,.14) !important;
    border:1px solid #e2e8f0 !important;
    overflow:hidden;
}

.brand-title{
    font-weight:900;
    letter-spacing:-.04em;
    font-size:1rem;
    line-height:1.1;
}
@media print {
    body {
        background: #fff !important;
        font-family: Arial, sans-serif !important;
        color: #000 !important;
    }

    /* Tampilkan header print */
    .print-header {
        display: block !important;
    }

    /* Sembunyikan UI */
    .navbar-soft,
    .hero-card,
    .stat-grid,
    .toolbar,
    .inline-card,
    .alert,
    .btn,
    .meta-strip,
    .search-box,
    .modal,
    .helper-box {
        display: none !important;
    }

    /* Full width */
    .col-lg-7 {
        width: 100% !important;
        max-width: 100% !important;
    }

    /* Tabel seperti laporan */
    table {
        border-collapse: collapse !important;
        width: 100% !important;
    }

    th, td {
        border: 1px solid #000 !important;
        padding: 6px !important;
        font-size: 12px !important;
        color: #000 !important;
    }

    th {
        background: #eee !important;
        text-align: center !important;
    }

    /* Hilangkan kolom aksi */
    .no-print {
        display: none !important;
    }

    /* Hilangkan style modern */
    .badge-soft,
    .meta-item {
        background: none !important;
        border: none !important;
        padding: 0 !important;
        color: #000 !important;
    }

    a[href]:after {
        content: "" !important;
    }

    .col-lg-7 {
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
    }

    .glass-card {
        border: 0 !important;
        box-shadow: none !important;
    }

    .table-wrap {
        box-shadow: none !important;
        border: 1px solid #000 !important;
    }

    .no-print {
        display: none !important;
    }

    a[href]:after {
        content: "" !important;
    }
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
    box-shadow:0 8px 18px rgba(15,23,42,.06);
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

.inline-card{
    border-radius:28px;
    padding:26px;
    position:sticky;
    top:92px;
    overflow:hidden;
}

.inline-card::before{
    content:'';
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

.toolbar{
    display:flex;
    gap:12px;
    flex-wrap:wrap;
    align-items:center;
    justify-content:space-between;
    margin-bottom:16px;
}

.search-box{
    min-width:260px;
    flex:1 1 360px;
    position:relative;
}

.search-box .form-control{
    padding-left:44px;
}

.search-box .bi-search{
    position:absolute;
    left:16px;
    top:50%;
    transform:translateY(-50%);
    color:#94a3b8;
    pointer-events:none;
}

.meta-strip{
    display:flex;
    gap:10px;
    flex-wrap:wrap;
    justify-content:flex-end;
}

.table td:nth-child(1){width:64px}
.table td:nth-child(2){width:140px}
.table td:nth-child(3){width:130px}
.table td:nth-child(5){width:124px}
.table td:nth-child(6){width:110px}

.summary-cell{
    overflow:hidden;
}

.summary-title{
    font-weight:700;
    line-height:1.45;
    margin-bottom:4px;
}

.summary-sub{
    font-size:.84rem;
    color:var(--muted);
    line-height:1.35;
}

.row-selected{
    outline:2px solid rgba(37,99,235,.08);
    background:rgba(239,246,255,.35);
}

.zoom-thumb{
    cursor:pointer;
    max-width:100%;
    border-radius:12px;
    border:1px solid #e2e8f0;
    transition:transform .18s ease, box-shadow .18s ease;
}

.zoom-thumb:hover{
    transform:scale(1.01);
    box-shadow:0 8px 18px rgba(15,23,42,.10);
}

.modal-content{
    border:0;
    border-radius:24px;
    overflow:hidden;
    box-shadow:0 20px 50px rgba(15,23,42,.14);
}

.modal-header{
    border-bottom:1px solid #eef2f7;
}

.modal-body{
    background:#f8fafc;
}

.zoom-image{
    width:100%;
    height:auto;
    max-height:75vh;
    object-fit:contain;
    border-radius:18px;
    background:#fff;
    box-shadow:0 10px 24px rgba(15,23,42,.08);
}

@media (max-width: 1199px){
    .stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
}

@media (max-width: 991px){
    .inline-card{position:static}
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

    .toolbar{align-items:stretch}
    .search-box{min-width:100%}
    .meta-strip{justify-content:flex-start}
}

@media (max-width: 575px){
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
                <div class="brand-sub">Panel Tanggapan Pengaduan</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3 flex-wrap justify-content-end">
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
                    <i class="bi bi-shield-check"></i>
                    Halaman Admin
                </div>
                <h1 class="display-6 fw-bold mb-3" style="letter-spacing:-.05em">
                    Kelola pengaduan sekolah dengan cepat dan rapi.
                </h1>
                <p class="section-subtitle fs-6 mb-0">
                    Klik <b>Kelola</b> pada salah satu data untuk membuka detail di panel kanan, lalu pilih kategori, ubah status, dan isi Tanggapan tanpa berpindah halaman.
                </p>
            </div>
            <div class="col-lg-4">
                <div class="helper-box">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="icon-chip bg-white">
                            <i class="bi bi-lightning-charge-fill"></i>
                        </div>
                        <div>
                            <div class="fw-bold">Kelola Pengaduan Secara Praktis</div>
                            <div class="small opacity-75">Cepat, rapi, dan langsung tersimpan.</div>
                        </div>
                    </div>
                    <p class="mb-0 small">Tampilan dibuat lebih bersih agar nyaman dipakai di laptop maupun layar kecil.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="stat-grid mb-4">
        <div class="stat-card">
            <div class="stat-label">Total Pengaduan</div>
            <div class="stat-value"><?= (int) $total_laporan ?></div>
            <div class="stat-note">Semua pengaduan yang masuk</div>
        </div>
        <div class="stat-card">
            <div class="stat-label">Menunggu</div>
            <div class="stat-value"><?= (int) $total_menunggu ?></div>
            <div class="stat-note">Belum diproses</div>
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
                <!-- HEADER PRINT LAPORAN -->
<div class="print-header d-none text-center mb-4">
    <h4 class="fw-bold mb-1">SMK AL-FALAH</h4>
    <h5 class="mb-1">LAPORAN PENGADUAN SARANA PRASARANA</h5>
    <div>
        Periode:
        <?= $tanggal_awal !== '' ? e($tanggal_awal) : 'Semua' ?>
        s/d
        <?= $tanggal_akhir !== '' ? e($tanggal_akhir) : date('Y-m-d') ?>
    </div>

    <div class="mt-4 text-end">
        <div>Mengetahui,</div>
        <br><br><br>
        <div><b>Kepala Sekolah</b></div>
    </div>
</div>
                <div class="d-flex justify-content-between align-items-start gap-3 flex-wrap mb-3">
                    <div>
                        <h2 class="section-title"><i class="bi bi-table text-primary me-2"></i>Daftar Pengaduan</h2>
                        <p class="section-subtitle">Gunakan pencarian untuk menemukan data dengan lebih cepat.</p>
                    </div>
                    <div class="meta-strip">
                        <div class="badge-soft badge-kategori">
                            <i class="bi bi-database"></i>
                            Tersambung ke database
                        </div>
                        <div class="badge-soft badge-primary-soft">
                            <i class="bi bi-funnel"></i>
                            Live search
                        </div>
                    </div>
                </div>

                <div class="toolbar">
                    <form method="GET" class="d-flex gap-2 flex-wrap align-items-center w-100">
                        <?php if ($selected_id > 0): ?>
                            <input type="hidden" name="id" value="<?= (int) $selected_id ?>">
                        <?php endif; ?>

               <div class="search-box flex-grow-1">
    <i class="bi bi-search"></i>
    <input id="searchPengaduan" type="text" class="form-control" placeholder="Cari NIS, isi pengaduan, atau lokasi...">
</div>
<div class="date-filter-wrap">
    <div class="date-filter-box">
        <label class="date-filter-label">Tanggal Awal</label>
        <div class="date-input-wrap">
            <i class="bi bi-calendar3"></i>
            <input
                type="text"
                id="tanggal_awal"
                name="tanggal_awal"
                class="form-control date-picker"
                placeholder="Pilih tanggal awal"
                value="<?= e($tanggal_awal) ?>"
                autocomplete="off"
            >
        </div>
    </div>

    <div class="date-filter-box">
        <label class="date-filter-label">Tanggal Akhir</label>
        <div class="date-input-wrap">
            <i class="bi bi-calendar3"></i>
            <input
                type="text"
                id="tanggal_akhir"
                name="tanggal_akhir"
                class="form-control date-picker"
                placeholder="Pilih tanggal akhir"
                value="<?= e($tanggal_akhir) ?>"
                autocomplete="off"
            >
        </div>
    </div>
</div>


<select name="status" class="form-select" style="max-width:180px">
    <option value="">Semua Status</option>
    <option value="Menunggu" <?= $filter_status === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
    <option value="Proses" <?= $filter_status === 'Proses' ? 'selected' : '' ?>>Proses</option>
    <option value="Selesai" <?= $filter_status === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
</select>

<button type="submit" class="btn btn-primary">
    <i class="bi bi-funnel me-1"></i>Filter
</button>

<button type="button" class="btn btn-outline-dark" onclick="window.print()">
    <i class="bi bi-printer me-1"></i>Cetak
</button>

<a href="admin.php<?= $selected_id > 0 ? '?id=' . (int)$selected_id : '' ?>" class="btn btn-outline-primary">
    Reset
</a>
                    </form>
                </div>

                <div class="table-wrap">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Tanggal</th>
                                    <th>NIS</th>
                                    <th>Isi Pengaduan</th>
                                    <th>Status</th>
                                   <th class="no-print">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="pengaduanRows">
                                <?php if ($list_result->num_rows > 0): ?>
                                    <?php $no = 1; ?>
                                    <?php while ($row = $list_result->fetch_assoc()): ?>
                                        <?php $meta = status_meta($row['status'] ?? 'Menunggu'); ?>
                                        <?php
$search_text = strtolower(trim(
    ($row['nis'] ?? '') . ' ' .
    ($row['lokasi'] ?? '') . ' ' .
    ($row['ket'] ?? '')
));
                                        ?>
                                        <tr class="complaint-row <?= $selected_id === (int) $row['id_pelaporan'] ? 'row-selected table-primary' : '' ?>" data-search="<?= e($search_text) ?>">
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
<td class="summary-cell">
    <div class="summary-title"><?= e(short_text($row['ket'], 90)) ?></div>

    <div class="summary-meta">
        <span class="meta-item">
            <i class="bi bi-geo-alt"></i>
            <?= e($row['lokasi']) ?>
        </span>
    </div>
</td>
                                            <td>
                                                <span class="badge-soft <?= e($meta['class']) ?>">
                                                    <i class="bi <?= e($meta['icon']) ?>"></i><?= e($meta['label']) ?>
                                                </span>
                                            </td>
                                     <td class="no-print">
    <a href="admin.php?id=<?= (int) $row['id_pelaporan'] ?>#kelola" class="btn btn-outline-primary btn-sm w-100">
        Kelola
    </a>
</td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">Belum ada data pengaduan.</td>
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
                        <div class="inline-title">Kelola Pengaduan</div>
                        <div class="section-subtitle">Pilih kategori, ubah status, dan isi tanggapan untuk pengaduan yang dipilih.</div>
                    </div>
                    <div class="badge-soft badge-primary-soft">
                        <i class="bi bi-sliders"></i>
                        Inline management
                    </div>
                </div>

                <?php if ($selected): ?>
                    <?php $selected_meta = status_meta($selected['status'] ?? 'Menunggu'); ?>

                    <div class="mono-chip mb-3">
                        <i class="bi bi-person-badge"></i>
                        NIS: <?= e($selected['nis']) ?>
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
                            <div class="detail-label">Isi Pengaduan</div>
                            <div class="detail-value"><?= e($selected['ket']) ?></div>
                        </div>
                        <div class="detail-row">
                            <div class="detail-label">Gambar</div>
                            <div class="detail-value">
                                <?php if (!empty($selected['foto'])): ?>
                                    <button
                                        type="button"
                                        class="btn p-0 border-0 bg-transparent"
                                        data-bs-toggle="modal"
                                        data-bs-target="#fotoModal"
                                        data-foto-src="uploads/<?= e($selected['foto']) ?>"
                                        data-foto-title="Foto Pengaduan NIS <?= e($selected['nis']) ?>"
                                    >
                                        <img
                                            src="uploads/<?= e($selected['foto']) ?>"
                                            alt="Foto Pengaduan"
                                            class="zoom-thumb"
                                            style="max-width:100%; margin-top:6px;"
                                        >
                                    </button>
                                    <div class="small text-muted mt-2">Klik gambar untuk memperbesar.</div>
                                <?php else: ?>
                                    <span class="text-muted">Tidak ada gambar</span>
                                <?php endif; ?>
                            </div>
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
                        <input type="hidden" name="id_pelaporan" value="<?= (int) $selected['id_pelaporan'] ?>">

                        <div class="mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="id_kategori" class="form-select" required>
                                <option value="">Pilih kategori</option>
                                <?php foreach ($kategori_options as $kat): ?>
                                    <option value="<?= (int) $kat['id_kategori'] ?>" <?= (int) $selected['current_id_kategori'] === (int) $kat['id_kategori'] ? 'selected' : '' ?>>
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
                            <label class="form-label">Tanggapan</label>
                            <textarea name="feedback" class="form-control" rows="5" placeholder="Tulis umpan balik untuk siswa..."><?= e($selected['feedback'] ?? '') ?></textarea>
                        </div>

<button type="submit" name="simpan_respon" class="btn btn-primary w-100 mb-2">
    <i class="bi bi-save2 me-2"></i>Simpan Respon
</button>

<button
    type="submit"
    name="hapus_pengaduan"
    class="btn btn-outline-danger w-100"
    onclick="return confirm('Yakin ingin menghapus pengaduan ini? Data akan hilang permanen.')"
>
    <i class="bi bi-trash me-2"></i>Hapus Pengaduan
</button>
                    </form>
                <?php else: ?>
                    <div class="empty-panel">
                        <i class="bi bi-arrow-left-circle fs-1 d-block mb-3 text-primary"></i>
                        <div class="fw-bold mb-2">Pilih satu pengaduan dari daftar</div>
                        <div class="small">Klik tombol <b>Kelola</b> pada tabel sebelah kiri untuk membuka detail pengaduan di panel ini.</div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if ($selected && !empty($selected['foto'])): ?>
<div class="modal fade" id="fotoModal" tabindex="-1" aria-labelledby="fotoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="fotoModalLabel">Foto Pengaduan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <img src="uploads/<?= e($selected['foto']) ?>" alt="Foto Pengaduan" class="zoom-image">
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
(function () {
    const input = document.getElementById('searchPengaduan');
    const rows = Array.from(document.querySelectorAll('.complaint-row'));
    const tbody = document.getElementById('pengaduanRows');

    if (!input || !rows.length || !tbody) return;

    input.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let visible = 0;

        rows.forEach(row => {
            const text = row.getAttribute('data-search') || '';
            const show = text.includes(q);
            row.style.display = show ? '' : 'none';
            if (show) visible++;
        });

        let emptyRow = document.getElementById('noMatchRow');
        if (visible === 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.id = 'noMatchRow';
                emptyRow.innerHTML = '<td colspan="6" class="text-center py-5 text-muted">Tidak ada data yang cocok.</td>';
                tbody.appendChild(emptyRow);
            }
        } else if (emptyRow) {
            emptyRow.remove();
        }
    });

    const fotoModal = document.getElementById('fotoModal');
    if (fotoModal) {
        fotoModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const src = trigger.getAttribute('data-foto-src') || '';
            const title = trigger.getAttribute('data-foto-title') || 'Foto Pengaduan';

            const modalTitle = fotoModal.querySelector('.modal-title');
            const modalImg = fotoModal.querySelector('.zoom-image');

            if (modalTitle) modalTitle.textContent = title;
            if (modalImg && src) modalImg.setAttribute('src', src);
        });
    }
})();
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    flatpickr("#tanggal_awal", {
        locale: "id",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        allowInput: true,
        disableMobile: true
    });

    flatpickr("#tanggal_akhir", {
        locale: "id",
        dateFormat: "Y-m-d",
        altInput: true,
        altFormat: "d/m/Y",
        allowInput: true,
        disableMobile: true
        
    });
    
});
</script>
</body>
</html>