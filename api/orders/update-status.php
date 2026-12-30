<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$body = read_json_body();
$orderId = (int)($body['order_id'] ?? 0);
$newStatus = trim((string)($body['status'] ?? ''));

if ($orderId <= 0 || $newStatus === '') {
    json_out(null, 422, 'Validation failed');
}

$pdo = db();
$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare('SELECT id, status, stock_restored FROM orders WHERE id = ? FOR UPDATE');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();

    if (!$order) {
        $pdo->rollBack();
        json_out(null, 404, 'Order not found');
    }

    $current = $order['status'];
    $restored = (int)$order['stock_restored'];

    if ($current === 'Completed' || $current === 'Cancelled') {
        $pdo->rollBack();
        json_out(null, 409, "Order is already {$current} and cannot be changed.");
    }

    $allowedNext = [
        'Pending' => ['Confirmed', 'Cancelled'],
        'Confirmed' => ['Preparing', 'Cancelled'],
        'Preparing' => ['Shipped'],
        'Shipped' => ['Completed'],
    ];

    if (!in_array($newStatus, $allowedNext[$current] ?? [], true)) {
        $pdo->rollBack();
        json_out(null, 422, "Invalid status transition from {$current} to {$newStatus}.");
    }

    if ($newStatus === 'Cancelled' && $restored === 0) {
        $itemsStmt = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
        $itemsStmt->execute([$orderId]);
        $restoreStmt = $pdo->prepare('UPDATE products SET stock_quantity = stock_quantity + ? WHERE id = ?');
        foreach ($itemsStmt->fetchAll() as $it) {
            if ($it['product_id'] !== null) {
                $restoreStmt->execute([(int)$it['quantity'], (int)$it['product_id']]);
            }
        }
        $upd = $pdo->prepare('UPDATE orders SET status = ?, stock_restored = 1 WHERE id = ?');
        $upd->execute(['Cancelled', $orderId]);
    } else {
        $upd = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ?');
        $upd->execute([$newStatus, $orderId]);
    }

    $pdo->commit();
    json_out(['order_id' => $orderId, 'status' => $newStatus], 200, 'Order status updated');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    json_out(null, 500, 'Failed to update order status');
}
