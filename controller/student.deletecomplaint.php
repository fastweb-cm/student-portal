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

use App\Auth\AuthManager;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

$credId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? 0);
$matnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['auth_matnum'] ?? ''));

if ($credId <= 0 || $matnum === '') {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if (!in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'POST'], true)) {
    header('Location: ../dashboard.php?m=complaint');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$rawId = $_POST['id'] ?? $_GET['id'] ?? 0;
$complaintId = is_numeric((string) $rawId) ? (int) $rawId : 0;

if ($complaintId <= 0) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Invalid complaint ID.'));
    exit;
}

$existingStatus = '';
$subject = '';
$found = false;

$stmtCheck = $link->prepare(
    'SELECT subject, status
     FROM tbl_studentcomplaints
     WHERE complaintid = ? AND matnum = ?
     LIMIT 1'
);

if ($stmtCheck) {
    $stmtCheck->bind_param('is', $complaintId, $matnum);
    $stmtCheck->execute();
    $colSubject = null;
    $colStatus = null;
    $stmtCheck->bind_result($colSubject, $colStatus);
    if ($stmtCheck->fetch() === true) {
        $found = true;
        $subject = (string) ($colSubject ?? '');
        $existingStatus = trim((string) ($colStatus ?? ''));
    }
    $stmtCheck->close();
}

if (!$found) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Complaint record not found.'));
    exit;
}

if ($existingStatus !== 'Pending') {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Only Pending complaints can be deleted.'));
    exit;
}

$deleted = false;
$stmtDelete = $link->prepare(
    'DELETE FROM tbl_studentcomplaints
     WHERE complaintid = ? AND matnum = ? AND status = \'Pending\'
     LIMIT 1'
);

if ($stmtDelete) {
    $stmtDelete->bind_param('is', $complaintId, $matnum);
    $deleted = $stmtDelete->execute() && $stmtDelete->affected_rows > 0;
    $stmtDelete->close();
}

if (!$deleted) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Failed to delete complaint.'));
    exit;
}

if (file_exists(__DIR__ . '/../model/db.logs.php')) {
    include_once __DIR__ . '/../model/db.logs.php';
    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Student Complaints';
        $logs->datetime = date('Y-m-d H:i:s');
        $logs->userid = $credId;
        $logs->description = "Deleted pending complaint #{$complaintId} ({$subject}) for {$matnum}";
        $logs->insert();
    }
}

header('Location: ../dashboard.php?m=complaint&msg=' . urlencode('Complaint deleted successfully!'));
exit;
