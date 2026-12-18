<?php
/**
 * Vercel Serverless PHP Entrypoint for Craft CMS 5.
 *
 * Routes runtime storage to /tmp on Vercel's read-only filesystem
 * while booting the standard Craft CMS web application.
 */

if (getenv('VERCEL')) {
    $storagePath = '/tmp/craft-storage';
    if (!is_dir($storagePath . '/runtime')) {
        @mkdir($storagePath . '/runtime', 0775, true);
    }
    if (!is_dir($storagePath . '/logs')) {
        @mkdir($storagePath . '/logs', 0775, true);
    }
    define('CRAFT_STORAGE_PATH', $storagePath);

    if (!getenv('PRIMARY_SITE_URL') && getenv('VERCEL_URL')) {
        $url = 'https://' . getenv('VERCEL_URL');
        putenv("PRIMARY_SITE_URL={$url}");
        $_ENV['PRIMARY_SITE_URL'] = $url;
    }
}

// Load shared Craft bootstrap
require dirname(__DIR__) . '/bootstrap.php';

// Load and run Craft
/** @var craft\web\Application $app */
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/web.php';
$app->run();
