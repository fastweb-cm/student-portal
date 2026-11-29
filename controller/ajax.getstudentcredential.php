<style>
    .bold {
        font-weight: bold;
    }
</style>
<script>
    function resetPassword(credentialid1, email1, fullnames1) {
        $("#resultmsg").html('');
        var cid = prompt("Reset student password to ", '123456');
        $('#resetprogress').html('<div class="spinner-border" te role="status"><span class="sr-only">Loading...</span></div>Please Waiting...');
        $.ajax({
            url: 'controller/ajax.resetstudentcredential.php',
            data: {
                credentialid: credentialid1,
                password: cid,
                email: email1,
                fullnames: fullnames1
            },
            type: 'post',
            success: function(data) {
                $("#resultmsg").html(data);
                $('#resetprogress').html('');
            }
        });
    }


    function resendActivationEmail(credentialid1, email1, fullnames1) {
        $("#resultmsg").html('');
        $('#activationprogress').html('<div class="spinner-border" te role="status">&nbsp;<span class="sr-only">Loading...</span></div>Please Wait...');
        $.ajax({
            url: 'controller/ajax.resentactivationemail.php',
            data: {
                credentialid: credentialid1,
                email: email1,
                fullnames: fullnames1
            },
            type: 'post',
            success: function(data) {
                $("#resultmsg").html(data);
                $('#activationprogress').html('');
            }
        });
    }
</script>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

if ($_POST) {
    include('../model/rcs_config.php');

    $studentid = (int)@$_POST['id'];

    if (!empty($studentid)) {
        //$encodedclassid = base64_encode(encrypt($classid));}
        $sql = "SELECT a.credentialid, b.matriculationno as matnum, a.email, a.tel, a.activationcode,a.status, b.fullnames, b.studentid from tbl_studentcredentials a right join tbl_uploadstudents b on (a.matnum=b.matriculationno) where (b.studentid=$studentid) ";

        $result = mysqli_query($link, $sql);
        $r = mysqli_fetch_object($result);

        $credentialid = $r->credentialid;
        if (empty($credentialid)) {
            $cred = 'Create Credential';
        } else {
            $cred = 'Update Credential';
        }
        $matnum = $r->matnum;
        $fullnames = strtoupper(urldecode($r->fullnames));
        $email = $r->email;
        $tel = $r->tel;
        $activationcode = $r->activationcode;
        $status = $r->status;
        $studentdetails = '
        <form action="controller/action.updatestudentcredentials.php" method="post">
<table class="table table-responsive">
  <tr>
    <th colspan="2" style="color:blue;"><span id="resultmsg" style="color:brown; font-weight:bold;"></span></th>
  </tr>
  ' . $img . '
  <tr>
    <td class="bold">Student Name: </td><td>' . $fullnames . '</td>
  </tr>

  <tr>
  <td class="bold">Registration #: </td><td>' . $matnum . '</td>
</tr>

<tr>
<td class="bold">Account Status :</td><td>' . $status . '</td>
</tr>


  <tr>
  <td class="bold">Email: </td><td><input class="form-control" name="email" type="text" value="' . $email . '" required />
  <input type="hidden" name="credentialid"  value="' . $credentialid . '" /></td>
</tr>
<tr>
<td class="bold">Telephone: </td><td><input type="text" class="form-control" name="tel" value="' . $tel . '"</td>
</tr>
<!-- <tr>
<td class="bold" valign="top">Activation Code: </td><td><span type="text" class="form-control" name="activationcode" value="' . $activationcode . '"/></td>
</tr>-->
<tr>
<td class="bold"> </td><td><button name="btncredential" class="btn btn-success">' . $cred . '</button></td>
</tr>
<tr>
';
        if ($credentialid > 0 && $status == 'activate') {
            $studentdetails .= '
    <td class="bold"></td><td><span onclick="resendActivationEmail(' . $credentialid . ',\'' . $email . '\',\'' . $fullnames . '\');" name="btnactivation" class="btn btn-warning">Resend Activation Email</span><span id="activationprogress" style="color:green; font-weight:bold;"></span></td>
    ';
        }

        if ($credentialid > 0 && $status == 'active') {
            $studentdetails .= '
     <td class="bold"></td><td><span onclick="resetPassword(' . $credentialid . ',\'' . $email . '\',\'' . $fullnames . '\');" class="btn btn-danger">Reset Password</span><span id="resetprogress" style="color:green; font-weight:bold;"></span></td>
     ';
        }

        echo '</tr></table>
 </form>
 ';


        echo $studentdetails;

        //classid
    } else {
        echo '***No data  matches this query****';
    }
}


?>
