<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$errors = [];

if (is_post()) {
    verify_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $fuente = trim((string) ($_POST['fuente'] ?? ''));
    $categoria = trim((string) ($_POST['categoria'] ?? ''));
    $descripcion = trim((string) ($_POST['descripcion'] ?? ''));
    $monto = to_decimal((string) ($_POST['monto'] ?? '0'));
    $fecha = (string) ($_POST['fecha'] ?? date('Y-m-d'));

    if ($fuente === '' || $categoria === '' || $monto <= 0) {
        $errors[] = 'Completa fuente, categoría y monto.';
    } else {
        if ($id > 0) {
            $stmt = db()->prepare('UPDATE ingresos SET fuente = :fuente, categoria = :categoria, descripcion = :descripcion, monto = :monto, fecha = :fecha WHERE id = :id AND usuario_id = :usuario_id');
            $stmt->execute(compact('fuente', 'categoria', 'descripcion', 'monto', 'fecha', 'id') + ['usuario_id' => $userId]);
            flash('success', 'Ingreso actualizado.');
        } else {
            $stmt = db()->prepare('INSERT INTO ingresos (usuario_id, fuente, categoria, descripcion, monto, fecha) VALUES (:usuario_id, :fuente, :categoria, :descripcion, :monto, :fecha)');
            $stmt->execute([
                'usuario_id' => $userId,
                'fuente' => $fuente,
                'categoria' => $categoria,
                'descripcion' => $descripcion !== '' ? $descripcion : null,
                'monto' => $monto,
                'fecha' => $fecha,
            ]);
            flash('success', 'Ingreso registrado.');
        }

        redirect_to('ingresos.php');
    }
}

if (!empty($_GET['delete'])) {
    $stmt = db()->prepare('DELETE FROM ingresos WHERE id = :id AND usuario_id = :usuario_id');
    $stmt->execute(['id' => (int) $_GET['delete'], 'usuario_id' => $userId]);
    flash('success', 'Ingreso eliminado.');
    redirect_to('ingresos.php');
}

$editRow = null;
if (!empty($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM ingresos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1');
    $stmt->execute(['id' => (int) $_GET['edit'], 'usuario_id' => $userId]);
    $editRow = $stmt->fetch() ?: null;
}

$search = trim((string) ($_GET['q'] ?? ''));
$query = 'SELECT * FROM ingresos WHERE usuario_id = :usuario_id';
$params = ['usuario_id' => $userId];
if ($search !== '') {
    $query .= ' AND (fuente LIKE :search OR categoria LIKE :search OR descripcion LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
$query .= ' ORDER BY fecha DESC, id DESC';
$stmt = db()->prepare($query);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$total = array_sum(array_column($rows, 'monto'));

$pageTitle = 'Ingresos';
$currentPage = 'ingresos';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="glass-card">
    <form class="row g-3 mb-3" method="get">
        <div class="col-md-9">
            <input type="search" class="form-control" name="q" value="<?= e($search) ?>" placeholder="Buscar ingresos por fuente, categoría o descripción">
        </div>
        <div class="col-md-3 d-grid">
            <button class="btn btn-soft" type="submit">Buscar</button>
        </div>
    </form>

    <?php if ($message = flash('success')): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
    <?php if ($errors): ?><div class="alert alert-danger"><?= e(implode(' ', $errors)) ?></div><?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="summary-card h-100">
                <h5><?= $editRow ? 'Editar ingreso' : 'Nuevo ingreso' ?></h5>
                <form method="post" class="row g-3 mt-1">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= e((string) ($editRow['id'] ?? 0)) ?>">
                    <div class="col-12"><label class="form-label">Fuente</label><input class="form-control" name="fuente" value="<?= e($editRow['fuente'] ?? '') ?>" required></div>
                    <div class="col-12"><label class="form-label">Categoría</label><input class="form-control" name="categoria" value="<?= e($editRow['categoria'] ?? '') ?>" required></div>
                    <div class="col-12"><label class="form-label">Descripción</label><textarea class="form-control" name="descripcion" rows="3"><?= e($editRow['descripcion'] ?? '') ?></textarea></div>
                    <div class="col-md-6"><label class="form-label">Monto</label><input type="number" step="0.01" class="form-control" name="monto" value="<?= e((string) ($editRow['monto'] ?? '')) ?>" required></div>
                    <div class="col-md-6"><label class="form-label">Fecha</label><input type="date" class="form-control" name="fecha" value="<?= e($editRow['fecha'] ?? date('Y-m-d')) ?>" required></div>
                    <div class="col-12 d-grid"><button class="btn btn-accent" type="submit"><?= $editRow ? 'Actualizar' : 'Guardar' ?></button></div>
                </form>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h5 class="mb-0">Tabla de ingresos</h5>
                <div class="badge bg-light text-dark">Total: <?= e(money($total)) ?></div>
            </div>
            <div class="table-responsive">
                <table class="table table-dark table-hover align-middle" id="ingresosTable">
                    <thead><tr><th>Fecha</th><th>Fuente</th><th>Categoría</th><th>Descripción</th><th>Monto</th><th>Acciones</th></tr></thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td><?= e(format_date($row['fecha'])) ?></td>
                            <td><?= e($row['fuente']) ?></td>
                            <td><?= e($row['categoria']) ?></td>
                            <td><?= e($row['descripcion'] ?: '-') ?></td>
                            <td><?= e(money($row['monto'])) ?></td>
                            <td>
                                <a class="btn btn-sm btn-outline-info" href="?edit=<?= e((string) $row['id']) ?>">Editar</a>
                                <a class="btn btn-sm btn-outline-danger" data-confirm="¿Eliminar este ingreso?" href="?delete=<?= e((string) $row['id']) ?>">Eliminar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
