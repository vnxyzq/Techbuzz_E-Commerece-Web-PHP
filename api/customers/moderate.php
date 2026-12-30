<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

$body = read_json_body();
$customerId = (int)($body['customer_id'] ?? 0);
$actionType = trim((string)($body['action_type'] ?? ''));
$reason = trim((string)($body['reason'] ?? ''));

$allowed = ['warn', 'ban', 'unban', 'clear_warning'];
if ($customerId <= 0 || !in_array($actionType, $allowed, true)) {
    json_out(null, 422, 'Invalid customer or moderation action');
}
if (in_array($actionType, ['warn', 'ban'], true) && $reason === '') {
    json_out(null, 422, 'Reason is required for warn or ban');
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
$pdo->exec("CREATE TABLE IF NOT EXISTS customer_moderation_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NOT NULL,
  admin_id INT NULL,
  action_type ENUM('warn','ban','unban','clear_warning') NOT NULL,
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mod_customer (customer_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$now = date('Y-m-d H:i:s');
$adminId = (int)($_SESSION['admin_id'] ?? 0);

$pdo->beginTransaction();
try {
    if ($actionType === 'ban') {
        $stmt = $pdo->prepare("UPDATE customer_users SET moderation_status='banned', is_active=0, moderation_reason=?, moderation_date=? WHERE id=?");
        $stmt->execute([$reason, $now, $customerId]);
    } elseif ($actionType === 'warn') {
        $stmt = $pdo->prepare("UPDATE customer_users SET moderation_status='warned', moderation_reason=?, moderation_date=?, warning_acknowledged=0 WHERE id=?");
        $stmt->execute([$reason, $now, $customerId]);
    } elseif ($actionType === 'unban') {
        $stmt = $pdo->prepare("UPDATE customer_users SET moderation_status='active', is_active=1, moderation_reason=NULL, moderation_date=NULL, warning_acknowledged=1 WHERE id=?");
        $stmt->execute([$customerId]);
    } elseif ($actionType === 'clear_warning') {
        $stmt = $pdo->prepare("UPDATE customer_users SET moderation_status='active', warning_acknowledged=1, moderation_reason=NULL, moderation_date=NULL WHERE id=?");
        $stmt->execute([$customerId]);
    }

    $log = $pdo->prepare("INSERT INTO customer_moderation_logs (customer_id, admin_id, action_type, reason, created_at) VALUES (?, ?, ?, ?, ?)");
    $log->execute([$customerId, $adminId ?: null, $actionType, $reason !== '' ? $reason : null, $now]);
    $pdo->commit();
    json_out(['customer_id' => $customerId, 'action_type' => $actionType, 'date' => $now], 200, 'Moderation updated');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(null, 500, 'Could not update moderation');
}
