<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$adminId = (int) ($_SESSION['aid'] ?? 0);
if ($adminId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

require_once __DIR__ . '/dompdf/autoload.inc.php';
include_once __DIR__ . '/../config/rcs_config.php';
require_once __DIR__ . '/../controller/slip_verification_controller.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$query2 = (string) ($_SESSION['previewsql'] ?? '');
if ($query2 === '' || !isset($link) || !($link instanceof mysqli)) {
    echo 'No data';
    exit;
}

$acadyear = '';
$semester = 1;
$resAy = @$link->query("SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1");
if ($resAy instanceof mysqli_result) {
    $ray = $resAy->fetch_object();
    $resAy->free();
    if ($ray) {
        $acadyear = trim((string) ($ray->acadyear ?? ''));
        $semester = (int) ($ray->semester ?? 1);
    }
}

if (!empty($_SESSION['ses_acadyear'])) {
    $acadyear = trim((string) $_SESSION['ses_acadyear']);
}

if (isset($_GET['ay']) && trim((string) $_GET['ay']) !== '') {
    $acadyear = trim((string) $_GET['ay']);
}

if (isset($_GET['s']) && is_numeric((string) $_GET['s']) && (int) $_GET['s'] > 0) {
    $semester = (int) $_GET['s'];
}

$semesterword = match ($semester) {
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit',
    default => 'First Semester',
};

$result = @$link->query($query2);
if (!($result instanceof mysqli_result) || $result->num_rows === 0) {
    if ($result instanceof mysqli_result) {
        $result->free();
    }
    echo 'No data';
    exit;
}

$students = [];
while ($rowObj = $result->fetch_object()) {
    $students[] = $rowObj;
}
$result->free();

$projectRoot = realpath(__DIR__ . '/..') ?: dirname(__DIR__);
$logoPath = $projectRoot . '/assets/img/huib-logo.jpeg';
$logoSrc = '../assets/img/huib-logo.jpeg';
if (is_file($logoPath)) {
    $rawLogo = @file_get_contents($logoPath);
    if ($rawLogo !== false && $rawLogo !== '') {
        $logoSrc = 'data:image/jpeg;base64,' . base64_encode($rawLogo);
    }
}

$numrows = count($students);
$htmlslip = '<style>
    .gradingframe { font-size: 0.8em; }
    .studentinfo { font-size: 0.8em; }
    .page_break { page-break-before: always; }
</style>';
$lastMatnum = 'Slips';

$safeSem = $link->real_escape_string((string) $semester);
$safeYear = $link->real_escape_string($acadyear);

for ($i = 0; $i < $numrows; $i++) {
    $totalgradpt = 0.0;
    $totalcreditearned = 0.0;
    $totalcreditattempted = 0.0;

    $rows = $students[$i];
    $matriculationno = (string) ($rows->matriculationno ?? '');
    $fullnames = strtoupper((string) ($rows->fullnames ?? ''));
    $gender = strtoupper(trim((string) ($rows->gender ?? '')));
    $faculty = (string) ($rows->faculty ?? '');
    $department = (string) ($rows->department ?? '');
    $programme = (string) ($rows->programme ?? '');
    $optionVal = trim((string) ($rows->option ?? ''));

    if ($matriculationno !== '') {
        $lastMatnum = preg_replace('/[^A-Za-z0-9_-]/', '_', $matriculationno) ?: 'Slips';
    }

    $safeMatnum = $link->real_escape_string($matriculationno);
    $sqlmarks = "SELECT matnum, coursecode, coursetype, ca, exam, creditvalue, catotal, datemodified
                 FROM tbl_uploadmarks
                 WHERE matnum = '{$safeMatnum}' AND semester = '{$safeSem}' AND acadyear = '{$safeYear}'
                 ORDER BY coursecode";
    $resultmarks = @$link->query($sqlmarks);

    $marksList = [];
    if ($resultmarks instanceof mysqli_result) {
        while ($rm = $resultmarks->fetch_object()) {
            $marksList[] = $rm;
        }
        $resultmarks->free();
    }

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
            $resCv = @$link->query("SELECT creditvalue FROM lkup_coursetitle WHERE ccode = '{$safeCc}' LIMIT 1");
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
        $grInfo = slipComputeGradeFromTotal($totVal);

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

    if ($matriculationno !== '' && $acadyear !== '') {
        $slipIssued = issueResultSlipVerification($link, [
            'matnum' => $matriculationno,
            'acadyear' => $acadyear,
            'semester' => (int) $semester,
            'faculty' => $faculty,
            'department' => $department,
            'programme' => $programme,
            'gpa' => $preGpa,
            'credits_attempted' => round($preAttempted, 2),
            'credits_earned' => round($preEarned, 2),
            'courses_count' => $preCourses,
            'marks_digest' => computeSlipMarksDigest($digestMarks),
            'issued_by_type' => 'admin',
            'issued_by_id' => (string) $adminId,
        ]);

        $slipCode = (string) ($slipIssued['verification_code'] ?? '');
        $slipVerifyUrl = (string) ($slipIssued['verify_url'] ?? buildSlipVerificationUrl($slipCode));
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

    $htmlslip .= '
        <table border="0" width="100%" class="gradingframe" style="table-layout:fixed; border-collapse:collapse; margin-bottom:6px;">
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
                            <tr>
                                <th colspan="3">GRADE SYSTEM</th>
                            </tr>
                            <tr>
                                <td>Grade/Point</td>
                                <td>Score</td>
                                <td>Remark</td>
                            </tr>
                            <tr>
                                <td>A 4.0GP<br />B+ 3.5GP<br />B 3.0GP<br />C+ 2.5GP<br />C 2.0GP<br />D+ 1.5GP<br />D 1.0GP<br />F 0.0GP</td>
                                <td>80-100%<br />70-79%<br />60-69%<br />55-59%<br />50-54%<br />45-49%<br />40-44%<br />00-39%</td>
                                <td>Excellent<br />Very Good<br />Good<br />Fair<br />Average<br />Below Average<br />Poor<br />Fail</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>
    ';

    $htmlslip .= '<hr style="margin:6px 0;"/>
        <table border="0" width="100%" class="studentinfo" style="line-height:1.45; margin-bottom:6px;">
            <tr>
                <td colspan="3"><b>STUDENT\'S NAME:</b> ' . $e($fullnames) . '</td>
            </tr>
            <tr>
                <td width="20%" style="padding-top:4px; white-space:nowrap;"><b>REG#:</b> ' . $e($matriculationno) . '</td>
                <td width="20%" style="padding-top:4px; white-space:nowrap;"><b>GENDER:</b> ' . $e($gender !== '' ? $gender : 'N/A') . '</td>
                <td width="60%" style="padding-top:4px;"><b>OPTION:</b> ' . $e($optionVal !== '' ? $optionVal : 'N/A') . '</td>
            </tr>
        </table>
        <hr style="margin:6px 0 10px 0;"/>';

    $htmlslip .= '<table border="1" width="100%" style="border-collapse:collapse; font-size:0.78em;">
        <tr>
            <th align="left" style="padding:3px 4px; white-space:nowrap;">Course Code</th>
            <th align="left" style="padding:3px 4px;">Course Title</th>
            <th align="center" style="padding:3px 4px; white-space:nowrap;">Type</th>
            <th align="center" style="padding:3px 4px; white-space:nowrap;">Credit Value</th>
            <th align="right" style="padding:3px 4px; white-space:nowrap;">CA</th>
            <th align="right" style="padding:3px 4px; white-space:nowrap;">Exam</th>
            <th align="right" style="padding:3px 4px; white-space:nowrap;">Total</th>
            <th align="center" style="padding:3px 4px; white-space:nowrap;">Grade</th>
            <th align="center" style="padding:3px 4px; white-space:nowrap;">Grade Point</th>
            <th align="right" style="padding:3px 4px; white-space:nowrap;">Credit Earned</th>
            <th align="right" style="padding:3px 4px; white-space:nowrap;">Points</th>
        </tr>';

    foreach ($marksList as $rm) {
        $coursecode = (string) ($rm->coursecode ?? '');
        $coursetitle = '';
        $lkupCreditValue = 6.0;

        if ($coursecode !== '') {
            $safeCode = $link->real_escape_string($coursecode);
            $resulttitle = @$link->query("SELECT ctitle, creditvalue FROM lkup_coursetitle WHERE ccode = '{$safeCode}' LIMIT 1");
            if ($resulttitle instanceof mysqli_result) {
                $rtit = $resulttitle->fetch_object();
                $resulttitle->free();
                if ($rtit) {
                    $coursetitle = (string) ($rtit->ctitle ?? '');
                    if (isset($rtit->creditvalue) && $rtit->creditvalue !== null && $rtit->creditvalue !== '' && is_numeric($rtit->creditvalue) && (float) $rtit->creditvalue > 0) {
                        $lkupCreditValue = (float) $rtit->creditvalue;
                    }
                }
            }
        }

        $coursetype = (string) ($rm->coursetype ?? '');
        $creditscale = 1;
        $ca = (float) ($rm->ca ?? 0);
        $exam = (float) ($rm->exam ?? 0);
        $total = $ca + $exam;

        $markCreditValue = (isset($rm->creditvalue) && $rm->creditvalue !== null && $rm->creditvalue !== '' && is_numeric($rm->creditvalue) && (float) $rm->creditvalue > 0)
            ? (float) $rm->creditvalue
            : null;
        $creditvalue = $markCreditValue ?? $lkupCreditValue;

        $catotal = (isset($rm->catotal) && $rm->catotal !== null && $rm->catotal !== '' && is_numeric($rm->catotal) && (float) $rm->catotal > 0)
            ? (float) $rm->catotal
            : 30.0;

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
            $creditscale = 0;
        } elseif ($total >= 40) {
            $grade = 'D';
            $gradept = 1.0;
            $creditscale = 0;
        } else {
            $grade = 'F';
            $gradept = 0.0;
            $creditscale = 0;
        }

        $points = $gradept * $creditvalue;
        $earned = $creditvalue * $creditscale;

        $totalgradpt += $points;
        $totalcreditattempted += $creditvalue;
        $totalcreditearned += $earned;

        $htmlslip .= '<tr>
            <td>' . $e($coursecode) . '</td>
            <td>' . $e($coursetitle) . '</td>
            <td><center>' . $e($coursetype) . '</center></td>
            <td><center>' . $e((string) $creditvalue) . '</center></td>
            <td align="right">' . number_format($ca, 2) . '</td>
            <td align="right">' . number_format($exam, 2) . '</td>
            <td align="right">' . number_format($total, 2) . '</td>
            <td align="center">' . $e($grade) . '</td>
            <td><center>' . number_format($gradept, 1) . '</center></td>
            <td align="center">' . $e((string) $earned) . '</td>
            <td align="right">' . number_format($points, 2) . '</td>
        </tr>';
    }

    $gpa = $totalcreditattempted > 0 ? ($totalgradpt / $totalcreditattempted) : 0.0;

    $htmlslip .= '<tr>
            <td colspan="3" align="right" style="font-size:0.9em;">
                TOTAL CREDITS ATTEMPTED:<br/>
                TOTAL CREDITS EARNED:
            </td>
            <td colspan="2">
                <b>' . $e((string) $totalcreditattempted) . '</b><br/>
                <b>' . $e((string) $totalcreditearned) . '</b>
            </td>
            <td colspan="3" align="right">
                SEMESTER GPA:
            </td>
            <td colspan="3" style="font-size:1.2em;"><b>' . number_format($gpa, 2) . '</b> out of 4.0</td>
        </tr>
    </table>
    <span style="float:right;font-size:8px; font-weight:bold; margin-right:50px;">Generated On: ' . date('Y/m/d H:i:s') . '</span>
    <br/><br/>';

    if ($i < ($numrows - 1)) {
        $htmlslip .= '<div class="page_break"></div>';
    }
}

$options = new Options();
$options->set('chroot', $projectRoot);

$document = new Dompdf($options);
$document->loadHtml($htmlslip);
$document->setPaper('A4', 'portrait');
$document->render();
$document->stream("ResultSlip-{$lastMatnum}", ['Attachment' => 0]);
