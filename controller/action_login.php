<?php

//action_login.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if ($_POST) {
    include('../model/db.logs.php');
    $logs = new logs();
    $logs->category = 'Login';
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = null; //not yet set

    $username = trim($_POST['username']);
    $pwd = trim($_POST['pwd']);

    if (empty($_POST['role'])) {
        $role = 'Admin';
    }
    if (empty($username)) {
        header('location:../index.php?emsg=Fill a username');
        $logs->description = 'Failed. Username not filled';
        $logs->insert();
        exit;
    }
    if (empty($pwd)) {
        header("location:../index.php?username=$username&emsg=Fill your password");
        $logs->description = 'Failed. User password not filled';
        $logs->insert();
        exit;
    }

    //check captcha
    //print_r($_SESSION);
    //print_r($_POST); exit;
    if ($_SESSION['captcha'] != $_POST['captcha']) {
        header("location:../index.php?username=$username&emsg=Invalid Captcha");
        exit;
    }
    //echo 'im here'; exit;

    include('class_lib.php');
    $login = new Login();

    $a = $login->Authenticate($username, $pwd, $role);

    if ($a) {
        //check if this user can login from canlogin field
        if ($login->canlogin == 0 || empty($login->canlogin)) {
            //redirect out. this user is disabled by admin

            $logs->description = 'Failed. Account does not have permission to login';
            $logs->userid = $login->teacherid;
            $logs->insert();
            header("location:../index.php?emsg=You don't have permission to Login. Contact System Administrator!");
            exit;
        }


        //create session variables with info in $login
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $logs->userid = $login->teacherid; //set teacherid as userid in log
        $logs->description = 'Successful. Login as '.$role;
        $logs->insert();



        $_SESSION['tid'] = $login->teacherid;
        $_SESSION['sid'] = $login->studentid;
        $_SESSION['surname'] = $login->surname;
        $_SESSION['othernames'] = $login->othernames;
        $_SESSION['position'] = $login->position;
        $_SESSION['role'] = $role;
        $_SESSION['encryptid'] = $login->encryptid;



        if ($role == 'Admin' && $login->teacherid > 0) {
            $_SESSION['aid'] = $login->teacherid;
        } else {
            $_SESSION['aid'] = 0;
        }


        switch ($role) {
            case 'Student':
                $_SESSION['cid'] = 0;
                header('location:students/studenthome.php');
                break;
            case 'Teacher':
                $_SESSION['cid'] = $login->teacherid;
                header('location:../teacher.home.php');
                break;
            case 'Admin':
                $_SESSION['cid'] = 0;
                header('location:../admin.home.php');
                break;

        }
    } else {

        $logs->description = "Fail. Invalid Credentials Username: $username";
        $logs->insert();
        header('location:../index.php?emsg=Wrong login information. Try again or see administrator');
        exit;

    }




} else {
    header('location:../index.php?loginrequest=1');
    exit;

}
