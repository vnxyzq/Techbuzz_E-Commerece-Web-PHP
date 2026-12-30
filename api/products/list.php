<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$search = trim((string)($_GET['search'] ?? ''));
$category = trim((string)($_GET['category'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? ''));
$activeParam = $_GET['active'] ?? null;
$isAdmin = is_admin_logged_in();

$sql = "SELECT p.id, p.name, p.slug, p.description, p.price,
               p.sale_price, p.sale_start, p.sale_end,
               p.stock_quantity, p.category_id, p.image_url, p.is_active,
               p.created_at, p.updated_at,
               c.name AS category_name, c.slug AS category_slug
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE 1=1";
$params = [];

if (!$isAdmin) {
    $sql .= " AND p.is_active = 1";
} else {
    if ($activeParam === '1' || $activeParam === '0') {
        $sql .= " AND p.is_active = ?";
        $params[] = (int)$activeParam;
    }
}

if ($search !== '') {
    $sql .= " AND LOWER(p.name) LIKE ?";
    $params[] = '%' . strtolower($search) . '%';
}

if ($category !== '' && $category !== 'all') {
    if (ctype_digit($category)) {
        $sql .= " AND p.category_id = ?";
        $params[] = (int)$category;
    } else {
        $sql .= " AND c.slug = ?";
        $params[] = $category;
    }
}

switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC, p.id ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC, p.id ASC";
        break;
    default:
        $sql .= " ORDER BY p.id DESC";
        break;
}

$stmt = db()->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$now = time();

foreach ($products as &$p) {
    $p['id'] = (int)$p['id'];
    $p['category_id'] = (int)$p['category_id'];
    $p['stock_quantity'] = (int)$p['stock_quantity'];
    $p['is_active'] = (int)$p['is_active'];

    $p['price'] = number_format((float)$p['price'], 2, '.', '');

    $regularPrice = (float)$p['price'];
    $salePrice = null;
    $saleStatus = 'none';

    if ($p['sale_price'] !== null && $p['sale_price'] !== '') {
        $sp = (float)$p['sale_price'];
        if ($sp > 0 && $sp < $regularPrice) {
            $salePrice = $sp;

            $startOk = true;
            $endOk = true;

            if (!empty($p['sale_start'])) {
                $startOk = strtotime($p['sale_start']) <= $now;
            }
            if (!empty($p['sale_end'])) {
                $endOk = strtotime($p['sale_end']) >= $now;
            }

            if (!$startOk) {
                $saleStatus = 'scheduled';
            } elseif (!$endOk) {
                $saleStatus = 'ended';
            } else {
                $saleStatus = 'active';
            }
        } else {
            $salePrice = null;
            $saleStatus = 'invalid';
        }
    }

    $p['sale_price'] = $salePrice !== null
        ? number_format($salePrice, 2, '.', '')
        : null;

    $p['sale_status'] = $saleStatus;

    $p['effective_price'] = ($saleStatus === 'active' && $salePrice !== null)
        ? $p['sale_price']
        : $p['price'];

    $p['is_on_sale'] = $saleStatus === 'active';

    $p['image_url'] = $p['image_url'] ?: 'assets/img/phone-1.svg';
}

unset($p);

json_out(['products' => $products, 'data' => $products]);