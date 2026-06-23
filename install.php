<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$errors = [];
$success = null;

if (is_post()) {
    verify_csrf();

    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $moneda = in_array(($_POST['moneda'] ?? 'PEN'), ['PEN', 'USD', 'EUR'], true) ? (string) $_POST['moneda'] : 'PEN';
    $metaMensual = to_decimal((string) ($_POST['meta_ahorro_mensual'] ?? '0'));
    $metaAnual = to_decimal((string) ($_POST['meta_ahorro_anual'] ?? '0'));

    if ($nombre === '' || $usuario === '' || $password === '') {
        $errors[] = 'Completa los datos del administrador inicial.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id FROM usuarios WHERE usuario = :usuario LIMIT 1');
        $stmt->execute(['usuario' => $usuario]);
        if ($stmt->fetch()) {
            $errors[] = 'Ese usuario ya existe.';
        }
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db()->beginTransaction();
        try {
            $stmt = db()->prepare('INSERT INTO usuarios (nombre, usuario, correo, password_hash, role) VALUES (:nombre, :usuario, :correo, :password_hash, :role)');
            $stmt->execute([
                'nombre' => $nombre,
                'usuario' => $usuario,
                'correo' => $correo !== '' ? $correo : null,
                'password_hash' => $hash,
                'role' => 'admin',
            ]);

            $userId = (int) db()->lastInsertId();
            $stmt = db()->prepare('INSERT INTO configuracion (usuario_id, moneda, meta_ahorro_mensual, meta_ahorro_anual, theme) VALUES (:usuario_id, :moneda, :meta_mensual, :meta_anual, :theme)');
            $stmt->execute([
                'usuario_id' => $userId,
                'moneda' => $moneda,
                'meta_mensual' => $metaMensual,
                'meta_anual' => $metaAnual,
                'theme' => 'dark',
            ]);

            db()->commit();
            $success = 'Administrador inicial creado. Ya puedes iniciar sesión con ese usuario.';
        } catch (Throwable $exception) {
            db()->rollBack();
            $errors[] = 'No fue posible completar la instalación: ' . $exception->getMessage();
        }
    }
}

$pageTitle = 'Instalación';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="auth-grid">
    <div class="auth-hero text-white">
        <div class="brand-block mb-4">
            <div class="brand-badge"><i class="bi bi-shield-lock"></i></div>
            <div>
                <div class="brand-title"><?= e(APP_NAME) ?></div>
                <small class="text-muted">Asistente de instalación</small>
            </div>
        </div>
        <h1 class="display-6 fw-bold">Configura tu administrador inicial</h1>
        <p class="lead mt-3">Primero importa <strong>sql/schema.sql</strong> en MySQL. Después completa este formulario para crear el usuario administrador, la configuración inicial y el acceso al sistema.</p>
        <div class="summary-card mt-4">
            <h5>Incluye</h5>
            <ul class="mb-0">
                <li>Autenticación con usuario y contraseña</li>
                <li>Sesión protegida y recordar sesión</li>
                <li>Moneda base y metas de ahorro</li>
                <li>Base lista para módulos financieros</li>
            </ul>
        </div>
    </div>
    <div class="auth-card text-white">
        <h2 class="mb-1">Crear administrador</h2>
        <p class="text-muted">Usa estos datos para el acceso inicial.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-12">
                <label class="form-label">Nombre completo</label>
                <input type="text" class="form-control" name="nombre" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Usuario</label>
                <input type="text" class="form-control" name="usuario" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Correo de recuperación</label>
                <input type="email" class="form-control" name="correo" placeholder="opcional">
            </div>
            <div class="col-md-6">
                <label class="form-label">Contraseña</label>
                <input type="password" class="form-control" name="password" required>
            </div>
            <div class="col-md-6">
                <label class="form-label">Moneda</label>
                <select class="form-select" name="moneda">
                    <option value="PEN">PEN</option>
                    <option value="USD">USD</option>
                    <option value="EUR">EUR</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Meta ahorro mensual</label>
                <input type="number" step="0.01" class="form-control" name="meta_ahorro_mensual" value="0">
            </div>
            <div class="col-md-6">
                <label class="form-label">Meta ahorro anual</label>
                <input type="number" step="0.01" class="form-control" name="meta_ahorro_anual" value="0">
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-accent btn-lg" type="submit">Crear y continuar</button>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
