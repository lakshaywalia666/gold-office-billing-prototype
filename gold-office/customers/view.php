<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_login();
$id = get_int('id');

$stmt = db()->prepare(
    'SELECT c.*, s.shop_name, cu.name AS created_by_name, uu.name AS updated_by_name
     FROM clients c
     JOIN shops s ON s.id = c.shop_id
     LEFT JOIN users cu ON cu.id = c.created_by
     LEFT JOIN users uu ON uu.id = c.updated_by
     WHERE c.id = ?'
);
$stmt->execute([$id]);
$client = $stmt->fetch();
if (!$client) {
    http_response_code(404);
    exit('Customer not found.');
}
require_shop_access((int) $client['shop_id']);

$docs = db()->prepare('SELECT * FROM client_documents WHERE client_id = ? AND shop_id = ? ORDER BY created_at DESC');
$docs->execute([$id, (int) $client['shop_id']]);
$documents = $docs->fetchAll();

$bills = db()->prepare('SELECT * FROM gold_purchases WHERE client_id = ? AND shop_id = ? ORDER BY purchase_date DESC');
$bills->execute([$id, (int) $client['shop_id']]);
$purchases = $bills->fetchAll();

layout_header('Customer Details');
?>
<div class="spread">
    <h1 class="page-title"><?= e($client['full_name']) ?></h1>
    <div class="row">
        <a class="btn" href="<?= e(url('customers/edit.php', ['id' => $id])) ?>">Edit</a>
        <a class="btn" href="<?= e(url('customers/index.php')) ?>">Back</a>
    </div>
</div>

<section class="grid two">
    <article class="card stack">
        <h2>Customer Details</h2>
        <p><strong>Shop:</strong> <?= e($client['shop_name']) ?></p>
        <p><strong>Customer Code:</strong> <?= e($client['customer_code']) ?></p>
        <p><strong>Mobile:</strong> <?= e($client['mobile']) ?></p>
        <p><strong>Gender:</strong> <?= e($client['gender']) ?></p>
        <p><strong>Address:</strong><br><?= nl2br(e($client['address'])) ?></p>
        <p><strong>ID 1:</strong> <?= e($client['id_type_1'] ?: '-') ?></p>
        <p><strong>ID 2:</strong> <?= e($client['id_type_2'] ?: '-') ?></p>
        <?php if ($client['customer_photo_file']): ?>
            <a class="btn" href="<?= e(file_url($client['customer_photo_file'])) ?>" target="_blank">Customer Photo</a>
        <?php endif; ?>
    </article>
    <article class="card stack">
        <h2>Documents</h2>
        <?php foreach ($documents as $doc): ?>
            <a class="btn" href="<?= e(file_url($doc['file_path'])) ?>" target="_blank"><?= e($doc['document_type'] ?: 'Document') ?></a>
        <?php endforeach; ?>
        <?php if (!$documents): ?><p class="muted">No documents uploaded.</p><?php endif; ?>
    </article>
</section>

<section class="card" style="margin-top:16px;">
    <h2>Receipts</h2>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Receipt</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($purchases as $purchase): ?>
                <tr>
                    <td data-label="Receipt"><?= e($purchase['receipt_no']) ?></td>
                    <td data-label="Date"><?= e($purchase['purchase_date']) ?></td>
                    <td data-label="Amount"><?= e(money_inr($purchase['total_amount'])) ?></td>
                    <td data-label="Status"><?= e($purchase['status']) ?></td>
                    <td data-label="Actions"><a class="btn" href="<?= e(url('bills/receipt.php', ['id' => (int) $purchase['id']])) ?>">Receipt</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php layout_footer(); ?>
