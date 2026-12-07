<?php

declare(strict_types=1);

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
$document->setOptions($options);

$query2 = (string) ($_SESSION['previewsql'] ?? '');

$acadyear = '';
$semester = '';
$sqlacadyear = "SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1";
$resultay = @$link->query($sqlacadyear);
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

switch ((string) $semester) {
    case '1':
        $semesterword = 'First Semester';
        break;
    case '2':
        $semesterword = 'Second Semester';
        break;
    case '3':
        $semesterword = 'Resit Semester';
        break;
    default:
        $semesterword = 'First Semester';
}

$result = $query2 !== '' ? @$link->query($query2) : false;
$numrows = ($result instanceof mysqli_result) ? $result->num_rows : 0;

$lastMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? ''));

$logoPath = $projectRoot . '/assets/img/huib-logo.jpeg';
if (!is_file($logoPath) && is_file($projectRoot . '/HUIb-logo.jpg')) {
    $logoPath = $projectRoot . '/HUIb-logo.jpg';
}
$logoSrc = 'assets/img/huib-logo.jpeg';
if (is_file($logoPath)) {
    $rawLogo = @file_get_contents($logoPath);
    if ($rawLogo !== false && $rawLogo !== '') {
        $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
        $mimeType = $finfo ? (string) @finfo_buffer($finfo, $rawLogo) : '';
        if ($finfo) {
            @finfo_close($finfo);
        }
        if ($mimeType === '' || !str_starts_with($mimeType, 'image/')) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $mimeType = $ext === 'png' ? 'image/png' : 'image/jpeg';
        }
        $logoSrc = 'data:' . $mimeType . ';base64,' . base64_encode($rawLogo);
    }
}

$sessionMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['matnum'] ?? ''));
$isStudent = (($_SESSION['role'] ?? '') === 'Student') || ((int) ($_SESSION['aid'] ?? 0) === 0 && $sessionMatnum !== '');
if ($numrows > 0 && $result instanceof mysqli_result) {
    $htmlslip = '<style>
        .gradingframe{font-size:0.8em;}
        .studentinfo{font-size:0.8em;}
        .page_break { page-break-before: always; }
    </style>';
    $renderedSlips = 0;

    for ($i = 0; $i < $numrows; $i++) {
        $passed = 0;
        $failed = 0;
        $numofcourses = 0;
        $totalgradpt = 0.0;
        $totalcreditearned = 0.0;
        $totalcreditattempted = 0.0;

        $rows = $result->fetch_object();
        if (!$rows) {
            continue;
        }

        $matriculationno = (string) ($rows->matriculationno ?? '');
        if ($matriculationno !== '') {
            $lastMatnum = $matriculationno;
        }

        if ($isStudent && $sessionMatnum !== '' && $matriculationno !== $sessionMatnum) {
            continue;
        }
        $fullnames = strtoupper((string) ($rows->fullnames ?? ''));
        $gender = strtoupper(trim((string) ($rows->gender ?? '')));
        $department = (string) ($rows->department ?? '');
        $faculty = (string) ($rows->faculty ?? '');
        $programme = (string) ($rows->programme ?? '');
        $optionVal = trim((string) ($rows->option ?? ''));

        if (!function_exists('isResultSlipPublished') || !isResultSlipPublished($link, (string) $acadyear, (int) $semester, $faculty, $department, $programme)) {
            continue;
        }

        if ($renderedSlips > 0) {
            $htmlslip .= '<div class="page_break"></div>';
        }
        $renderedSlips++;

        $safeMat = $link->real_escape_string($matriculationno);
        $safeSem = $link->real_escape_string($semester);
        $safeYear = $link->real_escape_string($acadyear);
        $sqlmarks = "SELECT * FROM tbl_uploadmarks WHERE matnum='{$safeMat}' AND semester='{$safeSem}' AND acadyear='{$safeYear}' ORDER BY coursecode";
        $resultmarks = @$link->query($sqlmarks);

        $marksList = [];
        $ca_on = 30.0;
        if ($resultmarks instanceof mysqli_result) {
            while ($mRow = $resultmarks->fetch_object()) {
                $marksList[] = $mRow;
                if (isset($mRow->catotal) && $mRow->catotal !== null && $mRow->catotal !== '' && is_numeric($mRow->catotal) && (float) $mRow->catotal > 0) {
                    $ca_on = (float) $mRow->catotal;
                }
            }
            $resultmarks->free();
        }
        $exam_on = 100.0 - $ca_on;

        $caHeaderLabel = (fmod($ca_on, 1.0) === 0.0) ? (string) (int) $ca_on : (string) $ca_on;
        $examHeaderLabel = (fmod($exam_on, 1.0) === 0.0) ? (string) (int) $exam_on : (string) $exam_on;

        // Pre-compute GPA, digest & QR slip verification before building header HTML
        $preGradPt = 0.0;
        $preAttempted = 0.0;
        $preEarned = 0.0;
        $preCourses = 0;
        $digestMarks = [];

        foreach ($marksList as $rm) {
            $cc = strtoupper(trim((string) ($rm->coursecode ?? '')));
            $lkCv = 6.0;
            if ($cc !== '') {
                $safeCc = $link->real_escape_string($cc);
                $resCv = @$link->query("SELECT creditvalue FROM lkup_coursetitle WHERE ccode='{$safeCc}' LIMIT 1");
                if ($resCv instanceof mysqli_result) {
                    $rCv = $resCv->fetch_object();
                    $resCv->free();
                    if ($rCv && isset($rCv->creditvalue) && is_numeric($rCv->creditvalue) && (float) $rCv->creditvalue > 0) {
                        $lkCv = (float) $rCv->creditvalue;
                    }
                }
            }
            $mkCv = (isset($rm->creditvalue) && $rm->creditvalue !== null && $rm->creditvalue !== '' && is_numeric($rm->creditvalue) && (float) $rm->creditvalue > 0)
                ? (float) $rm->creditvalue
                : null;
            $cvVal = $mkCv ?? $lkCv;
            $caVal = (float) ($rm->ca ?? 0);
            $exVal = (float) ($rm->exam ?? 0);
            $totVal = $caVal + $exVal;
            $grInfo = function_exists('slipComputeGradeFromTotal')
                ? slipComputeGradeFromTotal($totVal)
                : ['grade' => ($totVal >= 50 ? 'C' : 'F'), 'gradept' => ($totVal >= 50 ? 2.0 : 0.0), 'creditscale' => ($totVal >= 50 ? 1.0 : 0.0)];

            $preGradPt += ($grInfo['gradept'] * $cvVal);
            $preAttempted += $cvVal;
            $preEarned += ($cvVal * $grInfo['creditscale']);
            $preCourses++;

            $digestMarks[] = [
                'coursecode' => $cc,
                'ca' => $caVal,
                'exam' => $exVal,
                'total' => $totVal,
                'creditvalue' => $cvVal,
                'grade' => $grInfo['grade'],
            ];
        }

        $preGpa = $preAttempted > 0 ? round($preGradPt / $preAttempted, 2) : 0.0;
        $qrCellHtml = '<img src="' . $e($logoSrc) . '" style="width:90px; height:auto;" alt="HUIB Logo" />';

        if (function_exists('issueResultSlipVerification') && function_exists('computeSlipMarksDigest') && function_exists('generateQrCodePngBase64')) {
            $slipIssued = issueResultSlipVerification($link, [
                'matnum' => $matriculationno,
                'acadyear' => (string) $acadyear,
                'semester' => (int) $semester,
                'faculty' => $faculty,
                'department' => $department,
                'programme' => $programme,
                'gpa' => $preGpa,
                'credits_attempted' => round($preAttempted, 2),
                'credits_earned' => round($preEarned, 2),
                'courses_count' => $preCourses,
                'marks_digest' => computeSlipMarksDigest($digestMarks),
                'issued_by_type' => ((int) ($_SESSION['aid'] ?? 0) > 0) ? 'admin' : 'student',
                'issued_by_id' => (string) ($_SESSION['aid'] ?? $_SESSION['auth']['matnum'] ?? $_SESSION['matnum'] ?? ''),
            ]);

            $slipCode = (string) ($slipIssued['verification_code'] ?? '');
            $slipVerifyUrl = (string) ($slipIssued['verify_url'] ?? (function_exists('buildSlipVerificationUrl') ? buildSlipVerificationUrl($slipCode) : ''));
            $qrImgSrc = $slipCode !== '' ? generateQrCodePngBase64($slipCode, 128) : null;

            if ($qrImgSrc) {
                $qrCellHtml = '<img src="' . $e($qrImgSrc) . '" style="width:88px; height:88px;" alt="Slip QR Code" />'
                    . '<div style="font-size:0.75em; margin-top:2px; word-break:break-all;">'
                    . ($slipVerifyUrl !== ''
                        ? '<a href="' . $e($slipVerifyUrl) . '" style="color:#0f172a; text-decoration:none;">' . $e($slipCode) . '</a>'
                        : $e($slipCode))
                    . '</div>';
            }
        }

        $htmlslip .= '<table border="0" width="100%" class="gradingframe" style="table-layout:fixed; border-collapse:collapse; margin-bottom:6px;">
            <tr>
                <td width="52%" valign="top">
                    <h3 style="margin:0 0 4px 0;">HIBMAT UNIVERSITY INSTITUTE OF BUEA</h3>
                    <p style="margin:0; font-size:0.9em; line-height:1.45;">
                        P.O Box 77, BOKOKO, BUEA<br/>
                        TEL: (237) 3332 24 75 / 3332 25 58 FAX: 3332 25 66<br/><br/>
                        <b>RESULT SLIP FOR ' . $e(strip_tags($programme)) . '</b><br/>
                        ACADEMIC YEAR ' . $e($acadyear) . '<br/>
                        ' . $e($semesterword) . '
                    </p>
                </td>
                <td width="14%" valign="middle" align="center">
                    ' . $qrCellHtml . '
                </td>
                <td width="34%" valign="top" align="right" style="padding-right:0;">
                    <table style="border-collapse:collapse; font-size:0.8em; margin-left:auto; margin-right:0;" border="1" cellpadding="3">
                        <tbody>
                            <tr><th colspan="3">GRADE SYSTEM</th></tr>
                            <tr><td>Grade/Point</td><td>Score</td><td>Remark</td></tr>
                            <tr>
                                <td>A 4.0GP<br />B+ 3.5GP<br />B 3.0GP<br />C+ 2.5GP<br />C 2.0GP<br />D+ 1.5GP<br />D 1.0GP<br/>F 0.0GP</td>
                                <td>80-100%<br />70-79%<br />60-69%<br />55-59%<br />50-54%<br />45-49%<br />40-44%<br />00-39%</td>
                                <td>Excellent<br />Very Good<br />Good<br />Fair<br />Average<br />Below Average<br />Poor<br />Fail</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>';

        $studentTel = trim((string) ($_SESSION['auth']['tel'] ?? ''));
        if ($studentTel === '') {
            $safeMatTel = $link->real_escape_string($matriculationno);
            $resTel = @$link->query("SELECT tel FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER('{$safeMatTel}') LIMIT 1");
            if ($resTel instanceof mysqli_result) {
                $rTel = $resTel->fetch_object();
                $resTel->free();
                if ($rTel) {
                    $studentTel = trim((string) ($rTel->tel ?? ''));
                }
            }
        }

        $htmlslip .= '<hr style="margin:6px 0;"/>
        <table border="0" width="100%" class="studentinfo" style="line-height:1.45; margin-bottom:6px;">
            <tr>
                <td colspan="4"><b>STUDENT\'S NAME:</b> ' . $e($fullnames) . '</td>
            </tr>
            <tr>
                <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>REG#:</strong> ' . $e($matriculationno) . '</td>
                <td width="15%" style="padding-top:3px; white-space:nowrap;"><strong>GENDER:</strong> ' . $e($gender !== '' ? $gender : 'N/A') . '</td>
                <td width="45%" style="padding-top:3px;"><strong>OPTION:</strong> ' . $e($optionVal !== '' ? $optionVal : 'N/A') . '</td>
                <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>TEL:</strong> ' . $e($studentTel !== '' ? $studentTel : 'N/A') . '</td>
            </tr>
        </table>
        <hr style="margin:6px 0 10px 0;"/>';

        $htmlslip .= '<table border="1" width="100%" style="border-collapse:collapse; font-size:0.8em;">
            <thead>
                <tr style="background:#f8f9fa;">
                    <th align="left" style="padding:4px 6px; width:11%; white-space:nowrap;">Course Code</th>
                    <th align="left" style="padding:4px 6px; width:39%;">Course Title</th>
                    <th align="center" style="padding:4px 5px; width:7%; white-space:nowrap;">Type</th>
                    <th align="center" style="padding:4px 5px; width:8%; white-space:nowrap;">CV</th>
                    <th align="right" style="padding:4px 6px; width:9%; white-space:nowrap;">CA /' . $e($caHeaderLabel) . '</th>
                    <th align="right" style="padding:4px 6px; width:9%; white-space:nowrap;">Exam /' . $e($examHeaderLabel) . '</th>
                    <th align="right" style="padding:4px 6px; width:7%; white-space:nowrap;">Total</th>
                    <th align="center" style="padding:4px 5px; width:8%; white-space:nowrap;">Grade</th>
                </tr>
            </thead>
            <tbody>';

        foreach ($marksList as $rm) {
            $coursecode = (string) ($rm->coursecode ?? '');
            $coursetitle = '';
            $lkupCreditValue = 6.0;

            if ($coursecode !== '') {
                $safeCode = $link->real_escape_string($coursecode);
                $resulttitle = @$link->query("SELECT ctitle, creditvalue FROM lkup_coursetitle WHERE ccode='{$safeCode}' LIMIT 1");
                if ($resulttitle instanceof mysqli_result) {
                    $rtit = $resulttitle->fetch_object();
                    $resulttitle->free();
                    if ($rtit) {
                        $coursetitle = strtoupper((string) ($rtit->ctitle ?? ''));
                        if (isset($rtit->creditvalue) && $rtit->creditvalue !== null && $rtit->creditvalue !== '' && is_numeric($rtit->creditvalue) && (float) $rtit->creditvalue > 0) {
                            $lkupCreditValue = (float) $rtit->creditvalue;
                        }
                    }
                }
            }

            $coursetype = (string) ($rm->coursetype ?? '');
            $creditscale = 1.0;
            $ca = (float) ($rm->ca ?? 0);
            $exam = (float) ($rm->exam ?? 0);
            $total = $ca + $exam;

            // Prioritize tbl_uploadmarks.creditvalue; fallback to lkup_coursetitle.creditvalue only when NULL/empty/<=0
            $markCreditValue = (isset($rm->creditvalue) && $rm->creditvalue !== null && $rm->creditvalue !== '' && is_numeric($rm->creditvalue) && (float) $rm->creditvalue > 0)
                ? (float) $rm->creditvalue
                : null;
            $creditvalue = $markCreditValue ?? $lkupCreditValue;

            $numofcourses++;

            if ($total >= 80) {
                $grade = 'A';
                $gradept = 4.0;
            } elseif ($total >= 70) {
                $grade = 'B+';
                $gradept = 3.5;
            } elseif ($total >= 60) {
                $grade = 'B';
                $gradept = 3.0;
            } elseif ($total >= 55) {
                $grade = 'C+';
                $gradept = 2.5;
            } elseif ($total >= 50) {
                $grade = 'C';
                $gradept = 2.0;
            } elseif ($total >= 45) {
                $grade = 'D+';
                $gradept = 1.5;
                $creditscale = 0.0;
            } elseif ($total >= 40) {
                $grade = 'D';
                $gradept = 1.0;
                $creditscale = 0.0;
            } else {
                $grade = 'F';
                $gradept = 0.0;
                $creditscale = 0.0;
            }

            $totalgradpt += $gradept * $creditvalue;
            $totalcreditattempted += $creditvalue;
            $totalcreditearned += $creditvalue * $creditscale;

            if ($total >= 50) {
                $passed++;
            } else {
                $failed++;
            }

            $htmlslip .= '<tr>
                <td align="left">' . $e($coursecode) . '</td>
                <td align="left">' . $e($coursetitle) . '</td>
                <td align="center">' . $e($coursetype) . '</td>
                <td align="center">' . $e((string) $creditvalue) . '</td>
                <td align="right">' . number_format($ca, 1) . '</td>
                <td align="right">' . number_format($exam, 1) . '</td>
                <td align="right">' . number_format($total, 1) . '</td>
                <td align="center">' . $e($grade) . '</td>
            </tr>';
        }

        $gpa = $totalcreditattempted > 0 ? ($totalgradpt / $totalcreditattempted) : 0.0;
        $htmlslip .= '<tr>
            <td colspan="3" align="right">
                Number of Courses Registered:<br/>
                Number of Courses Passed:<br/>
                GPA:
            </td>
            <td colspan="2">
                <b>' . $numofcourses . '</b><br/>
                <b>' . $passed . '</b><br/>
                <b>' . number_format($gpa, 2) . '</b>
            </td>
            <td colspan="3" align="right"></td>
        </tr>';

        $htmlslip .= '</table>
            <span style="float:right;font-size:8px; font-weight:bold; margin-right:50px;">Generated On: ' . date('Y/m/d H:i:s') . '</span>
            <br/><br/>';
    }

    $result->free();

    if ($renderedSlips === 0) {
        http_response_code(403);
        echo 'Results for ' . $e($semesterword) . ' (' . $e($acadyear) . ') have not been published yet.';
        exit;
    }

    $document->loadHtml($htmlslip);
    $document->setPaper('A4', 'portrait');
    $document->render();
    $filename = 'ResultSlip-' . ($lastMatnum !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '_', $lastMatnum) : 'Student');
    $document->stream($filename, ['Attachment' => 0]);
} else {
    echo 'No data';
}
