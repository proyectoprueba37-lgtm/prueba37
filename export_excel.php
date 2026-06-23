<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$type = (string) ($_GET['type'] ?? 'all');
$userId = (int) $_SESSION['user_id'];

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="reporte_financiero.csv"');

$output = fopen('php://output', 'wb');
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

fputcsv($output, ['Modulo', 'Fecha', 'Detalle', 'Monto', 'Estado'], ';');

$sections = [
    'ingresos' => ['SELECT fecha, CONCAT(fuente, " - ", categoria) AS detalle, monto, "" AS estado FROM ingresos WHERE usuario_id = :usuario_id ORDER BY fecha DESC', 'Ingresos'],
    'gastos_ordinarios' => ['SELECT periodo AS fecha, CONCAT(nombre_gasto, " - ", categoria) AS detalle, monto, estado FROM gastos_fijos_generados WHERE usuario_id = :usuario_id ORDER BY periodo DESC, dia_vencimiento ASC', 'Gastos Ordinarios'],
    'gastos_extraordinarios' => ['SELECT fecha, CONCAT(categoria, " - ", COALESCE(descripcion, "")) AS detalle, monto, COALESCE(metodo_pago, "") AS estado FROM gastos_extraordinarios WHERE usuario_id = :usuario_id ORDER BY fecha DESC', 'Gastos Extraordinarios'],
    'ahorros' => ['SELECT fecha, CONCAT(banco, " - ", tipo_ahorro) AS detalle, monto, "" AS estado FROM ahorros WHERE usuario_id = :usuario_id ORDER BY fecha DESC', 'Ahorros'],
    'deudas' => ['SELECT fecha_vencimiento AS fecha, CONCAT(nombre_deuda, " - ", acreedor) AS detalle, saldo_pendiente AS monto, estado FROM deudas WHERE usuario_id = :usuario_id ORDER BY fecha_vencimiento ASC', 'Deudas'],
    'prestamos' => ['SELECT fecha_prestamo AS fecha, CONCAT(nombre_persona, " - préstamo") AS detalle, saldo_pendiente AS monto, estado FROM prestamos WHERE usuario_id = :usuario_id ORDER BY fecha_prestamo DESC', 'Préstamos'],
];

foreach ($sections as [$sql, $label]) {
    if ($type !== 'all' && $type !== mb_strtolower($label)) {
        continue;
    }

    $stmt = db()->prepare($sql);
    $stmt->execute(['usuario_id' => $userId]);
    foreach ($stmt->fetchAll() as $row) {
        fputcsv($output, [$label, $row['fecha'], $row['detalle'], $row['monto'], $row['estado'] ?: ''], ';');
    }
}

fclose($output);
