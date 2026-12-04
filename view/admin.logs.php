<?php

declare(strict_types=1);

if (!(((int) ($_SESSION['aid'] ?? 0)) > 0)) {
    header('Location: ../index.php?msg=' . urlencode('login required'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    if (file_exists(__DIR__ . '/../config/rcs_config.php')) {
        include_once __DIR__ . '/../config/rcs_config.php';
    } elseif (file_exists(__DIR__ . '/model/rcs_config.php')) {
        include_once __DIR__ . '/model/rcs_config.php';
    }
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$ses_category = trim((string) ($_SESSION['ses_category'] ?? ''));
$ses_startdate = trim((string) ($_SESSION['ses_startdate'] ?? ''));
$ses_enddate = trim((string) ($_SESSION['ses_enddate'] ?? ''));

$startInputVal = $ses_startdate !== '' ? $ses_startdate : date('Y-m-d');
$endInputVal = $ses_enddate !== '' ? $ses_enddate : date('Y-m-d');

$appendcategory = '';
if ($ses_category !== '' && isset($link) && $link instanceof mysqli) {
    $appendcategory = " AND a.category = '" . $link->real_escape_string($ses_category) . "'";
}

$appendperiod = '';
if ($ses_startdate !== '' && $ses_enddate !== '' && isset($link) && $link instanceof mysqli) {
    $safeStart = $link->real_escape_string($ses_startdate . ' 00:00:00');
    $safeEnd = $link->real_escape_string($ses_enddate . ' 23:59:59');
    $appendperiod = " AND a.datetime BETWEEN '{$safeStart}' AND '{$safeEnd}'";
}

$categories = [];
$logRows = [];

if (isset($link) && $link instanceof mysqli) {
    $resCat = @$link->query('SELECT DISTINCT category FROM tbl_logs WHERE category IS NOT NULL AND category <> "" ORDER BY category ASC');
    if ($resCat instanceof mysqli_result) {
        while ($rsc = $resCat->fetch_object()) {
            $categories[] = (string) ($rsc->category ?? '');
        }
        $resCat->free();
    }

    $query2 = "SELECT a.*, b.tsurname, b.tothernames, b.tusername
               FROM tbl_logs a
               LEFT JOIN teacher b ON a.userid = b.teacherid
               WHERE 1 {$appendcategory} {$appendperiod}
               ORDER BY a.datetime DESC";
    $result = @$link->query($query2);
    if ($result instanceof mysqli_result) {
        while ($rowObj = $result->fetch_object()) {
            $logRows[] = $rowObj;
        }
        $result->free();
    }
}

$formatLogDate = static function (?string $raw): array {
    $val = trim((string) ($raw ?? ''));
    if ($val === '' || str_starts_with($val, '0000-00-00')) {
        return ['display' => '—', 'full' => 'No timestamp recorded'];
    }
    if (str_starts_with($val, date('Y-m-d')) && strlen($val) >= 16) {
        return ['display' => substr($val, 11, 5), 'full' => $val];
    }
    return ['display' => substr($val, 0, 16), 'full' => $val];
};

$flashMsg = isset($_GET['msg']) ? trim((string) $_GET['msg']) : '';
$hasDateRangeFilter = ($ses_startdate !== '' && $ses_enddate !== '');
?>

<!-- Filter Card -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3">
        <h4 class="card-title mb-0">View System Logs</h4>
    </div>

    <div class="card-body">
        <?php if ($flashMsg !== ''): ?>
            <div class="alert alert-primary mb-3" role="alert">
                <strong><?= $e($flashMsg) ?></strong>
            </div>
        <?php endif; ?>

        <form id="form1" name="form1" method="post" action="controller/action_newstudents.php?returnurl=logs">
            <div class="form-row align-items-end">
                <div class="col-lg-4 col-md-6 col-12 mb-3">
                    <label for="log_category" class="font-weight-bold text-brown" style="color: brown;">Category Filter</label>
                    <select id="log_category" class="form-control" name="category">
                        <option value="">- All Categories -</option>
                        <?php foreach ($categories as $fcategory): ?>
                            <option value="<?= $e($fcategory) ?>" <?= $fcategory === $ses_category ? 'selected="selected"' : '' ?>>
                                <?= $e($fcategory) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-3">
                    <label for="startdate" class="font-weight-bold">Start Date</label>
                    <input
                        id="startdate"
                        type="date"
                        class="form-control"
                        name="startdate"
                        value="<?= $e($startInputVal) ?>"
                    >
                </div>

                <div class="col-lg-3 col-md-6 col-12 mb-3">
                    <label for="enddate" class="font-weight-bold">End Date</label>
                    <input
                        id="enddate"
                        type="date"
                        class="form-control"
                        name="enddate"
                        value="<?= $e($endInputVal) ?>"
                    >
                </div>

                <div class="col-lg-2 col-md-6 col-12 mb-3">
                    <button type="submit" class="btn btn-outline-primary btn-block" name="clist" id="clist">
                        Start
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Audit Logs Table Card -->
<div class="card border-0 shadow-sm mb-4" id="cl">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h4 class="card-title mb-0 text-primary font-weight-bold">
            Audit Logs <span class="text-muted small font-weight-normal">(<?= number_format(count($logRows)) ?>)</span>
        </h4>

        <?php if ($hasDateRangeFilter): ?>
            <button type="button" class="btn btn-outline-danger btn-sm" data-toggle="modal" data-target="#deleteLogs">
                <i class="feather icon-trash-2 mr-1"></i> Delete Filtered Logs
            </button>
        <?php endif; ?>
    </div>

    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped table-sm dataex-html5-selectors mb-0" style="font-size: 0.85em;">
                <thead>
                    <tr>
                        <th class="text-nowrap">Date / Time</th>
                        <th class="text-nowrap">Category</th>
                        <th>Description</th>
                        <th class="text-nowrap" title="Initiator of Transaction">User</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($logRows)): ?>
                        <?php foreach ($logRows as $rows): ?>
                            <?php
                            $fullname = trim((string) ($rows->tsurname ?? '') . ' ' . (string) ($rows->tothernames ?? ''));
                            $tusername = trim((string) ($rows->tusername ?? ''));
                            $userLabel = $tusername !== '' ? $tusername : (string) ($rows->userid ?? '—');
                            $dtInfo = $formatLogDate($rows->datetime ?? '');
                            $category = (string) ($rows->category ?? '');
                            $description = (string) ($rows->description ?? '');
                            ?>
                            <tr>
                                <td class="text-nowrap" title="<?= $e($dtInfo['full']) ?>"><?= $e($dtInfo['display']) ?></td>
                                <td class="text-nowrap"><?= $e($category) ?></td>
                                <td title="<?= $e($description) ?>"><?= $e($description) ?></td>
                                <td class="text-nowrap" title="<?= $e($fullname) ?>"><?= $e($userLabel) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                No matching log entries found.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Delete Filtered Logs -->
<div class="modal fade text-left" id="deleteLogs" tabindex="-1" role="dialog" aria-labelledby="deleteLogsLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title text-danger" id="deleteLogsLabel">Warning: Delete Filtered Logs?</h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="deleteContent">
                <p class="text-danger mb-0">
                    The filtered logs for the chosen category and date period will be permanently deleted. Do you want to continue?
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-dismiss="modal">Cancel</button>
                <a href="controller/admin.deletelogs.php" class="btn btn-danger btn-sm">Delete Now</a>
            </div>
        </div>
    </div>
</div>

<?php
if (file_exists(__DIR__ . '/model/db.logs.php')) {
    include_once __DIR__ . '/model/db.logs.php';
    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Logs';
        $logs->datetime = date('Y-m-d H:i:s');
        $logs->userid = $_SESSION['aid'];
        $logs->description = 'View Logs';
        $logs->insert();
    }
}
?>
