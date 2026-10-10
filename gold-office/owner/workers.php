<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_owner();

$selectedShop = get_int('shop_id');
$editing = null;
$editId = get_int('edit');
if ($editId) {
    $stmt = db()->prepare("SELECT * FROM users WHERE id = ? AND role = 'worker'");
    $stmt->execute([$editId]);
    $editing = $stmt->fetch();
    if (!$editing) {
        flash('Worker not found.', 'error');
        redirect('owner/workers.php');
    }
    $selectedShop = (int) $editing['shop_id'];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'create_worker') {
        $shopId = post_int('shop_id');
        $shop = get_shop($shopId);
        $name = post_string('name');
        $phone = post_string('phone');
        $email = post_string('email');
        $password = post_string('password') ?: 'Worker@' . random_int(1000, 9999);

        if (!$shop || $shop['status'] !== 'active') {
            flash('Select an active shop for this worker.', 'error');
        } elseif ($name === '' || $phone === '') {
            flash('Worker name and phone are required.', 'error');
        } else {
            $loginId = generate_worker_login($shopId, $name, $phone);
            $stmt = db()->prepare(
                "INSERT INTO users (shop_id, name, login_id, email, phone, password, role, status, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 'worker', 'active', NOW(), NOW())"
            );
            $stmt->execute([$shopId, $name, $loginId, $email ?: null, $phone, password_hash($password, PASSWORD_DEFAULT)]);
            audit_log('create_worker', 'Created worker ' . $loginId, $shopId);
            flash('Worker created. Login ID: ' . $loginId . ' | Password: ' . $password);
            redirect('owner/workers.php', ['shop_id' => $shopId]);
        }
    }

    if ($action === 'update_worker') {
        $workerId = post_int('worker_id');
        $shopId = post_int('shop_id');
        $name = post_string('name');
        $phone = post_string('phone');
        $email = post_string('email');
        $status = post_string('status') === 'blocked' ? 'blocked' : 'active';
        $shop = get_shop($shopId);

        if (!$shop) {
            flash('Select a valid shop.', 'error');
        } elseif ($name === '' || $phone === '') {
            flash('Worker name and phone are required.', 'error');
        } else {
            $stmt = db()->prepare("UPDATE users SET shop_id = ?, name = ?, phone = ?, email = ?, status = ?, updated_at = NOW() WHERE id = ? AND role = 'worker'");
            $stmt->execute([$shopId, $name, $phone, $email ?: null, $status, $workerId]);
            audit_log('update_worker', 'Updated worker #' . $workerId, $shopId);
            flash('Worker updated.');
            redirect('owner/workers.php', ['shop_id' => $shopId]);
        }
    }

    if ($action === 'reset_password') {
        $workerId = post_int('worker_id');
        $password = post_string('password') ?: 'Worker@' . random_int(1000, 9999);
        $stmt = db()->prepare("SELECT shop_id, login_id FROM users WHERE id = ? AND role = 'worker'");
        $stmt->execute([$workerId]);
        $worker = $stmt->fetch();
        if ($worker) {
            db()->prepare('UPDATE users SET password = ?, last_password_change = NOW(), updated_at = NOW() WHERE id = ?')
                ->execute([password_hash($password, PASSWORD_DEFAULT), $workerId]);
            audit_log('reset_worker_password', 'Reset password for ' . $worker['login_id'], (int) $worker['shop_id']);
            flash('Password reset. Login ID: ' . $worker['login_id'] . ' | New password: ' . $password);
            redirect('owner/workers.php', ['shop_id' => (int) $worker['shop_id']]);
        }
        flash('Worker not found.', 'error');
    }
}

$where = "u.role = 'worker'";
$params = [];
if ($selectedShop) {
    $where .= ' AND u.shop_id = ?';
    $params[] = $selectedShop;
}
$stmt = db()->prepare("SELECT u.*, s.shop_name FROM users u JOIN shops s ON s.id = u.shop_id WHERE {$where} ORDER BY s.shop_name, u.name");
$stmt->execute($params);
$workers = $stmt->fetchAll();

$form = $editing ?: [
    'id' => 0,
    'shop_id' => $selectedShop,
    'name' => '',
    'phone' => '',
    'email' => '',
    'status' => 'active',
];

layout_header('Manage Workers');
?>
<div class="spread">
    <h1 class="page-title">Manage Workers</h1>
    <?php if ($editing): ?><a class="btn" href="<?= e(url('owner/workers.php', ['shop_id' => $selectedShop])) ?>">New Worker</a><?php endif; ?>
</div>

<form method="get" class="card row">
    <label style="min-width:240px;">Filter shop <?= shop_select_html('shop_id', $selectedShop, false) ?></label>
    <button type="submit">Filter</button>
</form>

<section class="card" style="margin-top:16px;">
    <h2><?= $editing ? 'Edit Worker' : 'Create Worker' ?></h2>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $editing ? 'update_worker' : 'create_worker' ?>">
        <input type="hidden" name="worker_id" value="<?= (int) $form['id'] ?>">
        <div class="grid two">
            <label>Shop <?= shop_select_html('shop_id', (int) $form['shop_id'], true, 'required') ?></label>
            <label>Name <input name="name" value="<?= e($form['name']) ?>" required></label>
            <label>Phone <input name="phone" value="<?= e($form['phone']) ?>" required></label>
            <label>Email <input type="email" name="email" value="<?= e($form['email']) ?>"></label>
            <?php if (!$editing): ?>
                <label>Password <input name="password" placeholder="Leave blank to auto-generate"></label>
            <?php else: ?>
                <label>Status
                    <select name="status">
                        <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="blocked" <?= $form['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                    </select>
                </label>
            <?php endif; ?>
        </div>
        <button class="primary" type="submit"><?= $editing ? 'Save Worker' : 'Create Worker' ?></button>
    </form>
</section>

<section class="grid two" style="margin-top:16px;">
    <?php foreach ($workers as $worker): ?>
        <article class="card stack">
            <div class="spread">
                <h2><?= e($worker['name']) ?></h2>
                <span class="status <?= $worker['status'] === 'active' ? 'ok' : 'bad' ?>"><?= e($worker['status']) ?></span>
            </div>
            <p><strong>Shop:</strong> <?= e($worker['shop_name']) ?></p>
            <p><strong>Login ID:</strong> <?= e($worker['login_id']) ?></p>
            <p><strong>Phone:</strong> <?= e($worker['phone']) ?></p>
            <div class="row">
                <a class="btn" href="<?= e(url('owner/workers.php', ['edit' => (int) $worker['id']])) ?>">Edit</a>
                <form method="post" class="row">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="reset_password">
                    <input type="hidden" name="worker_id" value="<?= (int) $worker['id'] ?>">
                    <input name="password" placeholder="New password" style="width:170px;">
                    <button type="submit">Reset</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$workers): ?>
        <div class="card"><p class="muted">No workers found for this filter.</p></div>
    <?php endif; ?>
</section>
<?php layout_footer(); ?>
