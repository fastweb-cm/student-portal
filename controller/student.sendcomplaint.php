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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=complaint');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$complaintId = (int) ($_POST['complaintid'] ?? 0);
$subject = trim((string) ($_POST['subject'] ?? ''));
$description = trim((string) ($_POST['complaintdetails'] ?? $_POST['description'] ?? ''));

if ($subject === '' || $description === '') {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Subject and complaint details are required.'));
    exit;
}

if (strlen($subject) > 200) {
    $subject = substr($subject, 0, 200);
}

$startYear = 0;
$semester = '';

$stmtTerm = $link->prepare('SELECT startyear, termid FROM currentacademicyear LIMIT 1');
if ($stmtTerm) {
    $stmtTerm->execute();
    $colStartYear = null;
    $colTermId = null;
    $stmtTerm->bind_result($colStartYear, $colTermId);
    if ($stmtTerm->fetch() === true) {
        $startYear = (int) ($colStartYear ?? 0);
        $semester = trim((string) ($colTermId ?? ''));
    }
    $stmtTerm->close();
}

if ($startYear <= 0 || !in_array($semester, ['1', '2', '3'], true)) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Current academic year or semester is not configured.'));
    exit;
}

$now = date('Y-m-d H:i:s');

if ($complaintId > 0) {
    $existingStatus = '';
    $found = false;

    $stmtCheck = $link->prepare(
        'SELECT status
         FROM tbl_studentcomplaints
         WHERE complaintid = ? AND matnum = ?
         LIMIT 1'
    );
    if ($stmtCheck) {
        $stmtCheck->bind_param('is', $complaintId, $matnum);
        $stmtCheck->execute();
        $colStatus = null;
        $stmtCheck->bind_result($colStatus);
        if ($stmtCheck->fetch() === true) {
            $found = true;
            $existingStatus = trim((string) ($colStatus ?? ''));
        }
        $stmtCheck->close();
    }

    if (!$found) {
        header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Complaint record not found.'));
        exit;
    }

    if ($existingStatus !== 'Pending') {
        header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Only Pending complaints can be edited.'));
        exit;
    }

    $updated = false;
    $stmtUpdate = $link->prepare(
        'UPDATE tbl_studentcomplaints
         SET subject = ?, description = ?
         WHERE complaintid = ? AND matnum = ? AND status = \'Pending\'
         LIMIT 1'
    );
    if ($stmtUpdate) {
        $stmtUpdate->bind_param('ssis', $subject, $description, $complaintId, $matnum);
        $updated = $stmtUpdate->execute();
        $stmtUpdate->close();
    }

    if (!$updated) {
        header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Failed to update complaint.'));
        exit;
    }

    header('Location: ../dashboard.php?m=complaint&msg=' . urlencode('Complaint updated successfully!'));
    exit;
}

// Rate limit new submissions: 2-minute cooldown and max 5 per current semester
$cooldownSeconds = 120;
$maxPerSemester = 5;

$semesterCount = 0;
$lastSubmittedRaw = '';

$stmtRate = $link->prepare(
    'SELECT COUNT(*), MAX(datetimesubmitted)
     FROM tbl_studentcomplaints
     WHERE matnum = ?
       AND startyear = ?
       AND semester = ?
       AND status <> \'Cancelled\''
);
if ($stmtRate) {
    $stmtRate->bind_param('sis', $matnum, $startYear, $semester);
    $stmtRate->execute();
    $colCount = 0;
    $colLast = null;
    $stmtRate->bind_result($colCount, $colLast);
    if ($stmtRate->fetch() === true) {
        $semesterCount = (int) ($colCount ?? 0);
        $lastSubmittedRaw = trim((string) ($colLast ?? ''));
    }
    $stmtRate->close();
}

if ($semesterCount >= $maxPerSemester) {
    header(
        'Location: ../dashboard.php?m=complaint&emsg='
        . urlencode("You have reached the limit of {$maxPerSemester} complaints for this semester.")
    );
    exit;
}

if ($lastSubmittedRaw !== '') {
    $lastTs = strtotime($lastSubmittedRaw);
    if ($lastTs !== false) {
        $elapsed = time() - $lastTs;
        if ($elapsed < $cooldownSeconds) {
            $waitSec = $cooldownSeconds - $elapsed;
            header(
                'Location: ../dashboard.php?m=complaint&emsg='
                . urlencode("Please wait {$waitSec} second(s) before submitting another complaint.")
            );
            exit;
        }
    }
}

$inserted = false;
$emptyReply = '';
$initialStatus = 'Pending';

$stmtInsert = $link->prepare(
    'INSERT INTO tbl_studentcomplaints
     (subject, description, datetimesubmitted, replydatetime, replymessage, status, matnum, startyear, semester, adminid)
     VALUES (?, ?, ?, NULL, ?, ?, ?, ?, ?, NULL)'
);

if ($stmtInsert) {
    $stmtInsert->bind_param(
        'ssssssis',
        $subject,
        $description,
        $now,
        $emptyReply,
        $initialStatus,
        $matnum,
        $startYear,
        $semester
    );
    $inserted = $stmtInsert->execute();
    $stmtInsert->close();
}

if (!$inserted) {
    header('Location: ../dashboard.php?m=complaint&emsg=' . urlencode('Failed to submit complaint. Please try again.'));
    exit;
}

header('Location: ../dashboard.php?m=complaint&msg=' . urlencode('Complaint submitted successfully!'));
exit;
