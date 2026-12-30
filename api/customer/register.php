<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
rate_limit('cust_reg', 10, 60);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$csrfToken = ensure_csrf_token();

$body = read_json_body();
$fullName = trim((string)($body['full_name'] ?? ''));
$email = strtolower(trim((string)($body['email'] ?? '')));
$phone = trim((string)($body['phone'] ?? ''));
$password = (string)($body['password'] ?? '');
$deviceFp = preg_replace('/[^a-fA-F0-9]/', '', (string)($body['device_fingerprint'] ?? ''));
$deviceFp = $deviceFp !== '' ? substr($deviceFp, 0, 128) : null;

$errors = [];
if ($fullName === '') $errors['full_name'] = 'Full name is required';
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Valid email is required';
if ($phone === '' || !is_valid_ph_phone($phone)) $errors['phone'] = 'Valid PH phone (+639XX or 09XX) required';
if (strlen($password) < 8) $errors['password'] = 'Password must be at least 8 characters';

if (!empty($errors)) {
    json_out(null, 422, 'Validation failed', $errors);
}

$pdo = db();
$ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$cutoff = date('Y-m-d H:i:s', time() - (14 * 86400));

// Ensure log table exists even if schema wasn't re-imported
$pdo->exec("CREATE TABLE IF NOT EXISTS account_registration_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,
  ip_address VARCHAR(64) NOT NULL,
  device_fingerprint VARCHAR(128) NULL,
  email VARCHAR(150) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reg_ip_created (ip_address, created_at),
  INDEX idx_reg_fp_created (device_fingerprint, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

if ($deviceFp !== null) {
    $limStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM account_registration_logs
         WHERE created_at >= ? AND (ip_address = ? OR device_fingerprint = ?)'
    );
    $limStmt->execute([$cutoff, $ip, $deviceFp]);
} else {
    $limStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM account_registration_logs
         WHERE created_at >= ? AND ip_address = ?'
    );
    $limStmt->execute([$cutoff, $ip]);
}

if ((int)$limStmt->fetchColumn() >= 2) {
    json_out(
        ['limit' => 2, 'window_days' => 14],
        429,
        'Account creation limit reached: maximum of 2 accounts per 14 days.'
    );
}

$chk = $pdo->prepare('SELECT id FROM customer_users WHERE email = ? LIMIT 1');
$chk->execute([$email]);
if ($chk->fetch()) {
    json_out(['code' => 'EMAIL_EXISTS'], 409, 'Email is already registered.');
}

$pdo->beginTransaction();
try {
    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $pdo->prepare('INSERT INTO customer_users (full_name, email, phone, password_hash) VALUES (?, ?, ?, ?)');
    $stmt->execute([$fullName, $email, $phone, $hash]);
    $cid = (int)$pdo->lastInsertId();

    $logStmt = $pdo->prepare(
        'INSERT INTO account_registration_logs (customer_id, ip_address, device_fingerprint, email)
         VALUES (?, ?, ?, ?)'
    );
    $logStmt->execute([$cid, $ip, $deviceFp, $email]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(null, 500, 'Could not create account');
}

session_regenerate_id(true);
$_SESSION['customer_id'] = $cid;
$_SESSION['customer_name'] = $fullName;
$_SESSION['customer_email'] = $email;

json_out([
    'id' => $cid,
    'full_name' => $fullName,
    'email' => $email,
    'phone' => $phone,
    'csrf_token' => ensure_csrf_token(),
], 201, 'Account created');
