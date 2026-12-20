<?php
declare(strict_types=1);

date_default_timezone_set('America/Chicago');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('PUBLIC_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'public');

require_once __DIR__ . '/store.php';
require_once __DIR__ . '/psych.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/ai.php';
require_once __DIR__ . '/layout.php';

store_ensure();
