<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['user_id']) || try_remember_login()) {
    redirect_to('dashboard.php');
}

$errors = [];

if (is_post()) {
    verify_csrf();

    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $remember = !empty($_POST['recordar']);

    if (!login_user($usuario, $password, $remember)) {
        $errors[] = 'Credenciales inválidas.';
    } else {
        flash('success', 'Sesión iniciada correctamente.');
        redirect_to('dashboard.php');
    }
}

$pageTitle = 'Iniciar sesión';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="auth-grid">
    <div class="auth-hero text-white">
        <div class="brand-block mb-4">
            <div class="brand-badge"><i class="bi bi-wallet2"></i></div>
            <div>
                <div class="brand-title"><?= e(APP_NAME) ?></div>
                <small class="text-muted">Gestión financiera personal</small>
            </div>
        </div>
        <h1 class="display-5 fw-bold">Controla ingresos, gastos, ahorros, deudas y préstamos en un solo lugar.</h1>
        <p class="lead mt-3">Diseño moderno, paneles visuales y base de datos MySQL lista para desplegar en servidor web.</p>
        <div class="row g-3 mt-4">
            <div class="col-md-6"><div class="summary-card h-100"><h5 class="mb-2">Dashboard</h5><p class="mb-0 text-muted">Indicadores y gráficos en tiempo real.</p></div></div>
            <div class="col-md-6"><div class="summary-card h-100"><h5 class="mb-2">Reportes</h5><p class="mb-0 text-muted">Exportación a Excel y PDF.</p></div></div>
            <div class="col-md-6"><div class="summary-card h-100"><h5 class="mb-2">Sesión protegida</h5><p class="mb-0 text-muted">Login seguro y recordar sesión.</p></div></div>
            <div class="col-md-6"><div class="summary-card h-100"><h5 class="mb-2">Configuración</h5><p class="mb-0 text-muted">Moneda, foto, perfil y metas.</p></div></div>
        </div>
    </div>
    <div class="auth-card text-white">
        <h2 class="mb-1">Ingresar</h2>
        <p class="text-muted">Accede con tu usuario y contraseña.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <?php if ($message = flash('success')): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-12">
                <label class="form-label">Usuario</label>
                <input type="text" class="form-control" name="usuario" required>
            </div>
            <div class="col-12">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="password" required>
            </div>
            <div class="col-12 d-flex justify-content-between align-items-center gap-3 flex-wrap">
                <label class="form-check text-muted mb-0">
                    <input type="checkbox" class="form-check-input me-2" name="recordar"> Recordar sesión
                </label>
                <a href="<?= e(app_url('recuperar.php')) ?>" class="link-light">Recuperación de contraseña</a>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-accent btn-lg" type="submit">Ingresar</button>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
