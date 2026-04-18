<?php
declare(strict_types=1);
session_start();
require_once 'helpers.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    header('Location: admin.php?id=' . $id);
    exit();
}

header('Location: admin.php');
exit();
