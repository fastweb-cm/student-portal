<?php

declare(strict_types=1);

namespace App\Auth;

use mysqli;
use mysqli_stmt;

class StudentAccountService
{
    public function __construct(private mysqli $db)
    {
    }

    /**
     * Fetch a single associative row from a prepared statement without requiring mysqlnd.
     *
     * @return array<string, mixed>|null
     */
    private function fetchAssoc(mysqli_stmt $stmt): ?array
    {
        $stmt->store_result();
        if ($stmt->num_rows < 1) {
            $stmt->free_result();
            return null;
        }

        $meta = $stmt->result_metadata();
        if (!$meta) {
            $stmt->free_result();
            return null;
        }

        $row = [];
        $bindParams = [];
        while ($field = $meta->fetch_field()) {
            $row[$field->name] = null;
            $bindParams[] = &$row[$field->name];
        }
        $meta->free();

        $stmt->bind_result(...$bindParams);
        $fetched = $stmt->fetch();
        $stmt->free_result();

        if ($fetched !== true) {
            return null;
        }

        return $row;
    }

    public function generateActivationCode(int $length = 6): string
    {
        $alphabet = '23456789abcdefghjklmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $maxIndex = strlen($alphabet) - 1;
        $code = '';

        for ($i = 0; $i < $length; $i++) {
            $code .= $alphabet[random_int(0, $maxIndex)];
        }

        return $code;
    }

    public function maskEmail(string $email): string
    {
        $parts = explode('@', trim($email), 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return '***';
        }

        $local = $parts[0];
        $domain = $parts[1];
        $first = mb_substr($local, 0, 1);
        $last = mb_strlen($local) > 1 ? mb_substr($local, -1) : '';

        return $first . '****' . $last . '@' . $domain;
    }

    /**
     * @return array{ok: bool, error?: string, hint_email?: string, data?: array<string, mixed>}
     */
    public function registerStudent(string $matnum, string $email, string $tel, string $password): array
    {
        $cleanMatnum = trim($matnum);
        $cleanEmail = strtolower(trim($email));
        $cleanTel = trim($tel);

        $stmt = $this->db->prepare(
            'SELECT credentialid, matnum, email, status, comment
             FROM tbl_studentcredentials
             WHERE LOWER(matnum) = LOWER(?)
             LIMIT 1'
        );
        if (!$stmt) {
            return ['ok' => false, 'error' => 'Unable to verify matricule right now. Please try again.'];
        }

        $stmt->bind_param('s', $cleanMatnum);
        $stmt->execute();
        $row = $this->fetchAssoc($stmt);
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'error' => 'Matricule number not found. Please check your matricule or contact the administrator.'];
        }

        $status = strtolower(trim((string) ($row['status'] ?? '')));
        if ($status !== '' && $status !== 'signup') {
            return ['ok' => false, 'error' => 'This matricule number has already signed up on this platform. Please sign in instead.'];
        }

        $registeredEmail = strtolower(trim((string) ($row['email'] ?? '')));
        if ($registeredEmail === '' || !hash_equals($registeredEmail, $cleanEmail)) {
            return [
                'ok' => false,
                'error' => 'Email does not match the registered email for this matricule.',
                'hint_email' => $registeredEmail !== '' ? $this->maskEmail((string) $row['email']) : null,
            ];
        }

        $credentialId = (int) $row['credentialid'];
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $activationCode = $this->generateActivationCode(6);
        $dateModified = date('Y-m-d');
        $existingComment = (string) ($row['comment'] ?? '');
        $updatedComment = $existingComment . ($existingComment !== '' ? '<br/>' : '') . 'Tel Used: ' . $cleanTel;
        $nextStatus = 'activate';

        $upd = $this->db->prepare(
            'UPDATE tbl_studentcredentials
             SET password = ?, tel = ?, status = ?, activationcode = ?, datemodified = ?, comment = ?
             WHERE credentialid = ?
             LIMIT 1'
        );
        if (!$upd) {
            return ['ok' => false, 'error' => 'Failed to save account credentials. Please try again.'];
        }

        $upd->bind_param(
            'ssssssi',
            $passwordHash,
            $cleanTel,
            $nextStatus,
            $activationCode,
            $dateModified,
            $updatedComment,
            $credentialId
        );
        $ok = $upd->execute();
        $upd->close();

        if (!$ok) {
            return ['ok' => false, 'error' => 'Failed to update account status. Please try again.'];
        }

        return [
            'ok' => true,
            'data' => [
                'credential_id' => $credentialId,
                'matnum' => (string) $row['matnum'],
                'email' => (string) $row['email'],
                'activation_code' => $activationCode,
            ],
        ];
    }

    /**
     * @return array{ok: bool, status?: string, error?: string, student?: array<string, mixed>}
     */
    public function verifyAndActivate(string $matnum, string $code, string $email): array
    {
        $cleanMatnum = trim($matnum);
        $cleanCode = trim($code);
        $cleanEmail = strtolower(trim($email));

        if ($cleanMatnum === '' || $cleanCode === '') {
            return ['ok' => false, 'status' => 'invalid', 'error' => 'Invalid activation link parameters.'];
        }

        $stmt = $this->db->prepare(
            'SELECT credentialid, matnum, email, status, activationcode
             FROM tbl_studentcredentials
             WHERE LOWER(matnum) = LOWER(?)
             LIMIT 1'
        );
        if (!$stmt) {
            return ['ok' => false, 'status' => 'error', 'error' => 'Unable to process activation right now.'];
        }

        $stmt->bind_param('s', $cleanMatnum);
        $stmt->execute();
        $row = $this->fetchAssoc($stmt);
        $stmt->close();

        if (!$row) {
            return ['ok' => false, 'status' => 'not_found', 'error' => 'Account not found. Please contact the system administrator.'];
        }

        $currentStatus = strtolower(trim((string) ($row['status'] ?? '')));
        $credentialId = (int) $row['credentialid'];
        $dbMatnum = (string) $row['matnum'];
        $dbEmail = (string) $row['email'];
        $dbCode = (string) ($row['activationcode'] ?? '');

        if ($currentStatus === 'active') {
            return ['ok' => false, 'status' => 'active', 'error' => 'Your account is already active. Please sign in instead.'];
        }

        if ($currentStatus === 'disabled' || $currentStatus === '' || $currentStatus === 'signup') {
            return [
                'ok' => false,
                'status' => $currentStatus !== '' ? $currentStatus : 'signup',
                'error' => 'Your account is disabled or has not completed registration. Please contact the system administrator.',
            ];
        }

        $emailMatches = $cleanEmail === '' || hash_equals(strtolower(trim($dbEmail)), $cleanEmail);
        $codeMatches = $dbCode !== '' && hash_equals($dbCode, $cleanCode);

        if ($currentStatus !== 'activate' || !$emailMatches || !$codeMatches) {
            return ['ok' => false, 'status' => 'mismatch', 'error' => 'Activation code or email is invalid or expired.'];
        }

        $dateModified = date('Y-m-d');
        $upd = $this->db->prepare(
            "UPDATE tbl_studentcredentials
             SET status = 'active', activationcode = '', datemodified = ?
             WHERE credentialid = ? AND status = 'activate'
             LIMIT 1"
        );
        if (!$upd) {
            return ['ok' => false, 'status' => 'error', 'error' => 'Failed to activate account.'];
        }

        $upd->bind_param('si', $dateModified, $credentialId);
        $upd->execute();
        $affected = $upd->affected_rows;
        $upd->close();

        if ($affected < 1) {
            return ['ok' => false, 'status' => 'already_processed', 'error' => 'Account activation could not be completed. Please try signing in.'];
        }

        $studentId = 0;
        $fullnames = '';

        $stStmt = $this->db->prepare(
            'SELECT studentid, fullnames
             FROM tbl_uploadstudents
             WHERE LOWER(matriculationno) = LOWER(?)
             LIMIT 1'
        );
        if ($stStmt) {
            $stStmt->bind_param('s', $dbMatnum);
            $stStmt->execute();
            $stRow = $this->fetchAssoc($stStmt);
            $stStmt->close();
            if ($stRow) {
                $studentId = (int) $stRow['studentid'];
                $fullnames = trim((string) ($stRow['fullnames'] ?? ''));
            }
        }

        return [
            'ok' => true,
            'status' => 'active',
            'student' => [
                'id' => $studentId > 0 ? $studentId : $credentialId,
                'student_id' => $studentId,
                'credential_id' => $credentialId,
                'matnum' => $dbMatnum,
                'email' => $dbEmail,
                'surname' => $fullnames !== '' ? $fullnames : $dbMatnum,
                'othernames' => '',
                'position' => 'Student',
            ],
        ];
    }
}
