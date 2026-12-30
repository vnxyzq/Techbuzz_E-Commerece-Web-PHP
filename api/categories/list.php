<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$sql = "SELECT c.id, c.name, c.slug, c.description, c.created_at, COUNT(p.id) AS product_count
        FROM categories c
        LEFT JOIN products p ON p.category_id = c.id
        GROUP BY c.id
        ORDER BY c.name ASC";
$rows = db()->query($sql)->fetchAll();
foreach ($rows as &$r) {
    $r['id'] = (int)$r['id'];
    $r['product_count'] = (int)$r['product_count'];
}
json_out(['categories' => $rows]);
