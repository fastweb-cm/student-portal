<script>
    // $(document).ready(function(){
    //     $("#frmDeleteBatch").submit(function(){
    //         if(!confirm("Do you want to continue and delete all records in the upload batch?")){
    //             return false;
    //         }
    //     });
    // })

    function deleteMarks() {
        var batchno = $("#batchno").val();
        var content = '<h4>Are you sure you want to delete all marks for Batch Number : <b>' + batchno + '</b>?</h4><p><a href="controller/admin.deletebatchno.php?id=' + batchno + '"><button class="btn btn-danger">Confirm Delete</button></a></p>';
        if (batchno == '') {
            content = '<h4>** No Batch was selected**</h4>';
        }
        $('#deleteContent').html(content);
    }
</script>

<?php
$sqlstudentcount = "select count(*) as totmarks, count(distinct(matnum)) as totstudents from tbl_uploadmarks where matnum is not NULL";
$resultsc = mysqli_query($link, $sqlstudentcount);
$rsc = mysqli_fetch_object($resultsc);
$totstudents = (int)$rsc->totstudents;
$totmarks = (int)$rsc->totmarks;
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 style="color:brown;" class="card-title">Upload New Marksheet [Currently: <b><?= @$totmarks ?></b> Marks | <b><?= @$totstudents ?></b> Student(s)]</h4>
                </div>
                <div class="card-body">
                    <?php
                    if (isset($_GET["emsg"])) {
                        echo '<div class="alert alert-danger mb-2" role="alert">
    <strong>' . @$_GET["emsg"] . '</strong>
    </div>';
                    } elseif (isset($_GET["msg"])) {
                        echo '<div class="alert alert-success mb-2" role="alert">
    <strong>' . @$_GET["msg"] . '</strong> 
    </div>';
                    }
?>
                    <div class="accordion" id="accordionExample">




                        <div class="collapse-margin">
                            <div class="card-header" id="dsr" data-toggle="" role="button" data-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                                <span class="lead collapse-title" style="color:blue; font-weight:bold;">
                                    Use .CSV file ONLY
                                </span>
                            </div>
                            <div id="collapseThree" class="" aria-labelledby="headingThree" data-parent="#accordionExample">
                                <div class="card-body">
                                    You can download a template from here, and use to fill and upload your marksheets. [<a href="assets/samples/sample_marksheet.csv">Download Template</a>]
                                    <section id="frmStudentReg">
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <form class="form" method="post" enctype="multipart/form-data" action="controller/admin.uploadmarksheetcsv.php">
                                                                <div class="form-body">
                                                                    <div class="row">


                                                                        <div class="col-md-6 col-6">
                                                                            <div class="form-label-group">
                                                                                <fieldset class="form-group">
                                                                                    <label for="basicInputFile"><b>Marksheet .csv File (One file at a time)</a></label>
                                                                                    <div class="custom-file">
                                                                                        <input required type="file" class="custom-file-input" id="marksheetcsv" name="marksheetcsv">
                                                                                        <label class="custom-file-label" for="sphoto">Choose file</label>
                                                                                        <p>
                                                                                            Warning! For existing records, they will be updated.
                                                                                        </p>
                                                                                    </div>

                                                                                </fieldset>
                                                                            </div>

                                                                        </div>
                                                                        <div class="col-md-12 mt-2 col-12">
                                                                            <input type="checkbox" name="skipexisting" value="1" /><label>Skip Existing Records</label>
                                                                        </div>

                                                                    </div>

                                                                </div>
                                                                <div class="row">
                                                                    <div class="col-md-6">
                                                                        <input type="submit" class="btn btn-success" name="btnUploadMarksheet" value="Upload Now" />
                                                                    </div>

                                                                </div>

                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>
                                    <section>
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <?php
                                        //  $_SESSION['error']=$error;
                                        // $_SESSION['errorrecord'] = $errorrecord;
                                        if (!empty($_SESSION["errorrecord"])) {
                                            echo '<div class="row" style="color:red;">
                                         <h3>CSV File Error Rows</h3>
                                            <div class="col-md-12 col-12" style="border:1px solid red;">';

                                            foreach ($_SESSION["errorrecord"] as $key => $val) {
                                                $val = $val + 1; //+1 because of title row
                                                echo '<p><b style="color:blue;">Row#' . $val . '</b>: ';
                                                print_r($_SESSION['error'][$key]);
                                                echo '</p>';
                                            }
                                            echo '</div>

                                             </div>';
                                        }
?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </section>


                                    <section>
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <h3>Delete a Batch of Marks?</h3>
                                                            <div class="col-md-6 col-12">
                                                                <select id="batchno" class="form-control" name="batchno">
                                                                    <?php
        $sqlbatch = "select distinct(uploadbatchno) as batchno from tbl_uploadmarks order by uploadbatchno desc";
$resultb = mysqli_query($link, $sqlbatch);
echo '<option value="">-Select Batch to Delete-</option>';
while ($rb = mysqli_fetch_object($resultb)) {
    $batchno = $rb->batchno;
    echo '<option>' . $batchno . '</option>';
}
?>
                                                                </select>
                                                            </div>
                                                            <div class="col-md-6 col-12">
                                                                <button class="btn btn-danger mt-1" data-toggle="modal" data-target="#deleteMarks" onclick="deleteMarks();">Delete Marks for Batch</button>
                                                            </div>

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






<!-- Modal to Delete Something -->
<div class="modal fade text-left" id="deleteMarks" tabindex="-1" role="dialog" aria-labelledby="myModalLabel33" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="myModalLabel33">Do you want to Delete all Marks in this batch?</h4>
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