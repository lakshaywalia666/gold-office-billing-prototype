<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_owner();

$editing = null;
$editId = get_int('edit');
if ($editId) {
    $editing = get_shop($editId);
    if (!$editing) {
        flash('Shop not found.', 'error');
        redirect('owner/shops.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = post_string('action');

    if ($action === 'save_shop') {
        $shopId = post_int('shop_id');
        $name = post_string('shop_name');
        $address = post_string('address');
        $phone = post_string('phone');
        $gst = post_string('gst_number');
        $prefix = post_string('receipt_prefix', 'COG-');
        $next = max(1, post_int('next_receipt_number', 1));
        $terms = post_string('terms_text');
        $theme = post_string('theme_mode') === 'dark' ? 'dark' : 'light';
        $status = post_string('status') === 'blocked' ? 'blocked' : 'active';
        $formOptions = [];
        foreach (shop_form_options() as $key => $label) {
            $formOptions[$key] = isset($_POST[$key]) ? 1 : 0;
        }

        if ($name === '') {
            flash('Shop name is required.', 'error');
            redirect('owner/shops.php', $shopId ? ['edit' => $shopId] : []);
        }

        if ($shopId) {
            $sets = ['shop_name = ?', 'address = ?', 'phone = ?', 'gst_number = ?', 'receipt_prefix = ?', 'next_receipt_number = ?', 'terms_text = ?', 'theme_mode = ?', 'status = ?'];
            $params = [$name, $address, $phone, $gst, $prefix, $next, $terms, $theme, $status];
            foreach ($formOptions as $key => $value) {
                $sets[] = $key . ' = ?';
                $params[] = $value;
            }
            $params[] = $shopId;
            $stmt = db()->prepare('UPDATE shops SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE id = ?');
            $stmt->execute($params);
        } else {
            $columns = ['shop_name', 'address', 'phone', 'gst_number', 'receipt_prefix', 'next_receipt_number', 'terms_text', 'theme_mode', 'status'];
            $params = [$name, $address, $phone, $gst, $prefix, $next, $terms, $theme, $status];
            foreach ($formOptions as $key => $value) {
                $columns[] = $key;
                $params[] = $value;
            }
            $placeholders = array_fill(0, count($columns), '?');
            $stmt = db()->prepare(
                'INSERT INTO shops (' . implode(', ', $columns) . ', created_at, updated_at) VALUES (' . implode(', ', $placeholders) . ', NOW(), NOW())'
            );
            $stmt->execute($params);
            $shopId = (int) db()->lastInsertId();
        }

        $updates = [];
        $params = [];
        foreach (['logo_file' => 'logo', 'signature_file' => 'signature', 'seal_file' => 'seal'] as $field => $prefixName) {
            $file = save_uploaded_file($field, 'settings', $prefixName, $shopId);
            if ($file) {
                $updates[] = $field . ' = ?';
                $params[] = $file;
            }
        }
        if ($updates) {
            $params[] = $shopId;
            db()->prepare('UPDATE shops SET ' . implode(', ', $updates) . ', updated_at = NOW() WHERE id = ?')->execute($params);
        }

        audit_log($shopId ? 'save_shop' : 'create_shop', 'Saved shop ' . $name, $shopId);
        flash('Shop saved.');
        redirect('owner/shops.php');
    }

    if ($action === 'delete_shop') {
        $shopId = post_int('shop_id');
        $stmt = db()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM users WHERE shop_id = ?) +
                (SELECT COUNT(*) FROM clients WHERE shop_id = ?) +
                (SELECT COUNT(*) FROM gold_purchases WHERE shop_id = ?) AS total_links'
        );
        $stmt->execute([$shopId, $shopId, $shopId]);
        if ((int) $stmt->fetchColumn() > 0) {
            flash('This shop already has workers, customers, or bills. Block it instead of deleting.', 'error');
        } else {
            db()->prepare('DELETE FROM shops WHERE id = ?')->execute([$shopId]);
            audit_log('delete_shop', 'Deleted empty shop', $shopId);
            flash('Shop deleted.');
        }
        redirect('owner/shops.php');
    }
}

$shops = list_all_shops();
$form = $editing ?: [
    'id' => 0,
    'shop_name' => '',
    'address' => '',
    'phone' => '',
    'gst_number' => '',
    'receipt_prefix' => 'COG-',
    'next_receipt_number' => 1,
    'logo_file' => '',
    'signature_file' => '',
    'seal_file' => '',
    'terms_text' => 'I confirm that I am the lawful owner of the item sold and the details provided are true.',
    'theme_mode' => 'light',
    'status' => 'active',
];
foreach (shop_form_options() as $key => $label) {
    if (!array_key_exists($key, $form)) {
        $form[$key] = 1;
    }
}

layout_header('Manage Shops');
?>
<div class="spread">
    <h1 class="page-title">Manage Shops</h1>
    <?php if ($editing): ?><a class="btn" href="<?= e(url('owner/shops.php')) ?>">New Shop</a><?php endif; ?>
</div>

<section class="card">
    <h2><?= $editing ? 'Edit Shop' : 'Add Shop' ?></h2>
    <form method="post" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_shop">
        <input type="hidden" name="shop_id" value="<?= (int) $form['id'] ?>">
        <div class="grid two">
            <label>Shop name <input name="shop_name" value="<?= e($form['shop_name']) ?>" required></label>
            <label>Phone <input name="phone" value="<?= e($form['phone']) ?>"></label>
            <label>GSTIN <input name="gst_number" value="<?= e($form['gst_number']) ?>"></label>
            <label>Receipt prefix <input name="receipt_prefix" value="<?= e($form['receipt_prefix']) ?>"></label>
            <label>Next receipt number <input type="number" min="1" name="next_receipt_number" value="<?= (int) $form['next_receipt_number'] ?>"></label>
            <label>Theme
                <select name="theme_mode">
                    <option value="light" <?= $form['theme_mode'] === 'light' ? 'selected' : '' ?>>Light</option>
                    <option value="dark" <?= $form['theme_mode'] === 'dark' ? 'selected' : '' ?>>Dark</option>
                </select>
            </label>
            <label>Status
                <select name="status">
                    <option value="active" <?= $form['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                    <option value="blocked" <?= $form['status'] === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                </select>
            </label>
        </div>
        <label>Address <textarea name="address"><?= e($form['address']) ?></textarea></label>
        <label>Terms and conditions <textarea name="terms_text"><?= e($form['terms_text']) ?></textarea></label>
        <div class="box">
            <h3>Bill Form Options</h3>
            <p class="muted">Select which fields this shop will use while creating bills and on receipts.</p>
            <div class="grid three">
                <?php foreach (shop_form_options() as $key => $label): ?>
                    <label>
                        <span class="check-row"><input type="checkbox" name="<?= e($key) ?>" value="1" <?= shop_option_enabled($form, $key) ? 'checked' : '' ?>> <span><?= e($label) ?></span></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="box">
            <h3>Saved Receipt Assets</h3>
            <p class="muted">Upload once for this shop. These stay saved for future receipts until you replace them.</p>
            <div class="asset-grid">
                <?php foreach ([
                    'logo_file' => ['Logo', 'logo_file'],
                    'signature_file' => ['Authorized Signature', 'signature_file'],
                    'seal_file' => ['Stamp / Seal', 'seal_file'],
                ] as $field => [$label, $inputName]): ?>
                    <div class="asset-tile">
                        <strong><?= e($label) ?></strong>
                        <div class="asset-thumb">
                            <?php if (!empty($form[$field])): ?>
                                <a href="<?= e(file_url($form[$field])) ?>" target="_blank"><img src="<?= e(file_url($form[$field])) ?>" alt="<?= e($label) ?>"></a>
                            <?php else: ?>
                                Not uploaded yet
                            <?php endif; ?>
                        </div>
                        <label>Replace <?= e($label) ?><input type="file" name="<?= e($inputName) ?>" accept="image/*"></label>
                        <div class="asset-note"><?= !empty($form[$field]) ? 'Saved for future receipts.' : 'Add now or leave empty.' ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="primary" type="submit">Save Shop</button>
    </form>
</section>

<section style="margin-top:16px;" class="grid two">
    <?php foreach ($shops as $shop): ?>
        <article class="card stack">
            <div class="spread">
                <h2><?= e($shop['shop_name']) ?></h2>
                <span class="status <?= $shop['status'] === 'active' ? 'ok' : 'bad' ?>"><?= e($shop['status']) ?></span>
            </div>
            <p class="muted"><?= nl2br(e($shop['address'])) ?></p>
            <p><strong>GSTIN:</strong> <?= e($shop['gst_number'] ?: 'Not set') ?></p>
            <p><strong>Receipt:</strong> <?= e($shop['receipt_prefix']) ?><?= str_pad((string) $shop['next_receipt_number'], 5, '0', STR_PAD_LEFT) ?></p>
            <div class="row">
                <a class="btn" href="<?= e(url('owner/shops.php', ['edit' => (int) $shop['id']])) ?>">Edit</a>
                <a class="btn" href="<?= e(url('owner/workers.php', ['shop_id' => (int) $shop['id']])) ?>">Workers</a>
                <form method="post" onsubmit="return confirm('Delete this empty shop?');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete_shop">
                    <input type="hidden" name="shop_id" value="<?= (int) $shop['id'] ?>">
                    <button class="danger" type="submit">Delete</button>
                </form>
            </div>
        </article>
    <?php endforeach; ?>
    <?php if (!$shops): ?>
        <div class="card"><p class="muted">No shops yet. Create the first shop above.</p></div>
    <?php endif; ?>
</section>
<?php layout_footer(); ?>
