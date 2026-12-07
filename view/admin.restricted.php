<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$ses_school = (string) ($_SESSION['ses_school'] ?? '');
$ses_department = (string) ($_SESSION['ses_department'] ?? '');
$ses_program = (string) ($_SESSION['ses_program'] ?? '');

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0) && !(((int) ($_SESSION['auth']['credential'] ?? 0)) > 0)) {
    if (!headers_sent()) {
        header('Location: ../index.php?emsg=' . urlencode('login required'));
        exit;
    }
    echo '<div class="alert alert-danger" role="alert">Session expired. Please log in again.</div>';
    return;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

$studentcount = 0;
if (isset($link) && $link instanceof mysqli) {
    $resSc = @$link->query("SELECT COUNT(*) AS tot FROM tbl_restrictedstudents WHERE matnum IS NOT NULL AND status = 'restricted'");
    if ($resSc instanceof mysqli_result) {
        $rsc = $resSc->fetch_object();
        $resSc->free();
        if ($rsc) {
            $studentcount = (int) ($rsc->tot ?? 0);
        }
    }
}

$errorRecords = (isset($_SESSION['errorrecord']) && is_array($_SESSION['errorrecord'])) ? $_SESSION['errorrecord'] : [];
$errorDetails = (isset($_SESSION['error']) && is_array($_SESSION['error'])) ? $_SESSION['error'] : [];
$searchKeyword = isset($_POST['keyword']) ? trim((string) $_POST['keyword']) : '';

$schools = [];
$departments = [];
$programmes = [];
$restrictedRows = [];

if (isset($link) && $link instanceof mysqli) {
    $resSch = @$link->query('SELECT DISTINCT faculty AS schoolname FROM tbl_uploadstudents WHERE faculty IS NOT NULL AND faculty <> "" ORDER BY faculty');
    if ($resSch instanceof mysqli_result) {
        while ($r = $resSch->fetch_object()) {
            $schools[] = (string) ($r->schoolname ?? '');
        }
        $resSch->free();
    }

    $schoolFilterSql = $ses_school !== ''
        ? " AND faculty = '" . $link->real_escape_string($ses_school) . "'"
        : '';
    $resDept = @$link->query("SELECT DISTINCT department FROM tbl_uploadstudents WHERE department IS NOT NULL AND department <> '' {$schoolFilterSql} ORDER BY department");
    if ($resDept instanceof mysqli_result) {
        while ($r = $resDept->fetch_assoc()) {
            $departments[] = (string) ($r['department'] ?? '');
        }
        $resDept->free();
    }

    $deptFilterSql = $ses_department !== ''
        ? " AND department = '" . $link->real_escape_string($ses_department) . "'"
        : '';
    $resProg = @$link->query("SELECT DISTINCT programme FROM tbl_uploadstudents WHERE programme IS NOT NULL AND programme <> '' {$deptFilterSql} ORDER BY programme");
    if ($resProg instanceof mysqli_result) {
        while ($r = $resProg->fetch_object()) {
            $programmes[] = (string) ($r->programme ?? '');
        }
        $resProg->free();
    }

    if ($searchKeyword !== '') {
        $safeKw = $link->real_escape_string($searchKeyword);
        $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty,
                          b.rsid, b.reason, b.status, b.datemodified
                   FROM tbl_uploadstudents a
                   INNER JOIN tbl_restrictedstudents b ON a.matriculationno = b.matnum
                   WHERE (a.fullnames LIKE '%{$safeKw}%' OR a.matriculationno LIKE '%{$safeKw}%')
                   ORDER BY a.programme ASC";
    } else {
        $appendschool = $ses_school !== ''
            ? " AND a.faculty LIKE '%" . $link->real_escape_string($ses_school) . "%'"
            : '';
        $appenddepartment = $ses_department !== ''
            ? " AND a.department LIKE '%" . $link->real_escape_string($ses_department) . "%'"
            : '';
        $appendprogram = $ses_program !== ''
            ? " AND a.programme LIKE '%" . $link->real_escape_string($ses_program) . "%'"
            : '';

        $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty,
                          b.rsid, b.reason, b.status, b.datemodified
                   FROM tbl_uploadstudents a
                   INNER JOIN tbl_restrictedstudents b ON a.matriculationno = b.matnum
                   WHERE 1 {$appendschool} {$appenddepartment} {$appendprogram}
                   ORDER BY a.programme ASC";
    }

    $result = @$link->query($query2);
    if ($result instanceof mysqli_result) {
        while ($obj = $result->fetch_object()) {
            $restrictedRows[] = $obj;
        }
        $result->free();
    }
}
?>

<script>
    function updateStudentRestriction(id) {
        $.ajax({
            url: 'controller/ajax.getrestrictedstudent.php',
            data: { rsid: id },
            type: 'post',
            success: function (data) {
                $("#viewRestrictedStudent").html(data);
            }
        });
    }

    function deleteStudentRestriction(rsid, fullname) {
        var $container = $('#deleteContent').empty();
        var $msg = $('<p class="mb-3"></p>').text('Are you sure you want to remove this student from the restriction list to view results: ');
        $msg.append($('<strong></strong>').text(fullname));

        var $link = $('<a></a>')
            .addClass('btn btn-danger')
            .attr('href', 'controller/admin.deleterestrictstudent.php?id=' + encodeURIComponent(rsid))
            .text('Confirm Delete');

        $container.append($msg, $link);
    }

    function RefreshDepartment(schoolcode) {
        var val = schoolcode.value;
        $.ajax({
            url: 'controller/ajax.populatedepartment.php',
            data: { code: val },
            type: 'post',
            success: function (data) {
                $("#department").html(data);
                $("#program").html('<option value="">All Programmes</option>');
            }
        });
    }

    function RefreshProgram(department) {
        var val = department.value;
        $.ajax({
            url: 'controller/ajax.populateprogram.php',
            data: { code: val },
            type: 'post',
            success: function (data) {
                $("#program").html(data);
            }
        });
    }

    $(function () {
        $(document).on('change', '#restrictedstudentscsv', function () {
            var fileName = $(this).val() ? String($(this).val()).split('\\').pop() : 'Choose CSV file';
            $(this).siblings('.custom-file-label').addClass('selected').text(fileName);
        });

        $(document).on('click', '.btn-edit-restriction', function () {
            updateStudentRestriction($(this).data('rsid'));
        });

        $(document).on('click', '.btn-delete-restriction', function () {
            deleteStudentRestriction($(this).data('rsid'), String($(this).data('fullname') || ''));
        });
    });
</script>

<!-- Restrict Single Student & CSV Upload Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-1">Restricted Students from Viewing Results</h4>
            <p class="text-muted small mb-0">
                Currently Active: <strong><?= number_format($studentcount) ?></strong> Restricted Student(s)
            </p>
        </div>
        <a href="assets/samples/sample_restrictedstudents.csv" class="btn btn-outline-primary btn-sm" download>
            Download CSV Template
        </a>
    </div>

    <div class="card-body">

        <!-- Quick Single-Student Restriction Form -->
        <div class="border rounded p-3 p-md-4 mb-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                <h5 class="mb-0 font-weight-bold text-primary">Restrict Single Student</h5>
                <span class="badge badge-light border">Quick Entry</span>
            </div>
            <p class="text-muted small mb-3">
                Enter a student's matricule number and reason to restrict result slip viewing immediately.
            </p>

            <form method="post" action="controller/admin.addrestrictedstudent.php">
                <div class="form-row align-items-end">
                    <div class="col-lg-4 col-md-5 col-12 mb-3">
                        <label for="restrict_matnum" class="font-weight-bold">Matricule Number *</label>
                        <input
                            type="text"
                            class="form-control text-uppercase"
                            id="restrict_matnum"
                            name="matnum"
                            maxlength="20"
                            placeholder="e.g. 24A01"
                            required
                        />
                    </div>

                    <div class="col-lg-5 col-md-7 col-12 mb-3">
                        <label for="restrict_reason" class="font-weight-bold">Reason *</label>
                        <input
                            type="text"
                            class="form-control"
                            id="restrict_reason"
                            name="reason"
                            maxlength="200"
                            placeholder="e.g. Incomplete tuition fees / Library fine"
                            required
                        />
                    </div>

                    <div class="col-lg-3 col-md-12 col-12 mb-3">
                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="feather icon-user-x mr-1"></i> Add Restriction
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Bulk CSV Upload Box -->
        <div class="border rounded p-3 p-md-4 mb-3 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                <h5 class="mb-0 font-weight-bold text-primary">Bulk Import via .CSV File</h5>
                <span class="badge badge-secondary text-muted">One file at a time</span>
            </div>
            <p class="text-muted small mb-3">
                Existing restriction records matching uploaded entries will be updated unless you check <strong>Skip Existing Records</strong>.
            </p>

            <form method="post" enctype="multipart/form-data" action="controller/admin.uploadrestrictedstudentscsv.php">
                <div class="form-row">
                    <div class="col-lg-8 col-md-10 col-12 mb-3">
                        <label for="restrictedstudentscsv" class="font-weight-bold d-block">Restricted Students' .csv File</label>
                        <div class="custom-file">
                            <input required type="file" accept=".csv,text/csv" class="custom-file-input" id="restrictedstudentscsv" name="restrictedstudentscsv">
                            <label class="custom-file-label text-truncate" for="restrictedstudentscsv">Choose CSV file</label>
                        </div>

                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="skipexisting_rest" name="skipexisting" value="1">
                            <label class="custom-control-label" for="skipexisting_rest">Skip Existing Records</label>
                        </div>
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-success" name="btnUploadRestrictedStudents" value="Upload Now">
                        Upload Now
                    </button>
                </div>
            </form>
        </div>

        <?php if (!empty($errorRecords)): ?>
            <div class="alert alert-danger mb-0" role="alert">
                <h5 class="alert-heading mb-2">CSV File Error Rows</h5>
                <div class="small" style="max-height: 240px; overflow-y: auto;">
                    <?php foreach ($errorRecords as $key => $val): ?>
                        <?php
                        $rowNum = (int) $val + 1;
                        $detail = $errorDetails[$key] ?? '';
                        $detailText = is_array($detail)
                            ? implode('; ', array_map(static fn ($item) => (string) $item, $detail))
                            : (string) $detail;
                        ?>
                        <div class="mb-1">
                            <strong>Row #<?= $rowNum ?>:</strong> <?= $e($detailText) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Filter Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h4 class="card-title mb-0">Filter School / Department / Programme</h4>
    </div>
    <div class="card-body">
        <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=restricted">
            <div class="form-row align-items-end">
                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <label for="school" class="font-weight-bold">School</label>
                    <select id="school" onchange="RefreshDepartment(this);" class="form-control" name="school">
                        <option value="">All Schools</option>
                        <?php foreach ($schools as $schoolName): ?>
                            <option value="<?= $e($schoolName) ?>" <?= $schoolName === $ses_school ? 'selected="selected"' : '' ?>>
                                <?= $e($schoolName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-3">
                    <label for="department" class="font-weight-bold">Department</label>
                    <select id="department" onchange="RefreshProgram(this);" class="form-control" name="department">
                        <option value="">All Departments</option>
                        <?php foreach ($departments as $deptName): ?>
                            <option value="<?= $e($deptName) ?>" <?= $deptName === $ses_department ? 'selected="selected"' : '' ?>>
                                <?= $e($deptName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-3">
                    <label for="program" class="font-weight-bold">Programme</label>
                    <select id="program" class="form-control" name="program">
                        <option value="">All Programmes</option>
                        <?php foreach ($programmes as $progName): ?>
                            <option value="<?= $e($progName) ?>" <?= $progName === $ses_program ? 'selected="selected"' : '' ?>>
                                <?= $e($progName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-2 col-md-6 col-12 mb-3">
                    <button type="submit" class="btn btn-outline-primary btn-block" name="clist" id="clist">
                        Start
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Restricted Students Table Card -->
<div class="card border-0 shadow-sm mb-4" id="cl">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h4 class="card-title mb-0 text-primary font-weight-bold">Restricted Students List</h4>
        <button type="button" class="btn btn-outline-secondary btn-sm" data-toggle="modal" data-target="#searchStudent">
            Search Student (Name / Reg#)
        </button>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-sm dataex-html5-selectors mb-0">
                <thead>
                    <tr>
                        <th>Action</th>
                        <th>Student Name</th>
                        <th class="text-center">Reg#</th>
                        <th class="text-center">Reason</th>
                        <th class="text-center">Status</th>
                        <th>Programme</th>
                        <th class="text-center">Department</th>
                        <th class="text-center">Enrolment Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($restrictedRows)): ?>
                        <?php foreach ($restrictedRows as $row): ?>
                            <?php
                            $rsid = (int) ($row->rsid ?? 0);
                            $fullnames = strtoupper((string) ($row->fullnames ?? ''));
                            $matriculationno = (string) ($row->matriculationno ?? '');
                            $reason = (string) ($row->reason ?? '');
                            $status = (string) ($row->status ?? '');
                            $programme = (string) ($row->programme ?? '');
                            $department = (string) ($row->department ?? '');
                            $faculty = (string) ($row->faculty ?? '');
                            $admissiondate = (string) ($row->admissiondate ?? '');
                            $datemodified = (string) ($row->datemodified ?? '');
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 mr-2 text-primary btn-edit-restriction"
                                        data-toggle="modal"
                                        data-target="#viewStudent"
                                        data-rsid="<?= $rsid ?>"
                                        title="Edit Restriction"
                                    >
                                        <i class="feather icon-edit"></i>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 text-danger btn-delete-restriction"
                                        data-toggle="modal"
                                        data-target="#deleteStudent"
                                        data-rsid="<?= $rsid ?>"
                                        data-fullname="<?= $e($fullnames) ?>"
                                        title="Remove Restriction"
                                    >
                                        <i class="feather icon-trash"></i>
                                    </button>
                                </td>
                                <td><?= $e($fullnames) ?></td>
                                <td class="text-center"><?= $e($matriculationno) ?></td>
                                <td class="text-center" title="Modified on <?= $e($datemodified) ?>"><?= $e($reason) ?></td>
                                <td class="text-center"><?= $e($status) ?></td>
                                <td><?= $e($programme) ?></td>
                                <td class="text-center" title="<?= $e($faculty) ?>"><?= $e($department) ?></td>
                                <td class="text-center"><?= $e($admissiondate) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No restricted student records found for this query.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Delete Restriction -->
<div class="modal fade text-left" id="deleteStudent" tabindex="-1" role="dialog" aria-labelledby="deleteStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="deleteStudentLabel">Remove Restriction?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="deleteContent"></div>
            <div class="modal-footer justify-content-start">
                <p class="text-danger small mb-0">
                    This student will now be able to view his/her results.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: View/Edit Restricted Student -->
<div class="modal fade text-left" id="viewStudent" tabindex="-1" role="dialog" aria-labelledby="viewStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="viewStudentLabel">Restricted Student Details</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="viewRestrictedStudent"></div>
        </div>
    </div>
</div>

<!-- Modal: Search Student -->
<div class="modal fade text-left" id="searchStudent" tabindex="-1" role="dialog" aria-labelledby="searchStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="searchStudentLabel">Search Restricted Student</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="dashboard.php?m=restricted#cl" method="post" name="frmSearch">
                <div class="modal-body" id="searchstudentfrm">
                    <div class="form-row align-items-center">
                        <div class="col-md-8 col-12 mb-2 mb-md-0">
                            <input
                                type="text"
                                class="form-control"
                                name="keyword"
                                value="<?= $e($searchKeyword) ?>"
                                placeholder="Enter Student Name or Reg# to Search"
                            />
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
