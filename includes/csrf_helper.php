<?php
require_once __DIR__ . '/session_init.php';

if (!function_exists('generate_csrf_token')) {
    function generate_csrf_token()
    {
        cashflow_start_session();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token($token = null)
    {
        cashflow_start_session();

        $token = $token ?? ($_POST['csrf_token'] ?? '');
        $sessionToken = $_SESSION['csrf_token'] ?? '';

        return is_string($token)
            && is_string($sessionToken)
            && $token !== ''
            && $sessionToken !== ''
            && hash_equals($sessionToken, $token);
    }
}

if (!function_exists('csrf_input')) {
    function csrf_input()
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}
