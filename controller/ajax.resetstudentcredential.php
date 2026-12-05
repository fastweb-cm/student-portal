<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use App\Auth\AuthManager;
use App\Mail\MailerService;

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if (!$auth->isAuthenticated() || (!$auth->hasRole('Admin') && (int) ($_SESSION['aid'] ?? 0) <= 0)) {
    http_response_code(403);
    echo '<span class="text-danger">Session expired or unauthorized access.</span>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<span class="text-danger">Invalid request method.</span>';
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo '<span class="text-danger">Database connection unavailable.</span>';
    exit;
}

$credentialId = (int) ($_POST['credentialid'] ?? 0);
$newPassword = (string) ($_POST['password'] ?? '');
$rawEmail = trim((string) ($_POST['email'] ?? ''));
$rawFullnames = trim((string) ($_POST['fullnames'] ?? ''));

if ($credentialId <= 0) {
    echo '<span class="text-danger">Invalid student credential ID.</span>';
    exit;
}

if (strlen($newPassword) < 6) {
    echo '<span class="text-danger">New password must be at least 6 characters long.</span>';
    exit;
}

$matnum = '';
$dbEmail = '';
$found = false;

$stmtLookup = $link->prepare(
    'SELECT matnum, email
     FROM tbl_studentcredentials
     WHERE credentialid = ?
     LIMIT 1'
);

if ($stmtLookup) {
    $stmtLookup->bind_param('i', $credentialId);
    $stmtLookup->execute();

    $colMatnum = null;
    $colEmail = null;
    $stmtLookup->bind_result($colMatnum, $colEmail);

    if ($stmtLookup->fetch() === true) {
        $found = true;
        $matnum = trim((string) ($colMatnum ?? ''));
        $dbEmail = trim((string) ($colEmail ?? ''));
    }

    $stmtLookup->close();
}

if (!$found) {
    echo '<span class="text-danger">Student credential record not found.</span>';
    exit;
}

$passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
if ($passwordHash === false) {
    echo '<span class="text-danger">Could not hash the new password.</span>';
    exit;
}

$updated = false;
$stmtUpdate = $link->prepare(
    'UPDATE tbl_studentcredentials
     SET password = ?
     WHERE credentialid = ?
     LIMIT 1'
);

if ($stmtUpdate) {
    $stmtUpdate->bind_param('si', $passwordHash, $credentialId);
    $updated = $stmtUpdate->execute();
    $stmtUpdate->close();
}

if (!$updated) {
    echo '<span class="text-danger">Failed to update student password.</span>';
    exit;
}

$targetEmail = $rawEmail !== '' && filter_var($rawEmail, FILTER_VALIDATE_EMAIL)
    ? $rawEmail
    : $dbEmail;
$displayName = $rawFullnames !== '' ? $rawFullnames : ($matnum !== '' ? $matnum : 'Student');

$mailNote = '';
if ($targetEmail !== '' && filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
    $mailer = new MailerService();
    $appUrl = htmlspecialchars($mailer->getAppUrl(), ENT_QUOTES, 'UTF-8');
    $safeName = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
    $safeMatnum = htmlspecialchars($matnum, ENT_QUOTES, 'UTF-8');
    $safePass = htmlspecialchars($newPassword, ENT_QUOTES, 'UTF-8');
    $subject = 'Password Reset Notice | HIBMAT Results Portal';

    $htmlBody = '<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Password Reset</title></head>
<body style="font-family:Arial,Helvetica,sans-serif;background:#f4f6f9;padding:24px;color:#1f2937;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
        <div style="background:#0d47a1;color:#ffffff;padding:18px 24px;">
            <h2 style="margin:0;font-size:18px;">HIBMAT Results Portal</h2>
        </div>
        <div style="padding:24px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 12px;">Hello <strong>' . $safeName . '</strong>,</p>
            <p style="margin:0 0 12px;">An administrator reset the password for your portal account (<strong>' . $safeMatnum . '</strong>).</p>
            <p style="margin:0 0 16px;">New Password: <strong>' . $safePass . '</strong></p>
            <p style="margin:0 0 16px;">Please sign in at <a href="' . $appUrl . '">' . $appUrl . '</a> and change your password after logging in.</p>
            <p style="margin:0;font-size:12px;color:#6b7280;">If you did not request this change, contact the HIBMAT portal administrator.</p>
        </div>
    </div>
</body>
</html>';

    $altBody = "Hello {$displayName},\n\n"
        . "Your HIBMAT Results Portal password for {$matnum} was reset to: {$newPassword}\n"
        . "Sign in at: {$mailer->getAppUrl()}\n";

    $mailRes = $mailer->send($targetEmail, $displayName, $subject, $htmlBody, $altBody);
    $mailNote = !empty($mailRes['ok'])
        ? ' Notification email sent.'
        : ' (Password updated, but email notification could not be sent.)';
}

if (file_exists(__DIR__ . '/../model/db.logs.php')) {
    include_once __DIR__ . '/../model/db.logs.php';
    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Student Credentials';
        $logs->datetime = date('Y-m-d H:i:s');
        $logs->userid = (int) ($_SESSION['aid'] ?? 0);
        $logs->description = "Reset password for credential #{$credentialId} ({$matnum})";
        $logs->insert();
    }
}

echo '<span class="text-success">Password reset successfully.' . htmlspecialchars($mailNote, ENT_QUOTES, 'UTF-8') . '</span>';
