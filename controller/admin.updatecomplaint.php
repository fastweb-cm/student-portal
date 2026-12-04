<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=complaints');
    exit;
}
include_once __DIR__ . '/../config/rcs_config.php';

$complaintid = (int) ($_POST['complaintid'] ?? 0);
$replymessage = trim((string) ($_POST['replymessage'] ?? ''));
$status = trim((string) ($_POST['status'] ?? ''));
$adminid = (int) $_SESSION['aid'];

$allowedStatuses = ['Pending', 'Being Treated', 'Treated', 'Closed'];

if ($complaintid <= 0) {
    header('Location: ../dashboard.php?m=complaints&emsg=' . urlencode('Please select a valid complaint to update.'));
    exit;
}

if (!in_array($status, $allowedStatuses, true)) {
    header('Location: ../dashboard.php?m=complaints&id=' . $complaintid . '&emsg=' . urlencode('Invalid complaint status selected.'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=complaints&id=' . $complaintid . '&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$safeReply = $link->real_escape_string($replymessage);
$safeStatus = $link->real_escape_string($status);
$now = date('Y-m-d H:i:s');

try {
    $sql = "UPDATE `tbl_studentcomplaints`
            SET `replymessage` = '{$safeReply}',
                `status` = '{$safeStatus}',
                `replydatetime` = '{$now}',
                `adminid` = {$adminid}
            WHERE `complaintid` = {$complaintid}";

    $ok = $link->query($sql);
    if ($ok === false) {
        header('Location: ../dashboard.php?m=complaints&id=' . $complaintid . '&emsg=' . urlencode('Failed to update complaint.'));
        exit;
    }

    if (file_exists(__DIR__ . '/../model/db.logs.php')) {
        include_once __DIR__ . '/../model/db.logs.php';
        if (class_exists('logs')) {
            $logs = new logs();
            $logs->category = 'Complaints';
            $logs->datetime = $now;
            $logs->userid = $adminid;
            $logs->description = "Updated complaint #{$complaintid} to status: {$status}";
            $logs->insert();
        }
    }

    header('Location: ../dashboard.php?m=complaints&msg=' . urlencode('Complaint updated successfully!'));
    exit;
} catch (mysqli_sql_exception) {
    header('Location: ../dashboard.php?m=complaints&id=' . $complaintid . '&emsg=' . urlencode('Database error while updating complaint.'));
    exit;
}
