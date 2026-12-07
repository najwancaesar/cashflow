<?php

date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors', '0');
ini_set('log_errors', '1');

if (!function_exists('cashflow_render_service_unavailable')) {
    function cashflow_render_service_unavailable()
    {
        http_response_code(503);
        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Layanan Tidak Tersedia</title></head>'
            . '<body style="font-family:sans-serif;text-align:center;padding:60px;">'
            . '<h2>Layanan Sementara Tidak Tersedia</h2>'
            . '<p>Terjadi kesalahan koneksi. Silakan coba lagi beberapa saat atau hubungi administrator.</p>'
            . '</body></html>';
        exit;
    }
}

if (!function_exists('cashflow_env_value')) {
    function cashflow_env_value($name)
    {
        $value = getenv($name);
        if ($value !== false) {
            return (string) $value;
        }

        if (array_key_exists($name, $_ENV)) {
            return (string) $_ENV[$name];
        }

        if (array_key_exists($name, $_SERVER)) {
            return (string) $_SERVER[$name];
        }

        return null;
    }
}

if (!function_exists('cashflow_load_db_config')) {
    function cashflow_load_db_config()
    {
        $configFile = __DIR__ . '/config.php';

        if (is_file($configFile)) {
            $loaded = require $configFile;
            if (!is_array($loaded)) {
                error_log('CashFlow DB config error: includes/config.php must return an array.');
                return null;
            }

            $host = trim((string) ($loaded['db_host'] ?? ''));
            $port = (int) ($loaded['db_port'] ?? 3306);
            $user = trim((string) ($loaded['db_user'] ?? ''));
            $hasPass = array_key_exists('db_pass', $loaded);
            $pass = $hasPass ? (string) $loaded['db_pass'] : '';
            $name = trim((string) ($loaded['db_name'] ?? ''));
            $appEnv = strtolower(trim((string) ($loaded['app_env'] ?? 'production')));

            if ($host === '' || $user === '' || $name === '' || !$hasPass) {
                error_log('CashFlow DB config error: incomplete database configuration in includes/config.php.');
                return null;
            }

            return [
                'app_env' => $appEnv,
                'db_host' => $host,
                'db_port' => $port > 0 ? $port : 3306,
                'db_user' => $user,
                'db_pass' => $pass,
                'db_name' => $name,
            ];
        }

        $host = cashflow_env_value('DB_HOST');
        $port = cashflow_env_value('DB_PORT');
        $user = cashflow_env_value('DB_USER');
        $pass = cashflow_env_value('DB_PASS');
        $name = cashflow_env_value('DB_NAME');
        $appEnv = cashflow_env_value('APP_ENV');

        if ($host === null || trim($host) === '' || $user === null || trim($user) === '' || $name === null || trim($name) === '') {
            error_log('CashFlow DB config error: includes/config.php not found and required DB_* environment variables are missing.');
            return null;
        }

        $parsedPort = ($port !== null && trim($port) !== '') ? (int) $port : 3306;

        return [
            'app_env' => ($appEnv !== null && trim($appEnv) !== '') ? strtolower(trim($appEnv)) : 'production',
            'db_host' => trim($host),
            'db_port' => $parsedPort > 0 ? $parsedPort : 3306,
            'db_user' => trim($user),
            'db_pass' => $pass !== null ? $pass : '',
            'db_name' => trim($name),
        ];
    }
}

$dbConfig = cashflow_load_db_config();

if ($dbConfig === null) {
    cashflow_render_service_unavailable();
}

if (($dbConfig['app_env'] ?? '') === 'local') {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

$server = $dbConfig['db_host'];
$port = (int) $dbConfig['db_port'];
$user = $dbConfig['db_user'];
$password = $dbConfig['db_pass'];
$db = $dbConfig['db_name'];

try {
    $con = new mysqli($server, $user, $password, $db, (int) $port);
} catch (Throwable $exception) {
    error_log('CashFlow DB connect_error: ' . $exception->getMessage());
    cashflow_render_service_unavailable();
}

if ($con->connect_error) {
    error_log('CashFlow DB connect_error: ' . $con->connect_error);
    cashflow_render_service_unavailable();
}

$con->set_charset('utf8mb4');
$con->query("SET time_zone = '+07:00'");
