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

if (!isset($_POST['btnUploadStudentCredential'])) {
    header('Location: ../dashboard.php?m=credentials');
    exit;
}

$file = $_FILES['studentscredentialscsv'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
    header('Location: ../dashboard.php?m=credentials&emsg=' . urlencode('Please select a valid .CSV file to upload.'));
    exit;
}

$ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
$mime = strtolower((string) ($file['type'] ?? ''));
$allowedMimes = ['text/csv', 'application/csv', 'text/plain', 'application/vnd.ms-excel', ''];

if ($ext !== 'csv' || !in_array($mime, $allowedMimes, true)) {
    header('Location: ../dashboard.php?m=credentials&emsg=' . urlencode('File type must be .CSV'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=credentials&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$skipexisting = !empty($_POST['skipexisting']);

$handle = @fopen((string) $file['tmp_name'], 'rb');
if ($handle === false) {
    header('Location: ../dashboard.php?m=credentials&emsg=' . urlencode('Unable to read uploaded CSV file.'));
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

while (($data = fgetcsv($handle, 1000, ',')) !== false) {
    if ($data === [null] || count(array_filter($data, static fn ($v) => trim((string) $v) !== '')) === 0) {
        continue;
    }

    $firstCol = trim((string) ($data[0] ?? ''));
    if (in_array(strtolower($firstCol), ['sn', 's/n', 'id', 'matnum', 'matricule'], true)) {
        continue;
    }

    $sn++;
    if ($sn === 1 && count($data) !== 4) {
        $co = count($data);
        fclose($handle);
        header('Location: ../dashboard.php?m=credentials&emsg=' . urlencode("CSV file being uploaded has invalid number of columns! ({$co} instead of 4)"));
        exit;
    }

    $rawMatnum = trim((string) ($data[1] ?? ''));
    $rawEmail = trim((string) ($data[2] ?? ''));
    $rawTel = trim((string) ($data[3] ?? ''));

    if ($rawMatnum === '' || $rawEmail === '') {
        $error[] = $data;
        $errorrecord[] = $sn;
        $founderrors++;
        continue;
    }

    $matnum = $link->real_escape_string($rawMatnum);
    $email = $link->real_escape_string($rawEmail);
    $tel = $link->real_escape_string($rawTel);

    $sqlInsert = "INSERT INTO `tbl_studentcredentials` (`matnum`, `email`, `tel`)
                  VALUES ('{$matnum}', '{$email}', '{$tel}')";

    $insertedRow = false;
    try {
        $resInsert = $link->query($sqlInsert);
        if ($resInsert !== false && $link->affected_rows === 1) {
            $inserted++;
            $insertedRow = true;
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() !== 1062) {
            throw $e;
        }
    }

    if (!$insertedRow) {
        if ($skipexisting) {
            $skipped++;
        } else {
            $sqlUpdate = "UPDATE `tbl_studentcredentials`
                          SET `email` = '{$email}',
                              `tel` = '{$tel}'
                          WHERE `matnum` = '{$matnum}'";
            $resUp = @$link->query($sqlUpdate);
            if ($resUp !== false) {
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
header('Location: ../dashboard.php?m=credentials&msg=' . urlencode($msg));
exit;
