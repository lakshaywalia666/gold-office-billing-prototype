<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_owner();

$shopId = get_int('shop_id');
$where = '1=1';
$params = [];
if ($shopId) {
    $where .= ' AND a.shop_id = ?';
    $params[] = $shopId;
}
$stmt = db()->prepare(
    "SELECT a.*, u.name AS user_name, s.shop_name
     FROM audit_logs a
     LEFT JOIN users u ON u.id = a.user_id
     LEFT JOIN shops s ON s.id = a.shop_id
     WHERE {$where}
     ORDER BY a.created_at DESC
     LIMIT 200"
);
$stmt->execute($params);
$logs = $stmt->fetchAll();

layout_header('Audit Logs');
?>
<h1 class="page-title">Audit Logs</h1>
<form method="get" class="card row">
    <label style="min-width:240px;">Shop <?= shop_select_html('shop_id', $shopId, false) ?></label>
    <button type="submit">Filter</button>
</form>

<div class="table-scroll" style="margin-top:16px;">
    <table>
        <thead><tr><th>Time</th><th>Shop</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
        <tbody>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td><?= e($log['created_at']) ?></td>
                <td><?= e($log['shop_name'] ?: 'App') ?></td>
                <td><?= e($log['user_name'] ?: 'System') ?></td>
                <td><?= e($log['action']) ?></td>
                <td><?= e($log['details']) ?></td>
                <td><?= e($log['ip_address']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php layout_footer(); ?>
