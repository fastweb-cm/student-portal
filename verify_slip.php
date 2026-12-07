<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

include_once __DIR__ . '/config/rcs_config.php';
require_once __DIR__ . '/controller/slip_verification_controller.php';

$e = static fn ($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');

$code = trim((string) ($_GET['c'] ?? $_GET['code'] ?? $_POST['code'] ?? ''));
$verification = (isset($link) && $link instanceof mysqli && $code !== '')
    ? verifySlipByCode($link, $code)
    : [
        'valid' => false,
        'state' => 'ready',
        'message' => isset($link) && $link instanceof mysqli
            ? 'Enter or scan a result slip verification code to check authenticity.'
            : 'Database connection unavailable.',
        'record' => null,
    ];

$rec = is_array($verification['record'] ?? null) ? $verification['record'] : null;
$isValid = (bool) ($verification['valid'] ?? false);
$state = (string) ($verification['state'] ?? 'ready');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Result Slip Verification</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body { background: #f4f6f9; }
        .verify-card { max-width: 720px; margin: 40px auto; border-radius: 10px; }
    </style>
</head>
<body>
<div class="container">
    <div class="card verify-card shadow-sm border-0">
        <div class="card-header bg-white border-bottom py-3">
            <h4 class="mb-0 font-weight-bold">Result Slip Authenticity Verification</h4>
            <small class="text-muted">HMAC-SHA256 Signature &amp; Academic Record Check</small>
        </div>
        <div class="card-body p-4">
            <form method="get" action="verify_slip.php" class="mb-4">
                <div class="form-row align-items-end">
                    <div class="col-sm-9 mb-2 mb-sm-0">
                        <label for="codeInput" class="font-weight-bold small">Verification Code</label>
                        <input
                            type="text"
                            id="codeInput"
                            name="c"
                            class="form-control text-uppercase"
                            value="<?= $e($code) ?>"
                            placeholder="e.g. S9F2C8A1B4D6E0"
                            required
                        >
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-primary btn-block">Verify</button>
                    </div>
                </div>
            </form>

            <?php if ($state !== 'ready'): ?>
                <div class="alert <?= $isValid ? 'alert-success' : 'alert-danger' ?>" role="alert">
                    <h5 class="alert-heading font-weight-bold mb-1">
                        <?= $isValid ? 'VERIFIED AUTHENTIC SLIP' : 'VERIFICATION FAILED (' . $e(strtoupper($state)) . ')' ?>
                    </h5>
                    <p class="mb-0"><?= $e((string) ($verification['message'] ?? '')) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($rec): ?>
                <table class="table table-bordered table-sm mt-3 mb-0">
                    <tbody>
                        <tr>
                            <th style="width: 35%;">Verification Code</th>
                            <td><code><?= $e((string) ($rec['verification_code'] ?? '')) ?></code></td>
                        </tr>
                        <tr>
                            <th>Matriculation Number</th>
                            <td><strong><?= $e((string) ($rec['matnum'] ?? '')) ?></strong></td>
                        </tr>
                        <tr>
                            <th>Academic Year &amp; Semester</th>
                            <td>
                                <?= $e((string) ($rec['acadyear'] ?? '')) ?> &mdash;
                                <?= $e(slipSemesterLabel((int) ($rec['semester'] ?? 0))) ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Programme / Department</th>
                            <td>
                                <?= $e((string) ($rec['programme'] ?? '')) ?>
                                <?php if (!empty($rec['department'])): ?>
                                    <span class="text-muted">(<?= $e((string) $rec['department']) ?>)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <th>Recorded GPA</th>
                            <td><strong><?= number_format((float) ($rec['gpa'] ?? 0), 2) ?></strong> / 4.00</td>
                        </tr>
                        <tr>
                            <th>Credits (Earned / Attempted)</th>
                            <td>
                                <?= $e((string) ($rec['credits_earned'] ?? '0')) ?> /
                                <?= $e((string) ($rec['credits_attempted'] ?? '0')) ?>
                                (<?= (int) ($rec['courses_count'] ?? 0) ?> courses)
                            </td>
                        </tr>
                        <tr>
                            <th>Issued At (UTC)</th>
                            <td><?= $e((string) ($rec['issued_at'] ?? '')) ?></td>
                        </tr>
                        <tr>
                            <th>Status &amp; Scans</th>
                            <td>
                                <span class="badge <?= ($rec['status'] ?? '') === 'active' ? 'badge-success' : 'badge-danger' ?>">
                                    <?= $e(strtoupper((string) ($rec['status'] ?? 'active'))) ?>
                                </span>
                                <span class="text-muted small ml-2">
                                    Verified <?= (int) ($rec['verified_count'] ?? 0) ?> time(s)
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
