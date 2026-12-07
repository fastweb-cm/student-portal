<?php

declare(strict_types=1);

namespace App\Auth;

use mysqli;
use mysqli_stmt;
use RuntimeException;
use Throwable;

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
     * Validates student against tbl_uploadstudents + valid unused pass token,
     * then inserts into tbl_studentcredentials and marks token used with matnum.
     *
     * @return array{ok: bool, error?: string, data?: array<string, mixed>}
     */
    public function registerWithPassToken(
        string $matnum,
        string $email,
        string $tel,
        string $password,
        string $passToken,
        int $selectedStudentId = 0
    ): array {
        $cleanMatnum = strtoupper(trim($matnum));
        $cleanEmail = strtolower(trim($email));
        $cleanTel = trim($tel);
        $normalizedToken = strtoupper(trim($passToken));
        $tokenHash = hash('sha256', $normalizedToken);

        // 1. Verify student exists in tbl_uploadstudents (by exact studentid if chosen from modal, else matriculationno)
        if ($selectedStudentId > 0) {
            $stmtStud = $this->db->prepare(
                'SELECT studentid, matriculationno, fullnames
                 FROM tbl_uploadstudents
                 WHERE studentid = ?
                 LIMIT 1'
            );
            if (!$stmtStud) {
                return ['ok' => false, 'error' => 'Unable to verify student record right now.'];
            }
            $stmtStud->bind_param('i', $selectedStudentId);
        } else {
            $stmtStud = $this->db->prepare(
                'SELECT studentid, matriculationno, fullnames
                 FROM tbl_uploadstudents
                 WHERE LOWER(matriculationno) = LOWER(?)
                 LIMIT 1'
            );
            if (!$stmtStud) {
                return ['ok' => false, 'error' => 'Unable to verify student record right now.'];
            }
            $stmtStud->bind_param('s', $cleanMatnum);
        }

        $stmtStud->execute();
        $dbStudentId = 0;
        $dbMatnum = $dbFullnames = null;
        $stmtStud->bind_result($dbStudentId, $dbMatnum, $dbFullnames);
        $foundStudent = $stmtStud->fetch() === true;
        $stmtStud->close();

        if (!$foundStudent || trim((string) $dbMatnum) === '') {
            return ['ok' => false, 'error' => 'Matricule number was not found in the uploaded student records.'];
        }
        $canonicalStudentId = (int) $dbStudentId;
        $canonicalMatnum = trim((string) $dbMatnum);
        $studentName = trim((string) ($dbFullnames ?? $canonicalMatnum));

        // 2. Check if already registered in tbl_studentcredentials
        $stmtExists = $this->db->prepare(
            'SELECT credentialid, status
             FROM tbl_studentcredentials
             WHERE LOWER(matnum) = LOWER(?) OR LOWER(email) = LOWER(?)
             LIMIT 1'
        );
        if ($stmtExists) {
            $stmtExists->bind_param('ss', $canonicalMatnum, $cleanEmail);
            $stmtExists->execute();
            $exId = 0;
            $exStatus = null;
            $stmtExists->bind_result($exId, $exStatus);
            $alreadyExists = $stmtExists->fetch() === true;
            $stmtExists->close();

            if ($alreadyExists) {
                return [
                    'ok' => false,
                    'error' => 'An account with this matricule number or email already exists. Please sign in or contact support.',
                ];
            }
        }

        // 3. Validate pass token (exists, unused, not expired)
        $stmtTok = $this->db->prepare(
            'SELECT tokenid, status, expires_at
             FROM tbl_pass_tokens
             WHERE token_hash = ?
             LIMIT 1'
        );
        if (!$stmtTok) {
            return ['ok' => false, 'error' => 'Unable to validate pass token right now.'];
        }
        $stmtTok->bind_param('s', $tokenHash);
        $stmtTok->execute();
        $tokId = 0;
        $tokStatus = $tokExpires = null;
        $stmtTok->bind_result($tokId, $tokStatus, $tokExpires);
        $foundToken = $stmtTok->fetch() === true;
        $stmtTok->close();

        if (!$foundToken || (int) $tokId <= 0) {
            return ['ok' => false, 'error' => 'Invalid pass token. Please check the token printed on your pass.'];
        }
        if ((string) $tokStatus !== 'unused') {
            return ['ok' => false, 'error' => 'This pass token has already been used or is no longer active.'];
        }
        if (strtotime((string) $tokExpires) !== false && strtotime((string) $tokExpires) < time()) {
            return ['ok' => false, 'error' => 'This pass token has expired. Please request a valid pass.'];
        }

        // 4. Insert into tbl_studentcredentials and claim token atomically
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        $activationCode = $this->generateActivationCode(6);
        $now = date('Y-m-d H:i:s');
        $dateModified = date('Y-m-d');
        $nextStatus = 'activate';
        $comment = 'Registered via pass token #' . (int) $tokId . ' | Tel: ' . $cleanTel;

        $this->db->begin_transaction();

        try {
            $stmtIns = $this->db->prepare(
                'INSERT INTO tbl_studentcredentials
                 (matnum, email, password, tel, status, activationcode, datemodified, comment)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            if (!$stmtIns) {
                throw new RuntimeException('Failed to prepare credentials insert.');
            }

            $stmtIns->bind_param(
                'ssssssss',
                $canonicalMatnum,
                $cleanEmail,
                $passwordHash,
                $cleanTel,
                $nextStatus,
                $activationCode,
                $dateModified,
                $comment
            );
            if (!$stmtIns->execute()) {
                $stmtIns->close();
                throw new RuntimeException('Failed to insert student credentials.');
            }
            $newCredId = (int) $this->db->insert_id;
            $stmtIns->close();

            $usedStatus = 'used';
            $stmtClaim = $this->db->prepare(
                'UPDATE tbl_pass_tokens
                 SET status = ?, matnum = ?, used_at = ?, used_by_credential_id = ?
                 WHERE tokenid = ? AND status = \'unused\'
                 LIMIT 1'
            );
            if (!$stmtClaim) {
                throw new RuntimeException('Failed to prepare pass token update.');
            }
            $stmtClaim->bind_param('sssii', $usedStatus, $canonicalMatnum, $now, $newCredId, $tokId);
            if (!$stmtClaim->execute() || $stmtClaim->affected_rows < 1) {
                $stmtClaim->close();
                throw new RuntimeException('Pass token was just claimed or could not be updated.');
            }
            $stmtClaim->close();

            $this->db->commit();

            return [
                'ok' => true,
                'data' => [
                    'student_id' => $canonicalStudentId,
                    'credential_id' => $newCredId,
                    'matnum' => $canonicalMatnum,
                    'email' => $cleanEmail,
                    'student_name' => $studentName,
                    'activation_code' => $activationCode,
                ],
            ];
        } catch (Throwable $e) {
            $this->db->rollback();
            return ['ok' => false, 'error' => 'Could not complete registration: ' . $e->getMessage()];
        }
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
