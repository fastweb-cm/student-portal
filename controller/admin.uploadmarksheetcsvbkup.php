<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header("location:../index.php?msg=Session Expired, or Permission denied");
    exit;
}
include("../model/rcs_config.php");
unset($_SESSION['error']);
unset($_SESSION['errorrecord']);
if (isset($_POST['btnUploadRestrictedStudents'])) {
    if ($_FILES['restrictedstudentscsv']['type'] != 'text/csv') {
        header("location:../dashboard.php?m=restricted&emsg=File type must be .CSV");
        exit;
    }
    $skipexisting = $_POST['skipexisting']; //don't modify existing

    $handle = fopen($_FILES['restrictedstudentscsv']['tmp_name'], "r");

    $headers = fgetcsv($handle, 1000, ",");

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    $unmodified = 0;
    while (($data = fgetcsv($handle, 1000, ",")) !== false) {
        $matnum = $data[0];
        if ($matnum == 'matnum' || $matnum == 'Mat Num' || $matnum == 'Matricule') {
            continue;
        }
        $sn++;

        //if first record column count is not 5 then data file has issues.
        if ($sn == 1 && count($data) != 5) {
            $co = count($data);
            header("location:../dashboard.php?m=restricted&emsg=CSV file being upload has invalid number of columns! (" . $co . " instead of 5)");
            exit;
        }
        $matnum = $data[0];
        $reason = $data[1];
        $status = $data[2];
        $datecreated = $data[3];
        $datecreated = substr($datecreated, 6, 4) . "-" . substr($datecreated, 3, 2) . "-" . substr($datecreated, 0, 2);
        $datemodified = $data[4];
        $datemodified = substr($datemodified, 6, 4) . "-" . substr($datemodified, 3, 2) . "-" . substr($datemodified, 0, 2);

        if (empty($matnum)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }
        $matnum = mysqli_real_escape_string($link, $matnum);
        $reason = mysqli_real_escape_string($link, $reason);
        $status = mysqli_real_escape_string($link, $status);
        $datecreated =  mysqli_real_escape_string($link, $datecreated);
        $datemodified = mysqli_real_escape_string($link, $datemodified);

        //insert restricted student
        $sqlinsert = "INSERT INTO `tbl_restrictedstudents`( `matnum`, `reason`, `status`, `datecreated`, `datemodified`) VALUES ('$matnum','$reason','$status','$datecreated','$datemodified')";

        $resultin = mysqli_query($link, $sqlinsert);
        if (mysqli_affected_rows($link) == 1) {
            $inserted++;
        } elseif (empty($skipexisting)) {
            //try updating instead
            $sqlupdate = "UPDATE `tbl_restrictedstudents` SET `reason`='$reason',`status`='$status',`datecreated`='$datecreated',`datemodified`='$datemodified' WHERE `matnum`='$matnum'";
            $resultup = mysqli_query($link, $sqlupdate);
            if (mysqli_affected_rows($link) == 1) {
                $updated++;
            } else {
                $unmodified++;
            }
        } else {
            $skipped++;
        }
    }
    fclose($handle);
}
$_SESSION['error'] = $error;
$_SESSION['errorrecord'] = $errorrecord;

$msg = "Inserted: $inserted  Updated: $updated   Unmodified: $unmodified Skipped: $skipped Found Errors: $founderrors";
header("location:../dashboard.php?m=restricted&msg=$msg");
exit;
ting instead
            $sqlupdate = "UPDATE `tbl_uploadstudents` SET `fullnames`='$fullnames',`gender`='$gender',`dob`='$dob',`pob`='$pob',`regionoforiginid`='$regionoforiginid',`divisionoforiginid`='$divisionoforiginid',`programme`='$programme',`department`='$department',`faculty`='$faculty',`admissiondate`='$admissiondate' WHERE `matriculationno`='$matnum'";
            $resultup = mysqli_query($link, $sqlupdate);
            if (mysqli_affected_rows($link) == 1) {
                $updated++;
            } else {
                $unmodified++;
            }
        } else {
            $skipped++;
        }



    }
    fclose($handle);
}
$_SESSION['error'] = $error;
$_SESSION['errorrecord'] = $errorrecord;

$msg = "Inserted: $inserted  Updated: $updated   Unmodified: $unmodified Skipped: $skipped Found Errors: $founderrors";
header("location:../dashboard.php?m=uploadstudents&msg=$msg");
exit;
ysqli_real_escape_string($link, $ccode);
        $umark->coursetype =  mysqli_real_escape_string($link, $coursestate);
        $umark->ca = mysqli_real_escape_string($link, $ca);
        $umark->exam =  mysqli_real_escape_string($link, $exam);
        $umark->examcode = mysqli_real_escape_string($link, $examcode);
        $umark->acadyear = mysqli_real_escape_string($link, $acadyear);
        $umark->semester =  mysqli_real_escape_string($link, $semester);
        $umark->datecreated = mysqli_real_escape_string($link, $datecreated);
        $umark->datemodified = mysqli_real_escape_string($link, $datemodified);

        $matnum  = mysqli_real_escape_string($link, $matnum);
        $coursecode = mysqli_real_escape_string($link, $ccode);
        $acadyear = mysqli_real_escape_string($link, $acadyear);
        $semester =  mysqli_real_escape_string($link, $semester);
        $rs = $umark->insert();
        if ($rs == -1) {
            //update because of duplicate
            $umark->update($matnum, $coursecode, $acadyear, $semester);
            $updated++;
        } else {
            $inserted++;
        }


        // }

    }
    fclose($handle);
}
$_SESSION['error'] = $error;
$_SESSION['errorrecord'] = $errorrecord;

$msg = "Inserted: $inserted  Updated: $updated   Skipped: $skipped Found Errors: $founderrors";
header("location:../dashboard.php?m=uploadmarks&msg=$msg");
exit;
