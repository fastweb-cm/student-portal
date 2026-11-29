<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

include('resultsadmin/model/rcs_config.php');
if (isset($_GET['id'])) {
    //get details for this complaintid for editing
    $viewcomplaintid = $_GET['id'];
    $sqlcomplaints = "select * from tbl_studentcomplaints where complaintid=$viewcomplaintid   AND (startyear=(select startyear from currentacademicyear)) AND (semester=(select termid from currentacademicyear)) ";

    $resultcom = mysqli_query($link, $sqlcomplaints);
    $rcom = mysqli_fetch_object($resultcom);

    $fsubject = $rcom->subject;
    $fdescription = $rcom->description;
    $fcomplaintid = (int)$rcom->complaintid;
    $fstatus = $rcom->status;
    $freplymessage = $rcom->replymessage;
    $fdatetimesubmitted = $rcom->datetimesubmitted;
    $freplydatetime = $rcom->replydatetime;
    if ($freplydatetime == '0000-00-00 00:00:00') {
        $freplydatetime = '';
    }
    $matnum = $rcom->matnum;
    $sqlstudent = "select fullnames from tbl_uploadstudents where matriculationno like '$matnum'";
    $resultstud = mysqli_query($link, $sqlstudent);
    $r = mysqli_fetch_object($resultstud);
    $fullnames = $r->fullnames;
}
?>
<script>
    function editComplaint(complaintid) {

        window.location.href = "admin.home.php?m=complaints&id=" + complaintid;

    }
</script>
<section id="basic-vertical-layouts">
    <div class="row match-height">
        <div class="col-md-4 col-12">
            <div class="card" style="background:rgb(247, 242, 214);">
                <div class="card-header">
                    <h4 class="card-title" style="color:green;">Complaint Form <?php if (!empty($fullnames . $matnum)) {
                        echo 'for <b>' . $fullnames . '(' . $matnum . ')</b>';
                    } ?></h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <?php
                        if (isset($_GET['emsg'])) {
                            echo '<div class="alert alert-danger mb-2" role="alert">
                        <strong>' . @$_GET['emsg'] . '</strong>
                        </div>';
                        } elseif (isset($_GET['msg'])) {
                            echo '<div class="alert alert-success mb-2" role="alert">
                        <strong>' . @$_GET['msg'] . '</strong> 
                        </div>';
                        }
?>
                        <form class="form form-vertical" action="controller/admin.updatecomplaint.php" method="post">
                            <div class="form-body">
                                <div class="row">
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="first-name-vertical">Subject*</label>
                                            <input disabled type="text" id="first-name-vertical" class="form-control" name="subject" value="<?= @$fsubject ?>" placeholder="Subject of the Complaint" required>
                                            <input type="hidden" name="complaintid" value="<?= @$fcomplaintid ?>" />
                                        </div>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="email-id-vertical">Complaint Details*</label>
                                            <textarea disabled rows="3" id="complaintdetails" class="form-control" name="complaintdetails" placeholder="Complaint Details" required><?= @$fdescription ?></textarea>
                                            <span style="font-weight:bold; font-size:0.8em; color:black; float:right;"><?= substr($fdatetimesubmitted, 0, 16) ?></span>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="email-id-vertical">Reply to Complaint</label>
                                            <textarea rows="3" id="replymessage" class="form-control" name="replymessage" placeholder="Complaint Reply"><?= @$freplymessage ?></textarea>
                                            <span style="font-weight:bold; font-size:0.8em; color:black; float:right;"><?= substr($freplydatetime, 0, 16) ?></span>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <div class="form-group">
                                            <label for="email-id-vertical">Change Status from <b><?= $fstatus ?></b> TO :</label>
                                            <select id="status" class="form-control" name="status" required>
                                                <option>Being Treated</option>
                                                <option>Treated</option>
                                                <option>Closed</option>
                                            </select>
                                            <!-- <span style="font-weight:bold; font-size:0.8em; color:black; float:right;">Current status: <?= $fstatus ?></span> -->
                                        </div>
                                    </div>


                                    <div class="col-12">
                                        <button type="submit" class="btn btn-success mr-1 mb-1"><?php if (empty($fcomplaintid)) {
                                            echo 'Submit';
                                        } else {
                                            echo 'Update';
                                        } ?></button>
                                        <button type="reset" class="btn btn-outline-warning mr-1 mb-1">Reset</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8 col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title" style="color:brown;">Current Semester Complaints</h4>
                </div>
                <div class="card-content">
                    <div class="card-body">
                        <div class="table-responsive">

                            <table class="table table-striped mb-0  dataex-html5-selectors" style="font-size:0.8em;">
                                <thead>
                                    <tr>
                                        <th scope="col">&nbsp;</th>
                                        <th scope="col">Date Submitted</th>
                                        <th scope="col">Subject</th>
                                        <th scope="col">Student Name</th>
                                        <th scope="col">Matricule</th>
                                        <th scope="col">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $sqlmycomplaints = 'select * from tbl_studentcomplaints where (startyear=(select startyear from currentacademicyear)) AND (semester=(select termid from currentacademicyear)) order by datetimesubmitted desc';
//echo $sqlmycomplaints;
$resultcomp = mysqli_query($link, $sqlmycomplaints);
if (mysqli_num_rows($resultcomp) > 0) {
    while ($rc = mysqli_fetch_object($resultcomp)) {
        $complaintid = $rc->complaintid;
        $subject = $rc->subject;
        $description = $rc->description;
        $datetimesubmitted = substr($rc->datetimesubmitted, 0, 16);
        $replydatetime = substr($rc->replydatetime, 0, 16);
        $status = $rc->status;
        $replymsg = $rc->replymessage;
        $adminid = $rc->adminid;
        $matnum = $rc->matnum;


        $sqlstudent = "select fullnames from tbl_uploadstudents where matriculationno like '$matnum'";
        $resultstud = mysqli_query($link, $sqlstudent);
        $r = mysqli_fetch_object($resultstud);
        $fullnames = $r->fullnames;

        $edit = '<i onclick="editComplaint(' . $complaintid . ')" title="Treat/Update Complaint Status" style="color:blue;" class="feather icon-arrow-left"></i>&nbsp;';
        /*$del = '<i onclick="deleteComplaint(' . $complaintid . ');" title="Delete Complaint" style="color:red;" class="feather icon-trash-2"></i>&nbsp;';
        $view = '<i title="View Complaint" style="color:green;" class="feather icon-zoom-in"  data-toggle="modal" data-target="#viewComplaint" onclick="populateStudentComplaint(' . $complaintid . ',\'' . $matnum . '\');"></i>&nbsp;';
        $cancel = '<i onclick="cancelComplaint(' . $complaintid . '); " title="Cancel this Complaint. It is my error." style="color:brown;" class="feather icon-x-circle"></i>&nbsp;';
        */

        // if ($status != 'Pending') {
        //     $del = '';
        //     $edit = '';
        // }

        // if ($status != 'Being Treated') {
        //     $cancel = '';
        // }


        echo ' <tr>
                                        <th scope="col" style="font-size:1.2em;">' . $edit . '</th>
                                        <td>' . $datetimesubmitted . '</td>
                                        <td title=" ' . $description . '">' . $subject . '</td>
                                        <td>' . $fullnames . '</td>
                                        <td>' . $matnum . '</td>
                                        <td>' . $status . '</td>
                                    </tr>';
    }
} else {
    echo '<tr><td colspan="5" style="font-weight:bold; color:green;">**** No Complaint ****</td></tr>';
}
?>

                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
