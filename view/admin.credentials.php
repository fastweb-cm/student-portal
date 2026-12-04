<?php

declare(strict_types=1);

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$studentcredentials = 0;
if (isset($link) && $link instanceof mysqli) {
    $resSc = @$link->query('SELECT COUNT(*) AS tot FROM tbl_studentcredentials WHERE matnum IS NOT NULL');
    if ($resSc instanceof mysqli_result) {
        $rsc = $resSc->fetch_object();
        $resSc->free();
        if ($rsc) {
            $studentcredentials = (int) ($rsc->tot ?? 0);
        }
    }
}

$errorRecords = (isset($_SESSION['errorrecord']) && is_array($_SESSION['errorrecord'])) ? $_SESSION['errorrecord'] : [];
$errorDetails = (isset($_SESSION['error']) && is_array($_SESSION['error'])) ? $_SESSION['error'] : [];
?>

<script>
    $(function () {
        $(document).on('change', '#studentscredentialscsv', function () {
            var fileName = $(this).val() ? String($(this).val()).split('\\').pop() : 'Choose CSV file';
            $(this).siblings('.custom-file-label').addClass('selected').text(fileName);
        });
    });
</script>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h4 class="card-title mb-1">Upload New Student Login Credentials</h4>
            <p class="text-muted small mb-0">
                Currently: <strong><?= number_format($studentcredentials) ?></strong> Credential(s)
            </p>
        </div>
        <a href="assets/samples/sample_studentcredentials.csv" class="btn btn-outline-primary btn-sm" download>
            Download CSV Template
        </a>
    </div>

    <div class="card-body">

        <div class="border rounded p-3 p-md-4 mb-4 bg-white">
            <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                <h5 class="mb-0 font-weight-bold text-primary">Use .CSV File Only</h5>
                <span class="badge badge-secondary text-muted">One file at a time</span>
            </div>
            <p class="text-muted small mb-3">
                Fill and upload your students' credentials (<code>matnum</code>, <code>email</code>, and <code>telephone</code>). Existing records matching uploaded entries will be updated unless you check <strong>Skip Existing Records</strong>.
            </p>

            <form method="post" enctype="multipart/form-data" action="controller/admin.uploadcredentialscsv.php">
                <div class="form-row">
                    <div class="col-lg-8 col-md-10 col-12 mb-3">
                        <label for="studentscredentialscsv" class="font-weight-bold d-block">Students' Credentials .csv File</label>
                        <div class="custom-file">
                            <input required type="file" accept=".csv,text/csv" class="custom-file-input" id="studentscredentialscsv" name="studentscredentialscsv">
                            <label class="custom-file-label text-truncate" for="studentscredentialscsv">Choose CSV file</label>
                        </div>

                        <div class="custom-control custom-checkbox mt-1">
                            <input type="checkbox" class="custom-control-input" id="skipexisting_cred" name="skipexisting" value="1">
                            <label class="custom-control-label" for="skipexisting_cred">Skip Existing Records</label>
                        </div>
                    </div>
                </div>

                <div class="mt-2">
                    <button type="submit" class="btn btn-success" name="btnUploadStudentCredential" value="Upload Now">
                        Upload Now
                    </button>
                </div>
            </form>
        </div>

        <?php if (!empty($errorRecords)): ?>
            <div class="alert alert-danger mb-0" role="alert">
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
    </div>
</div>
