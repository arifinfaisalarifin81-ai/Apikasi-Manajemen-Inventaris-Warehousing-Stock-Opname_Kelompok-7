<?php

// Siapkan struktur folder writable di /tmp
$storageDirs = [
    '/tmp/storage/app',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/framework/views',
    '/tmp/storage/logs',
];

foreach ($storageDirs as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Arahkan cache & log aman tanpa bocor ke output HTTP
$_ENV['VIEW_COMPILED_PATH'] = $_SERVER['VIEW_COMPILED_PATH'] = '/tmp/storage/framework/views';
$_ENV['APP_SERVICES_CACHE'] = $_SERVER['APP_SERVICES_CACHE'] = '/tmp/storage/framework/services.php';
$_ENV['APP_PACKAGES_CACHE'] = $_SERVER['APP_PACKAGES_CACHE'] = '/tmp/storage/framework/packages.php';
$_ENV['APP_CONFIG_CACHE']   = $_SERVER['APP_CONFIG_CACHE']   = '/tmp/storage/framework/config.php';
$_ENV['APP_ROUTES_CACHE']   = $_SERVER['APP_ROUTES_CACHE']   = '/tmp/storage/framework/routes.php';
$_ENV['LOG_CHANNEL']        = $_SERVER['LOG_CHANNEL']        = 'errorlog';

// Mencegah Symfony/Laravel memotong prefix "/api" dari URL masuk
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';
$_SERVER['SCRIPT_NAME']     = '/index.php';

require __DIR__ . '/../public/index.php';