<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$userId = (int) $_SESSION['user_id'];
$stmt = db()->prepare('SELECT "Ingresos" AS modulo, fecha, CONCAT(fuente, " - ", categoria) AS detalle, monto, "" AS estado FROM ingresos WHERE usuario_id = :usuario_id UNION ALL SELECT "Gastos ordinarios", periodo AS fecha, CONCAT(nombre_gasto, " - ", categoria), monto, estado FROM gastos_fijos_generados WHERE usuario_id = :usuario_id UNION ALL SELECT "Gastos extraordinarios", fecha, CONCAT(categoria, " - ", COALESCE(descripcion, "")), monto, COALESCE(metodo_pago, "") FROM gastos_extraordinarios WHERE usuario_id = :usuario_id UNION ALL SELECT "Ahorros", fecha, CONCAT(banco, " - ", tipo_ahorro), monto, "" FROM ahorros WHERE usuario_id = :usuario_id UNION ALL SELECT "Deudas", fecha_vencimiento AS fecha, CONCAT(nombre_deuda, " - ", acreedor), saldo_pendiente AS monto, estado FROM deudas WHERE usuario_id = :usuario_id UNION ALL SELECT "Préstamos", fecha_prestamo AS fecha, CONCAT(nombre_persona, " - préstamo"), saldo_pendiente AS monto, estado FROM prestamos WHERE usuario_id = :usuario_id ORDER BY fecha DESC');
$stmt->execute(['usuario_id' => $userId]);
$rows = $stmt->fetchAll();

?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte financiero</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 24px; color: #111; }
        h1 { margin-bottom: 6px; }
        table { width: 100%; border-collapse: collapse; margin-top: 18px; }
        th, td { border: 1px solid #ccc; padding: 8px; font-size: 12px; }
        th { background: #efefef; }
        .meta { color: #555; font-size: 12px; }
    </style>
    <script>
        window.addEventListener('load', () => window.print());
    </script>
</head>
<body>
    <h1>Reporte financiero consolidado</h1>
    <div class="meta"><?= e(APP_NAME) ?> - <?= e(date('d/m/Y H:i')) ?></div>
    <table>
        <thead><tr><th>Módulo</th><th>Fecha</th><th>Detalle</th><th>Monto</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['modulo']) ?></td>
                <td><?= e(format_date($row['fecha'])) ?></td>
                <td><?= e($row['detalle']) ?></td>
                <td><?= e(money($row['monto'])) ?></td>
                <td><?= e($row['estado'] ?: '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</body>
</html>
