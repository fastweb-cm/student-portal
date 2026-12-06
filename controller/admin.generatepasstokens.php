<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';

use App\Auth\AuthManager;

$auth = new AuthManager($link);
$auth->ensureSessionStarted();

$gate = $auth->gate();
if (!$gate->can('system.config')) {
    header('Location: ../dashboard.php?m=profile&emsg=' . urlencode('Access denied.'));
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: ../dashboard.php?m=passtokens');
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$count = (int) ($_POST['pass_count'] ?? 0);
$expiryDays = (int) ($_POST['expiry_days'] ?? 90);
$notes = trim((string) ($_POST['notes'] ?? ''));

if ($count < 1 || $count > 500) {
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Number of passes must be between 1 and 500.'));
    exit;
}

if ($expiryDays < 1 || $expiryDays > 365) {
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Expiry period must be between 1 and 365 days.'));
    exit;
}

if (strlen($notes) > 255) {
    $notes = substr($notes, 0, 255);
}

$userId = (int) ($_SESSION['auth']['credential'] ?? $_SESSION['auth_credential_id'] ?? $_SESSION['aid'] ?? 0) ?: null;
$nowTs = time();
$generatedAt = date('Y-m-d H:i:s', $nowTs);
$expiresAt = date('Y-m-d 23:59:59', $nowTs + ($expiryDays * 86400));
$batchCode = 'BATCH-' . date('ymd', $nowTs) . '-' . strtoupper(bin2hex(random_bytes(2)));

$alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // avoids 0/O/1/I ambiguity when typed by students
$alphaMax = strlen($alphabet) - 1;

$makeTokenCode = static function () use ($alphabet, $alphaMax): string {
    $part = static function (int $len) use ($alphabet, $alphaMax): string {
        $out = '';
        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, $alphaMax)];
        }
        return $out;
    };
    return 'HB-' . $part(4) . '-' . $part(4) . '-' . $part(4);
};

$link->begin_transaction();

try {
    $stmtBatch = $link->prepare(
        'INSERT INTO tbl_pass_batches
         (batch_code, total_passes, expiry_days, generated_at, expires_at, created_by, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    if (!$stmtBatch) {
        throw new RuntimeException('Failed to prepare batch insert.');
    }

    $stmtBatch->bind_param(
        'siissis',
        $batchCode,
        $count,
        $expiryDays,
        $generatedAt,
        $expiresAt,
        $userId,
        $notes
    );
    if (!$stmtBatch->execute()) {
        $stmtBatch->close();
        throw new RuntimeException('Failed to create pass batch.');
    }
    $batchId = (int) $link->insert_id;
    $stmtBatch->close();

    $stmtToken = $link->prepare(
        'INSERT INTO tbl_pass_tokens
         (batchid, pass_no, token_code, token_hash, status, matnum, created_at, expires_at, used_at, used_by_credential_id)
         VALUES (?, ?, ?, ?, \'unused\', NULL, ?, ?, NULL, NULL)'
    );
    if (!$stmtToken) {
        throw new RuntimeException('Failed to prepare token insert.');
    }

    for ($passNo = 1; $passNo <= $count; $passNo++) {
        $inserted = false;
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $code = $makeTokenCode();
            $hash = hash('sha256', strtoupper($code));

            $stmtToken->bind_param('iissss', $batchId, $passNo, $code, $hash, $generatedAt, $expiresAt);
            if ($stmtToken->execute()) {
                $inserted = true;
                break;
            }
            // Retry on rare duplicate token collision (errno 1062)
            if ($link->errno !== 1062) {
                $stmtToken->close();
                throw new RuntimeException('Failed inserting pass token #' . $passNo);
            }
        }
        if (!$inserted) {
            $stmtToken->close();
            throw new RuntimeException('Could not generate unique token after retries.');
        }
    }
    $stmtToken->close();

    $link->commit();

    if (class_exists('logs')) {
        $logs = new logs();
        $logs->category = 'Pass Tokens';
        $logs->datetime = $generatedAt;
        $logs->userid = $userId;
        $logs->description = "Generated batch {$batchCode} ({$count} passes, expires {$expiresAt})";
        $logs->insert();
    }

    header(
        'Location: ../dashboard.php?m=passtokens&batch_id=' . $batchId
        . '&msg=' . urlencode("Generated {$count} pass tokens in batch {$batchCode} (valid for {$expiryDays} days).")
    );
    exit;
} catch (Throwable $e) {
    $link->rollback();
    header('Location: ../dashboard.php?m=passtokens&emsg=' . urlencode('Could not generate pass batch: ' . $e->getMessage()));
    exit;
}
