<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$orderNum = trim((string)($_GET['order'] ?? ''));

if ($id > 0) {
    require_admin();
    $stmt = db()->prepare('SELECT * FROM orders WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $order = $stmt->fetch();
} elseif ($orderNum !== '') {
    $stmt = db()->prepare('SELECT id, order_number, customer_name, customer_email, customer_phone, delivery_address, payment_method, order_notes, subtotal, total, status, created_at FROM orders WHERE order_number = ? LIMIT 1');
    $stmt->execute([$orderNum]);
    $order = $stmt->fetch();
} else {
    json_out(null, 400, 'Order identifier required');
}

if (!$order) {
    json_out(null, 404, 'Order not found');
}

$itemStmt = db()->prepare('SELECT id, product_id, product_name, unit_price, quantity, line_total FROM order_items WHERE order_id = ? ORDER BY id ASC');
$itemStmt->execute([(int)$order['id']]);
$items = $itemStmt->fetchAll();
foreach ($items as &$it) {
    $it['id'] = (int)$it['id'];
    $it['product_id'] = $it['product_id'] !== null ? (int)$it['product_id'] : null;
    $it['quantity'] = (int)$it['quantity'];
    $it['unit_price'] = number_format((float)$it['unit_price'], 2, '.', '');
    $it['line_total'] = number_format((float)$it['line_total'], 2, '.', '');
}

$order['id'] = (int)$order['id'];
$order['subtotal'] = number_format((float)$order['subtotal'], 2, '.', '');
$order['total'] = number_format((float)$order['total'], 2, '.', '');
$order['items'] = $items;

json_out(['order' => $order]);
