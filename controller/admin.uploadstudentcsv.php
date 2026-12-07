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

if (!isset($_POST['btnUploadStudentBiodata'])) {
    header('Location: ../dashboard.php?m=uploadstudents');
    exit;
}

$file = $_FILES['studentsbiodatacsv'] ?? null;
if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['tmp_name'])) {
    header('Location: ../dashboard.php?m=uploadstudents&emsg=' . urlencode('Please select a valid .CSV file to upload.'));
    exit;
}

$ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
$mime = strtolower((string) ($file['type'] ?? ''));
$allowedMimes = ['text/csv', 'application/csv', 'text/plain', 'application/vnd.ms-excel', ''];

if ($ext !== 'csv' || !in_array($mime, $allowedMimes, true)) {
    header('Location: ../dashboard.php?m=uploadstudents&emsg=' . urlencode('File type must be .CSV'));
    exit;
}

if (!isset($link) || !($link instanceof mysqli)) {
    header('Location: ../dashboard.php?m=uploadstudents&emsg=' . urlencode('Database connection unavailable.'));
    exit;
}

$skipexisting = !empty($_POST['skipexisting']);

$handle = @fopen((string) $file['tmp_name'], 'rb');
if ($handle === false) {
    header('Location: ../dashboard.php?m=uploadstudents&emsg=' . urlencode('Unable to read uploaded CSV file.'));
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

// Columns: 0=SN/ID, 1=Matricule, 2=Fullnames, 3=Gender, 4=DOB, 5=POB,
//          6=Programme, 7=Department, 8=Faculty, 9=Option, 10=AdmissionDate
$expectedCols = 11;

$normalizeDate = static function (string $raw): string {
    $raw = trim(strip_tags($raw));
    if ($raw === '') {
        return '';
    }
    if (preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', $raw, $m)) {
        return "{$m[3]}-{$m[2]}-{$m[1]}";
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('Y-m-d', $ts) : $raw;
};

$sqlDateExpr = static function (string $escapedDate) use ($link): string {
    $trimmed = trim($escapedDate);
    if ($trimmed === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
        return 'NULL';
    }
    return "'" . $link->real_escape_string($trimmed) . "'";
};

while (($data = fgetcsv($handle, 1000, ',')) !== false) {
    if ($data === [null] || count(array_filter($data, static fn ($v) => trim((string) $v) !== '')) === 0) {
        continue;
    }

    $col0 = strtolower(trim((string) ($data[0] ?? '')));
    $col1 = strtolower(trim((string) ($data[1] ?? '')));
    if (in_array($col0, ['student id', 'studentid', 'sn', 's/n'], true) || in_array($col1, ['matriculation no', 'matriculationno', 'matricule'], true)) {
        continue;
    }

    $sn++;
    if ($sn === 1 && count($data) !== $expectedCols) {
        $co = count($data);
        fclose($handle);
        header('Location: ../dashboard.php?m=uploadstudents&emsg=' . urlencode("CSV file being uploaded has invalid number of columns! ({$co} instead of {$expectedCols})"));
        exit;
    }

    $rawMatnum = trim(strip_tags((string) ($data[1] ?? '')));
    $rawFullnames = trim(strip_tags((string) ($data[2] ?? '')));
    $rawGender = strtoupper(trim(strip_tags((string) ($data[3] ?? ''))));
    if (!in_array($rawGender, ['M', 'F'], true)) {
        $rawGender = 'F';
    }
    $rawDob = $normalizeDate((string) ($data[4] ?? ''));
    $rawPob = trim(strip_tags((string) ($data[5] ?? '')));
    $rawProgramme = trim(strip_tags((string) ($data[6] ?? '')));
    $rawDepartment = trim(strip_tags((string) ($data[7] ?? '')));
    $rawFaculty = trim(strip_tags((string) ($data[8] ?? '')));
    $rawOption = trim(strip_tags((string) ($data[9] ?? '')));
    $rawAdmissionDate = $normalizeDate((string) ($data[10] ?? ''));

    if ($rawMatnum === '' || $rawFullnames === '') {
        $error[] = $data;
        $errorrecord[] = $sn;
        $founderrors++;
        continue;
    }

    $matnum = $link->real_escape_string($rawMatnum);
    $fullnames = $link->real_escape_string($rawFullnames);
    $gender = $link->real_escape_string($rawGender);
    $dobSql = $sqlDateExpr($rawDob);
    $pob = $link->real_escape_string($rawPob);
    $programme = $link->real_escape_string($rawProgramme);
    $department = $link->real_escape_string($rawDepartment);
    $faculty = $link->real_escape_string($rawFaculty);
    $option = $link->real_escape_string($rawOption);
    $admissionDateSql = $sqlDateExpr($rawAdmissionDate);

    $sqlInsert = "INSERT INTO `tbl_uploadstudents`
        (`matriculationno`, `fullnames`, `gender`, `dob`, `pob`, `programme`, `department`, `faculty`, `option`, `admissiondate`)
        VALUES
        ('{$matnum}', '{$fullnames}', '{$gender}', {$dobSql}, '{$pob}', '{$programme}', '{$department}', '{$faculty}', '{$option}', {$admissionDateSql})";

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
            // Preserve existing values if a CSV cell is blank
            $sqlUpdate = "UPDATE `tbl_uploadstudents`
                SET `fullnames` = COALESCE(NULLIF('{$fullnames}', ''), `fullnames`),
                    `gender` = COALESCE(NULLIF('{$gender}', ''), `gender`),
                    `dob` = COALESCE({$dobSql}, `dob`),
                    `pob` = COALESCE(NULLIF('{$pob}', ''), `pob`),
                    `programme` = COALESCE(NULLIF('{$programme}', ''), `programme`),
                    `department` = COALESCE(NULLIF('{$department}', ''), `department`),
                    `faculty` = COALESCE(NULLIF('{$faculty}', ''), `faculty`),
                    `option` = COALESCE(NULLIF('{$option}', ''), `option`),
                    `admissiondate` = COALESCE({$admissionDateSql}, `admissiondate`)
                WHERE `matriculationno` = '{$matnum}'";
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
header('Location: ../dashboard.php?m=uploadstudents&msg=' . urlencode($msg));
exit;
