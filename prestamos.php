<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$stmt = db()->prepare('SELECT * FROM prestamos WHERE usuario_id = :usuario_id ORDER BY fecha_prestamo DESC');
$stmt->execute(['usuario_id' => $userId]);
$rows = $stmt->fetchAll();
$prestado = array_sum(array_column($rows, 'monto_prestado'));
$recuperado = array_sum(array_column($rows, 'monto_recuperado'));

$pageTitle = 'Préstamos brindados';
$currentPage = 'prestamos';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="grid-two">
    <div class="glass-card">
        <h5>Registrar préstamo</h5>
        <form method="post" action="prestamos_save.php" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-6"><input class="form-control" name="nombre_persona" placeholder="Nombre de la persona" required></div>
            <div class="col-md-6"><input class="form-control" name="telefono" placeholder="Teléfono"></div>
            <div class="col-12"><textarea class="form-control" name="descripcion" rows="2" placeholder="Descripción"></textarea></div>
            <div class="col-md-4"><input type="number" step="0.01" class="form-control" name="monto_prestado" placeholder="Monto prestado" required></div>
            <div class="col-md-4"><input type="date" class="form-control" name="fecha_prestamo" required></div>
            <div class="col-md-4"><input type="number" class="form-control" name="numero_cuotas" value="1" placeholder="Cuotas"></div>
            <div class="col-md-6"><input type="date" class="form-control" name="fecha_pago_mensual"></div>
            <div class="col-md-6"><select class="form-select" name="estado"><option>Al día</option><option>Pendiente</option><option>Vencido</option><option>Cancelado</option></select></div>
            <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Guardar préstamo</button></div>
        </form>
    </div>
    <div class="glass-card">
        <h5>Resumen</h5>
        <div class="stat-line"><span>Monto prestado</span><strong><?= e(money($prestado)) ?></strong></div>
        <div class="stat-line"><span>Monto recuperado</span><strong><?= e(money($recuperado)) ?></strong></div>
        <div class="stat-line"><span>Saldo pendiente</span><strong><?= e(money($prestado - $recuperado)) ?></strong></div>
    </div>
</div>

<div class="glass-card mt-3">
    <div class="mb-4">
        <h5>Registrar pago recibido</h5>
        <form method="post" action="pago_prestamo_save.php" class="row g-3">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <select class="form-select" name="prestamo_id" required>
                    <option value="">Seleccionar préstamo</option>
                    <?php foreach ($rows as $row): ?>
                        <option value="<?= e((string) $row['id']) ?>"><?= e($row['nombre_persona']) ?> - <?= e(money($row['saldo_pendiente'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3"><input type="number" step="0.01" class="form-control" name="monto" placeholder="Monto" required></div>
            <div class="col-md-3"><input type="date" class="form-control" name="fecha_pago" value="<?= e(date('Y-m-d')) ?>" required></div>
            <div class="col-12"><textarea class="form-control" name="observaciones" rows="2" placeholder="Observaciones"></textarea></div>
            <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Registrar pago</button></div>
        </form>
    </div>
    <h5>Préstamos registrados</h5>
    <div class="table-responsive">
        <table class="table table-dark table-hover">
            <thead><tr><th>Persona</th><th>Préstamo</th><th>Recuperado</th><th>Saldo</th><th>Estado</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['nombre_persona']) ?></td>
                    <td><?= e(money($row['monto_prestado'])) ?></td>
                    <td><?= e(money($row['monto_recuperado'])) ?></td>
                    <td><?= e(money($row['saldo_pendiente'])) ?></td>
                    <td><?= badge_status($row['estado']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
