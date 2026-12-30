<?php
declare(strict_types=1);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
date_default_timezone_set('Asia/Manila');

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/money.php';
require_once __DIR__ . '/../includes/validate.php';
require_once __DIR__ . '/../includes/auth.php';

function json_out($data = null, int $status = 200, string $message = 'OK', array $errors = []): void {
    http_response_code($status);
    $payload = [
        'success' => $status >= 200 && $status < 300,
        'data' => $data,
        'message' => $message,
    ];
    if (!empty($errors)) {
        $payload['errors'] = $errors;
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function read_json_body(): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        $cached = $_POST ?: [];
        return $cached;
    }
    $decoded = json_decode($raw, true);
    $cached = is_array($decoded) ? $decoded : [];
    return $cached;
}

function rate_limit(string $bucket, int $maxAttempts = 20, int $windowSec = 60): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $key = 'rl_' . $bucket . '_' . md5($ip);
    $now = time();
    if (!isset($_SESSION[$key]) || !is_array($_SESSION[$key])) {
        $_SESSION[$key] = [];
    }
    $_SESSION[$key] = array_values(array_filter($_SESSION[$key], fn($t) => ($now - (int)$t) < $windowSec));
    if (count($_SESSION[$key]) >= $maxAttempts) {
        json_out(null, 429, 'Too many requests. Please try again shortly.');
    }
    $_SESSION[$key][] = $now;
}

function ensure_cart(): array {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

function build_cart_payload(): array {
    $cart = ensure_cart();
    if (empty($cart)) {
        return [
            'items' => [],
            'subtotal' => '0.00',
            'total' => '0.00',
            'subtotal_cents' => 0,
            'total_cents' => 0,
            'count' => 0,
        ];
    }
    $ids = array_values(array_unique(array_map('intval', array_keys($cart))));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare(
        "SELECT id, name, price,
                sale_price, sale_start, sale_end,
                stock_quantity, image_url, is_active
         FROM products
         WHERE id IN ($placeholders)"
    );
    $stmt->execute($ids);
    $rows = [];
    foreach ($stmt->fetchAll() as $r) {
        $rows[(int)$r['id']] = $r;
    }
    $items = [];
    $subtotalCents = 0;
    $count = 0;
    $now = time();
    foreach ($cart as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        if (!isset($rows[$pid]) || (int)$rows[$pid]['is_active'] !== 1 || $qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $p = $rows[$pid];
        $stock = (int)$p['stock_quantity'];

        $regularCents = to_cents($p['price']);
        $unitCents = $regularCents;
        $isOnSale = 0;

        if ($p['sale_price'] !== null && $p['sale_price'] !== '') {
            $saleCents = to_cents($p['sale_price']);
            if ($saleCents > 0 && $saleCents < $regularCents) {
                $startOk = empty($p['sale_start']) || strtotime((string)$p['sale_start']) <= $now;
                $endOk   = empty($p['sale_end'])   || strtotime((string)$p['sale_end'])   >= $now;
                if ($startOk && $endOk) {
                    $unitCents = $saleCents;
                    $isOnSale = 1;
                }
            }
        }

        $lineCents = $unitCents * $qty;
        $subtotalCents += $lineCents;
        $count += $qty;
        $items[] = [
            'product_id' => $pid,
            'name' => $p['name'],
            'unit_price' => from_cents($unitCents),
            'unit_price_cents' => $unitCents,
            'regular_price' => from_cents($regularCents),
            'regular_price_cents' => $regularCents,
            'is_on_sale' => $isOnSale,
            'quantity' => $qty,
            'line_total' => from_cents($lineCents),
            'line_total_cents' => $lineCents,
            'stock' => $stock,
            'image_url' => $p['image_url'] ?: 'assets/img/phone-1.svg',
        ];
    }
    return [
        'items' => $items,
        'subtotal' => from_cents($subtotalCents),
        'total' => from_cents($subtotalCents),
        'subtotal_cents' => $subtotalCents,
        'total_cents' => $subtotalCents,
        'count' => $count,
    ];
}