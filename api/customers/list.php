<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

$pdo = db();
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_status ENUM('active','warned','banned') NOT NULL DEFAULT 'active'");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_reason TEXT NULL");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_date DATETIME NULL");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN warning_acknowledged TINYINT(1) NOT NULL DEFAULT 0");
} catch (Throwable $e) {}

$sql = "SELECT
            cu.id AS user_id,
            cu.full_name AS name,
            cu.email,
            cu.phone,
            cu.moderation_status,
            cu.moderation_reason,
            cu.moderation_date,
            cu.warning_acknowledged,
            ca.address_line,
            ca.city,
            ca.province,
            ca.latitude,
            ca.longitude,
            COALESCE(o.order_count, 0) AS order_count,
            COALESCE(o.completed_total, 0) AS completed_total
        FROM customer_users cu
        LEFT JOIN customer_addresses ca ON ca.customer_id = cu.id AND ca.is_default = 1
        LEFT JOIN (
            SELECT LOWER(customer_email) AS email,
                   COUNT(*) AS order_count,
                   SUM(CASE WHEN status = 'Completed' THEN total ELSE 0 END) AS completed_total
            FROM orders
            GROUP BY LOWER(customer_email)
        ) o ON o.email = LOWER(cu.email)
        ORDER BY cu.id DESC";

$rows = $pdo->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['order_count'] = (int)$r['order_count'];
    $r['completed_total'] = number_format((float)$r['completed_total'], 2, '.', '');
    $fullAddr = trim(implode(', ', array_filter([$r['address_line'], $r['city'], $r['province']])));
    $r['address'] = $fullAddr;
    $r['moderation_status'] = $r['moderation_status'] ?: 'active';
}
json_out(['customers' => $rows, 'data' => $rows]);
