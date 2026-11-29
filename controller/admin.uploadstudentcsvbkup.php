<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
include('../model/db.uploadstudent.php');
include('../model/rcs_config.php');
$ustudent = new uploadstudent();
//print_r($_FILES);
//Array ( [studentsbiodatacsv] => Array ( [name] => sample_students_biodata.csv [type] => text/csv [tmp_name] => /Applications/MAMP/tmp/php/phpJXgihh [error] => 0 [size] => 862 ) )
if (isset($_POST['btnUploadStudentBiodata'])) {
    if ($_FILES['studentsbiodatacsv']['type'] != 'text/csv') {
        header('location:../admin.home.php?m=uploadstudents&emsg=File type must be .CSV');
        exit;
    }
    $skipexisting = $_POST['skipexisting']; //don't modify existing

    $handle = fopen($_FILES['studentsbiodatacsv']['tmp_name'], 'r');

    $headers = fgetcsv($handle, 1000, ',');

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
        $studentid = $data[0];
        if ($studentid == 'Student ID' || $studentid == 'student id' || $studentid == 'studentid') {
            continue;
        }
        $sn++;
        $matnum = $data[1];
        $fullname = $data[2];
        $gender = $data[3];
        $dob = $data[4];
        $dob = substr($dob, 6, 4).'-'.substr($dob, 3, 2).'-'.substr($dob, 0, 2);
        $pob = $data[5];
        $regionid = $data[6];
        $divisionid = $data[7];
        $programme = $data[8];
        $department = $data[9];
        $school = $data[10];
        $admissiondate = $data[11];
        $admissiondate = substr($admissiondate, 6, 4).'-'.substr($admissiondate, 3, 2).'-'.substr($admissiondate, 0, 2);

        if (empty($matnum) || empty($fullname)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }

        //check if matricule is already in database to determine whether to override or skip
        $ustudent->selectbymatricule($matnum);
        if ($ustudent->studentid > 0) {
            $studentid = $ustudent->studentid;
            //record exists; update or skipp
            if ($skipexisting == 1) {
                $skipped++;
                continue;
            } else {
                //update now
                $ustudent->fullnames = mysqli_real_escape_string($link, $fullname);
                $ustudent->gender = mysqli_real_escape_string($link, $gender);
                $ustudent->dob =  mysqli_real_escape_string($link, $dob);
                $ustudent->pob = mysqli_real_escape_string($link, $pob);
                $ustudent->regionoforiginid =  mysqli_real_escape_string($link, $regionid);
                $ustudent->divisionoforiginid = mysqli_real_escape_string($link, $divisionid);
                $ustudent->programme =  mysqli_real_escape_string($link, $programme);
                $ustudent->department = mysqli_real_escape_string($link, $department);
                $ustudent->faculty = mysqli_real_escape_string($link, $school);
                $ustudent->admissiondate =  mysqli_real_escape_string($link, $admissiondate);

                $ustudent->update($studentid);
                $updated++;
            }
        } else {
            //record doesn't exist, insert and note
            $ustudent->matriculationno = mysqli_real_escape_string($link, $matnum);
            $ustudent->fullnames = mysqli_real_escape_string($link, $fullname);
            $ustudent->gender = mysqli_real_escape_string($link, $gender);
            $ustudent->dob =  mysqli_real_escape_string($link, $dob);
            $ustudent->pob = mysqli_real_escape_string($link, $pob);
            $ustudent->regionoforiginid =  mysqli_real_escape_string($link, $regionid);
            $ustudent->divisionoforiginid = mysqli_real_escape_string($link, $divisionid);
            $ustudent->programme =  mysqli_real_escape_string($link, $programme);
            $ustudent->department = mysqli_real_escape_string($link, $department);
            $ustudent->faculty = mysqli_real_escape_string($link, $school);
            $ustudent->admissiondate =  mysqli_real_escape_string($link, $admissiondate);
            $ustudent->insert();
            $inserted++;

        }

    }
    fclose($handle);
}
$_SESSION['error'] = $error;
$_SESSION['errorrecord'] = $errorrecord;

$msg = "Inserted: $inserted  Updated: $updated   Skipped: $skipped Found Errors: $founderrors";
header("location:../admin.home.php?m=uploadstudents&msg=$msg");
exit;
