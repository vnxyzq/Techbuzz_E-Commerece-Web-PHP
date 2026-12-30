<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

if (is_admin_logged_in()) {
    json_out([
        'loggedIn' => true,
        'role' => $_SESSION['admin_role'] ?? 'admin',
        'username' => $_SESSION['admin_username'] ?? 'admin',
    ]);
}
json_out([
    'loggedIn' => false,
    'role' => null,
    'username' => null,
]);
