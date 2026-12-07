<?php

if (!function_exists('cashflow_is_https_request')) {
    function cashflow_is_https_request()
    {
        $https = strtolower(trim((string) ($_SERVER['HTTPS'] ?? '')));
        if ($https !== '' && $https !== 'off') {
            return true;
        }

        $forwardedProto = strtolower(trim((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        if ($forwardedProto !== '') {
            $firstProto = trim(explode(',', $forwardedProto)[0]);
            if ($firstProto === 'https') {
                return true;
            }
        }

        if ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443) {
            return true;
        }

        return false;
    }
}

if (!function_exists('cashflow_start_session')) {
    function cashflow_start_session()
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isHttps = cashflow_is_https_request();

            ini_set('session.use_only_cookies', '1');
            ini_set('session.use_strict_mode', '1');

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);

            session_start();
        }
    }
}
