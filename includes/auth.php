<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';

function fetch_user_by_username(string $username): ?array
{
    $stmt = db()->prepare('SELECT * FROM usuarios WHERE LOWER(usuario) = LOWER(:usuario) LIMIT 1');
    $stmt->execute(['usuario' => trim($username)]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function fetch_user_by_id(int $id): ?array
{
    $stmt = db()->prepare('SELECT * FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $id]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function set_user_session(array $user): void
{
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['user_name'] = $user['nombre'];
    $_SESSION['user_username'] = $user['usuario'];
    $_SESSION['user_photo'] = $user['foto'] ?? '';
    $_SESSION['user_email'] = $user['correo'] ?? '';
}

function load_user_settings(int $userId): void
{
    $stmt = db()->prepare('SELECT moneda, meta_ahorro_mensual, meta_ahorro_anual, theme FROM configuracion WHERE usuario_id = :usuario_id LIMIT 1');
    $stmt->execute(['usuario_id' => $userId]);
    $config = $stmt->fetch();

    $_SESSION['user_config'] = $config ?: [
        'moneda' => 'PEN',
        'meta_ahorro_mensual' => 0,
        'meta_ahorro_anual' => 0,
        'theme' => 'light',
    ];
}

function login_user(string $username, string $password, bool $remember = false): bool
{
    $user = fetch_user_by_username($username);
    if (!$user || !password_verify($password, $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    set_user_session($user);
    load_user_settings((int) $user['id']);

    if ($remember) {
        $token = bin2hex(random_bytes(32));
        $hash = password_hash($token, PASSWORD_DEFAULT);
        $expires = (new DateTime('+30 days'))->format('Y-m-d H:i:s');
        $stmt = db()->prepare('UPDATE usuarios SET remember_token_hash = :hash, remember_token_expires_at = :expires WHERE id = :id');
        $stmt->execute([
            'hash' => $hash,
            'expires' => $expires,
            'id' => $user['id'],
        ]);

        setcookie('remember_finanzas', $user['id'] . ':' . $token, [
            'expires' => time() + (30 * 24 * 60 * 60),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => COOKIE_SAMESITE,
        ]);
    }

    return true;
}

function try_remember_login(): bool
{
    if (!empty($_SESSION['user_id']) || empty($_COOKIE['remember_finanzas'])) {
        return false;
    }

    [$userId, $token] = array_pad(explode(':', (string) $_COOKIE['remember_finanzas'], 2), 2, '');
    if (!$userId || !$token) {
        return false;
    }

    $user = fetch_user_by_id((int) $userId);
    if (!$user || empty($user['remember_token_hash']) || empty($user['remember_token_expires_at'])) {
        return false;
    }

    if (new DateTime($user['remember_token_expires_at']) < new DateTime('now')) {
        return false;
    }

    if (!password_verify($token, $user['remember_token_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    set_user_session($user);
    load_user_settings((int) $user['id']);

    return true;
}

function logout_user(): void
{
    if (!empty($_SESSION['user_id'])) {
        $stmt = db()->prepare('UPDATE usuarios SET remember_token_hash = NULL, remember_token_expires_at = NULL WHERE id = :id');
        $stmt->execute(['id' => (int) $_SESSION['user_id']]);
    }

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    setcookie('remember_finanzas', '', time() - 42000, '/');
    session_destroy();
}

function auth_bootstrap(): void
{
    try_remember_login();

    if (!empty($_SESSION['user_id'])) {
        load_user_settings((int) $_SESSION['user_id']);
        ensure_monthly_fixed_gastos((int) $_SESSION['user_id']);
    }
}
