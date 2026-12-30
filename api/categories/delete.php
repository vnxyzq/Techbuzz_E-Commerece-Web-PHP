<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$id = (int)($body['id'] ?? 0);
if ($id <= 0) json_out(null, 400, 'Invalid category ID');

$chk = db()->prepare('SELECT COUNT(*) AS cnt FROM products WHERE category_id = ?');
$chk->execute([$id]);
$cnt = (int)$chk->fetch()['cnt'];
if ($cnt > 0) {
    json_out(['reason' => 'Products are assigned to this category'], 409, "Cannot delete category: {$cnt} product(s) assigned.");
}

$del = db()->prepare('DELETE FROM categories WHERE id = ?');
$del->execute([$id]);
if ($del->rowCount() === 0) json_out(null, 404, 'Category not found');

json_out(['deleted' => true], 200, 'Category deleted');
