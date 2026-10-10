<?php
declare(strict_types=1);

require_once __DIR__ . '/../layout.php';

require_owner();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $dir = PRIVATE_PATH . '/backups';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $relative = 'backups/cash-on-gold-backup-' . date('Ymd-His') . '.sql';
    file_put_contents(PRIVATE_PATH . '/' . $relative, export_database_sql(), LOCK_EX);
    audit_log('database_backup', 'Created ' . $relative);
    flash('Backup created.');
    redirect('owner/backup.php');
}

$files = glob(PRIVATE_PATH . '/backups/*.sql') ?: [];
rsort($files);

layout_header('Backup');
?>
<h1 class="page-title">Backup</h1>
<section class="card stack">
    <p class="muted">Backups are saved in private storage and can only be downloaded by the owner.</p>
    <form method="post">
        <?= csrf_field() ?>
        <button class="primary" type="submit">Create Backup</button>
    </form>
</section>

<section class="card" style="margin-top:16px;">
    <h2>Backup Files</h2>
    <div class="stack">
        <?php foreach ($files as $file): ?>
            <?php $relative = 'backups/' . basename($file); ?>
            <a class="btn" href="<?= e(file_url($relative)) ?>"><?= e(basename($file)) ?></a>
        <?php endforeach; ?>
        <?php if (!$files): ?><p class="muted">No backups yet.</p><?php endif; ?>
    </div>
</section>
<?php layout_footer(); ?>
