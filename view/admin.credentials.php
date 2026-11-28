<?php
$sqlstudentcount = "select count(*) as tot from tbl_studentcredentials where matnum is not NULL";
$resultsc = mysqli_query($link, $sqlstudentcount);
$rsc = mysqli_fetch_object($resultsc);
$studentcredentials = (int)$rsc->tot;
?>
<section id="accordion-with-margin">
    <div class="row">
        <div class="col-sm-12">
            <div class="card collapse-icon accordion-icon-rotate">
                <div class="card-header">
                    <h4 style="color:brown;" class="card-title">Upload New Student Login Credentials (<b><?= @$studentcredentials ?></b> Credentials)</h4>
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
                                    You can download a template from here, and use to fill and upload your students' credentials (matnum, email and telephone). <br />[<a href="assets/samples/sample_studentcredentials.csv">Download Template</a>]
                                    <section id="frmStudentReg">
                                        <div class="row match-height">
                                            <div class="col-12">
                                                <div class="card">

                                                    <div class="card-content">
                                                        <div class="card-body">
                                                            <form class="form" method="post" enctype="multipart/form-data" action="controller/admin.uploadcredentialscsv.php">
                                                                <div class="form-body">
                                                                    <div class="row">
                                                                        <div class="col-md-6 col-6">
                                                                            <div class="form-label-group">
                                                                                <fieldset class="form-group">
                                                                                    <label for="basicInputFile"><b>Students' Credentials .csv File (One file at a time)</a></label>
                                                                                    <div class="custom-file">
                                                                                        <input required type="file" class="custom-file-input" id="studentsbiodatacsv" name="studentscredentialscsv">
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
                                                                        <input type="submit" class="btn btn-success" name="btnUploadStudentCredential" value="Upload Now" />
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

                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
    
</section>
