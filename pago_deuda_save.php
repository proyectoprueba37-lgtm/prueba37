<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();
if (!is_post()) { redirect_to('deudas.php'); }
verify_csrf();

$deudaId = (int) ($_POST['deuda_id'] ?? 0);
$monto = to_decimal((string) ($_POST['monto'] ?? '0'));

if ($deudaId <= 0 || $monto <= 0) {
    flash('error', 'Selecciona una deuda y un monto válido.');
    redirect_to('deudas.php');
}

$stmt = db()->prepare('SELECT saldo_pendiente, monto_total FROM deudas WHERE id = :id AND usuario_id = :usuario_id LIMIT 1');
$stmt->execute(['id' => $deudaId, 'usuario_id' => (int) $_SESSION['user_id']]);
$deuda = $stmt->fetch();

if (!$deuda) {
    flash('error', 'La deuda no existe.');
    redirect_to('deudas.php');
}

$nuevoSaldo = max(0, (float) $deuda['saldo_pendiente'] - $monto);
$estado = $nuevoSaldo <= 0 ? 'Cancelada' : 'En proceso';

db()->beginTransaction();
try {
    $stmt = db()->prepare('INSERT INTO pagos_deudas (deuda_id, usuario_id, monto, fecha_pago, observaciones) VALUES (:deuda_id, :usuario_id, :monto, :fecha_pago, :observaciones)');
    $stmt->execute([
        'deuda_id' => $deudaId,
        'usuario_id' => (int) $_SESSION['user_id'],
        'monto' => $monto,
        'fecha_pago' => (string) ($_POST['fecha_pago'] ?? date('Y-m-d')),
        'observaciones' => trim((string) ($_POST['observaciones'] ?? '')) ?: null,
    ]);

    $stmt = db()->prepare('UPDATE deudas SET saldo_pendiente = :saldo_pendiente, estado = :estado WHERE id = :id AND usuario_id = :usuario_id');
    $stmt->execute(['saldo_pendiente' => $nuevoSaldo, 'estado' => $estado, 'id' => $deudaId, 'usuario_id' => (int) $_SESSION['user_id']]);
    db()->commit();
    flash('success', 'Pago de deuda registrado.');
} catch (Throwable $exception) {
    db()->rollBack();
    flash('error', 'No se pudo registrar el pago.');
}

redirect_to('deudas.php');
