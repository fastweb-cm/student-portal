<?php

session_start();
include('../model/db.logs.php');
$logs = new logs();
$logs->category = 'Logout';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = null; //not yet set
if (!empty($_SESSION['tid'])) {
    $logs->userid = $_SESSION['tid'];
} elseif (!empty($_SESSION['aid'])) {
    $logs->userid = $_SESSION['aid'];
}
$logs->description = 'Successfully Logout';
$logs->insert();

unset($_SESSION['tid']);
unset($_SESSION['sid']);
unset($_SESSION['surname']);
unset($_SESSION['othernames']);
unset($_SESSION['position']);
unset($_SESSION['role']);
$_SESSION = [];

session_destroy();
header('location:../index.php?msg=logout successful');
