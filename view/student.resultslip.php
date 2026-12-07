<?php
@session_start();
if (!($_SESSION['auth']['credential'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';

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


$_SESSION['previewsql'] = $query2;

//get currentacademicyear
$sqlacadyear = "select concat(startyear,'/',endyear) as acadyear, termid as semester from currentacademicyear where 1 limit 1";
$resultay = mysqli_query($link, $sqlacadyear);
$ray = mysqli_fetch_object($resultay);
$acadyear = $ray->acadyear;
$semester = $ray->semester;

if (!empty($_SESSION['ses_acadyear'])) {
    $acadyear = $_SESSION['ses_acadyear']; //use the session as acadyear if it is set
}

if (!empty($_GET['s'])) {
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
        $optionVal = trim((string) ($rows->option ?? ''));
        //if first three characters of program is HND then generate hnd results

        // $facultywithdoublespaces = preg_replace('/\s/', ' ', faculty);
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

        if ($cascaleon40) {
            $ca_on = '40';
            $exam_on = '60';
        } else {
            $ca_on = '30';
            $exam_on = '70';
        }

        echo ' <table border="0" width="98%" class="gradingframe" style="margin-bottom:8px;">
                                    <tr>
                                        <td width="2%">
                                        </td>
                                        <td width="50%" valign="top">
                                            <h3 style="margin-bottom:4px;">HIBMAT UNIVERSITY INSTITUTE OF BUEA</h3>
                                            <p style="margin-left:0; font-size:0.9em; line-height:1.45; margin-bottom:0;">
                                            P.O Box 77, BOKOKO, BUEA<br/>
                                            TEL: (237) 3332 24 75 / 3332 25 58 FAX: 3332 25 66<br/><br/>

                                            <b>RESULT SLIP FOR ' . htmlspecialchars((string) strip_tags((string) $programme), ENT_QUOTES, 'UTF-8') . '</b><br/>
                                            ACADEMIC YEAR ' . htmlspecialchars((string) $acadyear, ENT_QUOTES, 'UTF-8') . '<br/>
                                            ' . htmlspecialchars((string) $semesterword, ENT_QUOTES, 'UTF-8') . '
                                            </p>
                                        
                                        </td>
                                        <td width="10%" valign="middle" align="center">
                                            <img src="assets/img/huib-logo.jpeg" alt="HUIB Logo" style="width:95px; height:auto; object-fit:contain;" />
                                        </td>
                                        <td align="right" width="38%" valign="top">
                                        <table style="border-collapse:collapse; font-size:0.8em;" border="1" cellpadding="3">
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

        echo '</tr>
                                        </tbody>
                                        </table>
                                        </td>
                                    </tr>
                                </table>
                                                        ';

        $studentTel = trim((string) ($_SESSION['auth']['tel'] ?? ''));
        if ($studentTel === '' && isset($link) && $link instanceof mysqli) {
            $safeMatTel = $link->real_escape_string((string) $matriculationno);
            $resTel = @$link->query("SELECT tel FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER('{$safeMatTel}') LIMIT 1");
            if ($resTel instanceof mysqli_result) {
                $rTel = $resTel->fetch_object();
                $resTel->free();
                if ($rTel) {
                    $studentTel = trim((string) ($rTel->tel ?? ''));
                }
            }
        }

        echo '<hr style="margin:6px 0;"/><table border="0" width="100%" style="font-size:0.9em; line-height:1.45; margin-bottom:6px;">
                                    <tr>
                                        <td colspan="3"><strong>STUDENT\'S NAME:</strong> ' . htmlspecialchars((string) $fullnames, ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>
                                    <tr>
                                        <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>REG#:</strong> ' . htmlspecialchars((string) $matriculationno, ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="15%" style="padding-top:3px; white-space:nowrap;"><strong>GENDER:</strong> ' . htmlspecialchars((string) $gender, ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="50%" style="padding-top:3px;"><strong>OPTION:</strong> ' . htmlspecialchars($optionVal !== '' ? $optionVal : 'N/A', ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="15%" style="padding-top:3px;"><strong>TEL:</strong> ' . htmlspecialchars($studentTel !== '' ? $studentTel : 'N/A', ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>
                                </table><hr style="margin:6px 0 10px 0;"/>';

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

            $credval = isset($rm->creditvalue) ? (float) $rm->creditvalue : 0.0;
            $catotal = isset($rm->catotal) ? (float) $rm->catotal : 0.0;
            if ($catotal <= 0) {
                $catotal = 40.0; // assume 40 for ca by default
            }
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
    $safeMat = isset($link) && $link instanceof mysqli
        ? $link->real_escape_string((string) $matnum)
        : addslashes((string) $matnum);

    $restrictionReason = '';
    $isRestricted = false;

    $sqlfee = "SELECT reason
               FROM tbl_restrictedstudents
               WHERE matnum = '{$safeMat}' AND status = 'restricted'
               ORDER BY rsid DESC
               LIMIT 1";
    $resultfee = mysqli_query($link, $sqlfee);
    if ($resultfee instanceof mysqli_result) {
        $rf = mysqli_fetch_object($resultfee);
        mysqli_free_result($resultfee);
        if ($rf) {
            $isRestricted = true;
            $restrictionReason = trim((string) ($rf->reason ?? ''));
        }
    }

    if ($isRestricted) {
        echo '<div class="py-3 px-2 px-sm-3" style="border-left: 4px solid #ea5455; background: #fff8f8; border-radius: 4px;">
                <div class="d-flex align-items-start">
                    <i class="feather icon-lock text-danger mr-2 mt-25" style="font-size: 1.15rem;"></i>
                    <div>
                        <div class="font-weight-bold text-dark">Results Viewing Restricted</div>
                        <div class="small text-muted mt-25">
                            <strong>Reason:</strong> <span class="text-danger font-weight-bold">'
                            . htmlspecialchars($restrictionReason !== '' ? $restrictionReason : 'Please contact administration.', ENT_QUOTES, 'UTF-8')
                            . '</span>
                        </div>
                    </div>
                </div>
              </div>';
    } else {
        echo '<div class="text-center py-4 px-2">
                <i class="feather icon-inbox text-muted d-block mb-1" style="font-size: 1.6rem;"></i>
                <div class="font-weight-bold text-dark">No Results Available Yet</div>
                <div class="small text-muted mt-25">'
                    . htmlspecialchars((string) $semesterword, ENT_QUOTES, 'UTF-8')
                    . ' &bull; '
                    . htmlspecialchars((string) $acadyear, ENT_QUOTES, 'UTF-8')
                    . '</div>
              </div>';
    }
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
