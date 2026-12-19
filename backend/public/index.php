<?php

// Point d'entrée provisoire (T-01) : vérifie que Nginx, PHP-FPM et PostgreSQL
// communiquent. Il sera remplacé par le contrôleur frontal Symfony (T-02).

declare(strict_types=1);

header('Content-Type: application/json');

$url = parse_url((string) getenv('DATABASE_URL'));

try {
    $pdo = new PDO(
        sprintf('pgsql:host=%s;port=%d;dbname=%s', $url['host'], $url['port'] ?? 5432, ltrim($url['path'], '/')),
        urldecode($url['user']),
        urldecode($url['pass']),
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION],
    );
    $postgresql = $pdo->query('SHOW server_version')->fetchColumn();
    $status = 200;
} catch (PDOException) {
    // Aucun détail de l'erreur n'est renvoyé au client
    $postgresql = null;
    $status = 503;
}

http_response_code($status);
echo json_encode([
    'status' => $status === 200 ? 'ok' : 'erreur',
    'php' => PHP_VERSION,
    'postgresql' => $postgresql,
]);
