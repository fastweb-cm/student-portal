<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);

if (file_exists($projectRoot . '/bootstrap.php')) {
    require_once $projectRoot . '/bootstrap.php';
}

if (!isset($link) || !($link instanceof mysqli)) {
    foreach ([
        $projectRoot . '/config/rcs_config.php',
        $projectRoot . '/model/rcs_config.php',
        $projectRoot . '/resultsadmin/model/rcs_config.php',
    ] as $cfgPath) {
        if (is_file($cfgPath)) {
            include_once $cfgPath;
            break;
        }
    }
}

if (class_exists(\App\Auth\AuthManager::class)) {
    (new \App\Auth\AuthManager(isset($link) && $link instanceof mysqli ? $link : null))->ensureSessionStarted();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$credId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? $_SESSION['aid'] ?? 0);
if ($credId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

$autoloadCandidates = [
    $projectRoot . '/vendor/autoload.php',
    $projectRoot . '/resultsadmin/view/dompdf/autoload.inc.php',
    $projectRoot . '/tools/dompdf/autoload.inc.php',
    $projectRoot . '/view/dompdf/autoload.inc.php',
    __DIR__ . '/dompdf/autoload.inc.php',
];

$autoloadLoaded = false;
foreach ($autoloadCandidates as $autoloadPath) {
    if (is_file($autoloadPath)) {
        require_once $autoloadPath;
        $autoloadLoaded = true;
        break;
    }
}

if (!$autoloadLoaded || !class_exists(\Dompdf\Dompdf::class)) {
    http_response_code(500);
    echo 'PDF generator (Dompdf) is not configured on the server.';
    exit;
}

use Dompdf\Dompdf;

if (!isset($link) || !($link instanceof mysqli)) {
    http_response_code(500);
    echo 'Database connection unavailable.';
    exit;
}

$document = new Dompdf();
$options = $document->getOptions();
$options->set('isRemoteEnabled', true);
$options->set('chroot', $projectRoot);
$document->setOptions($options);

$query2 = (string) ($_SESSION['previewsql'] ?? '');

$acadyear = '';
$semester = '';
$sqlacadyear = "SELECT CONCAT(startyear, '/', endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1";
$resultay = @$link->query($sqlacadyear);
if ($resultay instanceof mysqli_result) {
    $ray = $resultay->fetch_object();
    $resultay->free();
    if ($ray) {
        $acadyear = (string) ($ray->acadyear ?? '');
        $semester = (string) ($ray->semester ?? '');
    }
}

if (!empty($_GET['s'])) {
    $semester = trim((string) $_GET['s']);
}

if (!empty($_SESSION['ses_acadyear'])) {
    $acadyear = trim((string) $_SESSION['ses_acadyear']);
}

switch ((string) $semester) {
    case '1':
        $semesterword = 'First Semester';
        break;
    case '2':
        $semesterword = 'Second Semester';
        break;
    case '3':
        $semesterword = 'Resit Semester';
        break;
    default:
        $semesterword = 'First Semester';
}

$result = $query2 !== '' ? @$link->query($query2) : false;
$numrows = ($result instanceof mysqli_result) ? $result->num_rows : 0;

$lastMatnum = trim((string) ($_SESSION['auth']['matnum'] ?? ''));

$logoPath = $projectRoot . '/assets/img/huib-logo.jpeg';
if (!is_file($logoPath) && is_file($projectRoot . '/HUIb-logo.jpg')) {
    $logoPath = $projectRoot . '/HUIb-logo.jpg';
}
$logoSrc = 'assets/img/huib-logo.jpeg';
if (is_file($logoPath)) {
    $rawLogo = @file_get_contents($logoPath);
    if ($rawLogo !== false && $rawLogo !== '') {
        $finfo = function_exists('finfo_open') ? @finfo_open(FILEINFO_MIME_TYPE) : false;
        $mimeType = $finfo ? (string) @finfo_buffer($finfo, $rawLogo) : '';
        if ($finfo) {
            @finfo_close($finfo);
        }
        if ($mimeType === '' || !str_starts_with($mimeType, 'image/')) {
            $ext = strtolower(pathinfo($logoPath, PATHINFO_EXTENSION));
            $mimeType = $ext === 'png' ? 'image/png' : 'image/jpeg';
        }
        $logoSrc = 'data:' . $mimeType . ';base64,' . base64_encode($rawLogo);
    }
}

if ($numrows > 0 && $result instanceof mysqli_result) {
    $htmlslip = '<style>
        .gradingframe{font-size:0.8em;}
        .studentinfo{font-size:0.8em;}
        .page_break { page-break-before: always; }
    </style>';

    for ($i = 0; $i < $numrows; $i++) {
        $passed = 0;
        $failed = 0;
        $numofcourses = 0;
        $totalgradpt = 0.0;
        $totalcreditearned = 0.0;
        $totalcreditattempted = 0.0;

        $rows = $result->fetch_object();
        if (!$rows) {
            continue;
        }

        $matriculationno = (string) ($rows->matriculationno ?? '');
        if ($matriculationno !== '') {
            $lastMatnum = $matriculationno;
        }
        $fullnames = strtoupper((string) ($rows->fullnames ?? ''));
        $gender = strtoupper(trim((string) ($rows->gender ?? '')));
        $department = (string) ($rows->department ?? '');
        $faculty = (string) ($rows->faculty ?? '');
        $programme = (string) ($rows->programme ?? '');
        $optionVal = trim((string) ($rows->option ?? ''));

        if (strtolower(substr(trim($programme), 0, 3)) === 'hnd') {
            $gpascaleon5 = true;
            $cascaleon40 = true;
        } elseif (strtoupper(substr(trim($faculty), 0, 29)) === 'SCHOOL OF MANAGEMENT SCIENCES') {
            $gpascaleon5 = false;
            $cascaleon40 = true;
        } else {
            $gpascaleon5 = false;
            $cascaleon40 = false;
        }

        $ca_on = $cascaleon40 ? '40' : '30';
        $exam_on = $cascaleon40 ? '60' : '70';

        $htmlslip .= '<table border="0" width="100%" class="gradingframe" style="table-layout:fixed; border-collapse:collapse; margin-bottom:6px;">
            <tr>
                <td width="52%" valign="top">
                    <h3 style="margin:0 0 4px 0;">HIBMAT UNIVERSITY INSTITUTE OF BUEA</h3>
                    <p style="margin:0; font-size:0.9em; line-height:1.45;">
                        P.O Box 77, BOKOKO, BUEA<br/>
                        TEL: (237) 3332 24 75 / 3332 25 58 FAX: 3332 25 66<br/><br/>
                        <b>RESULT SLIP FOR ' . htmlspecialchars(strip_tags($programme), ENT_QUOTES, 'UTF-8') . '</b><br/>
                        ACADEMIC YEAR ' . htmlspecialchars($acadyear, ENT_QUOTES, 'UTF-8') . '<br/>
                        ' . htmlspecialchars($semesterword, ENT_QUOTES, 'UTF-8') . '
                    </p>
                </td>
                <td width="14%" valign="middle" align="center">
                    <img src="' . htmlspecialchars($logoSrc, ENT_QUOTES, 'UTF-8') . '" style="width:90px; height:auto;" alt="HUIB Logo" />
                </td>
                <td width="34%" valign="top" align="right" style="padding-right:0;">
                    <table style="border-collapse:collapse; font-size:0.8em; margin-left:auto; margin-right:0;" border="1" cellpadding="3">
                        <tbody>
                            <tr><th colspan="3">GRADE SYSTEM</th></tr>
                            <tr><td>Grade/Point</td><td>Score</td><td>Remark</td></tr>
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

        $htmlslip .= '</tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </table>';

        $studentTel = trim((string) ($_SESSION['auth']['tel'] ?? ''));
        if ($studentTel === '') {
            $safeMatTel = $link->real_escape_string($matriculationno);
            $resTel = @$link->query("SELECT tel FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER('{$safeMatTel}') LIMIT 1");
            if ($resTel instanceof mysqli_result) {
                $rTel = $resTel->fetch_object();
                $resTel->free();
                if ($rTel) {
                    $studentTel = trim((string) ($rTel->tel ?? ''));
                }
            }
        }

        $htmlslip .= '<hr style="margin:6px 0;"/>
        <table border="0" width="100%" class="studentinfo" style="line-height:1.45; margin-bottom:6px;">
            <tr>
                <td colspan="3"><b>STUDENT\'S NAME:</b> ' . htmlspecialchars($fullnames, ENT_QUOTES, 'UTF-8') . '</td>
            </tr>
            <tr>
                                        <td width="20%" style="padding-top:3px; white-space:nowrap;"><strong>REG#:</strong> ' . htmlspecialchars((string) $matriculationno, ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="15%" style="padding-top:3px; white-space:nowrap;"><strong>GENDER:</strong> ' . htmlspecialchars((string) $gender, ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="50%" style="padding-top:3px;"><strong>OPTION:</strong> ' . htmlspecialchars($optionVal !== '' ? $optionVal : 'N/A', ENT_QUOTES, 'UTF-8') . '</td>
                                        <td width="15%" style="padding-top:3px;"><strong>TEL:</strong> ' . htmlspecialchars($studentTel !== '' ? $studentTel : 'N/A', ENT_QUOTES, 'UTF-8') . '</td>
                                    </tr>
        </table>
        <hr style="margin:6px 0 10px 0;"/>';

        $htmlslip .= '<table border="1" width="100%" style="border-collapse:collapse; font-size:0.8em;">
            <thead>
                <tr style="background:#f8f9fa;">
                    <th align="left" style="padding:4px 6px; width:11%; white-space:nowrap;">Course Code</th>
                    <th align="left" style="padding:4px 6px; width:39%;">Course Title</th>
                    <th align="center" style="padding:4px 5px; width:7%; white-space:nowrap;">Type</th>
                    <th align="center" style="padding:4px 5px; width:8%; white-space:nowrap;">CV</th>
                    <th align="right" style="padding:4px 6px; width:9%; white-space:nowrap;">CA /' . $ca_on . '</th>
                    <th align="right" style="padding:4px 6px; width:9%; white-space:nowrap;">Exam /' . $exam_on . '</th>
                    <th align="right" style="padding:4px 6px; width:7%; white-space:nowrap;">Total</th>
                    <th align="center" style="padding:4px 5px; width:8%; white-space:nowrap;">Grade</th>
                </tr>
            </thead>
            <tbody>';

        $safeMat = $link->real_escape_string($matriculationno);
        $safeSem = $link->real_escape_string($semester);
        $safeYear = $link->real_escape_string($acadyear);
        $sqlmarks = "SELECT * FROM tbl_uploadmarks WHERE matnum='{$safeMat}' AND semester='{$safeSem}' AND acadyear='{$safeYear}' ORDER BY coursecode";
        $resultmarks = @$link->query($sqlmarks);

        if ($resultmarks instanceof mysqli_result) {
            while ($rm = $resultmarks->fetch_object()) {
                $coursecode = (string) ($rm->coursecode ?? '');
                $coursetitle = '';
                $creditvalue = 0.0;

                $safeCode = $link->real_escape_string($coursecode);
                $resulttitle = @$link->query("SELECT ctitle, creditvalue FROM lkup_coursetitle WHERE ccode='{$safeCode}' LIMIT 1");
                if ($resulttitle instanceof mysqli_result) {
                    $rtit = $resulttitle->fetch_object();
                    $resulttitle->free();
                    if ($rtit) {
                        $coursetitle = strtoupper((string) ($rtit->ctitle ?? ''));
                        $creditvalue = (float) ($rtit->creditvalue ?? 0);
                    }
                }

                $coursetype = (string) ($rm->coursetype ?? '');
                if ($creditvalue <= 0) {
                    $creditvalue = 6.0;
                }
                $creditscale = 1.0;
                $ca = (float) ($rm->ca ?? 0);
                $exam = (float) ($rm->exam ?? 0);
                $total = $ca + $exam;
                $credval = (float) ($rm->creditvalue ?? 0);
                $catotal = (float) ($rm->catotal ?? 0);
                if ($catotal <= 0) {
                    $catotal = 40.0;
                }
                if ($credval > 0) {
                    $creditvalue = $credval;
                }

                if ((float) $ca_on !== $catotal) {
                    $appendtoca = '/' . $catotal;
                    $appendtoexam = '/' . (100 - $catotal);
                } else {
                    $appendtoca = '';
                    $appendtoexam = '';
                }

                $numofcourses++;

                if (!$gpascaleon5) {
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
                        $creditscale = 0.0;
                    } elseif ($total >= 40) {
                        $grade = 'D';
                        $gradept = 1.0;
                        $creditscale = 0.0;
                    } else {
                        $grade = 'F';
                        $gradept = 0.0;
                        $creditscale = 0.0;
                    }
                } else {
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
                        $creditscale = 0.0;
                    } else {
                        $grade = 'F';
                        $gradept = 0.0;
                        $creditscale = 0.0;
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

                $htmlslip .= '<tr>
                    <td>' . htmlspecialchars($coursecode, ENT_QUOTES, 'UTF-8') . '</td>
                    <td>' . htmlspecialchars($coursetitle, ENT_QUOTES, 'UTF-8') . '</td>
                    <td align="center">' . htmlspecialchars($coursetype, ENT_QUOTES, 'UTF-8') . '</td>
                    <td align="center">' . htmlspecialchars((string) $creditvalue, ENT_QUOTES, 'UTF-8') . '</td>
                    <td align="right">' . number_format($ca, 1) . htmlspecialchars($appendtoca, ENT_QUOTES, 'UTF-8') . '</td>
                    <td align="right">' . number_format($exam, 1) . htmlspecialchars($appendtoexam, ENT_QUOTES, 'UTF-8') . '</td>
                    <td align="right">' . number_format($total, 1) . '</td>
                    <td align="center">' . htmlspecialchars($grade, ENT_QUOTES, 'UTF-8') . '</td>
                </tr>';
            }
            $resultmarks->free();
        }

        $gpa = $totalcreditattempted > 0 ? ($totalgradpt / $totalcreditattempted) : 0.0;
        $htmlslip .= '<tr>
            <td colspan="3" align="right">
                Number of Courses Registered:<br/>
                Number of Courses Passed:<br/>
                GPA:
            </td>
            <td colspan="2">
                <b>' . $numofcourses . '</b><br/>
                <b>' . $passed . '</b><br/>
                <b>' . number_format($gpa, 2) . '</b>
            </td>
            <td colspan="3" align="right"></td>
        </tr>';

        $htmlslip .= '</table>
            <span style="float:right;font-size:8px; font-weight:bold; margin-right:50px;">Generated On: ' . date('Y/m/d H:i:s') . '</span>
            <br/><br/>';

        if ($i < ($numrows - 1)) {
            $htmlslip .= '<div class="page_break"></div>';
        }
    }

    $result->free();

    $document->loadHtml($htmlslip);
    $document->setPaper('A4', 'portrait');
    $document->render();
    $filename = 'ResultSlip-' . ($lastMatnum !== '' ? preg_replace('/[^A-Za-z0-9_-]/', '_', $lastMatnum) : 'Student');
    $document->stream($filename, ['Attachment' => 0]);
} else {
    echo 'No data';
}
