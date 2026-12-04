<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?msg=' . urlencode('login required'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    include_once __DIR__ . '/../config/rcs_config.php';
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$startyear = '';
$termid = 0;

if (isset($link) && $link instanceof mysqli) {
    $resultcf = @$link->query('SELECT startyear, termid FROM currentacademicyear LIMIT 1');
    if ($resultcf instanceof mysqli_result) {
        $row = $resultcf->fetch_object();
        $resultcf->free();
        if ($row) {
            $startyear = (string) ($row->startyear ?? '');
            $termid = (int) ($row->termid ?? 0);
        }
    }
}

$flashMsg = isset($_GET['msg']) ? trim((string) $_GET['msg']) : '';
$flashErr = isset($_GET['emsg']) ? trim((string) $_GET['emsg']) : '';
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h4 class="card-title mb-0">Global System Configurations</h4>
    </div>

    <div class="card-body">
        <div class="border rounded p-3 p-md-4 bg-white">
            <h5 class="font-weight-bold text-primary mb-3">Current Academic Year and Semester</h5>

            <?php if ($flashErr !== ''): ?>
                <div class="alert alert-danger mb-3" role="alert">
                    <strong><?= $e($flashErr) ?></strong>
                </div>
            <?php elseif ($flashMsg !== ''): ?>
                <div class="alert alert-primary mb-3" role="alert">
                    <strong><?= $e($flashMsg) ?></strong>
                </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" action="controller/admin.savecurrentacadyear.php">
                <div class="form-row align-items-end">
                    <div class="col-lg-4 col-md-6 col-12 mb-3">
                        <label for="startyear" class="font-weight-bold">Start Year *</label>
                        <input
                            type="number"
                            id="startyear"
                            class="form-control"
                            placeholder="e.g. 2026"
                            name="startyear"
                            value="<?= $e($startyear) ?>"
                            required
                        >
                    </div>

                    <div class="col-lg-4 col-md-6 col-12 mb-3">
                        <label for="termid" class="font-weight-bold">Semester *</label>
                        <select id="termid" class="form-control" name="termid" required>
                            <option value="">- Select Term -</option>
                            <option value="1" <?= $termid === 1 ? 'selected="selected"' : '' ?>>First Semester</option>
                            <option value="2" <?= $termid === 2 ? 'selected="selected"' : '' ?>>Second Semester</option>
                            <option value="3" <?= $termid === 3 ? 'selected="selected"' : '' ?>>Third Semester</option>
                        </select>
                    </div>

                    <div class="col-lg-4 col-md-12 col-12 mb-3">
                        <button name="btnSaveConfiguration" type="submit" class="btn btn-primary px-4">
                            Update
                        </button>
                    </div>
                </div>

                <p class="text-danger font-weight-bold small mb-0">
                    Students will view results based on the set academic start year and semester.
                </p>
            </form>
        </div>
    </div>
</div>
