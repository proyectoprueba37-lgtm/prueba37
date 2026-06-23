<?php

declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $params = session_get_cookie_params();
    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $params['path'] ?: '/',
        'domain' => $params['domain'] ?: '',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => COOKIE_SAMESITE,
    ]);
    session_start();
}

function app_url(string $path = ''): string
{
    if (APP_BASE_URL !== '') {
        return rtrim(APP_BASE_URL, '/') . '/' . ltrim($path, '/');
    }

    $scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $scriptName = rtrim($scriptName, '/');

    if ($path === '') {
        return $scriptName === '' ? '/' : $scriptName . '/';
    }

    return ($scriptName === '' ? '' : $scriptName) . '/' . ltrim($path, '/');
}

function redirect_to(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message === null) {
        $value = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $value;
    }

    $_SESSION['flash'][$key] = $message;
    return null;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function money(float|int|string|null $value, ?string $currency = null): string
{
    // Anglo-style: thousands separator comma, decimal point
    $amount = number_format((float) $value, 2, '.', ',');
    $symbol = match ($currency ?: ($_SESSION['user_config']['moneda'] ?? 'PEN')) {
        'USD' => '$',
        'EUR' => '€',
        default => 'S/',
    };

    return $symbol . ' ' . $amount;
}

function currency_code(): string
{
    return $_SESSION['user_config']['moneda'] ?? 'PEN';
}

function to_decimal(?string $value): float
{
    if ($value === null || $value === '') {
        return 0.0;
    }

    // Accept anglo-style input: commas as thousands separators, dot as decimal separator.
    // Remove any characters except digits, dot and minus, then strip commas and spaces.
    $clean = preg_replace('/[^\d\.\- ,]/', '', (string) $value);
    $clean = str_replace([',', ' '], ['', ''], $clean);

    // If multiple dots remain, assume all but last are thousands separators removed; join them.
    if (substr_count($clean, '.') > 1) {
        $parts = explode('.', $clean);
        $dec = array_pop($parts);
        $clean = implode('', $parts) . '.' . $dec;
    }

    return (float) $clean;
}

function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $posted = $_POST['csrf_token'] ?? '';
    if (!$posted || !hash_equals($_SESSION['csrf_token'] ?? '', (string) $posted)) {
        http_response_code(419);
        exit('Token CSRF inválido.');
    }
}

function page_title(string $title): string
{
    return $title . ' | ' . APP_NAME;
}

function format_date(?string $date): string
{
    if (!$date) {
        return '-';
    }

    try {
        return (new DateTime($date))->format('d/m/Y');
    } catch (Throwable) {
        return $date;
    }
}

function badge_status(string $status): string
{
    $class = match (mb_strtolower($status)) {
        'cancelada', 'cancelado', 'completado' => 'bg-success',
        'en proceso', 'pendiente' => 'bg-warning text-dark',
        'vencido' => 'bg-danger',
        'al día', 'al dia' => 'bg-primary',
        default => 'bg-secondary',
    };

    return '<span class="badge ' . $class . '">' . e($status) . '</span>';
}

function active_nav(string $page, string $current): string
{
    return $page === $current ? 'active' : '';
}

function ensure_logged_in(): void
{
    if (empty($_SESSION['user_id'])) {
        redirect_to('index.php');
    }
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'nombre' => $_SESSION['user_name'] ?? '',
        'usuario' => $_SESSION['user_username'] ?? '',
        'foto' => $_SESSION['user_photo'] ?? '',
        'correo' => $_SESSION['user_email'] ?? '',
    ];
}

function current_period(): string
{
    return date('Y-m');
}

function ensure_monthly_fixed_gastos(int $userId): void
{
    static $processed = [];

    $period = current_period();
    $cacheKey = $userId . '|' . $period;
    if (isset($processed[$cacheKey])) {
        return;
    }

    $processed[$cacheKey] = true;

    $check = db()->prepare('SELECT COUNT(*) FROM gastos_fijos_generados WHERE usuario_id = :usuario_id AND periodo = :periodo');
    $check->execute(['usuario_id' => $userId, 'periodo' => $period]);
    if ((int) $check->fetchColumn() > 0) {
        return;
    }

    $stmt = db()->prepare('SELECT * FROM gastos_fijos WHERE usuario_id = :usuario_id AND estado = "Activo" ORDER BY id ASC');
    $stmt->execute(['usuario_id' => $userId]);
    $fixedRows = $stmt->fetchAll();
    if (!$fixedRows) {
        return;
    }

    $daysInMonth = (int) date('t');
    $insert = db()->prepare('INSERT IGNORE INTO gastos_fijos_generados (usuario_id, gasto_fijo_id, periodo, fecha_generacion, nombre_gasto, categoria, monto, dia_vencimiento, observaciones, estado) VALUES (:usuario_id, :gasto_fijo_id, :periodo, :fecha_generacion, :nombre_gasto, :categoria, :monto, :dia_vencimiento, :observaciones, :estado)');

    foreach ($fixedRows as $row) {
        $dueDay = max(1, min((int) ($row['dia_vencimiento'] ?? 1), $daysInMonth));
        $insert->execute([
            'usuario_id' => $userId,
            'gasto_fijo_id' => (int) $row['id'],
            'periodo' => $period,
            'fecha_generacion' => date('Y-m-d'),
            'nombre_gasto' => $row['nombre_gasto'],
            'categoria' => $row['categoria'],
            'monto' => $row['monto'],
            'dia_vencimiento' => $dueDay,
            'observaciones' => $row['observaciones'],
            'estado' => $row['estado'],
        ]);
    }
}
