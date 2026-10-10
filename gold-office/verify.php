<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$code = trim((string) ($_GET['code'] ?? ''));
$stmt = db()->prepare(
    "SELECT p.*,
            s.shop_name, s.address AS shop_address, s.phone AS shop_phone, s.gst_number,
            c.customer_code, c.full_name, c.gender, c.mobile, c.address AS customer_address, c.id_type_1, c.id_number_1, c.id_type_2, c.id_number_2, c.customer_photo_file,
            u.name AS worker_name
     FROM gold_purchases p
     JOIN shops s ON s.id = p.shop_id
     JOIN clients c ON c.id = p.client_id
     LEFT JOIN users u ON u.id = p.created_by
     WHERE p.verification_code = ?
     LIMIT 1"
);
$stmt->execute([$code]);
$purchase = $stmt->fetch();

layout_header('Verify Receipt');
?>
<h1 class="page-title">Receipt Verification</h1>
<?php if (!$purchase): ?>
    <div class="card">
        <h2>Invalid verification code</h2>
        <p class="muted">No receipt was found for this verification link.</p>
    </div>
<?php else: ?>
    <?php
    $user = current_user();
    $fullAccess = $user && ($user['role'] === 'owner_admin' || ((int) $user['shop_id'] === (int) $purchase['shop_id']));
    $documents = [];
    if ($fullAccess) {
        $docStmt = db()->prepare('SELECT * FROM client_documents WHERE shop_id = ? AND client_id = ? ORDER BY id DESC');
        $docStmt->execute([(int) $purchase['shop_id'], (int) $purchase['client_id']]);
        $documents = $docStmt->fetchAll();
    }
    ?>
    <section class="card stack">
        <div class="spread">
            <h2><?= e($purchase['shop_name']) ?></h2>
            <span class="status <?= $purchase['status'] === 'completed' ? 'ok' : 'bad' ?>"><?= e($purchase['status']) ?></span>
        </div>
        <p><strong>Receipt No:</strong> <?= e($purchase['receipt_no']) ?></p>
        <p><strong>Date:</strong> <?= e($purchase['purchase_date']) ?></p>
        <p><strong>Verification Code:</strong> <?= e($purchase['verification_code']) ?></p>
        <?php if ($fullAccess): ?>
            <hr>
            <div class="grid two">
                <article class="box">
                    <h3>Customer Profile</h3>
                    <p><strong>Code:</strong> <?= e($purchase['customer_code']) ?></p>
                    <p><strong>Name:</strong> <?= e($purchase['full_name']) ?></p>
                    <p><strong>Mobile:</strong> <?= e($purchase['mobile']) ?></p>
                    <p><strong>Gender:</strong> <?= e($purchase['gender'] ?: '-') ?></p>
                    <p><strong>ID 1:</strong> <?= e($purchase['id_type_1'] ?: '-') ?></p>
                    <p><strong>ID 2:</strong> <?= e($purchase['id_type_2'] ?: '-') ?></p>
                    <p><strong>Address:</strong><br><?= nl2br(e($purchase['customer_address'] ?: '-')) ?></p>
                    <?php if ($purchase['customer_photo_file']): ?><a class="btn" target="_blank" href="<?= e(file_url($purchase['customer_photo_file'])) ?>">Customer Photo</a><?php endif; ?>
                </article>
                <article class="box">
                    <h3>Receipt Details</h3>
                    <p><strong>Amount:</strong> <?= e(money_inr($purchase['total_amount'])) ?></p>
                    <p><strong>Item:</strong> <?= e($purchase['item_type']) ?></p>
                    <p><strong>Purity:</strong> <?= e($purchase['purity'] ?: '-') ?></p>
                    <p><strong>Gross Weight:</strong> <?= e(weight_grams($purchase['gross_weight'] ?? null)) ?></p>
                    <p><strong>Less Weight:</strong> <?= e(weight_grams($purchase['deduction_weight'] ?? null)) ?></p>
                    <p><strong>Net Weight:</strong> <?= e(weight_grams($purchase['net_weight'] ?? ($purchase['item_weight'] ?? null))) ?></p>
                    <p><strong>Payment:</strong> <?= e(strtoupper((string) $purchase['mode_of_payment'])) ?> / <?= e($purchase['payment_reference'] ?: '-') ?></p>
                    <p><strong>Prepared By:</strong> <?= e($purchase['worker_name'] ?: 'Owner') ?></p>
                </article>
            </div>
            <div class="row">
                <a class="btn primary" href="<?= e(url('bills/receipt.php', ['id' => (int) $purchase['id']])) ?>">Open Full Receipt</a>
                <a class="btn" href="<?= e(url('bills/pdf.php', ['id' => (int) $purchase['id']])) ?>" target="_blank">Open Main PDF</a>
                <a class="btn" href="<?= e(url('customers/view.php', ['id' => (int) $purchase['client_id']])) ?>">Customer Profile</a>
                <a class="btn" href="<?= e(url('bills/edit.php', ['id' => (int) $purchase['id']])) ?>">Edit Bill</a>
            </div>
            <?php if ($documents): ?>
                <div class="box">
                    <h3>Customer Documents</h3>
                    <div class="row">
                        <?php foreach ($documents as $doc): ?>
                            <a class="btn secondary" target="_blank" href="<?= e(file_url($doc['file_path'])) ?>"><?= e($doc['document_type'] ?: 'Document') ?></a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        <?php elseif ($user && $user['role'] === 'worker'): ?>
            <p class="flash error">Full details are blocked because this receipt belongs to another shop.</p>
        <?php else: ?>
            <p><strong>Shop:</strong> <?= e($purchase['shop_name']) ?></p>
            <p><strong>Status:</strong> <?= e($purchase['status']) ?></p>
            <p class="muted">Login as owner or the same-shop worker to view full customer profile and receipt data.</p>
            <a class="btn" href="<?= e(url('index.php')) ?>">Login for full access</a>
        <?php endif; ?>
    </section>
<?php endif; ?>
<?php layout_footer(); ?>
