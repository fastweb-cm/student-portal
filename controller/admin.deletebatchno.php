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

    $deletebatchno = @$_GET['id'];
    //delete the student record
    $deletebatchno = mysqli_real_escape_string($link, $deletebatchno);
    $sqldel = "delete from tbl_uploadmarks where uploadbatchno='$deletebatchno'";
    //echo $sqldel; exit;
    $resultd = mysqli_query($link, $sqldel);

    //start of logs
    include('../model/db.logs.php');
    $logs = new logs();
    $logs->category = 'Batch Marks';
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = $_SESSION['aid'];
    $logs->description = "Marks deleted for batch: $deletebatchno " ;
    $logs->insert();
    //end of logs


    header('location:../admin.home.php?m=uploadmarks&msg=Record was Deleted!');
    exit;
}//if get
else {
    header('location:../admin.home.php?m=uploadmarks');
    exit;

}
