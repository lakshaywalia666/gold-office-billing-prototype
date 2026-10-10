<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_login();
$id = get_int('id') ?: post_int('id');

$stmt = db()->prepare('SELECT * FROM clients WHERE id = ?');
$stmt->execute([$id]);
$client = $stmt->fetch();
if (!$client) {
    http_response_code(404);
    exit('Customer not found.');
}
require_shop_access((int) $client['shop_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $count = db()->prepare('SELECT COUNT(*) FROM gold_purchases WHERE client_id = ? AND shop_id = ?');
    $count->execute([$id, (int) $client['shop_id']]);
    if ((int) $count->fetchColumn() > 0) {
        flash('This customer has bills and cannot be deleted.', 'error');
        redirect('customers/view.php', ['id' => $id]);
    }

    db()->prepare('DELETE FROM client_documents WHERE client_id = ? AND shop_id = ?')->execute([$id, (int) $client['shop_id']]);
    db()->prepare('DELETE FROM clients WHERE id = ? AND shop_id = ?')->execute([$id, (int) $client['shop_id']]);
    audit_log('delete_customer', 'Deleted customer #' . $id, (int) $client['shop_id']);
    flash('Customer deleted.');
    redirect('customers/index.php');
}

layout_header('Delete Customer');
?>
<h1 class="page-title">Delete Customer</h1>
<section class="card stack">
    <p>Delete customer <strong><?= e($client['full_name']) ?></strong>?</p>
    <p class="muted">Customers with bills are protected and cannot be deleted.</p>
    <form method="post" class="row">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="danger" type="submit">Delete Customer</button>
        <a class="btn" href="<?= e(url('customers/view.php', ['id' => $id])) ?>">Cancel</a>
    </form>
</section>
<?php layout_footer(); ?>
