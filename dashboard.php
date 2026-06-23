<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$monthStart = (new DateTime('first day of this month'))->format('Y-m-01');
$monthEnd = (new DateTime('last day of this month'))->format('Y-m-d');

$totals = [
    'ingresos' => 0.0,
    'gastos' => 0.0,
    'ahorros' => 0.0,
    'deudas' => 0.0,
    'prestamos' => 0.0,
];

$stmt = db()->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM ingresos WHERE usuario_id = :usuario_id');
$stmt->execute(['usuario_id' => $userId]);
$totals['ingresos'] = (float) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM gastos_fijos_generados WHERE usuario_id = :usuario_id AND periodo = :periodo');
$stmt->execute(['usuario_id' => $userId, 'periodo' => current_period()]);
$fixedGastosMonth = (float) $stmt->fetchColumn();

$stmt = db()->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM gastos_extraordinarios WHERE usuario_id = :usuario_id AND fecha BETWEEN :start_date AND :end_date');
$stmt->execute(['usuario_id' => $userId, 'start_date' => $monthStart, 'end_date' => $monthEnd]);
$extraGastosMonth = (float) $stmt->fetchColumn();

$totals['gastos'] = $fixedGastosMonth + $extraGastosMonth;

// Sum only savings that are descontado_del_sueldo = 1 (i.e., deducted from salary). External savings should not reduce "Dinero Disponible".
$stmt = db()->prepare('SELECT COALESCE(SUM(monto),0) AS total FROM ahorros WHERE usuario_id = :usuario_id AND descontar_del_sueldo = 1');
$stmt->execute(['usuario_id' => $userId]);
$totals['ahorros'] = (float) $stmt->fetchColumn();
// Also compute totals for external savings for reporting if needed
$stmt = db()->prepare('SELECT COALESCE(SUM(monto),0) FROM ahorros WHERE usuario_id = :usuario_id AND (descontar_del_sueldo = 0 OR descontar_del_sueldo IS NULL)');
$stmt->execute(['usuario_id' => $userId]);
$totals['ahorros_externos'] = (float) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT COALESCE(SUM(saldo_pendiente),0) FROM deudas WHERE usuario_id = :usuario_id AND estado <> 'Cancelada'");
$stmt->execute(['usuario_id' => $userId]);
$totals['deudas'] = (float) $stmt->fetchColumn();

$stmt = db()->prepare("SELECT COALESCE(SUM(saldo_pendiente),0) FROM prestamos WHERE usuario_id = :usuario_id AND estado <> 'Cancelado'");
$stmt->execute(['usuario_id' => $userId]);
$totals['prestamos'] = (float) $stmt->fetchColumn();

$disponible = $totals['ingresos'] - $totals['gastos'] - $totals['ahorros'] - $totals['deudas'];

$monthly = db()->prepare("SELECT periodo, COALESCE(SUM(CASE WHEN tipo = 'ingreso' THEN monto ELSE 0 END),0) AS ingresos, COALESCE(SUM(CASE WHEN tipo = 'gasto' THEN monto ELSE 0 END),0) AS gastos FROM (SELECT DATE_FORMAT(fecha, '%Y-%m') AS periodo, monto, 'ingreso' AS tipo FROM ingresos WHERE usuario_id = :usuario_id_ingreso UNION ALL SELECT periodo, monto, 'gasto' AS tipo FROM gastos_fijos_generados WHERE usuario_id = :usuario_id_fixed UNION ALL SELECT DATE_FORMAT(fecha, '%Y-%m') AS periodo, monto, 'gasto' AS tipo FROM gastos_extraordinarios WHERE usuario_id = :usuario_id_extra) movimientos GROUP BY periodo ORDER BY periodo DESC LIMIT 12");
$monthly->execute(['usuario_id_ingreso' => $userId, 'usuario_id_fixed' => $userId, 'usuario_id_extra' => $userId]);
$monthlyRows = array_reverse($monthly->fetchAll());

$pieData = [$totals['ingresos'], $totals['gastos'], $totals['ahorros']];
$pieLabels = ['Ingresos', 'Gastos', 'Ahorros'];

$pageTitle = 'Dashboard Principal';
$currentPage = 'dashboard';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="metric-grid">
    <?php
    $cards = [
        ['icon' => 'bi-graph-up-arrow', 'label' => 'Total de Ingresos', 'value' => money($totals['ingresos'])],
        ['icon' => 'bi-arrow-down-circle', 'label' => 'Total de Gastos', 'value' => money($totals['gastos'])],
        ['icon' => 'bi-piggy-bank', 'label' => 'Total Ahorrado', 'value' => money($totals['ahorros'])],
        ['icon' => 'bi-exclamation-triangle', 'label' => 'Deudas Pendientes', 'value' => money($totals['deudas'])],
        ['icon' => 'bi-cash-coin', 'label' => 'Préstamos por Cobrar', 'value' => money($totals['prestamos'])],
        ['icon' => 'bi-wallet2', 'label' => 'Dinero Disponible', 'value' => money($disponible)],
    ];
    foreach ($cards as $card): ?>
        <div class="metric-card">
            <div class="icon-box"><i class="bi <?= e($card['icon']) ?>"></i></div>
            <div class="text-muted small mb-1"><?= e($card['label']) ?></div>
            <div class="metric-value"><?= e($card['value']) ?></div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid-two">
    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Evolución mensual</h5>
            <span class="badge bg-info text-dark">Últimos 12 meses</span>
        </div>
        <div class="chart-box"><canvas id="barChart"></canvas></div>
    </div>
    <div class="glass-card">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="mb-0">Distribución</h5>
            <span class="badge bg-light text-dark">Ingresos / Gastos / Ahorros</span>
        </div>
        <div class="chart-box"><canvas id="pieChart"></canvas></div>
    </div>
</div>

<div class="grid-two">
    <div class="glass-card">
        <h5 class="mb-3">Resumen rápido</h5>
        <div class="stat-line"><span>Disponible para usar</span><strong><?= e(money($disponible)) ?></strong></div>
        <div class="progress mb-3" style="height: 12px;">
            <?php $percent = $totals['ingresos'] > 0 ? min(100, ($totals['gastos'] / max($totals['ingresos'], 1)) * 100) : 0; ?>
            <div class="progress-bar" style="width: <?= e((string) $percent) ?>%"></div>
        </div>
        <div class="stat-line"><span>Mes actual</span><strong><?= e((new DateTime())->format('m/Y')) ?></strong></div>
        <div class="stat-line"><span>Meta de ahorro mensual</span><strong><?= e(money((float) ($_SESSION['user_config']['meta_ahorro_mensual'] ?? 0))) ?></strong></div>
    </div>
    <div class="glass-card">
        <h5 class="mb-3">Próximas acciones</h5>
        <div class="empty-state">
            <i class="bi bi-kanban fs-1 d-block mb-2"></i>
            Registra ingresos, gastos, ahorros, deudas y préstamos para alimentar el dashboard.
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    new Chart(document.getElementById('pieChart'), {
        type: 'pie',
        data: {
            labels: <?= json_encode($pieLabels) ?>,
            datasets: [{ data: <?= json_encode($pieData) ?>, backgroundColor: ['#62a3ff', '#ff6b7a', '#4dd4ac'] }]
        },
        options: { plugins: { legend: { labels: { color: '#e8eef8' } } } }
    });

    new Chart(document.getElementById('barChart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($monthlyRows, 'periodo')) ?>,
            datasets: [
                { label: 'Ingresos', data: <?= json_encode(array_map(static fn($row) => (float) $row['ingresos'], $monthlyRows)) ?>, backgroundColor: '#4dd4ac' },
                { label: 'Gastos', data: <?= json_encode(array_map(static fn($row) => (float) $row['gastos'], $monthlyRows)) ?>, backgroundColor: '#ff6b7a' }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { labels: { color: '#e8eef8' } } },
            scales: { x: { ticks: { color: '#e8eef8' }, grid: { color: 'rgba(255,255,255,0.08)' } }, y: { ticks: { color: '#e8eef8' }, grid: { color: 'rgba(255,255,255,0.08)' } } }
        }
    });
});
</script>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
