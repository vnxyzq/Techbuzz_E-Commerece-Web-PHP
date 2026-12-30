<?php
declare(strict_types=1);
require_once __DIR__ . '/../_bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_out(null, 405, 'Method not allowed');
}

if (empty($_FILES['image']) || !is_array($_FILES['image'])) {
    json_out(null, 422, 'Image file is required');
}

$file = $_FILES['image'];
if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_out(null, 400, 'Upload failed');
}

if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
    json_out(null, 422, 'Image must be 5MB or smaller');
}

$tmp = (string)$file['tmp_name'];
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($tmp);
$extMap = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
    'image/gif' => 'gif',
];
if (!isset($extMap[$mime])) {
    json_out(null, 422, 'Only JPG, PNG, WEBP, and GIF images are allowed');
}

$uploadDir = dirname(__DIR__, 2) . '/assets/uploads/products';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
    json_out(null, 500, 'Could not create upload directory');
}

$filename = 'prod_' . date('YmdHis') . '_' . bin2hex(random_bytes(5)) . '.' . $extMap[$mime];
$dest = $uploadDir . '/' . $filename;

if (!move_uploaded_file($tmp, $dest)) {
    json_out(null, 500, 'Failed to save uploaded image');
}

$relUrl = 'assets/uploads/products/' . $filename;
json_out([
    'image_url' => $relUrl,
    'filename' => $filename,
], 201, 'Image uploaded');
