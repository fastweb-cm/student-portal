<?php

/**
 * Admin PDF preview of result slips (Dompdf).
 *
 * - Admin only (session aid > 0). No release/publish or restriction gating.
 * - Students come from ?mat=MATRICULATION (one student), else from
 *   $_SESSION['previewsql'], else every student with marks in the term.
 * - Term comes from ?ay= & ?s=, then session (ses_acadyear / ses_semester),
 *   then the currentacademicyear table.
 * - Layout is shared with the student PDF: see slip_pdf_layout.php
 */
session_start();
ini_set('memory_limit', '1024M');
ini_set('max_execution_time', '600');

if ((int) ($_SESSION['aid'] ?? 0) <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('login required'));
    exit;
}

require_once __DIR__ . '/dompdf/autoload.inc.php';
include_once __DIR__ . '/../config/rcs_config.php';
require_once __DIR__ . '/../controller/slip_verification_controller.php';
require_once __DIR__ . '/include/slip_pdf_layout.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$e = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

// ---- Read what we need from the session, then release the lock ----------
$adminId    = (string) $_SESSION['aid'];
$previewSql = (string) ($_SESSION['previewsql'] ?? '');
$sesYear    = trim((string) ($_SESSION['ses_acadyear'] ?? ''));
$sesSem     = (int) ($_SESSION['ses_semester'] ?? 0);
session_write_close();

// ---- Resolve academic year & semester ------------------------------------
$curYear = '';
$curSem  = 1;
$res = @$link->query("SELECT CONCAT(startyear,'/',endyear) AS acadyear, termid AS semester FROM currentacademicyear LIMIT 1");
if ($res instanceof mysqli_result) {
    if ($r = $res->fetch_object()) {
        $curYear = trim((string) $r->acadyear);
        $curSem  = (int) $r->semester;
    }
    $res->free();
}

$acadyear = trim((string) ($_GET['ay'] ?? ''));
if ($acadyear === '') {
    $acadyear = $sesYear !== '' ? $sesYear : $curYear;
}

$semester = (isset($_GET['s']) && is_numeric($_GET['s']) && (int) $_GET['s'] > 0)
    ? (int) $_GET['s']
    : ($sesSem > 0 ? $sesSem : $curSem);

$semesterword = match ($semester) {
    1 => 'First Semester',
    2 => 'Second Semester',
    3 => 'Resit Semester',
    default => 'First Semester',
};

// ---- Load students --------------------------------------------------------
$students = [];
$matParam = trim((string) ($_GET['mat'] ?? ''));

if ($matParam !== '') {
    $students = slipDbRows($link, "SELECT * FROM tbl_uploadstudents WHERE matriculationno = '" . slipDbEsc($link, $matParam) . "'");
} elseif ($previewSql !== '') {
    $rs = $link->query($previewSql);
    if ($rs instanceof mysqli_result) {
        while ($row = $rs->fetch_assoc()) {
            $students[] = $row;
        }
        $rs->free();
    }
}

$studentsSource = $matParam !== '' ? 'mat param' : ($previewSql !== '' ? 'previewsql' : 'none');
if (!$students) {
    $studentsSource = 'fallback (all students with marks in term)';
    $students = slipDbRows(
        $link,
        "SELECT s.* FROM tbl_uploadstudents s
         WHERE s.matriculationno IN (
             SELECT DISTINCT m.matnum FROM tbl_uploadmarks m
             WHERE m.semester = '" . slipDbEsc($link, $semester) . "' AND m.acadyear = '" . slipDbEsc($link, $acadyear) . "'
         )
         ORDER BY s.matriculationno"
    );
}

// ---- Helpers --------------------------------------------------------------
$courseCache = [];
$lookupCourse = static function (string $code) use ($link, &$courseCache): array {
    $cleanCode = strtoupper(trim($code));
    if (isset($courseCache[$cleanCode])) {
        return $courseCache[$cleanCode];
    }

    $out = ['title' => '', 'cv' => 6.0];
    if ($cleanCode !== '') {
        $escExact = slipDbEsc($link, $cleanCode);
        $row = slipDbRow(
            $link,
            "SELECT ctitle, creditvalue FROM lkup_coursetitle
             WHERE UPPER(TRIM(ccode)) = '{$escExact}' LIMIT 1"
        );

        if (!$row) {
            $compactCode = str_replace(' ', '', $cleanCode);
            $escCompact  = slipDbEsc($link, $compactCode);
            $row = slipDbRow(
                $link,
                "SELECT ctitle, creditvalue FROM lkup_coursetitle
                 WHERE REPLACE(UPPER(TRIM(ccode)), ' ', '') = '{$escCompact}' LIMIT 1"
            );
        }

        if ($row) {
            $out['title'] = strtoupper(trim((string) ($row['ctitle'] ?? '')));
            if (is_numeric($row['creditvalue'] ?? null) && (float) $row['creditvalue'] > 0) {
                $out['cv'] = (float) $row['creditvalue'];
            }
        }
    }

    return $courseCache[$cleanCode] = $out;
};

$lookupTel = static function (string $mat) use ($link): string {
    $row = slipDbRow($link, "SELECT tel FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER('" . slipDbEsc($link, $mat) . "') LIMIT 1");
    return trim((string) ($row['tel'] ?? ''));
};

$logoSrc = '';
$logoPath = realpath(__DIR__ . '/../assets/img/huib-logo.png');
if ($logoPath && is_readable($logoPath)) {
    $logoSrc = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));
}

// ---- Collect slip data ----------------------------------------------------
$slips = [];

foreach ($students as $stu) {
    $mat        = (string) ($stu['matriculationno'] ?? '');
    $programme  = (string) ($stu['programme'] ?? '');
    $department = (string) ($stu['department'] ?? '');
    $faculty    = (string) ($stu['faculty'] ?? '');

    $marks = slipDbRows(
        $link,
        "SELECT * FROM tbl_uploadmarks WHERE matnum = '" . slipDbEsc($link, $mat) . "' AND semester = '" . slipDbEsc($link, $semester) . "' AND acadyear = '" . slipDbEsc($link, $acadyear) . "' ORDER BY coursecode"
    );

    if (!$marks) {
        continue;
    }

    $caOn = 30.0;
    foreach ($marks as $m) {
        if (is_numeric($m['catotal'] ?? null) && (float) $m['catotal'] > 0) {
            $caOn = (float) $m['catotal'];
        }
    }

    $rows = [];
    $digest = [];
    $gradePts = 0.0;
    $attempted = 0.0;
    $earned = 0.0;
    $passed = 0;

    foreach ($marks as $m) {
        $code  = strtoupper(trim((string) ($m['coursecode'] ?? '')));
        $info  = $lookupCourse($code);
        $cv    = (is_numeric($m['creditvalue'] ?? null) && (float) $m['creditvalue'] > 0)
            ? (float) $m['creditvalue']
            : $info['cv'];
        $ca    = (float) ($m['ca'] ?? 0);
        $exam  = (float) ($m['exam'] ?? 0);
        $total = $ca + $exam;
        $gr    = slipComputeGradeFromTotal($total);

        $gradePts  += $gr['gradept'] * $cv;
        $attempted += $cv;
        $earned    += $cv * $gr['creditscale'];
        if ($total >= 50) {
            $passed++;
        }

        $digest[] = [
            'coursecode'  => $code,
            'ca'          => $ca,
            'exam'        => $exam,
            'total'       => $total,
            'creditvalue' => $cv,
            'grade'       => $gr['grade'],
        ];
        $rows[] = [$code, $info['title'], (string) ($m['coursetype'] ?? ''), $cv, $ca, $exam, $total, $gr['grade'], $cv * $gr['creditscale']];
    }

    $count = count($rows);
    $gpa = $attempted > 0 ? round($gradePts / $attempted, 2) : 0.0;

    // Verification record + QR (a failure here must never block the PDF)
    $qrSrc = null;
    $vcode = '';
    try {
        $issued = issueResultSlipVerification($link, [
            'matnum'            => $mat,
            'acadyear'          => $acadyear,
            'semester'          => $semester,
            'faculty'           => $faculty,
            'department'        => $department,
            'programme'         => $programme,
            'gpa'               => $gpa,
            'credits_attempted' => round($attempted, 2),
            'credits_earned'    => round($earned, 2),
            'courses_count'     => $count,
            'marks_digest'      => computeSlipMarksDigest($digest),
            'issued_by_type'    => 'admin',
            'issued_by_id'      => $adminId,
        ]);
        $vcode     = (string) ($issued['verification_code'] ?? '');
        $verifyUrl = $vcode !== '' ? buildSlipVerificationUrl($vcode) : '';
        $qrSrc     = $verifyUrl !== '' ? generateQrCodePngBase64($verifyUrl, 160) : null;
    } catch (Throwable $ex) {
        $qrSrc = null;
    }

    $slips[] = [
        'programme'    => $programme,
        'acadyear'     => $acadyear,
        'semesterword' => $semesterword,
        'fullnames'    => strtoupper((string) ($stu['fullnames'] ?? '')),
        'mat'          => $mat,
        'gender'       => strtoupper(trim((string) ($stu['gender'] ?? ''))),
        'option'       => (string) ($stu['option'] ?? ''),
        'tel'          => $lookupTel($mat),
        'logoSrc'      => $logoSrc,
        'qrSrc'        => $qrSrc,
        'vcode'        => $vcode,
        'verifyUrl'   => $verifyUrl,
        'caOn'         => $caOn,
        'examOn'       => 100.0 - $caOn,
        'rows'         => $rows,
        'count'        => $count,
        'passed'       => $passed,
        'attempted'    => $attempted,
        'earned'       => $earned,
        'gpa'          => $gpa,
    ];
}

if (!$slips) {
    echo 'Nothing to render for ' . $e($semesterword) . ' &bull; ' . $e($acadyear) . '.<br/>'
        . 'Students loaded: ' . count($students) . ' (source: ' . $e($studentsSource) . ')<br/>'
        . 'Term used: acadyear="' . $e($acadyear) . '", semester=' . (int) $semester . '<br/>'
        . 'If students loaded is 0, tbl_uploadstudents has no matching rows (check matriculationno values match tbl_uploadmarks.matnum).';
    exit;
}

// ---- Render PDF -----------------------------------------------------------
$options = new Options();
$options->set('isRemoteEnabled', false);
$options->set('chroot', realpath(__DIR__ . '/..'));
$options->set('defaultFont', 'DejaVu Sans');

$dompdf = new Dompdf($options);
$dompdf->loadHtml(slipPdfDocument($slips));
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$name = count($slips) === 1 && $matParam !== ''
    ? 'ResultSlip-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $matParam)
    : 'ResultSlips-' . preg_replace('/[^A-Za-z0-9_-]/', '_', $acadyear) . '-S' . $semester;

$dompdf->stream($name, ['Attachment' => 0]); // 0 = preview in browser, 1 = download
