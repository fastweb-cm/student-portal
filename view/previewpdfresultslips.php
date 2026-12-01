<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}
require_once 'dompdf/autoload.inc.php';
// reference the Dompdf namespace
use Dompdf\Dompdf;

//initialize dompdf class

$document = new Dompdf();
include('../model/rcs_config.php');

$query2 = @$_SESSION['previewsql'];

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
//echo $query2; exit;
$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {

    $htmlslip = '';
    ;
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
                                                                    <img src="../assets/img/huib-logo.jpeg" style="width:100px;" />
                                                                </td>
                                                                <td align="right" width="42%">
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

            $htmlslip .=  '<tr>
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
        $htmlslip .=  '<tr>
                                                            <td colspan="3" align="right"  style="font-size:0.9em;">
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
