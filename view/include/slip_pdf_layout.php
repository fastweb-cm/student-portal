<?php

/**
 * Shared Dompdf layout for result slips.
 * Used by view/previewpdfresultslips.php (admin) and view/student.pdfresultslip.php (student)
 * so both always print with the same design.
 *
 * Slip data array ($d) keys:
 *   programme, acadyear, semesterword, fullnames, mat, gender, option,
 *   tel (string|null), logoSrc (string), qrSrc (string|null), vcode (string),
 *   verifyUrl (string|null), caOn (float), examOn (float),
 *   rows  => list of [code, title, type, cv(float), ca(float), exam(float), total(float), grade, creditEarned(float)]
 *   count (int), passed (int), attempted (float), earned (float), gpa (float)
 */

if (!function_exists('slipPdfCss')) {

    function slipPdfE($v): string
    {
        return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
    }

    function slipPdfFmt(float $n): string
    {
        return fmod($n, 1.0) === 0.0 ? (string) (int) $n : (string) $n;
    }

    /**
     * mysqlnd-free DB helpers (no get_result / fetch_all / prepared statements).
     * Values are escaped with real_escape_string and queries run with ->query().
     */
    function slipDbEsc(mysqli $link, $v): string
    {
        return $link->real_escape_string((string) ($v ?? ''));
    }

    function slipDbRows(mysqli $link, string $sql): array
    {
        $out = [];
        $rs = @$link->query($sql);
        if ($rs instanceof mysqli_result) {
            while ($row = $rs->fetch_assoc()) {
                $out[] = $row;
            }
            $rs->free();
        }
        return $out;
    }

    function slipDbRow(mysqli $link, string $sql): ?array
    {
        $rows = slipDbRows($link, $sql);
        return $rows[0] ?? null;
    }

    function slipPdfCss(): string
    {
        return '
@page { margin: 30px 38px; }
body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
table { border-collapse: collapse; }
.slip { width: 100%; }
.slip.brk { page-break-after: always; }

.head { width: 100%; }
.head td { vertical-align: top; }
.uni { font-size: 13px; font-weight: bold; margin: 0 0 5px 0; }
.addr { font-size: 9px; line-height: 1.5; margin: 0; }
.ttl { font-size: 10px; line-height: 1.5; margin: 8px 0 0 0; }
.vcode {
    font-family: DejaVu Sans Mono, monospace;
    font-size: 5.5px;
    line-height: 1.25;
    margin-top: 3px;
    text-align: center;
    white-space: nowrap;
}

.grade { width: 100%; font-size: 8px; }
.grade th, .grade td { border: 1px solid #000; padding: 2px 4px; vertical-align: top; line-height: 1.5; }
.grade th { background: #e9e9e9; text-align: center; font-size: 8px; }

.rule { border-top: 1px solid #000; height: 0; margin: 10px 0; }
.info { width: 100%; }
.info td { padding: 2px 0; font-size: 10px; }

.marks { width: 100%; }
.marks th { background: #e9e9e9; border: 1px solid #000; padding: 5px 4px; font-size: 9px; }
.marks td { border: 1px solid #000; padding: 4px; font-size: 9px; }
.marks td.sum-l { text-align: right; }
.marks td.sum-r { text-align: left; font-weight: bold; }
.legend { font-size: 8px; color: #444; margin-top: 4px; }
.gen { text-align: right; font-size: 8px; margin-top: 6px; }
';
    }

    function slipPdfSlipHtml(array $d, bool $pageBreakAfter): string
    {
        $e = 'slipPdfE';

        // QR + single-line verification code (falls back to the logo)
        $vcode     = trim((string) ($d['vcode'] ?? ''));
        $verifyUrl = trim((string) ($d['verifyUrl'] ?? ''));
        $qrCell    = '';

        if (!empty($d['qrSrc'])) {
            $qrCell = '<img src="' . $e($d['qrSrc']) . '" style="width:90px; height:90px;" />';
            if ($vcode !== '') {
                $codeText = $e($vcode);
                $qrCell .= '<div class="vcode">'
                    . ($verifyUrl !== ''
                        ? '<a href="' . $e($verifyUrl) . '" style="color:#111; text-decoration:none;">' . $codeText . '</a>'
                        : $codeText)
                    . '</div>';
            }
        } elseif (!empty($d['logoSrc'])) {
            $qrCell = '<img src="' . $e($d['logoSrc']) . '" style="width:90px;" />';
        }

        // Course rows
        $rowsHtml = '';
        foreach ($d['rows'] as $r) {
            $rowsHtml .= '<tr>
            <td>' . $e($r[0]) . '</td>
            <td>' . $e($r[1]) . '</td>
            <td align="center">' . $e($r[2]) . '</td>
            <td align="center">' . $e(slipPdfFmt((float) $r[3])) . '</td>
            <td align="right">' . number_format((float) $r[4], 1) . '</td>
            <td align="right">' . number_format((float) $r[5], 1) . '</td>
            <td align="right">' . number_format((float) $r[6], 1) . '</td>
            <td align="center">' . $e($r[7]) . '</td>
            <td align="center">' . $e(slipPdfFmt((float) ($r[8] ?? 0))) . '</td>
        </tr>';
        }

        // Student info row (TEL column only when we have a tel value to show)
        $gender = trim((string) ($d['gender'] ?? ''));
        $option = trim((string) ($d['option'] ?? ''));
        $tel    = isset($d['tel']) ? trim((string) $d['tel']) : null;

        if ($tel !== null) {
            $infoRow = '
            <td style="width:24%;"><b>REG#:</b> ' . $e($d['mat']) . '</td>
            <td style="width:14%;"><b>GENDER:</b> ' . $e($gender !== '' ? $gender : 'N/A') . '</td>
            <td style="width:42%;"><b>OPTION:</b> ' . $e($option !== '' ? $option : 'N/A') . '</td>
            <td style="width:20%;"><b>TEL:</b> ' . $e($tel !== '' ? $tel : 'N/A') . '</td>';
            $nameColspan = 4;
        } else {
            $infoRow = '
            <td style="width:28%;"><b>REG#:</b> ' . $e($d['mat']) . '</td>
            <td style="width:16%;"><b>GENDER:</b> ' . $e($gender !== '' ? $gender : 'N/A') . '</td>
            <td style="width:56%;"><b>OPTION:</b> ' . $e($option !== '' ? $option : 'N/A') . '</td>';
            $nameColspan = 3;
        }

        return '
<div class="slip' . ($pageBreakAfter ? ' brk' : '') . '">
    <table class="head">
        <tr>
            <td style="width:41%;">
                <div class="uni">HIBMAT UNIVERSITY INSTITUTE OF BUEA</div>
                <p class="addr">
                    P.O Box 77, BOKOKO, BUEA<br/>
                    TEL: (237) 3332 24 75 / 3332 25 58<br/>
                    FAX: 3332 25 66
                </p>
                <p class="ttl">
                    <b>RESULT SLIP FOR ' . $e(strip_tags((string) $d['programme'])) . '</b><br/>
                    ACADEMIC YEAR ' . $e($d['acadyear']) . '<br/>
                    ' . $e($d['semesterword']) . '
                </p>
            </td>
            <td style="width:22%; text-align:center; vertical-align:middle;">' . $qrCell . '</td>
            <td style="width:37%;">
                <table class="grade">
                    <tr><th colspan="3">GRADE SYSTEM</th></tr>
                    <tr>
                        <td style="width:30%;"><b>Grade/Point</b></td>
                        <td style="width:30%;"><b>Score</b></td>
                        <td style="width:40%;"><b>Remark</b></td>
                    </tr>
                    <tr>
                        <td>A 4.0GP<br/>B+ 3.5GP<br/>B 3.0GP<br/>C+ 2.5GP<br/>C 2.0GP<br/>D+ 1.5GP<br/>D 1.0GP<br/>F 0.0GP</td>
                        <td>80-100%<br/>70-79%<br/>60-69%<br/>55-59%<br/>50-54%<br/>45-49%<br/>40-44%<br/>00-39%</td>
                        <td>Excellent<br/>Very Good<br/>Good<br/>Fair<br/>Average<br/>Below Avg<br/>Poor<br/>Fail</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div class="rule"></div>
    <table class="info">
        <tr><td colspan="' . $nameColspan . '"><b>STUDENT\'S NAME:</b> ' . $e($d['fullnames']) . '</td></tr>
        <tr>' . $infoRow . '</tr>
    </table>
    <div class="rule"></div>

    <table class="marks">
        <tr>
            <th style="width:12%; text-align:left;">Course Code</th>
            <th style="width:29%; text-align:left;">Course Title</th>
            <th style="width:7%;">Type</th>
            <th style="width:6%;">CV</th>
            <th style="width:10%; text-align:right;">CA /' . $e(slipPdfFmt((float) $d['caOn'])) . '</th>
            <th style="width:11%; text-align:right;">Exam /' . $e(slipPdfFmt((float) $d['examOn'])) . '</th>
            <th style="width:8%; text-align:right;">Total</th>
            <th style="width:8%;">Grade</th>
            <th style="width:9%;">CE</th>
        </tr>
        ' . $rowsHtml . '
        <tr>
            <td colspan="5" class="sum-l" style="border-top:2px solid #000;">Number of Courses Registered:</td>
            <td colspan="4" class="sum-r" style="border-top:2px solid #000;">' . (int) $d['count'] . '</td>
        </tr>
        <tr>
            <td colspan="5" class="sum-l">Number of Courses Passed:</td>
            <td colspan="4" class="sum-r">' . (int) $d['passed'] . '</td>
        </tr>
        <tr>
            <td colspan="5" class="sum-l">Total Credits Attempted:</td>
            <td colspan="4" class="sum-r">' . $e(slipPdfFmt((float) ($d['attempted'] ?? 0))) . '</td>
        </tr>
        <tr>
            <td colspan="5" class="sum-l">Total Credits Earned:</td>
            <td colspan="4" class="sum-r">' . $e(slipPdfFmt((float) ($d['earned'] ?? 0))) . '</td>
        </tr>
        <tr>
            <td colspan="5" class="sum-l"><b>GPA:</b></td>
            <td colspan="4" class="sum-r">' . number_format((float) $d['gpa'], 2) . ' <span class="small">/ 4.00</span></td>
        </tr>
    </table>
    <div class="legend">CV = Credit Value &nbsp;&nbsp; CE = Credit Earned</div>
    <div class="gen">Generated On: ' . date('Y/m/d H:i:s') . '</div>
</div>';
    }

    /** Render all slips (one per page) into a full HTML document. */
    function slipPdfDocument(array $slips): string
    {
        $n = count($slips);
        $body = '';
        foreach ($slips as $i => $d) {
            $body .= slipPdfSlipHtml($d, $i < $n - 1);
        }
        return '<html><head><meta charset="UTF-8"><style>' . slipPdfCss() . '</style></head><body>' . $body . '</body></html>';
    }
}
