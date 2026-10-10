<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_owner();

$shopId = get_int('shop_id');
$from = trim((string) ($_GET['from'] ?? ''));
$to = trim((string) ($_GET['to'] ?? ''));

$where = '1=1';
$params = [];
if ($shopId) {
    $where .= ' AND p.shop_id = ?';
    $params[] = $shopId;
}
if ($from !== '') {
    $where .= ' AND DATE(p.purchase_date) >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where .= ' AND DATE(p.purchase_date) <= ?';
    $params[] = $to;
}

$stmt = db()->prepare(
    "SELECT s.shop_name, COUNT(p.id) AS bill_count, COALESCE(SUM(CASE WHEN p.status = 'completed' THEN p.total_amount ELSE 0 END), 0) AS total_amount
     FROM shops s
     LEFT JOIN gold_purchases p ON p.shop_id = s.id AND {$where}
     GROUP BY s.id, s.shop_name
     ORDER BY s.shop_name"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

layout_header('Reports');
?>
<h1 class="page-title">Reports</h1>
<form method="get" class="card row">
    <label style="min-width:220px;">Shop <?= shop_select_html('shop_id', $shopId, false) ?></label>
    <label>From <input type="date" name="from" value="<?= e($from) ?>"></label>
    <label>To <input type="date" name="to" value="<?= e($to) ?>"></label>
    <button type="submit">Run Report</button>
</form>

<div class="table-scroll" style="margin-top:16px;">
    <table>
        <thead><tr><th>Shop</th><th>Bills</th><th>Total Amount</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?= e($row['shop_name']) ?></td>
                <td><?= (int) $row['bill_count'] ?></td>
                <td><?= e(money_inr($row['total_amount'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>
