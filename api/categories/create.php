<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}
$body = read_json_body();
$name = trim((string)($body['name'] ?? ''));
$description = trim((string)($body['description'] ?? ''));

if ($name === '') {
    json_out(null, 422, 'Validation failed', ['name' => 'Category name is required']);
}

$chk = db()->prepare('SELECT id FROM categories WHERE LOWER(name) = LOWER(?)');
$chk->execute([$name]);
if ($chk->fetch()) {
    json_out(null, 409, 'Category already exists');
}

$slugBase = slugify($name);
$slug = $slugBase;
$i = 1;
while (true) {
    $c = db()->prepare('SELECT id FROM categories WHERE slug = ?');
    $c->execute([$slug]);
    if (!$c->fetch()) break;
    $slug = $slugBase . '-' . (++$i);
}

$stmt = db()->prepare('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)');
$stmt->execute([$name, $slug, $description !== '' ? $description : null]);
json_out(['id' => (int)db()->lastInsertId(), 'slug' => $slug], 201, 'Category created');
