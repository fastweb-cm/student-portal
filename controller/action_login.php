<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../model/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
include_once __DIR__ . '/class_lib.php';

use App\Auth\AuthManager;
use App\Auth\LoginRateLimiter;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?loginrequest=1');
    exit;
}

$logs = new logs();
$logs->category = 'Login';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null;

$username = trim((string) ($_POST['username'] ?? ''));
$pwd = trim((string) ($_POST['pwd'] ?? ''));
$role = trim((string) ($_POST['role'] ?? ''));
if ($role === '') {
    $role = 'Admin';
}
$rememberMe = !empty($_POST['remember_me']);

if ($username === '') {
    $logs->description = 'Failed. Username not filled';
    $logs->insert();
    header('Location: ../index.php?emsg=' . urlencode('Fill a username'));
    exit;
}

if ($pwd === '') {
    $logs->description = 'Failed. User password not filled';
    $logs->insert();
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Fill your password'));
    exit;
}

$limiter = new LoginRateLimiter($link); // 5 attempts / 15 min window & lock
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
$bucketKey = $limiter->buildKey($clientIp, $username, $role);

// Block early if already rate-limited
$rateStatus = $limiter->check($bucketKey);
if (!$rateStatus['allowed']) {
    $minutes = max(1, (int) ceil($rateStatus['retry_after'] / 60));
    $logs->description = "Rate limited login attempt. Username: {$username}, Role: {$role}, IP: {$clientIp}";
    $logs->insert();
    header(
        'Location: ../index.php?username=' . urlencode($username)
        . '&emsg=' . urlencode("Too many failed login attempts. Try again in {$minutes} minute(s).")
    );
    exit;
}

// Count wrong captcha as a failed attempt
$sessionCaptcha = (string) ($_SESSION['captcha'] ?? '');
$postedCaptcha = trim((string) ($_POST['captcha'] ?? ''));
if ($sessionCaptcha === '' || $sessionCaptcha !== $postedCaptcha) {
    $limiter->recordFailure($bucketKey);
    $logs->description = "Failed. Invalid Captcha. Username: {$username}, Role: {$role}";
    $logs->insert();
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Invalid Captcha'));
    exit;
}

// Authenticate credentials
$login = new Login();
$authenticated = $login->Authenticate($username, $pwd, $role);

if (!$authenticated) {
    $limiter->recordFailure($bucketKey);
    $logs->description = "Fail. Invalid Credentials Username: {$username}";
    $logs->insert();
    header('Location: ../index.php?emsg=' . urlencode('Wrong login information. Try again or see administrator'));
    exit;
}

if ($role !== 'Student' && ((int) ($login->canlogin ?? 0)) === 0) {
    $logs->userid = (int) $login->teacherid;
    $logs->description = 'Failed. Account does not have permission to login';
    $logs->insert();
    header('Location: ../index.php?emsg=' . urlencode("You don't have permission to Login. Contact System Administrator!"));
    exit;
}

// Reset rate limit bucket on successful login
$limiter->clear($bucketKey);

$userPayload = [
    'id' => $role === 'Student' ? (int) $login->studentid : (int) $login->teacherid,
    'surname' => (string) ($login->surname ?? ''),
    'othernames' => (string) ($login->othernames ?? ''),
    'position' => (string) ($login->position ?? $role),
];

$auth->loginUser($userPayload, $role, $rememberMe);

$logs->userid = $role === 'Student' ? (int) $login->studentid : (int) $login->teacherid;
$logs->description = 'Successful. Login as ' . $role;
$logs->insert();

header('Location: ../dashboard.php');
exit;
