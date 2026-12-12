<?php

/*
 * index.php khusus hosting cPanel.
 * Kode aplikasi ada di ~/tpaq-app (di luar public_html, tidak bisa dibuka dari web).
 * Folder ini (public_html) hanya berisi isi folder public.
 */

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$base = __DIR__.'/../tpaq-app';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
