<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';

unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
json_out(['loggedIn' => false], 200, 'Logged out');
