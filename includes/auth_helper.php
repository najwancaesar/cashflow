<?php
require_once __DIR__ . '/session_init.php';

if (!function_exists('cashflow_read_app_config_array')) {
    /**
     * Load application configuration array from includes/config.php if available.
     */
    function cashflow_read_app_config_array()
    {
        $configFile = __DIR__ . '/config.php';
        if (!is_file($configFile)) {
            return [];
        }

        $loaded = require $configFile;
        return is_array($loaded) ? $loaded : [];
    }
}

if (!function_exists('cashflow_is_public_registration_enabled')) {
    /**
     * Determine whether public registration is explicitly enabled (default: false).
     */
    function cashflow_is_public_registration_enabled()
    {
        $config = cashflow_read_app_config_array();
        if (array_key_exists('allow_public_registration', $config)) {
            return $config['allow_public_registration'] === true;
        }

        $envVal = getenv('ALLOW_PUBLIC_REGISTRATION');
        if ($envVal === false && array_key_exists('ALLOW_PUBLIC_REGISTRATION', $_ENV)) {
            $envVal = $_ENV['ALLOW_PUBLIC_REGISTRATION'];
        }
        if ($envVal === false && array_key_exists('ALLOW_PUBLIC_REGISTRATION', $_SERVER)) {
            $envVal = $_SERVER['ALLOW_PUBLIC_REGISTRATION'];
        }

        if ($envVal !== false && $envVal !== null) {
            return in_array(strtolower(trim((string) $envVal)), ['1', 'true', 'yes', 'on'], true);
        }

        return false;
    }
}

if (!function_exists('cashflow_clear_session_and_cookie')) {
    /**
     * Destroy the active PHP session, expire the session cookie, and start a fresh empty session.
     */
    function cashflow_clear_session_and_cookie()
    {
        cashflow_start_session();

        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_unset();
            session_destroy();
        }

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?? '',
                    'secure' => (bool) ($params['secure'] ?? cashflow_is_https_request()),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        if (!headers_sent()) {
            session_id('');
            cashflow_start_session();
        }
    }
}

if (!function_exists('cashflow_fetch_active_session_user')) {
    /**
     * Validate current session against user.is_active and synchronize session role/identity.
     *
     * Returns:
     *  - array with user row when valid and active
     *  - null when not logged in
     *  - false when logged-in user is missing or inactive (session cleared)
     */
    function cashflow_fetch_active_session_user($con)
    {
        cashflow_start_session();

        $userId = (int) ($_SESSION['id_user'] ?? 0);
        if ($userId <= 0 || !isset($_SESSION['nama'])) {
            return null;
        }

        $stmt = $con->prepare("SELECT id_user, username, nama, role, is_active FROM user WHERE id_user = ? LIMIT 1");
        if (!$stmt) {
            error_log('CashFlow session user verification prepare failed.');
            return false;
        }

        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result ? $result->fetch_assoc() : null;
        $stmt->close();

        if (!$row || (string) ($row['is_active'] ?? '') !== '1') {
            cashflow_clear_session_and_cookie();
            return false;
        }

        $_SESSION['id_user'] = (int) $row['id_user'];
        $_SESSION['username'] = (string) $row['username'];
        $_SESSION['nama'] = (string) $row['nama'];
        $_SESSION['role'] = (strtolower((string) ($row['role'] ?? '')) === 'admin') ? 'admin' : 'user';

        return $row;
    }
}

if (!function_exists('cashflow_require_active_session_user')) {
    /**
     * Enforce an active authenticated session backed by DB check, redirecting if invalid/inactive.
     */
    function cashflow_require_active_session_user($con, $unauthRedirect = 'login.php', $inactiveRedirect = 'login.php', $silentUnauth = false)
    {
        $status = cashflow_fetch_active_session_user($con);

        if ($status === null) {
            if ($silentUnauth) {
                if (!headers_sent()) {
                    header('Location: ' . $unauthRedirect);
                    exit;
                }
            }
            if (function_exists('show_sweetalert_and_redirect')) {
                show_sweetalert_and_redirect('Login diperlukan', 'Silakan login terlebih dahulu.', 'warning', $unauthRedirect);
            }
            header('Location: ' . $unauthRedirect);
            exit;
        }

        if ($status === false) {
            if (function_exists('show_sweetalert_and_redirect')) {
                show_sweetalert_and_redirect(
                    'Sesi berakhir',
                    'Akun Anda telah dinonaktifkan atau sesi tidak lagi valid. Silakan login kembali.',
                    'warning',
                    $inactiveRedirect
                );
            }
            header('Location: ' . $inactiveRedirect);
            exit;
        }

        return (int) $status['id_user'];
    }
}
