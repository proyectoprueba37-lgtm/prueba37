<?php
// Script CLI para crear usuario en la base de datos
// Uso: php create_user.php [usuario] [password] [nombre]
// Ejemplo: php create_user.php NELSON "Chimbote2026**" "Nelson"

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$usuario = $argv[1] ?? 'NELSON';
$password = $argv[2] ?? 'Chimbote2026**';
$nombre = $argv[3] ?? 'Nelson';

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo = db();
    // Intento preferido: con columna creado_en si existe
    $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash, creado_en) VALUES (:nombre, :usuario, :hash, NOW())');
    $stmt->execute([
        'nombre' => $nombre,
        'usuario' => $usuario,
        'hash' => $hash,
    ]);
    echo "Usuario '$usuario' creado correctamente.\n";
} catch (PDOException $e) {
    // Si la columna creado_en no existe, intentar sin ella
    if (strpos($e->getMessage(), 'Unknown column') !== false || strpos($e->getMessage(), "columna 'creado_en'") !== false) {
        try {
            $stmt = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash) VALUES (:nombre, :usuario, :hash)');
            $stmt->execute([
                'nombre' => $nombre,
                'usuario' => $usuario,
                'hash' => $hash,
            ]);
            echo "Usuario '$usuario' creado correctamente (sin creado_en).\n";
        } catch (PDOException $e2) {
            echo "Error al crear usuario (fallback): " . $e2->getMessage() . "\n";
            exit(1);
        }
    } else {
        echo "Error al crear usuario: " . $e->getMessage() . "\n";
        exit(1);
    }
}
