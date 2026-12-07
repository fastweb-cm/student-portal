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
$pwd = (string) ($_POST['pwd'] ?? $_POST['password'] ?? '');
$rememberMe = !empty($_POST['remember_me']);
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

if ($username === '') {
    $logs->description = 'Failed. Username/Matricule/Email not filled';
    $logs->context = ['ip' => $clientIp];
    $logs->insert();
    header('Location: ../index.php?emsg=' . urlencode('Please enter your username, matricule, or email.'));
    exit;
}

if ($pwd === '') {
    $logs->description = 'Failed. Password not filled';
    $logs->context = ['username' => $username, 'ip' => $clientIp];
    $logs->insert();
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Please enter your password.'));
    exit;
}

$limiter = new LoginRateLimiter($link); // 5 attempts / 15 min window & lock
$bucketKey = $limiter->buildKey($clientIp, $username, 'unified');

// Block early if already rate-limited
$rateStatus = $limiter->check($bucketKey);
if (!$rateStatus['allowed']) {
    $minutes = max(1, (int) ceil($rateStatus['retry_after'] / 60));
    $logs->description = "Rate limited login attempt for {$username}";
    $logs->context = ['username' => $username, 'ip' => $clientIp, 'retry_after' => $rateStatus['retry_after']];
    $logs->insert();
    header(
        'Location: ../index.php?username=' . urlencode($username)
        . '&emsg=' . urlencode("Too many failed login attempts. Try again in {$minutes} minute(s).")
    );
    exit;
}

// Verify captcha (count failure on mismatch)
$sessionCaptcha = (string) ($_SESSION['captcha'] ?? '');
$postedCaptcha = trim((string) ($_POST['captcha'] ?? ''));
if ($sessionCaptcha === '' || !hash_equals($sessionCaptcha, $postedCaptcha)) {
    $limiter->recordFailure($bucketKey);
    $logs->description = "Failed. Invalid Captcha for {$username}";
    $logs->context = ['username' => $username, 'ip' => $clientIp];
    $logs->insert();
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Invalid Security Code. Try again.'));
    exit;
}

// 1. Check if identifier matches a Student credential record
$stmtStudent = $link->prepare(
    'SELECT credentialid, matnum, email, password, status, prooffilepath
     FROM tbl_studentcredentials
     WHERE LOWER(matnum) = LOWER(?) OR LOWER(email) = LOWER(?)
     LIMIT 1'
);
$studentCred = null;
if ($stmtStudent) {
    $stmtStudent->bind_param('ss', $username, $username);
    $stmtStudent->execute();
    $stmtStudent->store_result();

    if ($stmtStudent->num_rows > 0) {
        $cCredentialId = 0;
        $cMatnum = '';
        $cEmail = '';
        $cPassword = '';
        $cStatus = '';
        $cProofFilePath = '';
        $stmtStudent->bind_result($cCredentialId, $cMatnum, $cEmail, $cPassword, $cStatus, $cProofFilePath);
        if ($stmtStudent->fetch()) {
            $studentCred = [
                'credentialid' => $cCredentialId,
                'matnum' => $cMatnum,
                'email' => $cEmail,
                'password' => $cPassword,
                'status' => $cStatus,
                'prooffilepath' => $cProofFilePath,
            ];
        }
    }
    $stmtStudent->free_result();
    $stmtStudent->close();
}

if ($studentCred !== null) {
    $status = strtolower(trim((string) ($studentCred['status'] ?? '')));
    $matnum = (string) ($studentCred['matnum'] ?? '');
    $email = (string) ($studentCred['email'] ?? '');
    $credentialId = (int) ($studentCred['credentialid'] ?? 0);

    if ($status === '' || $status === 'signup') {
        header('Location: ../signup.php?emsg=' . urlencode('You have to register your account first. Click on Sign Up to do so.'));
        exit;
    }
    if ($status === 'activate') {
        header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Your account needs activation. Check your email for the activation link.'));
        exit;
    }
    if ($status === 'disabled') {
        $logs->description = "Blocked Student login (disabled): {$matnum}";
        $logs->context = ['credential_id' => $credentialId, 'matnum' => $matnum, 'ip' => $clientIp];
        $logs->insert();
        header('Location: ../index.php?emsg=' . urlencode('Your account is disabled. Please contact the administrator.'));
        exit;
    }

    $storedHash = (string) ($studentCred['password'] ?? '');
    $passwordValid = (str_starts_with($storedHash, '$2y$') || str_starts_with($storedHash, '$argon2'))
        ? password_verify($pwd, $storedHash)
        : ($storedHash !== '' && hash_equals($storedHash, sha1($pwd)));

    if (!$passwordValid) {
        $limiter->recordFailure($bucketKey);
        $logs->description = "Failed Student login (invalid password): {$matnum}";
        $logs->context = ['credential_id' => $credentialId, 'matnum' => $matnum, 'ip' => $clientIp];
        $logs->insert();
        header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Invalid password.'));
        exit;
    }

    $limiter->clear($bucketKey);

    $studentId = 0;
    $fullnames = '';
    $sregnum = $matnum;

    $stmtProfile = $link->prepare(
        'SELECT studentid, matriculationno, fullnames
         FROM tbl_uploadstudents
         WHERE LOWER(matriculationno) = LOWER(?)
         LIMIT 1'
    );
    if ($stmtProfile) {
        $stmtProfile->bind_param('s', $matnum);
        $stmtProfile->execute();
        $stmtProfile->store_result();

        if ($stmtProfile->num_rows > 0) {
            $pStudentId = 0;
            $pMatriculationNo = '';
            $pFullnames = '';
            $stmtProfile->bind_result($pStudentId, $pMatriculationNo, $pFullnames);
            if ($stmtProfile->fetch()) {
                $studentId = (int) $pStudentId;
                $sregnum = (string) ($pMatriculationNo ?: $matnum);
                $fullnames = trim((string) ($pFullnames ?? ''));
            }
        }
        $stmtProfile->free_result();
        $stmtProfile->close();
    }

    // Resolve student photo path from prooffilepath
    $photoPath = null;
    $proofFile = basename((string) ($studentCred['prooffilepath'] ?? ''));
    if ($proofFile !== '' && is_file(__DIR__ . '/../assets/uploads/avatars/' . $proofFile)) {
        $photoPath = 'assets/uploads/avatars/' . $proofFile;
    }

    $effectiveUserId = $studentId > 0 ? $studentId : $credentialId;

    $auth->loginUser([
        'id' => $effectiveUserId,
        'surname' => $fullnames !== '' ? $fullnames : $sregnum,
        'othernames' => '',
        'position' => 'Student',
    ], 'Student', $rememberMe);

    $auth->hydrateStudentSession($studentId, $sregnum, $email, $credentialId);
    $_SESSION['photo'] = $photoPath;

    $logs->userid = $effectiveUserId;
    $logs->description = "Successful. Login as Student ({$sregnum})";
    $logs->context = [
        'role' => 'Student',
        'student_id' => $studentId,
        'credential_id' => $credentialId,
        'matnum' => $sregnum,
        'ip' => $clientIp,
    ];
    $logs->insert();

    header('Location: ../dashboard.php?m=profile&msg=' . urlencode('Welcome back!'));
    exit;
}

// 2. Otherwise authenticate against Staff / Admin accounts
$login = new Login();
$requestedRole = trim((string) ($_POST['role'] ?? ''));

$authenticated = $login->Authenticate($username, $pwd, $requestedRole !== '' ? $requestedRole : 0);

if (!$authenticated) {
    $limiter->recordFailure($bucketKey);
    $logs->description = "Fail. Invalid Credentials Username: {$username}";
    $logs->context = ['username' => $username, 'role' => $requestedRole ?: 'Staff', 'ip' => $clientIp];
    $logs->insert();
    header('Location: ../index.php?username=' . urlencode($username) . '&emsg=' . urlencode('Wrong login information. Try again or see administrator'));
    exit;
}

if (((int) ($login->canlogin ?? 0)) === 0) {
    $logs->userid = (int) $login->teacherid;
    $logs->description = 'Failed. Account does not have permission to login';
    $logs->context = ['username' => $username, 'role' => (string) ($login->position ?? ''), 'teacherid' => (int) $login->teacherid, 'ip' => $clientIp];
    $logs->insert();
    header('Location: ../index.php?emsg=' . urlencode("You don't have permission to Login. Contact System Administrator!"));
    exit;
}

$resolvedRole = trim((string) ($login->position ?? ''));
if ($resolvedRole === '') {
    $resolvedRole = $requestedRole !== '' ? $requestedRole : 'Admin';
}

$limiter->clear($bucketKey);

$userPayload = [
    'id' => (int) $login->teacherid,
    'surname' => (string) ($login->surname ?? ''),
    'othernames' => (string) ($login->othernames ?? ''),
    'position' => (string) ($login->position ?? $resolvedRole),
];

$auth->loginUser($userPayload, $resolvedRole, $rememberMe);

// Populate staff session photo from teacher.tphoto (or null)
$staffPhoto = null;
$tid = (int) $login->teacherid;
if ($tid > 0) {
    $stmtStaffPhoto = $link->prepare('SELECT tphoto FROM teacher WHERE teacherid = ? LIMIT 1');
    if ($stmtStaffPhoto) {
        $stmtStaffPhoto->bind_param('i', $tid);
        $stmtStaffPhoto->execute();
        $stmtStaffPhoto->store_result();

        if ($stmtStaffPhoto->num_rows > 0) {
            $tPhoto = null;
            $stmtStaffPhoto->bind_result($tPhoto);
            if ($stmtStaffPhoto->fetch() && !empty($tPhoto)) {
                $staffPhoto = 'data:image/jpeg;base64,' . base64_encode((string) $tPhoto);
            }
        }
        $stmtStaffPhoto->free_result();
        $stmtStaffPhoto->close();
    }
}
$_SESSION['photo'] = $staffPhoto;

$logs->userid = $tid;
$logs->description = 'Successful. Login as ' . $role;
$logs->context = ['username' => $username, 'role' => $role, 'ip' => $clientIp];
$logs->insert();

header('Location: ../dashboard.php?m=profile');
exit;
