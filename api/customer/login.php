<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
rate_limit('cust_login', 15, 60);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$csrfToken = ensure_csrf_token();

$body = read_json_body();
$email = strtolower(trim((string)($body['email'] ?? '')));
$password = (string)($body['password'] ?? '');

if ($email === '' || $password === '') {
    json_out(null, 422, 'Email and password are required');
}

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

$stmt = $pdo->prepare('SELECT id, full_name, email, phone, password_hash, is_active, moderation_status, moderation_reason, moderation_date, warning_acknowledged FROM customer_users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    json_out(['code' => 'EMAIL_NOT_FOUND'], 404, 'Email does not exist.');
}

if (!password_verify($password, $user['password_hash'])) {
    json_out(['code' => 'WRONG_PASSWORD'], 401, 'Wrong password.');
}

session_regenerate_id(true);
$_SESSION['customer_id'] = (int)$user['id'];
$_SESSION['customer_name'] = $user['full_name'];
$_SESSION['customer_email'] = $user['email'];

json_out([
    'id' => (int)$user['id'],
    'full_name' => $user['full_name'],
    'email' => $user['email'],
    'phone' => $user['phone'],
    'moderation' => [
        'status' => $user['moderation_status'] ?? 'active',
        'reason' => $user['moderation_reason'] ?? '',
        'date' => $user['moderation_date'] ?? '',
        'warning_acknowledged' => (int)($user['warning_acknowledged'] ?? 0),
    ],
    'csrf_token' => ensure_csrf_token(),
], 200, 'Logged in');
