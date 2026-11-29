<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
//inspect session

if (!($_SESSION['aid'] > 0)) {
    header('location:../index.php?msg=login required');
    exit;
}

include('model/rcs_config.php');

$sqlconfig = 'select startyear, termid from currentacademicyear where 1 limit 1';
$resultcf = mysqli_query($link, $sqlconfig);
$row = mysqli_fetch_object($resultcf);

$sqlconfig_sync = 'select startyear,endyear, endsemester from lkup_publishresultfilter where 1 limit 1';
$resultsync = mysqli_query($link, $sqlconfig_sync);
$row2 = mysqli_fetch_object($resultsync);
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 class="card-title">Global System Configurations</h4>
                </div>
                <div class="card-body">

                    <div class="accordion" id="accordionExample">


                        <div class="collapse-margin">
                            <div class="card-header" id="dsr" data-toggle="" role="button" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                <span class="lead collapse-title" style="color:blue; font-weight:bold;">
                                    Current Academic Year and Semester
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
                                                            <form class="form" method="post" enctype="multipart/form-data" action="controller/admin.savecurrentacadyear.php">
                                                                <div class="form-body">
                                                                    <div class="row">
                                                                        <div class="col-12">
                                                                            <?php
                                                                            if (isset($_GET['msg'])) {
                                                                                echo '<div class="alert alert-primary mb-2" role="alert">
                                                            <strong>' . @$_GET['msg'] . '</strong> 
                                                            </div>';
                                                                            }
?>
                                                                        </div>

                                                                        <div class="col-md-4 col-12">
                                                                            <div class="form-label-group">
                                                                                <input type="number" id="startyear" class="form-control" placeholder="Start Year" name="startyear" value="<?= @$row->startyear ?>" required="required">
                                                                                <label for="cname">Start Year*</label>
                                                                            </div>
                                                                        </div>


                                                                        <div class="col-md-4 col-12">
                                                                            <div class="form-label-group">
                                                                                <select class="form-control" name="termid">
                                                                                    <option value="">- Select Term -</option>
                                                                                    <option value="1" <?php if (@$row->termid == 1) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>First Semester</option>
                                                                                    <option value="2" <?php if (@$row->termid == 2) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>Second Semester</option>
                                                                                    <option value="3" <?php if (@$row->termid == 3) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>Third Semester</option>
                                                                                </select>
                                                                                <label>Semester*</label>
                                                                            </div>
                                                                        </div>


                                                                    </div>

                                                                    <div class="row">
                                                                        <legend>Sync Mark Filters</legend>
                                                                        <h3>Period to automatically synchronize student marks with Offline Record Server</h3>
                                                                        <div class="col-md-3 col-12">
                                                                            <div class="form-label-group">
                                                                                <input type="number" id="pubstartyear" class="form-control" placeholder="Start Year to sync Marks" name="pubstartyear" value="<?= @$row2->startyear ?>" required="required">
                                                                                <label for="pubstartyear">Publish Marks Start Year*</label>
                                                                            </div>
                                                                        </div>

                                                                        <div class="col-md-3 col-12">
                                                                            <div class="form-label-group">
                                                                                <input type="number" id="pubendyear" class="form-control" placeholder="End Year to sync Marks" name="pubendyear" value="<?= @$row2->endyear ?>" required="required">
                                                                                <label for="pubendyear">Publish Marks End Year*</label>
                                                                            </div>
                                                                        </div>


                                                                        <div class="col-md-3 col-12">
                                                                            <div class="form-label-group">
                                                                                <select class="form-control" name="pubsemester">
                                                                                    <option value="">- Select Semester -</option>
                                                                                    <option value="1" <?php if (@$row2->endsemester == 1) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>First Semester</option>
                                                                                    <option value="2" <?php if (@$row2->endsemester == 2) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>Second Semester</option>
                                                                                    <option value="3" <?php if (@$row2->endsemester == 3) {
                                                                                        echo 'selected="selected" ';
                                                                                    } ?>>Resit Semester</option>
                                                                                </select>
                                                                                <label>Publish upto Semester*</label>
                                                                            </div>
                                                                        </div>
                                                                    </div>


                                                                    <div class="row">

                                                                        <div class="col-12">
                                                                            <button name="btnSaveConfiguration" type="submit" class="btn btn-primary mr-1 mb-1">Update</button>

                                                                        </div>

                                                                        <div class="col-md-12 col-12">
                                                                            <p style="color:red; font-weight:bold;">Students will view the results based on the set academic start year and semester</p>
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
