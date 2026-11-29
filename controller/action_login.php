<?php

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../model/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
include_once __DIR__ . '/class_lib.php';

use App\Auth\AuthManager;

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

$sessionCaptcha = (string) ($_SESSION['captcha'] ?? '');
$postedCaptcha = trim((string) ($_POST['captcha'] ?? ''));
if ($sessionCaptcha === '' || $sessionCaptcha !== $postedCaptcha) {
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Invalid Captcha'));
    exit;
}

$login = new Login();
$authenticated = $login->Authenticate($username, $pwd, $role);

if (!$authenticated) {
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

$userPayload = [
    'id' => $role === 'Student' ? (int) $login->studentid : (int) $login->teacherid,
    'surname' => (string) ($login->surname ?? ''),
    'othernames' => (string) ($login->othernames ?? ''),
    'position' => (string) ($login->position ?? $role),
];

$auth->loginUser($userPayload, $role, $rememberMe);

$logs->userid = (int) $login->teacherid;
$logs->description = 'Successful. Login as ' . $role;
$logs->insert();

$redirect = match ($role) {
    'Student' => 'students/studenthome.php',
    'Teacher' => '../teacher.home.php',
    default => '../admin.home.php',
};

header("Location: {$redirect}");
exit;
