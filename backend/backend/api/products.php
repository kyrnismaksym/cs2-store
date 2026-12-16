<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
    exit;
}

$databasePath = __DIR__ . '/../data/catalog.sqlite';

if (!is_file($databasePath)) {
    http_response_code(503);
    echo json_encode(
        ['error' => 'Catalog database is not initialized. Run php backend/backend/seed.php.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

try {
    $database = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $products = $database
        ->query('SELECT id, title, price, category, image FROM products ORDER BY id')
        ->fetchAll();

    echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Products API error: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to load the product catalog.'], JSON_UNESCAPED_UNICODE);
}