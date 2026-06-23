<?php
// delete_user.php
// Uso: php delete_user.php [usuario]
// Ejemplo: php delete_user.php NELSON

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$usuario = $argv[1] ?? 'NELSON';

try {
    $pdo = db();
    $stmt = $pdo->prepare('DELETE FROM usuarios WHERE usuario = :usuario');
    $stmt->execute(['usuario' => $usuario]);
    echo "Usuario '$usuario' eliminado. Filas afectadas: " . $stmt->rowCount() . "\n";
} catch (PDOException $e) {
    echo "Error al eliminar usuario: " . $e->getMessage() . "\n";
    exit(1);
}
