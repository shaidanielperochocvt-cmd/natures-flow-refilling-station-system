<?php
/**
 * Application configuration. Set the DB_* environment variables in your web server,
 * or update the defaults below for a local XAMPP installation.
 */
return [
    'app_name' => "Nature's Flow Water Refilling Station",
    'base_url' => rtrim(getenv('APP_BASE_URL') ?: '', '/'),
    'timezone' => 'Asia/Manila',
    'db' => [
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '3306',
        'database' => getenv('DB_NAME') ?: 'natures_flow',
        'username' => getenv('DB_USER') ?: 'root',
        'password' => getenv('DB_PASS') ?: '',
        'charset' => 'utf8mb4',
    ],
];
