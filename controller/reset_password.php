<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
include_once __DIR__ . '/class_lib.php';

use App\Auth\AuthManager;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$rawToken = trim((string) ($_POST['token'] ?? ''));
$password = (string) ($_POST['password'] ?? '');
$cpassword = (string) ($_POST['cpassword'] ?? '');
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

if ($rawToken === '' || !ctype_xdigit($rawToken)) {
    header('Location: ../forgot-password.php?emsg=' . urlencode('Invalid or missing reset token.'));
    exit;
}

if (strlen($password) < 6) {
    header('Location: ../reset-password.php?token=' . urlencode($rawToken) . '&emsg=' . urlencode('Password must be at least 6 characters long.'));
    exit;
}

if (!hash_equals($password, $cpassword)) {
    header('Location: ../reset-password.php?token=' . urlencode($rawToken) . '&emsg=' . urlencode('Confirm Password does not match Password.'));
    exit;
}

$tokenHash = hash('sha256', $rawToken);

$stmt = $link->prepare(
    'SELECT id, account_type, account_id, identifier, expires_at, used_at
     FROM auth_password_resets
     WHERE token_hash = ?
     LIMIT 1'
);
$resetRow = null;
if ($stmt) {
    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $rId = 0;
        $rAccountType = '';
        $rAccountId = 0;
        $rIdentifier = '';
        $rExpiresAt = '';
        $rUsedAt = null;
        $stmt->bind_result($rId, $rAccountType, $rAccountId, $rIdentifier, $rExpiresAt, $rUsedAt);
        if ($stmt->fetch()) {
            $resetRow = [
                'id' => $rId,
                'account_type' => $rAccountType,
                'account_id' => $rAccountId,
                'identifier' => $rIdentifier,
                'expires_at' => $rExpiresAt,
                'used_at' => $rUsedAt,
            ];
        }
    }
    $stmt->free_result();
    $stmt->close();
}

if (
    !$resetRow
    || $resetRow['used_at'] !== null
    || strtotime((string) $resetRow['expires_at']) <= time()
) {
    header('Location: ../forgot-password.php?emsg=' . urlencode('This reset link is invalid or has expired. Please request a new one.'));
    exit;
}

$accountType = (string) $resetRow['account_type'];
$accountId = (int) $resetRow['account_id'];
$newHash = password_hash($password, PASSWORD_DEFAULT);

$updated = false;
if ($accountType === 'Student') {
    $stmtUpd = $link->prepare('UPDATE tbl_studentcredentials SET password = ? WHERE credentialid = ?');
    if ($stmtUpd) {
        $stmtUpd->bind_param('si', $newHash, $accountId);
        $updated = $stmtUpd->execute() && $stmtUpd->affected_rows >= 0;
        $stmtUpd->close();
    }
} elseif ($accountType === 'Staff') {
    $stmtUpd = $link->prepare('UPDATE teacher SET tpassword = ? WHERE teacherid = ?');
    if ($stmtUpd) {
        $stmtUpd->bind_param('si', $newHash, $accountId);
        $updated = $stmtUpd->execute() && $stmtUpd->affected_rows >= 0;
        $stmtUpd->close();
    }
}

if (!$updated) {
    header('Location: ../reset-password.php?token=' . urlencode($rawToken) . '&emsg=' . urlencode('Could not update password. Please try again.'));
    exit;
}

$stmtMarkUsed = $link->prepare('UPDATE auth_password_resets SET used_at = NOW() WHERE id = ?');
if ($stmtMarkUsed) {
    $rid = (int) $resetRow['id'];
    $stmtMarkUsed->bind_param('i', $rid);
    $stmtMarkUsed->execute();
    $stmtMarkUsed->close();
}

$stmtRevoke = $link->prepare('DELETE FROM auth_remember_tokens WHERE user_type = ? AND user_id = ?');
if ($stmtRevoke) {
    $stmtRevoke->bind_param('si', $accountType, $accountId);
    $stmtRevoke->execute();
    $stmtRevoke->close();
}

$logs = new logs();
$logs->category = 'Password Recovery';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = $accountId;
$logs->description = "Password reset completed for {$accountType} ({$resetRow['identifier']})";
$logs->context = ['account_type' => $accountType, 'account_id' => $accountId, 'ip' => $clientIp];
$logs->insert();

header('Location: ../index.php?msg=' . urlencode('Password updated successfully. You can now sign in.'));
exit;
