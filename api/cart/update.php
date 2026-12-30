<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$productId = (int)($body['product_id'] ?? 0);
$qty = (int)($body['quantity'] ?? 0);

if ($productId <= 0) {
    json_out(null, 400, 'Invalid product ID');
}

if ($qty <= 0) {
    unset($_SESSION['cart'][$productId]);
    json_out(build_cart_payload(), 200, 'Item removed');
}

$stmt = db()->prepare('SELECT stock_quantity, is_active FROM products WHERE id = ?');
$stmt->execute([$productId]);
$p = $stmt->fetch();
if (!$p || (int)$p['is_active'] !== 1) {
    json_out(null, 404, 'Product not available');
}

$stock = (int)$p['stock_quantity'];
if ($qty > $stock) {
    json_out(null, 422, "Quantity cannot exceed available stock ({$stock}).");
}

$_SESSION['cart'][$productId] = $qty;
json_out(build_cart_payload(), 200, 'Cart updated');
