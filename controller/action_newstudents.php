<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$redirecturl = @$_GET['returnurl'];
if (!empty($redirecturl)) {
    $m = $redirecturl;
} else {
    $m = 'students';
}
if ($_POST) {
    $department = @$_POST['department'];
    $school = @$_POST['school'];
    $program = @$_POST['program'];


    $_SESSION['ses_school'] = $school;
    $_SESSION['ses_department'] = $department;
    $_SESSION['ses_program'] = $program;
    $num = @$_POST['num'];
    $_SESSION['ses_num'] = $num;

    if (empty($num)) {
        $num = 50;
    } //number of rows to display

    header("location: ../admin.home.php?m=$m");
    exit;
    //classid
} else {
    header("location: ../admin.home.php?m=$m");
    exit;
}
