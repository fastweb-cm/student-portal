<script>
    function updateStudentRestriction(id) {
        $.ajax({
            url: 'controller/ajax.getrestrictedstudent.php',
            data: {
                rsid: id
            },
            type: 'post',
            success: function(data) {

                $("#viewRestrictedStudent").html(data);
            }
        });

    }

    function deleteStudentRestriction(rsid, fullname) {
        var content = '<h4>Are you sure you want to remove this student : <b>' + fullname + '</b> from the restriction list to view results?</h4><p><a href="controller/admin.deleterestrictstudent.php?id=' + rsid + '"><button class="btn btn-danger">Confirm Delete</button></a></p>';
        $('#deleteContent').html(content);
    }


    function deleteGuardian(guardianid, gfullname) {
        var content = '<h4>Are you sure you want to delete the guardian record: <b>' + gfullname + '</b>?</h4><p><a href="controller/admin.deleteguardian.php?id=' + guardianid + '"><button class="btn btn-danger">Confirm Delete</button></a></p>';
        $('#deleteContent').html(content);
    }

    function RefreshDepartment(schoolcode) {
        var schoolcode = schoolcode.value;

        $.ajax({
            url: 'controller/ajax.populatedepartment.php',
            data: {
                code: schoolcode
            },
            type: 'post',
            success: function(data) {

                $("#department").html(data);
                $("#program").html('<option value="">All Programmes</option>');
            }
        });
    }

    function RefreshProgram(department) {
        var department1 = department.value;

        $.ajax({
            url: 'controller/ajax.populateprogram.php',
            data: {
                code: department1
            },
            type: 'post',
            success: function(data) {

                $("#program").html(data);
            }
        });
    }
</script>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
//inspect session

$ses_school = @$_SESSION['ses_school'];
$ses_department = @$_SESSION['ses_department'];
$ses_program = @$_SESSION['ses_program'];

if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

include('model/rcs_config.php');

?>


<?php
$sqlstudentrestrictcount = 'select count(*) as tot from tbl_restrictedstudents where matnum is not NULL';
$resultsc = mysqli_query($link, $sqlstudentrestrictcount);
$rsc = mysqli_fetch_object($resultsc);
$studentcount = (int)$rsc->tot;
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 style="color:brown;" class="card-title">Restricted Students from viewing Results [Currently: <b><?= @$studentcount ?></b> students]</h4>
                </div>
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
                    <div class="accordion" id="accordionExample">
                        <div class="collapse-margin">
                            <div class="card-header" id="dsr" data-toggle="" role="button" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                <span class="lead collapse-title" style="color:blue; font-weight:bold;">
                                    Use .CSV file ONLY
                                </span>
                            </div>
                            <div id="collapseThree" class="" aria-labelledby="headingThree" data-parent="#accordionExample">
                                <div class="card-body">
                                    You can download a template from here, and use to fill and upload your student restriction data. [<a href="assets/samples/sample_restrictedstudents.csv">Download Template</a>]
                                    <section id="frmRestrictedStudents">
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <form class="form" method="post" enctype="multipart/form-data" action="controller/admin.uploadrestrictedstudentscsv.php">
                                                                <div class="form-body">
                                                                    <div class="row">
                                                                        <div class="col-md-6 col-6">
                                                                            <div class="form-label-group">
                                                                                <fieldset class="form-group">
                                                                                    <label for="basicInputFile"><b>Restricted Students' .csv File (One file at a time)</a></b></label>
                                                                                    <div class="custom-file">
                                                                                        <input required type="file" class="custom-file-input" id="restrictedstudentscsv" name="restrictedstudentscsv">
                                                                                        <label class="custom-file-label" for="restrictedstudentscsv">Choose file</label>
                                                                                        <p>
                                                                                            Warning! For existing records, they will be updated.
                                                                                        </p>
                                                                                    </div>

                                                                                </fieldset>
                                                                            </div>

                                                                        </div>
                                                                        <div class="col-md-6 mt-3 col-12">
                                                                            <input type="checkbox" name="skipexisting" value="1" /><label>Skip Existing Records</label>
                                                                        </div>

                                                                    </div>

                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <input type="submit" class="btn btn-success" name="btnUploadRestrictedStudents" value="Upload Now" />
                                                                    </div>

                                                                </div>

                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                    <section>
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <?php
                                        if (!empty($_SESSION['errorrecord'])) {
                                            echo '<div class="row" style="color:red;">
                                             <h3>CSV File Error Rows</h3>
                                                <div class="col-md-12 col-12" style="border:1px solid red;">';

                                            foreach ($_SESSION['errorrecord'] as $key => $val) {
                                                $val = $val + 1; //+1 because of title row
                                                echo '<p><b style="color:blue;">Row#' . $val . '</b>: ';
                                                print_r($_SESSION['error'][$key]);
                                                echo '</p>';
                                            }
                                            echo '</div>

                                                 </div>';
                                        }

?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>

                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">Filter School/Department/Programme</h4>
                </div>
                <div class="card-body">

                    <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=restricted">

                        <div class="row">
                            <div class="col-md-4 col-10">
                                <select onchange="RefreshDepartment(this);" class="form-control" name="school">
                                    <option value="">All Schools</option>
                                    <?php
                                    $sqlschool = 'select distinct(faculty) as schoolname from tbl_uploadstudents where 1';
$resultsc = mysqli_query($link, $sqlschool);
while ($rsc = mysqli_fetch_object($resultsc)) {
    $schoolcode = $rsc->schoolname;
    if ($schoolcode == $ses_school) {
        $selected = ' selected="selected" ';
    } else {
        $selected = '';
    }
    $schooldesc = $rsc->schoolname;
    echo '<option ' . $selected . '  value="' . $schoolcode . '">' . $schooldesc . '</option>';
}
?>

                                </select>
                                <label><b>School</b></label>

                            </div>
                            <div class="col-md-2 col-6">
                                <select onchange="RefreshProgram(this);" class="form-control" name="department" id="department">
                                    <option value="0">All Departments</option>
                                    <?php //add more items from database

if (!empty($_SESSION['ses_school'])) {
    $appendschool = " AND faculty='$ses_school'";
} else {
    $appendschool = '';
}
$quer = "select distinct(department) as department from tbl_uploadstudents where 1 $appendschool order by department";

$rsrcResult = mysqli_query($link, $quer);



while ($arrayRow = mysqli_fetch_assoc($rsrcResult)) {

    $strA = $arrayRow['department'];

    $strB = $arrayRow['department'];
    if ($strA == $ses_department) {
        echo "<option value=\"$strA\" selected=\"selected\">$strB</option>\n";
    } else {
        echo "<option value=\"$strA\">$strB</option>\n";
    }
}

?>
                                </select>
                                <label><b>Department</b></label>
                            </div>

                            <div class="col-md-2 col-6">
                                <select class="form-control" name="program" id="program">
                                    <option value="">All Programmes</option>
                                    <?php
if (!empty($_SESSION['ses_department'])) {
    $appenddepartment = " AND department='$ses_department'";
} else {
    $appenddepartment = '';
}
$sqlstatus = "select distinct(programme) as programme from tbl_uploadstudents where 1 $appenddepartment";
$resultstatus = mysqli_query($link, $sqlstatus);
while ($rst = mysqli_fetch_object($resultstatus)) {

    $programme = $rst->programme;
    if ($programme == $ses_program) {
        $programmeselect = 'selected="selected" ';
    } else {
        $programmeselect = '';
    }

    echo '<option ' . $programmeselect . ' value="' . $programme . '">' . $programme . '</option>';
}
?>

                                </select>
                                <label><b>Programme</b></label>
                            </div>

                            <div class="col-md-3 col-12">

                                <button type="submit" class="btn btn-outline-primary round mr-1 mb-1 waves-effect waves-light" name="clist" id="clist">Start</button>
                            </div>


                        </div>
                    </form>


                </div>
            </div>
        </div>
    </div>
</section>

<section id="column-selectors">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 id="cl" class="card-title" style="color:blue; font-weight:bold;">Class List (<span style="color:brown; font-size:0.8em;" data-toggle="modal" data-target="#searchStudent">Click for more Students Search</span>)</h4>
                </div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">
                            <table class="table table-striped dataex-html5-selectors">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Student Name</th>
                                        <th>Reg#</th>
                                        <th>Reason</th>
                                        <th>Status</th>
                                        <th>Programme</th>
                                        <th>Department</th>
                                        <th>Enrolment date</th>
                                    </tr>
                                </thead>
                                <tbody>

                                    <?php
if (!empty($ses_school)) {
    $appendschool = " AND a.faculty like '%$ses_school%'";
}
if (!empty($ses_department)) {
    $appenddepartment = " AND a.department like '%$ses_department%'";
}
if (!empty($ses_program)) {
    $appendprogram = " AND a.programme like '%$ses_program%'";
}

if (!empty($_POST['keyword'])) {
    //construct a search query rather
    //split into two names using space
    $keyw = $_POST['keyword'];
    $keywords = explode(' ', $_POST['keyword'], 2);
    $key1 = $keywords[0];
    if (!empty($keywords[2])) {
        $key2 = $keywords[2];
    } else {
        $key2 = '';
    }

    $query2 = "SELECT a.*,b.rsid,b.reason, b.status, b.datemodified FROM `tbl_uploadstudents` a, tbl_restrictedstudents b WHERE (a.matriculationno=b.matnum) AND (a.fullnames like '%$keyw%' or a.matriculationno like '%$keyw%') AND (a.matriculationno in (select matnum from tbl_restrictedstudents) )";
} else {
    $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty, a.password, b.rsid, b.reason, b.status, b.datemodified from tbl_uploadstudents a, tbl_restrictedstudents b where a.matriculationno=b.matnum AND a.matriculationno in (select matnum from tbl_restrictedstudents)  $appendschool $appenddepartment $appendprogram order by a.programme asc";
}
// echo $query2;
$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {
    for ($i = 0; $i < $numrows; $i++) {
        $rows = mysqli_fetch_object($result);
        $sn = $i + 1;
        $studentid = $rows->studentid;
        $matriculationno = $rows->matriculationno;
        $fullnames = strtoupper($rows->fullnames);
        $gender = $rows->gender;
        $admissiondate = $rows->admissiondate;
        $department = $rows->department;
        $faculty = $rows->faculty;
        $password = $rows->password;
        $reason = $rows->reason;
        $status = $rows->status;
        $rsid = $rows->rsid;
        $programme = $rows->programme;
        $datemodified = $rows->datemodified;



        //<td> <i style="color:green;" class="feather icon-eye" data-toggle="modal" data-target="#viewStudent" onclick="populateStudentDetails('.$studentid.');" ></i> | <a href="?m=students&id='.$studentid.'"><i style="color:blue;" class="feather icon-edit"></i></a> |  <i style="color:red;" class="feather icon-trash" data-toggle="modal" data-target="#deleteStudent" onclick="deleteStudent('.$studentid.',\''.$fullname.'\');" ></i>|'.$addclone.'</td>
        echo ' <tr>
                                                        <td><i style="color:blue;" class="feather icon-edit" data-toggle="modal" data-target="#viewStudent" onclick="updateStudentRestriction(' . $rsid . ');" ></i> | <i style="color:red;" class="feather icon-trash" data-toggle="modal" data-target="#deleteStudent" onclick="deleteStudentRestriction(' . $rsid . ',\'' . $fullnames . '\');" ></i></td>
                                                       
                                                        <td>' . $fullnames . '</td>
                                                        <td><center>' . $matriculationno . '</center></td>
                                                        <td title="Modified on ' . $datemodified . '"><center>' . $reason . '</center></td>
                                                        <td><center>' . $status . '</center></td>
                                                        <td>' . $programme . '</td>
                                                        <td title="' . $faculty . '" ><center>' . $department . '</center></td>
                                                        <td><center>' . $admissiondate . '</center></td>

                                                      </tr>';
    }
} else {
    echo '<tr>

                                                        <td colspan="8">****** LIST IS EMPTY For this Query *****</td>
                                                      
                                                      </tr>';
}
?>

                                <tfoot>

                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>



<!-- Modal to Delete Something -->
<div class="modal fade text-left" id="deleteStudent" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Do you want to Delete this Record?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" id="deleteContent">

            </div>
            <div class="modal-footer">
                <p style="color:red;">This student will now be able to view his/her results</p>
            </div>

        </div>
    </div>
</div>

<!--modal to view student-->
<div class="modal fade text-left" id="viewStudent" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">View Restricted Students Details</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" id="viewRestrictedStudent">
            </div>
            <!-- <div class="modal-footer">
                <button type="button" class="btn btn-primary" data-dismiss="modal">Update</button>
            </div> -->

        </div>
    </div>
</div>


<!--modal to search student-->
<div class="modal fade text-left" id="searchStudent" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered  modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Search Student</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="admin.home.php?m=restricted#cl" enctype="multipart/form-data" method="post" name="frmSearch">
                <div class="modal-body" id="searchstudentfrm">
                    <div class="row">
                        <div class="col-md-8 col-12">

                            <input type="text" class="form-control" name="keyword" value="<?= $_POST['keyword'] ?>" placeholder="Enter Student Name or Reg# to Search" />

                        </div>
                        <div class="col-md-4 col-12">
                            <button class="btn btn-success">Search</button>
                        </div>
                    </div>
                </div>
                <!-- <div class="modal-footer">
                                                                <button type="button" class="btn btn-primary" data-dismiss="modal">Login</button>
                                                            </div> -->
            </form>
        </div>
    </div>
</div>
