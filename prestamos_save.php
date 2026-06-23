<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();
if (!is_post()) { redirect_to('prestamos.php'); }
verify_csrf();

$montoPrestado = to_decimal((string) ($_POST['monto_prestado'] ?? '0'));
$montoRecuperado = 0.0;
$saldoPendiente = $montoPrestado;

// Normalize and validate estado against allowed ENUM values to avoid MySQL truncation warnings
$rawEstado = trim((string) ($_POST['estado'] ?? 'Pendiente'));
$allowedEstados = ['Al día', 'Pendiente', 'Vencido', 'Cancelado'];
$estado = 'Pendiente';
$lower = mb_strtolower($rawEstado);
// Map common variants to canonical values
if (strpos($lower, 'al') !== false && (strpos($lower, 'día') !== false || strpos($lower, 'dia') !== false)) {
    $estado = 'Al día';
} elseif (strpos($lower, 'pend') !== false) {
    $estado = 'Pendiente';
} elseif (strpos($lower, 'venc') !== false) {
    $estado = 'Vencido';
} elseif (strpos($lower, 'cancel') !== false) {
    $estado = 'Cancelado';
} elseif (in_array($rawEstado, $allowedEstados, true)) {
    $estado = $rawEstado;
}

$stmt = db()->prepare('INSERT INTO prestamos (usuario_id, nombre_persona, telefono, descripcion, monto_prestado, monto_recuperado, saldo_pendiente, fecha_prestamo, numero_cuotas, fecha_pago_mensual, porcentaje_cancelado, estado) VALUES (:usuario_id, :nombre_persona, :telefono, :descripcion, :monto_prestado, :monto_recuperado, :saldo_pendiente, :fecha_prestamo, :numero_cuotas, :fecha_pago_mensual, :porcentaje_cancelado, :estado)');
$stmt->execute([
    'usuario_id' => (int) $_SESSION['user_id'],
    'nombre_persona' => trim((string) ($_POST['nombre_persona'] ?? '')),
    'telefono' => trim((string) ($_POST['telefono'] ?? '')) ?: null,
    'descripcion' => trim((string) ($_POST['descripcion'] ?? '')) ?: null,
    'monto_prestado' => $montoPrestado,
    'monto_recuperado' => $montoRecuperado,
    'saldo_pendiente' => $saldoPendiente,
    'fecha_prestamo' => (string) ($_POST['fecha_prestamo'] ?? date('Y-m-d')),
    'numero_cuotas' => (int) ($_POST['numero_cuotas'] ?? 1),
    'fecha_pago_mensual' => $_POST['fecha_pago_mensual'] ?: null,
    'porcentaje_cancelado' => 0,
    'estado' => $estado,
]);
flash('success', 'Préstamo registrado.');
redirect_to('prestamos.php');
