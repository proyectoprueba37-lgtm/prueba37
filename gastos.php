<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$period = current_period();
$daysInMonth = (int) date('t');
$errors = [];
$fixedEdit = null;
$extraEdit = null;

if (is_post()) {
    verify_csrf();
    $entity = (string) ($_POST['entity'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($entity === 'fixed') {
        $nombreGasto = trim((string) ($_POST['nombre_gasto'] ?? ''));
        $categoria = trim((string) ($_POST['categoria'] ?? ''));
        $monto = to_decimal((string) ($_POST['monto'] ?? '0'));
        $diaVencimiento = (int) ($_POST['dia_vencimiento'] ?? 1);
        $observaciones = trim((string) ($_POST['observaciones'] ?? ''));
        $estado = in_array((string) ($_POST['estado'] ?? 'Activo'), ['Activo', 'Inactivo'], true) ? (string) $_POST['estado'] : 'Activo';

        if ($nombreGasto === '' || $categoria === '' || $monto <= 0) {
            $errors[] = 'Completa nombre, categoría y monto del gasto ordinario.';
        } else {
            $diaVencimiento = max(1, min($diaVencimiento, $daysInMonth));
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE gastos_fijos SET nombre_gasto = :nombre_gasto, categoria = :categoria, monto = :monto, dia_vencimiento = :dia_vencimiento, observaciones = :observaciones, estado = :estado WHERE id = :id AND usuario_id = :usuario_id');
                $stmt->execute([
                    'nombre_gasto' => $nombreGasto,
                    'categoria' => $categoria,
                    'monto' => $monto,
                    'dia_vencimiento' => $diaVencimiento,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                    'estado' => $estado,
                    'id' => $id,
                    'usuario_id' => $userId,
                ]);
            } else {
                $stmt = db()->prepare('INSERT INTO gastos_fijos (usuario_id, nombre_gasto, categoria, monto, dia_vencimiento, observaciones, estado) VALUES (:usuario_id, :nombre_gasto, :categoria, :monto, :dia_vencimiento, :observaciones, :estado)');
                $stmt->execute([
                    'usuario_id' => $userId,
                    'nombre_gasto' => $nombreGasto,
                    'categoria' => $categoria,
                    'monto' => $monto,
                    'dia_vencimiento' => $diaVencimiento,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                    'estado' => $estado,
                ]);
                $id = (int) db()->lastInsertId();
            }

            if ($estado === 'Activo') {
                $stmt = db()->prepare('INSERT INTO gastos_fijos_generados (usuario_id, gasto_fijo_id, periodo, fecha_generacion, nombre_gasto, categoria, monto, dia_vencimiento, observaciones, estado) VALUES (:usuario_id, :gasto_fijo_id, :periodo, :fecha_generacion, :nombre_gasto, :categoria, :monto, :dia_vencimiento, :observaciones, :estado) ON DUPLICATE KEY UPDATE nombre_gasto = VALUES(nombre_gasto), categoria = VALUES(categoria), monto = VALUES(monto), dia_vencimiento = VALUES(dia_vencimiento), observaciones = VALUES(observaciones), estado = VALUES(estado)');
                $stmt->execute([
                    'usuario_id' => $userId,
                    'gasto_fijo_id' => $id,
                    'periodo' => $period,
                    'fecha_generacion' => date('Y-m-d'),
                    'nombre_gasto' => $nombreGasto,
                    'categoria' => $categoria,
                    'monto' => $monto,
                    'dia_vencimiento' => $diaVencimiento,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                    'estado' => 'Pendiente',
                ]);
            }

            flash('success', $id > 0 ? 'Gasto ordinario actualizado.' : 'Gasto ordinario creado.');
            redirect_to('gastos.php');
        }
    }

    if ($entity === 'extra') {
        $fecha = (string) ($_POST['fecha'] ?? date('Y-m-d'));
        $categoria = trim((string) ($_POST['categoria'] ?? ''));
        $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
        $monto = to_decimal((string) ($_POST['monto'] ?? '0'));
        $metodoPago = trim((string) ($_POST['metodo_pago'] ?? ''));
        $observaciones = trim((string) ($_POST['observaciones'] ?? ''));

        if ($categoria === '' || $monto <= 0) {
            $errors[] = 'Completa categoría y monto del gasto extraordinario.';
        } else {
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE gastos_extraordinarios SET fecha = :fecha, categoria = :categoria, descripcion = :descripcion, monto = :monto, metodo_pago = :metodo_pago, observaciones = :observaciones WHERE id = :id AND usuario_id = :usuario_id');
                $stmt->execute([
                    'fecha' => $fecha,
                    'categoria' => $categoria,
                    'descripcion' => $descripcion !== '' ? $descripcion : null,
                    'monto' => $monto,
                    'metodo_pago' => $metodoPago !== '' ? $metodoPago : null,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                    'id' => $id,
                    'usuario_id' => $userId,
                ]);
            } else {
                $stmt = db()->prepare('INSERT INTO gastos_extraordinarios (usuario_id, fecha, categoria, descripcion, monto, metodo_pago, observaciones) VALUES (:usuario_id, :fecha, :categoria, :descripcion, :monto, :metodo_pago, :observaciones)');
                $stmt->execute([
                    'usuario_id' => $userId,
                    'fecha' => $fecha,
                    'categoria' => $categoria,
                    'descripcion' => $descripcion !== '' ? $descripcion : null,
                    'monto' => $monto,
                    'metodo_pago' => $metodoPago !== '' ? $metodoPago : null,
                    'observaciones' => $observaciones !== '' ? $observaciones : null,
                ]);
            }

            flash('success', $id > 0 ? 'Gasto extraordinario actualizado.' : 'Gasto extraordinario registrado.' );
            redirect_to('gastos.php');
        }
    }
}

if (!empty($_GET['action']) && !empty($_GET['id'])) {
    $action = (string) $_GET['action'];
    $actionId = (int) $_GET['id'];

    if ($action === 'delete_fixed') {
        $stmt = db()->prepare('DELETE FROM gastos_fijos WHERE id = :id AND usuario_id = :usuario_id');
        $stmt->execute(['id' => $actionId, 'usuario_id' => $userId]);
        flash('success', 'Gasto ordinario eliminado.');
        redirect_to('gastos.php');
    }

    if ($action === 'toggle_fixed') {
        $stmt = db()->prepare('UPDATE gastos_fijos SET estado = CASE WHEN estado = "Activo" THEN "Inactivo" ELSE "Activo" END WHERE id = :id AND usuario_id = :usuario_id');
        $stmt->execute(['id' => $actionId, 'usuario_id' => $userId]);
        flash('success', 'Estado del gasto ordinario actualizado.');
        redirect_to('gastos.php');
    }

    if ($action === 'delete_extra') {
        $stmt = db()->prepare('DELETE FROM gastos_extraordinarios WHERE id = :id AND usuario_id = :usuario_id');
        $stmt->execute(['id' => $actionId, 'usuario_id' => $userId]);
        flash('success', 'Gasto extraordinario eliminado.');
        redirect_to('gastos.php');
    }
}

if (!empty($_GET['action']) && !empty($_GET['id']) && in_array((string) $_GET['action'], ['edit_fixed', 'edit_extra'], true)) {
    if ((string) $_GET['action'] === 'edit_fixed') {
        $stmt = db()->prepare('SELECT * FROM gastos_fijos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1');
        $stmt->execute(['id' => (int) $_GET['id'], 'usuario_id' => $userId]);
        $fixedEdit = $stmt->fetch() ?: null;
    }

    if ((string) $_GET['action'] === 'edit_extra') {
        $stmt = db()->prepare('SELECT * FROM gastos_extraordinarios WHERE id = :id AND usuario_id = :usuario_id LIMIT 1');
        $stmt->execute(['id' => (int) $_GET['id'], 'usuario_id' => $userId]);
        $extraEdit = $stmt->fetch() ?: null;
    }
}

$fixedStmt = db()->prepare('SELECT * FROM gastos_fijos WHERE usuario_id = :usuario_id ORDER BY estado DESC, dia_vencimiento ASC, nombre_gasto ASC');
$fixedStmt->execute(['usuario_id' => $userId]);
$fixedRows = $fixedStmt->fetchAll();

$generatedStmt = db()->prepare('SELECT * FROM gastos_fijos_generados WHERE usuario_id = :usuario_id AND periodo = :periodo ORDER BY dia_vencimiento ASC, nombre_gasto ASC');
$generatedStmt->execute(['usuario_id' => $userId, 'periodo' => $period]);
$generatedRows = $generatedStmt->fetchAll();

$extraFilters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'categoria' => trim((string) ($_GET['categoria'] ?? '')),
    'desde' => (string) ($_GET['desde'] ?? ''),
    'hasta' => (string) ($_GET['hasta'] ?? ''),
];

$extraSql = 'SELECT * FROM gastos_extraordinarios WHERE usuario_id = :usuario_id';
$extraParams = ['usuario_id' => $userId];
if ($extraFilters['q'] !== '') {
    $extraSql .= ' AND (categoria LIKE :q OR descripcion LIKE :q OR observaciones LIKE :q OR metodo_pago LIKE :q)';
    $extraParams['q'] = '%' . $extraFilters['q'] . '%';
}
if ($extraFilters['categoria'] !== '') {
    $extraSql .= ' AND categoria = :categoria';
    $extraParams['categoria'] = $extraFilters['categoria'];
}
if ($extraFilters['desde'] !== '') {
    $extraSql .= ' AND fecha >= :desde';
    $extraParams['desde'] = $extraFilters['desde'];
}
if ($extraFilters['hasta'] !== '') {
    $extraSql .= ' AND fecha <= :hasta';
    $extraParams['hasta'] = $extraFilters['hasta'];
}
$extraSql .= ' ORDER BY fecha DESC, id DESC';
$extraStmt = db()->prepare($extraSql);
$extraStmt->execute($extraParams);
$extraRows = $extraStmt->fetchAll();

$fixedMonthlyTotal = array_sum(array_map(static fn(array $row): float => (float) $row['monto'], $generatedRows));
$extraMonthlyTotal = array_sum(array_map(static fn(array $row): float => (float) $row['monto'], $extraRows));
$totalMonthly = $fixedMonthlyTotal + $extraMonthlyTotal;

$pageTitle = 'Gastos del mes';
$currentPage = 'gastos';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
    <div>
        <h2 class="page-heading mb-1">Gastos del mes</h2>
        <p class="text-muted mb-0">Divide tus gastos ordinarios recurrentes y tus gastos extraordinarios variables.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <div class="currency-pill">Fijos: <?= e(money($fixedMonthlyTotal)) ?></div>
        <div class="currency-pill">Variables: <?= e(money($extraMonthlyTotal)) ?></div>
        <div class="currency-pill">Total mes: <?= e(money($totalMonthly)) ?></div>
    </div>
</div>

<?php if ($message = flash('success')): ?>
    <div class="alert alert-success"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($message = flash('error')): ?>
    <div class="alert alert-danger"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div>
<?php endif; ?>

<div class="grid-two">
    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Gastos ordinarios (fijos)</h5>
            <span class="badge bg-info text-dark">Se generan automáticamente cada nuevo mes</span>
        </div>
        <p class="text-muted">Recurrencias automáticas con recordatorio de vencimiento.</p>
        <form method="post" class="row g-3 mb-4">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="fixed">
            <input type="hidden" name="id" value="<?= e((string) ($fixedEdit['id'] ?? 0)) ?>">
            <div class="col-md-6"><label class="form-label">Nombre del gasto</label><input class="form-control" name="nombre_gasto" value="<?= e($fixedEdit['nombre_gasto'] ?? '') ?>" placeholder="Alquiler" required></div>
            <div class="col-md-6"><label class="form-label">Categoría</label><input class="form-control" name="categoria" value="<?= e($fixedEdit['categoria'] ?? '') ?>" placeholder="Vivienda" required></div>
            <div class="col-md-4"><label class="form-label">Monto</label><input type="number" step="0.01" class="form-control" name="monto" value="<?= e((string) ($fixedEdit['monto'] ?? '')) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Día de vencimiento</label><input type="number" min="1" max="31" class="form-control" name="dia_vencimiento" value="<?= e((string) ($fixedEdit['dia_vencimiento'] ?? 1)) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Estado</label><select class="form-select" name="estado"><option value="Activo" <?= (($fixedEdit['estado'] ?? 'Activo') === 'Activo') ? 'selected' : '' ?>>Activo</option><option value="Inactivo" <?= (($fixedEdit['estado'] ?? '') === 'Inactivo') ? 'selected' : '' ?>>Inactivo</option></select></div>
            <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" name="observaciones" rows="2"><?= e($fixedEdit['observaciones'] ?? '') ?></textarea></div>
            <div class="col-12 d-grid d-md-flex gap-2">
                <button class="btn btn-accent" type="submit"><?= $fixedEdit ? 'Actualizar gasto ordinario' : 'Nuevo Gasto Ordinario' ?></button>
                <?php if ($fixedEdit): ?><a class="btn btn-soft" href="gastos.php">Cancelar edición</a><?php endif; ?>
            </div>
        </form>

        <div class="table-responsive mb-4">
            <table class="table table-dark table-hover align-middle">
                <thead><tr><th>Nombre</th><th>Categoría</th><th>Monto</th><th>Vence</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($fixedRows as $row): ?>
                    <?php $dueBadge = ((int) $row['dia_vencimiento'] <= (int) date('j') && $row['estado'] === 'Activo') ? '<span class="badge bg-warning text-dark">Próximo</span>' : '<span class="badge bg-secondary">Programado</span>'; ?>
                    <tr>
                        <td><?= e($row['nombre_gasto']) ?></td>
                        <td><?= e($row['categoria']) ?></td>
                        <td><?= e(money($row['monto'])) ?></td>
                        <td><?= e((string) $row['dia_vencimiento']) ?></td>
                        <td><?= e($row['estado']) ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-info" href="?action=edit_fixed&id=<?= e((string) $row['id']) ?>">Editar</a>
                                <a class="btn btn-sm btn-outline-warning" href="?action=toggle_fixed&id=<?= e((string) $row['id']) ?>"><?= $row['estado'] === 'Activo' ? 'Desactivar' : 'Activar' ?></a>
                                <a class="btn btn-sm btn-outline-danger" data-confirm="¿Eliminar este gasto ordinario?" href="?action=delete_fixed&id=<?= e((string) $row['id']) ?>">Eliminar</a>
                                <?= $dueBadge ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Generados automáticamente este mes</h5>
            <span class="badge bg-light text-dark"><?= e($period) ?></span>
        </div>
        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle">
                <thead><tr><th>Nombre</th><th>Categoría</th><th>Monto</th><th>Vence</th><th>Estado</th></tr></thead>
                <tbody>
                <?php foreach ($generatedRows as $row): ?>
                    <tr>
                        <td><?= e($row['nombre_gasto']) ?></td>
                        <td><?= e($row['categoria']) ?></td>
                        <td><?= e(money($row['monto'])) ?></td>
                        <td><?= e((string) $row['dia_vencimiento']) ?></td>
                        <td><?= badge_status($row['estado']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$generatedRows): ?>
                    <tr><td colspan="5" class="text-center text-muted">No hay gastos ordinarios activos para este mes.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
            <h5 class="mb-0">Gastos extraordinarios (variables)</h5>
            <span class="badge bg-info text-dark">Registro manual durante el mes</span>
        </div>
        <form method="post" class="row g-3 mb-4">
            <?= csrf_field() ?>
            <input type="hidden" name="entity" value="extra">
            <input type="hidden" name="id" value="<?= e((string) ($extraEdit['id'] ?? 0)) ?>">
            <div class="col-md-6"><label class="form-label">Fecha</label><input type="date" class="form-control" name="fecha" value="<?= e($extraEdit['fecha'] ?? date('Y-m-d')) ?>" required></div>
            <div class="col-md-6"><label class="form-label">Categoría</label><input class="form-control" name="categoria" value="<?= e($extraEdit['categoria'] ?? '') ?>" placeholder="Salidas" required></div>
            <div class="col-12"><label class="form-label">Descripción</label><input class="form-control" name="descripcion" value="<?= e($extraEdit['descripcion'] ?? '') ?>" placeholder="Descripción del gasto"></div>
            <div class="col-md-4"><label class="form-label">Monto</label><input type="number" step="0.01" class="form-control" name="monto" value="<?= e((string) ($extraEdit['monto'] ?? '')) ?>" required></div>
            <div class="col-md-4"><label class="form-label">Método de pago</label><input class="form-control" name="metodo_pago" value="<?= e($extraEdit['metodo_pago'] ?? '') ?>" placeholder="Efectivo / Tarjeta"></div>
            <div class="col-md-4"><label class="form-label">Acción</label><button class="btn btn-accent w-100" type="submit"><?= $extraEdit ? 'Actualizar gasto' : 'Nuevo Gasto Extraordinario' ?></button></div>
            <div class="col-12"><label class="form-label">Observaciones</label><textarea class="form-control" name="observaciones" rows="2"><?= e($extraEdit['observaciones'] ?? '') ?></textarea></div>
            <?php if ($extraEdit): ?><div class="col-12"><a class="btn btn-soft" href="gastos.php">Cancelar edición</a></div><?php endif; ?>
        </form>

        <form method="get" class="row g-3 mb-4">
            <div class="col-md-4"><input type="search" class="form-control" name="q" value="<?= e($extraFilters['q']) ?>" placeholder="Buscar gasto"></div>
            <div class="col-md-3"><input class="form-control" name="categoria" value="<?= e($extraFilters['categoria']) ?>" placeholder="Categoría"></div>
            <div class="col-md-2"><input type="date" class="form-control" name="desde" value="<?= e($extraFilters['desde']) ?>"></div>
            <div class="col-md-2"><input type="date" class="form-control" name="hasta" value="<?= e($extraFilters['hasta']) ?>"></div>
            <div class="col-md-1 d-grid"><button class="btn btn-soft" type="submit">Filtrar</button></div>
        </form>

        <div class="table-responsive">
            <table class="table table-dark table-hover align-middle">
                <thead><tr><th>Fecha</th><th>Categoría</th><th>Descripción</th><th>Método</th><th>Monto</th><th>Acciones</th></tr></thead>
                <tbody>
                <?php foreach ($extraRows as $row): ?>
                    <tr>
                        <td><?= e(format_date($row['fecha'])) ?></td>
                        <td><?= e($row['categoria']) ?></td>
                        <td><?= e($row['descripcion'] ?: '-') ?></td>
                        <td><?= e($row['metodo_pago'] ?: '-') ?></td>
                        <td><?= e(money($row['monto'])) ?></td>
                        <td>
                            <div class="d-flex flex-wrap gap-2">
                                <a class="btn btn-sm btn-outline-info" href="?action=edit_extra&id=<?= e((string) $row['id']) ?>">Editar</a>
                                <a class="btn btn-sm btn-outline-danger" data-confirm="¿Eliminar este gasto extraordinario?" href="?action=delete_extra&id=<?= e((string) $row['id']) ?>">Eliminar</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$extraRows): ?>
                    <tr><td colspan="6" class="text-center text-muted">No hay gastos extraordinarios para estos filtros.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/layout/footer.php'; ?>
