<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require __DIR__ . '/../config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || empty($data['items']) || empty($data['customer'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Datos incompletos']);
    exit;
}

$customer = $data['customer'];
$items = $data['items'];

$required = ['name', 'phone', 'address', 'city'];
foreach ($required as $field) {
    if (empty($customer[$field])) {
        http_response_code(400);
        echo json_encode(['error' => "Falta el campo: $field"]);
        exit;
    }
}

if (empty($items)) {
    http_response_code(400);
    echo json_encode(['error' => 'El carrito está vacío']);
    exit;
}

$total = 0;
foreach ($items as $item) {
    $total += intval($item['price']) * intval($item['qty']);
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'INSERT INTO orders (customer_name, customer_phone, customer_email, customer_address, customer_city, payment_method, total, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, "pendiente")'
    );
    $stmt->execute([
        $customer['name'],
        $customer['phone'],
        $customer['email'] ?? '',
        $customer['address'],
        $customer['city'],
        $customer['payment'] ?? 'No especificado',
        $total
    ]);
    $orderId = $pdo->lastInsertId();

    $stmtItem = $pdo->prepare(
        'INSERT INTO order_items (order_id, product_id, product_name, product_brand, quantity, price) VALUES (?, ?, ?, ?, ?, ?)'
    );
    foreach ($items as $item) {
        $stmtItem->execute([
            $orderId,
            intval($item['id']),
            $item['name'],
            $item['brand'] ?? '',
            intval($item['qty']),
            intval($item['price'])
        ]);
    }

    $stmtStock = $pdo->prepare('UPDATE products SET stock = GREATEST(stock - ?, 0) WHERE id = ?');
    foreach ($items as $item) {
        $stmtStock->execute([intval($item['qty']), intval($item['id'])]);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'order_id' => $orderId, 'total' => $total]);
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Error al crear pedido: ' . $e->getMessage()]);
}
