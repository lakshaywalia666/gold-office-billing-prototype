<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

audit_log('logout', 'User logged out', current_shop_id());
logout_user();
redirect('index.php');
