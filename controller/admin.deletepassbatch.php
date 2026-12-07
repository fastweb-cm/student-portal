<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$adminId = (int) ($_SESSION['aid'] ?? $_SESSION['auth_user_id'] ?? 0);
if ($adminId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('Login required.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=passtokens');
    exit;
}

$batchId = isset($_POST['batch_id']) && is_numeric((string) $_POST['batch_id'])
    ? (int) $_POST['batch_id']
    : 0;

if ($batchId <= 0 || !isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Invalid pass batch selected.'));
    exit;
}

$link->begin_transaction();

try {
    $stmtCheck = $link->prepare(
        'SELECT
            b.batch_code,
            b.total_passes,
            SUM(CASE WHEN t.status = \'used\' THEN 1 ELSE 0 END) AS used_count
         FROM tbl_pass_batches b
         LEFT JOIN tbl_pass_tokens t ON t.batchid = b.batchid
         WHERE b.batchid = ?
         GROUP BY b.batchid, b.batch_code, b.total_passes
         FOR UPDATE'
    );

    if (!$stmtCheck) {
        throw new \RuntimeException('Failed to prepare batch check.');
    }

    $stmtCheck->bind_param('i', $batchId);
    $stmtCheck->execute();
    $batchCode = null;
    $totalPasses = 0;
    $usedCount = 0;
    $stmtCheck->bind_result($batchCode, $totalPasses, $usedCount);
    $found = $stmtCheck->fetch() === true;
    $stmtCheck->close();

    if (!$found || $batchCode === null) {
        $link->rollback();
        header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Pass batch not found.'));
        exit;
    }

    if ((int) $usedCount > 0) {
        $link->rollback();
        header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode("Cannot delete batch {$batchCode} because {$usedCount} pass(es) have already been used."));
        exit;
    }

    // ON DELETE CASCADE on fk_pass_tokens_batch deletes all child tokens automatically
    $stmtDelete = $link->prepare('DELETE FROM tbl_pass_batches WHERE batchid = ? LIMIT 1');
    if (!$stmtDelete) {
        throw new \RuntimeException('Failed to prepare batch delete.');
    }

    $stmtDelete->bind_param('i', $batchId);
    $stmtDelete->execute();
    $stmtDelete->close();

    $link->commit();

    $logs = new logs();
    $logs->category = 'Pass Tokens';
    $logs->description = "Deleted unused pass batch {$batchCode} ({$totalPasses} passes)";
    $logs->datetime = date('Y-m-d H:i:s');
    $logs->userid = $adminId;
    if (property_exists($logs, 'context')) {
        $logs->context = [
            'batch_id' => $batchId,
            'batch_code' => $batchCode,
            'total_passes' => (int) $totalPasses,
        ];
    }
    $logs->insert();

    header('Location: ../dashboard.php?m=passtokens&msg=' . urlencode("Batch {$batchCode} deleted successfully."));
    exit;
} catch (\Throwable $e) {
    $link->rollback();
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Failed to delete pass batch. Please try again.'));
    exit;
}
