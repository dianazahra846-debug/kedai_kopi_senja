<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
// Jika maintenance aktif, tampilkan respons pemeliharaan sebelum memuat aplikasi.
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
// Muat class aplikasi dan dependency pihak ketiga melalui autoloader Composer.
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
// Siapkan Laravel, tangkap request HTTP, lalu serahkan ke kernel aplikasi.
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
