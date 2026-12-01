<?php

declare(strict_types=1);

namespace App\Auth;

use mysqli;

class LoginRateLimiter
{
    public function __construct(
        private mysqli $db,
        private int $maxAttempts = 5,
        private int $windowSeconds = 900, // 15 minutes
        private int $lockSeconds = 900    // 15 minutes cooldown
    ) {
    }

    public function buildKey(string $ip, string $username, string $role): string
    {
        $cleanIp = trim($ip) !== '' ? trim($ip) : '0.0.0.0';
        $cleanUser = mb_strtolower(trim($username));
        $cleanRole = mb_strtolower(trim($role));

        return hash('sha256', "{$cleanRole}|{$cleanUser}|{$cleanIp}");
    }

    /**
     * @return array{allowed: bool, retry_after: int}
     */
    public function check(string $bucketKey): array
    {
        $nowTs = time();
        $stmt = $this->db->prepare(
            'SELECT attempts, window_started_at, locked_until
             FROM auth_login_attempts
             WHERE bucket_key = ?
             LIMIT 1'
        );

        if (!$stmt) {
            return ['allowed' => true, 'retry_after' => 0];
        }

        $stmt->bind_param('s', $bucketKey);
        $stmt->execute();
        $stmt->store_result();

        $row = null;
        if ($stmt->num_rows > 0) {
            $attempts = 0;
            $windowStartedAt = null;
            $lockedUntil = null;
            $stmt->bind_result($attempts, $windowStartedAt, $lockedUntil);
            if ($stmt->fetch()) {
                $row = [
                    'attempts' => $attempts,
                    'window_started_at' => $windowStartedAt,
                    'locked_until' => $lockedUntil,
                ];
            }
        }
        $stmt->free_result();
        $stmt->close();

        if (!$row) {
            return ['allowed' => true, 'retry_after' => 0];
        }

        if (!empty($row['locked_until'])) {
            $lockTs = strtotime((string) $row['locked_until']) ?: 0;
            if ($lockTs > $nowTs) {
                return ['allowed' => false, 'retry_after' => $lockTs - $nowTs];
            }
        }

        $windowTs = strtotime((string) $row['window_started_at']) ?: 0;
        if (($nowTs - $windowTs) >= $this->windowSeconds) {
            $this->clear($bucketKey);
            return ['allowed' => true, 'retry_after' => 0];
        }

        if ((int) $row['attempts'] >= $this->maxAttempts) {
            $retryAfter = max(1, ($windowTs + $this->windowSeconds) - $nowTs);
            return ['allowed' => false, 'retry_after' => $retryAfter];
        }

        return ['allowed' => true, 'retry_after' => 0];
    }

    public function recordFailure(string $bucketKey): void
    {
        $nowTs = time();
        $nowSql = date('Y-m-d H:i:s', $nowTs);

        $stmt = $this->db->prepare(
            'SELECT id, attempts, window_started_at, locked_until
             FROM auth_login_attempts
             WHERE bucket_key = ?
             LIMIT 1'
        );

        if (!$stmt) {
            return;
        }

        $stmt->bind_param('s', $bucketKey);
        $stmt->execute();
        $stmt->store_result();

        $row = null;
        if ($stmt->num_rows > 0) {
            $id = 0;
            $attempts = 0;
            $windowStartedAt = null;
            $lockedUntil = null;
            $stmt->bind_result($id, $attempts, $windowStartedAt, $lockedUntil);
            if ($stmt->fetch()) {
                $row = [
                    'id' => $id,
                    'attempts' => $attempts,
                    'window_started_at' => $windowStartedAt,
                    'locked_until' => $lockedUntil,
                ];
            }
        }
        $stmt->free_result();
        $stmt->close();

        if (!$row) {
            $attempts = 1;
            $lockedUntil = $attempts >= $this->maxAttempts
                ? date('Y-m-d H:i:s', $nowTs + $this->lockSeconds)
                : null;

            $ins = $this->db->prepare(
                'INSERT INTO auth_login_attempts (bucket_key, attempts, window_started_at, locked_until)
                 VALUES (?, ?, ?, ?)'
            );
            if ($ins) {
                $ins->bind_param('siss', $bucketKey, $attempts, $nowSql, $lockedUntil);
                $ins->execute();
                $ins->close();
            }
            return;
        }

        $windowTs = strtotime((string) $row['window_started_at']) ?: 0;
        $windowExpired = ($nowTs - $windowTs) >= $this->windowSeconds;

        $attempts = $windowExpired ? 1 : ((int) $row['attempts'] + 1);
        $newWindowSql = $windowExpired ? $nowSql : (string) $row['window_started_at'];
        $lockedUntil = $attempts >= $this->maxAttempts
            ? date('Y-m-d H:i:s', $nowTs + $this->lockSeconds)
            : null;

        $upd = $this->db->prepare(
            'UPDATE auth_login_attempts
             SET attempts = ?, window_started_at = ?, locked_until = ?
             WHERE bucket_key = ?'
        );
        if ($upd) {
            $upd->bind_param('isss', $attempts, $newWindowSql, $lockedUntil, $bucketKey);
            $upd->execute();
            $upd->close();
        }
    }

    public function clear(string $bucketKey): void
    {
        $stmt = $this->db->prepare('DELETE FROM auth_login_attempts WHERE bucket_key = ?');
        if ($stmt) {
            $stmt->bind_param('s', $bucketKey);
            $stmt->execute();
            $stmt->close();
        }
    }
}
