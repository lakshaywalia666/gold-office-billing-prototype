<?php
declare(strict_types=1);

require_once __DIR__ . '/layout.php';

$user = current_user();
if ($user) {
    redirect($user['role'] === 'owner_admin' ? 'dashboard.php' : 'bills/create.php');
}

$login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $login = post_string('login');
    $password = post_string('password');

    try {
        $stmt = db()->prepare(
            "SELECT u.*, s.status AS shop_status
             FROM users u
             LEFT JOIN shops s ON s.id = u.shop_id
             WHERE u.login_id = ? OR u.email = ? OR u.phone = ?
             LIMIT 1"
        );
        $stmt->execute([$login, $login, $login]);
        $found = $stmt->fetch();

        $storedPassword = (string) ($found['password'] ?? '');
        $passwordOk = $found && password_verify($password, $storedPassword);

        if (!$found || !$passwordOk) {
            flash('Invalid login or password.', 'error');
        } elseif ($found['status'] !== 'active') {
            flash('This user is blocked.', 'error');
        } elseif ($found['role'] === 'worker' && $found['shop_status'] !== 'active') {
            flash('This worker shop is blocked.', 'error');
        } else {
            login_user($found);
            try {
                db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([(int) $found['id']]);
            } catch (Throwable $e) {
                error_log('Last login update failed: ' . $e->getMessage());
            }
            try {
                audit_log('login', 'User logged in', $found['shop_id'] ? (int) $found['shop_id'] : null);
            } catch (Throwable $e) {
                error_log('Login audit failed: ' . $e->getMessage());
            }
            redirect($found['role'] === 'owner_admin' ? 'dashboard.php' : 'bills/create.php');
        }
    } catch (Throwable $e) {
        error_log('Login failed: ' . $e->getMessage());
        flash('Login could not be completed. Please check the app setup and try again.', 'error');
    }
}

layout_header('Login');
?>
<section class="grid two" style="align-items:center; min-height:70vh;">
    <div>
        <h1 class="page-title">CASH ON GOLD</h1>
        <p class="muted">Professional gold purchase records and receipts.</p>
    </div>
    <form class="card stack" method="post" autocomplete="on">
        <?= csrf_field() ?>
        <h2>Login</h2>
        <label>
            Login ID, phone, or email
            <input name="login" value="<?= e($login) ?>" required autofocus>
        </label>
        <label>
            Password
            <input type="password" name="password" required>
        </label>
        <button class="primary" type="submit">Login</button>
    </form>
</section>
<?php layout_footer(); ?>
