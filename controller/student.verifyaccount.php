<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';

use App\Auth\AuthManager;
use App\Auth\StudentAccountService;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Location: ../index.php?emsg=' . urlencode('Invalid request method.'));
    exit;
}

$matnum = trim((string) ($_GET['m'] ?? ''));
$code = trim((string) ($_GET['code'] ?? ''));
$email = trim((string) ($_GET['email'] ?? ''));

$service = new StudentAccountService($link);
$res = $service->verifyAndActivate($matnum, $code, $email);

$logs = new logs();
$logs->category = 'Student Account Activation';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null;

if (!$res['ok']) {
    $logs->description = "Activation failed for {$matnum} (status: " . ($res['status'] ?? 'unknown') . ')';
    $logs->context = ['matnum' => $matnum, 'status' => $res['status'] ?? 'unknown'];
    $logs->insert();

    header('Location: ../index.php?emsg=' . urlencode((string) ($res['error'] ?? 'Account activation failed.')));
    exit;
}

$student = $res['student'];
$auth->loginUser($student, 'Student', false);
$auth->hydrateStudentSession(
    (int) ($student['student_id'] ?? 0),
    (string) ($student['matnum'] ?? ''),
    (string) ($student['email'] ?? ''),
    (int) ($student['credential_id'] ?? 0)
);

$logs->userid = (int) ($student['id'] ?? 0) ?: null;
$logs->description = "Activated student account and signed in: {$student['matnum']}";
$logs->context = [
    'credential_id' => $student['credential_id'],
    'student_id' => $student['student_id'],
    'matnum' => $student['matnum'],
    'status' => 'active',
];
$logs->insert();

header('Location: ../dashboard.php?msg=' . urlencode('Your account is now active. Welcome!'));
exit;
