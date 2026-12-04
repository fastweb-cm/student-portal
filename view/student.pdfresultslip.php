<?php

session_start();
if (!($_SESSION['auth']['credential'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}
require_once '../resultsadmin/view/dompdf/autoload.inc.php';
// reference the Dompdf namespace
use Dompdf\Dompdf;

//initialize dompdf class

$document = new Dompdf();
include('../resultsadmin/model/rcs_config.php');

$query2 = @$_SESSION['previewsql'];

//get currentacademicyear
$sqlacadyear = "select concat(startyear,'/',endyear) as acadyear, termid as semester from currentacademicyear where 1 limit 1";
$resultay = mysqli_query($link, $sqlacadyear);
$ray = mysqli_fetch_object($resultay);
$acadyear = $ray->acadyear;
$semester = $ray->semester;
if (!empty($_GET['s'])) {
    $semester = $_GET['s'];
}


if (!empty($_SESSION['ses_acadyear'])) {
    $acadyear = $_SESSION['ses_acadyear']; //use the session as acadyear if it is set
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

//echo $query2; exit;
$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {

    $htmlslip = '';
    ;
    for ($i = 0; $i < $numrows; $i++) {
        $passed = 0;
        $failed = 0;
        $numofcourses = 0;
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

        if (strtolower(substr(trim($programme), 0, 3)) == 'hnd') {
            $gpascaleon5 = 1;
            $cascaleon40 = 1;
        } elseif (strtoupper(substr(trim($faculty), 0, 29)) == 'SCHOOL OF MANAGEMENT SCIENCES') {
            $gpascaleon5 = 0;
            $cascaleon40 = 1;
        } else {
            $gpascaleon5 = 0;
            $cascaleon40 = 0;
        }

        $dob = $rows->dob;
        $pob = $rows->pob;
        $password = $rows->password;


        $htmlslip .= '  
                                                        <style>
                                                            .gradingframe{font-size:0.8em;}
                                                            .studentinfo{font-size:0.8em;}
                                                            .page_break { page-break-before: always; }
                                                        </style>                                                     
                                                        <table border="0" width="100%" class="gradingframe">
                                                            <tr>
                                                                <td width="2%">
                                                                </td>
                                                                <td width="48%">
                                                                    <h3>Hibmat UNIVERSITY INSTITUTE OF BUEA</h3>
                                                                    <p style="margin-left:20px; font-size:0.9em;">
                                                                    P.O Box 77, BOKOKO, BUEA<br/>
                                                                    TEL: (237) 3332 24 75 / 3332 25 58 FAX: 3332 25 66<br/><br/>

                                                                    <b>RESULT SLIP FOR ' . strip_tags($programme) . '</b><br/>
                                                                    ACADEMIC YEAR ' . $acadyear . '<br/>
                                                                    ' . $semesterword . '
                                                                    </p>
                                                                
                                                                </td>
                                                                <td width="8%">
                                                                    <img src="../HUIb-logo.jpg" style="width:100px;" />
                                                                </td>
                                                                <td align="right" width="42%" valign="top">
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
            $htmlslip .= '<td>A 4.0GP<br />B+ 3.5GP<br />B 3.0GP<br />C+ 2.5GP<br />C 2.0GP<br />D+ 1.5GP<br />D 1.0GP<br/>F 0.0GP</td>
                                                                                                                            <td>80-100%<br />70-79%<br />60-69%<br />55-59%<br />50-54%<br />45-49%<br />40-44%<br />00-39%</td>
                                                                                                                            <td>Excellent<br />Very Good<br />Good<br />Fair<br />Average<br />Below Average<br />Poor<br />Fail</td>';
        } else {
            $htmlslip .= '<td>A 5.0GP<br />B 4.0GP<br />C 3.0GP<br />D 2.5GP<br />E 1.0GP<br />F 0.0GP</td>
                                                                                                                              <td>80-100%<br />70-79%<br />60-69%<br />50-59%<br />40-49%<br />00-39%</td>
                                                                                                                              <td>Excellent<br />Very Good<br />Good<br />Pass<br />Fail<br />Fail</td>';
        }


        if ($cascaleon40) {
            $ca_on = '40';
            $exam_on = '60';
        } else {
            $ca_on = '30';
            $exam_on = '70';
        }


        $htmlslip .= '</tr>
                                                                </tbody>
                                                                </table>
                                                                </td>
                                                            </tr>
                                                        </table>
                                                        
                                                        ';
        $htmlslip .= '<p><hr/><span class="studentinfo">STUDENT\'S NAME: <b>' . $fullnames . '</b></span><span class="studentinfo" style="margin-left:100px;">REG#: <b>' . $matriculationno . '</b></span><br/><hr/></p>';
        $htmlslip .= '<table border="1" cellpadding="4" width="100%" style="border-collapse:collapse; font-size:0.8em;">';

        $sqlmarks = "select * from tbl_uploadmarks where matnum='$matriculationno' and semester='$semester' and acadyear='$acadyear' order by coursecode";

        $htmlslip .= '                                                               
    <tr>
    <td><b>Course Code</b></td>
    <td><b>Course Title</b></td>
        <td align="center"><b>Type</b></td>
        <td align="center"><b>Credit Value</b></td>
        <td align="right"><b>CA /' . $ca_on . '</b></td>
        <td align="right"><b>Exam /' . $exam_on . '</b></td>
        <td align="right"><b>Total</b></td>
        <td align="center"><b>Grade</b></td>
    </tr>';

        $resultmarks = mysqli_query($link, $sqlmarks);
        while ($rm = mysqli_fetch_object($resultmarks)) {
            $matnum = $rm->matnum;
            $coursecode = $rm->coursecode;
            //get title
            $sqltitle = "select ctitle, creditvalue from lkup_coursetitle where ccode='$coursecode'";
            $resulttitle = mysqli_query($link, $sqltitle);
            $rtit = mysqli_fetch_object($resulttitle);
            $coursetitle = strtoupper($rtit->ctitle);
            $creditvalue = $rtit->creditvalue;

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
            if (empty($catotal)) {
                $catotal = 40;
            } //assume 40 for ca by default
            if ($credval > 0) {
                $creditvalue = $credval;
            }

            if ($ca_on != $catotal) {
                $appendtoca = '/'.$catotal;
                $appendtoexam = '/'.(100 - $catotal);
            } else {
                $appendtoca = '';
                $appendtoexam = '';

            }//add catotal if it is different from that in heading



            $numofcourses++;

            if (!$gpascaleon5) { //for programs scaled on 4 gpa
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
            } else { //for hnd scaled of 5
                if ($total >= 80) {
                    $grade = 'A';
                    $gradept = 5.0;
                } elseif ($total >= 70) {
                    $grade = 'B';
                    $gradept = 4.0;
                } elseif ($total >= 60) {
                    $grade = 'C';
                    $gradept = 3.0;
                } elseif ($total >= 50) {
                    $grade = 'D';
                    $gradept = 2.5;
                } elseif ($total >= 40) {
                    $grade = 'E';
                    $gradept = 1.0;
                    $creditscale = 0; //credits not earned
                } else {
                    $grade = 'F';
                    $gradept = 0.0;
                    $creditscale = 0; //credits not earned
                }
            }


            $totalgradpt += $gradept * $creditvalue;
            $totalcreditattempted += $creditvalue;
            $totalcreditearned += $creditvalue * $creditscale;

            if ($total >= 50) {
                $passed++;
            } else {
                $failed++;
            }

            $htmlslip .=  '<tr>
                                                            <td>' . $coursecode . '</td>
                                                            <td>' . $coursetitle . '</td>
                                                            <td><center>' . $coursetype . '</center></td>
                                                            <td><center>' . $creditvalue . '</center></td>
                                                            <td align="right">' . number_format($ca, 1) . $appendtoca.'</td>
                                                            <td align="right">' . number_format($exam, 1) . $appendtoexam.'</td>
                                                            <td align="right">' . number_format($total, 1) . '</td>
                                                            <td align="center">' . $grade . '</td>                                                            
                                                        </tr>';
        }
        $gpa = $totalgradpt / $totalcreditattempted;
        $htmlslip .=  '<tr>
    <td colspan="3" align="right">
    Number of Courses Registered:<br/>
    Number of Courses Passed:
    </td>
    <td colspan="2">
       <b>' . $numofcourses . '</b><br/>
        <b>' . $passed . '</b>
    </td>
    <td colspan="3" align="right"></td>
                                                          
  </tr>';
        $htmlslip .=   '</table>
                                                        <span style="float:right;font-size:8px; font-weight:bold; margin-right:50px;">Generated On: ' . date('Y/m/d H:i:s') . '</span>
                                                        <br/></br>';
        //don't add a page break if it is last slip
        if ($i < ($numrows - 1)) {
            $htmlslip .= '<div class="page_break"></div>
                                                        ';
        }

        //echo $htmlslip;

    }
    //echo $htmlslip;

    $document->loadHtml($htmlslip);
    //set page size and orientation
    $document->setPaper('A4', 'portrait');
    //Render the HTML as PDF
    $document->render();
    //Get output of generated pdf in Browser
    $document->stream("ResultSlip-$matnum", ['Attachment' => 0]);
    //1  = Download
    //0 = Preview




} else {
    echo 'No data';
}
