<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['aid'])) {
    header('Location: ../index.php?msg=' . urlencode('Session Expired, or Permission denied'));
    exit;
}

unset($_SESSION['error'], $_SESSION['errorrecord']);

include_once __DIR__ . '/../config/rcs_config.php';

if (!isset($_POST['btnUploadMarksheet'])) {
    header('Location: ../dashboard.php?m=uploadmarks');
    exit;
}

$file = $_FILES['marksheetcsv'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
    header('Location: ../dashboard.php?m=uploadmarks&emsg=' . urlencode('Please select a valid .CSV file to upload.'));
    exit;
}

$ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
$mime = strtolower((string) ($file['type'] ?? ''));
$allowedMimes = ['text/csv', 'application/csv', 'text/plain', 'application/vnd.ms-excel', ''];

if ($ext !== 'csv' || !in_array($mime, $allowedMimes, true)) {
    header('Location: ../dashboard.php?m=uploadmarks&emsg=' . urlencode('File type must be .CSV'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=uploadmarks&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

// Get the last batch number
$batchno = date('Y-m-d') . '|1';
$resBatch = @$link->query('SELECT MAX(uploadbatchno) AS lastbatchno FROM tbl_uploadmarks');
if ($resBatch instanceof mysqli_result) {
    $rb = $resBatch->fetch_object();
    $resBatch->free();
    if ($rb && !empty($rb->lastbatchno)) {
        $lb = explode('|', (string) $rb->lastbatchno);
        $nextno = ((int) ($lb[1] ?? 0)) + 1;
        $batchno = date('Y-m-d') . '|' . $nextno;
    }
}

$skipexisting = !empty($_POST['skipexisting']);

$handle = @fopen((string) $file['tmp_name'], 'rb');
if ($handle === false) {
    header('Location: ../dashboard.php?m=uploadmarks&emsg=' . urlencode('Unable to read uploaded CSV file.'));
    exit;
}

// Consume header row
fgetcsv($handle, 1000, ',');

$sn = 0;
$updated = 0;
$inserted = 0;
$skipped = 0;
$founderrors = 0;
$unmodified = 0;
$error = [];
$errorrecord = [];

$normalizeDate = static function (string $raw): string {
    $raw = trim($raw);
    if ($raw === '') {
        return date('Y-m-d H:i:s');
    }
    // Expected dd/mm/yyyy HH:ii[:ss]
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})(?:\s+(.*))?$#', $raw, $m)) {
        $time = trim($m[4] ?? '00:00:00');
        if (preg_match('/^\d{2}:\d{2}$/', $time)) {
            $time .= ':00';
        }
        return "{$m[3]}-{$m[2]}-{$m[1]} {$time}";
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
};

while (($data = fgetcsv($handle, 1000, ',')) !== false) {
    // Skip completely empty rows
    if ($data === [null] || count(array_filter($data, static fn ($v) => trim((string) $v) !== '')) === 0) {
        continue;
    }

    $firstCol = trim((string) ($data[0] ?? ''));
    if (in_array(strtolower($firstCol), ['student matricule', 'studentmatricule', 'matricule', 'matnum'], true)) {
        continue;
    }

    $sn++;
    if ($sn === 1 && count($data) !== 11) {
        $co = count($data);
        fclose($handle);
        header('Location: ../dashboard.php?m=uploadmarks&emsg=' . urlencode("CSV file being uploaded has invalid number of columns! ({$co} instead of 11)"));
        exit;
    }

    $rawMatnum = trim((string) ($data[0] ?? ''));
    $rawCcode = trim((string) ($data[1] ?? ''));
    $rawCoursetype = trim((string) ($data[2] ?? 'C'));
    $rawCa = trim((string) ($data[3] ?? '0'));
    $rawExam = trim((string) ($data[4] ?? '0'));
    $rawCreditValue = trim((string) ($data[5] ?? ''));
    $rawCaTotal = trim((string) ($data[6] ?? ''));
    $rawAcadyear = trim((string) ($data[7] ?? ''));
    $rawSemester = trim((string) ($data[8] ?? '1'));
    $rawCreated = $normalizeDate((string) ($data[9] ?? ''));
    $rawModified = $normalizeDate((string) ($data[10] ?? ''));

    $creditValInt = ($rawCreditValue !== '' && is_numeric($rawCreditValue)) ? max(1, (int) $rawCreditValue) : 6;
    $caTotalFloat = ($rawCaTotal !== '' && is_numeric($rawCaTotal) && (float) $rawCaTotal > 0) ? (float) $rawCaTotal : 40.0;

    if ($rawMatnum === '' || $rawCcode === '') {
        $error[] = $data;
        $errorrecord[] = $sn;
        $founderrors++;
        continue;
    }

    $matnum = $link->real_escape_string($rawMatnum);
    $coursecode = $link->real_escape_string($rawCcode);
    $coursetype = $link->real_escape_string($rawCoursetype !== '' ? $rawCoursetype : 'C');
    $ca = $link->real_escape_string($rawCa !== '' ? $rawCa : '0');
    $exam = $link->real_escape_string($rawExam !== '' ? $rawExam : '0');
    $acadyear = $link->real_escape_string($rawAcadyear);
    $semester = $link->real_escape_string($rawSemester !== '' ? $rawSemester : '1');
    $datecreated = $link->real_escape_string($rawCreated);
    $datemodified = $link->real_escape_string($rawModified);
    $safeBatch = $link->real_escape_string($batchno);

    $sql = "INSERT INTO `tbl_uploadmarks` (`matnum`, `coursecode`, `coursetype`, `ca`, `exam`, `creditvalue`, `catotal`, `acadyear`, `semester`, `datecreated`, `datemodified`, `uploadbatchno`)
            VALUES ('{$matnum}', '{$coursecode}', '{$coursetype}', '{$ca}', '{$exam}', {$creditValInt}, {$caTotalFloat}, '{$acadyear}', '{$semester}', '{$datecreated}', '{$datemodified}', '{$safeBatch}')";

    $insertedRow = false;
    try {
        $resInsert = $link->query($sql);
        if ($resInsert !== false && $link->affected_rows === 1) {
            $inserted++;
            $insertedRow = true;
        }
    } catch (mysqli_sql_exception $e) {
        // Duplicate key (errno 1062) -> handle via skip or update below
        if ($e->getCode() !== 1062) {
            throw $e;
        }
    }

    if (!$insertedRow) {
        if ($skipexisting) {
            $skipped++;
        } else {
            $sqlupdate = "UPDATE `tbl_uploadmarks`
                          SET `coursetype` = '{$coursetype}',
                              `ca` = '{$ca}',
                              `exam` = '{$exam}',
                              `creditvalue` = {$creditValInt},
                              `catotal` = {$caTotalFloat},
                              `datecreated` = '{$datecreated}',
                              `datemodified` = '{$datemodified}',
                              `uploadbatchno` = '{$safeBatch}'
                          WHERE `matnum` = '{$matnum}'
                            AND `coursecode` = '{$coursecode}'
                            AND `acadyear` = '{$acadyear}'
                            AND `semester` = '{$semester}'";
            $resUp = @$link->query($sqlupdate);
            if ($resUp !== false && $link->affected_rows >= 0) {
                if ($link->affected_rows > 0) {
                    $updated++;
                } else {
                    $unmodified++;
                }
            } else {
                $unmodified++;
            }
        }
    }
}

fclose($handle);

if (!empty($errorrecord)) {
    $_SESSION['error'] = $error;
    $_SESSION['errorrecord'] = $errorrecord;
}

$msg = "Inserted: {$inserted}  Updated: {$updated}  Unmodified: {$unmodified}  Skipped: {$skipped}  Found Errors: {$founderrors}";
header('Location: ../dashboard.php?m=uploadmarks&msg=' . urlencode($msg));
exit;
