<style>
    .pageseparator {
        page-break-after: always;
    }
</style>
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
$ses_school = @$_SESSION['ses_school'];
$ses_department = @$_SESSION['ses_department'];
$ses_program = @$_SESSION['ses_program'];

if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

include('model/rcs_config.php');

?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">Filter School/Department/Programme</h4>
                </div>
                <div class="card-body">

                    <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=resultslips">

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

                            <div class="col-6">
                                <?php
                                if (isset($_GET['msg'])) {
                                    echo '<div class="alert alert-primary mb-2" role="alert">
        <strong>' . @$_GET['msg'] . '</strong> 
        </div>';
                                } elseif (isset($_GET['emsg'])) {
                                    echo '<div class="alert alert-danger mb-2" role="alert">
        <strong>' . @$_GET['emsg'] . '</strong> 
        </div>';
                                }
?>
                            </div>

                        </div>
                    </form>
                    <h4 id="cl" class="card-title" style="color:blue; font-weight:bold;">Search Student's Slip (<span style="color:brown; font-size:0.8em;" data-toggle="modal" data-target="#searchStudent">Click for more Students Search</span>)</h4>



                </div>
            </div>
        </div>
    </div>
</section>

<section id="column-selectors" class="resultslip">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                </div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">
                            <div style="position:fixed; bottom:50%; z-index:999; border-radius:10px 0px 0px 10px; right:5px; background:blue; color:white; padding:5px;">
                                <a title="Click to generate, view and print the PDF version of the displayed Slips" style="color:white;" target="_new" href="view/previewpdfresultslips.php">Preview PDF</a>
                            </div>


                            <?php
                            /*$ses_school = strip_tags($ses_school);
                   $ses_department = strip_tags($ses_department);
                   $ses_program = strip_tags($ses_program);*/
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

    $query2 = "SELECT * FROM `tbl_uploadstudents` a WHERE a.fullnames like '%$keyw%' or a.matriculationno like '%$keyw%' ";
} else {
    $query2 = "SELECT a.studentid, a.matriculationno, a.fullnames, a.gender, a.admissiondate, a.programme, a.department, a.faculty, a.dob, a.pob, a.password from tbl_uploadstudents a where 1 $appendschool $appenddepartment $appendprogram AND a.matriculationno in (select distinct(matnum) from tbl_uploadmarks where 1) order by a.programme,a.department,a.faculty, a.admissiondate desc";
}

$_SESSION['previewsql'] = $query2;
//echo $_SESSION["previewsql"]; exit;
//get currentacademicyear
$sqlacadyear = "select concat(startyear,'/',endyear) as acadyear, termid as semester from currentacademicyear where 1 limit 1";
$resultay = mysqli_query($link, $sqlacadyear);
$ray = mysqli_fetch_object($resultay);
$acadyear = $ray->acadyear;
$semester = $ray->semester;
switch ($semester) {
    case 1:
        $semesterword = 'First Semester';
        break;
    case 2:
        $semesterword = 'Second Semester';
        break;
    case 3:
        $semesterword = 'Resit';
        break;
    default:
        $semeesterword = 'First Semester';
}

$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {
    for ($i = 0; $i < $numrows; $i++) {
        $totalgradpt = 0;
        $totalgpa = 0;
        $totalcreditearned = 0;
        $totalcreditattempted = 0;
        $rows = mysqli_fetch_object($result);
        $sn = $i + 1;
        $studentid = $rows->studentid;
        $matriculationno = $rows->matriculationno;
        $fullnames = strtoupper($rows->fullnames);
        $gender = $rows->gender;
        $admissiondate = $rows->admissiondate;
        $department = $rows->department;
        $faculty = $rows->faculty;
        $programme = $rows->programme;
        $dob = $rows->dob;
        $pob = $rows->pob;
        $password = $rows->password;

        echo ' <table border="0" width="98%" class="gradingframe">
                                    <tr>
                                        <td width="2%">
                                        </td>
                                        <td width="50%">
                                            <h3>BIAKA UNIVERSITY INSTITUTE OF BUEA</h3>
                                            <p style="margin-left:20px; font-size:0.9em;">
                                            P.O Box 77, BOKOKO, BUEA<br/>
                                            TEL: (237) 3332 24 75 / 3332 25 58 FAX: 3332 25 66<br/><br/>

                                            <b>RESULT SLIP FOR ' . strip_tags($programme) . '</b><br/>
                                            ACADEMIC YEAR ' . $acadyear . '<br/>
                                            ' . $semesterword . '
                                            </p>
                                        
                                        </td>
                                        <td width="8%">
                                            <img src="assets/img/huib-logo.jpeg" style="width:100px;" />
                                        </td>
                                        <td align="right" width="40%">
                                        <table style="border-collapse:collapse; font-size:0.8em; margin-left:50px;" border="1" cellpadding="3">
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
                                                                </td>
                                                            </tr>
                                                        </table>
                                                        ';
        echo '<p><hr/><span>STUDENT\'S NAME: <b>' . $fullnames . '</b></span><span style="margin-left:100px;">REG#: <b>' . $matriculationno . '</b></span><br/><hr/></p>';
        echo '<table border="1" cellpadding="4" width="100%">';

        $sqlmarks = "select * from tbl_uploadmarks where matnum='$matriculationno' and semester='$semester' and acadyear='$acadyear' order by coursecode";
        //echo $sqlmarks; exit;
        echo '                          
                                                      
                                    <tr>
                                    <td><b>Course Code</b></td>
                                    <td><b>Course Title</b></td>
                                        <td align="center"><b>Type</b></td>
                                        <td align="center"><b>Credit Value</b></td>
                                        <td align="right"><b>CA</b></td>
                                        <td align="right"><b>Exam</b></td>
                                        <td align="right"><b>Total</b></td>
                                        <td align="center"><b>Grade</b></td>
                                        <td align="center"><b>Grade Point</b></td>
                                        <td align="right"><b>Credit Earned</b></td>
                                        <td align="right"><b>Points</b></td>
                                    </tr>';

        $resultmarks = mysqli_query($link, $sqlmarks);
        while ($rm = mysqli_fetch_object($resultmarks)) {
            $matnum = $rm->matnum;
            $coursecode = $rm->coursecode;
            //get title
            $sqltitle = "select ctitle from lkup_coursetitle where ccode='$coursecode'";
            $resulttitle = mysqli_query($link, $sqltitle);
            $rtit = mysqli_fetch_object($resulttitle);
            $coursetitle = $rtit->ctitle;

            $coursetype = $rm->coursetype;
            $creditvalue = 6;
            $creditscale = 1; //assumption. To be loaded from db
            $ca = $rm->ca;
            $exam = $rm->exam;
            $total = $ca + $exam;
            $datemodified = $rm->datemodified;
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
                $creditscale = 0; //credits not earned
            } elseif ($total >= 40) {
                $grade = 'D';
                $gradept = 1.0;
                $creditscale = 0; //credits not earned
            } else {
                $grade = 'F';
                $gradept = 0.0;
                $creditscale = 0; //credits not earned
            }

            $totalgradpt += $gradept * $creditvalue;
            $totalcreditattempted += $creditvalue;
            $totalcreditearned += $creditvalue * $creditscale;

            echo '<tr>
                                                            <td>' . $coursecode . '</td>
                                                            <td>' . $coursetitle . '</td>
                                                            <td><center>' . $coursetype . '</center></td>
                                                            <td><center>' . $creditvalue . '</center></td>
                                                            <td align="right">' . number_format($ca, 2) . '</td>
                                                            <td align="right">' . number_format($exam, 2) . '</td>
                                                            <td align="right">' . number_format($total, 2) . '</td>
                                                            <td align="center">' . $grade . '</td>
                                                            <td><center>' . number_format($gradept, 1) . '</center></td>
                                                            <td align="center">' . $creditvalue * $creditscale . '</td>
                                                            <td align="right">' . number_format($gradept * $creditvalue, 2) . '</td>
                                                        </tr>';
        }
        $gpa = $totalgradpt / $totalcreditattempted;
        echo '<tr>
                                                            <td colspan="3" align="right">
                                                                TOTAL CREDITS ATTEMPTED:<br/>
                                                                TOTAL CREDITS EARNED:
                                                            </td>
                                                            <td colspan="2">
                                                                <b>' . $totalcreditattempted . '</b><br/>
                                                                <b>' . $totalcreditearned . '</b>
                                                            </td>
                                                            <td colspan="3" align="right">
                                                                SEMESTER GPA: 
                                                            </td>
                                                            <td colspan="3" style="font-size:1.2em;"><b>' . number_format($gpa, 2) . '</b> out of 4.0</td>
                                                          
                                                        </tr>';
        echo  '</table><br/></br>';


        echo '                   </div>
</div>
</div>
</div>
</div>
</div>
</section>
<div class="pageseparator"></div>
';

        echo '<section id="column-selectors">
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                   </div>
            <div class="card-content">
                <div class="card-body card-dashboard">
                     <div class="table-responsive">
                      ';
    }
} else {
    echo '<tr>

                                                        <td colspan="8">****** LIST IS EMPTY For this Query *****</td>
                                                      
                                                      </tr>';
}
?>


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
                <h4 class="modal-title" id="myModalLabel33">View Student Details</h4>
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
            <form action="admin.home.php?m=resultslips#cl" enctype="multipart/form-data" method="post" name="frmSearch">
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
