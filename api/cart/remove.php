<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$productId = (int)($body['product_id'] ?? 0);
if ($productId <= 0) {
    json_out(null, 400, 'Invalid product ID');
}
unset($_SESSION['cart'][$productId]);
json_out(build_cart_payload(), 200, 'Removed from cart');
