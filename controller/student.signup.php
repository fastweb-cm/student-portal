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

$rawEnrollYear = trim((string) ($_POST['enroll_year'] ?? ''));
$rawLastFour = preg_replace('/\D+/', '', trim((string) ($_POST['last_four'] ?? ''))) ?? '';
$gender = strtoupper(trim((string) ($_POST['gender'] ?? '')));
$dobInput = trim((string) ($_POST['dob'] ?? ''));
$pob = trim((string) ($_POST['pob'] ?? ''));
$selectedStudentId = (int) ($_POST['selected_student_id'] ?? 0);

$enrollYearInt = ctype_digit($rawEnrollYear) ? (int) $rawEnrollYear : 0;
$currentYear = (int) date('Y');
$hasEnrollYear = ($enrollYearInt >= 2013 && $enrollYearInt <= $currentYear);
$hasLastFour = (strlen($rawLastFour) === 4 && ctype_digit($rawLastFour));

$yy = $hasEnrollYear ? sprintf('%02d', $enrollYearInt % 100) : '';
$computedKey = ($hasEnrollYear && $hasLastFour)
    ? sprintf('%s-%s', $yy, $rawLastFour)
    : trim((string) ($_POST['matnum'] ?? ''));

$_SESSION['sessignup'] = [
    'pass_token'           => trim((string) ($_POST['pass_token'] ?? '')),
    'enroll_year'          => $rawEnrollYear,
    'last_four'            => $rawLastFour,
    'matnum'               => $computedKey,
    'email'                => trim((string) ($_POST['email'] ?? '')),
    'tel'                  => trim((string) ($_POST['tel'] ?? '')),
    'gender'               => $gender,
    'dob'                  => $dobInput,
    'pob'                  => $pob,
    'selected_student_id'  => $selectedStudentId > 0 ? $selectedStudentId : 0,
];

$logs = new logs();
$logs->category = 'Student Sign Up';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = (int) ($_SESSION['auth_user_id'] ?? $_SESSION['aid'] ?? 0) ?: null;

$email = $_SESSION['sessignup']['email'];
$tel = $_SESSION['sessignup']['tel'];
$password = (string) ($_POST['password'] ?? '');
$cpassword = (string) ($_POST['cpassword'] ?? '');
$passToken = $_SESSION['sessignup']['pass_token'];

$todayImmutable = new \DateTimeImmutable('today');
$dobDate = \DateTimeImmutable::createFromFormat('!d-m-Y', $dobInput);

if (
    !$dobDate
    || \DateTimeImmutable::getLastErrors() !== false && (
        (\DateTimeImmutable::getLastErrors()['warning_count'] ?? 0) > 0
        || (\DateTimeImmutable::getLastErrors()['error_count'] ?? 0) > 0
    )
    || $dobDate->format('d-m-Y') !== $dobInput
    || $dobDate > $todayImmutable
) {
    header('Location: ../signup.php?emsg=' . urlencode('Please enter a valid date of birth in dd-mm-yyyy format.'));
    exit;
}

// Normalized for MySQL DATE column and logging
$dob = $dobDate->format('Y-m-d');

if (
    !$hasEnrollYear
    || !$hasLastFour
    || $gender === ''
    || $dob === ''
    || $pob === ''
    || $email === ''
    || $tel === ''
    || $password === ''
    || $passToken === ''
) {
    header('Location: ../signup.php?emsg=' . urlencode('Please fill in all required fields, including enrollment year, last 4 digits of matricule, gender, date of birth, and place of birth.'));
    exit;
}

if (!in_array($gender, ['M', 'F'], true)) {
    header('Location: ../signup.php?emsg=' . urlencode('Please select a valid gender (M or F).'));
    exit;
}

if (mb_strlen($pob) > 200) {
    header('Location: ../signup.php?emsg=' . urlencode('Place of birth must be 200 characters or fewer.'));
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

// Disambiguate matricule records matching enrollment year (YY) + last 4 digits (XXXX)
$resolvedMatnum = $computedKey;

if ($selectedStudentId > 0) {
    $stmtPick = $link->prepare(
        'SELECT studentid, matriculationno
         FROM tbl_uploadstudents
         WHERE studentid = ?
         LIMIT 1'
    );
    if ($stmtPick) {
        $stmtPick->bind_param('i', $selectedStudentId);
        $stmtPick->execute();
        $pickId = 0;
        $pickMat = null;
        $stmtPick->bind_result($pickId, $pickMat);
        if ($stmtPick->fetch() === true && trim((string) $pickMat) !== '') {
            $resolvedMatnum = trim((string) $pickMat);
        } else {
            $selectedStudentId = 0;
        }
        $stmtPick->close();
    }
} else {
    $likeSuffix = '%' . $rawLastFour;
    $stmtMatches = $link->prepare(
        'SELECT studentid, matriculationno, fullnames, programme, department, faculty, `option`
         FROM tbl_uploadstudents
         WHERE matriculationno LIKE ?
         ORDER BY fullnames ASC'
    );
    $candidates = [];
    if ($stmtMatches) {
        $stmtMatches->bind_param('s', $likeSuffix);
        $stmtMatches->execute();
        $cId = 0;
        $cMat = $cName = $cProg = $cDept = $cFac = $cOpt = null;
        $stmtMatches->bind_result($cId, $cMat, $cName, $cProg, $cDept, $cFac, $cOpt);
        while ($stmtMatches->fetch() === true) {
            $matStr = trim((string) ($cMat ?? ''));
            if ($matStr !== '' && str_contains(strtoupper($matStr), $yy)) {
                $candidates[] = [
                    'studentid'       => (int) $cId,
                    'matriculationno' => $matStr,
                    'fullnames'       => trim((string) ($cName ?? '')),
                    'programme'       => trim((string) ($cProg ?? '')),
                    'department'      => trim((string) ($cDept ?? '')),
                    'faculty'         => trim((string) ($cFac ?? '')),
                    'option'          => trim((string) ($cOpt ?? '')),
                ];
            }
        }
        $stmtMatches->close();
    }

    if (count($candidates) === 0) {
        header('Location: ../signup.php?emsg=' . urlencode("No student record found for enrollment year {$enrollYearInt} ending in {$rawLastFour}."));
        exit;
    }

    if (count($candidates) > 1) {
        $_SESSION['signup_candidates'] = $candidates;
        header('Location: ../signup.php?pick_student=1');
        exit;
    }

    unset($_SESSION['signup_candidates']);
    $selectedStudentId = (int) $candidates[0]['studentid'];
    $resolvedMatnum = (string) $candidates[0]['matriculationno'];
}

$service = new StudentAccountService($link);
$result = $service->registerWithPassToken(
    $resolvedMatnum,
    $email,
    $tel,
    $password,
    $passToken,
    $selectedStudentId
);

if (!$result['ok']) {
    $errMsg = (string) ($result['error'] ?? 'Sign up could not be completed.');
    if (!empty($result['hint_email'])) {
        $errMsg .= ' Expected email pattern: ' . $result['hint_email'] . '.';
    }

    $logs->description = "Failed Student Sign Up for {$resolvedMatnum}: {$errMsg}";
    $logs->context = [
        'matnum' => $resolvedMatnum,
        'student_id' => $selectedStudentId,
        'enroll_year' => $enrollYearInt,
        'last_four' => $rawLastFour,
        'email' => $email,
    ];
    $logs->insert();

    header('Location: ../signup.php?emsg=' . urlencode($errMsg));
    exit;
}

unset($_SESSION['sessignup'], $_SESSION['signup_candidates']);

$data = $result['data'];
$finalMatnum = (string) ($data['matnum'] ?? $resolvedMatnum);
$finalStudentId = (int) ($data['student_id'] ?? $selectedStudentId);

// Update student biodata (gender, dob, pob) in tbl_uploadstudents on successful registration
$studentName = (string) ($data['student_name'] ?? $finalMatnum);
if ($finalStudentId > 0) {
    $stmtUpdBiodata = $link->prepare(
        'UPDATE tbl_uploadstudents
         SET gender = ?, dob = ?, pob = ?
         WHERE studentid = ?
         LIMIT 1'
    );
    if ($stmtUpdBiodata) {
        $stmtUpdBiodata->bind_param('sssi', $gender, $dob, $pob, $finalStudentId);
        $stmtUpdBiodata->execute();
        $stmtUpdBiodata->close();
    }
} else {
    $stmtUpdBiodata = $link->prepare(
        'UPDATE tbl_uploadstudents
         SET gender = ?, dob = ?, pob = ?
         WHERE LOWER(matriculationno) = LOWER(?)'
    );
    if ($stmtUpdBiodata) {
        $stmtUpdBiodata->bind_param('ssss', $gender, $dob, $pob, $finalMatnum);
        $stmtUpdBiodata->execute();
        $stmtUpdBiodata->close();
    }
}

$mailer = new MailerService();
$mailResult = $mailer->sendStudentActivationEmail(
    (string) $data['email'],
    $finalMatnum,
    (string) $data['activation_code'],
    $studentName
);

$logs->description = $mailResult['ok']
    ? "{$finalMatnum} signed up and activation email sent"
    : "{$finalMatnum} signed up (status: activate), but activation email failed";
$logs->context = [
    'credential_id' => $data['credential_id'],
    'student_id' => $finalStudentId,
    'matnum' => $finalMatnum,
    'enroll_year' => $enrollYearInt,
    'last_four' => $rawLastFour,
    'gender' => $gender,
    'dob' => $dob,
    'pob' => $pob,
    'email' => $data['email'],
    'next_status' => 'activate',
    'mail_sent' => $mailResult['ok'],
    'mail_error' => $mailResult['error'] ?? null,
];
$logs->insert();

if (!$mailResult['ok']) {
    header(
        'Location: ../index.php?username=' . urlencode($finalMatnum)
        . '&msg=' . urlencode('Account registered, but we could not send the activation email right now. Please contact the administrator to resend your activation email.')
    );
    exit;
}

header(
    'Location: ../index.php?username=' . urlencode($finalMatnum)
    . '&msg=' . urlencode('Registration successful! Check your email inbox or spam folder to activate your account. Once active, you can sign in using either your matricule (' . $finalMatnum . ') or your email (' . $data['email'] . ').')
);
exit;
