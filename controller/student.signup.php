<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';

use App\Auth\AuthManager;
use App\Auth\StudentAccountService;
use App\Mail\MailerService;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php');
    exit;
}

$_SESSION['sessignup'] = [
    'matnum' => trim((string) ($_POST['matnum'] ?? '')),
    'email' => trim((string) ($_POST['email'] ?? '')),
    'tel' => trim((string) ($_POST['tel'] ?? '')),
];

$logs = new logs();
$logs->category = 'Student Sign Up';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = (int) ($_SESSION['auth_user_id'] ?? $_SESSION['aid'] ?? 0) ?: null;

$matnum = $_SESSION['sessignup']['matnum'];
$email = $_SESSION['sessignup']['email'];
$tel = $_SESSION['sessignup']['tel'];
$password = (string) ($_POST['password'] ?? '');
$cpassword = (string) ($_POST['cpassword'] ?? '');
$passToken = trim((string) ($_POST['pass_token'] ?? ''));

if ($matnum === '' || $email === '' || $tel === '' || $password === '' || $passToken === '') {
    header('Location: ../signup.php?emsg=' . urlencode('Please fill in all required fields.'));
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: ../signup.php?emsg=' . urlencode('Email format is invalid (e.g., name@domain.com).'));
    exit;
}

if (!ctype_digit($tel)) {
    header('Location: ../signup.php?emsg=' . urlencode('Telephone number should contain digits only.'));
    exit;
}

if (strlen($password) < 6) {
    header('Location: ../signup.php?emsg=' . urlencode('Password must be at least 6 characters long.'));
    exit;
}

if (!hash_equals($password, $cpassword)) {
    header('Location: ../signup.php?emsg=' . urlencode('Confirm Password does not match Password.'));
    exit;
}

$service = new StudentAccountService($link);
$result = $service->registerWithPassToken($matnum, $email, $tel, $password, $passToken);

if (!$result['ok']) {
    $errMsg = (string) ($result['error'] ?? 'Sign up could not be completed.');
    if (!empty($result['hint_email'])) {
        $errMsg .= ' Expected email pattern: ' . $result['hint_email'] . '.';
    }

    $logs->description = "Failed Student Sign Up for {$matnum}: {$errMsg}";
    $logs->context = ['matnum' => $matnum, 'email' => $email];
    $logs->insert();

    header('Location: ../signup.php?emsg=' . urlencode($errMsg));
    exit;
}

unset($_SESSION['sessignup']);

$data = $result['data'];

// Fetch student full name from tbl_uploadstudents for a personalized greeting
$studentName = (string) $data['matnum'];
$stmtName = $link->prepare(
    'SELECT fullnames
     FROM tbl_uploadstudents
     WHERE LOWER(matriculationno) = LOWER(?)
     LIMIT 1'
);
if ($stmtName) {
    $lookupMatnum = (string) $data['matnum'];
    $stmtName->bind_param('s', $lookupMatnum);
    $stmtName->execute();
    $stmtName->store_result();

    if ($stmtName->num_rows > 0) {
        $fullnames = null;
        $stmtName->bind_result($fullnames);
        if ($stmtName->fetch()) {
            $fullName = trim((string) ($fullnames ?? ''));
            if ($fullName !== '') {
                $studentName = $fullName;
            }
        }
    }
    $stmtName->free_result();
    $stmtName->close();
}

$mailer = new MailerService();
$mailResult = $mailer->sendStudentActivationEmail(
    (string) $data['email'],
    (string) $data['matnum'],
    (string) $data['activation_code'],
    $studentName
);

$logs->description = $mailResult['ok']
    ? "{$data['matnum']} signed up and activation email sent"
    : "{$data['matnum']} signed up (status: activate), but activation email failed";
$logs->context = [
    'credential_id' => $data['credential_id'],
    'matnum' => $data['matnum'],
    'email' => $data['email'],
    'next_status' => 'activate',
    'mail_sent' => $mailResult['ok'],
    'mail_error' => $mailResult['error'] ?? null,
];
$logs->insert();

if (!$mailResult['ok']) {
    header(
        'Location: ../index.php?username=' . urlencode((string) $data['matnum'])
        . '&msg=' . urlencode('Account registered, but we could not send the activation email right now. Please contact the administrator to resend your activation email.')
    );
    exit;
}

header(
    'Location: ../index.php?username=' . urlencode((string) $data['matnum'])
    . '&msg=' . urlencode('Registration successful! Check your email inbox or spam folder to activate your account before signing in.')
);
exit;
