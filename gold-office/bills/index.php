<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$q = trim((string) ($_GET['q'] ?? ''));
$shopFilter = is_owner($user) ? get_int('shop_id') : 0;

[$accessSql, $params] = bill_access_clause('p');
$where = [$accessSql];
if ($shopFilter) {
    $where[] = 'p.shop_id = ?';
    $params[] = $shopFilter;
}
if ($q !== '') {
    $where[] = '(p.receipt_no LIKE ? OR c.full_name LIKE ? OR c.mobile LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$stmt = db()->prepare(
    'SELECT p.*, c.full_name, c.mobile, s.shop_name
     FROM gold_purchases p
     JOIN clients c ON c.id = p.client_id
     JOIN shops s ON s.id = p.shop_id
     WHERE ' . implode(' AND ', $where) . '
     ORDER BY p.purchase_date DESC, p.id DESC
     LIMIT 250'
);
$stmt->execute($params);
$purchases = $stmt->fetchAll();

layout_header('Receipts');
?>
<div class="spread">
    <h1 class="page-title"><?= is_owner($user) ? 'All Bills' : 'Receipts' ?></h1>
    <a class="btn primary" href="<?= e(url('bills/create.php')) ?>">New Bill</a>
</div>

<form method="get" class="card row">
    <?php if (is_owner($user)): ?>
        <label style="min-width:220px;">Shop <?= shop_select_html('shop_id', $shopFilter, false) ?></label>
    <?php endif; ?>
    <label style="min-width:220px;">Search <input name="q" value="<?= e($q) ?>" placeholder="Receipt, name, mobile"></label>
    <button type="submit">Search</button>
</form>

<div class="table-scroll" style="margin-top:16px;">
    <table>
        <thead><tr><th>Receipt</th><th>Customer</th><th>Shop</th><th>Amount</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($purchases as $purchase): ?>
            <tr>
                <td data-label="Receipt"><?= e($purchase['receipt_no']) ?><br><span class="muted"><?= e($purchase['purchase_date']) ?></span></td>
                <td data-label="Customer"><?= e($purchase['full_name']) ?><br><span class="muted"><?= e($purchase['mobile']) ?></span></td>
                <td data-label="Shop"><?= e($purchase['shop_name']) ?></td>
                <td data-label="Amount"><?= e(money_inr($purchase['total_amount'])) ?></td>
                <td data-label="Status"><?= e($purchase['status']) ?></td>
                <td data-label="Actions">
                    <div class="row">
                        <a class="btn" href="<?= e(url('bills/receipt.php', ['id' => (int) $purchase['id']])) ?>">Receipt</a>
                        <a class="btn" href="<?= e(url('bills/edit.php', ['id' => (int) $purchase['id']])) ?>">Edit</a>
                        <a class="btn danger" href="<?= e(url('bills/delete.php', ['id' => (int) $purchase['id']])) ?>">Cancel</a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>
