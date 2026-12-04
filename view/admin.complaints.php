<?php

declare(strict_types=1);

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    include_once __DIR__ . '/../config/rcs_config.php';
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$fsubject = '';
$fdescription = '';
$fcomplaintid = 0;
$fstatus = '';
$freplymessage = '';
$fdatetimesubmitted = '';
$freplydatetime = '';
$matnum = '';
$fullnames = '';

if (isset($_GET['id']) && is_numeric((string) $_GET['id'])) {
    $viewcomplaintid = (int) $_GET['id'];
    if ($viewcomplaintid > 0 && isset($link) && $link instanceof mysqli) {
        $sqlcomplaints = "SELECT *
                          FROM tbl_studentcomplaints
                          WHERE complaintid = {$viewcomplaintid}
                            AND startyear = (SELECT startyear FROM currentacademicyear LIMIT 1)
                            AND semester = (SELECT termid FROM currentacademicyear LIMIT 1)
                          LIMIT 1";
        $resultcom = @$link->query($sqlcomplaints);
        if ($resultcom instanceof mysqli_result) {
            $rcom = $resultcom->fetch_object();
            $resultcom->free();

            if ($rcom) {
                $fsubject = (string) ($rcom->subject ?? '');
                $fdescription = (string) ($rcom->description ?? '');
                $fcomplaintid = (int) ($rcom->complaintid ?? 0);
                $fstatus = (string) ($rcom->status ?? '');
                $freplymessage = (string) ($rcom->replymessage ?? '');
                $fdatetimesubmitted = (string) ($rcom->datetimesubmitted ?? '');
                $freplydatetime = (string) ($rcom->replydatetime ?? '');
                if ($freplydatetime === '0000-00-00 00:00:00') {
                    $freplydatetime = '';
                }
                $matnum = trim((string) ($rcom->matnum ?? ''));

                if ($matnum !== '') {
                    $safeMat = $link->real_escape_string($matnum);
                    $resultstud = @$link->query("SELECT fullnames FROM tbl_uploadstudents WHERE matriculationno = '{$safeMat}' LIMIT 1");
                    if ($resultstud instanceof mysqli_result) {
                        $r = $resultstud->fetch_object();
                        $resultstud->free();
                        if ($r) {
                            $fullnames = (string) ($r->fullnames ?? '');
                        }
                    }
                }
            }
        }
    }
}

$flashErr = isset($_GET['emsg']) ? trim((string) $_GET['emsg']) : '';
$flashMsg = isset($_GET['msg']) ? trim((string) $_GET['msg']) : '';

$complaintsList = [];
if (isset($link) && $link instanceof mysqli) {
    $sqlmycomplaints = 'SELECT c.*, s.fullnames
                        FROM tbl_studentcomplaints c
                        LEFT JOIN tbl_uploadstudents s ON s.matriculationno = c.matnum
                        WHERE c.startyear = (SELECT startyear FROM currentacademicyear LIMIT 1)
                          AND c.semester = (SELECT termid FROM currentacademicyear LIMIT 1)
                        ORDER BY c.datetimesubmitted DESC';
    $resultcomp = @$link->query($sqlmycomplaints);
    if ($resultcomp instanceof mysqli_result) {
        while ($rc = $resultcomp->fetch_object()) {
            $complaintsList[] = $rc;
        }
        $resultcomp->free();
    }
}

$statusOptions = ['Being Treated', 'Treated', 'Closed'];
?>

<script>
    function editComplaint(complaintid) {
        window.location.href = "dashboard.php?m=complaints&id=" + encodeURIComponent(complaintid);
    }
</script>

<div class="row">
    <!-- Complaint Response Form -->
    <div class="col-lg-4 col-md-5 col-12 mb-4">
        <div class="card border-0 shadow-sm h-100" style="background: #fcfaf0;">
            <div class="card-header bg-transparent border-bottom py-3">
                <h4 class="card-title mb-0 text-success font-weight-bold">
                    Complaint Form
                    <?php if ($fullnames !== '' || $matnum !== ''): ?>
                        <span class="d-block small text-dark font-weight-normal mt-1">
                            For <strong><?= $e($fullnames) ?></strong>
                            <?php if ($matnum !== ''): ?>
                                (<?= $e($matnum) ?>)
                            <?php endif; ?>
                        </span>
                    <?php endif; ?>
                </h4>
            </div>

            <div class="card-body">
                <?php if ($flashErr !== ''): ?>
                    <div class="alert alert-danger mb-3" role="alert">
                        <strong><?= $e($flashErr) ?></strong>
                    </div>
                <?php elseif ($flashMsg !== ''): ?>
                    <div class="alert alert-success mb-3" role="alert">
                        <strong><?= $e($flashMsg) ?></strong>
                    </div>
                <?php endif; ?>

                <form class="form form-vertical" action="controller/admin.updatecomplaint.php" method="post">
                    <input type="hidden" name="complaintid" value="<?= $fcomplaintid ?>">

                    <div class="form-group">
                        <label for="subject-field" class="font-weight-bold">Subject *</label>
                        <input
                            disabled
                            type="text"
                            id="subject-field"
                            class="form-control"
                            name="subject"
                            value="<?= $e($fsubject) ?>"
                            placeholder="Select a complaint to view subject"
                        >
                    </div>

                    <div class="form-group">
                        <label for="complaintdetails" class="font-weight-bold">Complaint Details *</label>
                        <textarea
                            disabled
                            rows="3"
                            id="complaintdetails"
                            class="form-control"
                            name="complaintdetails"
                            placeholder="Complaint details will appear here"
                        ><?= $e($fdescription) ?></textarea>
                        <?php if ($fdatetimesubmitted !== ''): ?>
                            <small class="text-muted font-weight-bold d-block text-right mt-1">
                                Submitted: <?= $e(substr($fdatetimesubmitted, 0, 16)) ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="replymessage" class="font-weight-bold">Reply to Complaint</label>
                        <textarea
                            rows="3"
                            id="replymessage"
                            class="form-control"
                            name="replymessage"
                            placeholder="Write response or resolution notes..."
                        ><?= $e($freplymessage) ?></textarea>
                        <?php if ($freplydatetime !== ''): ?>
                            <small class="text-muted font-weight-bold d-block text-right mt-1">
                                Replied: <?= $e(substr($freplydatetime, 0, 16)) ?>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="status" class="font-weight-bold d-block">
                            <?php if ($fstatus !== ''): ?>
                                Change Status <span class="text-muted font-weight-normal">(Current: <strong><?= $e($fstatus) ?></strong>)</span> to:
                            <?php else: ?>
                                Complaint Status
                            <?php endif; ?>
                        </label>
                        <select id="status" class="form-control" name="status" required>
                            <?php foreach ($statusOptions as $opt): ?>
                                <option value="<?= $e($opt) ?>" <?= $fstatus === $opt ? 'selected="selected"' : '' ?>>
                                    <?= $e($opt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="d-flex flex-wrap align-items-center pt-1">
                        <button type="submit" class="btn btn-success mr-2 mb-1" <?= $fcomplaintid <= 0 ? 'disabled' : '' ?>>
                            <?= $fcomplaintid > 0 ? 'Update' : 'Submit' ?>
                        </button>
                        <button type="reset" class="btn btn-outline-warning mb-1">
                            Reset
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Current Semester Complaints Table -->
    <div class="col-lg-8 col-md-7 col-12 mb-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between">
                <h4 class="card-title mb-0 font-weight-bold" style="color: brown;">
                    Current Semester Complaints
                </h4>
                <span class="badge badge-light border text-muted">
                    <?= number_format(count($complaintsList)) ?> Total
                </span>
            </div>

            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-sm mb-0 dataex-html5-selectors" style="font-size: 0.85em;">
                        <thead>
                            <tr>
                                <th scope="col" class="text-center">Action</th>
                                <th scope="col">Date Submitted</th>
                                <th scope="col">Subject</th>
                                <th scope="col">Student Name</th>
                                <th scope="col">Matricule</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($complaintsList)): ?>
                                <?php foreach ($complaintsList as $rc): ?>
                                    <?php
                                    $cid = (int) ($rc->complaintid ?? 0);
                                    $subj = (string) ($rc->subject ?? '');
                                    $desc = (string) ($rc->description ?? '');
                                    $subDate = substr((string) ($rc->datetimesubmitted ?? ''), 0, 16);
                                    $stat = (string) ($rc->status ?? '');
                                    $mnum = (string) ($rc->matnum ?? '');
                                    $sname = strtoupper((string) ($rc->fullnames ?? ''));
                                    ?>
                                    <tr>
                                        <td class="text-center text-nowrap">
                                            <button
                                                type="button"
                                                class="btn btn-link p-0 text-primary"
                                                onclick="editComplaint(<?= $cid ?>)"
                                                title="Treat / Update Complaint Status"
                                            >
                                                <i class="feather icon-arrow-left" style="font-size: 1.15em;"></i>
                                            </button>
                                        </td>
                                        <td class="text-nowrap"><?= $e($subDate) ?></td>
                                        <td title="<?= $e($desc) ?>"><?= $e($subj) ?></td>
                                        <td><?= $e($sname !== '' ? $sname : '—') ?></td>
                                        <td class="text-nowrap"><?= $e($mnum) ?></td>
                                        <td class="text-nowrap"><?= $e($stat) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center font-weight-bold text-success py-4">
                                        No complaints found for the current semester.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
