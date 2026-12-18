<?php
/**
 * Database Configuration
 *
 * @see \craft\config\DbConfig
 * @link https://craftcms.com/docs/5.x/reference/config/db.html
 */

use craft\helpers\App;

return [
    'driver' => App::env('CRAFT_DB_DRIVER') ?: 'pgsql',
    'server' => App::env('CRAFT_DB_SERVER') ?: '127.0.0.1',
    'port' => App::env('CRAFT_DB_PORT') ?: '5432',
    'database' => App::env('CRAFT_DB_DATABASE') ?: 'meridian_legal',
    'user' => App::env('CRAFT_DB_USER') ?: 'mac',
    'password' => App::env('CRAFT_DB_PASSWORD') ?: '',
    'schema' => App::env('CRAFT_DB_SCHEMA') ?: 'public',
    'tablePrefix' => App::env('CRAFT_DB_TABLE_PREFIX') ?: '',
    'charset' => 'utf8',
];
