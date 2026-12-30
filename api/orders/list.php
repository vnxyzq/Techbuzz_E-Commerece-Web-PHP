<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$status = trim((string)($_GET['status'] ?? ''));
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 0;

$sql = "SELECT id, order_number, customer_name, customer_email, customer_phone, payment_method, subtotal, total, status, stock_restored, created_at FROM orders WHERE 1=1";
$params = [];
if ($status !== '' && $status !== 'All') {
    $sql .= " AND status = ?";
    $params[] = $status;
}
$sql .= " ORDER BY id DESC";
if ($limit > 0 && $limit <= 100) {
    $sql .= " LIMIT " . $limit;
}

$stmt = db()->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

foreach ($orders as &$o) {
    $o['id'] = (int)$o['id'];
    $o['stock_restored'] = (int)$o['stock_restored'];
    $o['subtotal'] = number_format((float)$o['subtotal'], 2, '.', '');
    $o['total'] = number_format((float)$o['total'], 2, '.', '');
}

json_out(['orders' => $orders, 'data' => $orders]);
