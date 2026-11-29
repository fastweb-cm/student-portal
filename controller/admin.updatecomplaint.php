<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header("location:../index.php?emsg=Session Expired, or Permission denied");
    exit;
}
if ($_GET) {
    include("../model/rcs_config.php");
    include("../model/db.uploadstudent.php");

    $deletestudentid = (int)@$_GET['id'];
    $student = new uploadstudent();

    //delete the student record
    $student->select($deletestudentid);
    $studentname = urldecode($student->fullnames);
    $student->delete($deletestudentid);

    //start of logs
    include("../model/db.logs.php");
    $logs = new logs();
    $logs->category = 'Student';
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = $_SESSION['aid'];
    $logs->description = "Student deleted: $studentname " ;
    $logs->insert();
    //end of logs


    header("location:../admin.home.php?m=students&emsg=Record was Deleted!");
    exit;
}//if get
else {
    header("location:../admin.home.php?m=students");
    exit;

}
ersion 2


header("location: ../admin.home.php?m=complaints&msg=Complaints was updated successfully!");
exit;
