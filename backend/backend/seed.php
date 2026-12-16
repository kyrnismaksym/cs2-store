<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this script from the command line.\n");
}

$projectRoot = dirname(__DIR__, 2);
$sourcePath = $projectRoot . '/public/products.json';
$dataDirectory = __DIR__ . '/data';
$databasePath = $dataDirectory . '/catalog.sqlite';

try {
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('The PDO_SQLite PHP extension is required.');
    }

    $source = file_get_contents($sourcePath);
    if ($source === false) {
        throw new RuntimeException('Unable to read public/products.json.');
    }

    $products = json_decode($source, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($products)) {
        throw new RuntimeException('The product catalog must be a JSON array.');
    }

    if (!is_dir($dataDirectory) && !mkdir($dataDirectory, 0775, true) && !is_dir($dataDirectory)) {
        throw new RuntimeException('Unable to create the backend data directory.');
    }

    $database = new PDO('sqlite:' . $databasePath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $database->exec(
        'CREATE TABLE IF NOT EXISTS products (
            id INTEGER PRIMARY KEY,
            title TEXT NOT NULL,
            price INTEGER NOT NULL CHECK (price >= 0),
            category TEXT NOT NULL,
            image TEXT NOT NULL
        )'
    );

    $database->beginTransaction();
    $database->exec('DELETE FROM products');
    $insert = $database->prepare(
        'INSERT INTO products (id, title, price, category, image)
         VALUES (:id, :title, :price, :category, :image)'
    );

    foreach ($products as $product) {
        foreach (['id', 'title', 'price', 'category', 'image'] as $field) {
            if (!isset($product[$field])) {
                throw new RuntimeException("Product is missing required field: {$field}.");
            }
        }

        if (!is_numeric($product['id']) || !is_numeric($product['price'])) {
            throw new RuntimeException('Product IDs and prices must be numeric.');
        }

        $insert->execute([
            ':id' => (int) $product['id'],
            ':title' => (string) $product['title'],
            ':price' => (int) $product['price'],
            ':category' => (string) $product['category'],
            ':image' => (string) $product['image'],
        ]);
    }

    $database->commit();
    fwrite(STDOUT, sprintf("Seeded %d products into %s\n", count($products), $databasePath));
} catch (Throwable $error) {
    if (isset($database) && $database->inTransaction()) {
        $database->rollBack();
    }

    fwrite(STDERR, 'Catalog seed failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}