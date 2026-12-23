<?php
declare(strict_types=1);

require dirname(__DIR__) . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$allowedOrigins = [
   'http://localhost',
    'http://127.0.0.1',
    'http://localhost:5500',
    'http://127.0.0.1:5500',
    'http://localhost:5501',
    'http://127.0.0.1:5501',
];
$configuredOrigins = getenv('VISIT_ETHIOPIA_ALLOWED_ORIGINS');
if ($configuredOrigins) {
    $allowedOrigins = array_filter(array_map('trim', explode(',', $configuredOrigins)));
}

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    if (!in_array($origin, $allowedOrigins, true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Origin is not allowed.']);
        exit;
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    header('Access-Control-Allow-Methods: GET, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type');
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET, OPTIONS');
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

try {
    $statement = $pdo->query(
        'SELECT id, title, description, image_url
         FROM adventures
         WHERE is_active = 1
         ORDER BY created_at DESC, id DESC'
    );
    echo json_encode(['adventures' => $statement->fetchAll()], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log($exception->__toString());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load adventures right now.']);
}
