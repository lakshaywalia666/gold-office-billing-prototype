<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$user = require_login();

if (isset($_GET['password'])) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        verify_csrf();
        $current = post_string('current_password');
        $new = post_string('new_password');
        $confirm = post_string('confirm_password');
        if (!password_verify($current, (string) $user['password'])) {
            flash('Current password is incorrect.', 'error');
        } elseif (strlen($new) < 8) {
            flash('New password must be at least 8 characters.', 'error');
        } elseif ($new !== $confirm) {
            flash('New passwords do not match.', 'error');
        } else {
            db()->prepare('UPDATE users SET password = ?, last_password_change = NOW(), updated_at = NOW() WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $user['id']]);
            audit_log('change_password', 'User changed password', $user['shop_id'] ? (int) $user['shop_id'] : null);
            flash('Password changed.');
            redirect($user['role'] === 'owner_admin' ? 'dashboard.php' : 'bills/create.php');
        }
    }
    layout_header('Change Password');
    ?>
    <h1 class="page-title">Change Password</h1>
    <form method="post" class="card stack">
        <?= csrf_field() ?>
        <label>Current password <input type="password" name="current_password" required></label>
        <label>New password <input type="password" name="new_password" required minlength="8"></label>
        <label>Confirm new password <input type="password" name="confirm_password" required minlength="8"></label>
        <button class="primary" type="submit">Update Password</button>
    </form>
    <?php
    layout_footer();
    exit;
}

if ($user['role'] === 'worker') {
    redirect('bills/create.php');
}

try {
    $stats = [
        'shops' => (int) db()->query('SELECT COUNT(*) FROM shops')->fetchColumn(),
        'workers' => (int) db()->query("SELECT COUNT(*) FROM users WHERE role = 'worker'")->fetchColumn(),
        'bills' => (int) db()->query('SELECT COUNT(*) FROM gold_purchases')->fetchColumn(),
        'amount' => (float) db()->query("SELECT COALESCE(SUM(total_amount), 0) FROM gold_purchases WHERE status = 'completed'")->fetchColumn(),
    ];
    $shop_stats = db()->query("
        SELECT s.shop_name, 
               COALESCE(SUM(CASE WHEN p.status = 'completed' THEN p.total_amount ELSE 0 END), 0) AS total_amount
        FROM shops s
        LEFT JOIN gold_purchases p ON p.shop_id = s.id
        GROUP BY s.id, s.shop_name
        ORDER BY s.shop_name
    ")->fetchAll();
} catch (Throwable $e) {
    error_log('Dashboard failed: ' . $e->getMessage());
    layout_header('Setup Error');
    ?>
    <h1 class="page-title">Setup Error</h1>
    <section class="card stack">
        <p>The database is connected enough to log in, but required tables could not be read.</p>
        <p class="muted">Confirm that the database tables are installed and the private database file has the correct credentials.</p>
    </section>
    <?php
    layout_footer();
    exit;
}

layout_header('Owner Dashboard');
?>
<div class="spread">
    <h1 class="page-title">Owner Dashboard</h1>
    <div class="row">
        <a class="btn secondary" href="<?= e(url('dashboard.php', ['password' => 1])) ?>">Change Password</a>
        <a class="btn primary" href="<?= e(url('owner/shops.php')) ?>">Create Shop</a>
    </div>
</div>

<section class="grid four">
    <div class="card"><h3>Shops</h3><strong><?= $stats['shops'] ?></strong></div>
    <div class="card"><h3>Workers</h3><strong><?= $stats['workers'] ?></strong></div>
    <div class="card"><h3>Bills</h3><strong><?= $stats['bills'] ?></strong></div>
    <div class="card"><h3>Total Purchases</h3><strong><?= e(money_inr($stats['amount'])) ?></strong></div>
</section>

<?php if (!empty($shop_stats)): ?>
<h2 style="margin-top:24px; margin-bottom:12px; margin-left:8px;">Shop-wise Sales</h2>
<section class="grid four">
    <?php foreach ($shop_stats as $shop): ?>
        <div class="card">
            <h3><?= e($shop['shop_name']) ?></h3>
            <strong><?= e(money_inr($shop['total_amount'])) ?></strong>
        </div>
    <?php endforeach; ?>
</section>
<?php endif; ?>

<section class="grid two" style="margin-top:16px;">
    <a class="card" href="<?= e(url('owner/shops.php')) ?>"><h2>Manage Shops</h2><p class="muted">Create shops, upload logos and signatures, set receipt prefixes and GSTIN.</p></a>
    <a class="card" href="<?= e(url('owner/workers.php')) ?>"><h2>Create Worker</h2><p class="muted">Generate shop-specific login IDs and worker passwords.</p></a>
    <a class="card" href="<?= e(url('bills/index.php')) ?>"><h2>All Bills</h2><p class="muted">View receipts across every shop with shop filters.</p></a>
    <a class="card" href="<?= e(url('owner/reports.php')) ?>"><h2>Reports</h2><p class="muted">Review shop totals and purchase activity.</p></a>
    <a class="card" href="<?= e(url('owner/backup.php')) ?>"><h2>Backup</h2><p class="muted">Create a database backup file inside private storage.</p></a>
    <a class="card" href="<?= e(url('dashboard.php', ['password' => 1])) ?>"><h2>Change Password</h2><p class="muted">Update the owner login password securely.</p></a>
    <a class="card" href="<?= e(url('logout.php')) ?>"><h2>Logout</h2><p class="muted">End this owner session.</p></a>
</section>
<?php layout_footer(); ?>
