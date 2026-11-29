 <?php
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?emsg=login required');
    exit;
}

$tid = $_SESSION['aid'];
include('model/rcs_config.php');
include('model/db.logs.php');

$sqlstudent = "select a.* from teacher a where teacherid='$tid'";
$resultst = mysqli_query($link, $sqlstudent);
$rst = mysqli_fetch_object($resultst);
$qualification = $rst->qualification;
$positionheld = $rst->positionheld;
$email = $rst->email;
$telephone = $rst->telephone;
$username = $rst->tusername;

$surname = $rst->tsurname;
$othernames = $rst->tothernames;
$teacherid = (int)$rst->teacherid;
$matnum = $rst->tregnum;

?>

 <style>
     label {
         font-weight: bold;
     }
 </style>
 <section id="basic-vertical-layouts">
     <div class="row match-height">
         <div class="col-md-12 col-12">
             <div class="card">
                 <div class="card-header">
                     <h4 class="card-title" style="color:green;">My Profile</h4>
                 </div>
                 <div class="card-content">
                     <div class="card-body">
                         <?php
                        if (isset($_GET['emsg'])) {
                            echo '<div class="alert alert-danger mb-2" role="alert">
                            <strong>' . @$_GET['emsg'] . '</strong>
                            </div>';
                        } elseif (isset($_GET['msg'])) {
                            echo '<div class="alert alert-success mb-2" role="alert">
                            <strong>' . @$_GET['msg'] . '</strong> 
                            </div>';
                        }
?>
                         <form class="form form-vertical" action="controller/admin.modifyprofile.php" method="post">
                             <div class="form-body">
                                 <div class="row">
                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="first-name-vertical">Surname</label>
                                             <input disabled type="text" id="tsurname" class="form-control" value="<?= @$surname ?>" required>

                                         </div>
                                     </div>

                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="first-name-vertical">Othernames</label>
                                             <input disabled type="text" id="othernames" class="form-control" value="<?= @$othernames ?>" required>

                                         </div>
                                     </div>


                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Position Held</label>
                                             <input disabled type="text" id="gender" class="form-control" value="<?= @$positionheld ?>" required>

                                         </div>
                                     </div>

                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="first-name-vertical">Qualification</label>
                                             <input type="text" name="qualification" id="qualification" class="form-control" value="<?= @$qualification ?>" required>

                                         </div>
                                     </div>




                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Email</label>
                                             <input type="text" id="email" name="email" class="form-control" value="<?= @$email ?>">

                                         </div>
                                     </div>

                                     <div class="col-md-4 col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Telephone</label>
                                             <input type="text" id="tel" name="tel" class="form-control" value="<?= @$telephone ?>" required>

                                         </div>
                                     </div>
                                 </div>
                                 <div class="row mt-2 ">
                                     <h4>Login Credentials</h4>
                                 </div>
                                 <div class="row pt-2" style="border:1px solid red;">
                                     <!-- <fieldset>
                                         <legend>Login Credentials</legend> -->

                                     <div class="col-md-6 col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Username</label>
                                             <input name="username" type="text" id="username" class="form-control" value="<?= @$username ?>" required>
                                             <input name="teacherid" value="<?= @$teacherid ?>" type="hidden" />
                                         </div>
                                     </div>
                                     <div class="col-md-6 col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Matricule</label>
                                             <input disabled type="text" id="tel" class="form-control" value="<?= @$matnum ?>" required>

                                         </div>
                                     </div>


                                     <div class="col-md-6 col-12">
                                         <div class="form-group">
                                             <label for="oldpassword">Old Password</label>
                                             <input type="password" name="oldpassword" id="oldpassword" class="form-control" value="" placeholder="Enter Old Password" required>
                                         </div>
                                     </div>
                                     <div class="col-md-6 col-12">
                                         <div class="form-group">
                                             <label for="newpassword">New Password</label>
                                             <input type="password" name="newpassword" id="newpassword" class="form-control" value="" placeholder="Enter New Password" required>
                                         </div>
                                     </div>
                                     <!-- </fieldset> -->


                                     <div class="col-12">
                                         <button type="submit" class="btn btn-danger mr-1 mb-1">Change Password</button>

                                     </div>
                                 </div>
                             </div>
                         </form>
                     </div>
                 </div>
             </div>
         </div>

     </div>
 </section>
 <?php
    $logs = new logs();
$logs->category = 'Student view Profile';
$logs->datetime = date('Y-m-d H:i:s');
$logs->description = $matnum . ' viewed Profile';
$logs->insert();
?>
