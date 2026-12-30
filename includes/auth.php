<?php
declare(strict_types=1);

function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']);
}

function require_admin(): void {
    if (!is_admin_logged_in()) {
        json_out(['loggedIn' => false], 401, 'Unauthorized');
    }
}

function current_customer_id(): ?int {
    return !empty($_SESSION['customer_id']) ? (int)$_SESSION['customer_id'] : null;
}

function require_customer(): int {
    $cid = current_customer_id();
    if (!$cid) {
        json_out(['loggedIn' => false], 401, 'Customer login required');
    }
    return $cid;
}

function ensure_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function require_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        return;
    }
    $headerToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $body = read_json_body();
    $bodyToken = (string)($body['csrf_token'] ?? '');
    $token = $headerToken !== '' ? $headerToken : $bodyToken;
    $expected = $_SESSION['csrf_token'] ?? '';
    if ($expected === '' || $token === '' || !hash_equals($expected, $token)) {
        json_out(null, 403, 'Invalid CSRF token');
    }
}
