<?php
// seed_db.php
// Uso: php seed_db.php
// Crea usuarios por defecto si no existen (idempotente)

declare(strict_types=1);

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

$defaults = [
    [
        'usuario' => 'NELSON',
        'password' => 'Chimbote2026**',
        'nombre' => 'Nelson',
    ],
];

try {
    $pdo = db();
    foreach ($defaults as $u) {
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = :usuario LIMIT 1');
        $stmt->execute(['usuario' => $u['usuario']]);
        $exists = $stmt->fetchColumn();
        if ($exists) {
            echo "Usuario {$u['usuario']} ya existe; omitiendo.\n";
            continue;
        }

        $hash = password_hash($u['password'], PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO usuarios (nombre, usuario, password_hash) VALUES (:nombre, :usuario, :hash)');
        $ins->execute(['nombre' => $u['nombre'], 'usuario' => $u['usuario'], 'hash' => $hash]);
        echo "Usuario {$u['usuario']} creado correctamente.\n";
    }
} catch (PDOException $e) {
    echo "Error en seed_db: " . $e->getMessage() . "\n";
    exit(1);
}
