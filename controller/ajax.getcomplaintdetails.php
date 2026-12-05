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
$sessionMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['auth_matnum'] ?? ''));

if ($credId <= 0 || $sessionMatnum === '') {
    http_response_code(403);
    echo '<div class="alert alert-danger mb-0">Session expired. Please log in again.</div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<div class="alert alert-warning mb-0">Invalid request method.</div>';
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo '<div class="alert alert-danger mb-0">Database connection unavailable.</div>';
    exit;
}

$rawId = $_POST['id'] ?? $_POST['complaintid'] ?? 0;
$complaintId = is_numeric((string) $rawId) ? (int) $rawId : 0;
$postedMatnum = trim((string) ($_POST['matnum'] ?? ''));

if ($complaintId <= 0) {
    http_response_code(400);
    echo '<div class="alert alert-warning mb-0">Invalid complaint ID.</div>';
    exit;
}

// Always scope lookup to the authenticated student's matricule
$targetMatnum = $postedMatnum !== '' && strcasecmp($postedMatnum, $sessionMatnum) === 0
    ? $sessionMatnum
    : $sessionMatnum;

$stmt = $link->prepare(
    'SELECT complaintid, subject, description, datetimesubmitted, replydatetime, replymessage, status, matnum, semester, startyear
     FROM tbl_studentcomplaints
     WHERE complaintid = ? AND matnum = ?
     LIMIT 1'
);

$row = null;
if ($stmt) {
    $stmt->bind_param('is', $complaintId, $targetMatnum);
    $stmt->execute();

    $cId = null;
    $cSubject = null;
    $cDescription = null;
    $cSubmitted = null;
    $cReplyDate = null;
    $cReplyMsg = null;
    $cStatus = null;
    $cMatnum = null;
    $cSemester = null;
    $cStartYear = null;

    $stmt->bind_result(
        $cId,
        $cSubject,
        $cDescription,
        $cSubmitted,
        $cReplyDate,
        $cReplyMsg,
        $cStatus,
        $cMatnum,
        $cSemester,
        $cStartYear
    );

    if ($stmt->fetch() === true) {
        $row = [
            'complaintid' => (int) ($cId ?? 0),
            'subject' => (string) ($cSubject ?? ''),
            'description' => (string) ($cDescription ?? ''),
            'datetimesubmitted' => (string) ($cSubmitted ?? ''),
            'replydatetime' => (string) ($cReplyDate ?? ''),
            'replymessage' => (string) ($cReplyMsg ?? ''),
            'status' => (string) ($cStatus ?? ''),
            'matnum' => (string) ($cMatnum ?? ''),
            'semester' => (string) ($cSemester ?? ''),
            'startyear' => (int) ($cStartYear ?? 0),
        ];
    }

    $stmt->close();
}

if (!$row) {
    http_response_code(404);
    echo '<div class="alert alert-warning mb-0">Complaint details not found.</div>';
    exit;
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$submittedFmt = $row['datetimesubmitted'] !== '' ? substr($row['datetimesubmitted'], 0, 16) : '—';
$replyDateRaw = $row['replydatetime'];
$replyDateFmt = ($replyDateRaw !== '' && $replyDateRaw !== '0000-00-00 00:00:00')
    ? substr($replyDateRaw, 0, 16)
    : 'Not replied yet';
$replyText = trim($row['replymessage']) !== '' ? nl2br($e($row['replymessage'])) : '<span class="text-muted">No response from administration yet.</span>';
$academicTerm = $row['startyear'] > 0
    ? $e((string) $row['startyear'] . '/' . (string) ($row['startyear'] + 1) . ' — Semester ' . $row['semester'])
    : '—';
?>
<div class="table-responsive">
    <table class="table table-bordered table-sm mb-0">
        <tbody>
            <tr>
                <th style="width: 35%;">Matricule</th>
                <td><?= $e($row['matnum']) ?></td>
            </tr>
            <tr>
                <th>Academic Period</th>
                <td><?= $academicTerm ?></td>
            </tr>
            <tr>
                <th>Date Submitted</th>
                <td><?= $e($submittedFmt) ?></td>
            </tr>
            <tr>
                <th>Status</th>
                <td><strong><?= $e($row['status']) ?></strong></td>
            </tr>
            <tr>
                <th>Subject</th>
                <td><strong><?= $e($row['subject']) ?></strong></td>
            </tr>
            <tr>
                <th>Complaint Details</th>
                <td><?= nl2br($e($row['description'])) ?></td>
            </tr>
            <tr>
                <th>Admin Reply</th>
                <td><?= $replyText ?></td>
            </tr>
            <tr>
                <th>Date Replied</th>
                <td><?= $e($replyDateFmt) ?></td>
            </tr>
        </tbody>
    </table>
</div>
