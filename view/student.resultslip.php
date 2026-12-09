<?php
@session_start();
if (!($_SESSION['auth']['credential'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
require_once __DIR__ . '/../model/result_release.php';
require_once __DIR__ . '/../controller/slip_verification_controller.php';

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$matnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['matnum'] ?? ''));
$safeMatFilter = isset($link) && $link instanceof mysqli ? $link->real_escape_string($matnum) : '';

// Default to current academic year & semester from currentacademicyear
$defaultAcadyear = '';
$defaultSemester = 1;
if (isset($link) && $link instanceof mysqli) {
    $sqlacadyear = "SELECT CONCAT(startyear,'/',endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1";
    $resultay = @$link->query($sqlacadyear);
    if ($resultay instanceof mysqli_result) {
        $ray = $resultay->fetch_object();
        $resultay->free();
        if ($ray) {
            $defaultAcadyear = trim((string) ($ray->acadyear ?? ''));
            $defaultSemester = (int) ($ray->semester ?? 1);
        }
    }
}

// Available academic years & semesters for this student from tbl_uploadmarks
$availableYears = [];
$availableSemesters = [];
if (isset($link) && $link instanceof mysqli && $safeMatFilter !== '') {
    $resYears = @$link->query(
        "SELECT DISTINCT TRIM(acadyear) AS acadyear
         FROM tbl_uploadmarks
         WHERE matnum = '{$safeMatFilter}' AND TRIM(acadyear) <> ''
         ORDER BY acadyear DESC"
    );
    if ($resYears instanceof mysqli_result) {
        while ($yRow = $resYears->fetch_object()) {
            $availableYears[] = (string) $yRow->acadyear;
        }
        $resYears->free();
    }

    $resSems = @$link->query(
        "SELECT DISTINCT CAST(semester AS UNSIGNED) AS semester
         FROM tbl_uploadmarks
         WHERE matnum = '{$safeMatFilter}' AND semester IS NOT NULL AND semester <> ''
         ORDER BY semester ASC"
    );
    if ($resSems instanceof mysqli_result) {
        while ($sRow = $resSems->fetch_object()) {
            $sVal = (int) $sRow->semester;
            if ($sVal > 0) {
                $availableSemesters[] = $sVal;
            }
        }
        $resSems->free();
    }
}

// Ensure default year/semester are still selectable if not yet in tbl_uploadmarks
if ($defaultAcadyear !== '' && !in_array($defaultAcadyear, $availableYears, true)) {
    array_unshift($availableYears, $defaultAcadyear);
}
if ($defaultSemester > 0 && !in_array($defaultSemester, $availableSemesters, true)) {
    $availableSemesters[] = $defaultSemester;
    sort($availableSemesters);
}

$selectedYear = isset($_GET['ay']) && trim((string) $_GET['ay']) !== ''
    ? trim((string) $_GET['ay'])
    : (!empty($_SESSION['ses_acadyear']) ? trim((string) $_SESSION['ses_acadyear']) : $defaultAcadyear);

$selectedSemester = (isset($_GET['s']) && is_numeric((string) $_GET['s']) && (int) $_GET['s'] > 0)
    ? (int) $_GET['s']
    : $defaultSemester;

$acadyear = $selectedYear;
$semester = $selectedSemester;

$semesterword = match ($semester) {
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit Semester',
    default => 'First Semester',
};

$semesterLabels = [
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit Semester',
];

$routeM = $e((string) ($_GET['m'] ?? 'resultslips'));
?>
<style>
    /* ===== Phones only (< 576px): tablet/desktop layouts are untouched ===== */
    @media (max-width: 575.98px) {
        section.resultslip .card-dashboard .table-responsive {
            overflow-x: visible;
        }

        /* Floating PDF button: pill in the bottom corner instead of mid-screen */
        .slip-pdf-btn {
            bottom: 14px !important;
            right: 14px !important;
            border-radius: 999px !important;
            padding: 0.5rem 1rem !important;
            font-size: 0.85rem;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        /* Header: university block, QR, grade system -> stacked */
        .slip-head,
        .slip-head > tbody,
        .slip-head > tbody > tr,
        .slip-head > tbody > tr > td {
            display: block;
            width: 100% !important;
        }

        .slip-head > tbody > tr > td:empty {
            display: none;
        }

        .slip-head h3 {
            font-size: 1.05rem;
            line-height: 1.3;
        }

        .slip-head > tbody > tr > td:nth-child(3) {
            text-align: center;
            padding: 0.85rem 0;
        }

        .slip-grade {
            width: 100%;
            font-size: 0.72rem !important;
        }

        /* Student details */
        .slip-info,
        .slip-info > tbody {
            display: block;
            width: 100%;
        }

        .slip-info > tbody > tr {
            display: flex;
            flex-wrap: wrap;
        }

        .slip-info > tbody > tr > td {
            display: block;
            width: 100% !important;
            white-space: normal !important;
        }

        .slip-info > tbody > tr:nth-child(2) > td:nth-child(1),
        .slip-info > tbody > tr:nth-child(2) > td:nth-child(2) {
            width: 50% !important;
        }

        /* Marks table -> one card per course */
        .slip-marks-table,
        .slip-marks-table tbody {
            display: block;
            width: 100%;
            border: 0 !important;
        }

        .slip-marks-table thead {
            display: none;
        }

        .slip-marks-table tbody tr {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid #dee2e6;
            border-radius: 0.4rem;
            margin-bottom: 0.65rem;
            overflow: hidden;
            background: #fff;
        }

        .slip-marks-table tbody td {
            display: block;
            border: 0 !important;
            border-top: 1px solid #f0f0f0 !important;
            padding: 0.4rem 0.6rem !important;
            text-align: left !important;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .slip-marks-table tbody td::before {
            content: attr(data-label);
            display: block;
            font-size: 0.62rem;
            font-weight: 600;
            letter-spacing: 0.02em;
            text-transform: uppercase;
            color: #6c757d;
            margin-bottom: 1px;
        }

        .slip-marks-table tbody td.slip-c-code {
            grid-column: 1 / -1;
            background: #f4f5f7;
            font-weight: 700;
            border-top: 0 !important;
        }

        .slip-marks-table tbody td.slip-c-title {
            grid-column: 1 / -1;
            font-size: 0.85rem;
        }

        .slip-marks-table tbody td.slip-c-code::before,
        .slip-marks-table tbody td.slip-c-title::before {
            display: none;
        }

        .slip-marks-table tbody td[data-label="Total"],
        .slip-marks-table tbody td[data-label="Grade"] {
            font-weight: 700;
        }

        /* Totals + GPA footer as a summary card */
        .slip-marks-table tfoot {
            display: block;
            border: 1px solid #dee2e6;
            border-radius: 0.4rem;
            background: #f8f9fa;
        }

        .slip-marks-table tfoot tr {
            display: flex;
        }

        .slip-marks-table tfoot td {
            display: block;
            border: 0 !important;
            padding: 0.6rem 0.75rem !important;
            font-size: 0.85rem;
        }

        .slip-marks-table tfoot td:first-child {
            flex: 1 1 auto;
            text-align: right !important;
            padding-right: 0.4rem !important;
        }

        .slip-marks-table tfoot td:nth-child(2) {
            flex: 0 0 auto;
            text-align: left !important;
            min-width: 3rem;
        }

        .slip-marks-table tfoot td:empty {
            display: none;
        }
    }
</style>
<section id="column-selectors" class="resultslip">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-white border-bottom py-3">
                    <form method="get" action="dashboard.php" class="w-100">
                        <input type="hidden" name="m" value="<?= $routeM ?>">

                        <div class="row align-items-end">
                            <div class="col-md-5 col-sm-6 col-12 mb-2 mb-md-0">
                                <label for="filter_ay" class="form-label font-weight-bold mb-1">Academic Year</label>
                                <select name="ay" id="filter_ay" class="form-control">
                                    <?php if (!empty($availableYears)): ?>
                                        <?php foreach ($availableYears as $yr): ?>
                                            <option value="<?= $e($yr) ?>" <?= $yr === $acadyear ? 'selected' : '' ?>>
                                                <?= $e($yr) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <option value="<?= $e($acadyear) ?>"><?= $e($acadyear !== '' ? $acadyear : 'Current Year') ?></option>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="col-md-4 col-sm-6 col-12 mb-2 mb-md-0">
                                <label for="filter_sem" class="form-label font-weight-bold mb-1">Semester</label>
                                <select name="s" id="filter_sem" class="form-control">
                                    <?php foreach ($availableSemesters as $semId): ?>
                                        <option value="<?= $semId ?>" <?= $semId === $semester ? 'selected' : '' ?>>
                                            <?= $e($semesterLabels[$semId] ?? ('Semester ' . $semId)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3 col-12">
                                <button type="submit" class="btn btn-primary btn-block">View Slip</button>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">

<?php
$query2 = "SELECT * FROM `tbl_uploadstudents` a WHERE a.matriculationno LIKE '$matnum' AND a.matriculationno NOT IN (SELECT matnum FROM tbl_restrictedstudents WHERE status='restricted')";

$_SESSION['previewsql'] = $query2;

$result = mysqli_query($link, $query2);
$numrows = $result ? mysqli_num_rows($result) : 0;

if ($numrows > 0) {
    $publishedCount = 0;

    for ($i = 0; $i < $numrows; $i++) {
        $passed = 0;
        $failed = 0;

        $totalgradpt = 0.0;
        $totalcreditearned = 0.0;
        $totalcreditattempted = 0.0;

        $rows = mysqli_fetch_object($result);
        $studentid = $rows->studentid;
        $matriculationno = (string) $rows->matriculationno;
        $fullnames = strtoupper((string) $rows->fullnames);
        $gender = strtoupper(trim((string) $rows->gender));
        $department = (string) $rows->department;
        $faculty = (string) $rows->faculty;
        $programme = (string) $rows->programme;
        $optionVal = trim((string) ($rows->option ?? ''));

        if (!isResultSlipPublished($link, (string) $acadyear, (int) $semester, $faculty, $department, $programme)) {
            echo '<div class="text-center py-4 px-2">
                    <i class="feather icon-clock text-muted d-block mb-1" style="font-size: 1.6rem;"></i>
                    <div class="font-weight-bold text-dark">Results Not Yet Published</div>
                    <div class="small text-muted mt-25">
                        Results for ' . $e($semesterword) . ' &bull; ' . $e($acadyear) . ' have not been released yet.
                    </div>
                  </div>';
            continue;
        }

        if ($publishedCount === 0) {
            $pdfUrl = 'view/student.pdfresultslip.php?s=' . (int) $semester . '&ay=' . rawurlencode((string) $acadyear);
            echo '
                <div class="slip-pdf-btn" style="position:fixed; bottom:50%; z-index:999; border-radius:10px 0px 0px 10px; right:5px; background:blue; color:white; padding:5px;">
                    <a title="Click to generate, view and print the PDF version of the displayed Slips" style="color:white;" target="_new" href="' . $e($pdfUrl) . '">Preview PDF</a>
                </div>';
        }
        $publishedCount++;

        $safeMat = $link->real_escape_string($matriculationno);
        $safeSem = $link->real_escape_string((string) $semester);
        $safeYear = $link->real_escape_string($acadyear);
        $sqlmarks = "SELECT * FROM tbl_uploadmarks WHERE matnum='{$safeMat}' AND semester='{$safeSem}' AND acadyear='{$safeYear}' ORDER BY coursecode";

        $marksList = [];
        $ca_on = 30.0;
        $resultmarks = mysqli_query($link, $sqlmarks);
        if ($resultmarks instanceof mysqli_result) {
            while ($mRow = mysqli_fetch_object($resultmarks)) {
                $marksList[] = $mRow;
                if (isset($mRow->catotal) && $mRow->catotal !== null && $mRow->catotal !== '' && is_numeric($mRow->catotal) && (float) $mRow->catotal > 0) {
                    $ca_on = (float) $mRow->catotal;
                }
            }
            mysqli_free_result($resultmarks);
        }
        $exam_on = 100.0 - $ca_on;

        $caHeaderLabel = (fmod($ca_on, 1.0) === 0.0) ? (string) (int) $ca_on : (string) $ca_on;
        $examHeaderLabel = (fmod($exam_on, 1.0) === 0.0) ? (string) (int) $exam_on : (string) $exam_on;

        // Pre-compute GPA, digest, and slip verification record before echoing header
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
        $slipVerifyUrl = (string) ($slipIssued['verify_url'] ?? ($slipCode !== '' ? buildSlipVerificationUrl($slipCode) : ''));
        $qrImgSrc = $slipVerifyUrl !== ''
            ? generateQrCodePngBase64($slipVerifyUrl, 160)
            : ($slipCode !== '' ? generateQrCodePngBase64($slipCode, 160) : null);

        $qrCellHtml = $qrImgSrc
            ? '<img src="' . $e($qrImgSrc) . '" alt="Slip QR Code" style="width:92px; height:92px; object-fit:contain;" />'
            : '<img src="assets/img/huib-logo.png" alt="HUIB Logo" style="width:95px; height:auto; object-fit:contain;" />';

        echo '
        <table border="0" width="98%" class="gradingframe slip-head" style="margin-bottom:8px;">
            <tr>
                <td width="2%"></td>
                <td width="48%" valign="top">
                    <h3 style="margin-bottom:4px;">HIBMAT UNIVERSITY INSTITUTE OF BUEA (HUIB)</h3>
                    <p style="margin-left:0; font-size:0.9em; line-height:1.45; margin-bottom:0;">
                        <b>RESULT SLIP FOR ' . $e(strip_tags($programme)) . '</b><br/>
                        ACADEMIC YEAR ' . $e($acadyear) . '<br/>
                        ' . $e($semesterword) . '
                    </p>
                </td>
                <td width="14%" valign="middle" align="center">
                    ' . $qrCellHtml . '
                </td>
                <td align="right" width="36%" valign="top">
                    <table class="slip-grade" style="border-collapse:collapse; font-size:0.8em;" border="1" cellpadding="3">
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
        </table>';

        $studentTel = trim((string) ($_SESSION['auth']['tel'] ?? ''));
        if ($studentTel === '' && isset($link) && $link instanceof mysqli) {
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

        echo '
        <hr style="margin:6px 0;"/>
        <table border="0" width="100%" class="slip-info" style="font-size:0.9em; line-height:1.45; margin-bottom:6px;">
            <tr>
                <td colspan="4"><strong>STUDENT\'S NAME:</strong> ' . $e($fullnames) . '</td>
            </tr>
            <tr>
                <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>REG#:</strong> ' . $e($matriculationno) . '</td>
                <td width="15%" style="padding-top:3px; white-space:nowrap;"><strong>GENDER:</strong> ' . $e($gender !== '' ? $gender : 'N/A') . '</td>
                <td width="45%" style="padding-top:3px;"><strong>OPTION:</strong> ' . $e($optionVal !== '' ? $optionVal : 'N/A') . '</td>
                <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>TEL:</strong> ' . $e($studentTel !== '' ? $studentTel : 'N/A') . '</td>
            </tr>
        </table>
        <hr style="margin:6px 0 10px 0;"/>';

        echo '
        <table border="1" cellpadding="4" width="100%" class="slip-marks-table" style="border-collapse:collapse;">
            <thead>
                <tr>
                    <th align="left">Course Code</th>
                    <th align="left">Course Title</th>
                    <th align="center">Type</th>
                    <th align="center">CV</th>
                    <th align="right">CA /' . $e($caHeaderLabel) . '</th>
                    <th align="right">Exam /' . $e($examHeaderLabel) . '</th>
                    <th align="right">Total</th>
                    <th align="center">Grade</th>
                </tr>
            </thead>
            <tbody>';

        $numcourses = 0;

        foreach ($marksList as $rm) {
            $coursecode = (string) ($rm->coursecode ?? '');
            $coursetitle = '';
            $lkupCreditValue = 6.0;

            if ($coursecode !== '') {
                $safeCode = $link->real_escape_string($coursecode);
                $resulttitle = mysqli_query($link, "SELECT ctitle, creditvalue FROM lkup_coursetitle WHERE ccode='{$safeCode}' LIMIT 1");
                $rtit = $resulttitle ? mysqli_fetch_object($resulttitle) : null;
                if ($resulttitle instanceof mysqli_result) {
                    mysqli_free_result($resulttitle);
                }
                if ($rtit) {
                    $coursetitle = strtoupper((string) ($rtit->ctitle ?? ''));
                    if (isset($rtit->creditvalue) && $rtit->creditvalue !== null && $rtit->creditvalue !== '' && is_numeric($rtit->creditvalue) && (float) $rtit->creditvalue > 0) {
                        $lkupCreditValue = (float) $rtit->creditvalue;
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

            if ($total >= 50) {
                $passed++;
            } else {
                $failed++;
            }

            $totalgradpt += $gradept * $creditvalue;
            $totalcreditattempted += $creditvalue;
            $totalcreditearned += $creditvalue * $creditscale;
            $numcourses++;

            echo '
            <tr>
                <td align="left" class="slip-c-code" data-label="Course Code">' . $e($coursecode) . '</td>
                <td align="left" class="slip-c-title" data-label="Course Title">' . $e($coursetitle) . '</td>
                <td align="center" data-label="Type">' . $e($coursetype) . '</td>
                <td align="center" data-label="CV">' . $e((string) $creditvalue) . '</td>
                <td align="right" data-label="CA /' . $e($caHeaderLabel) . '">' . number_format($ca, 1) . '</td>
                <td align="right" data-label="Exam /' . $e($examHeaderLabel) . '">' . number_format($exam, 1) . '</td>
                <td align="right" data-label="Total">' . number_format($total, 1) . '</td>
                <td align="center" data-label="Grade">' . $e($grade) . '</td>
            </tr>';
        }

        $gpa = $totalcreditattempted > 0 ? ($totalgradpt / $totalcreditattempted) : 0.0;

        echo '
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" >
                        <strong>Number of Courses Registered:</strong><br/>
                        <strong>Number of Courses Passed:</strong><br/>
                        <strong>GPA:</strong>
                    </td>
                    <td colspan="2" >
                        <b>' . $numcourses . '</b><br/>
                        <b>' . $passed . '</b><br/>
                        <b>' . number_format($gpa, 2) . ' out of 4.00</b>
                    </td>
                    <td colspan="3" ></td>
                </tr>
            </tfoot>
        </table><br/><br/>';

        echo '
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<div class="pageseparator"></div>
<section id="column-selectors">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header"></div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">';
    }
} else {
    $safeMat = isset($link) && $link instanceof mysqli
        ? $link->real_escape_string((string) $matnum)
        : addslashes((string) $matnum);

    $restrictionReason = '';
    $isRestricted = false;

    $sqlfee = "SELECT reason
               FROM tbl_restrictedstudents
               WHERE matnum = '{$safeMat}' AND status = 'restricted'
               ORDER BY rsid DESC
               LIMIT 1";
    $resultfee = mysqli_query($link, $sqlfee);
    if ($resultfee instanceof mysqli_result) {
        $rf = mysqli_fetch_object($resultfee);
        mysqli_free_result($resultfee);
        if ($rf) {
            $isRestricted = true;
            $restrictionReason = trim((string) ($rf->reason ?? ''));
        }
    }

    if ($isRestricted) {
        echo '<div class="py-3 px-2 px-sm-3" style="border-left: 4px solid #ea5455; background: #fff8f8; border-radius: 4px;">
                <div class="d-flex align-items-start">
                    <i class="feather icon-lock text-danger mr-2 mt-25" style="font-size: 1.15rem;"></i>
                    <div>
                        <div class="font-weight-bold text-dark">Results Viewing Restricted</div>
                        <div class="small text-muted mt-25">
                            <strong>Reason:</strong> <span class="text-danger font-weight-bold">'
                            . $e($restrictionReason !== '' ? $restrictionReason : 'Please contact administration.')
                            . '</span>
                        </div>
                    </div>
                </div>
              </div>';
    } else {
        echo '<div class="text-center py-4 px-2">
                <i class="feather icon-inbox text-muted d-block mb-1" style="font-size: 1.6rem;"></i>
                <div class="font-weight-bold text-dark">No Results Available Yet</div>
                <div class="small text-muted mt-25">'
                    . $e($semesterword)
                    . ' &bull; '
                    . $e($acadyear)
                    . '</div>
              </div>';
    }
}
?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?php
$logs = new logs();
$logs->category = 'Student Resultslip';
$logs->description = $matnum . ' view resultslip (' . $acadyear . ' S' . $semester . ')';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null;
$logs->insert();
?>
