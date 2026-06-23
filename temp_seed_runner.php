<?php
// temp_seed_runner.php - runs seed_db.php via CLI and reports results
declare(strict_types=1);
try {
    require_once __DIR__ . '/includes/config.php';
    // attempt direct PDO connection first
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;charset=utf8mb4','root','', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    echo "DB direct connect OK\n";
} catch (PDOException $e) {
    echo "DB direct connect failed: " . $e->getMessage() . "\n";
    exit(1);
}
// run seed script
if (file_exists(__DIR__ . '/seed_db.php')) {
    echo "Running seed_db.php...\n";
    include __DIR__ . '/seed_db.php';
    echo "seed_db.php executed.\n";
} else {
    echo "seed_db.php not found\n";
}
