<?php

declare(strict_types=1);

require_once __DIR__ . '/../model/slip_signature.php';
require_once __DIR__ . '/../model/result_release.php';

if (!function_exists('slipSemesterLabel')) {
    function slipSemesterLabel(int $semester): string
    {
        return match ($semester) {
            1 => 'First Semester',
            2 => 'Second Semester',
            3 => 'Resit Semester',
            default => 'Semester ' . $semester,
        };
    }
}

if (!function_exists('slipComputeGradeFromTotal')) {
    /**
     * @return array{grade:string, gradept:float, creditscale:float, passed:bool}
     */
    function slipComputeGradeFromTotal(float $total): array
    {
        if ($total >= 80) {
            return ['grade' => 'A', 'gradept' => 4.0, 'creditscale' => 1.0, 'passed' => true];
        }
        if ($total >= 70) {
            return ['grade' => 'B+', 'gradept' => 3.5, 'creditscale' => 1.0, 'passed' => true];
        }
        if ($total >= 60) {
            return ['grade' => 'B', 'gradept' => 3.0, 'creditscale' => 1.0, 'passed' => true];
        }
        if ($total >= 55) {
            return ['grade' => 'C+', 'gradept' => 2.5, 'creditscale' => 1.0, 'passed' => true];
        }
        if ($total >= 50) {
            return ['grade' => 'C', 'gradept' => 2.0, 'creditscale' => 1.0, 'passed' => true];
        }
        if ($total >= 45) {
            return ['grade' => 'D+', 'gradept' => 1.5, 'creditscale' => 0.0, 'passed' => false];
        }
        if ($total >= 40) {
            return ['grade' => 'D', 'gradept' => 1.0, 'creditscale' => 0.0, 'passed' => false];
        }
        return ['grade' => 'F', 'gradept' => 0.0, 'creditscale' => 0.0, 'passed' => false];
    }
}

if (!function_exists('issueSlipForStudentPeriod')) {
    /**
     * Computes live marks summary, issues an HMAC-SHA256 signed verification record,
     * and returns slip metadata + QR base64 image.
     *
     * @return array<string, mixed>|null
     */
    function issueSlipForStudentPeriod(
        mysqli $link,
        string $matnum,
        string $acadyear,
        int $semester,
        string $faculty = '',
        string $department = '',
        string $programme = '',
        string $issuedByType = 'system',
        ?string $issuedById = null
    ): ?array {
        $cleanMat = strtoupper(trim($matnum));
        $cleanYear = trim($acadyear);
        if ($cleanMat === '' || $cleanYear === '' || $semester <= 0) {
            return null;
        }

        $safeMat = $link->real_escape_string($cleanMat);
        $safeYear = $link->real_escape_string($cleanYear);
        $safeSem = $link->real_escape_string((string) $semester);

        $marksRows = [];
        $resMarks = @$link->query(
            "SELECT coursecode, coursetype, ca, exam, creditvalue, catotal
             FROM tbl_uploadmarks
             WHERE UPPER(TRIM(matnum)) = UPPER('{$safeMat}')
               AND TRIM(acadyear) = '{$safeYear}'
               AND CAST(semester AS UNSIGNED) = {$semester}
             ORDER BY coursecode ASC"
        );
        if ($resMarks instanceof mysqli_result) {
            while ($m = $resMarks->fetch_object()) {
                $marksRows[] = $m;
            }
            $resMarks->free();
        }

        $totalGradPt = 0.0;
        $totalCreditsAttempted = 0.0;
        $totalCreditsEarned = 0.0;
        $coursesCount = 0;
        $passedCount = 0;
        $normalizedForDigest = [];

        foreach ($marksRows as $rm) {
            $coursecode = strtoupper(trim((string) ($rm->coursecode ?? '')));
            $lkupCv = 6.0;
            if ($coursecode !== '') {
                $safeCode = $link->real_escape_string($coursecode);
                $resTitle = @$link->query("SELECT creditvalue FROM lkup_coursetitle WHERE ccode = '{$safeCode}' LIMIT 1");
                if ($resTitle instanceof mysqli_result) {
                    $rt = $resTitle->fetch_object();
                    $resTitle->free();
                    if ($rt && isset($rt->creditvalue) && is_numeric($rt->creditvalue) && (float) $rt->creditvalue > 0) {
                        $lkupCv = (float) $rt->creditvalue;
                    }
                }
            }

            $markCv = (isset($rm->creditvalue) && $rm->creditvalue !== null && $rm->creditvalue !== '' && is_numeric($rm->creditvalue) && (float) $rm->creditvalue > 0)
                ? (float) $rm->creditvalue
                : null;
            $cv = $markCv ?? $lkupCv;

            $ca = (float) ($rm->ca ?? 0);
            $exam = (float) ($rm->exam ?? 0);
            $total = $ca + $exam;

            $g = slipComputeGradeFromTotal($total);
            $totalGradPt += ($g['gradept'] * $cv);
            $totalCreditsAttempted += $cv;
            $totalCreditsEarned += ($cv * $g['creditscale']);
            $coursesCount++;
            if ($g['passed']) {
                $passedCount++;
            }

            $normalizedForDigest[] = [
                'coursecode' => $coursecode,
                'ca' => $ca,
                'exam' => $exam,
                'total' => $total,
                'creditvalue' => $cv,
                'grade' => $g['grade'],
            ];
        }

        $gpa = $totalCreditsAttempted > 0 ? round($totalGradPt / $totalCreditsAttempted, 2) : 0.0;
        $marksDigest = computeSlipMarksDigest($normalizedForDigest);

        $issued = issueResultSlipVerification($link, [
            'matnum' => $cleanMat,
            'acadyear' => $cleanYear,
            'semester' => $semester,
            'faculty' => $faculty,
            'department' => $department,
            'programme' => $programme,
            'gpa' => $gpa,
            'credits_attempted' => $totalCreditsAttempted,
            'credits_earned' => $totalCreditsEarned,
            'courses_count' => $coursesCount,
            'marks_digest' => $marksDigest,
            'issued_by_type' => $issuedByType,
            'issued_by_id' => $issuedById,
        ]);

        if (!$issued) {
            return null;
        }

        $code = (string) $issued['verification_code'];
        // Keep QR payload short (code is 25 chars -> fits cleanly in QR Version 2-L)
        $qrPngBase64 = generateQrCodePngBase64($code, 128);

        $issued['passed_count'] = $passedCount;
        $issued['qr_src'] = $qrPngBase64;
        return $issued;
    }
}

if (!function_exists('verifySlipByCode')) {
    /**
     * Verifies HMAC signature, revocation status, publication status, and live marks digest.
     *
     * @return array<string, mixed>
     */
    function verifySlipByCode(mysqli $link, string $code): array
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return [
                'valid' => false,
                'state' => 'missing',
                'message' => 'No verification code was provided.',
                'record' => null,
            ];
        }

        $safeCode = $link->real_escape_string($cleanCode);
        $res = @$link->query("SELECT * FROM tbl_result_slip_verifications WHERE verification_code = '{$safeCode}' LIMIT 1");
        $row = ($res instanceof mysqli_result) ? $res->fetch_assoc() : null;
        if ($res instanceof mysqli_result) {
            $res->free();
        }

        if (!$row) {
            return [
                'valid' => false,
                'state' => 'not_found',
                'message' => 'Verification record not found. This slip code does not exist in the system.',
                'record' => null,
            ];
        }

        $payload = (string) ($row['payload'] ?? '');
        $signature = (string) ($row['signature'] ?? '');
        $hmacOk = verifySlipSignature($payload, $signature);

        if (!$hmacOk) {
            return [
                'valid' => false,
                'state' => 'tampered_signature',
                'message' => 'HMAC-SHA256 signature verification FAILED. The slip signature is invalid or has been tampered with.',
                'record' => $row,
            ];
        }

        if ((string) ($row['status'] ?? 'active') === 'revoked') {
            return [
                'valid' => false,
                'state' => 'revoked',
                'message' => 'This result slip has been REVOKED by administration.'
                    . (!empty($row['revoked_reason']) ? ' Reason: ' . (string) $row['revoked_reason'] : ''),
                'record' => $row,
            ];
        }

        // Recompute live marks digest & check publication gate
        $matnum = (string) ($row['matnum'] ?? '');
        $acadyear = (string) ($row['acadyear'] ?? '');
        $semester = (int) ($row['semester'] ?? 0);
        $faculty = (string) ($row['faculty'] ?? '');
        $department = (string) ($row['department'] ?? '');
        $programme = (string) ($row['programme'] ?? '');

        $isPublished = function_exists('isResultSlipPublished')
            ? isResultSlipPublished($link, $acadyear, $semester, $faculty, $department, $programme)
            : true;

        $liveCheck = issueSlipPreviewSnapshot($link, $matnum, $acadyear, $semester);
        $marksMatch = hash_equals(
            strtolower((string) ($row['marks_digest'] ?? '')),
            strtolower((string) ($liveCheck['marks_digest'] ?? ''))
        );
        $gpaMatch = (number_format((float) ($row['gpa'] ?? 0), 2, '.', '') === number_format((float) ($liveCheck['gpa'] ?? 0), 2, '.', ''));

        // Increment verification counter
        $recId = (int) ($row['id'] ?? 0);
        if ($recId > 0) {
            @$link->query(
                "UPDATE tbl_result_slip_verifications
                 SET verified_count = verified_count + 1, last_verified_at = CURRENT_TIMESTAMP
                 WHERE id = {$recId}"
            );
        }

        if (!$marksMatch || !$gpaMatch) {
            return [
                'valid' => false,
                'state' => 'marks_changed',
                'message' => 'Signature is valid, but current database marks or GPA differ from the snapshot recorded when this slip was issued.',
                'record' => $row,
                'live' => $liveCheck,
                'is_published' => $isPublished,
            ];
        }

        if (!$isPublished) {
            return [
                'valid' => false,
                'state' => 'unpublished',
                'message' => 'Signature and marks match, but results for this scope/period are currently NOT published.',
                'record' => $row,
                'live' => $liveCheck,
                'is_published' => false,
            ];
        }

        return [
            'valid' => true,
            'state' => 'authentic',
            'message' => 'Authentic Result Slip verified via HMAC-SHA256 and matched against live academic records.',
            'record' => $row,
            'live' => $liveCheck,
            'is_published' => true,
        ];
    }
}

if (!function_exists('issueSlipPreviewSnapshot')) {
    /**
     * Non-mutating helper to compute current marks digest & GPA for comparison.
     *
     * @return array<string, mixed>
     */
    function issueSlipPreviewSnapshot(mysqli $link, string $matnum, string $acadyear, int $semester): array
    {
        $safeMat = $link->real_escape_string(strtoupper(trim($matnum)));
        $safeYear = $link->real_escape_string(trim($acadyear));

        $marksRows = [];
        $resMarks = @$link->query(
            "SELECT coursecode, ca, exam, creditvalue
             FROM tbl_uploadmarks
             WHERE UPPER(TRIM(matnum)) = UPPER('{$safeMat}')
               AND TRIM(acadyear) = '{$safeYear}'
               AND CAST(semester AS UNSIGNED) = {$semester}
             ORDER BY coursecode ASC"
        );
        if ($resMarks instanceof mysqli_result) {
            while ($m = $resMarks->fetch_object()) {
                $marksRows[] = $m;
            }
            $resMarks->free();
        }

        $totalGradPt = 0.0;
        $totalCreditsAttempted = 0.0;
        $totalCreditsEarned = 0.0;
        $digestRows = [];

        foreach ($marksRows as $rm) {
            $coursecode = strtoupper(trim((string) ($rm->coursecode ?? '')));
            $lkupCv = 6.0;
            if ($coursecode !== '') {
                $safeCode = $link->real_escape_string($coursecode);
                $resTitle = @$link->query("SELECT creditvalue FROM lkup_coursetitle WHERE ccode = '{$safeCode}' LIMIT 1");
                if ($resTitle instanceof mysqli_result) {
                    $rt = $resTitle->fetch_object();
                    $resTitle->free();
                    if ($rt && isset($rt->creditvalue) && is_numeric($rt->creditvalue) && (float) $rt->creditvalue > 0) {
                        $lkupCv = (float) $rt->creditvalue;
                    }
                }
            }
            $markCv = (isset($rm->creditvalue) && $rm->creditvalue !== null && $rm->creditvalue !== '' && is_numeric($rm->creditvalue) && (float) $rm->creditvalue > 0)
                ? (float) $rm->creditvalue
                : null;
            $cv = $markCv ?? $lkupCv;
            $ca = (float) ($rm->ca ?? 0);
            $exam = (float) ($rm->exam ?? 0);
            $total = $ca + $exam;
            $g = slipComputeGradeFromTotal($total);

            $totalGradPt += ($g['gradept'] * $cv);
            $totalCreditsAttempted += $cv;
            $totalCreditsEarned += ($cv * $g['creditscale']);

            $digestRows[] = implode(':', [
                $coursecode,
                number_format($ca, 2, '.', ''),
                number_format($exam, 2, '.', ''),
                number_format($total, 2, '.', ''),
                number_format($cv, 2, '.', ''),
                $g['grade'],
            ]);
        }

        sort($digestRows, SORT_STRING);
        $gpa = $totalCreditsAttempted > 0 ? round($totalGradPt / $totalCreditsAttempted, 2) : 0.0;

        return [
            'gpa' => $gpa,
            'credits_attempted' => round($totalCreditsAttempted, 2),
            'credits_earned' => round($totalCreditsEarned, 2),
            'courses_count' => count($marksRows),
            'marks_digest' => hash('sha256', implode("\n", $digestRows)),
        ];
    }
}
