<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

header('Content-Type: application/json');

$user = require_login();
$mobile = clean_mobile(trim((string) ($_GET['mobile'] ?? '')));
$shopId = $user['role'] === 'owner_admin' ? (int) ($_GET['shop_id'] ?? 0) : (int) $user['shop_id'];

if ($mobile === '' || $shopId <= 0 || !can_access_shop($shopId)) {
    echo json_encode(['found' => false]);
    exit;
}

$stmt = db()->prepare(
    'SELECT id, customer_code, full_name, gender, mobile, address, id_type_1, id_number_1, id_type_2, id_number_2, customer_photo_file
     FROM clients
     WHERE shop_id = ? AND mobile = ?
     ORDER BY updated_at DESC, id DESC
     LIMIT 1'
);
$stmt->execute([$shopId, $mobile]);
$client = $stmt->fetch();

$proofs = [
    'id_proof_front_file' => null,
    'id_proof_back_file' => null,
];

if ($client) {
    $client['customer_photo_url'] = $client['customer_photo_file'] ? file_url((string) $client['customer_photo_file']) : '';

    $docStmt = db()->prepare(
        'SELECT document_type, file_path, created_at
         FROM client_documents
         WHERE shop_id = ? AND client_id = ?
         ORDER BY id DESC'
    );
    $docStmt->execute([$shopId, (int) $client['id']]);

    foreach ($docStmt->fetchAll() as $doc) {
        $documentType = (string) ($doc['document_type'] ?? '');
        $filePath = (string) ($doc['file_path'] ?? '');
        if ($filePath === '') {
            continue;
        }

        $target = null;
        if (stripos($documentType, 'ID Proof Front') !== false) {
            $target = 'id_proof_front_file';
        } elseif (stripos($documentType, 'ID Proof Back') !== false) {
            $target = 'id_proof_back_file';
        }

        if ($target && !$proofs[$target]) {
            $proofs[$target] = [
                'title' => trim($documentType) ?: 'Saved Document',
                'file_path' => $filePath,
                'url' => file_url($filePath),
                'is_image' => file_is_image_path($filePath),
            ];
        }
    }
}

echo json_encode(['found' => (bool) $client, 'client' => $client ?: null, 'proofs' => $proofs]);
