<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=restricted');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$rsid = (int) ($_POST['rsid'] ?? $_POST['id'] ?? 0);
$reason = trim((string) ($_POST['reason'] ?? ''));
$status = trim((string) ($_POST['status'] ?? ''));

if ($rsid <= 0) {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Invalid restriction record ID.'));
    exit;
}

if ($reason === '') {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Please enter a restriction reason.'));
    exit;
}

$status = trim((string) ($_POST['status'] ?? ''));

if ($status === '') {
    $status = $currentStatus !== '' ? $currentStatus : 'restricted';
}

$matnum = '';
$stmtLookup = $link->prepare('SELECT matnum FROM tbl_restrictedstudents WHERE rsid = ? LIMIT 1');
if ($stmtLookup) {
    $stmtLookup->bind_param('i', $rsid);
    $stmtLookup->execute();
    $colMatnum = null;
    $stmtLookup->bind_result($colMatnum);
    if ($stmtLookup->fetch() === true) {
        $matnum = trim((string) ($colMatnum ?? ''));
    }
    $stmtLookup->close();
}

$now = date('Y-m-d H:i:s');
$updated = false;

$stmtUpdate = $link->prepare(
    'UPDATE tbl_restrictedstudents
     SET reason = ?, status = ?, datemodified = ?
     WHERE rsid = ?
     LIMIT 1'
);

if ($stmtUpdate) {
    $stmtUpdate->bind_param('sssi', $reason, $status, $now, $rsid);
    $updated = $stmtUpdate->execute();
    $stmtUpdate->close();
}

if (!$updated) {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Failed to update student restriction record.'));
    exit;
}

if (file_exists(__DIR__ . '/../model/db.logs.php')) {
    include_once __DIR__ . '/../model/db.logs.php';
    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Restricted Students';
        $logs->datetime = $now;
        $logs->userid = (int) $_SESSION['aid'];
        $targetLabel = $matnum !== '' ? $matnum : "rsid #{$rsid}";
        $logs->description = "Updated restriction for {$targetLabel} (status: {$status}, reason: {$reason})";
        $logs->insert();
    }
}

header('Location: ../dashboard.php?m=restricted&msg=' . urlencode('Restriction record updated successfully!'));
exit;
