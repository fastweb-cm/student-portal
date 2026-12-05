<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$credId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? 0);
$matnum = trim((string) ($_SESSION['auth']['matnum'] ?? $_SESSION['auth_matnum'] ?? ''));

if ($credId <= 0 || $matnum === '') {
    if (!headers_sent()) {
        header('Location: ../index.php?emsg=' . urlencode('login required'));
        exit;
    }
    echo '<div class="alert alert-danger">Session expired. Please log in again.</div>';
    return;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/resultsadmin/model/rcs_config.php')) {
        include_once __DIR__ . '/resultsadmin/model/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/../model/rcs_config.php')) {
        include_once __DIR__ . '/../model/rcs_config.php';
    }
}

$fsubject = '';
$fdescription = '';
$fcomplaintid = 0;

$myComplaints = [];

if (isset($link) && $link instanceof mysqli) {
    if (isset($_GET['id']) && is_numeric((string) $_GET['id'])) {
        $viewcomplaintid = (int) $_GET['id'];
        if ($viewcomplaintid > 0) {
            $stmtEdit = $link->prepare(
                'SELECT complaintid, subject, description
                 FROM tbl_studentcomplaints
                 WHERE complaintid = ?
                   AND matnum = ?
                   AND startyear = (SELECT startyear FROM currentacademicyear LIMIT 1)
                   AND semester = (SELECT termid FROM currentacademicyear LIMIT 1)
                 LIMIT 1'
            );
            if ($stmtEdit) {
                $stmtEdit->bind_param('is', $viewcomplaintid, $matnum);
                $stmtEdit->execute();
                $colId = null;
                $colSubj = null;
                $colDesc = null;
                $stmtEdit->bind_result($colId, $colSubj, $colDesc);
                if ($stmtEdit->fetch() === true) {
                    $fcomplaintid = (int) ($colId ?? 0);
                    $fsubject = (string) ($colSubj ?? '');
                    $fdescription = (string) ($colDesc ?? '');
                }
                $stmtEdit->close();
            }
        }
    }

    $stmtList = $link->prepare(
        'SELECT complaintid, subject, description, datetimesubmitted, replydatetime, status, replymessage, adminid
         FROM tbl_studentcomplaints
         WHERE matnum = ?
           AND startyear = (SELECT startyear FROM currentacademicyear LIMIT 1)
           AND semester = (SELECT termid FROM currentacademicyear LIMIT 1)
         ORDER BY datetimesubmitted DESC'
    );
    if ($stmtList) {
        $stmtList->bind_param('s', $matnum);
        $stmtList->execute();
        $cId = null;
        $cSubj = null;
        $cDesc = null;
        $cSubDate = null;
        $cRepDate = null;
        $cStatus = null;
        $cReply = null;
        $cAdmin = null;
        $stmtList->bind_result($cId, $cSubj, $cDesc, $cSubDate, $cRepDate, $cStatus, $cReply, $cAdmin);
        while ($stmtList->fetch() === true) {
            $myComplaints[] = [
                'complaintid' => (int) ($cId ?? 0),
                'subject' => (string) ($cSubj ?? ''),
                'description' => (string) ($cDesc ?? ''),
                'datetimesubmitted' => (string) ($cSubDate ?? ''),
                'replydatetime' => (string) ($cRepDate ?? ''),
                'status' => (string) ($cStatus ?? ''),
                'replymessage' => (string) ($cReply ?? ''),
                'adminid' => $cAdmin,
            ];
        }
        $stmtList->close();
    }
}

$truncateText = static function (string $text, int $limit = 50): string {
    $clean = trim($text);
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($clean, 'UTF-8') > $limit
            ? mb_substr($clean, 0, $limit, 'UTF-8') . '...'
            : $clean;
    }
    return strlen($clean) > $limit ? substr($clean, 0, $limit) . '...' : $clean;
};
?>

<script>
    function deleteComplaint(complaintid) {
        if (confirm("Do you want to delete the complaint?")) {
            window.location.href = "controller/student.deletecomplaint.php?id=" + encodeURIComponent(complaintid);
        }
    }

    function cancelComplaint(complaintid) {
        if (confirm("Do you want to cancel this complaint?")) {
            window.location.href = "controller/student.cancelcomplaint.php?id=" + encodeURIComponent(complaintid);
        }
    }

    function editComplaint(complaintid) {
        window.location.href = "?m=complaint&id=" + encodeURIComponent(complaintid);
    }

    window.populateStudentComplaint = function (complaintid, matnum1) {
        $("#viewComplaintContent").html('<div class="text-center py-3 text-muted">Loading complaint details...</div>');
        $.ajax({
            url: 'controller/ajax.getcomplaintdetails.php',
            data: { id: complaintid, matnum: matnum1 },
            type: 'post',
            success: function (data) {
                $("#viewComplaintContent").html(data);
            },
            error: function () {
                $("#viewComplaintContent").html('<div class="alert alert-danger mb-0">Unable to load complaint details.</div>');
            }
        });
    };

    $(function () {
        $(document).on('click', '.btn-view-complaint', function () {
            window.populateStudentComplaint($(this).data('complaintid'), String($(this).data('matnum') || ''));
        });
    });
</script>

<section id="basic-vertical-layouts">
    <div class="row match-height">
        <!-- Student Complaint Form -->
        <div class="col-lg-5 col-md-6 col-12 mb-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h4 class="card-title mb-0 text-success font-weight-bold">
                        Complaint Form
                    </h4>
                    <a title="Start a New Complaint" href="?m=complaint" class="btn btn-sm btn-outline-success">
                        + New
                    </a>
                </div>

                <div class="card-body">

                    <form class="form form-vertical" action="controller/student.sendcomplaint.php" method="post">
                        <input type="hidden" name="complaintid" value="<?= $fcomplaintid ?>" />

                        <div class="form-group">
                            <label for="subject-vertical" class="font-weight-bold">Subject *</label>
                            <input
                                type="text"
                                id="subject-vertical"
                                class="form-control"
                                name="subject"
                                value="<?= $e($fsubject) ?>"
                                placeholder="Subject of the Complaint"
                                required
                            />
                        </div>

                        <div class="form-group">
                            <label for="complaintdetails" class="font-weight-bold">Complaint Details *</label>
                            <textarea
                                rows="5"
                                id="complaintdetails"
                                class="form-control"
                                name="complaintdetails"
                                placeholder="Describe your complaint clearly..."
                                required
                            ><?= $e($fdescription) ?></textarea>
                        </div>

                        <div class="d-flex flex-wrap align-items-center pt-1">
                            <button type="submit" class="btn btn-success mr-2 mb-1">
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

        <!-- Current Semester Complaints -->
        <div class="col-lg-7 col-md-6 col-12 mb-4">
            <div class="card border-0 shadow-sm h-100" style="background: #f4fbfe;">
                <div class="card-header bg-white border-bottom py-3 d-flex align-items-center justify-content-between">
                    <h4 class="card-title mb-0 font-weight-bold" style="color: brown;">
                        Current Semester Complaints
                    </h4>
                    <span class="badge badge-light border text-muted">
                        <?= number_format(count($myComplaints)) ?> Total
                    </span>
                </div>

                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0" style="font-size: 0.85em;">
                            <thead>
                                <tr>
                                    <th scope="col" class="text-nowrap">Action</th>
                                    <th scope="col" class="text-nowrap">Date Submitted</th>
                                    <th scope="col">Subject</th>
                                    <th scope="col">Description</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($myComplaints)): ?>
                                    <?php foreach ($myComplaints as $rc): ?>
                                        <?php
                                        $cid = $rc['complaintid'];
                                        $status = $rc['status'];
                                        $subDate = substr($rc['datetimesubmitted'], 0, 16);
                                        $shortDesc = $truncateText($rc['description'], 50);
                                        ?>
                                        <tr>
                                            <td class="text-nowrap" style="font-size: 1.15em;">
                                                <button
                                                    type="button"
                                                    class="btn btn-link p-0 mr-1 text-success btn-view-complaint"
                                                    data-toggle="modal"
                                                    data-target="#viewComplaint"
                                                    data-complaintid="<?= $cid ?>"
                                                    data-matnum="<?= $e($matnum) ?>"
                                                    title="View Complaint"
                                                >
                                                    <i class="feather icon-zoom-in"></i>
                                                </button>

                                                <?php if ($status === 'Pending'): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-link p-0 mr-1 text-primary"
                                                        onclick="editComplaint(<?= $cid ?>)"
                                                        title="Edit Complaint"
                                                    >
                                                        <i class="feather icon-edit"></i>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        class="btn btn-link p-0 mr-1 text-danger"
                                                        onclick="deleteComplaint(<?= $cid ?>)"
                                                        title="Delete Complaint"
                                                    >
                                                        <i class="feather icon-trash-2"></i>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if ($status === 'Being Treated'): ?>
                                                    <button
                                                        type="button"
                                                        class="btn btn-link p-0 text-warning"
                                                        onclick="cancelComplaint(<?= $cid ?>)"
                                                        title="Cancel this Complaint (It is my error)"
                                                    >
                                                        <i class="feather icon-x-circle"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap"><?= $e($subDate) ?></td>
                                            <td><?= $e($rc['subject']) ?></td>
                                            <td title="<?= $e($rc['description']) ?>"><?= $e($shortDesc) ?></td>
                                            <td class="text-nowrap"><?= $e($status) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="text-center font-weight-bold text-success py-4">
                                            No complaints submitted for the current semester.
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
</section>

<!-- Modal: View Complaint Details -->
<div class="modal fade text-left" id="viewComplaint" tabindex="-1" role="dialog" aria-labelledby="viewComplaintLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="viewComplaintLabel">View Complaint Details</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="viewComplaintContent"></div>
        </div>
    </div>
</div>
