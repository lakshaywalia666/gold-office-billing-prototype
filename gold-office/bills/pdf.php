<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

require_login();
$id = get_int('id');

if ($id <= 0) {
    http_response_code(404);
    exit('Receipt not found.');
}

$stmt = db()->prepare(
    'SELECT p.*,
            s.shop_name, s.address AS shop_address, s.phone AS shop_phone, s.gst_number, s.logo_file, s.signature_file, s.seal_file, s.terms_text,
            c.customer_code, c.full_name, c.gender, c.mobile, c.address AS customer_address, c.customer_photo_file, c.id_type_1, c.id_number_1, c.id_type_2, c.id_number_2,
            u.name AS worker_name
     FROM gold_purchases p
     JOIN shops s ON s.id = p.shop_id
     JOIN clients c ON c.id = p.client_id AND c.shop_id = p.shop_id
     LEFT JOIN users u ON u.id = p.created_by
     WHERE p.id = ?
     LIMIT 1'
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

$verifyLink = absolute_url('verify.php', ['code' => $receipt['verification_code']]);
$pdf = build_main_receipt_pdf($receipt, $verifyLink, $documents, $purchaseFiles);
$filename = 'Receipt-' . (preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $receipt['receipt_no']) ?: 'receipt');

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $filename . '.pdf"');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($pdf));
echo $pdf;

function main_pdf_text(array $row, string $key, string $default = '-'): string
{
    if (!array_key_exists($key, $row) || $row[$key] === null) {
        return $default;
    }

    $value = trim((string) $row[$key]);
    return $value !== '' ? $value : $default;
}

function main_pdf_has_value(array $row, string $key): bool
{
    return array_key_exists($key, $row) && $row[$key] !== null && trim((string) $row[$key]) !== '';
}

function main_pdf_has_positive_number(array $row, string $key): bool
{
    return main_pdf_has_value($row, $key) && abs((float) $row[$key]) > 0.000001;
}

function main_pdf_weight(array $row, string $key): string
{
    return main_pdf_has_positive_number($row, $key) ? weight_grams($row[$key]) : '-';
}

function main_pdf_money(array $row, string $key): string
{
    return main_pdf_has_positive_number($row, $key) ? money_inr($row[$key]) : '-';
}

function main_pdf_clean(string $text): string
{
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/\s+/', ' ', trim($text)) ?: '';
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted !== false) {
            $text = $converted;
        }
    }

    return preg_replace('/[^\x09\x0A\x0D\x20-\x7E\x80-\xFF]/', '', $text) ?: '';
}

function main_pdf_one_line(string $text, int $maxChars): string
{
    $clean = preg_replace('/\s+/', ' ', main_pdf_clean($text)) ?: '';
    if (strlen($clean) <= $maxChars) {
        return $clean;
    }

    return rtrim(substr($clean, 0, max(1, $maxChars - 3))) . '...';
}

function main_pdf_escape(string $text): string
{
    return str_replace(
        ['\\', '(', ')', "\r", "\n"],
        ['\\\\', '\\(', '\\)', ' ', ' '],
        main_pdf_clean($text)
    );
}

function main_pdf_abs_path(?string $relative): ?string
{
    if (!$relative) {
        return null;
    }
    $relative = ltrim(str_replace('\\', '/', $relative), '/');
    if ($relative === '' || contains_text($relative, '..')) {
        return null;
    }
    $path = PRIVATE_PATH . '/' . $relative;
    return is_file($path) ? $path : null;
}

function main_pdf_prepare_image(?string $relative): ?array
{
    $abs = main_pdf_abs_path($relative);
    if (!$abs) {
        return null;
    }

    $info = @getimagesize($abs);
    if (!$info) {
        return null;
    }

    $mime = (string) ($info['mime'] ?? '');
    if ($mime === 'image/jpeg') {
        return ['path' => $abs, 'width' => (int) $info[0], 'height' => (int) $info[1]];
    }

    if (!function_exists('imagecreatetruecolor')) {
        return null;
    }

    $image = null;
    if ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
        $image = @imagecreatefrompng($abs);
    } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
        $image = @imagecreatefromwebp($abs);
    } elseif ($mime === 'image/gif' && function_exists('imagecreatefromgif')) {
        $image = @imagecreatefromgif($abs);
    }

    if (!$image) {
        return null;
    }

    $width = imagesx($image);
    $height = imagesy($image);
    $canvas = imagecreatetruecolor($width, $height);
    $white = imagecolorallocate($canvas, 255, 255, 255);
    imagefill($canvas, 0, 0, $white);
    imagecopy($canvas, $image, 0, 0, 0, 0, $width, $height);

    $cacheDir = PRIVATE_PATH . '/uploads/pdf-cache';
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    $cachePath = $cacheDir . '/' . md5($abs . filemtime($abs)) . '.jpg';
    imagejpeg($canvas, $cachePath, 88);
    if (PHP_VERSION_ID < 80500) {
        imagedestroy($image);
        imagedestroy($canvas);
    }

    $cacheInfo = @getimagesize($cachePath);
    return $cacheInfo ? ['path' => $cachePath, 'width' => (int) $cacheInfo[0], 'height' => (int) $cacheInfo[1]] : null;
}

function main_pdf_fetch_binary(string $url): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 6,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_USERAGENT => 'Cash On Gold Receipt PDF',
        ]);
        $data = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        return is_string($data) && $status >= 200 && $status < 300 ? $data : null;
    }

    $context = stream_context_create([
        'http' => ['timeout' => 6, 'header' => "User-Agent: Cash On Gold Receipt PDF\r\n"],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $data = @file_get_contents($url, false, $context);
    return is_string($data) ? $data : null;
}

function main_pdf_qr_relative(string $verifyLink, string $code): ?string
{
    if ($verifyLink === '' || $code === '') {
        return null;
    }

    $safe = preg_replace('/[^A-Za-z0-9_-]+/', '-', $code) ?: 'receipt';
    $relative = 'uploads/receipts/qr/qr-' . $safe . '.png';
    $abs = PRIVATE_PATH . '/' . $relative;
    if (is_file($abs) && filesize($abs) > 100) {
        return $relative;
    }

    $dir = dirname($abs);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    $png = null;
    foreach (['https', 'http'] as $scheme) {
        $url = $scheme . '://api.qrserver.com/v1/create-qr-code/?size=360x360&data=' . rawurlencode($verifyLink);
        $png = main_pdf_fetch_binary($url);
        if ($png && strlen($png) > 100) {
            break;
        }
    }

    return $png && file_put_contents($abs, $png, LOCK_EX) !== false ? $relative : null;
}

final class MainReceiptPdf
{
    private array $pages = [];
    private array $images = [];
    private int $currentPage = -1;
    private int $imageCounter = 0;

    public function addPage(): void
    {
        $this->pages[] = ['content' => '', 'images' => []];
        $this->currentPage = count($this->pages) - 1;
    }

    public function raw(string $command): void
    {
        $this->pages[$this->currentPage]['content'] .= $command . "\n";
    }

    public function fill(int $r, int $g, int $b): void
    {
        $this->raw(sprintf('%.3f %.3f %.3f rg', $r / 255, $g / 255, $b / 255));
    }

    public function stroke(int $r, int $g, int $b): void
    {
        $this->raw(sprintf('%.3f %.3f %.3f RG', $r / 255, $g / 255, $b / 255));
    }

    public function rect(float $x, float $y, float $w, float $h, bool $stroke = true, bool $fill = false): void
    {
        $op = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        $this->raw(sprintf('%.2f %.2f %.2f %.2f re %s', $x, $y, $w, $h, $op));
    }

    public function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->raw(sprintf('%.2f %.2f m %.2f %.2f l S', $x1, $y1, $x2, $y2));
    }

    public function text(float $x, float $y, float $size, string $text, bool $bold = false, int $r = 0, int $g = 0, int $b = 0): void
    {
        $font = $bold ? 'F2' : 'F1';
        $this->fill($r, $g, $b);
        $this->raw('BT /' . $font . ' ' . sprintf('%.2f', $size) . ' Tf ' . sprintf('%.2f %.2f', $x, $y) . ' Td (' . main_pdf_escape($text) . ') Tj ET');
    }

    public function wrap(float $x, float $y, float $size, string $text, int $maxChars = 80, float $lineHeight = 11, bool $bold = false, int $r = 0, int $g = 0, int $b = 0): float
    {
        $clean = main_pdf_clean($text);
        if ($clean === '') {
            $clean = '-';
        }
        $lines = explode("\n", wordwrap($clean, max(8, $maxChars), "\n", true));
        foreach ($lines as $line) {
            $this->text($x, $y, $size, trim($line), $bold, $r, $g, $b);
            $y -= $lineHeight;
        }
        return $y;
    }

    public function image(?string $relativePath, float $x, float $y, float $boxW, float $boxH): bool
    {
        $image = main_pdf_prepare_image($relativePath);
        if (!$image) {
            return false;
        }

        $this->imageCounter++;
        $name = 'Im' . $this->imageCounter;
        $ratio = min($boxW / $image['width'], $boxH / $image['height']);
        $w = $image['width'] * $ratio;
        $h = $image['height'] * $ratio;
        $dx = $x + (($boxW - $w) / 2);
        $dy = $y + (($boxH - $h) / 2);

        $this->images[$name] = $image;
        $this->pages[$this->currentPage]['images'][$name] = true;
        $this->raw(sprintf('q %.2f 0 0 %.2f %.2f %.2f cm /%s Do Q', $w, $h, $dx, $dy, $name));
        return true;
    }

    public function build(): string
    {
        $pageCount = count($this->pages);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>',
        ];

        $kids = [];
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (5 + ($i * 2)) . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $pageCount . ' >>';

        $imageStart = 5 + ($pageCount * 2);
        $imageIds = [];
        $imageIndex = 0;
        foreach ($this->images as $name => $image) {
            $imageIds[$name] = $imageStart + $imageIndex;
            $imageIndex++;
        }

        for ($i = 0; $i < $pageCount; $i++) {
            $pageObj = 5 + ($i * 2);
            $contentObj = 6 + ($i * 2);
            $xObject = '';
            foreach ($this->pages[$i]['images'] as $name => $_) {
                if (isset($imageIds[$name])) {
                    $xObject .= '/' . $name . ' ' . $imageIds[$name] . ' 0 R ';
                }
            }
            $resources = '<< /Font << /F1 3 0 R /F2 4 0 R >>' . ($xObject !== '' ? ' /XObject << ' . $xObject . ' >>' : '') . ' >>';
            $content = $this->pages[$i]['content'];
            $objects[$pageObj] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources ' . $resources . ' /Contents ' . $contentObj . ' 0 R >>';
            $objects[$contentObj] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
        }

        foreach ($this->images as $name => $image) {
            $data = file_get_contents($image['path']);
            if ($data === false) {
                $data = '';
            }
            $objects[$imageIds[$name]] = '<< /Type /XObject /Subtype /Image /Width ' . $image['width'] . ' /Height ' . $image['height'] . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($data) . " >>\nstream\n" . $data . "\nendstream";
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $object) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $object . "\nendobj\n";
        }

        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}

function main_pdf_section(MainReceiptPdf $pdf, float $y, string $title): void
{
    $pdf->text(42, $y, 10.5, strtoupper($title), true);
    $pdf->stroke(212, 175, 55);
    $pdf->line(42, $y - 5, 553, $y - 5);
}

function main_pdf_label(MainReceiptPdf $pdf, float $x, float $y, string $label, string $value, float $labelW = 88): void
{
    $pdf->text($x, $y, 8.4, $label, true, 42, 42, 42);
    $pdf->wrap($x + $labelW, $y, 8.4, $value, 38, 10);
}

function main_pdf_info_box(MainReceiptPdf $pdf, float $x, float $top, float $w, float $h, string $label, string $value): void
{
    $pdf->stroke(215, 215, 215);
    $pdf->rect($x, $top - $h, $w, $h);
    $pdf->text($x + 7, $top - 13, 7, strtoupper($label), true, 90, 90, 90);
    $pdf->wrap($x + 7, $top - 28, 8.7, $value, (int) max(14, floor($w / 5.2)), 9.5, true);
}

function main_pdf_table_row(MainReceiptPdf $pdf, float $x, float $y, array $widths, array $values, bool $bold = false, bool $dark = false): void
{
    $height = 20;
    $total = array_sum($widths);
    if ($dark) {
        $pdf->fill(17, 17, 17);
        $pdf->rect($x, $y - 5, $total, $height, false, true);
    }
    $pdf->stroke(210, 210, 210);
    $pdf->rect($x, $y - 5, $total, $height);

    $cursor = $x;
    foreach ($widths as $index => $width) {
        if ($index > 0) {
            $pdf->line($cursor, $y - 5, $cursor, $y - 5 + $height);
        }
        $color = $dark ? [212, 175, 55] : [0, 0, 0];
        $pdf->text($cursor + 5, $y + 2, 8.2, (string) ($values[$index] ?? ''), $bold, $color[0], $color[1], $color[2]);
        $cursor += $width;
    }
}

function main_pdf_draw_header(MainReceiptPdf $pdf, array $receipt, ?string $qrRel): void
{
    $pdf->stroke(25, 25, 25);
    $pdf->rect(28, 28, 539, 786);
    $pdf->stroke(212, 175, 55);
    $pdf->line(42, 804, 553, 804);
    $pdf->line(42, 695, 553, 695);

    if (!$pdf->image(main_pdf_text($receipt, 'logo_file', ''), 42, 738, 50, 50)) {
        $pdf->fill(5, 5, 5);
        $pdf->rect(42, 738, 50, 50, false, true);
        $pdf->text(53, 759, 18, strtoupper(initials(main_pdf_text($receipt, 'shop_name'))), true, 212, 175, 55);
    }
    $brandX = 105;

    $shopName = strtoupper(main_pdf_one_line(main_pdf_text($receipt, 'shop_name'), 28));
    $shopFont = strlen($shopName) > 22 ? 13.6 : 16.2;
    $pdf->text($brandX, 786, $shopFont, $shopName, true);
    $addrY = $pdf->wrap($brandX, 770, 8.1, main_pdf_one_line(main_pdf_text($receipt, 'shop_address', ''), 82), 40, 9.4, false, 70, 70, 70);
    $pdf->text($brandX, $addrY, 8.2, main_pdf_one_line('Phone: ' . main_pdf_text($receipt, 'shop_phone'), 38), false, 70, 70, 70);
    if (main_pdf_has_value($receipt, 'gst_number')) {
        $pdf->text($brandX, $addrY - 10.5, 8.2, main_pdf_one_line('GSTIN: ' . main_pdf_text($receipt, 'gst_number'), 38), true, 70, 70, 70);
    }

    $rightX = 324;
    $qrX = 492;
    $qrY = 724;
    $qrSize = 54;
    $code = main_pdf_one_line(main_pdf_text($receipt, 'verification_code'), 24);

    $pdf->text($rightX, 786, 13.2, 'CUSTOMER RECEIPT', true, 155, 116, 22);
    $pdf->text($rightX, 767, 8.3, 'Scan QR to verify this receipt', false, 70, 70, 70);
    $pdf->text($rightX, 746, 7.4, 'Verification Code', true, 90, 90, 90);
    $pdf->text($rightX, 733, 8.7, $code, true, 0, 0, 0);

    $pdf->stroke(205, 183, 114);
    $pdf->rect($qrX, $qrY, $qrSize, $qrSize);
    if (!$qrRel || !$pdf->image($qrRel, $qrX + 4, $qrY + 4, $qrSize - 8, $qrSize - 8)) {
        $pdf->fill(250, 248, 240);
        $pdf->rect($qrX + 4, $qrY + 4, $qrSize - 8, $qrSize - 8, false, true);
        $pdf->text($qrX + 16, $qrY + 31, 13, 'QR', true, 155, 116, 22);
        $pdf->text($qrX + 9, $qrY + 19, 6.8, 'VERIFY', true, 90, 90, 90);
    }
}

function build_main_receipt_pdf(array $receipt, string $verifyLink, array $documents, array $purchaseFiles): string
{
    $preparedBy = main_pdf_text($receipt, 'worker_name', 'Owner');
    if (strcasecmp($preparedBy, 'Owner ' . 'Admin') === 0 || $preparedBy === '-') {
        $preparedBy = 'Owner';
    }
    $status = strtoupper(main_pdf_text($receipt, 'status'));
    $qrRel = main_pdf_qr_relative($verifyLink, main_pdf_text($receipt, 'verification_code', ''));
    $netWeight = main_pdf_weight($receipt, 'net_weight');
    if ($netWeight === '-') {
        $netWeight = main_pdf_text($receipt, 'item_weight');
    }

    $imageProofs = [];
    $fileRows = [];
    if (main_pdf_has_value($receipt, 'customer_photo_file') && file_is_image_path($receipt['customer_photo_file'])) {
        $imageProofs[] = ['Customer Photo', (string) $receipt['customer_photo_file']];
    }
    foreach ($documents as $doc) {
        $title = trim((string) ($doc['document_type'] ?? 'Document')) ?: 'Document';
        $path = (string) ($doc['file_path'] ?? '');
        if ($path !== '' && file_is_image_path($path)) {
            $imageProofs[] = [$title, $path];
        } elseif ($path !== '') {
            $fileRows[] = $title . ' - ' . basename($path);
        }
    }
    foreach ($purchaseFiles as $file) {
        $type = (string) ($file['file_type'] ?? 'file');
        $path = (string) ($file['file_path'] ?? '');
        if ($type === 'worker_signature') {
            continue;
        }
        if ($path !== '' && file_is_image_path($path)) {
            $imageProofs[] = [ucwords(str_replace('_', ' ', $type)), $path];
        } elseif ($path !== '') {
            $fileRows[] = ucwords(str_replace('_', ' ', $type)) . ' - ' . basename($path);
        }
    }
    if (main_pdf_has_value($receipt, 'seller_signature_file') && file_is_image_path($receipt['seller_signature_file'])) {
        $imageProofs[] = ['Customer Digital Signature', (string) $receipt['seller_signature_file']];
    }

    $pdf = new MainReceiptPdf();
    $pdf->addPage();
    main_pdf_draw_header($pdf, $receipt, $qrRel);

    $metaTop = 685;
    $metaW = 127.75;
    main_pdf_info_box($pdf, 42, $metaTop, $metaW, 42, 'Receipt No', main_pdf_text($receipt, 'receipt_no'));
    main_pdf_info_box($pdf, 42 + $metaW, $metaTop, $metaW, 42, 'Date', main_pdf_text($receipt, 'purchase_date'));
    main_pdf_info_box($pdf, 42 + ($metaW * 2), $metaTop, $metaW, 42, 'Status', $status);
    main_pdf_info_box($pdf, 42 + ($metaW * 3), $metaTop, $metaW, 42, 'Prepared By', $preparedBy);

    main_pdf_section($pdf, 622, 'Customer / KYC Details');
    main_pdf_label($pdf, 42, 603, 'Customer Code:', main_pdf_text($receipt, 'customer_code'));
    main_pdf_label($pdf, 305, 603, 'Name:', main_pdf_text($receipt, 'full_name'));
    main_pdf_label($pdf, 42, 583, 'Mobile:', main_pdf_text($receipt, 'mobile'));
    main_pdf_label($pdf, 305, 583, 'Gender:', main_pdf_text($receipt, 'gender'));
    main_pdf_label($pdf, 42, 563, 'ID Proof:', main_pdf_text($receipt, 'id_type_1'));
    main_pdf_label($pdf, 305, 563, 'Second ID:', main_pdf_text($receipt, 'id_type_2'));
    $pdf->text(42, 540, 8.4, 'Address:', true, 42, 42, 42);
    $pdf->wrap(130, 540, 8.4, main_pdf_text($receipt, 'customer_address'), 86, 10);

    main_pdf_section($pdf, 505, 'Gold Item Details');
    main_pdf_table_row($pdf, 42, 483, [130, 260, 121], ['Item', 'Description', 'Net Weight'], true, true);
    main_pdf_table_row($pdf, 42, 461, [130, 260, 121], [
        main_pdf_text($receipt, 'item_type'),
        main_pdf_text($receipt, 'item_description'),
        $netWeight,
    ]);

    main_pdf_section($pdf, 424, 'Net Amount Paid');
    $rowY = 402;
    main_pdf_table_row($pdf, 42, $rowY, [255, 256], ['NET AMOUNT PAID', money_inr($receipt['total_amount'] ?? 0)], true, true);
    $rowY -= 34;

    $declarationY = max(190, $rowY);
    main_pdf_section($pdf, $declarationY, 'Customer Declaration');
    $declaration = main_pdf_text($receipt, 'declaration_text', main_pdf_text($receipt, 'terms_text'));
    $pdf->stroke(205, 183, 114);
    $pdf->rect(42, $declarationY - 72, 511, 52);
    $pdf->wrap(50, $declarationY - 38, 8.2, $declaration, 108, 10);

    if (main_pdf_has_value($receipt, 'seller_signature_file')) {
        $pdf->image((string) $receipt['seller_signature_file'], 75, 118, 120, 42);
    }
    if (main_pdf_has_value($receipt, 'signature_file')) {
        $pdf->image((string) $receipt['signature_file'], 390, 124, 90, 34);
    }
    if (main_pdf_has_value($receipt, 'seal_file')) {
        $pdf->image((string) $receipt['seal_file'], 497, 118, 44, 44);
    }
    $pdf->stroke(0, 0, 0);
    $pdf->line(50, 112, 230, 112);
    $pdf->line(360, 112, 540, 112);
    $pdf->text(94, 96, 8, 'Customer Signature');
    $pdf->text(402, 96, 8, 'Authorized Signatory');
    $pdf->text(42, 56, 7.4, 'Verification: ' . $verifyLink, false, 100, 100, 100);

    if ($imageProofs || $fileRows) {
        $pdf->addPage();
        $pdf->stroke(25, 25, 25);
        $pdf->rect(28, 28, 539, 786);
        $pdf->stroke(212, 175, 55);
        $pdf->line(42, 804, 553, 804);
        $pdf->text(42, 785, 16, 'PROOF ANNEXURE', true, 155, 116, 22);
        $pdf->text(42, 768, 8.5, 'Receipt No: ' . main_pdf_text($receipt, 'receipt_no'), true);
        $pdf->text(250, 768, 8.5, 'Verification: ' . main_pdf_text($receipt, 'verification_code'), true);
        if ($qrRel) {
            $pdf->image($qrRel, 498, 748, 42, 42);
        }

        $xPositions = [48, 310];
        $y = 590;
        $boxW = 220;
        $boxH = 125;
        $index = 0;
        foreach ($imageProofs as [$title, $path]) {
            if ($index > 0 && $index % 6 === 0) {
                $pdf->addPage();
                $pdf->stroke(25, 25, 25);
                $pdf->rect(28, 28, 539, 786);
                $pdf->text(42, 785, 16, 'PROOF ANNEXURE CONTINUED', true, 155, 116, 22);
                $y = 590;
            }
            $column = $index % 2;
            if ($index > 0 && $column === 0) {
                $y -= 170;
            }
            $x = $xPositions[$column];
            $pdf->text($x, $y + $boxH + 10, 9, $title, true);
            $pdf->stroke(210, 210, 210);
            $pdf->rect($x, $y, $boxW, $boxH);
            $pdf->image($path, $x + 6, $y + 8, $boxW - 12, $boxH - 16);
            $index++;
        }

        if ($fileRows) {
            $listY = $index > 0 ? max(80, $y - 38) : 700;
            main_pdf_section($pdf, $listY, 'Uploaded PDF / File Records');
            $listY -= 22;
            foreach (array_slice($fileRows, 0, 14) as $row) {
                $pdf->wrap(48, $listY, 8.2, '- ' . $row, 104, 9.5);
                $listY -= 18;
            }
        }
    }

    return $pdf->build();
}
