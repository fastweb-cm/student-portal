<?php

session_start();
if (empty($_SESSION['aid'])) {
    header("location:../index.php?msg=Session Expired, or Permission denied");
    exit;
}
include("../model/rcs_config.php");
unset($_SESSION['error']);
unset($_SESSION['errorrecord']);
if (isset($_POST['btnUploadStudentBiodata'])) {
    if ($_FILES['studentsbiodatacsv']['type'] != 'text/csv') {
        header("location:../admin.home.php?m=uploadstudents&emsg=File type must be .CSV");
        exit;
    }
    $skipexisting = $_POST['skipexisting']; //don't modify existing

    $handle = fopen($_FILES['studentsbiodatacsv']['tmp_name'], "r");

    $headers = fgetcsv($handle, 1000, ",");

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    $unmodified = 0;
    while (($data = fgetcsv($handle, 1000, ",")) !== false) {
        $studentid = $data[0];
        if ($studentid == 'Student ID' || $studentid == 'student id' || $studentid == 'studentid') {
            continue;
        }
        $sn++;

        //if first record column count is not 10 then data file has issues.
        if ($sn == 1 && count($data) != 12) {
            $co = count($data);
            header("location:../admin.home.php?m=uploadstudents&emsg=CSV file being upload has invalid number of columns! (".$co." instead of 12)");
            exit;

        }
        $matnum = $data[1];
        $fullname = $data[2];
        $gender = $data[3];
        $dob = $data[4];
        $dob = substr($dob, 6, 4)."-".substr($dob, 3, 2)."-".substr($dob, 0, 2);
        $pob = $data[5];
        $regionid = $data[6];
        $divisionid = $data[7];
        $programme = $data[8];
        $department = $data[9];
        $school = $data[10];
        $admissiondate = $data[11];
        $admissiondate = substr($admissiondate, 6, 4)."-".substr($admissiondate, 3, 2)."-".substr($admissiondate, 0, 2);

        if (empty($matnum) || empty($fullname)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }
        $matnum = mysqli_real_escape_string($link, $matnum);
        $fullnames = mysqli_real_escape_string($link, $fullname);
        $gender = mysqli_real_escape_string($link, $gender);
        $dob =  mysqli_real_escape_string($link, $dob);
        $pob = mysqli_real_escape_string($link, $pob);
        $regionoforiginid =  mysqli_real_escape_string($link, $regionid);
        $divisionoforiginid = mysqli_real_escape_string($link, $divisionid);
        $programme =  mysqli_real_escape_string($link, $programme);
        $department = mysqli_real_escape_string($link, $department);
        $faculty = mysqli_real_escape_string($link, $school);
        $admissiondate =  mysqli_real_escape_string($link, $admissiondate);

        //insert student
        $sqlinsert = "INSERT INTO `tbl_uploadstudents`( `matriculationno`, `fullnames`, `gender`, `dob`, `pob`, `regionoforiginid`, `divisionoforiginid`, `programme`, `department`, `faculty`, `admissiondate`, `password`) VALUES ('$matnum','$fullnames','$gender','$dob','$pob','$regionoforiginid','$divisionoforiginid','$programme','$department','$faculty','$admissiondate','')";

        $resultin = mysqli_query($link, $sqlinsert);
        if (mysqli_affected_rows($link) == 1) {
            $inserted++;
        } elseif (empty($skipexisting)) {
            //try updating instead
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
header("location:../admin.home.php?m=uploadstudents&msg=$msg");
exit;
