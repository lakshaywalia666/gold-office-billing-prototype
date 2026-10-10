<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$id = get_int('id') ?: post_int('id');

$stmt = db()->prepare(
    'SELECT p.*, c.full_name, s.shop_name
     FROM gold_purchases p
     JOIN clients c ON c.id = p.client_id
     JOIN shops s ON s.id = p.shop_id
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$purchase = $stmt->fetch();
if (!$purchase) {
    http_response_code(404);
    exit('Receipt not found.');
}
require_shop_access((int) $purchase['shop_id']);
$shop = get_shop((int) $purchase['shop_id']) ?: [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    db()->prepare(
        "UPDATE gold_purchases
         SET item_type = ?, item_description = ?, item_weight = ?, purity = ?, gross_weight = ?, deduction_weight = ?, net_weight = ?, gold_rate = ?, gross_amount = ?, deduction_amount = ?, total_amount = ?, mode_of_payment = ?, payment_reference = ?, reason_for_selling = ?, relationship_to_item = ?, safety_notes = ?, declaration_text = ?, status = ?, updated_by = ?, updated_at = NOW()
         WHERE id = ? AND shop_id = ?"
    )->execute([
        post_string('item_type'),
        post_string('item_description'),
        post_string('item_weight'),
        post_string('purity'),
        post_string('gross_weight') !== '' ? (float) post_string('gross_weight') : null,
        post_string('deduction_weight') !== '' ? (float) post_string('deduction_weight') : null,
        post_string('net_weight') !== '' ? (float) post_string('net_weight') : null,
        post_string('gold_rate') !== '' ? (float) post_string('gold_rate') : null,
        post_string('gross_amount') !== '' ? (float) post_string('gross_amount') : null,
        post_string('deduction_amount') !== '' ? (float) post_string('deduction_amount') : null,
        (float) post_string('total_amount'),
        post_string('mode_of_payment'),
        post_string('payment_reference'),
        post_string('reason_for_selling'),
        post_string('relationship_to_item'),
        post_string('safety_notes'),
        post_string('declaration_text'),
        post_string('status') === 'cancelled' ? 'cancelled' : 'completed',
        (int) $user['id'],
        $id,
        (int) $purchase['shop_id'],
    ]);
    audit_log('edit_bill', 'Edited receipt ' . $purchase['receipt_no'], (int) $purchase['shop_id']);
    flash('Bill updated.');
    redirect('bills/receipt.php', ['id' => $id]);
}

layout_header('Edit Bill');
?>
<div class="spread">
    <h1 class="page-title">Edit Bill</h1>
    <div class="row">
        <a class="btn secondary" href="<?= e(url('bills/receipt.php', ['id' => $id])) ?>">Open Receipt</a>
        <a class="btn secondary" href="<?= e(url('bills/index.php')) ?>">Back to Bills</a>
    </div>
</div>
<section class="card stack">
    <p><strong>Receipt:</strong> <?= e($purchase['receipt_no']) ?></p>
    <p><strong>Customer:</strong> <?= e($purchase['full_name']) ?></p>
    <p><strong>Shop:</strong> <?= e($purchase['shop_name']) ?></p>
    <form method="post" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <div class="grid two">
            <label>Item Type <input name="item_type" value="<?= e($purchase['item_type']) ?>" required></label>
            <?php if (shop_option_enabled($shop, 'form_show_purity')): ?>
                <label>Purity <input name="purity" value="<?= e($purchase['purity'] ?? '') ?>"></label>
            <?php endif; ?>
            <label>Net Weight (g) <input type="number" step="0.001" min="0" name="net_weight" value="<?= e($purchase['net_weight'] ?? '') ?>"></label>
            <label>Net Amount Paid <input type="number" step="0.01" min="1" name="total_amount" value="<?= e($purchase['total_amount']) ?>" required></label>
            <label>Mode of Payment
                <select name="mode_of_payment">
                    <?php foreach (['Cash', 'Online', 'Bank', 'UPI', 'Other'] as $mode): ?>
                        <option value="<?= e($mode) ?>" <?= $purchase['mode_of_payment'] === $mode ? 'selected' : '' ?>><?= e($mode) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php if (shop_option_enabled($shop, 'form_show_payment_reference')): ?>
                <label>Payment Reference <input name="payment_reference" value="<?= e($purchase['payment_reference'] ?? '') ?>"></label>
            <?php endif; ?>
            <?php if (shop_option_enabled($shop, 'form_show_reason')): ?>
                <label>Reason for Selling <input name="reason_for_selling" value="<?= e($purchase['reason_for_selling'] ?? '') ?>"></label>
            <?php endif; ?>
            <?php if (shop_option_enabled($shop, 'form_show_relationship')): ?>
                <label>Gold Belongs To <input name="relationship_to_item" value="<?= e($purchase['relationship_to_item'] ?? '') ?>"></label>
            <?php endif; ?>
            <label>Status
                <select name="status">
                    <option value="completed" <?= $purchase['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $purchase['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </label>
        </div>
        <label>Item Description <textarea name="item_description"><?= e($purchase['item_description']) ?></textarea></label>
        <?php if (shop_option_enabled($shop, 'form_show_safety_notes')): ?>
            <label>Safety Notes <textarea name="safety_notes"><?= e($purchase['safety_notes'] ?? '') ?></textarea></label>
        <?php endif; ?>
        <label>Declaration <textarea name="declaration_text"><?= e($purchase['declaration_text']) ?></textarea></label>
        <div class="bottom-action-bar no-print">
            <a class="btn secondary" href="<?= e(url('bills/receipt.php', ['id' => $id])) ?>">Cancel Edit</a>
            <button class="primary" type="submit">Save Bill</button>
        </div>
    </form>
</section>
<?php layout_footer(); ?>
