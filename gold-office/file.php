<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

$user = require_login();
$relative = trim((string) ($_GET['f'] ?? ''), '/\\');

if ($relative === '' || contains_text($relative, '..') || !preg_match('/^[A-Za-z0-9_\-\/.]+$/', $relative)) {
    http_response_code(400);
    exit('Invalid file.');
}

$privateRoot = realpath(PRIVATE_PATH);
$target = realpath(PRIVATE_PATH . '/' . $relative);

if (!$privateRoot || !$target || !starts_with(str_replace('\\', '/', $target), str_replace('\\', '/', $privateRoot))) {
    http_response_code(404);
    exit('File not found.');
}

$allowed = false;

if ($user['role'] === 'owner_admin') {
    $allowed = starts_with($relative, 'uploads/') || starts_with($relative, 'backups/');
} else {
    $shopId = (int) $user['shop_id'];
    $checks = [
        ['SELECT shop_id FROM clients WHERE customer_photo_file = ? LIMIT 1', [$relative]],
        ['SELECT shop_id FROM client_documents WHERE file_path = ? LIMIT 1', [$relative]],
        ['SELECT shop_id FROM purchase_files WHERE file_path = ? LIMIT 1', [$relative]],
        ['SELECT shop_id FROM gold_purchases WHERE seller_signature_file = ? LIMIT 1', [$relative]],
        ['SELECT id AS shop_id FROM shops WHERE logo_file = ? OR signature_file = ? OR seal_file = ? LIMIT 1', [$relative, $relative, $relative]],
    ];
    foreach ($checks as [$sql, $params]) {
        $stmt = db()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if ($row && (int) $row['shop_id'] === $shopId) {
            $allowed = true;
            break;
        }
    }
}

if (!$allowed) {
    http_response_code(403);
    exit('Access denied.');
}

$mime = function_exists('mime_content_type') ? (mime_content_type($target) ?: 'application/octet-stream') : 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($target));
header('Content-Disposition: inline; filename="' . basename($target) . '"');
readfile($target);
exit;
