<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function bulan_options(): array
{
    return [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];
}

function status_meta(string $status): array
{
    $map = [
        'Menunggu' => ['label' => 'Menunggu', 'class' => 'badge-warning-soft', 'icon' => 'bi-hourglass-split'],
        'Proses'   => ['label' => 'Proses', 'class' => 'badge-primary-soft', 'icon' => 'bi-arrow-repeat'],
        'Selesai'  => ['label' => 'Selesai', 'class' => 'badge-success-soft', 'icon' => 'bi-check2-circle'],
    ];

    return $map[$status] ?? ['label' => $status, 'class' => 'badge-secondary-soft', 'icon' => 'bi-dot'];
}

function require_login(?string $role = null): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . ($role === 'admin' ? 'login_admin.php' : 'login.php'));
        exit();
    }

    if ($role !== null && (($_SESSION['role'] ?? null) !== $role)) {
        header('Location: ' . ($role === 'admin' ? 'login_admin.php' : 'login.php'));
        exit();
    }
}

function require_admin(): void
{
    require_login('admin');
}

function fetch_single_int(mysqli $conn, string $sql): int
{
    $result = $conn->query($sql);
    if ($result instanceof mysqli_result) {
        $row = $result->fetch_row();
        return (int)($row[0] ?? 0);
    }
    return 0;
}

function flash_set(string $key, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $_SESSION['_flash'][$key] = $message;
}

function flash_get(string $key): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!isset($_SESSION['_flash'][$key])) {
        return '';
    }
    $message = (string)$_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $message;
}

function current_path_with_query(array $override = []): string
{
    $path = basename($_SERVER['PHP_SELF'] ?? 'index.php');
    $query = array_merge($_GET ?? [], $override);
    foreach ($query as $k => $v) {
        if ($v === null || $v === '') {
            unset($query[$k]);
        }
    }
    $qs = http_build_query($query);
    return $qs ? $path . '?' . $qs : $path;
}
