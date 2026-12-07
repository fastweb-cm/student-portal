<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
require_once __DIR__ . '/../model/result_release.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$adminId = (int) ($_SESSION['aid'] ?? $_SESSION['auth_user_id'] ?? 0);
if ($adminId <= 0) {
    header('Location: ../index.php?emsg=' . urlencode('Login required.'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=resultreleases');
    exit;
}

$acadyear = trim((string) ($_POST['acadyear'] ?? ''));
$semester = isset($_POST['semester']) && is_numeric((string) $_POST['semester']) ? (int) $_POST['semester'] : 0;
$faculty = trim((string) ($_POST['faculty'] ?? ''));
$department = trim((string) ($_POST['department'] ?? ''));
$programme = trim((string) ($_POST['programme'] ?? ''));
$isPublished = isset($_POST['is_published']) && (string) $_POST['is_published'] === '1' ? 1 : 0;
$remarks = trim((string) ($_POST['remarks'] ?? ''));

if ($acadyear === '' || !in_array($semester, [1, 2, 3], true)) {
    header('Location: ../dashboard.php?m=resultreleases&emsg=' . urlencode('Academic year and valid semester (1, 2, or 3) are required.'));
    exit;
}

if (mb_strlen($remarks) > 255) {
    $remarks = mb_substr($remarks, 0, 255);
}

$publishedAt = $isPublished === 1 ? date('Y-m-d H:i:s') : null;
$publishedBy = $isPublished === 1 ? $adminId : null;

$sql = 'INSERT INTO tbl_result_releases
            (acadyear, semester, faculty, department, programme, is_published, published_at, published_by, remarks)
        VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            is_published = VALUES(is_published),
            published_at = CASE
                WHEN VALUES(is_published) = 1 THEN COALESCE(published_at, VALUES(published_at))
                ELSE NULL
            END,
            published_by = CASE
                WHEN VALUES(is_published) = 1 THEN COALESCE(published_by, VALUES(published_by))
                ELSE NULL
            END,
            remarks = VALUES(remarks)';

$stmt = $link->prepare($sql);
if (!$stmt) {
    header('Location: ../dashboard.php?m=resultreleases&emsg=' . urlencode('Failed to prepare release rule save.'));
    exit;
}

$stmt->bind_param(
    'sisssisis',
    $acadyear,
    $semester,
    $faculty,
    $department,
    $programme,
    $isPublished,
    $publishedAt,
    $publishedBy,
    $remarks
);
$ok = $stmt->execute();
$stmt->close();

if (!$ok) {
    header('Location: ../dashboard.php?m=resultreleases&emsg=' . urlencode('Could not save result publication rule.'));
    exit;
}

$scopeParts = [];
if ($faculty !== '') {
    $scopeParts[] = 'Faculty: ' . $faculty;
}
if ($department !== '') {
    $scopeParts[] = 'Dept: ' . $department;
}
if ($programme !== '') {
    $scopeParts[] = 'Prog: ' . $programme;
}
$scopeLabel = !empty($scopeParts) ? implode(' / ', $scopeParts) : 'All Faculties & Programmes';
$statusLabel = $isPublished === 1 ? 'PUBLISHED' : 'UNPUBLISHED';

$logs = new logs();
$logs->category = 'Result Publication';
$logs->description = "Set {$acadyear} Sem {$semester} ({$scopeLabel}) to {$statusLabel}";
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = $adminId;
if (property_exists($logs, 'context')) {
    $logs->context = [
        'acadyear' => $acadyear,
        'semester' => $semester,
        'faculty' => $faculty,
        'department' => $department,
        'programme' => $programme,
        'is_published' => $isPublished,
    ];
}
$logs->insert();

header('Location: ../dashboard.php?m=resultreleases&msg=' . urlencode("Result release updated ({$statusLabel}) for {$scopeLabel}."));
exit;
