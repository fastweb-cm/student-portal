<?php

declare(strict_types=1);

namespace App\Auth;

use mysqli;
use mysqli_stmt;

class AuthManager
{
    private const REMEMBER_COOKIE = 'sp_remember';
    private const REMEMBER_DAYS = 30;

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

    /**
     * Fetch all values of the first column from a prepared statement without requiring mysqlnd.
     *
     * @return string[]
     */
    private function fetchAllStrings(mysqli_stmt $stmt): array
    {
        $stmt->store_result();
        if ($stmt->num_rows < 1) {
            $stmt->free_result();
            return [];
        }

        $value = null;
        $stmt->bind_result($value);

        $values = [];
        while ($stmt->fetch() === true) {
            if ($value !== null) {
                $values[] = (string) $value;
            }
        }

        $stmt->free_result();
        return $values;
    }

    public function ensureSessionStarted(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
    }

    public function isAuthenticated(): bool
    {
        $this->ensureSessionStarted();

        if (!empty($_SESSION['auth_user_id']) && !empty($_SESSION['role'])) {
            return true;
        }

        return $this->attemptRememberLogin();
    }

    public function hasRole(string|array $roles): bool
    {
        if (!$this->isAuthenticated()) {
            return false;
        }

        $allowed = is_array($roles) ? $roles : [$roles];
        $currentRole = (string) ($_SESSION['role'] ?? '');

        return in_array($currentRole, $allowed, true);
    }

    public function loginUser(array $user, string $role, bool $remember = false): void
    {
        $this->ensureSessionStarted();
        session_regenerate_id(true);

        $userId = (int) ($user['id'] ?? 0);
        $userType = $role === 'Student' ? 'Student' : 'Staff';

        // Keep legacy session keys populated so existing views/controllers keep working
        $_SESSION['auth_user_id'] = $userId;
        $_SESSION['role'] = $role;
        $_SESSION['permissions'] = $this->fetchPermissionsForRole($role); // users role defined permissions
        $_SESSION['tid'] = $userType === 'Staff' ? $userId : 0;
        $_SESSION['sid'] = $userType === 'Student' ? $userId : 0;
        $_SESSION['aid'] = (($role === 'Admin' || $role === 'Finance') && $userId > 0) ? $userId : 0;
        $_SESSION['cid'] = ($role === 'Teacher' && $userId > 0) ? $userId : 0;
        $_SESSION['surname'] = (string) ($user['surname'] ?? '');
        $_SESSION['othernames'] = (string) ($user['othernames'] ?? '');
        $_SESSION['position'] = (string) ($user['position'] ?? $role);
        $_SESSION['encryptid'] = $userId;

        if ($remember && $userId > 0) {
            $this->issueRememberToken($userType, $userId, $role);
        } else {
            $this->clearRememberCookie();
        }
    }

    public function logout(): void
    {
        $this->ensureSessionStarted();
        $this->revokeCurrentRememberToken();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }

    private function issueRememberToken(string $userType, int $userId, string $role): void
    {
        $selector = bin2hex(random_bytes(12));   // 24 hex chars
        $validator = bin2hex(random_bytes(32));  // 64 hex chars
        $validatorHash = hash('sha256', $validator);
        $expiresAt = date('Y-m-d H:i:s', time() + (self::REMEMBER_DAYS * 86400));

        $stmt = $this->db->prepare(
            'INSERT INTO auth_remember_tokens (user_type, user_id, role, selector, validator_hash, expires_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        if ($stmt) {
            $stmt->bind_param('sissss', $userType, $userId, $role, $selector, $validatorHash, $expiresAt);
            $stmt->execute();
            $stmt->close();
        }

        $payload = base64_encode($selector . ':' . $validator);
        $this->setRememberCookie($payload, time() + (self::REMEMBER_DAYS * 86400));
    }

    private function attemptRememberLogin(): bool
    {
        $rawCookie = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (!is_string($rawCookie) || $rawCookie === '') {
            return false;
        }

        $decoded = base64_decode($rawCookie, true);
        if ($decoded === false || !str_contains($decoded, ':')) {
            $this->clearRememberCookie();
            return false;
        }

        [$selector, $validator] = explode(':', $decoded, 2);
        if (!ctype_xdigit($selector) || !ctype_xdigit($validator)) {
            $this->clearRememberCookie();
            return false;
        }

        $stmt = $this->db->prepare(
            'SELECT id, user_type, user_id, role, validator_hash, expires_at
             FROM auth_remember_tokens
             WHERE selector = ?
             LIMIT 1'
        );
        if (!$stmt) {
            return false;
        }

        $stmt->bind_param('s', $selector);
        $stmt->execute();
        $tokenRow = $this->fetchAssoc($stmt);
        $stmt->close();

        if (!$tokenRow) {
            $this->clearRememberCookie();
            return false;
        }

        if (strtotime((string) $tokenRow['expires_at']) <= time()) {
            $this->deleteTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return false;
        }

        $expectedHash = (string) $tokenRow['validator_hash'];
        $actualHash = hash('sha256', $validator);
        if (!hash_equals($expectedHash, $actualHash)) {
            // Possible token theft: revoke token and clear cookie
            $this->deleteTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return false;
        }

        $userType = (string) $tokenRow['user_type'];
        $userId = (int) $tokenRow['user_id'];
        $role = (string) $tokenRow['role'];

        $user = $this->loadUserRecord($userType, $userId);
        if (!$user) {
            $this->deleteTokenById((int) $tokenRow['id']);
            $this->clearRememberCookie();
            return false;
        }

        // Rotate token on use
        $this->deleteTokenById((int) $tokenRow['id']);
        $this->loginUser($user, $role, true);

        return true;
    }

    private function revokeCurrentRememberToken(): void
    {
        $rawCookie = $_COOKIE[self::REMEMBER_COOKIE] ?? '';
        if (is_string($rawCookie) && $rawCookie !== '') {
            $decoded = base64_decode($rawCookie, true);
            if ($decoded !== false && str_contains($decoded, ':')) {
                [$selector] = explode(':', $decoded, 2);
                if (ctype_xdigit($selector)) {
                    $stmt = $this->db->prepare('DELETE FROM auth_remember_tokens WHERE selector = ?');
                    if ($stmt) {
                        $stmt->bind_param('s', $selector);
                        $stmt->execute();
                        $stmt->close();
                    }
                }
            }
        }
        $this->clearRememberCookie();
    }

    private function deleteTokenById(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM auth_remember_tokens WHERE id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
        }
    }

    private function loadUserRecord(string $userType, int $userId): ?array
    {
        if ($userType === 'Student') {
            // First look up by tbl_uploadstudents.studentid, and fall back to tbl_studentcredentials.credentialid if needed
            $stmt = $this->db->prepare(
                'SELECT u.studentid AS id,
                    u.matriculationno AS regnum,
                    u.fullnames AS surname,
                    c.credentialid,
                    c.email,
                    c.prooffilepath
             FROM tbl_uploadstudents u
             LEFT JOIN tbl_studentcredentials c
               ON LOWER(c.matnum) = LOWER(u.matriculationno)
             WHERE u.studentid = ?
             LIMIT 1'
            );
            $row = null;
            if ($stmt) {
                $stmt->bind_param('i', $userId);
                $stmt->execute();
                $row = $this->fetchAssoc($stmt);
                $stmt->close();
            }

            if (!$row) {
                $stmtCred = $this->db->prepare(
                    'SELECT c.credentialid,
                        c.matnum AS regnum,
                        c.email,
                        c.prooffilepath,
                        u.studentid,
                        u.fullnames AS surname
                 FROM tbl_studentcredentials c
                 LEFT JOIN tbl_uploadstudents u
                   ON LOWER(u.matriculationno) = LOWER(c.matnum)
                 WHERE c.credentialid = ?
                 LIMIT 1'
                );
                if ($stmtCred) {
                    $stmtCred->bind_param('i', $userId);
                    $stmtCred->execute();
                    $row = $this->fetchAssoc($stmtCred);
                    $stmtCred->close();
                }
            }

            if ($row) {
                $resolvedStudentId = (int) ($row['studentid'] ?? $row['id'] ?? 0);
                $resolvedCredId = (int) ($row['credentialid'] ?? 0);
                $resolvedRegnum = (string) ($row['regnum'] ?? '');
                $resolvedEmail = (string) ($row['email'] ?? '');

                $row['id'] = $resolvedStudentId > 0 ? $resolvedStudentId : $resolvedCredId;
                $row['othernames'] = '';
                $row['position'] = 'Student';

                $this->hydrateStudentSession($resolvedStudentId, $resolvedRegnum, $resolvedEmail, $resolvedCredId);

                if (!empty($row['prooffilepath'])) {
                    $avatarFile = basename((string) $row['prooffilepath']);
                    if ($avatarFile !== '' && is_file(__DIR__ . '/../../assets/uploads/avatar/' . $avatarFile)) {
                        $_SESSION['photo'] = 'assets/uploads/avatar/' . $avatarFile;
                    }
                }
            }

            return $row;
        }

        $stmt = $this->db->prepare(
            'SELECT teacherid AS id, tsurname AS surname, tothernames, positionheld AS position, canlogin, tphoto
         FROM teacher
         WHERE teacherid = ?
         LIMIT 1'
        );
        if (!$stmt) {
            return null;
        }
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $row = $this->fetchAssoc($stmt);
        $stmt->close();

        if (!$row || (int) ($row['canlogin'] ?? 0) !== 1) {
            return null;
        }

        if (!empty($row['tphoto'])) {
            $_SESSION['photo'] = 'data:image/jpeg;base64,' . base64_encode((string) $row['tphoto']);
        }

        return $row;
    }

    private function setRememberCookie(string $value, int $expires): void
    {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        setcookie(
            self::REMEMBER_COOKIE,
            $value,
            [
                'expires' => $expires,
                'path' => '/',
                'domain' => '',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]
        );
    }

    private function clearRememberCookie(): void
    {
        $this->setRememberCookie('', time() - 3600);
    }

    // permission gate

    public function gate(): PermissionGate
    {
        $this->ensureSessionStarted();

        $role = (string) ($_SESSION['role'] ?? '');
        $permissions = $_SESSION['permissions'] ?? [];

        if (!is_array($permissions)) {
            $permissions = [];
        }

        // Backfill permissions if an existing session was created before RBAC wiring
        if ($role !== '' && empty($permissions)) {
            $permissions = $this->fetchPermissionsForRole($role);
            $_SESSION['permissions'] = $permissions;
        }

        return new PermissionGate($role, $permissions);
    }

    public function refreshPermissions(): void
    {
        $this->ensureSessionStarted();
        $role = (string) ($_SESSION['role'] ?? '');
        if ($role !== '') {
            $_SESSION['permissions'] = $this->fetchPermissionsForRole($role);
        }
    }

    /**
     * @return string[]
     */
    private function fetchPermissionsForRole(string $roleName): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.slug
         FROM role_permissions rp
         INNER JOIN permissions p ON p.id = rp.permission_id
         INNER JOIN role r ON r.roleid = rp.role_id
         WHERE LOWER(r.role) = LOWER(?)'
        );

        if (!$stmt) {
            return [];
        }

        $stmt->bind_param('s', $roleName);
        $stmt->execute();
        $slugs = $this->fetchAllStrings($stmt);
        $stmt->close();

        return $slugs;
    }

    public function hydrateStudentSession(
        int $studentId = 0,
        ?string $matnum = null,
        ?string $email = null,
        ?int $credentialId = null
    ): void {
        $this->ensureSessionStarted();

        $resolvedMatnum = trim((string) ($matnum ?? ($_SESSION['matnum'] ?? $_SESSION['sregnum'] ?? '')));
        $resolvedEmail = trim((string) ($email ?? ($_SESSION['student_email'] ?? '')));
        $resolvedCredId = $credentialId ?? (int) ($_SESSION['credential_id'] ?? 0);
        $resolvedStudentId = $studentId > 0 ? $studentId : (int) ($_SESSION['sid'] ?? 0);

        if ($resolvedStudentId > 0 || $resolvedMatnum !== '') {
            $sql = 'SELECT u.studentid,
                       u.matriculationno,
                       u.fullnames,
                       c.credentialid,
                       c.matnum AS cred_matnum,
                       c.email AS cred_email,
                       c.prooffilepath
                FROM tbl_uploadstudents u
                LEFT JOIN tbl_studentcredentials c
                  ON LOWER(c.matnum) = LOWER(u.matriculationno)
                WHERE ' . ($resolvedStudentId > 0 ? 'u.studentid = ?' : 'LOWER(u.matriculationno) = LOWER(?)') . '
                LIMIT 1';

            $stmt = $this->db->prepare($sql);
            if ($stmt) {
                if ($resolvedStudentId > 0) {
                    $stmt->bind_param('i', $resolvedStudentId);
                } else {
                    $stmt->bind_param('s', $resolvedMatnum);
                }
                $stmt->execute();
                $row = $this->fetchAssoc($stmt);
                $stmt->close();

                if ($row) {
                    $resolvedStudentId = (int) ($row['studentid'] ?? $resolvedStudentId);
                    if ($resolvedMatnum === '') {
                        $resolvedMatnum = (string) ($row['matriculationno'] ?: $row['cred_matnum'] ?: '');
                    }
                    if ($resolvedEmail === '') {
                        $resolvedEmail = (string) ($row['cred_email'] ?? '');
                    }
                    if ($resolvedCredId <= 0 && !empty($row['credentialid'])) {
                        $resolvedCredId = (int) $row['credentialid'];
                    }
                    if ((string) ($_SESSION['surname'] ?? '') === '' && !empty($row['fullnames'])) {
                        $_SESSION['surname'] = (string) $row['fullnames'];
                    }
                    if (!empty($row['prooffilepath'])) {
                        $avatarFile = basename((string) $row['prooffilepath']);
                        if ($avatarFile !== '' && is_file(__DIR__ . '/../../assets/uploads/avatar/' . $avatarFile)) {
                            $_SESSION['photo'] = 'assets/uploads/avatar/' . $avatarFile;
                        }
                    }
                }
            }
        }

        $_SESSION['sid'] = $resolvedStudentId;
        $_SESSION['credential_id'] = $resolvedCredId;
        $_SESSION['matnum'] = $resolvedMatnum;
        $_SESSION['sregnum'] = $resolvedMatnum;
        $_SESSION['student_email'] = $resolvedEmail;
        $_SESSION['auth'] = [
            'credential' => $resolvedCredId,
            'matnum' => $resolvedMatnum,
            'email' => $resolvedEmail,
        ];
    }
}
