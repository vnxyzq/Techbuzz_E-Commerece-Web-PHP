<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

$cid = current_customer_id();
$pdo = db();
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_status ENUM('active','warned','banned') NOT NULL DEFAULT 'active'");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_reason TEXT NULL");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN moderation_date DATETIME NULL");
} catch (Throwable $e) {}
try {
    $pdo->exec("ALTER TABLE customer_users ADD COLUMN warning_acknowledged TINYINT(1) NOT NULL DEFAULT 0");
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!$cid) {
        json_out(['loggedIn' => false, 'csrf_token' => ensure_csrf_token()]);
    }
    $stmt = $pdo->prepare('SELECT id, full_name, email, phone, created_at, moderation_status, moderation_reason, moderation_date, warning_acknowledged FROM customer_users WHERE id = ? LIMIT 1');
    $stmt->execute([$cid]);
    $user = $stmt->fetch();
    if (!$user) {
        json_out(['loggedIn' => false], 404, 'Customer not found');
    }
    $addrStmt = $pdo->prepare('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC');
    $addrStmt->execute([$cid]);
    $addresses = $addrStmt->fetchAll();

    $ordStmt = $pdo->prepare('SELECT id, order_number, total, payment_method, status, delivery_address, latitude, longitude, created_at FROM orders WHERE customer_id = ? OR LOWER(customer_email) = LOWER(?) ORDER BY id DESC');
    $ordStmt->execute([$cid, $user['email']]);
    $orders = $ordStmt->fetchAll();

    json_out([
        'loggedIn' => true,
        'user' => $user,
        'moderation' => [
            'status' => $user['moderation_status'] ?? 'active',
            'reason' => $user['moderation_reason'] ?? '',
            'date' => $user['moderation_date'] ?? '',
            'warning_acknowledged' => (int)($user['warning_acknowledged'] ?? 0),
        ],
        'addresses' => $addresses,
        'orders' => $orders,
        'csrf_token' => ensure_csrf_token(),
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $cid = require_customer();

    $body = read_json_body();
    $action = trim((string)($body['action'] ?? 'profile'));

    if ($action === 'ack_warning') {
        $upd = $pdo->prepare("UPDATE customer_users SET warning_acknowledged = 1, moderation_status = CASE WHEN moderation_status = 'warned' THEN 'active' ELSE moderation_status END WHERE id = ?");
        $upd->execute([$cid]);
        json_out(['acknowledged' => true], 200, 'Warning closed');
    }

    // Block banned users from mutating profile/password // haven
    $chk = $pdo->prepare('SELECT moderation_status, moderation_reason, moderation_date FROM customer_users WHERE id = ? LIMIT 1');
    $chk->execute([$cid]);
    $mod = $chk->fetch();
    if ($mod && ($mod['moderation_status'] ?? 'active') === 'banned') {
        json_out(['banned' => true, 'moderation' => $mod], 403, 'You are banned');
    }

    if ($action === 'password') {
        $currentPass = (string)($body['current_password'] ?? '');
        $newPass = (string)($body['new_password'] ?? '');
        $confirmPass = (string)($body['confirm_password'] ?? '');

        $errors = [];
        if ($currentPass === '') $errors['current_password'] = 'Current password is required';
        if (strlen($newPass) < 8) $errors['new_password'] = 'New password must be at least 8 characters';
        if ($newPass !== $confirmPass) $errors['confirm_password'] = 'Passwords do not match';
        if (!empty($errors)) json_out(null, 422, 'Validation failed', $errors);

        $stmt = $pdo->prepare('SELECT password_hash FROM customer_users WHERE id = ? LIMIT 1');
        $stmt->execute([$cid]);
        $row = $stmt->fetch();
        if (!$row || !password_verify($currentPass, $row['password_hash'])) {
            json_out(null, 401, 'Current password is incorrect');
        }

        $newHash = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare('UPDATE customer_users SET password_hash = ? WHERE id = ?');
        $upd->execute([$newHash, $cid]);
        json_out(['updated' => true], 200, 'Password updated');
    }

    $fullName = trim((string)($body['full_name'] ?? ''));
    $phone = trim((string)($body['phone'] ?? ''));
    $errors = [];
    if ($fullName === '') $errors['full_name'] = 'Full name is required';
    if ($phone === '' || !is_valid_ph_phone($phone)) $errors['phone'] = 'Valid PH phone required';
    if (!empty($errors)) json_out(null, 422, 'Validation failed', $errors);

    $stmt = $pdo->prepare('UPDATE customer_users SET full_name = ?, phone = ? WHERE id = ?');
    $stmt->execute([$fullName, $phone, $cid]);
    $_SESSION['customer_name'] = $fullName;
    json_out(['full_name' => $fullName, 'phone' => $phone], 200, 'Profile updated');
}

json_out(null, 405, 'Method not allowed');
