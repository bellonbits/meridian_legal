<?php
/**
 * Database Configuration
 *
 * Supports explicit CRAFT_DB_* variables as well as standard
 * DATABASE_URL / POSTGRES_URL connection strings (Vercel / Neon / Supabase).
 *
 * @see \craft\config\DbConfig
 * @link https://craftcms.com/docs/5.x/reference/config/db.html
 */

use craft\helpers\App;

$dsnUrl = App::env('DATABASE_URL') ?: App::env('POSTGRES_URL') ?: App::env('POSTGRES_PRISMA_URL');

if ($dsnUrl) {
    $parts = parse_url($dsnUrl);
    $port = (string) ($parts['port'] ?? 5432);
    $config = [
        'driver' => 'pgsql',
        'server' => $parts['host'] ?? '127.0.0.1',
        'port' => $port,
        'database' => isset($parts['path']) ? ltrim($parts['path'], '/') : 'meridian_legal',
        'user' => isset($parts['user']) ? rawurldecode($parts['user']) : 'postgres',
        'password' => isset($parts['pass']) ? rawurldecode($parts['pass']) : '',
        'schema' => App::env('CRAFT_DB_SCHEMA') ?: 'public',
        'tablePrefix' => App::env('CRAFT_DB_TABLE_PREFIX') ?: '',
        'charset' => 'utf8',
    ];

    if ($port === '6543') {
        $config['attributes'] = [
            PDO::ATTR_EMULATE_PREPARES => true,
        ];
    }

    return $config;
}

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
