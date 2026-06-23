<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];

if (is_post()) {
    verify_csrf();
    $nombre = trim((string) ($_POST['nombre'] ?? ''));
    $correo = trim((string) ($_POST['correo'] ?? ''));
    $moneda = in_array((string) ($_POST['moneda'] ?? 'PEN'), ['PEN', 'USD', 'EUR'], true) ? (string) $_POST['moneda'] : 'PEN';
    $metaMensual = to_decimal((string) ($_POST['meta_ahorro_mensual'] ?? '0'));
    $metaAnual = to_decimal((string) ($_POST['meta_ahorro_anual'] ?? '0'));
    $metaAcumulado = to_decimal((string) ($_POST['meta_ahorro_acumulado'] ?? '0'));
    $passwordActual = (string) ($_POST['password_actual'] ?? '');
    $nuevaPassword = (string) ($_POST['nueva_password'] ?? '');

    $stmt = db()->prepare('SELECT password_hash FROM usuarios WHERE id = :id LIMIT 1');
    $stmt->execute(['id' => $userId]);
    $storedHash = (string) $stmt->fetchColumn();

    if (!password_verify($passwordActual, $storedHash)) {
        flash('error', 'La contraseña actual no es válida.');
        redirect_to('configuracion.php');
    }

    $stmt = db()->prepare('UPDATE usuarios SET nombre = :nombre, correo = :correo WHERE id = :id');
    $stmt->execute(['nombre' => $nombre, 'correo' => $correo ?: null, 'id' => $userId]);

    if (!empty($_FILES['foto']['name'])) {
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = mime_content_type($_FILES['foto']['tmp_name']);
        if (isset($allowed[$mime]) && is_uploaded_file($_FILES['foto']['tmp_name'])) {
            $fileName = 'user_' . $userId . '_' . time() . '.' . $allowed[$mime];
            $target = __DIR__ . '/assets/uploads/' . $fileName;
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $target)) {
                $relative = 'assets/uploads/' . $fileName;
                $stmt = db()->prepare('UPDATE usuarios SET foto = :foto WHERE id = :id');
                $stmt->execute(['foto' => $relative, 'id' => $userId]);
                $_SESSION['user_photo'] = $relative;
            }
        }
    }

    if ($nuevaPassword !== '') {
        $stmt = db()->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => password_hash($nuevaPassword, PASSWORD_DEFAULT), 'id' => $userId]);
    }

    $stmt = db()->prepare('UPDATE configuracion SET moneda = :moneda, meta_ahorro_mensual = :meta_mensual, meta_ahorro_anual = :meta_anual, meta_ahorro_acumulado = :meta_acumulado WHERE usuario_id = :usuario_id');
    $stmt->execute(['moneda' => $moneda, 'meta_mensual' => $metaMensual, 'meta_anual' => $metaAnual, 'meta_acumulado' => $metaAcumulado, 'usuario_id' => $userId]);

    $_SESSION['user_name'] = $nombre;
    $_SESSION['user_email'] = $correo;
    $_SESSION['user_config'] = ['moneda' => $moneda, 'meta_ahorro_mensual' => $metaMensual, 'meta_ahorro_anual' => $metaAnual, 'meta_ahorro_acumulado' => $metaAcumulado, 'theme' => 'dark'];
    flash('success', 'Configuración actualizada.');
    redirect_to('configuracion.php');
}

$stmt = db()->prepare('SELECT u.nombre, u.correo, u.foto, c.moneda, c.meta_ahorro_mensual, c.meta_ahorro_anual, c.meta_ahorro_acumulado FROM usuarios u LEFT JOIN configuracion c ON c.usuario_id = u.id WHERE u.id = :id LIMIT 1');
$stmt->execute(['id' => $userId]);
$config = $stmt->fetch() ?: [];

$pageTitle = 'Configuración';
$currentPage = 'configuracion';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="glass-card">
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <form method="post" class="row g-3" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="col-md-6"><label class="form-label">Nombre</label><input class="form-control" name="nombre" value="<?= e($config['nombre'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Correo</label><input type="email" class="form-control" name="correo" value="<?= e($config['correo'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Moneda</label><select class="form-select" name="moneda"><option value="PEN" <?= (($config['moneda'] ?? '') === 'PEN') ? 'selected' : '' ?>>PEN</option><option value="USD" <?= (($config['moneda'] ?? '') === 'USD') ? 'selected' : '' ?>>USD</option><option value="EUR" <?= (($config['moneda'] ?? '') === 'EUR') ? 'selected' : '' ?>>EUR</option></select></div>
        <div class="col-md-6"><label class="form-label">Foto de usuario</label><input type="file" class="form-control" name="foto" accept="image/*"></div>
        <div class="col-md-6"><label class="form-label">Meta ahorro mensual</label><input type="number" step="0.01" class="form-control" name="meta_ahorro_mensual" value="<?= e((string) ($config['meta_ahorro_mensual'] ?? '0')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Meta ahorro anual</label><input type="number" step="0.01" class="form-control" name="meta_ahorro_anual" value="<?= e((string) ($config['meta_ahorro_anual'] ?? '0')) ?>"></div>
        <div class="col-md-6"><label class="form-label">Contraseña actual</label><input type="password" class="form-control" name="password_actual" required></div>
        <div class="col-md-6"><label class="form-label">Nueva contraseña</label><input type="password" class="form-control" name="nueva_password" placeholder="Opcional"></div>
        <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Guardar configuración</button></div>
    </form>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
