<?php

//print_r($_POST);
//Array ( [qualification] => IT Expert [email] => admin@yahoo.com
//[tel] => 677556612 [username] => admin [teacherid] => 63
//[oldpassword] => admin [newpassword] => fadd )
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
if ($_POST) {
    include('../model/db.teacher.php');
    include('../model/rcs_config.php');
    $teacher = new teacher();

    $teacherid = (int)$_POST['teacherid'];
    $qualification = mysqli_real_escape_string($link, $_POST['qualification']);
    $email = mysqli_real_escape_string($link, $_POST['email']);
    $tel = mysqli_real_escape_string($link, $_POST['tel']);
    $username = mysqli_real_escape_string($link, $_POST['username']);
    $oldpassword = sha1($_POST['oldpassword']);
    $newpassword = sha1($_POST['newpassword']);

    //select other field before updating
    $teacher->select($teacherid);

    if ($teacher->tpassword != $oldpassword) {
        //old password mismatch
        header('location: ../admin.home.php?m=editprofile&emsg=Operation Fail. Old password was wrong.');
        exit;
    }

    $teacher->qualification = $qualification;
    $teacher->email = $email;
    $teacher->telephone = $tel;
    $teacher->tusername = $username;
    $teacher->tpassword = $newpassword;
    $teacher->update($teacherid);

    header('location: ../admin.home.php?m=editprofile&msg=Update Successful!');
    exit;
} else {
    //no post

    header('location: ../admin.home.php?m=editprofile');
    exit;
}
