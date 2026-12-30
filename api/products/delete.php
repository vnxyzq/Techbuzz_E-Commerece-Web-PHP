<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$body = read_json_body();
$id = (int)($body['id'] ?? 0);
if ($id <= 0) {
    json_out(null, 400, 'Invalid product ID');
}

$refStmt = db()->prepare('SELECT COUNT(*) AS cnt FROM order_items WHERE product_id = ?');
$refStmt->execute([$id]);
$cnt = (int)$refStmt->fetch()['cnt'];

if ($cnt > 0) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'canDeactivate' => true,
        'data' => ['canDeactivate' => true, 'order_count' => $cnt],
        'message' => 'Product is referenced by existing orders and cannot be deleted.',
    ]);
    exit;
}

$del = db()->prepare('DELETE FROM products WHERE id = ?');
$del->execute([$id]);
if ($del->rowCount() === 0) {
    json_out(null, 404, 'Product not found');
}

json_out(['deleted' => true], 200, 'Product deleted');
