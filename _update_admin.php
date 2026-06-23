<?php
$pdo = new PDO('mysql:host=127.0.0.1;dbname=finanzas_personales;charset=utf8mb4', 'root', '');
$hash = password_hash('Chimbote2026**', PASSWORD_DEFAULT);
$stmt = $pdo->prepare('UPDATE usuarios SET nombre = ?, usuario = ?, password_hash = ? WHERE id = 1');
$stmt->execute(['Nelson', 'nelson', $hash]);
echo "updated\n";
