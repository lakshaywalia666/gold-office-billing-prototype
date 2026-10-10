<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

require_login();
redirect('bills/receipt.php', ['id' => get_int('id')]);
