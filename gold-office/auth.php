<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

function current_user(bool $fresh = false): ?array
{
    static $user = null;

    if (!$fresh && $user !== null) {
        return $user;
    }

    if (empty($_SESSION['user_id'])) {
        return null;
    }

    try {
        $stmt = db()->prepare(
            "SELECT u.*, s.shop_name, s.status AS shop_status
             FROM users u
             LEFT JOIN shops s ON s.id = u.shop_id
             WHERE u.id = ?"
        );
        $stmt->execute([(int) $_SESSION['user_id']]);
        $row = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('Current user lookup failed: ' . $e->getMessage());
        return null;
    }

    if (!$row || $row['status'] !== 'active' || ($row['role'] === 'worker' && $row['shop_status'] !== 'active')) {
        logout_user();
        return null;
    }

    $user = $row;
    return $user;
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['theme_mode'] = $_SESSION['theme_mode'] ?? 'light';
}

function logout_user(): void
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function is_owner(?array $user = null): bool
{
    $user = $user ?: current_user();
    return $user && $user['role'] === 'owner_admin';
}

function is_worker(?array $user = null): bool
{
    $user = $user ?: current_user();
    return $user && $user['role'] === 'worker';
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        redirect('index.php');
    }
    return $user;
}

function require_owner(): array
{
    $user = require_login();
    if ($user['role'] !== 'owner_admin') {
        http_response_code(403);
        exit('Owner access only.');
    }
    return $user;
}

function current_shop_id(): ?int
{
    $user = current_user();
    return $user && $user['role'] === 'worker' ? (int) $user['shop_id'] : null;
}

function can_access_shop(int $shopId): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    if ($user['role'] === 'owner_admin') {
        return true;
    }
    return (int) $user['shop_id'] === $shopId;
}

function require_shop_access(int $shopId): void
{
    if (!can_access_shop($shopId)) {
        http_response_code(403);
        exit('Access denied.');
    }
}

function resolve_target_shop_from_request(bool $requireOwnerSelection = true): int
{
    $user = require_login();
    if ($user['role'] === 'worker') {
        return (int) $user['shop_id'];
    }

    $shopId = post_int('shop_id') ?: get_int('shop_id');
    if ($shopId <= 0 && $requireOwnerSelection) {
        flash('Please select a target shop first.', 'error');
        redirect('bills/create.php');
    }
    if ($shopId > 0) {
        $shop = get_shop($shopId);
        if (!$shop || $shop['status'] !== 'active') {
            flash('Selected shop is not active.', 'error');
            redirect('bills/create.php');
        }
        return $shopId;
    }
    return 0;
}

function bill_access_clause(string $alias = 'p'): array
{
    $user = require_login();
    if ($user['role'] === 'owner_admin') {
        return ['1=1', []];
    }
    return [$alias . '.shop_id = ?', [(int) $user['shop_id']]];
}

function client_access_clause(string $alias = 'c'): array
{
    $user = require_login();
    if ($user['role'] === 'owner_admin') {
        return ['1=1', []];
    }
    return [$alias . '.shop_id = ?', [(int) $user['shop_id']]];
}
