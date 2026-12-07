<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);

if (is_file($projectRoot . '/bootstrap.php')) {
    require_once $projectRoot . '/bootstrap.php';
}

if (!isset($link) || !($link instanceof mysqli)) {
    foreach ([
        $projectRoot . '/config/rcs_config.php',
        $projectRoot . '/model/rcs_config.php',
    ] as $cfgPath) {
        if (is_file($cfgPath)) {
            include_once $cfgPath;
            break;
        }
    }
}

foreach ([
    $projectRoot . '/model/db.logs.php',
] as $logPath) {
    if (is_file($logPath)) {
        include_once $logPath;
        break;
    }
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$credId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? $_SESSION['aid'] ?? 0);
if ($credId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../dashboard.php?m=restricted');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$matnumInput = trim((string) ($_POST['matnum'] ?? ''));
$reason = trim((string) ($_POST['reason'] ?? ''));

if ($matnumInput === '' || $reason === '') {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Matricule number and restriction reason are required.'));
    exit;
}

if (strlen($reason) > 200) {
    $reason = substr($reason, 0, 200);
}

// Verify student exists in tbl_uploadstudents
$canonicalMatnum = '';
$studentFullnames = '';

$stmtStud = $link->prepare(
    'SELECT matriculationno, fullnames
     FROM tbl_uploadstudents
     WHERE LOWER(matriculationno) = LOWER(?)
     LIMIT 1'
);
if (!$stmtStud) {
    header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Unable to verify student record right now.'));
    exit;
}

$stmtStud->bind_param('s', $matnumInput);
$stmtStud->execute();
$dbMatnum = $dbFullnames = null;
$stmtStud->bind_result($dbMatnum, $dbFullnames);
if ($stmtStud->fetch() === true) {
    $canonicalMatnum = trim((string) ($dbMatnum ?? ''));
    $studentFullnames = trim((string) ($dbFullnames ?? ''));
}
$stmtStud->close();

if ($canonicalMatnum === '') {
    header(
        'Location: ../dashboard.php?m=restricted&emsg='
        . urlencode("Matricule '{$matnumInput}' was not found in uploaded student records.")
    );
    exit;
}

$today = date('Y-m-d');
$statusRestricted = 'restricted';
$existingRsid = 0;

$stmtCheck = $link->prepare(
    'SELECT rsid
     FROM tbl_restrictedstudents
     WHERE LOWER(matnum) = LOWER(?)
     LIMIT 1'
);
if ($stmtCheck) {
    $stmtCheck->bind_param('s', $canonicalMatnum);
    $stmtCheck->execute();
    $colRsid = 0;
    $stmtCheck->bind_result($colRsid);
    if ($stmtCheck->fetch() === true) {
        $existingRsid = (int) ($colRsid ?? 0);
    }
    $stmtCheck->close();
}

if ($existingRsid > 0) {
    $stmtUpd = $link->prepare(
        'UPDATE tbl_restrictedstudents
         SET reason = ?, status = ?, datemodified = ?
         WHERE rsid = ?
         LIMIT 1'
    );
    if (!$stmtUpd) {
        header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Failed to prepare restriction update.'));
        exit;
    }

    $stmtUpd->bind_param('sssi', $reason, $statusRestricted, $today, $existingRsid);
    $ok = $stmtUpd->execute();
    $stmtUpd->close();

    if (!$ok) {
        header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Failed to update student restriction.'));
        exit;
    }
} else {
    $stmtIns = $link->prepare(
        'INSERT INTO tbl_restrictedstudents
         (matnum, reason, status, datecreated, datemodified)
         VALUES (?, ?, ?, ?, ?)'
    );
    if (!$stmtIns) {
        header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Failed to prepare restriction insert.'));
        exit;
    }

    $stmtIns->bind_param('sssss', $canonicalMatnum, $reason, $statusRestricted, $today, $today);
    $ok = $stmtIns->execute();
    $stmtIns->close();

    if (!$ok) {
        header('Location: ../dashboard.php?m=restricted&emsg=' . urlencode('Failed to add student restriction.'));
        exit;
    }
}

if (class_exists('logs')) {
    $logs = new logs();
    $logs->category = 'Restricted Students';
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = $credId;
    $logs->description = "Restricted {$canonicalMatnum}"
        . ($studentFullnames !== '' ? " ({$studentFullnames})" : '')
        . " — Reason: {$reason}";
    $logs->insert();
}

header(
    'Location: ../dashboard.php?m=restricted&msg='
    . urlencode("Student {$canonicalMatnum} has been restricted from viewing results.")
);
exit;
