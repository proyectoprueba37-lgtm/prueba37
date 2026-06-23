<?php

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Finanzas Personales Pro');
}

if (!defined('APP_VERSION')) {
    define('APP_VERSION', '1.0.0');
}

if (!defined('APP_TIMEZONE')) {
    define('APP_TIMEZONE', 'America/Lima');
}

date_default_timezone_set(APP_TIMEZONE);

if (!defined('DB_HOST')) {
    define('DB_HOST', '127.0.0.1');
}

if (!defined('DB_NAME')) {
    define('DB_NAME', 'finanzas_personales');
}

if (!defined('DB_USER')) {
    define('DB_USER', 'root');
}

if (!defined('DB_PASS')) {
    define('DB_PASS', '');
}

if (!defined('DB_CHARSET')) {
    define('DB_CHARSET', 'utf8mb4');
}

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', 'http://127.0.0.1:8000');
}

if (!defined('SESSION_NAME')) {
    define('SESSION_NAME', 'finanzas_personales_session');
}

if (!defined('COOKIE_SAMESITE')) {
    define('COOKIE_SAMESITE', 'Lax');
}
