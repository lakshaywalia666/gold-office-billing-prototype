<?php
declare(strict_types=1);

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

define('APP_NAME', 'CASH ON GOLD');
define('APP_VERSION', '1.0.0');
define('BASE_URL', '/gold-office');
define('BASE_PATH', rtrim(str_replace('\\', '/', dirname(__DIR__, 2)), '/'));
define('PRIVATE_PATH', BASE_PATH . '/private_gold');
define('UPLOAD_MAX_BYTES', 5 * 1024 * 1024);

date_default_timezone_set('Asia/Kolkata');

if (session_status() === PHP_SESSION_NONE) {
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('cash_on_gold_session');
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => $secure,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

$dbFile = PRIVATE_PATH . '/db.php';
define('DB_CONFIG_FILE', $dbFile);
if (!is_file($dbFile)) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<h1>Setup problem</h1>';
    echo '<p><strong>Database config file was not found.</strong></p>';
    echo '<p>Expected location: <code>' . htmlspecialchars($dbFile, ENT_QUOTES, 'UTF-8') . '</code></p>';
    echo '<p>Upload <code>private_gold</code> beside <code>public_html</code>, not inside <code>public_html/gold-office</code>.</p>';
    exit;
}

require_once $dbFile;
