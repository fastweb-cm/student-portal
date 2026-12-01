<?php
@session_start();
if (!($_SESSION['auth']['credential'] > 0)) {
    header("location:../index.php?emsg=login required");
    exit;
}

include("resultsadmin/model/rcs_config.php");
include("resultsadmin/model/db.logs.php");

?>
<section id="column-selectors" class="resultslip">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                </div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">

                            <?php

                            $matnum = $_SESSION['auth']['matnum'];
                            $query2 = "SELECT * FROM `tbl_uploadstudents` a WHERE a.matriculationno like '$matnum' and a.matriculationno not in (select matnum from tbl_restrictedstudents where status='restricted') ";


                            $_SESSION["previewsql"] = $query2;

                            //get currentacademicyear
                            $sqlacadyear = "select concat(startyear,'/',endyear) as acadyear, termid as semester from currentacademicyear where 1 limit 1";
                            $resultay = mysqli_query($link, $sqlacadyear);
                            $ray = mysqli_fetch_object($resultay);
                            $acadyear = $ray->acadyear;
                            $semester = $ray->semester;
                            
                            if(!empty($_SESSION['ses_acadyear'])){
                                $acadyear = $_SESSION['ses_acadyear']; //use the session as acadyear if it is set
                            }

                            if (!empty($_GET["s"])) {
                                $semester = (int)$_GET['s'];
                            }
                            switch ($semester) {
                                case 1:
                                    $semesterword = 'First Semester';
                                    break;
                                case 2:
                                    $semesterword = 'Second Semester';
                                    break;
                                case 3:
                                    $semesterword = 'Resit Semester';
                                    break;
                                default:
                                    $semesterword = 'First Semester';
                            }

                            $result = mysqli_query($link, $query2);
                            $numrows = mysqli_num_rows($result);
                            if ($numrows > 0) {
                                echo '
                                <div style="position:fixed; bottom:50%; z-index:999; border-radius:10px 0px 0px 10px; right:5px; background:blue; color:white; padding:5px;">
                                    <a title="Click to generate, view and print the PDF version of the displayed Slips" style="color:white;" target="_new" href="view/student.pdfresultslip.php?s=' . @$semester . '">Preview PDF</a>
                                </div>';
                                for ($i = 0; $i < $numrows; $i++) {
                                    $passed = 0;
                                    $failed = 0;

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
                                    //if first three characters of program is HND then generate hnd results

                                    // $facultywithdoublespaces = preg_replace('/\s/', ' ', faculty);
                                    if (strtolower(substr(trim($programme), 0, 3)) == 'hnd') {
                                        $gpascaleon5 = 1;
                                        $cascaleon40 = 1;
                                    } else if (strtoupper(substr(trim($faculty), 0, 29)) == 'SCHOOL OF MANAGEMENT SCIENCES') {
                                        $gpascaleon5 = 0;
                                        $cascaleon40 = 1;
                                    } else {
                                        $gpascaleon5 = 0;
                                        $cascaleon40 = 0;
                                    }


                                    $dob = $rows->dob;
                                    $pob = $rows->pob;
                                    $password = $rows->password;

                                    echo ' <table border="0" width="98%" class="gradingframe">
                                    <tr>
                                        <td width="2%">
                                        </td>
                                        <td width="50%" valign="top">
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
                                            <img src="buib-logo.png" style="width:100px;" />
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
                                        <tr>';
                                    if (!$gpascaleon5) {
                                        echo '<td>A 4.0GP<br />B+ 3.5GP<br />B 3.0GP<br />C+ 2.5GP<br />C 2.0GP<br />D+ 1.5GP<br />D 1.0GP<br />F 0.0GP</td>
                                        <td>80-100%<br />70-79%<br />60-69%<br />55-59%<br />50-54%<br />45-49%<br />40-44%<br />00-39%</td>
                                        <td>Excellent<br />Very Good<br />Good<br />Fair<br />Average<br />Below Average<br />Poor<br />Fail</td>
                                        ';
                                    } else {
                                        echo '<td>A 5.0GP<br />B 4.0GP<br />C 3.0GP<br />D 2.5GP<br />E 1.0GP<br />F 0.0GP</td>
                                            <td>80-100%<br />70-79%<br />60-69%<br />50-59%<br />40-49%<br />00-39%</td>
                                            <td>Excellent<br />Very Good<br />Good<br />Pass<br />Fail<br />Fail</td>
                                            ';
                                    }

                                    if ($cascaleon40) {
                                        $ca_on = '40';
                                        $exam_on = '60';
                                    } else {
                                        $ca_on = '30';
                                        $exam_on = '70';
                                    }

                                    echo '</tr>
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
                                        <td align="center"><b>CV</b></td>
                                        <td align="right"><b>CA /' . $ca_on . '</b></td>
                                        <td align="right"><b>Exam /' . $exam_on . '</b></td>
                                        <td align="right"><b>Total</b></td>
                                        <td align="center"><b>Grade</b></td>
                                    </tr>';

                                    $resultmarks = mysqli_query($link, $sqlmarks);
                                    $numcourses = 0;
                                    while ($rm = mysqli_fetch_object($resultmarks)) {
                                        $matnum = $rm->matnum;
                                        $coursecode = $rm->coursecode;
                                        //get title
                                        $sqltitle = "select ctitle,creditvalue from lkup_coursetitle where ccode='$coursecode'";
                                        $resulttitle = mysqli_query($link, $sqltitle);
                                        $rtit = mysqli_fetch_object($resulttitle);
                                        $coursetitle = @strtoupper($rtit->ctitle);
                                        $creditvalue = @$rtit->creditvalue;
                                        $coursetype = $rm->coursetype;

                                        if (empty($creditvalue)) {
                                            $creditvalue = 6;
                                        }

                                        $creditscale = 1; //assumption. To be loaded from db
                                        $ca = $rm->ca;
                                        $exam = $rm->exam;
                                        $total = $ca + $exam;
                                        $datemodified = $rm->datemodified;
                                        
                                        $credval = $rm->creditvalue;
                                            $catotal = $rm->catotal; 
                                                if(empty($catotal)){$catotal=40;} //assume 40 for ca by default
                                            if($credval>0){$creditvalue=$credval;}
                                            
                                            if($ca_on!=$catotal){
                                                $appendtoca='/'.$catotal; 
                                                $appendtoexam='/'.(100-$catotal);
                                            }
                                            else{
                                                $appendtoca=''; $appendtoexam='';
                                                
                                            }//add catotal if it is different from that in heading
                                        
                                        
                                        
                                        
                                        if (!$gpascaleon5) { //for programs scaled on 4 gpa
                                            if ($total >= 80) {
                                                $grade = 'A';
                                                $gradept = 4.0;
                                            } else if ($total >= 70) {
                                                $grade = 'B+';
                                                $gradept = 3.5;
                                            } else if ($total >= 60) {
                                                $grade = 'B';
                                                $gradept = 3.0;
                                            } else if ($total >= 55) {
                                                $grade = 'C+';
                                                $gradept = 2.5;
                                            } else if ($total >= 50) {
                                                $grade = 'C';
                                                $gradept = 2.0;
                                            } else if ($total >= 45) {
                                                $grade = 'D+';
                                                $gradept = 1.5;
                                                $creditscale = 0; //credits not earned
                                            } else if ($total >= 40) {
                                                $grade = 'D';
                                                $gradept = 1.0;
                                                $creditscale = 0; //credits not earned
                                            } else {
                                                $grade = 'F';
                                                $gradept = 0.0;
                                                $creditscale = 0; //credits not earned
                                            }
                                        } else { //for hnd scaled of 5
                                            if ($total >= 80) {
                                                $grade = 'A';
                                                $gradept = 5.0;
                                            } else if ($total >= 70) {
                                                $grade = 'B';
                                                $gradept = 4.0;
                                            } else if ($total >= 60) {
                                                $grade = 'C';
                                                $gradept = 3.0;
                                            } else if ($total >= 50) {
                                                $grade = 'D';
                                                $gradept = 2.5;
                                            } else if ($total >= 40) {
                                                $grade = 'E';
                                                $gradept = 1.0;
                                                $creditscale = 0; //credits not earned
                                            } else {
                                                $grade = 'F';
                                                $gradept = 0.0;
                                                $creditscale = 0; //credits not earned
                                            }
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

                                        echo '<tr>
                                                            <td>' . $coursecode . '</td>
                                                            <td>' . $coursetitle . '</td>
                                                            <td><center>' . $coursetype . '</center></td>
                                                            <td><center>' . $creditvalue . '</center></td>
                                                            <td align="right">' . number_format($ca, 1) .$appendtoca. '</td>
                                                            <td align="right">' . number_format($exam, 1) .$appendtoexam. '</td>
                                                            <td align="right">' . number_format($total, 1) . '</td>
                                                            <td align="center">' . $grade . '</td>
                                                           
                                                        </tr>';
                                    }
                                    // $gpa = $totalgradpt / $totalcreditattempted;
                                    echo '<tr>
                                                            <td colspan="3" align="right">
                                                            Number of Courses Registered:<br/>
                                                            Number of Courses Passed:
                                                            </td>
                                                            <td colspan="2">
                                                            <b>' . $numcourses . '</b><br/>
                                                            <b>' . $passed . '</b>
                                                            </td>
                                                            <td colspan="3" align="right">
                                                              
                                                            </td>
                         
                                                          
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

                                //check if it is fee issue
                                $sqlfee = "select count(*) as total, reason from tbl_restrictedstudents where matnum='$matnum' AND status='restricted'";
                                $resultfee = mysqli_query($link, $sqlfee);
                                $rf = mysqli_fetch_object($resultfee);

                                if ($rf->total > 0) {
                                    $reason = $rf->reason;
                                    echo '<tr><td colspan="8"><p style="color:red;">*** Student Restricted from viewing Results ***<Br/> Reason: <b>' . $reason . '</b></p></td></tr>';
                                }

                                echo '<tr>

                                                        <td colspan="8">****** No Results Yet *****</td>
                                                      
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
<?php
$logs  = new logs();
$logs->category = 'Student Resultslip';
$logs->description = $matnum . ' view resultslip';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null;
$logs->insert();
?>