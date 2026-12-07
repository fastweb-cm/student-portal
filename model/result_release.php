<?php

declare(strict_types=1);

/**
 * Normalizes scope strings for consistent matching across tbl_uploadstudents and tbl_result_releases.
 */
function normalizeReleaseScopeValue(?string $value): string
{
    return strtoupper(trim((string) ($value ?? '')));
}

/**
 * Resolves the most specific matching release record for a student's academic context.
 * Returns array{published: bool, release: ?array}
 */
function resolveResultRelease(
    mysqli $link,
    string $acadyear,
    int $semester,
    ?string $faculty = '',
    ?string $department = '',
    ?string $programme = ''
): array {
    $year = trim($acadyear);
    $sem = (int) $semester;
    $fac = normalizeReleaseScopeValue($faculty);
    $dept = normalizeReleaseScopeValue($department);
    $prog = normalizeReleaseScopeValue($programme);

    if ($year === '' || $sem <= 0) {
        return ['published' => false, 'release' => null];
    }

    // Candidate scopes ordered from most specific (priority 1) to broadest (priority 5)
    $candidates = [
        [$fac, $dept, $prog],
        ['', $dept, $prog],
        [$fac, $dept, ''],
        [$fac, '', ''],
        ['', '', ''],
    ];

    // Deduplicate while preserving specificity order
    $uniqueScopes = [];
    foreach ($candidates as $scope) {
        $key = implode("\x1F", $scope);
        if (!isset($uniqueScopes[$key])) {
            $uniqueScopes[$key] = $scope;
        }
    }

    $stmt = $link->prepare(
        'SELECT release_id, acadyear, semester, faculty, department, programme, is_published, published_at, published_by, remarks
         FROM tbl_result_releases
         WHERE acadyear = ?
           AND semester = ?
           AND UPPER(TRIM(faculty)) = ?
           AND UPPER(TRIM(department)) = ?
           AND UPPER(TRIM(programme)) = ?
         LIMIT 1'
    );

    if (!$stmt) {
        return ['published' => false, 'release' => null];
    }

    foreach (array_values($uniqueScopes) as [$sFac, $sDept, $sProg]) {
        $stmt->bind_param('sisss', $year, $sem, $sFac, $sDept, $sProg);
        $stmt->execute();

        $rId = $rSem = $rPub = $rBy = 0;
        $rYear = $rFac = $rDept = $rProg = $rAt = $rRemarks = null;
        $stmt->bind_result($rId, $rYear, $rSem, $rFac, $rDept, $rProg, $rPub, $rAt, $rBy, $rRemarks);

        if ($stmt->fetch() === true) {
            $row = [
                'release_id' => (int) $rId,
                'acadyear' => (string) $rYear,
                'semester' => (int) $rSem,
                'faculty' => (string) $rFac,
                'department' => (string) $rDept,
                'programme' => (string) $rProg,
                'is_published' => (int) $rPub === 1,
                'published_at' => $rAt !== null ? (string) $rAt : null,
                'published_by' => $rBy > 0 ? (int) $rBy : null,
                'remarks' => $rRemarks !== null ? (string) $rRemarks : '',
            ];
            $stmt->close();
            return [
                'published' => $row['is_published'],
                'release' => $row,
            ];
        }
    }

    $stmt->close();
    return ['published' => false, 'release' => null];
}

function isResultSlipPublished(
    mysqli $link,
    string $acadyear,
    int $semester,
    ?string $faculty = '',
    ?string $department = '',
    ?string $programme = ''
): bool {
    return resolveResultRelease($link, $acadyear, $semester, $faculty, $department, $programme)['published'];
}
