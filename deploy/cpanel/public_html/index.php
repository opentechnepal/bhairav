<?php

/**
 * cPanel layout B: Laravel app lives NEXT TO public_html (not inside it).
 *
 * Example on server:
 *   /home/username/nepalshop/     ← extract the zip here (app root)
 *   /home/username/public_html/   ← copy THIS file + .htaccess from this folder
 *
 * If your folder name is not "nepalshop", change $laravelFolder below.
 */
$laravelFolder = 'nepalshop';
$laravelBase = dirname(__DIR__).'/'.$laravelFolder;

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

if (file_exists($maintenance = $laravelBase.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $laravelBase.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $laravelBase.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
