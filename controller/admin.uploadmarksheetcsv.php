<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
unset($_SESSION['error']);
unset($_SESSION['errorrecord']);

include('../model/rcs_config.php');
if (isset($_POST['btnUploadMarksheet'])) {
    if ($_FILES['marksheetcsv']['type'] != 'text/csv') {
        header('location:../admin.home.php?m=uploadmarks&emsg=File type must be .CSV');
        exit;
    }

    //get the last batch number.
    $sqllastbatch = 'select max(uploadbatchno) as lastbatchno from tbl_uploadmarks';
    $resultbatch = mysqli_query($link, $sqllastbatch);
    $rb = mysqli_fetch_object($resultbatch);
    if (empty($rb->lastbatchno)) {
        $batchno = date('Y-m-d') . '|1';
    } else {
        $lb = explode('|', $rb->lastbatchno);
        $nextno = $lb[1] + 1;
        $batchno = date('Y-m-d') . '|' . $nextno;
    }

    $skipexisting = $_POST['skipexisting']; //don't modify existing
    $handle = fopen($_FILES['marksheetcsv']['tmp_name'], 'r');
    $headers = fgetcsv($handle, 1000, ',');

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    $unmodified = 0;
    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
        $matnum = $data[0];
        if ($matnum == 'Student Matricule' || $matnum == 'student matricule' || $matnum == 'StudentMatricule') {
            continue; //row 1 is the title row so skip
        }
        $sn++;
        //if first record column count is not 10 then data file has issues.
        if ($sn == 1 && count($data) != 10) {
            $co = count($data);
            header('location:../admin.home.php?m=uploadmarks&emsg=CSV file being upload has invalid number of columns!  (' . $co . ' instead of 10)');
            exit;
        }
        $matnum = $data[0];
        $ccode = $data[1];
        $coursestate = $data[2];
        $ca = $data[3];
        $exam = $data[4];
        $examcode = $data[5];
        $acadyear = $data[6];
        $semester = $data[7]; //4-20-2--20 12:35   20/04/2022 12:35
        $datecreated = trim($data[8]); //echo $datecreated."<br>";
        $datecreated = substr($datecreated, 6, 4) . '-' . substr($datecreated, 3, 2) . '-' . substr($datecreated, 0, 2) . ' ' . substr($datecreated, 11, 8);
        $datemodified = trim($data[9]);
        $datemodified =  substr($datemodified, 6, 4) . '-' . substr($datemodified, 3, 2) . '-' . substr($datemodified, 0, 2) . ' ' . substr($datemodified, 11, 8);

        if (empty($matnum) || empty($ccode)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }
        //record doesn't exist, insert and note
        $matnum = mysqli_real_escape_string($link, $matnum);
        $coursecode = mysqli_real_escape_string($link, $ccode);
        $coursetype =  mysqli_real_escape_string($link, $coursestate);
        $ca = mysqli_real_escape_string($link, $ca);
        $exam =  mysqli_real_escape_string($link, $exam);
        $examcode = mysqli_real_escape_string($link, $examcode);
        $acadyear = mysqli_real_escape_string($link, $acadyear);
        $semester =  mysqli_real_escape_string($link, $semester);
        $datecreated = mysqli_real_escape_string($link, $datecreated);
        $datemodified = mysqli_real_escape_string($link, $datemodified);

        $sql = "INSERT INTO `tbl_uploadmarks`(`matnum`, `coursecode`, `coursetype`, `ca`, `exam`, `examcode`, `acadyear`, `semester`, `datecreated`, `datemodified`, uploadbatchno) 
               VALUES ('$matnum','$coursecode','$coursetype','$ca','$exam','$examcode','$acadyear','$semester','$datecreated','$datemodified','$batchno')";
        $resultinset = mysqli_query($link, $sql);
        if (mysqli_affected_rows($link) == 1) {
            $inserted++;
        } elseif (empty($skipexisting)) {
            //try to update instead
            $sqlupdate = "UPDATE `tbl_uploadmarks` SET `coursetype`='$coursetype',`ca`='$ca',`exam`='$exam',`examcode`='$examcode',`datecreated`='$datecreated',`datemodified`='$datemodified' 
                        WHERE matnum='$matnum' AND coursecode='$coursecode' AND acadyear='$acadyear' AND semester='$semester'";
            $resultup = mysqli_query($link, $sqlupdate);
            if (mysqli_affected_rows($link) == 1) {
                //update batch number then
                $sqlupdatebatch = "UPDATE `tbl_uploadmarks` SET updatebatchno='$batchno'
                            WHERE matnum='$matnum' AND coursecode='$coursecode' AND acadyear='$acadyear' AND semester='$semester'";
                $resultub = mysqli_query($link, $sqlupdatebatch);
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

$msg = "Inserted: $inserted  Updated: $updated  Unmodified: $unmodified Skipped: $skipped Found Errors: $founderrors";
header("location:../admin.home.php?m=uploadmarks&msg=$msg");
exit;
