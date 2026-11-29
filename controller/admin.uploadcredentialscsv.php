<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($_SESSION['aid'])) {
    header('location:../index.php?msg=Session Expired, or Permission denied');
    exit;
}
include('../model/rcs_config.php');
unset($_SESSION['error']);
unset($_SESSION['errorrecord']);

if (isset($_POST['btnUploadStudentCredential'])) {
    if ($_FILES['studentscredentialscsv']['type'] != 'text/csv') {
        header('location:../admin.home.php?m=credentials&emsg=File type must be .CSV');
        exit;
    }
    $skipexisting = $_POST['skipexisting']; //don't modify existing

    $handle = fopen($_FILES['studentscredentialscsv']['tmp_name'], 'r');

    $headers = fgetcsv($handle, 1000, ',');

    $sn = 0;
    $updated = 0;
    $inserted = 0;
    $skipped = 0;
    $founderrors = 0;
    $unmodified = 0;
    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
        $credentialid = $data[0];
        if ($credentialid == 'sn' || $credentialid == 'SN') {
            continue;
        }
        $sn++;

        //if first record column count is not 10 then data file has issues.
        if ($sn == 1 && count($data) != 4) {
            $co = count($data);
            header('location:../admin.home.php?m=credentials&emsg=CSV file being upload has invalid number of columns! (' . $co . ' instead of 4)');
            exit;
        }
        $matnum = $data[1];
        $email = $data[2];
        $credentialid = $data[3];

        if (empty($matnum) || empty($email)) {
            $error[] = $data;
            $errorrecord[] = $sn;
            $founderrors++;
        }
        $matnum = mysqli_real_escape_string($link, $matnum);
        $email = mysqli_real_escape_string($link, $email);
        $tel = mysqli_real_escape_string($link, $tel);

        //insert student
        $sqlinsert = "INSERT INTO `tbl_studentcredentials`( `matnum`, `email`, `tel`) VALUES ('$matnum','$email','$tel')";

        $resultin = mysqli_query($link, $sqlinsert);
        if (mysqli_affected_rows($link) == 1) {
            $inserted++;
        } elseif (empty($skipexisting)) {
            //try updating instead
            $sqlupdate = "UPDATE `tbl_studentcredentials` SET `email`='$email',`tel`='$tel' WHERE `matnum`='$matnum'";
            $resultup = mysqli_query($link, $sqlupdate);
            if (mysqli_affected_rows($link) == 1) {
                $updated++;
            } else {
                $unmodified++;
            }
        } else {
            $skipped++;
        }
    }
    fclose($handle);
}
$_SESSION['error'] = $error;
$_SESSION['errorrecord'] = $errorrecord;

$msg = "Inserted: $inserted  Updated: $updated   Unmodified: $unmodified Skipped: $skipped Found Errors: $founderrors";
header("location:../admin.home.php?m=credentials&msg=$msg");
exit;
