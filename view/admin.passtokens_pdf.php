<?php

declare(strict_types=1);

$projectRoot = dirname(__DIR__);
if (is_file($projectRoot . '/bootstrap.php')) {
    require_once $projectRoot . '/bootstrap.php';
}
if (!isset($link) || !($link instanceof mysqli)) {
    foreach ([
        $projectRoot . '/config/rcs_config.php',
        $projectRoot . '/model/rcs_config.php',
    ] as $cfg) {
        if (is_file($cfg)) {
            include_once $cfg;
            break;
        }
    }
}

use App\Auth\AuthManager;
use Dompdf\Dompdf;

$auth = new AuthManager(isset($link) && $link instanceof mysqli ? $link : null);
$auth->ensureSessionStarted();

if (!$auth->gate()->can('system.config')) {
    http_response_code(403);
    echo 'Unauthorized access.';
    exit;
}

foreach ([
    $projectRoot . '/vendor/autoload.php',
    $projectRoot . '/tools/dompdf/autoload.inc.php',
    $projectRoot . '/view/dompdf/autoload.inc.php',
] as $autoload) {
    if (is_file($autoload)) {
        require_once $autoload;
        break;
    }
}

if (!class_exists(Dompdf::class)) {
    http_response_code(500);
    echo 'Dompdf library not found.';
    exit;
}

$batchId = isset($_GET['batch_id']) && is_numeric((string) $_GET['batch_id'])
    ? (int) $_GET['batch_id']
    : 0;

if ($batchId <= 0 || !isset($link) || !($link instanceof mysqli)) {
    http_response_code(400);
    echo 'Invalid pass batch ID.';
    exit;
}

$batch = null;
$stmtB = $link->prepare(
    'SELECT batchid, batch_code, total_passes, expiry_days, generated_at, expires_at, notes
     FROM tbl_pass_batches
     WHERE batchid = ?
     LIMIT 1'
);
if ($stmtB) {
    $stmtB->bind_param('i', $batchId);
    $stmtB->execute();
    $bId = $bTot = $bDays = 0;
    $bCode = $bGen = $bExp = $bNotes = null;
    $stmtB->bind_result($bId, $bCode, $bTot, $bDays, $bGen, $bExp, $bNotes);
    if ($stmtB->fetch() === true) {
        $batch = [
            'batchid' => (int) ($bId ?? 0),
            'batch_code' => (string) ($bCode ?? ''),
            'total_passes' => (int) ($bTot ?? 0),
            'expiry_days' => (int) ($bDays ?? 90),
            'generated_at' => (string) ($bGen ?? ''),
            'expires_at' => (string) ($bExp ?? ''),
            'notes' => (string) ($bNotes ?? ''),
        ];
    }
    $stmtB->close();
}

if (!$batch) {
    http_response_code(404);
    echo 'Pass batch not found.';
    exit;
}

$tokens = [];
$stmtT = $link->prepare(
    'SELECT pass_no, token_code, created_at, expires_at, status
     FROM tbl_pass_tokens
     WHERE batchid = ?
     ORDER BY pass_no ASC'
);
if ($stmtT) {
    $stmtT->bind_param('i', $batchId);
    $stmtT->execute();
    $pNo = 0;
    $pCode = $pCreated = $pExp = $pStatus = null;
    $stmtT->bind_result($pNo, $pCode, $pCreated, $pExp, $pStatus);
    while ($stmtT->fetch() === true) {
        $tokens[] = [
            'pass_no' => (int) ($pNo ?? 0),
            'token_code' => (string) ($pCode ?? ''),
            'created_at' => (string) ($pCreated ?? ''),
            'expires_at' => (string) ($pExp ?? ''),
            'status' => (string) ($pStatus ?? 'unused'),
        ];
    }
    $stmtT->close();
}

$e = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$portalUrl = 'https://portal.hibmat.cm';

$perPage = 33; // 3 columns x 11 rows per A4 sheet
$pages = array_chunk($tokens, $perPage);
$totalPages = max(1, count($pages));

$html = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  @page { size: A4 portrait; margin: 8mm; }
  body { font-family: DejaVu Sans, sans-serif; margin: 0; padding: 0; color: #111; }
  .sheet-header { font-size: 9px; margin-bottom: 5px; border-bottom: 1px solid #333; padding-bottom: 3px; }
  .grid-table { width: 100%; border-collapse: separate; border-spacing: 3mm 2.5mm; table-layout: fixed; }
  .ticket-cell {
    width: 33.33%;
    border: 1px dashed #555;
    padding: 5px 7px;
    vertical-align: top;
    background: #fff;
  }
  .ticket-top { font-size: 7.8px; color: #444; margin-bottom: 2px; }
  .pass-num { font-weight: bold; color: #000; }
  .ticket-url { font-size: 7.4px; color: #1a56db; font-weight: bold; margin-bottom: 3px; }
  .token-box {
    font-family: DejaVu Sans Mono, monospace;
    font-size: 10.5px;
    font-weight: bold;
    letter-spacing: 0.4px;
    padding: 3px 4px;
    margin: 2px 0;
    background: #f5f7fa;
    border: 1px solid #cfd8e3;
    text-align: center;
  }
  .ticket-meta { font-size: 7px; color: #333; line-height: 1.3; white-space: nowrap; }
  .page-break { page-break-after: always; }
</style>
</head>
<body>';

$genDateShort = substr($batch['generated_at'], 0, 10);
$expDateShort = substr($batch['expires_at'], 0, 10);

foreach ($pages as $pageIndex => $pageTokens) {
    $pageNum = $pageIndex + 1;
    $html .= '<div class="sheet-header">';
    $html .= '<strong>HIBMAT Portal Signup Passes</strong> &mdash; Batch: <strong>' . $e($batch['batch_code']) . '</strong>';
    $html .= ' &middot; <span>' . $e($portalUrl) . '</span>';
    if ($batch['notes'] !== '') {
        $html .= ' (' . $e($batch['notes']) . ')';
    }
    $html .= ' &nbsp;|&nbsp; Page ' . $pageNum . ' of ' . $totalPages;
    $html .= '</div>';

    $html .= '<table class="grid-table">';
    $rows = array_chunk($pageTokens, 3);
    foreach ($rows as $rowTokens) {
        $html .= '<tr>';
        for ($col = 0; $col < 3; $col++) {
            if (!isset($rowTokens[$col])) {
                $html .= '<td class="ticket-cell" style="border-style:dotted; border-color:#ccc;">&nbsp;</td>';
                continue;
            }
            $t = $rowTokens[$col];
            $passLabel = '#' . str_pad((string) $t['pass_no'], 3, '0', STR_PAD_LEFT);
            $tGen = substr($t['created_at'], 0, 10) ?: $genDateShort;
            $tExp = substr($t['expires_at'], 0, 10) ?: $expDateShort;

            $html .= '<td class="ticket-cell">';
            $html .= '<div class="ticket-top"><span class="pass-num">Pass ' . $e($passLabel) . '</span> &middot; ' . $e($batch['batch_code']) . '</div>';
            $html .= '<div class="ticket-url"><span class="pass-num">Website URL: </span>' . $e($portalUrl) . '</div>';
            $html .= '<div class="token-box">' . $e($t['token_code']) . '</div>';
            $html .= '<div class="ticket-meta">';
            $html .= 'Generated: <strong>' . $e($tGen) . '</strong> &middot; Expires: <strong>' . $e($tExp) . '</strong>';
            $html .= '</div>';
            $html .= '</td>';
        }
        $html .= '</tr>';
    }
    $html .= '</table>';

    if ($pageIndex < count($pages) - 1) {
        $html .= '<div class="page-break"></div>';
    }
}

$html .= '</body></html>';

$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('PassTokens-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $batch['batch_code']) . '.pdf', ['Attachment' => 0]);
