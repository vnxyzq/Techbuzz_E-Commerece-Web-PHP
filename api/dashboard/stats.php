<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$totalProducts = (int)db()->query('SELECT COUNT(*) FROM products')->fetchColumn();
$totalOrders = (int)db()->query('SELECT COUNT(*) FROM orders')->fetchColumn();
$pendingOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'")->fetchColumn();
$completedOrders = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status = 'Completed'")->fetchColumn();
$totalCustomers = (int)db()->query('SELECT COUNT(DISTINCT LOWER(customer_email)) FROM orders')->fetchColumn();
$totalSales = (float)db()->query("SELECT COALESCE(SUM(total), 0) FROM orders WHERE status = 'Completed'")->fetchColumn();

$lowStockStmt = db()->query('SELECT id, name, stock_quantity, is_active FROM products WHERE stock_quantity < 5 ORDER BY stock_quantity ASC');
$lowStock = $lowStockStmt->fetchAll();

json_out([
    'total_products' => $totalProducts,
    'total_orders' => $totalOrders,
    'pending_orders' => $pendingOrders,
    'completed_orders' => $completedOrders,
    'total_customers' => $totalCustomers,
    'total_sales' => number_format($totalSales, 2, '.', ''),
    'low_stock' => $lowStock,
]);
