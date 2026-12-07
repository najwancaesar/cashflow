<?php

if (!defined('CASHFLOW_LOGIN_MAX_ATTEMPTS')) {
    define('CASHFLOW_LOGIN_MAX_ATTEMPTS', 5);
}

if (!defined('CASHFLOW_LOGIN_WINDOW_SECONDS')) {
    define('CASHFLOW_LOGIN_WINDOW_SECONDS', 600);
}

if (!function_exists('cashflow_login_client_ip')) {
    /**
     * Resolve client IP address safely without trusting spoofable proxy headers.
     */
    function cashflow_login_client_ip()
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
        return $ip !== '' ? substr($ip, 0, 45) : '0.0.0.0';
    }
}

if (!function_exists('cashflow_login_attempt_key')) {
    /**
     * Build normalized SHA-256 key combining client IP and username.
     */
    function cashflow_login_attempt_key($ip, $username)
    {
        $cleanUser = trim((string) $username);
        $normUser = function_exists('mb_strtolower')
            ? mb_strtolower($cleanUser, 'UTF-8')
            : strtolower($cleanUser);

        return [
            'key' => hash('sha256', trim((string) $ip) . '|' . $normUser),
            'ip' => substr(trim((string) $ip), 0, 45),
            'username' => substr($normUser, 0, 100),
        ];
    }
}

if (!function_exists('cashflow_format_wait_duration')) {
    /**
     * Format remaining lockout seconds into readable Indonesian minutes/seconds.
     */
    function cashflow_format_wait_duration($seconds)
    {
        $seconds = max(1, (int) $seconds);
        $minutes = intdiv($seconds, 60);
        $secs = $seconds % 60;

        if ($minutes > 0 && $secs > 0) {
            return "{$minutes} menit {$secs} detik";
        }
        if ($minutes > 0) {
            return "{$minutes} menit";
        }

        return "{$secs} detik";
    }
}

if (!function_exists('cashflow_ensure_login_attempts_table')) {
    /**
     * Ensure login_attempts table exists; returns false if DB storage cannot be prepared.
     */
    function cashflow_ensure_login_attempts_table($con)
    {
        static $ready = null;
        if ($ready !== null) {
            return $ready;
        }

        if (!$con) {
            $ready = false;
            return false;
        }

        try {
            $sql = "CREATE TABLE IF NOT EXISTS `login_attempts` (
                `attempt_key` CHAR(64) NOT NULL,
                `ip_address` VARCHAR(45) NOT NULL,
                `username_norm` VARCHAR(100) NOT NULL,
                `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
                `first_attempt_at` INT UNSIGNED NOT NULL,
                `last_attempt_at` INT UNSIGNED NOT NULL,
                `locked_until` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`attempt_key`),
                KEY `idx_login_attempts_last` (`last_attempt_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            $ready = (bool) $con->query($sql);
        } catch (Throwable $exception) {
            error_log('CashFlow login_attempts table init failed: ' . $exception->getMessage());
            $ready = false;
        }

        return $ready;
    }
}

if (!function_exists('cashflow_login_temp_file')) {
    function cashflow_login_temp_file($attemptKey)
    {
        return rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR)
            . DIRECTORY_SEPARATOR
            . 'cashflow_rl_'
            . preg_replace('/[^a-f0-9]/', '', (string) $attemptKey)
            . '.json';
    }
}

if (!function_exists('cashflow_login_file_read_state')) {
    function cashflow_login_file_read_state($attemptKey)
    {
        $path = cashflow_login_temp_file($attemptKey);
        if (!is_file($path)) {
            return null;
        }

        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}

if (!function_exists('cashflow_login_file_write_state')) {
    function cashflow_login_file_write_state($attemptKey, array $state)
    {
        $path = cashflow_login_temp_file($attemptKey);
        $fp = @fopen($path, 'c+');
        if (!$fp) {
            return;
        }
        if (flock($fp, LOCK_EX)) {
            ftruncate($fp, 0);
            fwrite($fp, json_encode($state));
            fflush($fp);
            flock($fp, LOCK_UN);
        }
        fclose($fp);
    }
}

if (!function_exists('cashflow_login_file_clear_state')) {
    function cashflow_login_file_clear_state($attemptKey)
    {
        $path = cashflow_login_temp_file($attemptKey);
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

if (!function_exists('cashflow_login_check_rate_limit')) {
    /**
     * Check whether the current IP + username pair is locked due to failed login attempts.
     */
    function cashflow_login_check_rate_limit($con, $ip, $username)
    {
        $meta = cashflow_login_attempt_key($ip, $username);
        $now = time();

        if (cashflow_ensure_login_attempts_table($con)) {
            $stmt = $con->prepare("SELECT attempts, first_attempt_at, last_attempt_at, locked_until FROM login_attempts WHERE attempt_key = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $meta['key']);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $stmt->close();

                if ($row) {
                    $lockedUntil = (int) ($row['locked_until'] ?? 0);
                    $firstAttemptAt = (int) ($row['first_attempt_at'] ?? 0);

                    if ($lockedUntil > $now) {
                        return [
                            'blocked' => true,
                            'remaining_seconds' => $lockedUntil - $now,
                        ];
                    }

                    if (($lockedUntil > 0 && $lockedUntil <= $now) || ($now - $firstAttemptAt) >= CASHFLOW_LOGIN_WINDOW_SECONDS) {
                        cashflow_login_clear_attempts($con, $ip, $username);
                    }
                }

                return ['blocked' => false, 'remaining_seconds' => 0];
            }
        }

        $state = cashflow_login_file_read_state($meta['key']);
        if ($state) {
            $lockedUntil = (int) ($state['locked_until'] ?? 0);
            $firstAttemptAt = (int) ($state['first_attempt_at'] ?? 0);

            if ($lockedUntil > $now) {
                return [
                    'blocked' => true,
                    'remaining_seconds' => $lockedUntil - $now,
                ];
            }

            if (($lockedUntil > 0 && $lockedUntil <= $now) || ($now - $firstAttemptAt) >= CASHFLOW_LOGIN_WINDOW_SECONDS) {
                cashflow_login_file_clear_state($meta['key']);
            }
        }

        return ['blocked' => false, 'remaining_seconds' => 0];
    }
}

if (!function_exists('cashflow_login_record_failure')) {
    /**
     * Increment failed login counter for IP + username and return lock state.
     */
    function cashflow_login_record_failure($con, $ip, $username)
    {
        $meta = cashflow_login_attempt_key($ip, $username);
        $now = time();

        if (cashflow_ensure_login_attempts_table($con)) {
            $attempts = 0;
            $firstAttemptAt = $now;
            $lockedUntil = 0;

            $stmt = $con->prepare("SELECT attempts, first_attempt_at, locked_until FROM login_attempts WHERE attempt_key = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $meta['key']);
                $stmt->execute();
                $result = $stmt->get_result();
                $row = $result ? $result->fetch_assoc() : null;
                $stmt->close();

                if ($row) {
                    $prevLockedUntil = (int) ($row['locked_until'] ?? 0);
                    $prevFirst = (int) ($row['first_attempt_at'] ?? 0);

                    if (($prevLockedUntil > 0 && $prevLockedUntil <= $now) || ($now - $prevFirst) >= CASHFLOW_LOGIN_WINDOW_SECONDS) {
                        $attempts = 1;
                        $firstAttemptAt = $now;
                    } else {
                        $attempts = (int) ($row['attempts'] ?? 0) + 1;
                        $firstAttemptAt = $prevFirst > 0 ? $prevFirst : $now;
                    }
                } else {
                    $attempts = 1;
                }

                if ($attempts >= CASHFLOW_LOGIN_MAX_ATTEMPTS) {
                    $lockedUntil = $now + CASHFLOW_LOGIN_WINDOW_SECONDS;
                }

                $upsert = $con->prepare("INSERT INTO login_attempts (attempt_key, ip_address, username_norm, attempts, first_attempt_at, last_attempt_at, locked_until)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE
                        attempts = VALUES(attempts),
                        first_attempt_at = VALUES(first_attempt_at),
                        last_attempt_at = VALUES(last_attempt_at),
                        locked_until = VALUES(locked_until)");
                if ($upsert) {
                    $upsert->bind_param('sssiiii', $meta['key'], $meta['ip'], $meta['username'], $attempts, $firstAttemptAt, $now, $lockedUntil);
                    $upsert->execute();
                    $upsert->close();
                }

                return [
                    'attempts' => $attempts,
                    'blocked' => $lockedUntil > $now,
                    'remaining_seconds' => $lockedUntil > $now ? ($lockedUntil - $now) : 0,
                ];
            }
        }

        $state = cashflow_login_file_read_state($meta['key']);
        $attempts = 1;
        $firstAttemptAt = $now;
        $lockedUntil = 0;

        if ($state) {
            $prevLockedUntil = (int) ($state['locked_until'] ?? 0);
            $prevFirst = (int) ($state['first_attempt_at'] ?? 0);
            if (!(($prevLockedUntil > 0 && $prevLockedUntil <= $now) || ($now - $prevFirst) >= CASHFLOW_LOGIN_WINDOW_SECONDS)) {
                $attempts = (int) ($state['attempts'] ?? 0) + 1;
                $firstAttemptAt = $prevFirst > 0 ? $prevFirst : $now;
            }
        }

        if ($attempts >= CASHFLOW_LOGIN_MAX_ATTEMPTS) {
            $lockedUntil = $now + CASHFLOW_LOGIN_WINDOW_SECONDS;
        }

        cashflow_login_file_write_state($meta['key'], [
            'attempts' => $attempts,
            'first_attempt_at' => $firstAttemptAt,
            'last_attempt_at' => $now,
            'locked_until' => $lockedUntil,
        ]);

        return [
            'attempts' => $attempts,
            'blocked' => $lockedUntil > $now,
            'remaining_seconds' => $lockedUntil > $now ? ($lockedUntil - $now) : 0,
        ];
    }
}

if (!function_exists('cashflow_login_clear_attempts')) {
    /**
     * Clear rate limit records for IP + username and prune stale expired rows.
     */
    function cashflow_login_clear_attempts($con, $ip, $username)
    {
        $meta = cashflow_login_attempt_key($ip, $username);

        if (cashflow_ensure_login_attempts_table($con)) {
            $stmt = $con->prepare("DELETE FROM login_attempts WHERE attempt_key = ?");
            if ($stmt) {
                $stmt->bind_param('s', $meta['key']);
                $stmt->execute();
                $stmt->close();
            }

            $cutoff = time() - 86400;
            $cleanup = $con->prepare("DELETE FROM login_attempts WHERE last_attempt_at < ?");
            if ($cleanup) {
                $cleanup->bind_param('i', $cutoff);
                $cleanup->execute();
                $cleanup->close();
            }
        }

        cashflow_login_file_clear_state($meta['key']);
    }
}
