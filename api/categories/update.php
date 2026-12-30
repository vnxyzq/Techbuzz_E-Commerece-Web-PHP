<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$id = (int)($body['id'] ?? 0);
$name = trim((string)($body['name'] ?? ''));
$description = trim((string)($body['description'] ?? ''));

if ($id <= 0) json_out(null, 400, 'Invalid category ID');
if ($name === '') json_out(null, 422, 'Validation failed', ['name' => 'Category name is required']);

$chk = db()->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?) AND id != ?');
$chk->execute([$name, $id]);
if ($chk->fetch()) {
    json_out(null, 409, 'Category name already in use');
}

$stmt = db()->prepare('UPDATE categories SET name = ?, description = ? WHERE id = ?');
$stmt->execute([$name, $description !== '' ? $description : null, $id]);
json_out(['id' => $id], 200, 'Category updated');
