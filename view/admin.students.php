<script>
    function populateStudentDetails(studentid) {
        $.ajax({
            url: 'controller/ajax.getstudentdetails.php',
            data: {
                id: studentid
            },
            type: 'post',
            success: function(data) {

                $("#viewStudentContent").html(data);
            }
        });

    }

    function deleteStudent(studentid, fullname) {
        var content = '<h4>Are you sure you want to delete the student record: <b>' + fullname + '</b>?</h4><p><a href="controller/admin.deletestudent.php?id=' + studentid + '"><button class="btn btn-danger">Confirm Delete</button></a></p>';
        $('#deleteContent').html(content);
    }


    function viewStudent(studentid) {

        $.ajax({
            url: 'controller/ajax.getstudentcredential.php',
            data: {
                id: studentid
            },
            type: 'post',
            success: function(data) {

                $("#viewStudentContent").html(data);
            }
        });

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

//[ses_school] => MANAGEMENT SCIENCES - MS
//[ses_department] => Peace Building and Humanitarian Action(CPB)
//[ses_program] => M.Sc in Conflicts [ses_num] => 10 )
$ses_school = @$_SESSION["ses_school"];
$ses_department = @$_SESSION["ses_department"];
$ses_program = @$_SESSION["ses_program"];

if (!($_SESSION['aid'] > 0)) {
    header("location:../index.php?emsg=login required");
    exit;
}

include("model/rcs_config.php");

?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">Filter School/Department/Programme</h4>
                </div>
                <div class="card-body">

                    <form id="form1" name="form1" method="post" action="controller/action_newstudents.php">

                        <div class="row">
                            <div class="col-md-4 col-10">
                                <select onchange="RefreshDepartment(this);" class="form-control" name="school">
                                    <option value="">All Schools</option>
                                    <?php
                                    $sqlschool = "select distinct(faculty) as schoolname from tbl_uploadstudents where 1";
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

    $strA = $arrayRow["department"];

    $strB = $arrayRow["department"];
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
                            <div class="col-6">
                                <?php
                                if (isset($_GET["msg"])) {
                                    echo '<div class="alert alert-primary mb-2" role="alert">
        <strong>' . @$_GET["msg"] . '</strong> 
        </div>';
                                } elseif (isset($_GET["emsg"])) {
                                    echo '<div class="alert alert-danger mb-2" role="alert">
        <strong>' . @$_GET["emsg"] . '</strong> 
        </div>';
                                }
?>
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
                                        <th>Sn</th>
                                        <th>Student Name</th>
                                        <th>Reg#</th>
                                        <th>Gender</th>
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

if (!empty($_POST["keyword"])) {
    //construct a search query rather
    //split into two names using space
    $keyw = $_POST["keyword"];
    $keywords = explode(' ', $_POST["keyword"], 2);
    $key1 = $keywords[0];
    if (!empty($keywords[2])) {
        $key2 = $keywords[2];
    } else {
        $key2 = '';
    }

    $query2 = "SELECT * FROM `tbl_uploadstudents` a WHERE a.fullnames like '%$keyw%' or a.matriculationno like '%$keyw%' ";
} else {
    $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty, a.password from tbl_uploadstudents a where 1 $appendschool $appenddepartment $appendprogram order by a.programme asc";
}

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
        $programme = $rows->programme;


        //<td> <i style="color:green;" class="feather icon-eye" data-toggle="modal" data-target="#viewStudent" onclick="populateStudentDetails('.$studentid.');" ></i> | <a href="?m=students&id='.$studentid.'"><i style="color:blue;" class="feather icon-edit"></i></a> |  <i style="color:red;" class="feather icon-trash" data-toggle="modal" data-target="#deleteStudent" onclick="deleteStudent('.$studentid.',\''.$fullname.'\');" ></i>|'.$addclone.'</td>
        echo ' <tr>
                                                        <td><i title="View and modify credentials" style="color:green;" class="feather icon-lock" data-toggle="modal" data-target="#viewStudent" onclick="viewStudent(' . $studentid . ');" ></i> <i style="color:red;" class="feather icon-trash" data-toggle="modal" data-target="#deleteStudent" onclick="deleteStudent(' . $studentid . ',\'' . $fullnames . '\');" ></i></td>
                                                        <td><center>' . $sn . '</center></td>
                                                        <td>' . $fullnames . '</td>
                                                        <td><center>' . $matriculationno . '</center></td>
                                                        <td><center>' . $gender . '</center></td>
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
                <p style="color:red;">This record will be deleted permanently. It may not delete if it has associated records!</p>
            </div>

        </div>
    </div>
</div>

<!--modal to view student-->
<div class="modal fade text-left" id="viewStudent" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Modify Student Credential</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="#">
                <div class="modal-body" id="viewStudentContent">

                </div>
                <!-- <div class="modal-footer">
                                                                <button type="button" class="btn btn-primary" data-dismiss="modal">Login</button>
                                                            </div> -->
            </form>
        </div>
    </div>
</div>


<!--modal to search student-->
<div class="modal fade text-left" id="searchStudent" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Search Student</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="admin.home.php?m=students#cl" enctype="multipart/form-data" method="post" name="frmSearch">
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
