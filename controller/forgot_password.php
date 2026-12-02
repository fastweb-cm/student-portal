<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
include_once __DIR__ . '/class_lib.php';

use App\Auth\AuthManager;
use App\Auth\LoginRateLimiter;
use App\Mail\MailerService;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../forgot-password.php');
    exit;
}

$logs = new logs();
$logs->category = 'Password Recovery';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null;

$identifier = trim((string) ($_POST['username'] ?? ''));
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

if ($identifier === '') {
    header('Location: ../forgot-password.php?emsg=' . urlencode('Please enter your matricule, username, or email address.'));
    exit;
}

$limiter = new LoginRateLimiter($link);
$bucketKey = $limiter->buildKey($clientIp, $identifier, 'forgot-password');
$rateStatus = $limiter->check($bucketKey);

if (!$rateStatus['allowed']) {
    $minutes = max(1, (int) ceil($rateStatus['retry_after'] / 60));
    $logs->description = "Rate limited account recovery attempt for {$identifier}";
    $logs->context = ['username' => $identifier, 'ip' => $clientIp, 'retry_after' => $rateStatus['retry_after']];
    $logs->insert();
    header('Location: ../forgot-password.php?emsg=' . urlencode("Too many reset requests. Try again in {$minutes} minute(s)."));
    exit;
}

// Verify captcha (count failure on mismatch)
$sessionCaptcha = (string) ($_SESSION['captcha'] ?? '');
$postedCaptcha = trim((string) ($_POST['captcha'] ?? ''));
if ($sessionCaptcha === '' || !hash_equals($sessionCaptcha, $postedCaptcha)) {
    $limiter->recordFailure($bucketKey);
    $logs->description = "Failed. Invalid Captcha for {$identifier}";
    $logs->context = ['username' => $identifier, 'ip' => $clientIp];
    $logs->insert();
    header('Location: ../forgot-password.php?username=' . urlencode($identifier) . '&emsg=' . urlencode('Invalid Security Code. Try again.'));
    exit;
}

$limiter->recordFailure($bucketKey);

$accountType = null;
$accountId = 0;
$targetEmail = '';
$recipientName = '';
$resolvedIdentifier = $identifier;

// 1. Check Student credentials
$stmtStudent = $link->prepare(
    'SELECT c.credentialid, c.matnum, c.email, c.status, u.fullnames
     FROM tbl_studentcredentials c
     LEFT JOIN tbl_uploadstudents u ON LOWER(u.matriculationno) = LOWER(c.matnum)
     WHERE LOWER(c.matnum) = LOWER(?) OR LOWER(c.email) = LOWER(?)
     LIMIT 1'
);
if ($stmtStudent) {
    $stmtStudent->bind_param('ss', $identifier, $identifier);
    $stmtStudent->execute();
    $stmtStudent->store_result();

    $row = null;
    if ($stmtStudent->num_rows > 0) {
        $sCredentialId = 0;
        $sMatnum = '';
        $sEmail = '';
        $sStatus = '';
        $sFullnames = null;
        $stmtStudent->bind_result($sCredentialId, $sMatnum, $sEmail, $sStatus, $sFullnames);
        if ($stmtStudent->fetch()) {
            $row = [
                'credentialid' => $sCredentialId,
                'matnum' => $sMatnum,
                'email' => $sEmail,
                'status' => $sStatus,
                'fullnames' => $sFullnames,
            ];
        }
    }
    $stmtStudent->free_result();
    $stmtStudent->close();

    if ($row && strtolower(trim((string) ($row['status'] ?? ''))) !== 'disabled' && !empty($row['email'])) {
        $accountType = 'Student';
        $accountId = (int) $row['credentialid'];
        $targetEmail = trim((string) $row['email']);
        $resolvedIdentifier = (string) ($row['matnum'] ?: $identifier);
        $recipientName = trim((string) ($row['fullnames'] ?? ''));
    }
}

// 2. Check Staff (`teacher` table: tusername, tregnum, email, canlogin)
if ($accountType === null) {
    $stmtStaff = $link->prepare(
        'SELECT teacherid, tusername, tregnum, email, tsurname, tothernames, canlogin
         FROM teacher
         WHERE LOWER(tusername) = LOWER(?) OR LOWER(email) = LOWER(?) OR LOWER(tregnum) = LOWER(?)
         LIMIT 1'
    );
    if ($stmtStaff) {
        $stmtStaff->bind_param('sss', $identifier, $identifier, $identifier);
        $stmtStaff->execute();
        $stmtStaff->store_result();

        $staffRow = null;
        if ($stmtStaff->num_rows > 0) {
            $tTeacherId = 0;
            $tUsername = '';
            $tRegnum = '';
            $tEmail = '';
            $tSurname = '';
            $tOthernames = '';
            $tCanLogin = 0;
            $stmtStaff->bind_result($tTeacherId, $tUsername, $tRegnum, $tEmail, $tSurname, $tOthernames, $tCanLogin);
            if ($stmtStaff->fetch()) {
                $staffRow = [
                    'teacherid' => $tTeacherId,
                    'tusername' => $tUsername,
                    'tregnum' => $tRegnum,
                    'email' => $tEmail,
                    'tsurname' => $tSurname,
                    'tothernames' => $tOthernames,
                    'canlogin' => $tCanLogin,
                ];
            }
        }
        $stmtStaff->free_result();
        $stmtStaff->close();

        if ($staffRow && (int) ($staffRow['canlogin'] ?? 0) === 1 && !empty($staffRow['email'])) {
            $accountType = 'Staff';
            $accountId = (int) $staffRow['teacherid'];
            $targetEmail = trim((string) $staffRow['email']);
            $resolvedIdentifier = (string) ($staffRow['tusername'] ?: $staffRow['email']);
            $recipientName = trim(((string) ($staffRow['tsurname'] ?? '')) . ' ' . ((string) ($staffRow['tothernames'] ?? '')));
        }
    }
}

$genericMsg = 'If an active account matches those details, a password reset link has been sent to its email address.';

if ($accountType !== null && $accountId > 0 && filter_var($targetEmail, FILTER_VALIDATE_EMAIL)) {
    $stmtInvalidate = $link->prepare(
        'UPDATE auth_password_resets
         SET used_at = NOW()
         WHERE account_type = ? AND account_id = ? AND used_at IS NULL'
    );
    if ($stmtInvalidate) {
        $stmtInvalidate->bind_param('si', $accountType, $accountId);
        $stmtInvalidate->execute();
        $stmtInvalidate->close();
    }

    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresMinutes = 30;
    $expiresAt = date('Y-m-d H:i:s', time() + ($expiresMinutes * 60));

    $stmtInsert = $link->prepare(
        'INSERT INTO auth_password_resets (account_type, account_id, identifier, token_hash, expires_at)
         VALUES (?, ?, ?, ?, ?)'
    );
    if ($stmtInsert) {
        $stmtInsert->bind_param('sisss', $accountType, $accountId, $resolvedIdentifier, $tokenHash, $expiresAt);
        $stmtInsert->execute();
        $stmtInsert->close();
    }

    $mailer = new MailerService();
    $mailResult = $mailer->sendPasswordResetEmail(
        $targetEmail,
        $resolvedIdentifier,
        $rawToken,
        $recipientName,
        $expiresMinutes
    );

    $logs->userid = $accountId;
    $logs->description = "Password reset link requested for {$accountType} ({$resolvedIdentifier})";
    $logs->context = [
        'account_type' => $accountType,
        'account_id' => $accountId,
        'mail_sent' => (bool) ($mailResult['ok'] ?? false),
        'mail_error' => $mailResult['error'] ?? null,
        'ip' => $clientIp,
    ];
    $logs->insert();
}

header('Location: ../forgot-password.php?msg=' . urlencode($genericMsg));
exit;
