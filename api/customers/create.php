<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$body = read_json_body();
$fullName = trim((string)($body['full_name'] ?? ''));
$email = strtolower(trim((string)($body['email'] ?? '')));
$phone = trim((string)($body['phone'] ?? ''));
$addressLine = trim((string)($body['address_line'] ?? ''));
$city = trim((string)($body['city'] ?? ''));
$province = trim((string)($body['province'] ?? ''));
$postal = trim((string)($body['postal_code'] ?? ''));
$lat = isset($body['latitude']) && $body['latitude'] !== '' ? (float)$body['latitude'] : null;
$lng = isset($body['longitude']) && $body['longitude'] !== '' ? (float)$body['longitude'] : null;
$password = (string)($body['password'] ?? '');
if ($password === '') {
    $password = bin2hex(random_bytes(8));
}

$errors = [];
if ($fullName === '') $errors['full_name'] = 'Full name is required';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email is required';
if ($phone === '' || !is_valid_ph_phone($phone)) $errors['phone'] = 'Valid PH phone required';
if ($addressLine === '') $errors['address_line'] = 'Address is required';
if (!empty($errors)) json_out(null, 422, 'Validation failed', $errors);

$pdo = db();
$pdo->beginTransaction();
try {
    $chk = $pdo->prepare('SELECT id FROM customer_users WHERE email = ? LIMIT 1');
    $chk->execute([$email]);
    $existing = $chk->fetch();

    if ($existing) {
        $cid = (int)$existing['id'];
        $pdo->prepare('UPDATE customer_users SET full_name=?, phone=? WHERE id=?')->execute([$fullName, $phone, $cid]);
    } else {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $pdo->prepare('INSERT INTO customer_users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)')->execute([$fullName, $email, $phone, $hash]);
        $cid = (int)$pdo->lastInsertId();
    }

    $pdo->prepare('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?')->execute([$cid]);
    $addrStmt = $pdo->prepare('INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, address_line, city, province, postal_code, latitude, longitude, is_default) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)');
    $addrStmt->execute([
        $cid,
        'Primary',
        $fullName,
        $phone,
        $addressLine,
        $city ?: 'Lapu-Lapu City',
        $province ?: 'Cebu',
        $postal ?: null,
        $lat,
        $lng,
    ]);

    $pdo->commit();
    json_out(['id' => $cid, 'email' => $email], 201, 'Customer saved');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(null, 500, 'Could not save customer');
}
