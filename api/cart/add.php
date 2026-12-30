<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$productId = (int)($body['product_id'] ?? 0);
$qty = (int)($body['quantity'] ?? 1);

if ($productId <= 0 || $qty <= 0) {
    json_out(null, 422, 'Validation failed', ['quantity' => 'Quantity must be a positive whole number']);
}

$stmt = db()->prepare('SELECT id, stock_quantity, is_active FROM products WHERE id = ?');
$stmt->execute([$productId]);
$p = $stmt->fetch();

if (!$p || (int)$p['is_active'] !== 1) {
    json_out(null, 404, 'Product not available');
}

$stock = (int)$p['stock_quantity'];
if ($stock <= 0) {
    json_out(null, 409, 'Product is out of stock');
}

$cart = ensure_cart();
$current = (int)($cart[$productId] ?? 0);
$newQty = $current + $qty;
if ($newQty > $stock) {
    json_out(null, 422, "Only {$stock} unit(s) available in stock.");
}

$_SESSION['cart'][$productId] = $newQty;
json_out(build_cart_payload(), 200, 'Added to cart');
