<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}

print_r($_POST);
//Array ( [reason] => Fee 20000 [rsid] => 2 [status] => uplifted )
include('../model/db.restrictedstudents.php');
include('../model/rcs_config.php');

$rstud = new restrictedstudents();
$rsid = (int)$_POST['rsid'];
$status = mysqli_real_escape_string($link, $_POST['status']);
$reason = mysqli_real_escape_string($link, $_POST['reason']);
$rstud->select($rsid);

$rstud->status = $status;
$rstud->reason = $reason;
$rstud->datemodified = date('Y-m-d');

$rstud->update($rsid);

header('location:../admin.home.php?m=restricted&msg=Update was successful');
exit;
