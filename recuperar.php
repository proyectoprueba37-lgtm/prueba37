<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$errors = [];
$success = null;

if (is_post()) {
    verify_csrf();
    $usuario = trim((string) ($_POST['usuario'] ?? ''));
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $nueva = (string) ($_POST['nueva_password'] ?? '');

    $stmt = db()->prepare('SELECT * FROM usuarios WHERE usuario = :usuario LIMIT 1');
    $stmt->execute(['usuario' => $usuario]);
    $user = $stmt->fetch();

    if (!$user || ($user['correo'] ?? '') !== $correo) {
        $errors[] = 'No pudimos validar los datos ingresados.';
    } elseif (strlen($nueva) < 8) {
        $errors[] = 'La nueva contraseña debe tener al menos 8 caracteres.';
    } else {
        $stmt = db()->prepare('UPDATE usuarios SET password_hash = :hash, remember_token_hash = NULL, remember_token_expires_at = NULL WHERE id = :id');
        $stmt->execute([
            'hash' => password_hash($nueva, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);

        $success = 'Contraseña actualizada. Ya puedes iniciar sesión nuevamente.';
    }
}

$pageTitle = 'Recuperar contraseña';
require __DIR__ . '/includes/layout/header.php';
?>
<section class="auth-grid">
    <div class="auth-hero text-white">
        <div class="brand-block mb-4">
            <div class="brand-badge"><i class="bi bi-key"></i></div>
            <div>
                <div class="brand-title"><?= e(APP_NAME) ?></div>
                <small class="text-muted">Recuperación de acceso</small>
            </div>
        </div>
        <h1 class="display-6 fw-bold">Restablece tu contraseña</h1>
        <p class="lead mt-3">Ingresa tu usuario y correo de recuperación registrados para definir una nueva contraseña.</p>
    </div>
    <div class="auth-card text-white">
        <h2 class="mb-1">Nueva contraseña</h2>
        <p class="text-muted">Protege tu información financiera.</p>

        <?php if ($errors): ?>
            <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-12">
                <label class="form-label">Usuario</label>
                <input type="text" class="form-control" name="usuario" required>
            </div>
            <div class="col-12">
                <label class="form-label">Correo de recuperación</label>
                <input type="email" class="form-control" name="correo" required>
            </div>
            <div class="col-12">
                <label class="form-label">Nueva contraseña</label>
                <input type="password" class="form-control" name="nueva_password" required>
            </div>
            <div class="col-12 d-grid">
                <button class="btn btn-accent btn-lg" type="submit">Actualizar contraseña</button>
            </div>
            <div class="col-12 text-center">
                <a href="<?= e(app_url('index.php')) ?>" class="link-light">Volver al login</a>
            </div>
        </form>
    </div>
</section>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
