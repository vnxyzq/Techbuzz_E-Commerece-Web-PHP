<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    json_out(null, 400, 'Invalid product ID');
}

$stmt = db()->prepare("SELECT p.*, c.name AS category_name, c.slug AS category_slug
                       FROM products p
                       JOIN categories c ON c.id = p.category_id
                       WHERE p.id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    json_out(null, 404, 'Product not found');
}

if (!is_admin_logged_in() && (int)$product['is_active'] !== 1) {
    json_out(null, 404, 'Product not available');
}

$now = time();

$decorate = function (array &$p) use ($now): void {
    $p['id'] = (int)$p['id'];
    $p['category_id'] = (int)$p['category_id'];
    $p['stock_quantity'] = (int)$p['stock_quantity'];
    if (array_key_exists('is_active', $p)) {
        $p['is_active'] = (int)$p['is_active'];
    }
    $p['price'] = number_format((float)$p['price'], 2, '.', '');

    $regularPrice = (float)$p['price'];
    $salePrice = null;
    $saleStatus = 'none';

    if (array_key_exists('sale_price', $p) && $p['sale_price'] !== null && $p['sale_price'] !== '') {
        $sp = (float)$p['sale_price'];
        if ($sp > 0 && $sp < $regularPrice) {
            $salePrice = $sp;
            $startOk = empty($p['sale_start']) || strtotime((string)$p['sale_start']) <= $now;
            $endOk   = empty($p['sale_end'])   || strtotime((string)$p['sale_end'])   >= $now;
            if (!$startOk)      $saleStatus = 'scheduled';
            elseif (!$endOk)    $saleStatus = 'ended';
            else                $saleStatus = 'active';
        } else {
            $saleStatus = 'invalid';
        }
    }

    $p['sale_price'] = $salePrice !== null ? number_format($salePrice, 2, '.', '') : null;
    $p['sale_status'] = $saleStatus;
    $p['is_on_sale'] = $saleStatus === 'active';
    $p['effective_price'] = $p['is_on_sale'] ? $p['sale_price'] : $p['price'];
    $p['image_url'] = $p['image_url'] ?: 'assets/img/phone-1.svg';
};

$decorate($product);

$relStmt = db()->prepare("SELECT id, name, slug, price,
                                 sale_price, sale_start, sale_end,
                                 stock_quantity, image_url, category_id
                          FROM products
                          WHERE category_id = ? AND id != ? AND is_active = 1
                          ORDER BY id DESC LIMIT 3");
$relStmt->execute([$product['category_id'], $id]);
$related = $relStmt->fetchAll();

foreach ($related as &$r) {
    $decorate($r);
}
unset($r);

json_out(['product' => $product, 'related' => $related]);