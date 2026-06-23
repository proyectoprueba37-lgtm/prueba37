<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();
if (!is_post()) { redirect_to('prestamos.php'); }
verify_csrf();

$prestamoId = (int) ($_POST['prestamo_id'] ?? 0);
$monto = to_decimal((string) ($_POST['monto'] ?? '0'));

if ($prestamoId <= 0 || $monto <= 0) {
    flash('error', 'Selecciona un préstamo y un monto válido.');
    redirect_to('prestamos.php');
}

$stmt = db()->prepare('SELECT saldo_pendiente, monto_prestado, monto_recuperado FROM prestamos WHERE id = :id AND usuario_id = :usuario_id LIMIT 1');
$stmt->execute(['id' => $prestamoId, 'usuario_id' => (int) $_SESSION['user_id']]);
$prestamo = $stmt->fetch();

if (!$prestamo) {
    flash('error', 'El préstamo no existe.');
    redirect_to('prestamos.php');
}

$nuevoSaldo = max(0, (float) $prestamo['saldo_pendiente'] - $monto);
$nuevoRecuperado = min((float) $prestamo['monto_prestado'], (float) $prestamo['monto_recuperado'] + $monto);
$porcentaje = (float) $prestamo['monto_prestado'] > 0 ? round(($nuevoRecuperado / (float) $prestamo['monto_prestado']) * 100, 2) : 0;
$estado = $nuevoSaldo <= 0 ? 'Cancelado' : 'Pendiente';

db()->beginTransaction();
try {
    $stmt = db()->prepare('INSERT INTO pagos_prestamos (prestamo_id, usuario_id, monto, fecha_pago, observaciones) VALUES (:prestamo_id, :usuario_id, :monto, :fecha_pago, :observaciones)');
    $stmt->execute([
        'prestamo_id' => $prestamoId,
        'usuario_id' => (int) $_SESSION['user_id'],
        'monto' => $monto,
        'fecha_pago' => (string) ($_POST['fecha_pago'] ?? date('Y-m-d')),
        'observaciones' => trim((string) ($_POST['observaciones'] ?? '')) ?: null,
    ]);

    $stmt = db()->prepare('UPDATE prestamos SET saldo_pendiente = :saldo_pendiente, monto_recuperado = :monto_recuperado, porcentaje_cancelado = :porcentaje_cancelado, estado = :estado WHERE id = :id AND usuario_id = :usuario_id');
    $stmt->execute([
        'saldo_pendiente' => $nuevoSaldo,
        'monto_recuperado' => $nuevoRecuperado,
        'porcentaje_cancelado' => $porcentaje,
        'estado' => $estado,
        'id' => $prestamoId,
        'usuario_id' => (int) $_SESSION['user_id'],
    ]);
    db()->commit();
    flash('success', 'Pago de préstamo registrado.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('error', 'No se pudo registrar el pago.');
}

redirect_to('prestamos.php');
