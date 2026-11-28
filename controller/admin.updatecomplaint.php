<?php

session_start();
if (empty($_SESSION['aid'])) {
    header("location:../index.php?msg=Session Expired, or Permission denied");
    exit;
}


include('../model/db.studentcomplaints.php');
include("../model/rcs_config.php");

$complaint = new studentcomplaints();
$complaint->select((int)$_POST['complaintid']);
$complaintid = (int)$_POST['complaintid'];

$replymessage = mysqli_real_escape_string($link, $_POST['replymessage']);
$status = mysqli_real_escape_string($link, $_POST['status']);
$replydatetime = date('Y-m-d H:i:s');
$adminid = $_SESSION['aid'];

$complaint->subject =  mysqli_real_escape_string($link, $complaint->subject);
$complaint->description = mysqli_real_escape_string($link, $complaint->description);
$complaint->replymessage = $replymessage;
$complaint->status = $status;
$complaint->replydatetime = $replydatetime;
$complaint->adminid = (int)$adminid;
$complaint->update($complaintid);

//update client by email subsequently - version 2


header("location: ../admin.home.php?m=complaints&msg=Complaints was updated successfully!");
exit;
