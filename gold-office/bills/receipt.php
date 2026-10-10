<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

require_login();
$id = get_int('id');

$stmt = db()->prepare(
    'SELECT p.*,
            s.shop_name, s.address AS shop_address, s.phone AS shop_phone, s.gst_number, s.logo_file, s.signature_file, s.seal_file, s.terms_text,
            c.customer_code, c.full_name, c.gender, c.mobile, c.address AS customer_address, c.id_type_1, c.id_number_1, c.id_type_2, c.id_number_2, c.customer_photo_file,
            u.name AS worker_name
     FROM gold_purchases p
     JOIN shops s ON s.id = p.shop_id
     JOIN clients c ON c.id = p.client_id AND c.shop_id = p.shop_id
     LEFT JOIN users u ON u.id = p.created_by
     WHERE p.id = ?'
);
$stmt->execute([$id]);
$receipt = $stmt->fetch();
if (!$receipt) {
    http_response_code(404);
    exit('Receipt not found.');
}
require_shop_access((int) $receipt['shop_id']);

$docStmt = db()->prepare('SELECT * FROM client_documents WHERE shop_id = ? AND client_id = ? ORDER BY id DESC');
$docStmt->execute([(int) $receipt['shop_id'], (int) $receipt['client_id']]);
$documents = $docStmt->fetchAll();

$fileStmt = db()->prepare('SELECT * FROM purchase_files WHERE shop_id = ? AND purchase_id = ? ORDER BY id DESC');
$fileStmt->execute([(int) $receipt['shop_id'], (int) $receipt['id']]);
$purchaseFiles = $fileStmt->fetchAll();
$visiblePurchaseFiles = array_values(array_filter($purchaseFiles, static fn(array $file): bool => ($file['file_type'] ?? '') !== 'worker_signature'));

$verifyLink = absolute_url('verify.php', ['code' => $receipt['verification_code']]);
$pdfLink = url('bills/pdf.php', ['id' => (int) $receipt['id']]);
$pdfFilename = 'Receipt-' . (preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $receipt['receipt_no']) ?: 'receipt') . '.pdf';
$shareText = 'Receipt ' . $receipt['receipt_no'] . ' for ' . $receipt['full_name'] . ', amount ' . money_inr($receipt['total_amount']) . ', shop ' . $receipt['shop_name'] . '. Verify: ' . $verifyLink;
$qrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . rawurlencode($verifyLink);
$status = strtoupper((string) $receipt['status']);
$hasProof = $receipt['customer_photo_file'] || $documents || $visiblePurchaseFiles || $receipt['seller_signature_file'];
$preparedBy = trim((string) ($receipt['worker_name'] ?? ''));
$preparedBy = strcasecmp($preparedBy, 'Owner ' . 'Admin') === 0 || $preparedBy === '' ? 'Owner' : $preparedBy;

function receipt_has_value(array $row, string $key): bool
{
    return array_key_exists($key, $row) && $row[$key] !== null && trim((string) $row[$key]) !== '';
}

function receipt_has_positive_number(array $row, string $key): bool
{
    return receipt_has_value($row, $key) && abs((float) $row[$key]) > 0.000001;
}

function receipt_proof_card(string $title, string $relative, string $meta = ''): void
{
    if ($relative === '') {
        return;
    }
    $fileUrl = file_url($relative);
    ?>
    <div class="proof-card">
        <div class="proof-title"><?= e($title) ?></div>
        <?php if ($meta !== ''): ?><div class="proof-meta"><?= nl2br(e($meta)) ?></div><?php endif; ?>
        <?php if (file_is_image_path($relative)): ?>
            <a target="_blank" href="<?= e($fileUrl) ?>"><img src="<?= e($fileUrl) ?>" alt="<?= e($title) ?>"></a>
        <?php else: ?>
            <a target="_blank" href="<?= e($fileUrl) ?>" class="file-placeholder">PDF / FILE</a>
        <?php endif; ?>
        <a class="open-link no-print" target="_blank" href="<?= e($fileUrl) ?>">Open</a>
    </div>
    <?php
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<title>Receipt <?= e($receipt['receipt_no']) ?></title>
<style>
:root{--gold:#B88918;--gold2:#D4AF37;--ink:#111;--muted:#555;--line:#d8d8d8;--paper:#fff;--soft:#fbf7ea;--black:#050505;--whatsapp:#25D366}
*{box-sizing:border-box}
body{margin:0;background:#050505;font-family:Arial,Helvetica,sans-serif;color:var(--ink);padding:14px}
.action-panel{max-width:920px;margin:0 auto 14px;background:#111;border:1px solid rgba(212,175,55,.35);border-radius:18px;padding:14px;color:#fff}
.action-head{display:flex;justify-content:space-between;gap:12px;align-items:center;margin-bottom:10px}
.action-head h1{font-size:20px;margin:0;color:#F4D76A}.action-head p{margin:4px 0 0;color:#bbb;font-size:13px}
.badge{border:1px solid rgba(212,175,55,.4);border-radius:999px;padding:7px 11px;color:#F4D76A;font-weight:900;font-size:12px}
.actions-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:9px}
.btn,button.btn{border:0;min-height:46px;border-radius:12px;background:linear-gradient(135deg,#F4D76A,#9B7416);color:#050505;font-weight:900;text-decoration:none;display:flex;align-items:center;justify-content:center;padding:11px;cursor:pointer;width:100%;font-family:Arial,Helvetica,sans-serif}
.btn-secondary{background:#222;color:#fff;border:1px solid #444;width:auto;min-height:38px;font-size:12px}.btn-whatsapp{background:var(--whatsapp);color:#04190b}
.secondary{display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;margin-top:9px}
.sheet{max-width:920px;margin:0 auto;background:#fff;padding:0;box-shadow:0 25px 90px rgba(0,0,0,.55)}
.page{background:#fff;min-height:1120px;padding:34px 38px;border:1px solid #111;position:relative}
.doc-border{position:absolute;inset:18px;border:1px solid #222;pointer-events:none}
.topline{border-top:4px solid var(--gold2);padding-top:14px}
.header{display:grid;grid-template-columns:1fr 170px;gap:18px;align-items:start}
.firm{display:flex;gap:12px;align-items:flex-start}.firm-logo{width:62px;height:62px;object-fit:contain;border:1px solid #d8d8d8;background:#fff;padding:4px}
.firm h2{margin:0;font-size:25px;letter-spacing:.3px}.firm p{margin:7px 0 0;color:#444;font-size:12.5px;line-height:1.45}
.title-box{text-align:right}.title-box h1{margin:0;font-size:18px;color:#000}.title-box .small{font-size:11.5px;color:#555;margin-top:4px}
.qr{width:78px;height:78px;margin:8px 0 0 auto;border:1px solid #ddd;padding:4px;background:#fff}.qr img{width:100%;height:100%;display:block}
.meta-grid{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid var(--line);margin-top:18px}
.meta{padding:8px 10px;border-right:1px solid var(--line)}.meta:last-child{border-right:0}.meta b{display:block;font-size:11px;color:#555;text-transform:uppercase}.meta span{display:block;margin-top:4px;font-weight:900;font-size:13px}
.section{margin-top:16px}.section h3{font-size:13px;letter-spacing:.5px;text-transform:uppercase;color:#000;border-bottom:2px solid var(--gold2);padding-bottom:5px;margin:0 0 8px}
.legal-grid{display:grid;grid-template-columns:1fr 1fr;gap:6px 22px}.field{display:grid;grid-template-columns:125px 1fr;font-size:12.5px;line-height:1.35}.field b{color:#333}.field span{font-weight:700}.full{grid-column:1/-1}
.data-table{width:100%;border-collapse:collapse;font-size:12px}.data-table th,.data-table td{border:1px solid var(--line);padding:7px;text-align:left;vertical-align:top}.data-table th{background:#f5f0df;color:#111}
.amount-row td{background:#111;color:#F4D76A;font-weight:900;font-size:14px}.amount-table td:first-child{width:38%}.declaration{border:1px solid #cdb772;background:#fffdf3;padding:9px;font-size:11.7px;line-height:1.45}
.signatures{display:grid;grid-template-columns:repeat(2,1fr);gap:34px;margin-top:42px;text-align:center}.sig{border-top:1px solid #111;padding-top:6px;font-size:11.5px;min-height:42px}.sig img{max-width:135px;max-height:52px;display:block;margin:-34px auto 2px;background:#fff}.sig .seal-img{max-width:52px;max-height:52px;margin:-38px auto 2px}.sig .auth-img{max-width:125px;max-height:44px;margin:-32px auto 2px}
.annexure{page-break-before:always;margin-top:22px}.proof-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.proof-card{border:1px solid var(--line);padding:7px;min-height:175px;page-break-inside:avoid}.proof-title{font-size:11.5px;font-weight:900}.proof-meta{font-size:10.5px;color:#666;margin:3px 0 5px}.proof-card>a:not(.open-link){display:block;min-height:130px}.proof-card img{width:100%;height:130px;object-fit:contain;border:1px solid #eee;background:#fff}.file-placeholder{height:130px;border:1px dashed #aaa;background:#fafafa;display:flex;align-items:center;justify-content:center;color:#666;text-decoration:none;font-size:12px}.open-link{display:inline-flex;align-items:center;min-height:32px;margin-top:4px;color:#7a5700;font-size:11px;font-weight:900}
.watermark{position:absolute;right:35px;bottom:72px;font-size:56px;color:rgba(212,175,55,.08);font-weight:900;transform:rotate(-12deg)}
.action-panel{background:linear-gradient(145deg,rgba(18,18,16,.78),rgba(255,255,255,.07));backdrop-filter:blur(18px) saturate(140%);-webkit-backdrop-filter:blur(18px) saturate(140%);border-radius:10px;box-shadow:0 22px 58px rgba(0,0,0,.42)}
.action-head h1{letter-spacing:0}.badge{border-radius:999px;background:rgba(244,215,106,.08)}
.btn,button.btn{border-radius:9px;box-shadow:0 12px 24px rgba(155,116,22,.22),inset 0 1px 0 rgba(255,255,255,.44);transition:transform .16s ease,box-shadow .16s ease}.btn:hover,button.btn:hover{transform:translateY(-1px);box-shadow:0 16px 30px rgba(155,116,22,.30),inset 0 1px 0 rgba(255,255,255,.48)}
.btn-secondary{background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.16);border-radius:9px}.btn-whatsapp{box-shadow:0 12px 24px rgba(37,211,102,.18)}
@media(max-width:760px){body{padding:8px}.action-head{display:block}.badge{display:inline-block;margin-top:8px}.actions-grid{grid-template-columns:1fr}.secondary{display:grid;grid-template-columns:1fr}.btn-secondary{width:100%}.page{padding:24px 18px;min-height:auto}.doc-border{inset:8px}.header,.legal-grid{grid-template-columns:1fr}.firm{display:block}.firm-logo{margin-bottom:8px}.title-box{text-align:left}.qr{margin:10px 0}.meta-grid{grid-template-columns:1fr 1fr}.meta{border-bottom:1px solid var(--line)}.field{grid-template-columns:105px 1fr}.signatures,.proof-grid{grid-template-columns:1fr}.proof-card>a:not(.open-link){min-height:220px}.proof-card img,.file-placeholder{height:220px}}
@media print{body{background:#fff;padding:0}.action-panel,.no-print{display:none!important}.sheet{max-width:100%;box-shadow:none}.page{border:0;min-height:auto;padding:25px 28px}.annexure{page-break-before:always}.proof-grid{grid-template-columns:repeat(2,1fr)}.proof-card img,.file-placeholder{height:165px}.data-table th,.amount-row td{print-color-adjust:exact;-webkit-print-color-adjust:exact}@page{size:A4;margin:8mm}}
</style>
</head>
<body>
<div class="action-panel no-print">
    <div class="action-head">
        <div><h1>Official Purchase Receipt</h1><p>Print, save, or share receipt PDF.</p></div>
        <div class="badge"><?= e($receipt['receipt_no']) ?></div>
    </div>
    <div class="actions-grid">
        <a class="btn" target="_blank" href="<?= e($pdfLink) ?>">Print / Save PDF</a>
        <button
            type="button"
            class="btn btn-whatsapp"
            data-pdf-url="<?= e($pdfLink) ?>"
            data-filename="<?= e($pdfFilename) ?>"
            data-share-title="<?= e('Receipt ' . $receipt['receipt_no']) ?>"
            data-share-text="<?= e($shareText) ?>"
            onclick="shareReceiptPdf(this)"
        >WhatsApp PDF</button>
        <a class="btn" href="<?= e(url('bills/index.php')) ?>">Back to Receipts</a>
    </div>
    <div class="secondary">
        <a class="btn btn-secondary" href="<?= e(url('customers/view.php', ['id' => (int) $receipt['client_id']])) ?>">Customer Profile</a>
        <a class="btn btn-secondary" href="<?= e(url('bills/edit.php', ['id' => (int) $receipt['id']])) ?>">Edit Receipt</a>
        <a class="btn btn-secondary" href="<?= e(url('dashboard.php')) ?>">Dashboard</a>
    </div>
</div>

<div class="sheet">
    <div class="page">
        <div class="doc-border"></div>
        <div class="watermark"><?= e($status) ?></div>
        <div class="topline">
            <div class="header">
                <div class="firm">
                    <?php if ($receipt['logo_file']): ?><img class="firm-logo" src="<?= e(file_url($receipt['logo_file'])) ?>" alt="Shop Logo"><?php endif; ?>
                    <div class="firm-copy">
                        <h2><?= e($receipt['shop_name']) ?></h2>
                        <p><?= nl2br(e($receipt['shop_address'])) ?><br>Phone: <?= e($receipt['shop_phone'] ?: '-') ?><?php if ($receipt['gst_number']): ?><br><b>GSTIN: <?= e($receipt['gst_number']) ?></b><?php endif; ?></p>
                    </div>
                </div>
                <div class="title-box">
                    <h1>CUSTOMER RECEIPT</h1>
                    <div class="small">Scan QR to verify this receipt</div>
                    <div class="qr"><img src="<?= e($qrSrc) ?>" alt="Verification QR"></div>
                    <div class="small"><b><?= e($receipt['verification_code']) ?></b></div>
                </div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta"><b>Receipt No</b><span><?= e($receipt['receipt_no']) ?></span></div>
            <div class="meta"><b>Date</b><span><?= e($receipt['purchase_date']) ?></span></div>
            <div class="meta"><b>Status</b><span><?= e($status) ?></span></div>
            <div class="meta"><b>Shop</b><span><?= e($receipt['shop_name']) ?></span></div>
        </div>

        <div class="section">
            <h3>Customer / KYC Details</h3>
            <div class="legal-grid">
                <div class="field"><b>Customer Code</b><span><?= e($receipt['customer_code']) ?></span></div>
                <div class="field"><b>Name</b><span><?= e($receipt['full_name']) ?></span></div>
                <div class="field"><b>Mobile</b><span><?= e($receipt['mobile']) ?></span></div>
                <div class="field"><b>ID Proof</b><span><?= e($receipt['id_type_1'] ?: '-') ?></span></div>
                <div class="field"><b>Second ID</b><span><?= e($receipt['id_type_2'] ?: '-') ?></span></div>
                <div class="field full"><b>Address</b><span><?= nl2br(e($receipt['customer_address'] ?: '-')) ?></span></div>
            </div>
        </div>

        <div class="section">
            <h3>Gold Item Details</h3>
            <table class="data-table">
                <thead><tr><th>Item</th><th>Description</th><th>Net Weight</th></tr></thead>
                <tbody>
                    <tr>
                        <td><?= e($receipt['item_type']) ?></td>
                        <td><?= nl2br(e($receipt['item_description'] ?: '-')) ?></td>
                        <td><b><?= e(weight_grams($receipt['net_weight'] ?? ($receipt['item_weight'] ?? null))) ?></b></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="section">
            <h3>Net Amount Paid</h3>
            <table class="data-table amount-table">
                <tr class="amount-row"><td>NET AMOUNT PAID</td><td><?= e(money_inr($receipt['total_amount'])) ?></td></tr>
            </table>
        </div>

        <div class="section">
            <h3>Customer Declaration</h3>
            <div class="declaration"><?= nl2br(e($receipt['declaration_text'] ?: $receipt['terms_text'] ?: '-')) ?></div>
        </div>

        <div class="signatures">
            <div class="sig"><?php if ($receipt['seller_signature_file']): ?><img src="<?= e(file_url($receipt['seller_signature_file'])) ?>" alt="Customer Signature"><?php endif; ?>Customer Signature</div>
            <div class="sig">
                <?php if ($receipt['signature_file']): ?><img class="auth-img" src="<?= e(file_url($receipt['signature_file'])) ?>" alt="Authorized Signature"><?php elseif ($receipt['seal_file']): ?><img class="seal-img" src="<?= e(file_url($receipt['seal_file'])) ?>" alt="Shop Seal"><?php endif; ?>
                Authorized Signatory
                <?php if ($receipt['seal_file'] && $receipt['signature_file']): ?><br><img class="seal-img" src="<?= e(file_url($receipt['seal_file'])) ?>" alt="Shop Seal"><?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($hasProof): ?>
        <div class="page annexure">
            <div class="doc-border"></div>
            <div class="topline">
                <div class="header">
                    <div class="firm"><h2>PROOF ANNEXURE</h2><p>Receipt No: <?= e($receipt['receipt_no']) ?><br>Verification Code: <?= e($receipt['verification_code']) ?></p></div>
                    <div class="title-box"><div class="qr"><img src="<?= e($qrSrc) ?>" alt="Verification QR"></div></div>
                </div>
            </div>
            <div class="section">
                <h3>KYC / Gold / Signature Proofs</h3>
                <div class="proof-grid">
                    <?php if ($receipt['customer_photo_file']) receipt_proof_card('Customer Photo', $receipt['customer_photo_file'], 'Customer Code: ' . $receipt['customer_code']); ?>
                    <?php foreach ($documents as $doc) receipt_proof_card($doc['document_type'] ?: 'Document', $doc['file_path']); ?>
                    <?php foreach ($visiblePurchaseFiles as $file) receipt_proof_card(str_replace('_', ' ', strtoupper((string) $file['file_type'])), $file['file_path'], 'Receipt: ' . $receipt['receipt_no']); ?>
                    <?php if ($receipt['seller_signature_file']) receipt_proof_card('Customer Digital Signature', $receipt['seller_signature_file'], 'Signed by customer'); ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<script>
async function shareReceiptPdf(button) {
    const originalText = button.textContent;
    const pdfUrl = button.dataset.pdfUrl;

    button.disabled = true;
    button.textContent = 'Preparing PDF';

    try {
        if (!navigator.share || typeof File === 'undefined') {
            throw new Error('File sharing is not available.');
        }

        const response = await fetch(pdfUrl, { credentials: 'same-origin' });
        const contentType = response.headers.get('content-type') || '';
        if (!response.ok || !contentType.includes('application/pdf')) {
            throw new Error('PDF could not be prepared.');
        }

        const blob = await response.blob();
        const file = new File([blob], button.dataset.filename || 'receipt.pdf', { type: 'application/pdf' });
        const payload = {
            title: button.dataset.shareTitle || 'Receipt PDF',
            text: button.dataset.shareText || '',
            files: [file]
        };

        if (navigator.canShare && !navigator.canShare({ files: payload.files })) {
            throw new Error('PDF file sharing is not supported.');
        }

        await navigator.share(payload);
    } catch (error) {
        const opened = window.open(pdfUrl, '_blank', 'noopener');
        if (!opened) {
            window.location.href = pdfUrl;
        }
    } finally {
        button.disabled = false;
        button.textContent = originalText;
    }
}
</script>
</body>
</html>
