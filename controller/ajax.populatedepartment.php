<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if ($_POST) {
    include('../model/rcs_config.php');

    $schoolcode = @strip_tags($_POST['code']);

    if (!empty($schoolcode)) {
        $appendsql = "AND faculty like '%$schoolcode%' ";
    } else {
        $appendsql = '';
    }
    $_SESSION['schoolcode'] = $schoolcode;
    $quer = "select distinct(department) as department from tbl_uploadstudents where 1 $appendsql order by department";
    $rsrcResult = mysqli_query($link, $quer);

    $htmelement = '';
    echo '<option value="">All Departments</option>';
    while ($arrayRow = mysqli_fetch_assoc($rsrcResult)) {

        $strA = $arrayRow['department'];
        $strB = $arrayRow['department'];
        if ($strA == $ses_department) {
            $htmlelement .= '<option value="'.$strA.'" selected="selected">'.$strB.'</option>\n';
        } else {
            $htmlelement .= '<option value="'.$strA.'">'.$strB.'</option>\n';
        }


    }


    echo $htmlelement;

}
