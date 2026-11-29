<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
ini_set('mysql.connect_timeout', 14400);
ini_set('default_socket_timeout', 14400);
ini_set('max_execution_time', 0);

include('../model/db.uploadmark.php');
include('../model/rcs_config.php');
$umark = new uploadmark();
//print_r($_POST);exit;Array ( [skipexisting] => 1 [btnUploadMarksheet] => Upload Now )
//Array ( [studentsbiodatacsv] => Array ( [name] => sample_students_biodata.csv [type] => text/csv [tmp_name] => /Applications/MAMP/tmp/php/phpJXgihh [error] => 0 [size] => 862 ) )
//Array ( [marksheetcsv] => Array ( [name] => 2021_2022_First_Semester_Results17 (1).csv
//[type] => text/csv
//[tmp_name] => /Applications/MAMP/tmp/php/phpZvwF4R [error] => 0 [size] => 2179529 ) )
if (isset($_POST['btnUploadMarksheet'])) {
    if ($_FILES['marksheetcsv']['type'] != 'text/csv') {
        header('location:../admin.home.php?m=uploadmarks&emsg=File type must be .CSV');
        exit;
    }
    $skipexisting = $_POST['skipexisting']; //don't modify existing

    $handle = fopen($_FILES['marksheetcsv']['tmp_name'], 'r');

    $headers = fgetcsv($handle, 1000, ',');

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
        $matnum = $data[0];
        if ($matnum == 'Student Matricule' || $matnum == 'student matricule' || $matnum == 'StudentMatricule') {
            continue; //row 1 is the title row so skip
        }
        $sn++;
        //if first record column count is not 10 then data file has issues.
        if ($sn == 1 && count($data) != 10) {
            $co = count($data);
            header('location:../admin.home.php?m=uploadmarks&emsg=CSV file being upload has invalid number of columns! '.$co);
            exit;

        }
        $matnum = $data[0];
        $ccode = $data[1];
        $coursestate = $data[2];
        $ca = $data[3];
        $exam = $data[4];
        $examcode = $data[5];
        $acadyear = $data[6];
        $semester = $data[7];//4-20-2--20 12:35   20/04/2022 12:35
        $datecreated = trim($data[8]); //echo $datecreated."<br>";
        $datecreated = substr($datecreated, 6, 4).'-'.substr($datecreated, 3, 2).'-'.substr($datecreated, 0, 2).' '.substr($datecreated, 11, 8);
        $datemodified = trim($data[9]);
        $datemodified =  substr($datemodified, 6, 4).'-'.substr($datemodified, 3, 2).'-'.substr($datemodified, 0, 2).' '.substr($datemodified, 11, 8);

        if (empty($matnum) || empty($ccode)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }
        //echo $datecreated."<br/>";
        //check if matricule is already in database to determine whether to override or skip
        /* $umark->select($matnum,$ccode,$acadyear,$semester);
         if($umark->markid>0){
             $markid = $umark->markid;
             //record exists; update or skipp
             if($skipexisting==1){$skipped++; continue;}
             else{
                 //update now
                  $umark->matnum = mysqli_real_escape_string($link,$matnum);
                  $umark->coursecode = mysqli_real_escape_string($link,$ccode);
                  $umark->coursetype =  mysqli_real_escape_string($link,$coursestate);
                  $umark->ca = mysqli_real_escape_string($link,$ca);
                  $umark->exam =  mysqli_real_escape_string($link,$exam);
                  $umark->examcode = mysqli_real_escape_string($link,$examcode);
                  $umark->acadyear = mysqli_real_escape_string($link,$acadyear);
                     //echo $umark->acadyear; exit;
                  $umark->semester =  mysqli_real_escape_string($link,$semester);
                  $umark->datecreated = mysqli_real_escape_string($link,$datecreated);
                  $umark->datemodified = mysqli_real_escape_string($link,$datemodified);


                  $umark->update($markid); $updated++;
             }
         }else{

             */
        //record doesn't exist, insert and note
        $umark->matnum = mysqli_real_escape_string($link, $matnum);
        $umark->coursecode = mysqli_real_escape_string($link, $ccode);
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
header("location:../admin.home.php?m=uploadmarks&msg=$msg");
exit;
