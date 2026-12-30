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

$chk = db()->prepare('SELECT id, price FROM products WHERE id = ?');
$chk->execute([$id]);
$existing = $chk->fetch();
if (!$existing) {
    json_out(null, 404, 'Product not found');
}

$name        = trim((string)($body['name'] ?? ''));
$description = trim((string)($body['description'] ?? ''));
$priceRaw    = $body['price'] ?? null;
$stockRaw    = $body['stock_quantity'] ?? 0;
$categoryId  = (int)($body['category_id'] ?? 0);
$imageUrl    = trim((string)($body['image_url'] ?? 'assets/img/phone-1.svg'));
$isActive    = isset($body['is_active']) ? ((int)$body['is_active'] === 1 ? 1 : 0) : 1;

$salePriceRaw = $body['sale_price'] ?? null;
$saleStartRaw = $body['sale_start'] ?? null;
$saleEndRaw   = $body['sale_end']   ?? null;

$errors = [];
if ($name === '') $errors['name'] = 'Name is required';
if ($description === '') $errors['description'] = 'Description is required';
if (!is_numeric($priceRaw) || (float)$priceRaw <= 0) $errors['price'] = 'Price must be greater than 0';
if (!is_numeric($stockRaw) || (int)$stockRaw < 0 || floor((float)$stockRaw) != (float)$stockRaw) $errors['stock_quantity'] = 'Stock must be a whole number >= 0';
if ($categoryId <= 0) $errors['category_id'] = 'Category is required';

$salePrice = null;
$saleStart = null;
$saleEnd   = null;

$hasSalePrice = !($salePriceRaw === null || $salePriceRaw === '');
$hasSaleStart = !($saleStartRaw === null || $saleStartRaw === '');
$hasSaleEnd   = !($saleEndRaw   === null || $saleEndRaw   === '');

$finalPrice = is_numeric($priceRaw) ? (float)$priceRaw : (float)$existing['price'];

if ($hasSalePrice) {
    if (!is_numeric($salePriceRaw) || (float)$salePriceRaw <= 0) {
        $errors['sale_price'] = 'Sale price must be greater than 0';
    } elseif ((float)$salePriceRaw >= $finalPrice) {
        $errors['sale_price'] = 'Sale price must be less than the regular price';
    } else {
        $salePrice = from_cents(to_cents($salePriceRaw));
    }
}

$parseDateTime = function ($raw, string $field, array &$errors): ?string {
    $raw = trim((string)$raw);
    if ($raw === '') return null;
    $raw = str_replace('T', ' ', $raw);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
        $raw .= ':00';
    }
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $raw);
    if (!$dt || $dt->format('Y-m-d H:i:s') !== $raw) {
        $errors[$field] = 'Invalid date/time format';
        return null;
    }
    return $raw;
};

if ($hasSaleStart) $saleStart = $parseDateTime($saleStartRaw, 'sale_start', $errors);
if ($hasSaleEnd)   $saleEnd   = $parseDateTime($saleEndRaw,   'sale_end',   $errors);

if (!$hasSalePrice && ($hasSaleStart || $hasSaleEnd)) {
    $errors['sale_price'] = 'Set a sale price before adding a sale date range';
}

if ($saleStart !== null && $saleEnd !== null && $saleEnd <= $saleStart) {
    $errors['sale_end'] = 'Sale end must be after sale start';
}

if (!empty($errors)) {
    json_out(null, 422, 'Validation failed', $errors);
}

$catStmt = db()->prepare('SELECT id FROM categories WHERE id = ?');
$catStmt->execute([$categoryId]);
if (!$catStmt->fetch()) {
    json_out(null, 422, 'Validation failed', ['category_id' => 'Invalid category']);
}

$priceFormatted = from_cents(to_cents($priceRaw));

$stmt = db()->prepare(
    'UPDATE products SET
        name = ?, description = ?, price = ?,
        sale_price = ?, sale_start = ?, sale_end = ?,
        stock_quantity = ?, category_id = ?, image_url = ?, is_active = ?
     WHERE id = ?'
);
$stmt->execute([
    $name,
    $description,
    $priceFormatted,
    $salePrice,
    $saleStart,
    $saleEnd,
    (int)$stockRaw,
    $categoryId,
    $imageUrl ?: 'assets/img/phone-1.svg',
    $isActive,
    $id,
]);

json_out(['id' => $id], 200, 'Product updated');