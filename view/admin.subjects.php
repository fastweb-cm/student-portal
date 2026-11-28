<script>
    function deleteSubject(subjid, subjname) {
        var content = '<h4>Are you sure you want to delete the subject record: <b>' + subjname + '</b>?</h4><p><a href="controller/admin.deletesubject.php?id=' + subjid + '"><button class="btn btn-danger">Confirm Delete</button></a></p>';
        $('#deleteContent').html(content);
    }



    function RefreshClass(schoolcode) {
        var schoolcode = schoolcode.value;

        $.ajax({
            url: 'controller/ajax.populateclass.php',
            data: {
                code: schoolcode
            },
            type: 'post',
            success: function(data) {

                $("#classlist").html(data);
            }
        });
    }
</script>
<?php
session_start();
//inspect session
$ses_schoolcode = $_SESSION["schoolcode"];
if (!empty($ses_schoolcode)) {
    $appendschoolcode = " AND a.schoolcode='$ses_schoolcode'";
}

if (!($_SESSION['aid'] > 0)) {
    header("location:../index.php?msg=login required");
    exit;
}

include("model/rcs_config.php");
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">Select School</h4>
                </div>
                <div class="card-body">

                    <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=subjects">

                        <div class="row">
                            <div class="col-md-6 col-9">

                                <select onchange="RefreshClass(this);" class="form-control" name="school">
                                    <option value="">- All School -</option>
                                    <?php
                                    $sqlschool = "select schoolcode, concat(schoolname,' (', schooltype,')') as school from lkup_school";
$resultsc = mysqli_query($link, $sqlschool);
while ($rsc = mysqli_fetch_object($resultsc)) {
    $schoolcode = $rsc->schoolcode;
    if ($schoolcode == $ses_schoolcode) {
        $selected = ' selected="selected" ';
    } else {
        $selected = '';
    }
    $schooldesc = $rsc->school;
    echo '<option ' . $selected . '  value="' . $schoolcode . '">' . $schooldesc . '</option>';
}
?>

                                </select>

                            </div>
                            <div class="col-md-6 col-2">

                                <button type="submit" class="btn btn-outline-primary round  waves-effect waves-light" name="clist" id="clist">Start</button>
                            </div>
                            <?php
                            if (isset($_GET["msg"])) {
                                echo '<div class="col-12 alert alert-primary mb-2" role="alert">
    <strong>' . @$_GET["msg"] . '</strong> 
    </div>';
                            }
?>
                        </div>
                    </form>



                    <div class="accordion" id="accordionExample">

                        <?php
                        if (isset($_GET['id'])) {
                            include("model/db.subject.php");
                            // include("../model/db.classes.php");

                            $sub = new subject();
                            $sub->select($_GET["id"]);
                        }
?>

                        <div class="collapse-margin">
                            <div class="card-header" id="dsr" data-toggle="" role="button" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                <span class="lead collapse-title" style="color:blue; font-weight:bold;">
                                    New/Update Subject
                                </span>
                            </div>
                            <div id="collapseThree" class="" aria-labelledby="headingThree" data-parent="#accordionExample">
                                <div class="card-body">

                                    <section id="frmSubjectReg">
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <form class="form" method="post" enctype="multipart/form-data" action="controller/admin.savesubject.php">
                                                                <div class="form-body">
                                                                    <div class="row">
                                                                        <div class="col-md-6 col-12">
                                                                            <div class="form-label-group">
                                                                                <input type="text" id="subjname" class="form-control" placeholder="Subject Name" name="subjname" value="<?= @$sub->subjname ?>" required="required">
                                                                                <label for="cname">Subject Name*</label>
                                                                                <input type="hidden" name="subjid" value="<?= @$sub->subjid ?>" />
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-4 col-12">
                                                                            <div class="form-label-group">
                                                                                <input type="number" id="cycle" class="form-control" name="cycle" placeholder="Cycle" value="<?php if (!empty($sub->cycle)) {
                                                                                    echo $sub->cycle;
                                                                                } else {
                                                                                    echo '1';
                                                                                } ?>">
                                                                                <label for="cycle">Cycle</label>
                                                                            </div>
                                                                        </div>



                                                                        <div class="col-md-6 col-12">
                                                                            <div class="form-label-group">
                                                                                <textarea name="subjsummary" class="form-control" id="label-textarea" rows="3" placeholder="Subject Summary"><?= @$sub->subjsummary ?></textarea>
                                                                            </div>
                                                                        </div>


                                                                        <div class="col-md-6 col-12">
                                                                            <div class="form-label-group">
                                                                                <select class="form-control" name="schoolcode" required="required">
                                                                                    <option value="">- Select School -</option>
                                                                                    <?php
                                                                                    $sqlschool = "select schoolcode, concat(schoolname,' (', schooltype,')') as school from lkup_school";
$resultsc = mysqli_query($link, $sqlschool);
while ($rsc = mysqli_fetch_object($resultsc)) {
    $schoolcode = $rsc->schoolcode;
    if ($schoolcode == $sub->schoolcode) {
        $selected = ' selected="selected" ';
    } elseif ($schoolcode == $ses_schoolcode) {
        $selected = ' selected="selected" ';
    } else {
        $selected = '';
    }
    $schooldesc = $rsc->school;
    echo '<option ' . $selected . '  value="' . $schoolcode . '">' . $schooldesc . '</option>';
}
?>
                                                                                </select>
                                                                                <label>School*</label>
                                                                            </div>
                                                                        </div>



                                                                        <div class="col-12">
                                                                            <button name="btnSaveSubject" type="submit" class="btn btn-primary mr-1 mb-1"><?php if (!empty($sub->subjid)) {
                                                                                echo 'Update';
                                                                            } else {
                                                                                echo 'Save';
                                                                            } ?></button>
                                                                            <?php
                                                                            if (!empty($sub->subjid)) {
                                                                                echo '<span class="btn btn-default"><a href="?m=subjects">Cancel</a></span>';
                                                                            } else {
                                                                                echo '<button type="reset" class="btn btn-outline-warning mr-1 mb-1">Reset</button>';
                                                                            }
?>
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

                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="column-selectors">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 id="cl" class="card-title" style="color:blue; font-weight:bold;">All Subjects</h4>
                </div>
                <div class="card-content">
                    <div class="card-body card-dashboard">
                        <div class="table-responsive">
                            <table class="table table-striped dataex-html5-selectors">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>Sn</th>
                                        <th>Subject Name</th>
                                        <th>Cycle</th>
                                        <th>Summary</th>
                                        <th>School</th>

                                    </tr>
                                </thead>
                                <tbody>

                                    <?php
                                    $query2 = "SELECT a.*,b.schoolname, b.schooltype  FROM subject a, lkup_school b WHERE (a.schoolcode=b.schoolcode) $appendschoolcode order by a.schoolcode, a.subjname asc";
// echo $query2;
$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {
    for ($i = 0; $i < $numrows; $i++) {
        $rows = mysqli_fetch_object($result);
        $sn = $i + 1;


        $subjid = $rows->subjid;
        $subjname = $rows->subjname;
        $cycle = $rows->cycle;
        $subjsummary = $rows->subjsummary;
        $schoolcode = $rows->schoolcode;
        $schoolname = $rows->schoolname;
        $schooltype = $rows->schooltype;

        echo ' <tr>
                                                        <td> <a href="?m=subjects&id=' . $subjid . '"><i style="color:blue;" class="feather icon-edit"></i></a> |  <i style="color:red;" class="feather icon-trash" data-toggle="modal" data-target="#deleteSubject" onclick="deleteSubject(' . $subjid . ',\'' . $subjname . '\');" ></i></td>
                                                        <td><center>' . $sn . '</center></td>
                                                        <td>' . $subjname . '</td>
                                                        <td><center>' . $cycle . '</center></td>
                                                        <td title="' . $subjsummary . '">' . substr($subjsummary, 0, 50) . '...</td>                                                       
                                                        <td title="' . $schoolname . ' (' . $schooltype . ')">' . $schoolcode . '</td>
                                                      </tr>';
    }
} else {
    echo '<tr>

                                                        <td colspan="8">****** LIST IS EMPTY *****</td>
                                                      
                                                      </tr>';
}
?>

                                <tfoot>
                                    <!-- <tr>
                                                        <th>Action</th>
                                                        <th>Sn</th>
                                                        <th>Student Name</th>
                                                        <th>Reg#</th>
                                                        <th>Class</th>
                                                        <th>Enrolment date</th>
                                                        <th>Gender</th>
                                                        <th>Status</th>
                                                    </tr> -->
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>





<!-- Modal to Delete Something -->
<div class="modal fade text-left" id="deleteSubject" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Do you want to Delete this Record?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" id="deleteContent">

            </div>
            <div class="modal-footer">
                <p style="color:red;">This record will be deleted permanently. It may not delete if it has associated records!</p>
            </div>

        </div>
    </div>
</div>
