<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$body = read_json_body();

$customerName = trim((string)($body['customer_name'] ?? ''));
$customerEmail = strtolower(trim((string)($body['customer_email'] ?? '')));
$customerPhone = trim((string)($body['customer_phone'] ?? ''));
$deliveryAddress = trim((string)($body['delivery_address'] ?? ''));
$paymentMethod = trim((string)($body['payment_method'] ?? ''));
$orderNotes = trim((string)($body['order_notes'] ?? ''));

$lat = isset($body['latitude']) && $body['latitude'] !== ''
    ? (float)$body['latitude']
    : null;

$lng = isset($body['longitude']) && $body['longitude'] !== ''
    ? (float)$body['longitude']
    : null;

$customerId = current_customer_id();

$clientShippingFee = isset($body['shipping_fee'])
    ? (float)$body['shipping_fee']
    : null;

$clientDistanceKm = isset($body['shipping_distance_km']) && $body['shipping_distance_km'] !== ''
    ? (float)$body['shipping_distance_km']
    : null;

$errors = [];

if ($customerName === '') {
    $errors['customer_name'] = 'Full name is required';
}

if ($customerEmail === '' || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
    $errors['customer_email'] = 'Valid email is required';
}

if ($customerPhone === '' || !is_valid_ph_phone($customerPhone)) {
    $errors['customer_phone'] = 'Valid PH phone (+639XX or 09XX) required';
}

if ($deliveryAddress === '') {
    $errors['delivery_address'] = 'Delivery address is required';
}

$allowedPayments = [
    'Cash on Delivery',
    'E-Wallet',
    'Bank Transfer'
];

if (!in_array($paymentMethod, $allowedPayments, true)) {
    $errors['payment_method'] = 'Invalid payment method';
}

if (!empty($errors)) {
    json_out(null, 422, 'Validation failed', $errors);
}

if ($customerId) {
    $banStmt = db()->prepare(
        'SELECT moderation_status, moderation_reason, moderation_date
         FROM customer_users
         WHERE id = ?
         LIMIT 1'
    );

    $banStmt->execute([$customerId]);
    $banRow = $banStmt->fetch();

    if ($banRow && ($banRow['moderation_status'] ?? 'active') === 'banned') {
        json_out([
            'banned' => true,
            'moderation' => $banRow
        ], 403, 'You are banned');
    }
}

$cart = ensure_cart();

if (empty($cart)) {
    json_out(null, 400, 'Your cart is empty');
}

$selectedRaw = $body['selected_product_ids'] ?? [];

$selectedIds = is_array($selectedRaw)
    ? array_values(array_unique(array_filter(
        array_map('intval', $selectedRaw),
        fn($v) => $v > 0
    )))
    : [];

$itemsToProcess = [];

foreach ($cart as $pid => $qty) {
    $pid = (int)$pid;
    $qty = (int)$qty;

    if (!empty($selectedIds) && !in_array($pid, $selectedIds, true)) {
        continue;
    }

    if ($qty > 0) {
        $itemsToProcess[$pid] = $qty;
    }
}

if (empty($itemsToProcess)) {
    json_out(null, 400, 'No items selected for checkout');
}

$pdo = db();
$pdo->beginTransaction();

try {
    $changes = [];
    $preparedItems = [];
    $subtotalCents = 0;
    $now = time();

    foreach ($itemsToProcess as $pid => $qty) {
        $stmt = $pdo->prepare(
            'SELECT id, name, price, sale_price, sale_start, sale_end,
                    stock_quantity, is_active
             FROM products
             WHERE id = ?
             FOR UPDATE'
        );

        $stmt->execute([$pid]);
        $p = $stmt->fetch();

        if (!$p || (int)$p['is_active'] !== 1) {
            $changes[] = [
                'product_id' => $pid,
                'field' => 'availability',
                'old' => 'Active',
                'new' => 'Unavailable'
            ];
            continue;
        }

        $stock = (int)$p['stock_quantity'];

        if ($stock < $qty) {
            $changes[] = [
                'product_id' => $pid,
                'field' => 'stock',
                'old' => $qty,
                'new' => $stock
            ];
            continue;
        }

        $regularCents = to_cents($p['price']);
        $unitCents = $regularCents;

        if ($p['sale_price'] !== null && $p['sale_price'] !== '') {
            $saleCents = to_cents($p['sale_price']);

            if ($saleCents > 0 && $saleCents < $regularCents) {
                $startOk = empty($p['sale_start']) ||
                    strtotime((string)$p['sale_start']) <= $now;

                $endOk = empty($p['sale_end']) ||
                    strtotime((string)$p['sale_end']) >= $now;

                if ($startOk && $endOk) {
                    $unitCents = $saleCents;
                }
            }
        }

        $lineCents = $unitCents * $qty;
        $subtotalCents += $lineCents;

        $preparedItems[] = [
            'product_id' => $pid,
            'product_name' => $p['name'],
            'unit_price' => from_cents($unitCents),
            'quantity' => $qty,
            'line_total' => from_cents($lineCents)
        ];
    }

    if (!empty($changes)) {
        $pdo->rollBack();

        http_response_code(409);

        echo json_encode([
            'success' => false,
            'message' => 'Cart items changed. Please review before checkout.',
            'changes' => $changes
        ]);

        exit;
    }

    $warehouseAddress = 'Almiya Haven Hub, Pasabungan, Mandaue City, Cebu';
    $shippingCarrier = 'J&T Express';

    $freeThreshold = 2000;
    $minFee = 80;
    $maxFee = 400;

    $subtotalValue = $subtotalCents / 100;
    $shippingFree = 0;
    $shippingFee = 0;
    $shippingDistance = $clientDistanceKm;

    if ($subtotalValue >= $freeThreshold) {
        $shippingFree = 1;
        $shippingFee = 0;
    } else {
        if ($clientShippingFee !== null && $clientShippingFee >= 0) {
            $shippingFee = min(
                $maxFee,
                max($minFee, (int)round($clientShippingFee))
            );
        } else {
            $shippingFee = $minFee;
        }
    }

    $totalCents = $subtotalCents + (int)round($shippingFee * 100);

    $datePart = date('Ymd');
    $randPart = str_pad(
        (string)random_int(1, 9999),
        4,
        '0',
        STR_PAD_LEFT
    );

    $orderNumber = "TB-{$datePart}-{$randPart}";

    $subtotalStr = from_cents($subtotalCents);
    $totalStr = from_cents($totalCents);

    $shippingFeeStr = number_format($shippingFee, 2, '.', '');

    $distanceStr = $shippingDistance !== null
        ? number_format($shippingDistance, 2, '.', '')
        : null;

    $insOrder = $pdo->prepare(
        'INSERT INTO orders
            (order_number, customer_id, customer_name, customer_email,
             customer_phone, delivery_address, latitude, longitude,
             payment_method, order_notes, subtotal, shipping_fee,
             shipping_distance_km, shipping_carrier, shipping_warehouse,
             shipping_free, total, status, stock_restored)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)'
    );

    $insOrder->execute([
        $orderNumber,
        $customerId,
        $customerName,
        $customerEmail,
        $customerPhone,
        $deliveryAddress,
        $lat,
        $lng,
        $paymentMethod,
        $orderNotes !== '' ? $orderNotes : null,
        $subtotalStr,
        $shippingFeeStr,
        $distanceStr,
        $shippingCarrier,
        $warehouseAddress,
        $shippingFree,
        $totalStr,
        'Pending'
    ]);

    $orderId = (int)$pdo->lastInsertId();

    $insItem = $pdo->prepare(
        'INSERT INTO order_items
            (order_id, product_id, product_name, unit_price, quantity, line_total)
         VALUES (?, ?, ?, ?, ?, ?)'
    );

    $decStock = $pdo->prepare(
        'UPDATE products
         SET stock_quantity = stock_quantity - ?
         WHERE id = ? AND stock_quantity >= ?'
    );

    foreach ($preparedItems as $item) {
        $decStock->execute([
            $item['quantity'],
            $item['product_id'],
            $item['quantity']
        ]);

        if ($decStock->rowCount() === 0) {
            throw new RuntimeException('Insufficient stock during checkout');
        }

        $insItem->execute([
            $orderId,
            $item['product_id'],
            $item['product_name'],
            $item['unit_price'],
            $item['quantity'],
            $item['line_total']
        ]);
    }

    $pdo->commit();

    foreach ($itemsToProcess as $pid => $qty) {
        unset($_SESSION['cart'][$pid]);
    }

    json_out([
        'order_number' => $orderNumber,
        'order_id' => $orderId,
        'customer_name' => $customerName,
        'customer_email' => $customerEmail,
        'customer_phone' => $customerPhone,
        'delivery_address' => $deliveryAddress,
        'payment_method' => $paymentMethod,
        'subtotal' => $subtotalStr,
        'shipping_fee' => $shippingFeeStr,
        'shipping_distance_km' => $distanceStr,
        'shipping_carrier' => $shippingCarrier,
        'shipping_warehouse' => $warehouseAddress,
        'shipping_free' => $shippingFree,
        'total' => $totalStr,
        'status' => 'Pending',
        'items' => $preparedItems
    ], 201, 'Order placed');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Checkout error: ' . $e->getMessage());

    json_out(null, 500, 'Could not complete checkout');
}
