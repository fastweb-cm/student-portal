<?php

declare(strict_types=1);

$canViewSlips = isset($gate) && method_exists($gate, 'can')
    ? ($gate->can('results.view_slips') || $gate->can('results.view_own'))
    : false;
$hasLegacyAdmin = (int) ($_SESSION['aid'] ?? 0) > 0;

if (!$canViewSlips && !$hasLegacyAdmin) {
    if (!headers_sent()) {
        header('Location: ../index.php?emsg=' . urlencode('login required'));
        exit;
    }
    echo '<div class="alert alert-danger" role="alert">Session expired or permission denied. Please log in again.</div>';
    return;
}

if (!isset($link) || !($link instanceof mysqli)) {
    include_once __DIR__ . '/../config/rcs_config.php';
}
require_once __DIR__ . '/../model/result_release.php';
require_once __DIR__ . '/../controller/slip_verification_controller.php';

$ses_school = trim((string) ($_SESSION['ses_school'] ?? ''));
$ses_department = trim((string) ($_SESSION['ses_department'] ?? ''));
$ses_program = trim((string) ($_SESSION['ses_program'] ?? ''));
$searchKeyword = trim((string) ($_POST['keyword'] ?? ''));

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

// Default academic year & semester from currentacademicyear
$defaultAcadyear = '';
$defaultSemester = 1;
if (isset($link) && $link instanceof mysqli) {
    $resAy = @$link->query("SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1");
    if ($resAy instanceof mysqli_result) {
        $ray = $resAy->fetch_object();
        $resAy->free();
        if ($ray) {
            $defaultAcadyear = trim((string) ($ray->acadyear ?? ''));
            $defaultSemester = (int) ($ray->semester ?? 1);
        }
    }
}

// Available academic years & semesters directly from tbl_uploadmarks
$availableYears = [];
$availableSemesters = [];
if (isset($link) && $link instanceof mysqli) {
    $resYears = @$link->query(
        "SELECT DISTINCT TRIM(acadyear) AS acadyear
         FROM tbl_uploadmarks
         WHERE acadyear IS NOT NULL AND TRIM(acadyear) <> ''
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
         WHERE semester IS NOT NULL AND semester <> ''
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

if ($defaultAcadyear !== '' && !in_array($defaultAcadyear, $availableYears, true)) {
    array_unshift($availableYears, $defaultAcadyear);
}
if ($defaultSemester > 0 && !in_array($defaultSemester, $availableSemesters, true)) {
    $availableSemesters[] = $defaultSemester;
    sort($availableSemesters);
}

if (isset($_GET['ay']) && trim((string) $_GET['ay']) !== '') {
    $_SESSION['ses_acadyear'] = trim((string) $_GET['ay']);
}
if (isset($_GET['s']) && is_numeric((string) $_GET['s']) && (int) $_GET['s'] > 0) {
    $_SESSION['ses_semester'] = (int) $_GET['s'];
}

$acadyear = !empty($_POST['acadyear']) && trim((string) $_POST['acadyear']) !== ''
    ? trim((string) $_POST['acadyear'])
    : (!empty($_SESSION['ses_acadyear']) ? trim((string) $_SESSION['ses_acadyear']) : $defaultAcadyear);

$semester = (isset($_POST['semester']) && is_numeric((string) $_POST['semester']) && (int) $_POST['semester'] > 0)
    ? (int) $_POST['semester']
    : ((isset($_SESSION['ses_semester']) && is_numeric((string) $_SESSION['ses_semester']) && (int) $_SESSION['ses_semester'] > 0)
        ? (int) $_SESSION['ses_semester']
        : $defaultSemester);

$semesterword = match ($semester) {
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit',
    default => 'First Semester',
};

$semesterLabels = [
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit',
];

$schools = [];
if (isset($link) && $link instanceof mysqli) {
    $resSc = @$link->query("SELECT DISTINCT faculty AS schoolname FROM tbl_uploadstudents WHERE faculty IS NOT NULL AND faculty <> '' ORDER BY faculty ASC");
    if ($resSc instanceof mysqli_result) {
        while ($obj = $resSc->fetch_object()) {
            $schools[] = (string) $obj->schoolname;
        }
        $resSc->free();
    }
}

$departments = [];
if (isset($link) && $link instanceof mysqli) {
    $deptSql = "SELECT DISTINCT department FROM tbl_uploadstudents WHERE department IS NOT NULL AND department <> ''";
    if ($ses_school !== '') {
        $safeSchool = $link->real_escape_string($ses_school);
        $deptSql .= " AND faculty = '{$safeSchool}'";
    }
    $deptSql .= ' ORDER BY department ASC';
    $resDept = @$link->query($deptSql);
    if ($resDept instanceof mysqli_result) {
        while ($rowDept = $resDept->fetch_assoc()) {
            $departments[] = (string) $rowDept['department'];
        }
        $resDept->free();
    }
}

$programs = [];
if (isset($link) && $link instanceof mysqli) {
    $progSql = "SELECT DISTINCT programme FROM tbl_uploadstudents WHERE programme IS NOT NULL AND programme <> ''";
    if ($ses_department !== '') {
        $safeDept = $link->real_escape_string($ses_department);
        $progSql .= " AND department = '{$safeDept}'";
    }
    $progSql .= ' ORDER BY programme ASC';
    $resProg = @$link->query($progSql);
    if ($resProg instanceof mysqli_result) {
        while ($objProg = $resProg->fetch_object()) {
            $programs[] = (string) $objProg->programme;
        }
        $resProg->free();
    }
}

$appendschool = '';
$appenddepartment = '';
$appendprogram = '';
if (isset($link) && $link instanceof mysqli) {
    if ($ses_school !== '') {
        $appendschool = " AND a.faculty LIKE '%" . $link->real_escape_string($ses_school) . "%'";
    }
    if ($ses_department !== '') {
        $appenddepartment = " AND a.department LIKE '%" . $link->real_escape_string($ses_department) . "%'";
    }
    if ($ses_program !== '') {
        $appendprogram = " AND a.programme LIKE '%" . $link->real_escape_string($ses_program) . "%'";
    }
}

$safeFilterYear = isset($link) && $link instanceof mysqli ? $link->real_escape_string($acadyear) : '';
$safeFilterSem = isset($link) && $link instanceof mysqli ? $link->real_escape_string((string) $semester) : '';

$periodClause = '';
if ($safeFilterYear !== '' && $safeFilterSem !== '') {
    $periodClause = " AND acadyear = '{$safeFilterYear}' AND semester = '{$safeFilterSem}'";
} elseif ($safeFilterYear !== '') {
    $periodClause = " AND acadyear = '{$safeFilterYear}'";
} elseif ($safeFilterSem !== '') {
    $periodClause = " AND semester = '{$safeFilterSem}'";
}

if ($searchKeyword !== '' && isset($link) && $link instanceof mysqli) {
    $safeKey = $link->real_escape_string($searchKeyword);
    $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty, a.option, a.dob, a.pob, a.password
               FROM tbl_uploadstudents a
               WHERE a.fullnames LIKE '%{$safeKey}%' OR a.matriculationno LIKE '%{$safeKey}%'
               ORDER BY a.fullnames ASC";
} else {
    $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty, a.option, a.dob, a.pob, a.password
               FROM tbl_uploadstudents a
               WHERE 1 {$appendschool} {$appenddepartment} {$appendprogram}
               AND a.matriculationno IN (SELECT DISTINCT matnum FROM tbl_uploadmarks WHERE 1 {$periodClause})
               ORDER BY a.programme, a.department, a.faculty, a.admissiondate DESC";
}

$_SESSION['previewsql'] = $query2;

$students = [];
if (isset($link) && $link instanceof mysqli) {
    $resStudents = @$link->query($query2);
    if ($resStudents instanceof mysqli_result) {
        while ($stRow = $resStudents->fetch_object()) {
            $students[] = $stRow;
        }
        $resStudents->free();
    }
}

$flashMsg = isset($_GET['msg']) ? trim((string) $_GET['msg']) : '';
$flashErr = isset($_GET['emsg']) ? trim((string) $_GET['emsg']) : '';
$pdfPreviewUrl = 'view/previewpdfresultslips.php?s=' . (int) $semester . '&ay=' . rawurlencode($acadyear);
?>

<style>
    .pageseparator {
        page-break-after: always;
        break-after: page;
        height: 1.5rem;
    }

    .slip-card {
        border: 1px solid #dee2e6;
        border-radius: 0.5rem;
        background: #fff;
    }

    .pdf-float-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        z-index: 999;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    /* Mobile-only summary block (hidden on larger screens) */
    .slip-summary-mobile {
        display: none;
    }

    /* ===== Phones only (< 576px): tablet/desktop layouts are untouched ===== */
    @media (max-width: 575.98px) {
        .slip-card {
            padding: 0.75rem !important;
            border-radius: 0.4rem;
            overflow-wrap: anywhere;
        }

        .slip-card h4 {
            font-size: 1.05rem;
            line-height: 1.3;
        }

        /* Floating PDF button: smaller, clear of the screen edge */
        .pdf-float-btn {
            bottom: 14px;
            right: 14px;
            padding: 0.45rem 0.9rem !important;
            font-size: 0.85rem;
        }

        /* Grade system table: full width, no sideways scrolling */
        .slip-grade-col .table-responsive {
            overflow-x: visible;
        }

        .slip-grade-col table {
            width: 100%;
            font-size: 0.72rem !important;
        }

        /* Marks table -> one card per course */
        .slip-marks-wrap {
            overflow-x: visible;
        }

        .slip-marks-table,
        .slip-marks-table tbody {
            display: block;
            width: 100%;
            border: 0;
        }

        .slip-marks-table thead,
        .slip-marks-table tfoot {
            display: none;
        }

        .slip-marks-table tbody tr {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            border: 1px solid #dee2e6;
            border-radius: 0.4rem;
            margin-bottom: 0.65rem;
            overflow: hidden;
            background: #fff !important;
        }

        .slip-marks-table tbody td {
            display: block;
            border: 0 !important;
            border-top: 1px solid #f0f0f0 !important;
            padding: 0.4rem 0.65rem;
            text-align: left !important;
            min-width: 0;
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

        /* Totals + GPA (replaces the table footer on phones) */
        .slip-summary-mobile {
            display: block;
            border: 1px solid #dee2e6;
            border-radius: 0.4rem;
            background: #f8f9fa;
            padding: 0.25rem 0.75rem;
            margin-top: 0.25rem;
        }

        .slip-summary-mobile .slip-sum-row {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 0.75rem;
            padding: 0.4rem 0;
            font-size: 0.8rem;
            border-bottom: 1px solid #e9ecef;
        }

        .slip-summary-mobile .slip-sum-row:last-child {
            border-bottom: 0;
            font-size: 0.95rem;
        }
    }

    @media print {
        .no-print,
        .pdf-float-btn,
        .modal {
            display: none !important;
        }

        .slip-card {
            border: none;
            box-shadow: none !important;
        }
    }
</style>

<script>
    function populateStudentDetails(studentid) {
        $.ajax({
            url: 'controller/ajax.getstudentdetails.php',
            data: { id: studentid },
            type: 'post',
            success: function(data) {
                $("#viewStudentContent").html(data);
            }
        });
    }

    function deleteStudent(studentid, fullname) {
        var content = '<h4>Are you sure you want to delete the student record: <b>' + fullname + '</b>?</h4>' +
            '<p><a href="controller/admin.deletestudent.php?id=' + studentid + '" class="btn btn-danger">Confirm Delete</a></p>';
        $('#deleteContent').html(content);
    }

    function deleteGuardian(guardianid, gfullname) {
        var content = '<h4>Are you sure you want to delete the guardian record: <b>' + gfullname + '</b>?</h4>' +
            '<p><a href="controller/admin.deleteguardian.php?id=' + guardianid + '" class="btn btn-danger">Confirm Delete</a></p>';
        $('#deleteContent').html(content);
    }

    function RefreshDepartment(schoolSelect) {
        var schoolcode = schoolSelect.value;
        $.ajax({
            url: 'controller/ajax.populatedepartment.php',
            data: { code: schoolcode },
            type: 'post',
            success: function(data) {
                $("#department").html(data);
                $("#program").html('<option value="">All Programmes</option>');
            }
        });
    }

    function RefreshProgram(deptSelect) {
        var department1 = deptSelect.value;
        $.ajax({
            url: 'controller/ajax.populateprogram.php',
            data: { code: department1 },
            type: 'post',
            success: function(data) {
                $("#program").html(data);
            }
        });
    }
</script>

<a
    title="Click to generate, view and print the PDF version of the displayed Slips"
    class="btn btn-primary rounded-pill px-3 py-2 pdf-float-btn"
    target="_blank"
    rel="noopener"
    href="<?= $e($pdfPreviewUrl) ?>"
>
    Preview PDF
</a>

<div class="card border-0 shadow-sm mb-4 no-print">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-1">Result Slips</h4>
            <p class="text-muted small mb-0">
                Viewing Period: <strong><?= $e($acadyear !== '' ? $acadyear : 'Not Set') ?></strong> &mdash; <strong><?= $e($semesterword) ?></strong>
            </p>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#searchStudent">
            Search Student by Name / Reg#
        </button>
    </div>

    <div class="card-body p-3 p-md-4">
        <?php if ($flashMsg !== ''): ?>
            <div class="alert alert-primary mb-3" role="alert">
                <strong><?= $e($flashMsg) ?></strong>
            </div>
        <?php elseif ($flashErr !== ''): ?>
            <div class="alert alert-danger mb-3" role="alert">
                <strong><?= $e($flashErr) ?></strong>
            </div>
        <?php endif; ?>

        <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=resultslips">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 col-12 mb-3">
                    <label for="acadyear" class="form-label font-weight-bold">Academic Year</label>
                    <select id="acadyear" class="form-control" name="acadyear">
                        <?php foreach ($availableYears as $yr): ?>
                            <option value="<?= $e($yr) ?>" <?= $yr === $acadyear ? 'selected' : '' ?>>
                                <?= $e($yr) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6 col-12 mb-3">
                    <label for="semester" class="form-label font-weight-bold">Semester</label>
                    <select id="semester" class="form-control" name="semester">
                        <?php foreach ($availableSemesters as $semId): ?>
                            <option value="<?= $semId ?>" <?= $semId === $semester ? 'selected' : '' ?>>
                                <?= $e($semesterLabels[$semId] ?? ('Semester ' . $semId)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6 col-12 mb-3">
                    <label for="school" class="form-label font-weight-bold">School</label>
                    <select id="school" onchange="RefreshDepartment(this);" class="form-control" name="school">
                        <option value="">All Schools</option>
                        <?php foreach ($schools as $schoolName): ?>
                            <option value="<?= $e($schoolName) ?>" <?= $schoolName === $ses_school ? 'selected' : '' ?>>
                                <?= $e($schoolName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-6 col-12 mb-3">
                    <label for="department" class="form-label font-weight-bold">Department</label>
                    <select id="department" onchange="RefreshProgram(this);" class="form-control" name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $deptName): ?>
                            <option value="<?= $e($deptName) ?>" <?= $deptName === $ses_department ? 'selected' : '' ?>>
                                <?= $e($deptName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-9 col-sm-8 col-12 mb-3">
                    <label for="program" class="form-label font-weight-bold">Programme</label>
                    <select id="program" class="form-control" name="program">
                        <option value="">All Programmes</option>
                        <?php foreach ($programs as $progName): ?>
                            <option value="<?= $e($progName) ?>" <?= $progName === $ses_program ? 'selected' : '' ?>>
                                <?= $e($progName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-4 col-12 mb-3">
                    <button type="submit" class="btn btn-primary btn-block" name="clist" id="clist">
                        Load Slips
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php if (empty($students)): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body text-center py-5">
            <p class="text-muted mb-0">No student result slips found for the current filter criteria.</p>
        </div>
    </div>
<?php else: ?>
    <?php foreach ($students as $index => $student): ?>
        <?php
        $totalgradpt = 0.0;
        $totalcreditearned = 0;
        $totalcreditattempted = 0;

        $matriculationno = (string) ($student->matriculationno ?? '');
        $fullnames = strtoupper((string) ($student->fullnames ?? ''));
        $gender = strtoupper(trim((string) ($student->gender ?? '')));
        $faculty = (string) ($student->faculty ?? '');
        $department = (string) ($student->department ?? '');
        $programme = (string) ($student->programme ?? '');
        $optionVal = trim((string) ($student->option ?? ''));

        $safeMatnum = isset($link) ? $link->real_escape_string($matriculationno) : '';
        $safeSem = isset($link) ? $link->real_escape_string((string) $semester) : '';
        $safeYear = isset($link) ? $link->real_escape_string($acadyear) : '';

        $marksRows = [];
        if (isset($link) && $link instanceof mysqli) {
            $sqlmarks = "SELECT matnum, coursecode, coursetype, ca, exam, creditvalue, catotal, datemodified
                         FROM tbl_uploadmarks
                         WHERE matnum = '{$safeMatnum}' AND semester = '{$safeSem}' AND acadyear = '{$safeYear}'
                         ORDER BY coursecode";
            $resMarks = @$link->query($sqlmarks);
            if ($resMarks instanceof mysqli_result) {
                while ($mObj = $resMarks->fetch_object()) {
                    $marksRows[] = $mObj;
                }
                $resMarks->free();
            }
        }

        $releaseInfo = (isset($link) && $link instanceof mysqli && $acadyear !== '')
            ? resolveResultRelease($link, $acadyear, (int) $semester, $faculty, $department, $programme)
            : ['published' => false, 'release' => null];
        $isPublishedForStudent = (bool) ($releaseInfo['published'] ?? false);

        $preGradPt = 0.0;
        $preAttempted = 0.0;
        $preEarned = 0.0;
        $preCourses = 0;
        $digestMarks = [];

        foreach ($marksRows as $rm) {
            $cc = strtoupper(trim((string) ($rm->coursecode ?? '')));
            $lkCv = 6.0;
            if (isset($link) && $link instanceof mysqli && $cc !== '') {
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
        $qrImgSrc = null;
        $slipCode = '';
        $slipVerifyUrl = '';

        if (isset($link) && $link instanceof mysqli && $matriculationno !== '' && $acadyear !== '') {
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
                'issued_by_id' => (string) ($_SESSION['aid'] ?? ''),
            ]);

            $slipCode = (string) ($slipIssued['verification_code'] ?? '');
            $slipVerifyUrl = (string) ($slipIssued['verify_url'] ?? ($slipCode !== '' ? buildSlipVerificationUrl($slipCode) : ''));
            $qrImgSrc = $slipVerifyUrl !== ''
                ? generateQrCodePngBase64($slipVerifyUrl, 160)
                : ($slipCode !== '' ? generateQrCodePngBase64($slipCode, 160) : null);
        }
        ?>

        

        <div class="slip-card shadow-sm p-3 p-md-4 mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2 pb-2 border-bottom small no-print">
                <div>
                    <strong>Release Status:</strong>
                    <?php if ($isPublishedForStudent): ?>
                        <span class="badge badge-success ml-1">Published to Students</span>
                    <?php else: ?>
                        <span class="badge badge-warning ml-1">Unpublished (Hidden from Students)</span>
                    <?php endif; ?>
                </div>
                <a href="dashboard.php?m=resultreleases" class="text-primary">
                    Manage Release Rules &rarr;
                </a>
            </div>
            <div class="row align-items-start mb-3">
                <div class="col-md-7 col-12 mb-3 mb-md-0">
                    <h4 class="mb-1 font-weight-bold">HIBMAT UNIVERSITY INSTITUTE OF BUEA (HUIB)</h4>
                    <div class="small">
                        <div><strong>RESULT SLIP FOR <?= $e(strip_tags($programme)) ?></strong></div>
                        <div>ACADEMIC YEAR <?= $e($acadyear) ?></div>
                        <div><?= $e($semesterword) ?></div>
                    </div>
                </div>

                <div class="col-md-2 col-sm-6 col-12 text-center mb-3 mb-md-0">
                    <?php if ($qrImgSrc): ?>
                        <img src="<?= $e($qrImgSrc) ?>" alt="Slip QR Code" class="img-fluid" style="max-width: 92px; height: auto;">
                    <?php else: ?>
                        <img src="assets/img/huib-logo.png" alt="HUIB Logo" class="img-fluid" style="max-width: 96px;">
                    <?php endif; ?>
                </div>

                <div class="col-md-3 col-sm-6 col-12 slip-grade-col">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm mb-0" style="font-size: 0.75rem;">
                            <thead class="thead-light">
                                <tr>
                                    <th colspan="3" class="text-center">GRADE SYSTEM</th>
                                </tr>
                                <tr>
                                    <th>Grade/GP</th>
                                    <th>Score</th>
                                    <th>Remark</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>A (4.0)<br>B+ (3.5)<br>B (3.0)<br>C+ (2.5)<br>C (2.0)<br>D+ (1.5)<br>D (1.0)<br>F (0.0)</td>
                                    <td>80-100%<br>70-79%<br>60-69%<br>55-59%<br>50-54%<br>45-49%<br>40-44%<br>00-39%</td>
                                    <td>Excellent<br>Very Good<br>Good<br>Fair<br>Average<br>Below Avg<br>Poor<br>Fail</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <hr class="my-2">

            <div class="row small mb-3" style="line-height: 1.5;">
                <div class="col-12 mb-1">
                    <strong>STUDENT'S NAME:</strong> <?= $e($fullnames) ?>
                </div>
                <div class="col-md-4 col-sm-6 col-12 mb-1 text-nowrap">
                    <strong>REG#:</strong> <?= $e($matriculationno) ?>
                </div>
                <div class="col-md-3 col-sm-6 col-12 mb-1 text-nowrap">
                    <strong>GENDER:</strong> <?= $e($gender !== '' ? $gender : 'N/A') ?>
                </div>
                <div class="col-md-5 col-12 mb-1">
                    <strong>OPTION:</strong> <?= $e($optionVal !== '' ? $optionVal : 'N/A') ?>
                </div>
            </div>

            <div class="table-responsive slip-marks-wrap">
                <table class="table table-bordered table-striped table-sm mb-0 slip-marks-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Course Code</th>
                            <th>Course Title</th>
                            <th class="text-center">Type</th>
                            <th class="text-center">Credit Value</th>
                            <th class="text-right">CA</th>
                            <th class="text-right">Exam</th>
                            <th class="text-right">Total</th>
                            <th class="text-center">Grade</th>
                            <th class="text-center">Grade Point</th>
                            <th class="text-center">Credit Earned</th>
                            <th class="text-right">Points</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($marksRows as $rm): ?>
                            <?php
                            $coursecode = (string) ($rm->coursecode ?? '');
                            $coursetitle = '';
                            $lkupCreditValue = 6.0;

                            if (isset($link) && $link instanceof mysqli && $coursecode !== '') {
                                $safeCode = $link->real_escape_string($coursecode);
                                $resTitle = @$link->query("SELECT ctitle, creditvalue FROM lkup_coursetitle WHERE ccode = '{$safeCode}' LIMIT 1");
                                if ($resTitle instanceof mysqli_result) {
                                    $rtit = $resTitle->fetch_object();
                                    $resTitle->free();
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
                            ?>
                            <tr>
                                <td class="slip-c-code" data-label="Course Code"><?= $e($coursecode) ?></td>
                                <td class="slip-c-title" data-label="Course Title"><?= $e($coursetitle) ?></td>
                                <td class="text-center" data-label="Type"><?= $e($coursetype) ?></td>
                                <td class="text-center" data-label="Credit Value"><?= $creditvalue ?></td>
                                <td class="text-right" data-label="CA"><?= number_format($ca, 2) ?></td>
                                <td class="text-right" data-label="Exam"><?= number_format($exam, 2) ?></td>
                                <td class="text-right" data-label="Total"><?= number_format($total, 2) ?></td>
                                <td class="text-center" data-label="Grade"><?= $e($grade) ?></td>
                                <td class="text-center" data-label="Grade Point"><?= number_format($gradept, 1) ?></td>
                                <td class="text-center" data-label="Credit Earned"><?= $earned ?></td>
                                <td class="text-right" data-label="Points"><?= number_format($points, 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="3" class="text-right font-weight-bold">
                                TOTAL CREDITS ATTEMPTED:<br>
                                TOTAL CREDITS EARNED:
                            </td>
                            <td colspan="2" class="font-weight-bold">
                                <?= $totalcreditattempted ?><br>
                                <?= $totalcreditearned ?>
                            </td>
                            <td colspan="3" class="text-right font-weight-bold">
                                SEMESTER GPA:
                            </td>
                            <td colspan="3" class="font-weight-bold" style="font-size: 1.1rem;">
                                <?php $gpa = $totalcreditattempted > 0 ? ($totalgradpt / $totalcreditattempted) : 0.0; ?>
                                <?= number_format($gpa, 2) ?> <span class="font-weight-normal small">out of 4.0</span>
                            </td>
                        </tr>
                    </tfoot>
                </table>

                <!-- Phones only: totals + GPA (the table footer is hidden on small screens) -->
                <div class="slip-summary-mobile">
                    <div class="slip-sum-row"><span>Total Credits Attempted</span><strong><?= $totalcreditattempted ?></strong></div>
                    <div class="slip-sum-row"><span>Total Credits Earned</span><strong><?= $totalcreditearned ?></strong></div>
                    <div class="slip-sum-row"><span class="font-weight-bold">Semester GPA</span><strong><?= number_format($gpa, 2) ?> <span class="font-weight-normal small">/ 4.0</span></strong></div>
                </div>
            </div>
        </div>

        <?php if ($index < count($students) - 1): ?>
            <div class="pageseparator"></div>
        <?php endif; ?>
    <?php endforeach; ?>
<?php endif; ?>

<!-- Modal to Delete Something -->
<div class="modal fade text-left" id="deleteStudent" tabindex="-1" role="dialog" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="deleteModalLabel">Do you want to Delete this Record?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="deleteContent"></div>
            <div class="modal-footer">
                <p class="text-danger small mb-0">This record will be deleted permanently. It may not delete if it has associated records!</p>
            </div>
        </div>
    </div>
</div>

<!-- Modal to View Student -->
<div class="modal fade text-left" id="viewStudent" tabindex="-1" role="dialog" aria-labelledby="viewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="viewModalLabel">View Student Details</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#">
                <div class="modal-body" id="viewStudentContent"></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal to Search Student -->
<div class="modal fade text-left" id="searchStudent" tabindex="-1" role="dialog" aria-labelledby="searchModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="searchModalLabel">Search Student</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="dashboard.php?m=resultslips#cl" enctype="multipart/form-data" method="post" name="frmSearch">
                <div class="modal-body" id="searchstudentfrm">
                    <div class="row">
                        <div class="col-md-8 col-12 mb-2 mb-md-0">
                            <input type="text" class="form-control" name="keyword" value="<?= $e($searchKeyword) ?>" placeholder="Enter Student Name or Reg# to Search">
                        </div>
                        <div class="col-md-4 col-12">
                            <button type="submit" class="btn btn-success btn-block">Search</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
