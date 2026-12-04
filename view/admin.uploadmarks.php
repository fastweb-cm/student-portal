<?php

declare(strict_types=1);

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$totstudents = 0;
$totmarks = 0;
if (isset($link) && $link instanceof mysqli) {
    $resSc = @$link->query('SELECT COUNT(*) AS totmarks, COUNT(DISTINCT matnum) AS totstudents FROM tbl_uploadmarks WHERE matnum IS NOT NULL');
    if ($resSc instanceof mysqli_result) {
        $rsc = $resSc->fetch_object();
        $resSc->free();
        if ($rsc) {
            $totmarks = (int) ($rsc->totmarks ?? 0);
            $totstudents = (int) ($rsc->totstudents ?? 0);
        }
    }
}

$batches = [];
if (isset($link) && $link instanceof mysqli) {
    $resBatch = @$link->query('SELECT DISTINCT uploadbatchno AS batchno FROM tbl_uploadmarks WHERE uploadbatchno IS NOT NULL ORDER BY uploadbatchno DESC');
    if ($resBatch instanceof mysqli_result) {
        while ($rb = $resBatch->fetch_object()) {
            $b = trim((string) ($rb->batchno ?? ''));
            if ($b !== '') {
                $batches[] = $b;
            }
        }
        $resBatch->free();
    }
}

$flashErr = isset($_GET['emsg']) ? trim((string) $_GET['emsg']) : '';
$flashMsg = isset($_GET['msg']) ? trim((string) $_GET['msg']) : '';
$errorRecords = (isset($_SESSION['errorrecord']) && is_array($_SESSION['errorrecord'])) ? $_SESSION['errorrecord'] : [];
$errorDetails = (isset($_SESSION['error']) && is_array($_SESSION['error'])) ? $_SESSION['error'] : [];
?>

<script>
    function deleteMarks() {
        var batchno = ($("#batchno").val() || '').trim();
        var $container = $('#deleteContent').empty();

        if (batchno === '') {
            $container.append($('<h5 class="text-warning mb-0"></h5>').text('No batch was selected.'));
            return;
        }

        var $msg = $('<p class="mb-3"></p>').text('Are you sure you want to delete all marks for Batch Number: ');
        $msg.append($('<strong></strong>').text(batchno));

        var $link = $('<a></a>')
            .addClass('btn btn-danger')
            .attr('href', 'controller/admin.deletebatchno.php?id=' + encodeURIComponent(batchno))
            .text('Confirm Delete');

        $container.append($msg, $link);
    }

    $(function () {
        $(document).on('change', '.custom-file-input', function () {
            var fileName = $(this).val() ? String($(this).val()).split('\\').pop() : 'Choose CSV file';
            $(this).siblings('.custom-file-label').addClass('selected').text(fileName);
        });
    });
</script>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-1">Upload New Marksheet</h4>
            <p class="text-muted small mb-0">
                Currently: <strong><?= number_format($totmarks) ?></strong> Marks &bull; <strong><?= number_format($totstudents) ?></strong> Student(s)
            </p>
        </div>
        <a href="assets/samples/sample_marksheet.csv" class="btn btn-outline-primary btn-sm" download>
            Download CSV Template
        </a>
    </div>

    <div class="card-body">

        <div class="border rounded p-2 mb-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                <h5 class="mb-0 font-weight-bold text-primary">Use .CSV File Only</h5>
                <span class="badge badge-secondary text-muted">One file at a time</span>
            </div>
            <p class="text-muted small mb-3">
                Existing records matching uploaded entries will be updated unless you check <strong>Skip Existing Records</strong>.
            </p>

            <form method="post" enctype="multipart/form-data" action="controller/admin.uploadmarksheetcsv.php">
                <div class="form-row">
                    <div class="col-lg-8 col-md-10 col-12 mb-3">
                        <label for="marksheetcsv" class="font-weight-bold d-block">Marksheet .csv File</label>
                        <div class="custom-file">
                            <input required type="file" accept=".csv,text/csv" class="custom-file-input" id="marksheetcsv" name="marksheetcsv">
                            <label class="custom-file-label text-truncate" for="marksheetcsv">Choose CSV file</label>
                        </div>

                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="skipexisting" name="skipexisting" value="1">
                            <label class="custom-control-label" for="skipexisting">Skip Existing Records</label>
                        </div>
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-success" name="btnUploadMarksheet" value="Upload Now">
                        Upload Now
                    </button>
                </div>
            </form>
        </div>

        <?php if (!empty($errorRecords)): ?>
            <div class="alert alert-danger mb-4" role="alert">
                <h5 class="alert-heading mb-2">CSV File Error Rows</h5>
                <div class="small" style="max-height: 240px; overflow-y: auto;">
                    <?php foreach ($errorRecords as $key => $val): ?>
                        <?php
                        $rowNum = (int) $val + 1;
                        $detail = $errorDetails[$key] ?? '';
                        $detailText = is_array($detail)
                            ? implode('; ', array_map(static fn ($item) => (string) $item, $detail))
                            : (string) $detail;
                        ?>
                        <div class="mb-1">
                            <strong>Row #<?= $rowNum ?>:</strong> <?= $e($detailText) ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="border rounded p-3 p-md-4">
            <h5 class="font-weight-bold text-danger mb-2">Delete a Batch of Marks</h5>
            <p class="text-muted small mb-3">
                Select an upload batch number to permanently remove marks from that batch.
            </p>

            <div class="form-row align-items-center">
                <div class="col-md-6 col-12 mb-2 mb-md-0">
                    <label for="batchno" class="sr-only">Select Batch to Delete</label>
                    <select id="batchno" name="batchno" class="form-control">
                        <option value="">- Select Batch to Delete -</option>
                        <?php foreach ($batches as $batch): ?>
                            <option value="<?= $e($batch) ?>"><?= $e($batch) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6 col-12">
                    <button
                        type="button"
                        class="btn btn-danger"
                        data-toggle="modal"
                        data-target="#deleteMarks"
                        onclick="deleteMarks();"
                    >
                        Delete Marks for Batch
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal to Delete Batch -->
<div class="modal fade text-left" id="deleteMarks" tabindex="-1" role="dialog" aria-labelledby="deleteMarksLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title" id="deleteMarksLabel">Delete All Marks in This Batch?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="deleteContent"></div>
            <div class="modal-footer justify-content-start">
                <p class="text-danger small mb-0">
                    This record will be deleted permanently. It may not delete if it has associated records!
                </p>
            </div>
        </div>
    </div>
</div>
