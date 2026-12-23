<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/db.php';

$q = trim($_GET['q'] ?? '');
$type = trim($_GET['type'] ?? 'all');

if (strlen($q) < 1) {
    echo json_encode([]);
    exit;
}

$like = '%' . $q . '%';
$results = [];

if ($type === 'recipe' || $type === 'all') {
    $stmt = $pdo->prepare("
        SELECT r.recipe_id AS id, r.title AS label, c.name AS sub, 'recipe' AS kind,
               CONCAT('recipe_details.php?id=', r.recipe_id) AS url
        FROM recipes r
        JOIN categories c ON r.category_id = c.category_id
        WHERE r.title LIKE ? OR c.name LIKE ? OR IFNULL(c.region_tag, '') LIKE ?
        ORDER BY r.title ASC
        LIMIT 6
    ");
    $stmt->execute([$like, $like, $like]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($type === 'product' || $type === 'all') {
    $stmt = $pdo->prepare("
        SELECT p.product_id AS id, p.name AS label,
               CONCAT('৳', FORMAT(p.price, 2), ' • ', p.pack_size) AS sub,
               'product' AS kind,
               CONCAT('product_details.php?id=', p.product_id) AS url
        FROM products p
        JOIN categories c ON p.category_id = c.category_id
        WHERE p.name LIKE ? OR c.name LIKE ?
        ORDER BY p.name ASC
        LIMIT 6
    ");
    $stmt->execute([$like, $like]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

if ($type === 'ingredient' || $type === 'all') {
    $stmt = $pdo->prepare("
        SELECT ingredient_id AS id, name AS label,
               CONCAT('Unit: ', default_unit) AS sub,
               'ingredient' AS kind,
               '' AS url
        FROM ingredients
        WHERE name LIKE ?
        ORDER BY name ASC
        LIMIT 6
    ");
    $stmt->execute([$like]);
    $results = array_merge($results, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

echo json_encode($results);