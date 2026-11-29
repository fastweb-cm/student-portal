<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?emsg=Session Expired, or Permission denied');
    exit;
}
if ($_GET) {
    include('../model/rcs_config.php');
    include('../model/db.restrictedstudents.php');

    $deletersid = (int)@$_GET['id'];
    $rstud = new restrictedstudents();

    //delete the student record
    $rstud->select($deletersid);
    $matnum = urldecode($rstud->matnum);
    $rstud->delete($deletersid);

    //start of logs
    include('../model/db.logs.php');
    $logs = new logs();
    $logs->category = 'Student Restriction';
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = $_SESSION['aid'];
    $logs->description = "Student Restriction deleted for : $matnum " ;
    $logs->insert();
    //end of logs


    header('location:../admin.home.php?m=restricted&emsg=Record was Deleted!');
    exit;
}//if get
else {
    header('location:../admin.home.php?m=restricted');
    exit;

}
