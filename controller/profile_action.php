<?php

declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';
include_once __DIR__ . '/../config/rcs_config.php';
include_once __DIR__ . '/../model/db.logs.php';
include_once __DIR__ . '/class_lib.php';

use App\Auth\AuthManager;
use App\Helper\FileHelper;

$auth = new AuthManager($link);
if (!$auth->isAuthenticated()) {
    header('Location: ../index.php?loginrequest=1');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../dashboard.php?m=profile');
    exit;
}

$role = (string) ($_SESSION['role'] ?? '');
$isStudent = ($role === 'Student');

$credentialId = (int) ($_SESSION['credential_id'] ?? 0);
$matnum = trim((string) ($_SESSION['matnum'] ?? $_SESSION['sregnum'] ?? ''));
$teacherId = (int) ($_SESSION['tid'] ?? $_SESSION['auth_user_id'] ?? 0);

if ($isStudent && $credentialId <= 0 && $matnum !== '') {
    $stmt = $link->prepare('SELECT credentialid FROM tbl_studentcredentials WHERE LOWER(matnum) = LOWER(?) LIMIT 1');
    if ($stmt) {
        $stmt->bind_param('s', $matnum);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $foundCredId = 0;
            $stmt->bind_result($foundCredId);
            if ($stmt->fetch()) {
                $credentialId = (int) $foundCredId;
                $_SESSION['credential_id'] = $credentialId;
            }
        }
        $stmt->free_result();
        $stmt->close();
    }
}

$action = (string) ($_POST['action'] ?? 'update_profile');
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

$logs = new logs();
$logs->category = 'Profile';
$logs->datetime = date('Y-m-d H:i:s');
$logs->userid = $isStudent ? $credentialId : $teacherId;

function redirectProfile(string $type, string $message, string $tab = 'overview'): never
{
    $param = $type === 'error' ? 'emsg' : 'msg';
    header('Location: ../dashboard.php?m=profile&tab=' . urlencode($tab) . '&' . $param . '=' . urlencode($message));
    exit;
}

if ($action === 'update_profile') {
    if ($isStudent) {
        $email = trim((string) ($_POST['email'] ?? ''));
        $tel = trim((string) ($_POST['tel'] ?? ''));

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirectProfile('error', 'Please enter a valid student email address.', 'edit');
        }

        if ($credentialId > 0) {
            $stmtCred = $link->prepare('UPDATE tbl_studentcredentials SET email = ?, tel = ?, datemodified = CURDATE() WHERE credentialid = ?');
            if ($stmtCred) {
                $stmtCred->bind_param('ssi', $email, $tel, $credentialId);
                $stmtCred->execute();
                $stmtCred->close();
            }
        }

        $auth->hydrateStudentSession(0, $matnum, $email, $credentialId);
        $logs->description = "Updated student profile ({$matnum})";
        $logs->context = ['credential_id' => $credentialId, 'matnum' => $matnum, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Student profile updated successfully.', 'edit');
    } else {
        if ($teacherId <= 0) {
            redirectProfile('error', 'Unable to identify staff account.', 'edit');
        }

        $titleId = (int) ($_POST['ttitleid'] ?? 0);
        $surname = trim((string) ($_POST['tsurname'] ?? ''));
        $othernames = trim((string) ($_POST['tothernames'] ?? ''));
        $qualification = trim((string) ($_POST['qualification'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $telephone = trim((string) ($_POST['telephone'] ?? ''));

        if ($surname === '') {
            redirectProfile('error', 'Surname is required.', 'edit');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirectProfile('error', 'Please enter a valid email address.', 'edit');
        }

        $stmt = $link->prepare(
            'UPDATE teacher
             SET ttitleid = ?, tsurname = ?, tothernames = ?, qualification = ?, email = ?, telephone = ?
             WHERE teacherid = ?'
        );
        if (!$stmt) {
            redirectProfile('error', 'Database error while updating profile.', 'edit');
        }
        $stmt->bind_param('isssssi', $titleId, $surname, $othernames, $qualification, $email, $telephone, $teacherId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            redirectProfile('error', 'Could not update staff profile.', 'edit');
        }

        $_SESSION['surname'] = $surname;
        $_SESSION['othernames'] = $othernames;

        $logs->description = "Updated staff profile (teacherid={$teacherId})";
        $logs->context = ['teacher_id' => $teacherId, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Staff profile updated successfully.', 'edit');
    }
}

if ($action === 'update_photo') {
    if (empty($_FILES['avatar'])) {
        redirectProfile('error', 'Please select an image file to upload.', 'photo');
    }

    if ($isStudent) {
        if ($credentialId <= 0) {
            redirectProfile('error', 'Student credential record not found.', 'photo');
        }

        $avatarDir = __DIR__ . '/../assets/uploads/avatars';
        $safeMat = preg_replace('/[^A-Za-z0-9_-]/', '', $matnum) ?: (string) $credentialId;
        $upload = FileHelper::saveUploadedImage($_FILES['avatar'], $avatarDir, 'stu_' . $safeMat, 2 * 1024 * 1024);

        if (!$upload['ok']) {
            redirectProfile('error', (string) ($upload['error'] ?? 'Photo upload failed.'), 'photo');
        }

        // Store ONLY the filename in prooffilepath
        $filename = (string) $upload['filename'];

        $oldFilename = '';
        $stmtOld = $link->prepare('SELECT prooffilepath FROM tbl_studentcredentials WHERE credentialid = ? LIMIT 1');
        if ($stmtOld) {
            $stmtOld->bind_param('i', $credentialId);
            $stmtOld->execute();
            $stmtOld->store_result();

            if ($stmtOld->num_rows > 0) {
                $dbProofFilePath = null;
                $stmtOld->bind_result($dbProofFilePath);
                if ($stmtOld->fetch()) {
                    $oldFilename = (string) ($dbProofFilePath ?? '');
                }
            }
            $stmtOld->free_result();
            $stmtOld->close();
        }

        $stmt = $link->prepare('UPDATE tbl_studentcredentials SET prooffilepath = ?, datemodified = CURDATE() WHERE credentialid = ?');
        if (!$stmt) {
            FileHelper::deleteIfExists($avatarDir, $filename);
            redirectProfile('error', 'Database error saving profile photo.', 'photo');
        }
        $stmt->bind_param('si', $filename, $credentialId);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            FileHelper::deleteIfExists($avatarDir, $filename);
            redirectProfile('error', 'Failed to update profile photo.', 'photo');
        }

        if ($oldFilename !== '' && $oldFilename !== $filename) {
            FileHelper::deleteIfExists($avatarDir, $oldFilename);
        }

        // Update session photo with the relative path ready for rendering
        $_SESSION['photo'] = 'assets/uploads/avatars/' . $filename;

        $logs->description = "Updated student profile photo ({$matnum})";
        $logs->context = ['credential_id' => $credentialId, 'filename' => $filename, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Profile photo updated.', 'photo');
    } else {
        if ($teacherId <= 0) {
            redirectProfile('error', 'Unable to identify staff account.', 'photo');
        }

        $blobRes = FileHelper::readUploadedBlob($_FILES['avatar'], 2 * 1024 * 1024);
        if (!$blobRes['ok']) {
            redirectProfile('error', (string) ($blobRes['error'] ?? 'Photo upload failed.'), 'photo');
        }

        $blobData = (string) $blobRes['bytes'];
        $mimeType = (string) ($blobRes['mime'] ?? 'image/jpeg');

        $stmt = $link->prepare('UPDATE teacher SET tphoto = ? WHERE teacherid = ?');
        if (!$stmt) {
            redirectProfile('error', 'Database error saving photo.', 'photo');
        }

        $null = null;
        $stmt->bind_param('bi', $null, $teacherId);
        $stmt->send_long_data(0, $blobData);
        $ok = $stmt->execute();
        $stmt->close();

        if (!$ok) {
            redirectProfile('error', 'Failed to update staff photo.', 'photo');
        }

        // Update session photo with data URI ready for rendering
        $_SESSION['photo'] = 'data:' . $mimeType . ';base64,' . base64_encode($blobData);

        $logs->description = "Updated staff profile photo (teacherid={$teacherId})";
        $logs->context = ['teacher_id' => $teacherId, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Profile photo updated.', 'photo');
    }
}

if ($action === 'change_password') {
    $currentPwd = (string) ($_POST['current_password'] ?? '');
    $newPwd = (string) ($_POST['password'] ?? $_POST['new_password'] ?? '');
    $confirmPwd = (string) ($_POST['cpassword'] ?? $_POST['confirm_password'] ?? '');

    $saveDraftAndFail = static function (string $message) use (&$currentPwd, &$newPwd, &$confirmPwd): never {
        $_SESSION['profile_pwd_draft'] = [
            'current_password' => $currentPwd,
            'password' => $newPwd,
            'cpassword' => $confirmPwd,
        ];
        redirectProfile('error', $message, 'security');
    };

    if ($currentPwd === '' || $newPwd === '' || $confirmPwd === '') {
        $saveDraftAndFail('Please fill in current password, new password, and confirmation.');
    }
    if (strlen($newPwd) < 6) {
        $saveDraftAndFail('New password must be at least 6 characters long.');
    }
    if (!hash_equals($newPwd, $confirmPwd)) {
        $saveDraftAndFail('New password and confirmation do not match.');
    }

    $verifyHash = static function (string $plain, string $stored): bool {
        if ($stored === '') {
            return false;
        }
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, sha1($plain));
    };

    if ($isStudent) {
        if ($credentialId <= 0) {
            $saveDraftAndFail('Student credential record not found.');
        }

        $stmt = $link->prepare('SELECT password FROM tbl_studentcredentials WHERE credentialid = ? LIMIT 1');
        $credRow = null;
        if ($stmt) {
            $stmt->bind_param('i', $credentialId);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $dbPassword = null;
                $stmt->bind_result($dbPassword);
                if ($stmt->fetch()) {
                    $credRow = ['password' => $dbPassword];
                }
            }
            $stmt->free_result();
            $stmt->close();
        }

        if (!$credRow || !$verifyHash($currentPwd, (string) ($credRow['password'] ?? ''))) {
            $logs->description = "Failed password change for Student ({$matnum}) - wrong current password";
            $logs->context = ['credential_id' => $credentialId, 'ip' => $clientIp];
            $logs->insert();
            $saveDraftAndFail('Current password is incorrect.');
        }

        $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
        $stmtUpd = $link->prepare('UPDATE tbl_studentcredentials SET password = ?, datemodified = CURDATE() WHERE credentialid = ?');
        if ($stmtUpd) {
            $stmtUpd->bind_param('si', $newHash, $credentialId);
            $stmtUpd->execute();
            $stmtUpd->close();
        }

        unset($_SESSION['profile_pwd_draft']);
        $logs->description = "Changed password for Student ({$matnum})";
        $logs->context = ['credential_id' => $credentialId, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Password changed successfully.', 'security');
    } else {
        if ($teacherId <= 0) {
            $saveDraftAndFail('Staff account not found.');
        }

        $stmt = $link->prepare('SELECT tpassword FROM teacher WHERE teacherid = ? LIMIT 1');
        $staffRow = null;
        if ($stmt) {
            $stmt->bind_param('i', $teacherId);
            $stmt->execute();
            $stmt->store_result();

            if ($stmt->num_rows > 0) {
                $dbTeacherPassword = null;
                $stmt->bind_result($dbTeacherPassword);
                if ($stmt->fetch()) {
                    $staffRow = ['tpassword' => $dbTeacherPassword];
                }
            }
            $stmt->free_result();
            $stmt->close();
        }

        if (!$staffRow || !$verifyHash($currentPwd, (string) ($staffRow['tpassword'] ?? ''))) {
            $logs->description = "Failed password change for Staff (teacherid={$teacherId}) - wrong current password";
            $logs->context = ['teacher_id' => $teacherId, 'ip' => $clientIp];
            $logs->insert();
            $saveDraftAndFail('Current password is incorrect.');
        }

        $newHash = password_hash($newPwd, PASSWORD_DEFAULT);
        $stmtUpd = $link->prepare('UPDATE teacher SET tpassword = ? WHERE teacherid = ?');
        if ($stmtUpd) {
            $stmtUpd->bind_param('si', $newHash, $teacherId);
            $stmtUpd->execute();
            $stmtUpd->close();
        }

        unset($_SESSION['profile_pwd_draft']);
        $logs->description = "Changed password for Staff (teacherid={$teacherId})";
        $logs->context = ['teacher_id' => $teacherId, 'ip' => $clientIp];
        $logs->insert();

        redirectProfile('success', 'Password changed successfully.', 'security');
    }
}

redirectProfile('error', 'Unknown profile action.');
