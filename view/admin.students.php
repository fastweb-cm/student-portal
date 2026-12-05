<?php

declare(strict_types=1);

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$ses_school = (string) ($_SESSION['ses_school'] ?? '');
$ses_department = (string) ($_SESSION['ses_department'] ?? '');
$ses_program = (string) ($_SESSION['ses_program'] ?? '');

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/model/rcs_config.php')) {
        include_once __DIR__ . '/model/rcs_config.php';
    }
}

$searchKeyword = isset($_POST['keyword']) ? trim((string) $_POST['keyword']) : '';

$schools = [];
$departments = [];
$programmes = [];
$studentRows = [];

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
        $query2 = "SELECT studentid, matriculationno, fullnames, gender, admissiondate, programme, department, faculty
                   FROM tbl_uploadstudents
                   WHERE (fullnames LIKE '%{$safeKw}%' OR matriculationno LIKE '%{$safeKw}%')
                   ORDER BY programme ASC, fullnames ASC";
    } else {
        $appendschool = $ses_school !== ''
            ? " AND faculty LIKE '%" . $link->real_escape_string($ses_school) . "%'"
            : '';
        $appenddepartment = $ses_department !== ''
            ? " AND department LIKE '%" . $link->real_escape_string($ses_department) . "%'"
            : '';
        $appendprogram = $ses_program !== ''
            ? " AND programme LIKE '%" . $link->real_escape_string($ses_program) . "%'"
            : '';

        $query2 = "SELECT studentid, matriculationno, fullnames, gender, admissiondate, programme, department, faculty
                   FROM tbl_uploadstudents
                   WHERE 1 {$appendschool} {$appenddepartment} {$appendprogram}
                   ORDER BY programme ASC, fullnames ASC";
    }

    $result = @$link->query($query2);
    if ($result instanceof mysqli_result) {
        while ($obj = $result->fetch_object()) {
            $studentRows[] = $obj;
        }
        $result->free();
    }
}

$formatDate = static function (?string $raw): string {
    $val = trim((string) ($raw ?? ''));
    if ($val === '' || $val === '0000-00-00' || $val === '0000-00-00 00:00:00') {
        return '—';
    }
    return $val;
};
?>

<style>
    @media (max-width: 575.98px) {
        .dt-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            width: 100%;
        }
        .dt-buttons .btn {
            margin-right: 0 !important;
            margin-bottom: 0.25rem;
        }
    }
</style>

<script>
    function viewStudent(studentid) {
        $("#viewStudentContent").html('<div class="text-center py-3 text-muted">Loading credentials...</div>');
        $.ajax({
            url: 'controller/ajax.getstudentcredential.php',
            data: { id: studentid },
            type: 'post',
            success: function (data) {
                $("#viewStudentContent").html(data);
            }
        });
    }

    function deleteStudent(studentid, fullname) {
        var $container = $('#deleteContent').empty();
        var $msg = $('<p class="mb-3"></p>').text('Are you sure you want to delete the student record: ');
        $msg.append($('<strong></strong>').text(fullname));

        var $link = $('<a></a>')
            .addClass('btn btn-danger')
            .attr('href', 'controller/admin.deletestudent.php?id=' + encodeURIComponent(studentid))
            .text('Confirm Delete');

        $container.append($msg, $link);
    }

    window.resetPassword = function (credentialid1, email1, fullnames1) {
        $("#resultmsg").html('');
        var cid = prompt("Reset student password to ", '123456');
        if (cid === null) return;
        $('#resetprogress').html('<div class="spinner-border spinner-border-sm" role="status"><span class="sr-only">Loading...</span></div> Please wait...');
        $.ajax({
            url: 'controller/ajax.resetstudentcredential.php',
            data: {
                credentialid: credentialid1,
                password: cid,
                email: email1,
                fullnames: fullnames1
            },
            type: 'post',
            success: function (data) {
                $("#resultmsg").html(data);
                $('#resetprogress').html('');
            },
            error: function () {
                $("#resultmsg").html('<span class="text-danger">Request failed. Please try again.</span>');
                $('#resetprogress').html('');
            }
        });
    };

    window.resendActivationEmail = function (credentialid1, email1, fullnames1) {
        $("#resultmsg").html('');
        $('#activationprogress').html('<div class="spinner-border spinner-border-sm" role="status">&nbsp;<span class="sr-only">Loading...</span></div> Please Wait...');
        $.ajax({
            url: 'controller/ajax.resentactivationemail.php',
            data: {
                credentialid: credentialid1,
                email: email1,
                fullnames: fullnames1
            },
            type: 'post',
            success: function (data) {
                $("#resultmsg").html(data);
                $('#activationprogress').html('');
            },
            error: function () {
                $("#resultmsg").html('<span class="text-danger">Request failed. Please try again.</span>');
                $('#activationprogress').html('');
            }
        });
    };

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
        $(document).on('click', '.btn-view-credential', function () {
            viewStudent($(this).data('studentid'));
        });

        $(document).on('click', '.btn-delete-student', function () {
            deleteStudent($(this).data('studentid'), String($(this).data('fullname') || ''));
        });

        $(document).on('click', '.btn-reset-password', function () {
            window.resetPassword(
                $(this).data('credentialid'),
                String($(this).data('email') || ''),
                String($(this).data('fullnames') || '')
            );
        });

        $(document).on('click', '.btn-resend-activation', function () {
            window.resendActivationEmail(
                $(this).data('credentialid'),
                String($(this).data('email') || ''),
                String($(this).data('fullnames') || '')
            );
        });
    });
</script>

<!-- Filter Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h4 class="card-title mb-0">Filter School / Department / Programme</h4>
    </div>
    <div class="card-body">

        <form id="form1" name="form1" method="post" action="controller/action_newstudents.php">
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

<!-- Class List Card -->
<div class="card border-0 shadow-sm mb-4" id="cl">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-0 text-primary font-weight-bold">
                Class List <span class="text-muted small font-weight-normal">(<?= number_format(count($studentRows)) ?> shown)</span>
            </h4>
        </div>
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
                        <th class="text-center">Sn</th>
                        <th>Student Name</th>
                        <th class="text-center">Reg#</th>
                        <th class="text-center">Gender</th>
                        <th>Programme</th>
                        <th class="text-center">Department</th>
                        <th class="text-center">Enrolment Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($studentRows)): ?>
                        <?php foreach ($studentRows as $idx => $rows): ?>
                            <?php
                            $sn = $idx + 1;
                            $studentid = (int) ($rows->studentid ?? 0);
                            $matriculationno = trim((string) ($rows->matriculationno ?? ''));
                            $fullnames = strtoupper(trim((string) ($rows->fullnames ?? '')));
                            $gender = trim((string) ($rows->gender ?? ''));
                            $admissiondate = $formatDate($rows->admissiondate ?? '');
                            $department = trim(strip_tags((string) ($rows->department ?? '')));
                            $faculty = trim(strip_tags((string) ($rows->faculty ?? '')));
                            $programme = trim(strip_tags((string) ($rows->programme ?? '')));
                            ?>
                            <tr>
                                <td class="text-nowrap">
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 mr-2 text-success btn-view-credential"
                                        data-toggle="modal"
                                        data-target="#viewStudent"
                                        data-studentid="<?= $studentid ?>"
                                        title="View and modify credentials"
                                    >
                                        <i class="feather icon-lock"></i>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-link p-0 text-danger btn-delete-student"
                                        data-toggle="modal"
                                        data-target="#deleteStudent"
                                        data-studentid="<?= $studentid ?>"
                                        data-fullname="<?= $e($fullnames) ?>"
                                        title="Delete student"
                                    >
                                        <i class="feather icon-trash"></i>
                                    </button>
                                </td>
                                <td class="text-center"><?= $sn ?></td>
                                <td><?= $e($fullnames !== '' ? $fullnames : '—') ?></td>
                                <td class="text-center"><?= $e($matriculationno !== '' ? $matriculationno : '—') ?></td>
                                <td class="text-center"><?= $e($gender !== '' ? $gender : '—') ?></td>
                                <td><?= $e($programme !== '' ? $programme : '—') ?></td>
                                <td class="text-center" title="<?= $e($faculty) ?>"><?= $e($department !== '' ? $department : '—') ?></td>
                                <td class="text-center"><?= $e($admissiondate) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">
                                No student records found for this query.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Delete Student -->
<div class="modal fade text-left" id="deleteStudent" tabindex="-1" role="dialog" aria-labelledby="deleteStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="deleteStudentLabel">Delete Student Record?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="deleteContent"></div>
            <div class="modal-footer justify-content-start">
                <p class="text-danger small mb-0">
                    This record will be deleted permanently. It may not delete if it has associated records!
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Modal: View/Modify Student Credential -->
<div class="modal fade text-left" id="viewStudent" tabindex="-1" role="dialog" aria-labelledby="viewStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="viewStudentLabel">Modify Student Credential</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="viewStudentContent"></div>
        </div>
    </div>
</div>

<!-- Modal: Search Student -->
<div class="modal fade text-left" id="searchStudent" tabindex="-1" role="dialog" aria-labelledby="searchStudentLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="searchStudentLabel">Search Student</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="dashboard.php?m=students#cl" method="post" name="frmSearch">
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
