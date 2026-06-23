<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$stmt = db()->prepare('SELECT * FROM deudas WHERE usuario_id = :usuario_id ORDER BY fecha_vencimiento ASC');
$stmt->execute(['usuario_id' => $userId]);
$rows = $stmt->fetchAll();
$saldo = array_sum(array_column($rows, 'saldo_pendiente'));

$pageTitle = 'Deudas';
$currentPage = 'deudas';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="glass-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h5 class="mb-0">Saldo pendiente</h5>
        <div class="badge bg-danger"><?= e(money($saldo)) ?></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="summary-card h-100">
                <h5>Registrar deuda</h5>
                <form method="post" action="deudas_save.php" class="row g-3 mt-1">
                    <?= csrf_field() ?>
                    <div class="col-12"><input class="form-control" name="nombre_deuda" placeholder="Nombre de la deuda" required></div>
                    <div class="col-12"><input class="form-control" name="acreedor" placeholder="Acreedor" required></div>
                    <div class="col-md-6"><input type="number" step="0.01" class="form-control" name="monto_total" placeholder="Monto total" required></div>
                    <div class="col-md-6"><input type="number" step="0.01" class="form-control" name="saldo_pendiente" placeholder="Saldo pendiente" required></div>
                    <div class="col-md-6"><input type="date" class="form-control" name="fecha_inicio" required></div>
                    <div class="col-md-6"><input type="date" class="form-control" name="fecha_vencimiento" required></div>
                    <div class="col-md-6"><input type="number" class="form-control" name="cuotas" placeholder="Cuotas" value="1"></div>
                    <div class="col-md-6"><select class="form-select" name="estado"><option>Pendiente</option><option>En proceso</option><option>Cancelada</option></select></div>
                    <div class="col-12"><textarea class="form-control" name="observaciones" rows="2" placeholder="Observaciones"></textarea></div>
                    <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Guardar deuda</button></div>
                </form>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="glass-card mb-3">
                <h5>Registrar pago de deuda</h5>
                <form method="post" action="pago_deuda_save.php" class="row g-3">
                    <?= csrf_field() ?>
                    <div class="col-md-6">
                        <select class="form-select" name="deuda_id" required>
                            <option value="">Seleccionar deuda</option>
                            <?php foreach ($rows as $row): ?>
                                <option value="<?= e((string) $row['id']) ?>"><?= e($row['nombre_deuda']) ?> - <?= e(money($row['saldo_pendiente'])) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="number" step="0.01" class="form-control" name="monto" placeholder="Monto" required></div>
                    <div class="col-md-3"><input type="date" class="form-control" name="fecha_pago" value="<?= e(date('Y-m-d')) ?>" required></div>
                    <div class="col-12"><textarea class="form-control" name="observaciones" rows="2" placeholder="Observaciones"></textarea></div>
                    <div class="col-12 d-grid"><button class="btn btn-accent" type="submit">Registrar pago</button></div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover">
                    <thead><tr><th>Deuda</th><th>Acreedor</th><th>Vencimiento</th><th>Saldo</th><th>Estado</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e($row['nombre_deuda']) ?></td>
                            <td><?= e($row['acreedor']) ?></td>
                            <td><?= e(format_date($row['fecha_vencimiento'])) ?></td>
                            <td><?= e(money($row['saldo_pendiente'])) ?></td>
                            <td><?= badge_status($row['estado']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="glass-card mt-3">
                <h5>Historial de pagos</h5>
                <?php
                $stmt = db()->prepare('SELECT p.*, d.nombre_deuda FROM pagos_deudas p INNER JOIN deudas d ON d.id = p.deuda_id WHERE p.usuario_id = :usuario_id ORDER BY p.fecha_pago DESC, p.id DESC');
                $stmt->execute(['usuario_id' => $userId]);
                $payments = $stmt->fetchAll();
                ?>
                <div class="table-responsive">
                    <table class="table table-dark table-hover">
                        <thead><tr><th>Fecha</th><th>Deuda</th><th>Monto</th><th>Observaciones</th></tr></thead>
                        <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><?= e(format_date($payment['fecha_pago'])) ?></td>
                                <td><?= e($payment['nombre_deuda']) ?></td>
                                <td><?= e(money($payment['monto'])) ?></td>
                                <td><?= e($payment['observaciones'] ?: '-') ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
