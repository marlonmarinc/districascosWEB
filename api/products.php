<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require __DIR__ . '/../config.php';

$stmt = $pdo->query(
    'SELECT p.id, c.slug AS category, p.brand, p.name, p.price, p.old_price AS oldPrice,
            p.image, p.badge, p.stock
     FROM products p
     JOIN categories c ON c.id = p.category_id
     WHERE p.active = 1
     ORDER BY p.featured DESC, p.id ASC'
);

$products = $stmt->fetchAll();

foreach ($products as &$p) {
    $p['id'] = (int)$p['id'];
    $p['price'] = (int)$p['price'];
    $p['oldPrice'] = $p['oldPrice'] ? (int)$p['oldPrice'] : null;
    $p['stock'] = (int)$p['stock'];
}
unset($p);

echo json_encode($products);
