<?php

if ($_POST) {
    include("../model/rcs_config.php");
    include("../model/db.restrictedstudents.php");
    $rstud = new restrictedstudents();

    $rsid = (int)@$_POST['rsid'];

    if (!empty($rsid)) {
        //$encodedclassid = base64_encode(encrypt($classid));}
        $rstud->select($rsid);

        $matnum = $rstud->matnum;
        $status = $rstud->status;
        if ($status == 'restricted') {
            $rselected = 'selected="selected" ';
            $uselected = '';
        } else {
            $rselected = '';
            $uselected = 'selected="selected" ';
        }
        $reason = $rstud->reason;
        $datecreated = $rstud->datecreated;
        $datemodified = $rstud->datemodified;

        $form = '<form action="controller/admin.updaterestrictedstudent.php" method="post"><h3>Update student with Matricule: ' . $matnum . '</h3>';
        $form .= '<div class="row">
                <div class="col-md-12 col-12" >
                    <label>Reason</label><textarea class="form-control" name="reason">' . $reason . '</textarea>
                    <input type="hidden" name="rsid" value="' . $rsid . '" />
                </div>
            </div>
            <div class="row">
                <div class="col-md-12 col-12">
                    <label>Status</label>
                    <select name="status" class="form-control">
                            <option value="restricted" ' . $rselected . '>Restricted</option>
                            <option value="uplifted" ' . $uselected . '>Unlifted</option>
                    </select>
                </div>
                
            </div>
            <div class="row">
                <div class="col-md-12 col-12"><input class="btn btn-success mt-2" type="submit" value="Update Now" /></div>
            </div>
            </form>';

        echo $form;
    }
}
