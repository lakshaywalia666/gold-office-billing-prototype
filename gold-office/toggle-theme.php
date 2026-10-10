<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

require_login();
$_SESSION['theme_mode'] = ($_SESSION['theme_mode'] ?? 'light') === 'dark' ? 'light' : 'dark';
$back = $_SERVER['HTTP_REFERER'] ?? url('dashboard.php');
header('Location: ' . $back);
exit;
