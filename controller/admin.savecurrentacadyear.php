<?php

//save global configuration parameters
session_start();
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
include('../model/rcs_config.php');
//start of logs
include('../model/db.logs.php');
$logs = new logs();
$logs->category = 'Year/Term Setup';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = $_SESSION['aid'];
//end of logs

if ($_POST) {
    $startyear = (int)mysqli_real_escape_string($link, $_POST['startyear']);
    $endyear = $startyear + 1;
    $termid = (int)mysqli_real_escape_string($link, $_POST['termid']);

    if ($startyear > 1990 && $termid >= 1 && $termid <= 3) {
        $sqlupdate = "update currentacademicyear set startyear=$startyear, endyear=$endyear, termid=$termid where 1";
        $resultupdate = mysqli_query($link, $sqlupdate);
    } else {

        header('location:../dashboard.php?m=acadtermyear&msg=Could not modify record');
        exit;
    }

    $logs->description = "Academic Year/Term Updated to $startyear/Term:$termid";
    $logs->insert();

    header('location:../dashboard.php?m=acadtermyear&msg=Configurations were modified Successfully');
    exit;
}//if post
else {
    header('location:../dashboard.php?m=acadtermyear');
    exit;

}
