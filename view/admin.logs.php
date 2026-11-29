<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
//inspect session
$ses_category = @$_SESSION['ses_category'];
if (!empty($ses_category)) {
    $appendcategory = " AND a.category='$ses_category'";
}
$ses_startdate = @$_SESSION['ses_startdate'];
$ses_enddate = @$_SESSION['ses_enddate'];

if (!empty($ses_enddate) && !empty($ses_startdate)) {
    $time1 = '00:00:00';
    $time2 = '23:59:59';
    $appendperiod = " AND a.datetime between '$ses_startdate $time1' AND '$ses_enddate $time2'";
} else {
    $appendperiod = '';
}

if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?msg=login required');
    exit;
}

include('model/rcs_config.php');
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">VIEW SYSTEM LOGS</h4>
                </div>
                <div class="card-body">

                    <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=logs">

                        <div class="row">
                            <div class="col-md-4 col-12" style="margin-bottom:3px;">
                                <label style="color:brown; font-weight:bold;">FILTERS</label>
                                <select class="form-control" name="category">
                                    <option value="">- All Categories -</option>
                                    <?php
                                    $sqlcategory = 'select distinct category from tbl_logs where 1';
$resultsc = mysqli_query($link, $sqlcategory);
while ($rsc = mysqli_fetch_object($resultsc)) {
    $fcategory = $rsc->category;
    if ($fcategory == $ses_category) {
        $selected = ' selected="selected" ';
    } else {
        $selected = '';
    }

    echo '<option ' . $selected . '  value="' . $fcategory . '">' . $fcategory . '</option>';
}
?>

                                </select>

                            </div>

                            <div class="col-md-2 col-6">
                                <label><B>Start Date</B></label> <input type="text" class="form-control" placeholder="YYYY-mm-dd" name="startdate" value="<?php if (empty($_SESSION['ses_startdate'])) {
                                    echo date('Y-m-d');
                                } else {
                                    echo $_SESSION['ses_startdate'];
                                } ?>" />
                            </div>

                            <div class="col-md-2 col-6">
                                <label><B>End Date</B></label> <input type="text" placeholder="YYYY-mm-dd" class="form-control" name="enddate" value="<?php if (empty($_SESSION['ses_enddate'])) {
                                    echo date('Y-m-d');
                                } else {
                                    echo $_SESSION['ses_enddate'];
                                } ?>" />
                            </div>


                            <div class="col-md-2 col-12">

                                <button style="margin-top:14px;" type="submit" class="btn btn-outline-primary round  waves-effect waves-light" name="clist" id="clist">Start</button>
                            </div>
                            <?php
                            if (isset($_GET['msg'])) {
                                echo '<div class="col-12 alert alert-primary mb-2" role="alert">
    <strong>' . @$_GET['msg'] . '</strong> 
    </div>';
                            }
?>
                        </div>
                    </form>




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
                                        <th class="col-2">Date Time</th>
                                        <th class="col-2">Category</th>
                                        <th class="col-6">Description</th>
                                        <th class="col-2" title="Initiator of Transaction">UserID</th>


                                    </tr>
                                </thead>
                                <tbody>

                                    <?php
        $query2 = "SELECT a.*,b.tsurname, b.tothernames, b.tusername  FROM tbl_logs a LEFT join teacher b ON (a.userid=b.teacherid) WHERE 1 $appendcategory $appendperiod order by a.datetime desc";
// echo $query2;
$result = mysqli_query($link, $query2);
$numrows = mysqli_num_rows($result);
if ($numrows > 0) {
    for ($i = 0; $i < $numrows; $i++) {
        $rows = mysqli_fetch_object($result);
        $sn = $i + 1;

        $fullname = urldecode($rows->tsurname . ' ' . $rows->tothernames);
        $tusername = urldecode($rows->tusername);
        $datetime = $rows->datetime;
        $fulldatetime = $datetime;
        if (substr($datetime, 0, 10) == date('Y-m-d')) {
            $datetime = substr($datetime, 11, 5);
        }
        $category = $rows->category;
        $description = $rows->description;


        echo '<tr>
                                                        <td title="' . $fulldatetime . '">' . substr($datetime, 0, 16) . '</td>
                                                        <td>' . $category . '</td>
                                                        <td title="' . $description . '">' . $description . '</td>
                                                        <td title="' . $fullname . '">' . $tusername . '</td>                                  
                                                        </tr>';
    }
} else {
    echo '<tr>

                                                        <td colspan="4">****** No matching Log *****</td>
                                                      
                                                      </tr>';
}
?>

                                <tfoot>

                                </tfoot>
                            </table>
                        </div>
                        <p>
                            <?php
                            if (!empty($ses_enddate) && !empty($ses_startdate)) {
                                echo '<span data-toggle="modal" data-target="#deleteLogs" style="color:red;"><i class="fa fa-trash-o"></i> Delete Filtered Logs</span>';
                            }
?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>





<!-- Modal to Delete Something -->
<div class="modal fade text-left" id="deleteLogs" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Warning! Delete Logs?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body" id="deleteContent">
                <p style="color:red;">The filtered logs for the choosen Category and Date Period will be deleted permanently. Do you want to continue?</p>
            </div>
            <div class="modal-footer">
                <p style="color:red;"><a href="controller/admin.deletelogs.php"><button class="btn btn-danger">Delete Now</button></a></p>
            </div>

        </div>
    </div>
</div>
<?php
//start of logs
include('model/db.logs.php');
$logs = new logs();
$logs->category = 'Logs';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = $_SESSION['aid'];
$logs->description = 'View Logs';
$logs->insert();
//end of logs
?>
