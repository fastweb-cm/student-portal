<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if ($_POST) {
    include('../model/rcs_config.php');

    $department = @strip_tags($_POST['code']); // $department = strip_tags($department);

    if (!empty($department)) {
        $appendsql = " AND department like '%$department%' ";
    } else {
        $appendsql = '';
    }
    $quer = "select distinct(programme) as programme from tbl_uploadstudents where 1 $appendsql order by programme";

    $rsrcResult = mysqli_query($link, $quer);

    $htmlelement = '<option value="">All Programmes</option>';

    while ($arrayRow = mysqli_fetch_assoc($rsrcResult)) {

        $strA = $arrayRow['programme'];
        $strB = $arrayRow['programme'];
        if ($strA == $ses_program) {
            $htmlelement .= '<option value="'.$strA.'" selected="selected">'.$strB.'</option>\n';
        } else {
            $htmlelement .= '<option value="'.$strA.'">'.$strB.'</option>\n';
        }


    }


    echo $htmlelement;

}
