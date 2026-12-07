<?php

declare(strict_types=1);

if (!isset($link) || !($link instanceof mysqli)) {
    echo '<div class="alert alert-danger">Database connection unavailable.</div>';
    return;
}

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
$highlightBatchId = isset($_GET['batch_id']) && is_numeric((string) $_GET['batch_id'])
    ? (int) $_GET['batch_id']
    : 0;

$batches = [];
$sql = 'SELECT
            b.batchid,
            b.batch_code,
            b.total_passes,
            b.expiry_days,
            b.generated_at,
            b.expires_at,
            b.notes,
            SUM(CASE WHEN t.status = \'used\' THEN 1 ELSE 0 END) AS used_count,
            SUM(CASE WHEN t.status = \'unused\' AND t.expires_at > NOW() THEN 1 ELSE 0 END) AS active_unused_count
        FROM tbl_pass_batches b
        LEFT JOIN tbl_pass_tokens t ON t.batchid = b.batchid
        GROUP BY b.batchid, b.batch_code, b.total_passes, b.expiry_days, b.generated_at, b.expires_at, b.notes
        ORDER BY b.batchid DESC
        LIMIT 50';

$stmt = $link->prepare($sql);
if ($stmt) {
    $stmt->execute();
    $bId = $bTotal = $bDays = $bUsed = $bUnused = 0;
    $bCode = $bGen = $bExp = $bNotes = null;
    $stmt->bind_result($bId, $bCode, $bTotal, $bDays, $bGen, $bExp, $bNotes, $bUsed, $bUnused);
    while ($stmt->fetch() === true) {
        $batches[] = [
            'batchid' => (int) ($bId ?? 0),
            'batch_code' => (string) ($bCode ?? ''),
            'total_passes' => (int) ($bTotal ?? 0),
            'expiry_days' => (int) ($bDays ?? 90),
            'generated_at' => (string) ($bGen ?? ''),
            'expires_at' => (string) ($bExp ?? ''),
            'notes' => (string) ($bNotes ?? ''),
            'used_count' => (int) ($bUsed ?? 0),
            'active_unused_count' => (int) ($bUnused ?? 0),
        ];
    }
    $stmt->close();
}
?>

<section id="pass-tokens-section">
    <div class="row match-height">
        <div class="col-lg-4 col-md-5 col-12 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3">
                    <h4 class="card-title mb-0 font-weight-bold text-primary">Generate Pass Batch</h4>
                </div>
                <div class="card-body">
                    <form action="controller/admin.generatepasstokens.php" method="post">
                        <div class="form-group">
                            <label for="pass_count" class="font-weight-bold">Number of Passes *</label>
                            <input
                                type="number"
                                id="pass_count"
                                name="pass_count"
                                class="form-control"
                                min="1"
                                max="500"
                                value="48"
                                required
                            />
                            <small class="text-muted">Tip: 3 columns &times; 8 rows = 24 cuttable slips per A4 page.</small>
                        </div>

                        <div class="form-group">
                            <label for="expiry_days" class="font-weight-bold">Validity / Expiry (Days) *</label>
                            <input
                                type="number"
                                id="expiry_days"
                                name="expiry_days"
                                class="form-control"
                                min="1"
                                max="365"
                                value="90"
                                required
                            />
                            <small class="text-muted">Default is 90 days from generation.</small>
                        </div>

                        <div class="form-group">
                            <label for="notes" class="font-weight-bold">Batch Label / Notes (Optional)</label>
                            <input
                                type="text"
                                id="notes"
                                name="notes"
                                class="form-control"
                                maxlength="255"
                                placeholder="e.g. Level 200 Accounting Intake"
                            />
                        </div>

                        <button type="submit" class="btn btn-primary btn-block">
                            <i class="feather icon-key mr-1"></i> Generate &amp; Prepare A4 Sheet
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-7 col-12 mb-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0 font-weight-bold">Generated Batches</h4>
                    <span class="badge badge-light border"><?= count($batches) ?> Batches</span>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-sm mb-0">
                            <thead>
                                <tr>
                                    <th>Batch</th>
                                    <th>Passes</th>
                                    <th>Used / Active</th>
                                    <th>Generated</th>
                                    <th>Expires</th>
                                    <th class="text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($batches)): ?>
                                    <?php foreach ($batches as $b): ?>
                                        <?php
                                        $isExpired = strtotime($b['expires_at']) < time();
                                        $rowClass = $b['batchid'] === $highlightBatchId ? 'table-success' : '';
                                        ?>
                                        <tr class="<?= $rowClass ?>">
                                            <td>
                                                <strong><?= $e($b['batch_code']) ?></strong>
                                                <?php if ($b['notes'] !== ''): ?>
                                                    <br><small class="text-muted"><?= $e($b['notes']) ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= (int) $b['total_passes'] ?> <small class="text-muted">(<?= (int) $b['expiry_days'] ?>d)</small></td>
                                            <td>
                                                <span class="badge badge-info"><?= (int) $b['used_count'] ?> used</span>
                                                <span class="badge badge-light border"><?= (int) $b['active_unused_count'] ?> free</span>
                                            </td>
                                            <td class="text-nowrap"><?= $e(substr($b['generated_at'], 0, 16)) ?></td>
                                            <td class="text-nowrap">
                                                <?= $e(substr($b['expires_at'], 0, 10)) ?>
                                                <?php if ($isExpired): ?>
                                                    <span class="badge badge-danger ml-1">Expired</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-right text-nowrap">
    <div class="d-flex flex-column align-items-end" style="gap: 6px;">
        <a
            href="view/admin.passtokens_pdf.php?batch_id=<?= (int) $b['batchid'] ?>"
            target="_blank"
            rel="noopener"
            class="btn btn-sm btn-outline-primary mb-0"
        >
            <i class="feather icon-printer"></i> A4 PDF
        </a>

        <?php if ((int) $b['used_count'] === 0): ?>
            <form
                action="controller/admin.deletepassbatch.php"
                method="post"
                class="m-0"
                onsubmit="return confirm('Delete batch <?= $e($b['batch_code']) ?> and all <?= (int) $b['total_passes'] ?> unused passes? This cannot be undone.');"
            >
                <input type="hidden" name="batch_id" value="<?= (int) $b['batchid'] ?>" />
                <button type="submit" class="btn btn-sm btn-outline-danger mb-0" title="Delete unused batch">
                    <i class="feather icon-trash-2"></i> Delete
                </button>
            </form>
        <?php else: ?>
            <button
                type="button"
                class="btn btn-sm btn-outline-secondary mb-0"
                disabled
                title="Cannot delete a batch that has used passes"
            >
                <i class="feather icon-trash-2"></i> Delete
            </button>
        <?php endif; ?>
    </div>
</td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No pass batches generated yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
