<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$id = get_int('id');

$stmt = db()->prepare('SELECT * FROM clients WHERE id = ?');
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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    // Handle document deletion (owner only)
    if (is_owner($user) && post_string('action') === 'delete_document') {
        $docId = post_int('document_id');
        if ($docId > 0) {
            db()->prepare('DELETE FROM client_documents WHERE id = ? AND client_id = ? AND shop_id = ?')
                ->execute([$docId, $id, (int) $client['shop_id']]);
            audit_log('delete_customer_document', 'Deleted document #' . $docId . ' from customer #' . $id, (int) $client['shop_id']);
            flash('Document deleted.');
        }
        redirect('customers/edit.php', ['id' => $id]);
    }

    // Handle customer photo removal (owner only)
    if (is_owner($user) && post_string('action') === 'remove_photo') {
        db()->prepare('UPDATE clients SET customer_photo_file = NULL, updated_by = ?, updated_at = NOW() WHERE id = ? AND shop_id = ?')
            ->execute([(int) $user['id'], $id, (int) $client['shop_id']]);
        audit_log('remove_customer_photo', 'Removed photo from customer #' . $id, (int) $client['shop_id']);
        flash('Customer photo removed.');
        redirect('customers/edit.php', ['id' => $id]);
    }

    $photo = save_uploaded_file('customer_photo_file', 'clients', 'customer-photo', (int) $client['shop_id']);
    $params = [
        post_string('full_name'),
        post_string('gender'),
        clean_mobile(post_string('mobile')),
        post_string('address'),
        post_string('id_type_1'),
        post_string('id_number_1'),
        post_string('id_type_2'),
        post_string('id_number_2'),
        (int) $user['id'],
    ];
    $sql = 'UPDATE clients SET full_name = ?, gender = ?, mobile = ?, address = ?, id_type_1 = ?, id_number_1 = ?, id_type_2 = ?, id_number_2 = ?, updated_by = ?, updated_at = NOW()';
    if ($photo) {
        $sql .= ', customer_photo_file = ?';
        $params[] = $photo;
    }
    $sql .= ' WHERE id = ? AND shop_id = ?';
    $params[] = $id;
    $params[] = (int) $client['shop_id'];
    db()->prepare($sql)->execute($params);

    $documentUploads = [
        'id_proof_front_file' => ['ID Proof Front', 'id_number_1'],
        'id_proof_back_file' => ['ID Proof Back', 'id_number_1'],
        'extra_pdf_1_file' => ['Other Document 1', 'id_number_1'],
        'extra_pdf_2_file' => ['Other Document 2', 'id_number_1'],
    ];
    foreach ($documentUploads as $field => [$label, $numberKey]) {
        $file = save_uploaded_file($field, 'documents', $field, (int) $client['shop_id']);
        if ($file) {
            $documentType = post_string('id_type_1');
            $documentType = trim($documentType . ' ' . $label);
            db()->prepare(
                'INSERT INTO client_documents (shop_id, client_id, document_type, document_number, file_path, original_name, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([
                (int) $client['shop_id'],
                $id,
                $documentType,
                post_string($numberKey),
                $file,
                $_FILES[$field]['name'] ?? '',
                (int) $user['id'],
            ]);
        }
    }

    audit_log('update_customer', 'Updated customer #' . $id, (int) $client['shop_id']);
    flash('Customer updated.');
    redirect('customers/view.php', ['id' => $id]);
}

layout_header('Edit Customer');
?>
<div class="spread">
    <h1 class="page-title">Edit Customer</h1>
    <div class="row">
        <a class="btn" href="<?= e(url('customers/view.php', ['id' => $id])) ?>">View Profile</a>
        <a class="btn secondary" href="<?= e(url('customers/index.php')) ?>">Back</a>
    </div>
</div>

<?php if (is_owner($user)): ?>
<section class="grid two" style="margin-bottom:12px;">
    <?php if ($client['customer_photo_file']): ?>
        <article class="card stack">
            <h2>Customer Photo</h2>
            <a href="<?= e(file_url($client['customer_photo_file'])) ?>" target="_blank">
                <?php if (file_is_image_path($client['customer_photo_file'])): ?>
                    <img src="<?= e(file_url($client['customer_photo_file'])) ?>" alt="Customer Photo" style="max-width:100%; max-height:180px; border-radius:8px; object-fit:contain; background:#fff;">
                <?php else: ?>
                    <span class="btn secondary btn-small">Open Photo File</span>
                <?php endif; ?>
            </a>
            <form method="post" style="margin-top:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove_photo">
                <button class="danger btn-small" type="submit" onclick="return confirm('Remove customer photo?')">Remove Photo</button>
            </form>
        </article>
    <?php endif; ?>

    <?php if ($documents): ?>
        <article class="card stack">
            <h2>Existing Documents</h2>
            <?php foreach ($documents as $doc): ?>
                <div class="row" style="justify-content:space-between;">
                    <a class="btn secondary btn-small" href="<?= e(file_url($doc['file_path'])) ?>" target="_blank"><?= e($doc['document_type'] ?: 'Document') ?></a>
                    <form method="post" style="margin:0;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_document">
                        <input type="hidden" name="document_id" value="<?= (int) $doc['id'] ?>">
                        <button class="danger btn-small" type="submit" onclick="return confirm('Delete this document?')">Delete</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </article>
    <?php endif; ?>
</section>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card stack">
    <?= csrf_field() ?>
    <?php if (!is_owner($user)): ?>
        <input type="hidden" name="id_number_1" value="<?= e($client['id_number_1']) ?>">
        <input type="hidden" name="id_number_2" value="<?= e($client['id_number_2']) ?>">
    <?php endif; ?>
    <div class="grid two">
        <label>Customer name <input name="full_name" value="<?= e($client['full_name']) ?>" required></label>
        <label>Gender <input name="gender" value="<?= e($client['gender']) ?>"></label>
        <label>Mobile <input name="mobile" value="<?= e($client['mobile']) ?>" required></label>
        <label>ID Type <input name="id_type_1" value="<?= e($client['id_type_1']) ?>" placeholder="Aadhaar, PAN, Passport"></label>
        <?php if (is_owner($user)): ?>
            <label>ID Number 1 <input name="id_number_1" value="<?= e($client['id_number_1']) ?>" placeholder="ID number"></label>
        <?php endif; ?>
        <div class="file-capture-box">
            <label><span>ID Front Photo</span><span class="camera-badge">Camera</span></label>
            <input type="file" name="id_proof_front_file" accept="image/*" capture="environment">
        </div>
        <div class="file-capture-box">
            <label><span>ID Back Photo</span><span class="camera-badge">Camera</span></label>
            <input type="file" name="id_proof_back_file" accept="image/*" capture="environment">
        </div>
        <label>Other Document 1 (Photo or PDF) <input type="file" name="extra_pdf_1_file" accept="image/*,application/pdf,.pdf"></label>
        <label>Other Document 2 (Photo or PDF) <input type="file" name="extra_pdf_2_file" accept="image/*,application/pdf,.pdf"></label>
        <label>Second ID Type <input name="id_type_2" value="<?= e($client['id_type_2']) ?>" placeholder="Optional"></label>
        <?php if (is_owner($user)): ?>
            <label>ID Number 2 <input name="id_number_2" value="<?= e($client['id_number_2']) ?>" placeholder="Optional ID number"></label>
        <?php endif; ?>
        <div class="file-capture-box">
            <label><span>Customer Photo</span><span class="camera-badge">Camera</span></label>
            <input type="file" name="customer_photo_file" accept="image/*" capture="user">
        </div>
    </div>
    <label>Address <textarea name="address"><?= e($client['address']) ?></textarea></label>
    <div class="bottom-action-bar no-print">
        <a class="btn secondary" href="<?= e(url('customers/view.php', ['id' => $id])) ?>">Cancel</a>
        <button class="primary" type="submit">Save Customer</button>
    </div>
</form>
<?php layout_footer(); ?>
