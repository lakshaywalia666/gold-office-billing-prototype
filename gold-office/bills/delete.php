<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$id = get_int('id') ?: post_int('id');

$stmt = db()->prepare('SELECT * FROM gold_purchases WHERE id = ?');
$stmt->execute([$id]);
$purchase = $stmt->fetch();
if (!$purchase) {
    http_response_code(404);
    exit('Receipt not found.');
}
require_shop_access((int) $purchase['shop_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $reason = post_string('cancel_reason') ?: 'Cancelled by user';
    db()->prepare(
        "UPDATE gold_purchases SET status = 'cancelled', cancelled_by = ?, cancel_reason = ?, updated_by = ?, updated_at = NOW() WHERE id = ? AND shop_id = ?"
    )->execute([(int) $user['id'], $reason, (int) $user['id'], $id, (int) $purchase['shop_id']]);
    audit_log('cancel_bill', 'Cancelled receipt ' . $purchase['receipt_no'] . ': ' . $reason, (int) $purchase['shop_id']);
    flash('Receipt cancelled.');
    redirect('bills/index.php');
}

layout_header('Cancel Receipt');
?>
<h1 class="page-title">Cancel Receipt</h1>
<section class="card stack">
    <p>Cancel receipt <strong><?= e($purchase['receipt_no']) ?></strong>?</p>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <label>Reason <textarea name="cancel_reason" required></textarea></label>
        <div class="row">
            <button class="danger" type="submit">Cancel Receipt</button>
            <a class="btn" href="<?= e(url('bills/receipt.php', ['id' => $id])) ?>">Back</a>
        </div>
    </form>
</section>
<?php layout_footer(); ?>
