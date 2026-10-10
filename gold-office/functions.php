<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = '', array $params = []): string
{
    $path = ltrim($path, '/');
    $base = rtrim(BASE_URL, '/') . ($path !== '' ? '/' . $path : '');
    if ($params) {
        $base .= '?' . http_build_query($params);
    }
    return $base;
}

function absolute_url(string $path = '', array $params = []): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $scheme . '://' . $host . url($path, $params);
}

function redirect(string $path, array $params = []): void
{
    header('Location: ' . url($path, $params));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid form token. Please go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function pull_flash(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return trim(is_string($value) ? $value : $default);
}

function get_int(string $key, int $default = 0): int
{
    return filter_input(INPUT_GET, $key, FILTER_VALIDATE_INT) ?: $default;
}

function post_int(string $key, int $default = 0): int
{
    return filter_input(INPUT_POST, $key, FILTER_VALIDATE_INT) ?: $default;
}

function money_inr($amount): string
{
    return 'Rs. ' . number_format((float) $amount, 2);
}

function weight_grams($value): string
{
    if ($value === null || $value === '') {
        return '-';
    }
    return rtrim(rtrim(number_format((float) $value, 3, '.', ''), '0'), '.') . ' g';
}

function slugify(string $value): string
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value) ?: '';
    $value = trim($value, '-');
    return $value !== '' ? $value : 'shop';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $letters = '';
    foreach ($parts as $part) {
        if ($part !== '') {
            $letters .= strtolower($part[0]);
        }
        if (strlen($letters) >= 2) {
            break;
        }
    }
    return $letters !== '' ? $letters : 'wk';
}

function audit_log(string $action, string $details = '', ?int $shopId = null): void
{
    try {
        $userId = $_SESSION['user_id'] ?? null;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $stmt = db()->prepare('INSERT INTO audit_logs (shop_id, user_id, action, details, ip_address, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$shopId, $userId, $action, $details, $ip]);
    } catch (Throwable $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}

function list_active_shops(): array
{
    return db()->query("SELECT * FROM shops WHERE status = 'active' ORDER BY shop_name")->fetchAll();
}

function list_all_shops(): array
{
    return db()->query('SELECT * FROM shops ORDER BY shop_name')->fetchAll();
}

function get_shop(int $shopId): ?array
{
    $stmt = db()->prepare('SELECT * FROM shops WHERE id = ?');
    $stmt->execute([$shopId]);
    $shop = $stmt->fetch();
    return $shop ?: null;
}

function shop_form_options(): array
{
    return [
        'form_show_purity' => 'Purity',
        'form_show_net_weight' => 'Net Weight',
        'form_show_payment_reference' => 'Payment Reference',
        'form_show_reason' => 'Reason for Selling',
        'form_show_relationship' => 'Gold Belongs To',
        'form_show_safety_notes' => 'Safety Notes',
        'form_show_gold_photo' => 'Gold Photo',
    ];
}

function shop_option_enabled(array $shop, string $key, bool $default = true): bool
{
    if (!array_key_exists($key, $shop)) {
        return $default;
    }
    return (string) $shop[$key] === '1';
}

function shop_select_html(string $name, int $selected = 0, bool $activeOnly = false, string $extra = ''): string
{
    $shops = $activeOnly ? list_active_shops() : list_all_shops();
    $html = '<select name="' . e($name) . '" ' . $extra . '>';
    $html .= '<option value="">Select shop</option>';
    foreach ($shops as $shop) {
        $isSelected = (int) $shop['id'] === $selected ? ' selected' : '';
        $label = $shop['shop_name'] . ($shop['status'] === 'blocked' ? ' (Blocked)' : '');
        $html .= '<option value="' . (int) $shop['id'] . '"' . $isSelected . '>' . e($label) . '</option>';
    }
    $html .= '</select>';
    return $html;
}

function generate_customer_code(int $shopId): string
{
    return 'C' . $shopId . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function generate_worker_login(int $shopId, string $name, string $phone): string
{
    $shop = get_shop($shopId);
    $shopSlug = slugify($shop['shop_name'] ?? 'shop');
    $last4 = substr(preg_replace('/\D+/', '', $phone), -4) ?: (string) random_int(1000, 9999);
    $base = $shopSlug . '-' . initials($name) . '-' . $last4;
    $candidate = $base;
    $counter = 2;

    while (true) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM users WHERE login_id = ?');
        $stmt->execute([$candidate]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $candidate;
        }
        $candidate = $base . '-' . $counter;
        $counter++;
    }
}

function save_uploaded_file(string $field, string $folder, string $prefix, int $shopId): ?string
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload failed for ' . $field);
    }
    if ((int) $file['size'] > UPLOAD_MAX_BYTES) {
        throw new RuntimeException('File is too large. Maximum size is 5 MB.');
    }

    $original = (string) ($file['name'] ?? 'upload');
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('Allowed uploads: JPG, PNG, WEBP, GIF, PDF.');
    }

    $safePrefix = slugify($prefix);
    $name = $safePrefix . '-' . $shopId . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $relative = 'uploads/' . trim($folder, '/') . '/' . $name;
    $target = PRIVATE_PATH . '/' . $relative;
    $dir = dirname($target);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
        throw new RuntimeException('Could not save upload.');
    }
    return $relative;
}

function file_is_image_path(?string $relative): bool
{
    if (!$relative) {
        return false;
    }
    return in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
}

function save_signature_data(string $dataUrl, int $shopId, int $purchaseId, string $prefix = 'seller-signature'): ?string
{
    if ($dataUrl === '' || !starts_with($dataUrl, 'data:image/png;base64,')) {
        return null;
    }

    $raw = substr($dataUrl, strlen('data:image/png;base64,'));
    $data = base64_decode($raw, true);
    if ($data === false || strlen($data) < 100) {
        return null;
    }

    $safePrefix = slugify($prefix);
    $relative = 'uploads/purchases/' . $safePrefix . '-' . $shopId . '-' . $purchaseId . '-' . bin2hex(random_bytes(4)) . '.png';
    $target = PRIVATE_PATH . '/' . $relative;
    $dir = dirname($target);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    file_put_contents($target, $data, LOCK_EX);
    return $relative;
}

function starts_with(string $value, string $prefix): bool
{
    if (function_exists('str_starts_with')) {
        return str_starts_with($value, $prefix);
    }
    return substr($value, 0, strlen($prefix)) === $prefix;
}

function contains_text(string $value, string $needle): bool
{
    if (function_exists('str_contains')) {
        return str_contains($value, $needle);
    }
    return $needle === '' || strpos($value, $needle) !== false;
}

function file_url(?string $relative): string
{
    return $relative ? url('file.php', ['f' => $relative]) : '';
}

function make_verification_code(): string
{
    do {
        $code = strtoupper(bin2hex(random_bytes(5)));
        $stmt = db()->prepare('SELECT COUNT(*) FROM gold_purchases WHERE verification_code = ?');
        $stmt->execute([$code]);
    } while ((int) $stmt->fetchColumn() > 0);

    return $code;
}

function clean_mobile(string $mobile): string
{
    return preg_replace('/\D+/', '', $mobile) ?: $mobile;
}

function export_database_sql(): string
{
    $db = db();
    $tables = ['shops', 'users', 'clients', 'client_documents', 'gold_purchases', 'purchase_files', 'audit_logs', 'app_settings'];
    $sql = "-- Cash On Gold database backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        if (function_exists('db_driver') && db_driver() === 'sqlite') {
            $create = $db->query("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = " . $db->quote($table))->fetch();
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n" . ($create['sql'] ?? '-- table not found') . ";\n\n";
        } else {
            $create = $db->query('SHOW CREATE TABLE `' . $table . '`')->fetch();
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n" . $create['Create Table'] . ";\n\n";
        }
        $rows = $db->query('SELECT * FROM `' . $table . '`')->fetchAll();
        foreach ($rows as $row) {
            $columns = array_map(function ($col) {
                return '`' . str_replace('`', '``', $col) . '`';
            }, array_keys($row));
            $values = array_map(function ($value) use ($db) {
                return $value === null ? 'NULL' : $db->quote((string) $value);
            }, array_values($row));
            $sql .= 'INSERT INTO `' . $table . '` (' . implode(', ', $columns) . ') VALUES (' . implode(', ', $values) . ");\n";
        }
        $sql .= "\n";
    }

    return $sql . "SET FOREIGN_KEY_CHECKS=1;\n";
}
