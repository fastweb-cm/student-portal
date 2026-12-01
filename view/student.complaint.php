 <?php
   // session_start();
    if (!($_SESSION['auth']['credential'] > 0)) {
        header("location:../index.php?emsg=login required");
        exit;
    }

    $matnum = $_SESSION['auth']['matnum'];
    include("resultsadmin/model/rcs_config.php");
    if (isset($_GET['id'])) {
        //get details for this complaintid for editing
        $viewcomplaintid = $_GET['id'];
        $sqlcomplaints = "select * from tbl_studentcomplaints where complaintid=$viewcomplaintid AND matnum='$matnum'  AND (startyear=(select startyear from currentacademicyear)) AND (semester=(select termid from currentacademicyear)) ";

        $resultcom = mysqli_query($link, $sqlcomplaints);
        $rcom = mysqli_fetch_object($resultcom);

        $fsubject = $rcom->subject;
        $fdescription = $rcom->description;
        $fcomplaintid = (int)$rcom->complaintid;
    }
    ?>
 <script>
     function deleteComplaint(complaintid) {
         if (confirm("Do you want to delete the complaint?")) {
             window.location.href = "controller/student.deletecomplaint.php?id=" + complaintid;
         } else {
             return false;
         }
     }

     function cancelComplaint(complaintid) {
         if (confirm("Do you want to Cancel this complaint?")) {
             window.location.href = "controller/student.cancelcomplaint.php?id=" + complaintid;
         } else {
             return false;
         }
     }


     function editComplaint(complaintid) {

         window.location.href = "student.home.php?m=complaint&id=" + complaintid;

     }

     function populateStudentComplaint(complaintid, matnum1) {
         $.ajax({
             url: 'controller/ajax.getcomplaintdetails.php',
             data: {
                 id: complaintid,
                 matnum: matnum1
             },
             type: 'post',
             success: function(data) {

                 $("#viewComplaintContent").html(data);
             }
         });

     }
 </script>
 <section id="basic-vertical-layouts">
     <div class="row match-height">
         <div class="col-md-6 col-12">
             <div class="card">
                 <div class="card-header">
                     <h4 class="card-title" style="color:green;">Complaint Form (<a title="Start a New Complaint" href="student.home.php?m=complaint">+ New</a>)</h4>
                 </div>
                 <div class="card-content">
                     <div class="card-body">
                         <?php
                            if (isset($_GET["emsg"])) {
                                echo '<div class="alert alert-danger mb-2" role="alert">
                            <strong>' . @$_GET["emsg"] . '</strong>
                            </div>';
                            } else if (isset($_GET["msg"])) {
                                echo '<div class="alert alert-success mb-2" role="alert">
                            <strong>' . @$_GET["msg"] . '</strong> 
                            </div>';
                            }
                            ?>
                         <form class="form form-vertical" action="controller/student.sendcomplaint.php" method="post">
                             <div class="form-body">
                                 <div class="row">
                                     <div class="col-12">
                                         <div class="form-group">
                                             <label for="first-name-vertical">Subject*</label>
                                             <input type="text" id="first-name-vertical" class="form-control" name="subject" value="<?= @$fsubject ?>" placeholder="Subject of the Complaint" required>
                                             <input type="hidden" name="complaintid" value="<?= @$fcomplaintid ?>" />
                                         </div>
                                     </div>
                                     <div class="col-12">
                                         <div class="form-group">
                                             <label for="email-id-vertical">Complaint Details*</label>
                                             <textarea rows="5" id="complaintdetails" class="form-control" name="complaintdetails" placeholder="Complaint Details" required><?= @$fdescription ?></textarea>
                                         </div>
                                     </div>

                                     <div class="col-12">
                                         <button type="submit" class="btn btn-success mr-1 mb-1"><?php if (empty($fcomplaintid)) {
                                                                                                        echo 'Submit';
                                                                                                    } else {
                                                                                                        echo 'Update';
                                                                                                    } ?></button>
                                         <button type="reset" class="btn btn-outline-warning mr-1 mb-1">Reset</button>
                                     </div>
                                 </div>
                             </div>
                         </form>
                     </div>
                 </div>
             </div>
         </div>
         <div class="col-md-6 col-12">
             <div class="card" style="background:#c6ebf7;">
                 <div class="card-header">
                     <h4 class="card-title" style="color:brown;">Current Semester Complaints</h4>
                 </div>
                 <div class="card-content">
                     <div class="card-body">
                         <div class="table-responsive">
                             <table class="table table-striped mb-0" style="font-size:0.8em;">
                                 <thead>
                                     <tr>
                                         <th scope="col">Action</th>
                                         <th scope="col">Date Submitted</th>
                                         <th scope="col">Subject</th>
                                         <th scope="col">Description</th>
                                         <th scope="col">Status</th>
                                     </tr>
                                 </thead>
                                 <tbody>
                                     <?php
                                        $sqlmycomplaints = "select * from tbl_studentcomplaints where (matnum='$matnum') AND (startyear=(select startyear from currentacademicyear)) AND (semester=(select termid from currentacademicyear)) order by datetimesubmitted desc";
                                        //echo $sqlmycomplaints;
                                        $resultcomp = mysqli_query($link, $sqlmycomplaints);
                                        if (mysqli_num_rows($resultcomp) > 0) {
                                            while ($rc = mysqli_fetch_object($resultcomp)) {
                                                $complaintid = $rc->complaintid;
                                                $subject = $rc->subject;
                                                $description = $rc->description;
                                                $datetimesubmitted = substr($rc->datetimesubmitted, 0, 16);
                                                $replydatetime = substr($rc->replydatetime, 0, 16);
                                                $status = $rc->status;
                                                $replymsg = $rc->replymessage;
                                                $adminid = $rc->adminid;

                                                $edit = '<i onclick="editComplaint(' . $complaintid . ')" title="Edit Complaint" style="color:blue;" class="feather icon-edit"></i>&nbsp;';
                                                $del = '<i onclick="deleteComplaint(' . $complaintid . ');" title="Delete Complaint" style="color:red;" class="feather icon-trash-2"></i>&nbsp;';
                                                $view = '<i title="View Complaint" style="color:green;" class="feather icon-zoom-in"  data-toggle="modal" data-target="#viewComplaint" onclick="populateStudentComplaint(' . $complaintid . ',\'' . $matnum . '\');"></i>&nbsp;';
                                                $cancel = '<i onclick="cancelComplaint(' . $complaintid . '); " title="Cancel this Complaint. It is my error." style="color:brown;" class="feather icon-x-circle"></i>&nbsp;';


                                                if ($status != 'Pending') {
                                                    $del = '';
                                                    $edit = '';
                                                }

                                                if ($status != 'Being Treated') {
                                                    $cancel = '';
                                                }


                                                echo ' <tr>
                                            <th scope="col" style="font-size:1.2em;">' . $view . $edit . $del .  $cancel . '</th>
                                            <td>' . $datetimesubmitted . '</td>
                                            <td>' . $subject . '</td>
                                            <td title="' . $description . '">' . substr($description, 0.50) . '...</td>
                                            <td>' . $status . '</td>
                                        </tr>';
                                            }
                                        } else {
                                            echo '<tr><td colspan="5" style="font-weight:bold; color:green;">**** No Complaint ****</td></tr>';
                                        }
                                        ?>

                                 </tbody>
                             </table>
                         </div>
                     </div>
                 </div>
             </div>
         </div>
     </div>
 </section>




 <!--modal to view student-->
 <div class="modal fade text-left" id="viewComplaint" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
     <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
         <div class="modal-content">
             <div class="modal-header">
                 <h4 class="modal-title" id="myModalLabel33">View Complaint Details</h4>
                 <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                     <span aria-hidden="true">&times;</span>
                 </button>
             </div>
             <form action="#">
                 <div class="modal-body" id="viewComplaintContent">

                 </div>
                 <!-- <div class="modal-footer">
                                                                <button type="button" class="btn btn-primary" data-dismiss="modal">Login</button>
                                                            </div> -->
             </form>
         </div>
     </div>
 </div>