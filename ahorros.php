<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$banksStmt = db()->query('SELECT id, nombre FROM bancos WHERE activo = 1 ORDER BY nombre ASC');
$banks = $banksStmt->fetchAll();
$editRow = null;

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $bancoId = (int) ($_POST['banco_id'] ?? 0);
    $banco = trim((string) ($_POST['banco'] ?? ''));
    $cuenta = trim((string) ($_POST['cuenta'] ?? ''));
    $tipo = trim((string) ($_POST['tipo_ahorro'] ?? ''));
    $monto = to_decimal((string) ($_POST['monto'] ?? '0'));
    $fecha = (string) ($_POST['fecha'] ?? date('Y-m-d'));
    $nota = trim((string) ($_POST['nota'] ?? ''));
    $descontarDelSueldo = (int) ($_POST['descontar_del_sueldo'] ?? 0);
    $observaciones = trim((string) ($_POST['observaciones'] ?? ''));

    // Detect if the ahorros table has the needed columns to avoid SQL errors
    try {
        $colStmt = db()->prepare("SELECT column_name FROM information_schema.columns WHERE table_schema = :db AND table_name = 'ahorros' AND column_name IN ('descontar_del_sueldo','observaciones')");
        $colStmt->execute(['db' => DB_NAME]);
        $cols = $colStmt->fetchAll(PDO::FETCH_COLUMN);
        $hasDescontarColumn = in_array('descontar_del_sueldo', $cols, true);
        $hasObservacionesColumn = in_array('observaciones', $cols, true);
    } catch (Throwable) {
        $hasDescontarColumn = false;
        $hasObservacionesColumn = false;
    }

    if ($bancoId > 0 && empty($banco)) {
        foreach ($banks as $bank) {
            if ((int) $bank['id'] === $bancoId) {
                $banco = $bank['nombre'];
                break;
            }
        }
    }

    if ($banco === '' || $tipo === '' || $monto <= 0) {
        flash('error', 'Completa banco, tipo y monto.');
    } else {
        if ($id > 0) {
            $updateSql = 'UPDATE ahorros SET banco_id = :banco_id, banco = :banco, cuenta = :cuenta, tipo_ahorro = :tipo_ahorro, monto = :monto, fecha = :fecha, nota = :nota';
            if ($hasDescontarColumn) {
                $updateSql .= ', descontar_del_sueldo = :descontar_del_sueldo';
            }
            if ($hasObservacionesColumn) {
                $updateSql .= ', observaciones = :observaciones';
            }
            $updateSql .= ' WHERE id = :id AND usuario_id = :usuario_id';

            $params = [
                'banco_id' => $bancoId > 0 ? $bancoId : null,
                'banco' => $banco,
                'cuenta' => $cuenta !== '' ? $cuenta : null,
                'tipo_ahorro' => $tipo,
                'monto' => $monto,
                'fecha' => $fecha,
                'nota' => $nota !== '' ? $nota : null,
                'id' => $id,
                'usuario_id' => $userId,
            ];
            if ($hasObservacionesColumn) {
                $params['observaciones'] = $observaciones !== '' ? $observaciones : null;
            }
            if ($hasDescontarColumn) {
                $params['descontar_del_sueldo'] = $descontarDelSueldo;
            }

            $stmt = db()->prepare($updateSql);
            $stmt->execute($params);
            flash('success', 'Ahorro actualizado.');
        } else {
            $insertCols = 'usuario_id, banco_id, banco, cuenta, tipo_ahorro, monto, fecha, nota';
            $insertVals = ':usuario_id, :banco_id, :banco, :cuenta, :tipo_ahorro, :monto, :fecha, :nota';
            if ($hasDescontarColumn) {
                $insertCols .= ', descontar_del_sueldo';
                $insertVals .= ', :descontar_del_sueldo';
            }
            if ($hasObservacionesColumn) {
                $insertCols .= ', observaciones';
                $insertVals .= ', :observaciones';
            }

            $insertSql = "INSERT INTO ahorros ($insertCols) VALUES ($insertVals)";

            $params = [
                'usuario_id' => $userId,
                'banco_id' => $bancoId > 0 ? $bancoId : null,
                'banco' => $banco,
                'cuenta' => $cuenta !== '' ? $cuenta : null,
                'tipo_ahorro' => $tipo,
                'monto' => $monto,
                'fecha' => $fecha,
                'nota' => $nota !== '' ? $nota : null,
            ];
            if ($hasObservacionesColumn) {
                $params['observaciones'] = $observaciones !== '' ? $observaciones : null;
            }
            if ($hasDescontarColumn) {
                $params['descontar_del_sueldo'] = $descontarDelSueldo;
            }

            $stmt = db()->prepare($insertSql);
            $stmt->execute($params);
            flash('success', 'Depósito directo al ahorro registrado.');
        }
        redirect_to('ahorros.php');
    }
}

if (is_post() && (string) ($_POST['action'] ?? '') === 'delete' && !empty($_POST['id'])) {
    verify_csrf();
    $stmt = db()->prepare('DELETE FROM ahorros WHERE id = :id AND usuario_id = :usuario_id');
    $stmt->execute(['id' => (int) $_POST['id'], 'usuario_id' => $userId]);
    flash('success', 'Ahorro eliminado.');
    redirect_to('ahorros.php');
}

if (!empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT a.*, b.nombre AS banco_nombre FROM ahorros a LEFT JOIN bancos b ON b.id = a.banco_id WHERE a.id = :id AND a.usuario_id = :usuario_id LIMIT 1');
    $stmt->execute(['id' => (int) $_GET['edit'], 'usuario_id' => $userId]);
    $editRow = $stmt->fetch() ?: null;
}

$stmt = db()->prepare('SELECT a.*, b.nombre AS banco_nombre FROM ahorros a LEFT JOIN bancos b ON b.id = a.banco_id WHERE a.usuario_id = :usuario_id ORDER BY a.fecha DESC, a.id DESC');
$stmt->execute(['usuario_id' => $userId]);
$rows = $stmt->fetchAll();
$total = array_sum(array_column($rows, 'monto'));
$totalDescontado = 0;
$totalExterno = 0;
$byBank = [];
foreach ($rows as $row) {
    $bank = $row['banco_nombre'] ?: $row['banco'];
    $byBank[$bank] = ($byBank[$bank] ?? 0) + (float) $row['monto'];
    if ((int) ($row['descontar_del_sueldo'] ?? 0) === 1) {
        $totalDescontado += (float) $row['monto'];
    } else {
        $totalExterno += (float) $row['monto'];
    }
}

$pageTitle = 'Ahorro del mes';
$currentPage = 'ahorros';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="grid-two">
<div class="grid-two">
    <div class="glass-card">
        <h5>Total ahorrado general</h5>
        <div class="metric-value mb-3"><?= e(money($total)) ?></div>
        <div class="text-muted small mb-2">
            <div class="d-flex justify-content-between">
                <span>Descontado del sueldo:</span>
                <strong class="text-success"><?= e(money($totalDescontado)) ?></strong>
            </div>
            <div class="d-flex justify-content-between">
                <span>Ahorro externo:</span>
                <strong class="text-info"><?= e(money($totalExterno)) ?></strong>
            </div>
        </div>
        <canvas id="ahorroChart" height="220"></canvas>
    </div>
    <div class="glass-card">
        <h5>Ahorros por banco</h5>
        <canvas id="bancosChart" height="220"></canvas>
    </div>
</div>
<div class="glass-card">
    <h5>Depósito directo al ahorro</h5>
    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($message = flash('error')): ?><div class="alert alert-danger"><?= e($message) ?></div><?php endif; ?>
    <form method="post" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= e((string) ($editRow['id'] ?? 0)) ?>">
        <div class="col-md-6">
            <label class="form-label">Banco</label>
            <select class="form-select" name="banco_id" required>
                <option value="">Selecciona un banco</option>
                <?php foreach ($banks as $bank): ?>
                    <option value="<?= e((string) $bank['id']) ?>" <?= ((int) ($editRow['banco_id'] ?? 0) === (int) $bank['id']) ? 'selected' : '' ?>><?= e($bank['nombre']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="hidden" name="banco" value="<?= e($editRow['banco'] ?? '') ?>">
        </div>
        <div class="col-md-6"><label class="form-label">Tipo de Cuenta</label><input class="form-control" name="cuenta" value="<?= e($editRow['cuenta'] ?? '') ?>"></div>
        <div class="col-md-6"><label class="form-label">Monto</label><input type="number" step="0.01" class="form-control" name="monto" value="<?= e($editRow['monto'] ?? '') ?>" required></div>
        <div class="col-md-6"><label class="form-label">Fecha</label><input type="date" class="form-control" name="fecha" value="<?= e($editRow['fecha'] ?? date('Y-m-d')) ?>" required></div>
        <div class="col-12"><label class="form-label">Tipo de ahorro</label><input class="form-control" name="tipo_ahorro" value="<?= e($editRow['tipo_ahorro'] ?? 'Depósito directo') ?>" required></div>
        <div class="col-md-6">
            <label class="form-label">¿Descontar del sueldo actual?</label>
            <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="descontar_del_sueldo" id="descontar_si" value="1" <?= ((int) ($editRow['descontar_del_sueldo'] ?? 0) === 1) ? 'checked' : '' ?>>
                <label class="btn btn-outline-success" for="descontar_si">Sí, descontar</label>
                <input type="radio" class="btn-check" name="descontar_del_sueldo" id="descontar_no" value="0" <?= ((int) ($editRow['descontar_del_sueldo'] ?? 0) === 0) ? 'checked' : '' ?>>
                <label class="btn btn-outline-danger" for="descontar_no">No, no descontar</label>
            </div>
        </div>
        <div class="col-12"><label class="form-label">Nota</label><textarea class="form-control" name="nota" rows="2"><?= e($editRow['nota'] ?? '') ?></textarea></div>
        <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" name="observaciones" rows="2"><?= e($editRow['observaciones'] ?? '') ?></textarea></div>
        <div class="col-12 d-grid"><button class="btn btn-accent" type="submit"><?= $editRow ? 'Actualizar ahorro' : 'Guardar ahorro directo' ?></button></div>
    </form>
</div>
</div>

<div class="glass-card">
    <h5>Tabla de ahorros</h5>
    <div class="table-responsive">
        <table class="table table-dark table-hover">
            <thead><tr><th>Fecha</th><th>Banco</th><th>Cuenta</th><th>Tipo</th><th>Monto</th><th>Tipo</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e(format_date($row['fecha'])) ?></td>
                    <td><?= e($row['banco_nombre'] ?: $row['banco']) ?></td>
                    <td><?= e($row['cuenta'] ?: '-') ?></td>
                    <td><?= e($row['tipo_ahorro']) ?></td>
                    <td><?= e(money($row['monto'])) ?></td>
                    <td>
                        <?php if ((int) ($row['descontar_del_sueldo'] ?? 0) === 1): ?>
                            <span class="badge bg-success">Descta. Sueldo</span>
                        <?php else: ?>
                            <span class="badge bg-info">Externo</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-sm btn-outline-info" href="?edit=<?= e((string) $row['id']) ?>">Editar</a>
                            <form method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= e((string) $row['id']) ?>">
                                <button class="btn btn-sm btn-outline-danger" type="submit" data-confirm="¿Eliminar este abono de ahorro?">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('ahorroChart'), {
        type: 'doughnut',
        data: { 
            labels: ['Descontado del sueldo', 'Ahorro externo'], 
            datasets: [{ 
                label: 'Ahorros', 
                data: [<?= (float) $totalDescontado ?>, <?= (float) $totalExterno ?>], 
                backgroundColor: ['#4dd4ac', '#62a3ff'] 
            }] 
        },
        options: { 
            responsive: true,
            plugins: { legend: { labels: { color: '#e8eef8' } } }, 
            scales: { x: { ticks: { color: '#e8eef8' } }, y: { ticks: { color: '#e8eef8' } } } 
        }
    });

    new Chart(document.getElementById('bancosChart'), {
        type: 'bar',
        data: { 
            labels: <?= json_encode(array_keys($byBank)) ?>, 
            datasets: [{ 
                label: 'Ahorro por banco', 
                data: <?= json_encode(array_values($byBank)) ?>, 
                backgroundColor: '#ff6b7a' 
            }] 
        },
        options: { 
            responsive: true,
            plugins: { legend: { labels: { color: '#e8eef8' } } }, 
            scales: { 
                x: { ticks: { color: '#e8eef8' }, grid: { color: 'rgba(255,255,255,0.08)' } }, 
                y: { ticks: { color: '#e8eef8' }, grid: { color: 'rgba(255,255,255,0.08)' } } 
            } 
        }
    });
});
</script>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
