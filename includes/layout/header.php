<?php

declare(strict_types=1);

require_once __DIR__ . '/../auth.php';
auth_bootstrap();

$currentPage = $currentPage ?? '';
$pageTitle = $pageTitle ?? APP_NAME;
$user = current_user();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css" rel="stylesheet">
    <link href="<?= e(app_url('assets/css/app.css')) ?>" rel="stylesheet">
</head>
<body class="app-shell">
<div class="app-background"></div>
<?php if ($user): ?>
<div class="app-layout">
    <aside class="sidebar">
        <div class="brand-block">
            <div class="brand-badge"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="brand-title"><?= e(APP_NAME) ?></div>
                <small class="text-muted">Control financiero personal</small>
            </div>
        </div>
        <div class="sidebar-user">
            <div class="avatar">
                <?php if (!empty($user['foto'])): ?>
                    <img src="<?= e($user['foto']) ?>" alt="Foto de usuario">
                <?php else: ?>
                    <span><?= e(mb_substr($user['nombre'] ?: $user['usuario'], 0, 1)) ?></span>
                <?php endif; ?>
            </div>
            <div>
                <div class="fw-semibold"><?= e($user['nombre'] ?: $user['usuario']) ?></div>
                <small class="text-muted"><?= e($user['correo'] ?: 'Sin correo') ?></small>
            </div>
        </div>
        <nav class="sidebar-nav">
            <a class="nav-link <?= e(active_nav('dashboard', $currentPage)) ?>" href="<?= e(app_url('dashboard.php')) ?>"><i class="bi bi-speedometer2"></i> Dashboard</a>
            <a class="nav-link <?= e(active_nav('ingresos', $currentPage)) ?>" href="<?= e(app_url('ingresos.php')) ?>"><i class="bi bi-cash-stack"></i> Ingresos</a>
            <a class="nav-link <?= e(active_nav('gastos', $currentPage)) ?>" href="<?= e(app_url('gastos.php')) ?>"><i class="bi bi-bag-dash"></i> Gastos del mes</a>
            <a class="nav-link <?= e(active_nav('ahorros', $currentPage)) ?>" href="<?= e(app_url('ahorros.php')) ?>"><i class="bi bi-piggy-bank"></i> Ahorros</a>
            <a class="nav-link <?= e(active_nav('deudas', $currentPage)) ?>" href="<?= e(app_url('deudas.php')) ?>"><i class="bi bi-clipboard2-check"></i> Deudas</a>
            <a class="nav-link <?= e(active_nav('prestamos', $currentPage)) ?>" href="<?= e(app_url('prestamos.php')) ?>"><i class="bi bi-currency-exchange"></i> Préstamos</a>
            <a class="nav-link <?= e(active_nav('reportes', $currentPage)) ?>" href="<?= e(app_url('reportes.php')) ?>"><i class="bi bi-file-earmark-bar-graph"></i> Reportes</a>
            <a class="nav-link <?= e(active_nav('configuracion', $currentPage)) ?>" href="<?= e(app_url('configuracion.php')) ?>"><i class="bi bi-gear"></i> Configuración</a>
        </nav>
        <a class="btn btn-outline-light sidebar-logout" href="<?= e(app_url('logout.php')) ?>"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
    </aside>
    <div class="content-wrap">
        <header class="topbar">
            <button class="btn btn-soft d-lg-none" id="sidebarToggle"><i class="bi bi-list"></i></button>
            <div>
                <h1 class="page-heading mb-1"><?= e($pageTitle) ?></h1>
                <p class="text-muted mb-0">Bienvenido al centro de control de tus finanzas personales.</p>
            </div>
            <div class="topbar-actions">
                <div class="currency-pill"><i class="bi bi-cash-coin"></i> <?= e(currency_code()) ?></div>
                <div class="user-chip"><i class="bi bi-person-circle"></i> <?= e($user['nombre'] ?: $user['usuario']) ?></div>
            </div>
        </header>
        <main class="main-content">
<?php else: ?>
<main class="auth-page">
<?php endif; ?>
