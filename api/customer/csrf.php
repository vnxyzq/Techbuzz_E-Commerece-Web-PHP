<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_out(null, 405, 'Method not allowed');
}

json_out([
    'csrf_token' => ensure_csrf_token(),
]);
