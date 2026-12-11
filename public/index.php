<?php

// Serve public assets when this front controller is used as the PHP CLI router.
if (PHP_SAPI === 'cli-server') {
    $requestPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '');
    $publicRoot = realpath(__DIR__);
    $assetPath = realpath(__DIR__.$requestPath);
    if ($assetPath !== false
        && str_starts_with($assetPath, $publicRoot.DIRECTORY_SEPARATOR)
        && is_file($assetPath)
        && in_array(strtolower(pathinfo($assetPath, PATHINFO_EXTENSION)), [
            'css', 'js', 'json', 'geojson', 'svg', 'png', 'jpg', 'jpeg',
            'webp', 'gif', 'ico', 'woff', 'woff2', 'ttf', 'map',
        ], true)) {
        return false;
    }
}
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());

