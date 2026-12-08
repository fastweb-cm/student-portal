<?php

declare(strict_types=1);

/**
 * Student PDF result slip (Dompdf).
 * Layout is shared with the admin preview: see slip_pdf_layout.php
 *
 * Guard rails kept from the previous version:
 *  - login required
 *  - students only ever get their own slip (matnum must match the session)
 *  - a slip is only rendered if isResultSlipPublished() says so (fails closed
 *    if the helper is missing)
 *  - student list comes from $_SESSION['previewsql'] (built by the student slip
 *    page, which already excludes restricted students)
 */

$projectRoot = dirname(__DIR__);

if (file_exists($projectRoot . '/bootstrap.php')) {
    require_once $projectRoot . '/bootstrap.php';
}

if (!isset($link) || !($link instanceof mysqli)) {
    foreach ([
        $projectRoot . '/config/rcs_config.php',
        $projectRoot . '/model/rcs_config.php',
        $projectRoot . '/resultsadmin/model/rcs_config.php',
    ] as $cfgPath) {
        if (is_file($cfgPath)) {
            include_once $cfgPath;
            break;
        }
    }
}

$releaseHelper = $projectRoot . '/model/result_release.php';
if (is_file($releaseHelper)) {
    require_once $releaseHelper;
}

$verificationController = $projectRoot . '/controller/slip_verification_controller.php';
if (is_file($verificationController)) {
    require_once $verificationController;
}

if (class_exists(\App\Auth\AuthManager::class)) {
    (new \App\Auth\AuthManager(isset($link) && $link instanceof mysqli ? $link : null))->ensureSessionStarted();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$credId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? $_SESSION['aid'] ?? 0);
if ($credId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

$autoloadCandidates = [
    $projectRoot . '/vendor/autoload.php',
    $projectRoot . '/resultsadmin/view/dompdf/autoload.inc.php',
    $projectRoot . '/tools/dompdf/autoload.inc.php',
    $projectRoot . '/view/dompdf/autoload.inc.php',
    __DIR__ . '/dompdf/autoload.inc.php',
];

$autoloadLoaded = false;
foreach ($autoloadCandidates as $autoloadPath) {
    if (is_file($autoloadPath)) {
        require_once $autoloadPath;
        $autoloadLoaded = true;
        break;
    }
}

if (!$autoloadLoaded || !class_exists(\Dompdf\Dompdf::class)) {
    http_response_code(500);
    echo 'PDF generator (Dompdf) is not configured on the server.';
    exit;
}

require_once __DIR__ . '/include/slip_pdf_layout.php';

use Dompdf\Dompdf;

if (!isset($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo 'Database connection unavailable.';
    exit;
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$document = new Dompdf();
$options = $document->getOptions();
$options->set('isRemoteEnabled', true);
$options->set('chroot', $projectRoot);
$options->set('defaultFont', 'DejaVu Sans');
$document->setOptions($options);

$query2 = (string) ($_SESSION['previewsql'] ?? '');

// ---- Resolve academic year & semester (same precedence as before) ---------
$acadyear = '';
$semester = '';
$resultay = @$link->query("SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1");
if ($resultay instanceof mysqli_result) {
    $ray = $resultay->fetch_object();
    $resultay->free();
    if ($ray) {
        $acadyear = (string) ($ray->acadyear ?? '');
        $semester = (string) ($ray->semester ?? '');
    }
}
if (!empty($_GET['s'])) {
    $semester = trim((string) $_GET['s']);
}
if (!empty($_SESSION['ses_acadyear'])) {
    $acadyear = trim((string) $_SESSION['ses_acadyear']);
}
if (!empty($_GET['ay'])) {
    $acadyear = trim((string) $_GET['ay']);
}

$semesterword = match ((string) $semester) {
    '1' => 'First Semester',
    '2' => 'Second Semester',
    '3' => 'Resit Semester',
    default => 'First Semester',
};

// ---- Logo (data URI so Dompdf never needs file access) --------------------
$logoPath = $projectRoot . '/assets/img/huib-logo.png';
if (!is_file($logoPath) && is_file($projectRoot . '/HUIb-logo.jpg')) {
    $logoPath = $projectRoot . '/HUIb-logo.jpg';
}
$logoSrc = '';
if (is_file($logoPath)) {
    $rawLogo = @file_get_contents($logoPath);
    if ($rawLogo !== false && $rawLogo !== '') {
        $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
        $mimeType = $ext === 'png' ? 'image/png' : 'image/jpeg';
        $logoSrc = 'data:' . $mimeType . ';base64,' . base64_encode($rawLogo);
    }
}

// ---- Helpers --------------------------------------------------------------
$courseCache = [];
$lookupCourse = static function (string $code) use ($link, &$courseCache): array {
    $cleanCode = strtoupper(trim($code));
    if (isset($courseCache[$cleanCode])) {
        return $courseCache[$cleanCode];
    }

    $out = ['title' => '', 'cv' => 6.0];
    if ($cleanCode !== '') {
        $escExact = slipDbEsc($link, $cleanCode);
        $row = slipDbRow(
            $link,
            "SELECT ctitle, creditvalue FROM lkup_coursetitle
             WHERE UPPER(TRIM(ccode)) = '{$escExact}' LIMIT 1"
        );

        if (!$row) {
            $compactCode = str_replace(' ', '', $cleanCode);
            $escCompact  = slipDbEsc($link, $compactCode);
            $row = slipDbRow(
                $link,
                "SELECT ctitle, creditvalue FROM lkup_coursetitle
                 WHERE REPLACE(UPPER(TRIM(ccode)), ' ', '') = '{$escCompact}' LIMIT 1"
            );
        }

        if ($row) {
            $out['title'] = strtoupper(trim((string) ($row['ctitle'] ?? '')));
            if (is_numeric($row['creditvalue'] ?? null) && (float) $row['creditvalue'] > 0) {
                $out['cv'] = (float) $row['creditvalue'];
            }
        }
    }

    return $courseCache[$cleanCode] = $out;
};

$gradeOf = static function (float $total): array {
    if (function_exists('slipComputeGradeFromTotal')) {
        return slipComputeGradeFromTotal($total);
    }
    return match (true) {
        $total >= 80 => ['grade' => 'A',  'gradept' => 4.0, 'creditscale' => 1.0],
        $total >= 70 => ['grade' => 'B+', 'gradept' => 3.5, 'creditscale' => 1.0],
        $total >= 60 => ['grade' => 'B',  'gradept' => 3.0, 'creditscale' => 1.0],
        $total >= 55 => ['grade' => 'C+', 'gradept' => 2.5, 'creditscale' => 1.0],
        $total >= 50 => ['grade' => 'C',  'gradept' => 2.0, 'creditscale' => 1.0],
        $total >= 45 => ['grade' => 'D+', 'gradept' => 1.5, 'creditscale' => 0.0],
        $total >= 40 => ['grade' => 'D',  'gradept' => 1.0, 'creditscale' => 0.0],
        default      => ['grade' => 'F',  'gradept' => 0.0, 'creditscale' => 0.0],
    };
};

$sessionMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['matnum'] ?? ''));
$isStudent = (($_SESSION['role'] ?? '') === 'Student') || ((int) ($_SESSION['aid'] ?? 0) === 0 && $sessionMatnum !== '');
$lastMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? ''));

$result = $query2 !== '' ? @$link->query($query2) : false;
if (!($result instanceof mysqli_result) || $result->num_rows === 0) {
    echo 'No data';
    exit;
}

// ---- Collect slip data ----------------------------------------------------
$slips = [];

while ($stu = $result->fetch_object()) {
    $matriculationno = (string) ($stu->matriculationno ?? '');
    if ($matriculationno !== '') {
        $lastMatnum = $matriculationno;
    }

    // GUARD: a student only ever gets their own slip
    if ($isStudent && $sessionMatnum !== '' && $matriculationno !== $sessionMatnum) {
        continue;
    }

    $department = (string) ($stu->department ?? '');
    $faculty    = (string) ($stu->faculty ?? '');
    $programme  = (string) ($stu->programme ?? '');

    // GUARD: only published results (fails closed if helper is missing)
    if (!function_exists('isResultSlipPublished')
        || !isResultSlipPublished($link, (string) $acadyear, (int) $semester, $faculty, $department, $programme)) {
        continue;
    }

    $marks = slipDbRows(
        $link,
        "SELECT * FROM tbl_uploadmarks WHERE matnum = '" . slipDbEsc($link, $matriculationno) . "' AND semester = '" . slipDbEsc($link, $semester) . "' AND acadyear = '" . slipDbEsc($link, $acadyear) . "' ORDER BY coursecode"
    );

    $caOn = 30.0;
    foreach ($marks as $m) {
        if (is_numeric($m['catotal'] ?? null) && (float) $m['catotal'] > 0) {
            $caOn = (float) $m['catotal'];
        }
    }

    $rows = [];
    $digest = [];
    $gradePts = 0.0;
    $attempted = 0.0;
    $earned = 0.0;
    $passed = 0;

    foreach ($marks as $m) {
        $code  = strtoupper(trim((string) ($m['coursecode'] ?? '')));
        $info  = $lookupCourse($code);
        $cv    = (is_numeric($m['creditvalue'] ?? null) && (float) $m['creditvalue'] > 0)
            ? (float) $m['creditvalue']
            : $info['cv'];
        $ca    = (float) ($m['ca'] ?? 0);
        $exam  = (float) ($m['exam'] ?? 0);
        $total = $ca + $exam;
        $gr    = $gradeOf($total);

        $gradePts  += $gr['gradept'] * $cv;
        $attempted += $cv;
        $earned    += $cv * $gr['creditscale'];
        if ($total >= 50) {
            $passed++;
        }

        $digest[] = [
            'coursecode'  => $code,
            'ca'          => $ca,
            'exam'        => $exam,
            'total'       => $total,
            'creditvalue' => $cv,
            'grade'       => $gr['grade'],
        ];
        $rows[] = [$code, $info['title'], (string) ($m['coursetype'] ?? ''), $cv, $ca, $exam, $total, $gr['grade'], $cv * $gr['creditscale']];
    }

    $count = count($rows);
    $gpa = $attempted > 0 ? round($gradePts / $attempted, 2) : 0.0;

    // Verification record + QR + code
    $qrSrc = null;
    $vcode = '';
    if (function_exists('issueResultSlipVerification') && function_exists('computeSlipMarksDigest') && function_exists('generateQrCodePngBase64')) {
        try {
            $issued = issueResultSlipVerification($link, [
                'matnum'            => $matriculationno,
                'acadyear'          => (string) $acadyear,
                'semester'          => (int) $semester,
                'faculty'           => $faculty,
                'department'        => $department,
                'programme'         => $programme,
                'gpa'               => $gpa,
                'credits_attempted' => round($attempted, 2),
                'credits_earned'    => round($earned, 2),
                'courses_count'     => $count,
                'marks_digest'      => computeSlipMarksDigest($digest),
                'issued_by_type'    => ((int) ($_SESSION['aid'] ?? 0) > 0) ? 'admin' : 'student',
                'issued_by_id'      => (string) ($_SESSION['aid'] ?? $_SESSION['auth']['matnum'] ?? $_SESSION['matnum'] ?? ''),
            ]);
            $vcode     = (string) ($issued['verification_code'] ?? '');
            $verifyUrl = $vcode !== '' ? buildSlipVerificationUrl($vcode) : '';
            $qrSrc     = $verifyUrl !== '' ? generateQrCodePngBase64($verifyUrl, 160) : null;
        } catch (Throwable $ex) {
            $qrSrc = null;
        }
    }

    // TEL: session first, then credentials table
    $studentTel = trim((string) ($_SESSION['auth']['tel'] ?? ''));
    if ($studentTel === '') {
        $rt = slipDbRow($link, "SELECT tel FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER('" . slipDbEsc($link, $matriculationno) . "') LIMIT 1");
        $studentTel = trim((string) ($rt['tel'] ?? ''));
    }

    $slips[] = [
        'programme'    => $programme,
        'acadyear'     => (string) $acadyear,
        'semesterword' => $semesterword,
        'fullnames'    => strtoupper((string) ($stu->fullnames ?? '')),
        'mat'          => $matriculationno,
        'gender'       => strtoupper(trim((string) ($stu->gender ?? ''))),
        'option'       => (string) ($stu->option ?? ''),
        'tel'          => $studentTel,
        'logoSrc'      => $logoSrc,
        'qrSrc'        => $qrSrc,
        'vcode'        => $vcode,
        'verifyUrl'   => $verifyUrl,
        'caOn'         => $caOn,
        'examOn'       => 100.0 - $caOn,
        'rows'         => $rows,
        'count'        => $count,
        'passed'       => $passed,
        'attempted'    => $attempted,
        'earned'       => $earned,
        'gpa'          => $gpa,
    ];
}
$result->free();

if (!$slips) {
    http_response_code(403);
    echo 'Results for ' . $e($semesterword) . ' (' . $e($acadyear) . ') have not been published yet.';
    exit;
}

// ---- Render PDF -----------------------------------------------------------
$document->loadHtml(slipPdfDocument($slips));
$document->setPaper('A4', 'portrait');
$document->render();
$filename = 'ResultSlip-' . ($lastMatnum !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '_', $lastMatnum) : 'Student');
$document->stream($filename, ['Attachment' => 0]);
