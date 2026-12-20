<?php
declare(strict_types=1);

// Copy this file to config.php and fill in the MySQL and Google details.
// config.php stays on the server and is not stored in GitHub.
return [
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'samc',
        'user' => 'samc',
        'pass' => 'change-me',
        'charset' => 'utf8mb4',
    ],
    'google' => [
        'client_id' => '',
        'client_secret' => '',
        // Leave blank to detect the current site automatically.
        // Live example: https://tarpsamc.com/public/oauth.php
        // Local example: http://127.0.0.1:8080/oauth.php
        // Google Cloud also needs Authorized JavaScript origins:
        // https://tarpsamc.com
        // http://127.0.0.1:8080
        'redirect_uri' => '',
    ],
];
