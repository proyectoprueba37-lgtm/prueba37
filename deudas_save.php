<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();
if (!is_post()) { redirect_to('deudas.php'); }
verify_csrf();

$stmt = db()->prepare('INSERT INTO deudas (usuario_id, nombre_deuda, acreedor, monto_total, saldo_pendiente, fecha_inicio, fecha_vencimiento, cuotas, estado, observaciones) VALUES (:usuario_id, :nombre_deuda, :acreedor, :monto_total, :saldo_pendiente, :fecha_inicio, :fecha_vencimiento, :cuotas, :estado, :observaciones)');
$stmt->execute([
    'usuario_id' => (int) $_SESSION['user_id'],
    'nombre_deuda' => trim((string) ($_POST['nombre_deuda'] ?? '')),
    'acreedor' => trim((string) ($_POST['acreedor'] ?? '')),
    'monto_total' => to_decimal((string) ($_POST['monto_total'] ?? '0')),
    'saldo_pendiente' => to_decimal((string) ($_POST['saldo_pendiente'] ?? '0')),
    'fecha_inicio' => (string) ($_POST['fecha_inicio'] ?? date('Y-m-d')),
    'fecha_vencimiento' => (string) ($_POST['fecha_vencimiento'] ?? date('Y-m-d')),
    'cuotas' => (int) ($_POST['cuotas'] ?? 1),
    'estado' => (string) ($_POST['estado'] ?? 'Pendiente'),
    'observaciones' => trim((string) ($_POST['observaciones'] ?? '')) ?: null,
]);
flash('success', 'Deuda registrada.');
redirect_to('deudas.php');
