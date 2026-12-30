<?php
declare(strict_types=1);

require_once __DIR__ . '/../_bootstrap.php';
$appConfig = require __DIR__ . '/../../includes/config.php';

json_out([
    'google_maps_api_key' => (string)($appConfig['google_maps_api_key'] ?? ''),
]);