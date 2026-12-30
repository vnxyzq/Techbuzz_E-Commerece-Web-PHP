<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$cid = require_customer();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $stmt = db()->prepare('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
    $stmt->execute([$cid]);
    json_out(['addresses' => $stmt->fetchAll()]);
}

if ($method !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

require_csrf();

$banStmt = db()->prepare('SELECT moderation_status, moderation_reason, moderation_date FROM customer_users WHERE id = ? LIMIT 1');
$banStmt->execute([$cid]);
$banRow = $banStmt->fetch();
if ($banRow && ($banRow['moderation_status'] ?? 'active') === 'banned') {
    json_out(['banned' => true, 'moderation' => $banRow], 403, 'You are banned');
}

$body = read_json_body();
$action = trim((string)($body['action'] ?? 'save'));

if ($action === 'delete') {
    $id = (int)($body['id'] ?? 0);
    $del = db()->prepare('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?');
    $del->execute([$id, $cid]);
    json_out(['deleted' => true], 200, 'Address deleted');
}

$id = (int)($body['id'] ?? 0);
$label = trim((string)($body['label'] ?? 'Home'));
$recipient = trim((string)($body['recipient_name'] ?? ''));
$phone = trim((string)($body['phone'] ?? ''));
$addressLine = trim((string)($body['address_line'] ?? ''));
$city = trim((string)($body['city'] ?? ''));
$province = trim((string)($body['province'] ?? ''));
$postal = trim((string)($body['postal_code'] ?? ''));
$lat = isset($body['latitude']) && $body['latitude'] !== '' ? (float)$body['latitude'] : null;
$lng = isset($body['longitude']) && $body['longitude'] !== '' ? (float)$body['longitude'] : null;
$isDefault = !empty($body['is_default']) ? 1 : 0;

$errors = [];
if ($recipient === '') $errors['recipient_name'] = 'Recipient name is required';
if ($phone === '' || !is_valid_ph_phone($phone)) $errors['phone'] = 'Valid PH phone required';
if ($addressLine === '') $errors['address_line'] = 'Address line is required';
if ($city === '') $errors['city'] = 'City is required';
if ($province === '') $errors['province'] = 'Province is required';
if (!empty($errors)) json_out(null, 422, 'Validation failed', $errors);

$pdo = db();
$pdo->beginTransaction();
try {
    if ($isDefault === 1) {
        $pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?')->execute([$cid]);
    }
    if ($id > 0) {
        $stmt = $pdo->prepare('UPDATE customer_addresses SET label=?, recipient_name=?, phone=?, address_line=?, city=?, province=?, postal_code=?, latitude=?, longitude=?, is_default=? WHERE id=? AND customer_id=?');
        $stmt->execute([$label ?: 'Home', $recipient, $phone, $addressLine, $city, $province, $postal ?: null, $lat, $lng, $isDefault, $id, $cid]);
    } else {
        $cnt = (int)$pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ?')->execute([$cid]) ? 0 : 0;
        $chkStmt = $pdo->prepare('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ?');
        $chkStmt->execute([$cid]);
        if ((int)$chkStmt->fetchColumn() === 0) $isDefault = 1;
        $stmt = $pdo->prepare('INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, address_line, city, province, postal_code, latitude, longitude, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$cid, $label ?: 'Home', $recipient, $phone, $addressLine, $city, $province, $postal ?: null, $lat, $lng, $isDefault]);
        $id = (int)$pdo->lastInsertId();
    }
    $pdo->commit();
    json_out(['id' => $id], 201, 'Address saved');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(null, 500, 'Could not save address');
}
