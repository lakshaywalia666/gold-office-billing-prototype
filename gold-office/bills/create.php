<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

$user = require_login();
$isOwner = is_owner($user);
$selectedShop = $isOwner ? get_int('shop_id') : (int) $user['shop_id'];
$formShop = $selectedShop ? get_shop($selectedShop) : [];
if (!$formShop && !$isOwner) {
    $formShop = get_shop((int) $user['shop_id']) ?: [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $shopId = resolve_target_shop_from_request(true);
    $mobile = clean_mobile(post_string('mobile'));
    $fullName = post_string('full_name');
    $itemType = post_string('item_type');
    $amount = (float) post_string('total_amount');
    $signatureData = post_string('signature_data');
    $purity = post_string('purity');
    $grossWeight = post_string('gross_weight') !== '' ? (float) post_string('gross_weight') : null;
    $deductionWeight = post_string('deduction_weight') !== '' ? (float) post_string('deduction_weight') : null;
    $netWeight = post_string('net_weight') !== '' ? (float) post_string('net_weight') : null;
    $goldRate = post_string('gold_rate') !== '' ? (float) post_string('gold_rate') : null;
    $grossAmount = post_string('gross_amount') !== '' ? (float) post_string('gross_amount') : null;
    $deductionAmount = post_string('deduction_amount') !== '' ? (float) post_string('deduction_amount') : null;
    $paymentReference = post_string('payment_reference');
    $reasonForSelling = post_string('reason_for_selling');
    $relationshipToItem = post_string('relationship_to_item');
    $safetyNotes = post_string('safety_notes');
    $errors = [];

    if ($mobile === '') {
        $errors[] = 'Mobile number is required.';
    }
    if ($fullName === '') {
        $errors[] = 'Customer name is required.';
    }
    if ($itemType === '') {
        $errors[] = 'Item type is required.';
    }
    if ($amount <= 0) {
        $errors[] = 'Total amount must be greater than zero.';
    }
    if (!starts_with($signatureData, 'data:image/png;base64,')) {
        $errors[] = 'Customer signature is required.';
    }

    if (!$errors) {
        try {
            $db = db();
            $clientId = post_int('client_id');
            $client = null;
            if ($clientId) {
                $stmt = $db->prepare('SELECT * FROM clients WHERE id = ? AND shop_id = ?');
                $stmt->execute([$clientId, $shopId]);
                $client = $stmt->fetch();
            }
            if (!$client) {
                $stmt = $db->prepare('SELECT * FROM clients WHERE shop_id = ? AND mobile = ? ORDER BY updated_at DESC, id DESC LIMIT 1');
                $stmt->execute([$shopId, $mobile]);
                $client = $stmt->fetch();
            }

            $photo = save_uploaded_file('customer_photo_file', 'clients', 'customer-photo', $shopId);
            $clientFields = [
                $fullName,
                post_string('gender'),
                $mobile,
                post_string('address'),
                post_string('id_type_1'),
                post_string('id_number_1'),
                post_string('id_type_2'),
                post_string('id_number_2'),
            ];

            if ($client) {
                $params = array_merge($clientFields, [(int) $user['id']]);
                $sql = 'UPDATE clients SET full_name = ?, gender = ?, mobile = ?, address = ?, id_type_1 = ?, id_number_1 = ?, id_type_2 = ?, id_number_2 = ?, updated_by = ?, updated_at = NOW()';
                if ($photo) {
                    $sql .= ', customer_photo_file = ?';
                    $params[] = $photo;
                }
                $sql .= ' WHERE id = ? AND shop_id = ?';
                $params[] = (int) $client['id'];
                $params[] = $shopId;
                $db->prepare($sql)->execute($params);
                $clientId = (int) $client['id'];
            } else {
                $stmt = $db->prepare(
                    'INSERT INTO clients (shop_id, customer_code, full_name, gender, mobile, address, id_type_1, id_number_1, id_type_2, id_number_2, customer_photo_file, created_by, updated_by, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
                );
                $stmt->execute(array_merge([
                    $shopId,
                    generate_customer_code($shopId),
                ], $clientFields, [
                    $photo,
                    (int) $user['id'],
                    (int) $user['id'],
                ]));
                $clientId = (int) $db->lastInsertId();
            }

            $goldPhoto = save_uploaded_file('gold_photo_file', 'purchases', 'gold-photo', $shopId);

            $documentUploads = [
                'id_proof_front_file' => ['ID Proof Front', 'id_number_1'],
                'id_proof_back_file' => ['ID Proof Back', 'id_number_1'],
                'extra_pdf_1_file' => ['Other Document 1', 'id_number_1'],
                'extra_pdf_2_file' => ['Other Document 2', 'id_number_1'],
            ];
            foreach ($documentUploads as $field => [$label, $numberKey]) {
                $file = save_uploaded_file($field, 'documents', $field, $shopId);
                if ($file) {
                    $documentType = post_string('id_type_1');
                    $documentType = trim($documentType . ' ' . $label);
                    $db->prepare(
                        'INSERT INTO client_documents (shop_id, client_id, document_type, document_number, file_path, original_name, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
                    )->execute([
                        $shopId,
                        $clientId,
                        $documentType,
                        post_string($numberKey),
                        $file,
                        $_FILES[$field]['name'] ?? '',
                        (int) $user['id'],
                    ]);
                }
            }

            $db->beginTransaction();
            $shopSql = (function_exists('db_driver') && db_driver() === 'sqlite')
                ? 'SELECT receipt_prefix, next_receipt_number FROM shops WHERE id = ?'
                : 'SELECT receipt_prefix, next_receipt_number FROM shops WHERE id = ? FOR UPDATE';
            $shopStmt = $db->prepare($shopSql);
            $shopStmt->execute([$shopId]);
            $shop = $shopStmt->fetch();
            if (!$shop) {
                throw new RuntimeException('Selected shop not found.');
            }
            $number = (int) $shop['next_receipt_number'];
            $receiptNo = (string) $shop['receipt_prefix'] . str_pad((string) $number, 5, '0', STR_PAD_LEFT);
            $db->prepare('UPDATE shops SET next_receipt_number = next_receipt_number + 1, updated_at = NOW() WHERE id = ?')->execute([$shopId]);

            $verificationCode = make_verification_code();
            $declaration = post_string('declaration_text') ?: 'I confirm that I am the lawful owner of the item sold and the information provided is correct.';
            $stmt = $db->prepare(
                "INSERT INTO gold_purchases
                 (shop_id, receipt_no, client_id, purchase_date, item_type, item_description, item_weight, purity, gross_weight, deduction_weight, net_weight, gold_rate, gross_amount, deduction_amount, total_amount, mode_of_payment, payment_reference, reason_for_selling, relationship_to_item, safety_notes, seller_signature_file, declaration_text, verification_code, status, created_by, updated_by, created_at, updated_at)
                 VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, ?, 'completed', ?, ?, NOW(), NOW())"
            );
            $itemWeight = post_string('item_weight');
            if ($itemWeight === '') {
                if ($netWeight !== null) {
                    $itemWeight = weight_grams($netWeight);
                } elseif ($grossWeight !== null) {
                    $itemWeight = weight_grams($grossWeight);
                }
            }
            $stmt->execute([
                $shopId,
                $receiptNo,
                $clientId,
                $itemType,
                post_string('item_description'),
                $itemWeight,
                $purity,
                $grossWeight,
                $deductionWeight,
                $netWeight,
                $goldRate,
                $grossAmount,
                $deductionAmount,
                $amount,
                post_string('mode_of_payment'),
                $paymentReference,
                $reasonForSelling,
                $relationshipToItem,
                $safetyNotes,
                $declaration,
                $verificationCode,
                (int) $user['id'],
                (int) $user['id'],
            ]);
            $purchaseId = (int) $db->lastInsertId();
            $signatureFile = save_signature_data($signatureData, $shopId, $purchaseId);
            if ($signatureFile) {
                $db->prepare('UPDATE gold_purchases SET seller_signature_file = ? WHERE id = ? AND shop_id = ?')->execute([$signatureFile, $purchaseId, $shopId]);
            }
            if ($goldPhoto) {
                $db->prepare('INSERT INTO purchase_files (shop_id, purchase_id, file_type, file_path, original_name, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())')
                    ->execute([$shopId, $purchaseId, 'gold_photo', $goldPhoto, $_FILES['gold_photo_file']['name'] ?? '', (int) $user['id']]);
            }
            $db->commit();

            audit_log('create_bill', 'Created receipt ' . $receiptNo, $shopId);
            flash('Bill saved.');
            redirect('bills/receipt.php', ['id' => $purchaseId]);
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            flash('Bill could not be saved: ' . $e->getMessage(), 'error');
        }
    } else {
        flash(implode(' ', $errors), 'error');
    }
}

layout_header('New Bill');
?>
<h1 class="page-title">Start New Bill</h1>

<style>
    .bill-validation-message {
        display: none;
        border: 1px solid rgba(255,82,101,.45);
        border-radius: 8px;
        background: rgba(255,82,101,.12);
        color: #ffd3d8;
        font-weight: 900;
        padding: 11px 12px;
    }
    .bill-validation-message.show {
        display: block;
    }
    #billForm .field-error,
    #billForm canvas.field-error {
        border-color: var(--danger) !important;
        box-shadow: 0 0 0 3px rgba(255,82,101,.18) !important;
    }
    .theme-light .bill-validation-message {
        color: #7f0010;
        background: rgba(255,82,101,.10);
    }
</style>

<form method="post" enctype="multipart/form-data" id="billForm" class="stack" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="client_id" id="client_id">
    <input type="hidden" name="signature_data" id="signature_data">
    <input type="hidden" name="id_number_1" id="id_number_1">
    <input type="hidden" name="id_number_2" id="id_number_2">
    <div class="bill-validation-message" id="billValidationMessage" role="alert"></div>

    <section class="card bill-section">
        <h2>Mobile Number</h2>
        <?php if ($isOwner): ?>
            <label>Target shop <?= shop_select_html('shop_id', $selectedShop, true, 'required id="shop_id_select"') ?></label>
        <?php else: ?>
            <input type="hidden" name="shop_id" value="<?= (int) $user['shop_id'] ?>">
        <?php endif; ?>
        <label>Mobile number <input name="mobile" id="mobile" inputmode="numeric" autocomplete="tel" required></label>
        <button type="button" class="primary" id="lookupBtn">Check Customer</button>
        <p class="muted" id="lookupStatus"></p>
    </section>

    <section class="card bill-section">
        <h2>Customer Details</h2>
        <div class="grid two">
            <label>Customer name <input name="full_name" id="full_name" required></label>
            <label>Gender <input name="gender" id="gender"></label>
            <label>Mobile <input name="mobile_confirm" id="mobile_confirm" disabled></label>
            <label>ID Type <input name="id_type_1" id="id_type_1" placeholder="Aadhaar, PAN, Passport"></label>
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
            <label>Second ID Type <input name="id_type_2" id="id_type_2" placeholder="Optional"></label>
            <div class="file-capture-box">
                <label><span>Customer Photo</span><span class="camera-badge">Camera</span></label>
                <input type="file" name="customer_photo_file" accept="image/*" capture="user">
            </div>
        </div>
        <div id="existingProofs" class="asset-grid" hidden></div>
        <p class="muted" id="existingProofsNote" hidden>Saved customer photos/documents are already on file. Upload a new photo only when you want to replace or add a newer file.</p>
        <label>Address <textarea name="address" id="address"></textarea></label>
    </section>

    <section class="card bill-section">
        <h2>Bill Details</h2>
        <div class="grid two">
            <label>Gold Item <input name="item_type" required placeholder="Example: old chain, ring, pendant, mixed items"></label>
            <?php if (shop_option_enabled($formShop, 'form_show_purity')): ?>
                <label>Purity <input name="purity" placeholder="Example: 22K / 916"></label>
            <?php endif; ?>
            <label>Net Weight (g) <input type="number" step="0.001" min="0" name="net_weight" id="net_weight" inputmode="decimal"></label>
            <label>Net Amount Paid <input type="number" step="0.01" min="1" name="total_amount" id="total_amount" required inputmode="decimal"></label>
            <label>Mode of Payment
                <select name="mode_of_payment">
                    <option value="Cash">Cash</option>
                    <option value="Online">Online</option>
                    <option value="Bank">Bank Transfer</option>
                    <option value="UPI">UPI</option>
                    <option value="Other">Other</option>
                </select>
            </label>
            <?php if (shop_option_enabled($formShop, 'form_show_payment_reference')): ?>
                <label>Payment Reference <input name="payment_reference" placeholder="UPI ref / bank ref / cash note"></label>
            <?php endif; ?>
            <?php if (shop_option_enabled($formShop, 'form_show_reason')): ?>
                <label>Reason for Selling
                    <select name="reason_for_selling">
                        <option value="">Select reason</option>
                        <option>Personal need</option>
                        <option>Medical expense</option>
                        <option>Family expense</option>
                        <option>Business need</option>
                        <option>Emergency cash</option>
                        <option>Other</option>
                    </select>
                </label>
            <?php endif; ?>
            <?php if (shop_option_enabled($formShop, 'form_show_relationship')): ?>
                <label>Gold Belongs To
                    <select name="relationship_to_item">
                        <option value="">Select</option>
                        <option>Own gold</option>
                        <option>Family gold</option>
                        <option>Inherited gold</option>
                        <option>Gifted gold</option>
                        <option>Other</option>
                    </select>
                </label>
            <?php endif; ?>
        </div>
        <label>Item Description <textarea name="item_description"></textarea></label>
        <?php if (shop_option_enabled($formShop, 'form_show_safety_notes')): ?>
            <label>Safety Notes <textarea name="safety_notes" placeholder="Optional notes: behaviour, mismatch, urgent sale, etc."></textarea></label>
        <?php endif; ?>
        <label>Declaration <textarea name="declaration_text">I confirm that I am the lawful owner of the item sold and the information provided is correct.</textarea></label>
    </section>

    <section class="card bill-section">
        <h2>Proof & Signature</h2>
        <?php if (shop_option_enabled($formShop, 'form_show_gold_photo')): ?>
            <div class="file-capture-box">
                <label><span>Gold Photo</span><span class="camera-badge">Camera</span></label>
                <input type="file" name="gold_photo_file" accept="image/*" capture="environment">
            </div>
        <?php endif; ?>
        <label>Customer Signature</label>
        <canvas id="customerSignatureCanvas" style="width:100%; height:190px; border:1px solid var(--line); border-radius:8px; background:#fff; touch-action:none;"></canvas>
        <div class="row">
            <button type="button" id="clearCustomerSignature">Clear Customer Signature</button>
            <button class="primary" type="submit">Save Bill</button>
        </div>
    </section>
</form>

<script>
const escapeHtml = value => String(value ?? '').replace(/[&<>"']/g, char => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#039;'
}[char]));

const renderSavedProofs = (client, proofs = {}) => {
    const box = document.getElementById('existingProofs');
    const note = document.getElementById('existingProofsNote');
    const items = [];

    if (client?.customer_photo_file && client?.customer_photo_url) {
        items.push({
            title: 'Saved Customer Photo',
            url: client.customer_photo_url,
            is_image: true,
        });
    }

    for (const key of ['id_proof_front_file', 'id_proof_back_file']) {
        const proof = proofs?.[key];
        if (proof?.url) {
            items.push({
                title: key === 'id_proof_front_file' ? 'Saved ID Front' : 'Saved ID Back',
                url: proof.url,
                is_image: !!proof.is_image,
            });
        }
    }

    if (!items.length) {
        box.hidden = true;
        note.hidden = true;
        box.innerHTML = '';
        return;
    }

    box.innerHTML = items.map(item => `
        <article class="asset-tile">
            <strong>${escapeHtml(item.title)}</strong>
            <a class="asset-thumb" target="_blank" href="${escapeHtml(item.url)}">
                ${item.is_image ? `<img src="${escapeHtml(item.url)}" alt="${escapeHtml(item.title)}">` : 'Open Saved File'}
            </a>
            <span class="asset-note">Already saved for this customer.</span>
        </article>
    `).join('');
    box.hidden = false;
    note.hidden = false;
};

const fill = client => {
    document.getElementById('client_id').value = client?.id || '';
    for (const key of ['full_name','gender','address','id_type_1','id_number_1','id_type_2','id_number_2']) {
        document.getElementById(key).value = client?.[key] || '';
    }
};

document.getElementById('lookupBtn').addEventListener('click', async () => {
    const mobile = document.getElementById('mobile').value.trim();
    const status = document.getElementById('lookupStatus');
    const shop = document.getElementById('shop_id_select')?.value || document.querySelector('[name="shop_id"]').value;
    if (!shop) {
        status.textContent = 'Select a shop first.';
        return;
    }
    if (!mobile) {
        status.textContent = 'Enter mobile number first.';
        return;
    }
    status.textContent = 'Checking customer...';
    const response = await fetch('<?= e(url('api/customer-lookup.php')) ?>?mobile=' + encodeURIComponent(mobile) + '&shop_id=' + encodeURIComponent(shop), {credentials: 'same-origin'});
    const data = await response.json();
    if (data.found) {
        fill(data.client);
        renderSavedProofs(data.client, data.proofs || {});
        status.textContent = 'Existing customer found for this shop.';
    } else {
        fill(null);
        renderSavedProofs(null, {});
        document.getElementById('mobile').value = mobile;
        status.textContent = 'New customer for this shop.';
    }
    document.getElementById('mobile_confirm').value = mobile;
});

document.getElementById('mobile').addEventListener('input', event => {
    document.getElementById('mobile_confirm').value = event.target.value;
});

document.getElementById('shop_id_select')?.addEventListener('change', event => {
    if (event.target.value) {
        window.location = '<?= e(url('bills/create.php')) ?>?shop_id=' + encodeURIComponent(event.target.value);
    }
});

const numberValue = id => {
    const el = document.getElementById(id);
    if (!el) return 0;
    const n = parseFloat(el.value);
    return Number.isFinite(n) ? n : 0;
};
const setNumber = (id, value, places) => {
    const el = document.getElementById(id);
    if (el) el.value = value > 0 ? value.toFixed(places) : '';
};
function calculateGoldFields() {
    const gross = numberValue('gross_weight');
    const less = numberValue('deduction_weight');
    const rate = numberValue('gold_rate');
    const charges = numberValue('deduction_amount');
    let net = gross - less;
    if (net < 0) net = 0;
    if (document.getElementById('net_weight')) setNumber('net_weight', net, 3);
    const grossAmount = rate > 0 ? net * rate : numberValue('gross_amount');
    if (document.getElementById('gross_amount') && rate > 0) setNumber('gross_amount', grossAmount, 2);
    const finalAmount = Math.max(grossAmount - charges, 0);
    if (rate > 0 || grossAmount > 0) setNumber('total_amount', finalAmount, 2);
}
['gross_weight','deduction_weight','gold_rate','gross_amount','deduction_amount'].forEach(id => {
    document.getElementById(id)?.addEventListener('input', calculateGoldFields);
});

function makeSignaturePad(canvasId, clearId) {
    const canvas = document.getElementById(canvasId);
    const ctx = canvas.getContext('2d');
    let drawing = false;
    let hasSignature = false;
    const resize = () => {
        const ratio = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        canvas.width = Math.max(1, Math.floor(rect.width * ratio));
        canvas.height = Math.max(1, Math.floor(rect.height * ratio));
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.lineWidth = 2.4;
        ctx.lineCap = 'round';
        ctx.strokeStyle = '#111';
    };
    const point = event => {
        const rect = canvas.getBoundingClientRect();
        return {x: event.clientX - rect.left, y: event.clientY - rect.top};
    };
    canvas.addEventListener('pointerdown', event => {
        drawing = true;
        hasSignature = true;
        canvas.classList.remove('field-error');
        canvas.setPointerCapture(event.pointerId);
        const p = point(event);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    });
    canvas.addEventListener('pointermove', event => {
        if (!drawing) return;
        const p = point(event);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    });
    window.addEventListener('pointerup', () => drawing = false);
    document.getElementById(clearId).addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasSignature = false;
    });
    return {
        resize,
        hasSignature: () => hasSignature,
        dataUrl: () => canvas.toDataURL('image/png'),
    };
}
const customerSignaturePad = makeSignaturePad('customerSignatureCanvas', 'clearCustomerSignature');
function resizeSignaturePads() {
    customerSignaturePad.resize();
}

const billForm = document.getElementById('billForm');
const validationMessage = document.getElementById('billValidationMessage');
const requiredLabels = new Map([
    ['shop_id', 'Target shop'],
    ['mobile', 'Mobile number'],
    ['full_name', 'Customer name'],
    ['item_type', 'Gold item'],
    ['total_amount', 'Net amount paid'],
]);

const fieldLabel = field => {
    if (field.id && requiredLabels.has(field.id)) return requiredLabels.get(field.id);
    if (field.name && requiredLabels.has(field.name)) return requiredLabels.get(field.name);
    const label = field.closest('label');
    return label ? label.childNodes[0].textContent.trim() : 'Required field';
};

const clearValidation = () => {
    validationMessage.classList.remove('show');
    validationMessage.textContent = '';
    billForm.querySelectorAll('.field-error').forEach(field => field.classList.remove('field-error'));
};

billForm.querySelectorAll('input, select, textarea').forEach(field => {
    field.addEventListener('input', () => field.classList.remove('field-error'));
    field.addEventListener('change', () => field.classList.remove('field-error'));
});

document.getElementById('billForm').addEventListener('submit', event => {
    clearValidation();
    const missing = [];
    const invalidFields = Array.from(billForm.querySelectorAll('[required]')).filter(field => !field.disabled && !field.checkValidity());
    invalidFields.forEach(field => {
        field.classList.add('field-error');
        missing.push(fieldLabel(field));
    });

    if (!customerSignaturePad.hasSignature()) {
        document.getElementById('customerSignatureCanvas').classList.add('field-error');
        missing.push('Customer signature');
    }

    if (missing.length) {
        event.preventDefault();
        const message = 'Please fill: ' + missing.join(', ') + '.';
        validationMessage.textContent = message;
        validationMessage.classList.add('show');
        alert(message);
        const firstError = billForm.querySelector('.field-error');
        firstError?.scrollIntoView({behavior: 'smooth', block: 'center'});
        firstError?.focus?.({preventScroll: true});
        return;
    }
    document.getElementById('signature_data').value = customerSignaturePad.dataUrl();
});
window.addEventListener('resize', resizeSignaturePads);
resizeSignaturePads();
</script>
<?php layout_footer(); ?>
