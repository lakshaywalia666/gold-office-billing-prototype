<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$q = trim((string) ($_GET['q'] ?? ''));
$shopFilter = is_owner($user) ? get_int('shop_id') : 0;

[$accessSql, $params] = client_access_clause('c');
$where = [$accessSql];
if ($shopFilter) {
    $where[] = 'c.shop_id = ?';
    $params[] = $shopFilter;
}
if ($q !== '') {
    $where[] = '(c.full_name LIKE ? OR c.mobile LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$stmt = db()->prepare(
    'SELECT c.*, s.shop_name
     FROM clients c
     JOIN shops s ON s.id = c.shop_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY c.updated_at DESC, c.created_at DESC
     LIMIT 200'
);
$stmt->execute($params);
$clients = $stmt->fetchAll();

layout_header('Customers');
?>
<div class="spread">
    <h1 class="page-title">Customers</h1>
    <a class="btn primary" href="<?= e(url('bills/create.php')) ?>">Start New Bill</a>
</div>

<form method="get" class="card row">
    <?php if (is_owner($user)): ?>
        <label style="min-width:220px;">Shop <?= shop_select_html('shop_id', $shopFilter, false) ?></label>
    <?php endif; ?>
    <label style="min-width:220px;">Search <input name="q" value="<?= e($q) ?>" placeholder="Name or mobile"></label>
    <button type="submit">Search</button>
</form>

<section class="grid two" style="margin-top:16px;">
    <?php foreach ($clients as $client): ?>
        <article class="card stack">
            <div class="spread">
                <h2><?= e($client['full_name']) ?></h2>
                <span class="status"><?= e($client['customer_code']) ?></span>
            </div>
            <p><strong>Mobile:</strong> <?= e($client['mobile']) ?></p>
            <?php if (is_owner($user)): ?><p><strong>Shop:</strong> <?= e($client['shop_name']) ?></p><?php endif; ?>
            <p class="muted"><?= nl2br(e($client['address'])) ?></p>
            <div class="row">
                <a class="btn" href="<?= e(url('customers/view.php', ['id' => (int) $client['id']])) ?>">View</a>
                <a class="btn" href="<?= e(url('customers/edit.php', ['id' => (int) $client['id']])) ?>">Edit</a>
                <a class="btn danger" href="<?= e(url('customers/delete.php', ['id' => (int) $client['id']])) ?>">Delete</a>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$clients): ?>
        <div class="card"><p class="muted">No customers found.</p></div>
    <?php endif; ?>
</section>
<?php layout_footer(); ?>
