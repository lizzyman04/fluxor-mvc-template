<?php

require_once __DIR__ . '/bootstrap.php';

$adapterMap = [
    'mysql' => 'mysql',
    'pgsql' => 'pgsql',
    'sqlite' => 'sqlite',
    'sqlsrv' => 'sqlsrv',
];

$connection = env('DB_CONNECTION', 'mysql');
$adapter = $adapterMap[$connection] ?? 'mysql';

$connectionConfig = match ($adapter) {
    'sqlite' => [
        'adapter' => 'sqlite',
        'name' => env('DB_DATABASE', base_path('db/database.sqlite')),
        // Phinx appends '.sqlite3' unless the suffix is cleared, which would
        // migrate a different file than the one Cycle opens (see connection.php).
        'suffix' => '',
    ],
    default => [
        'adapter' => $adapter,
        'host' => env('DB_HOST', '127.0.0.1'),
        'name' => env('DB_DATABASE', 'fluxor_db'),
        'user' => env('DB_USERNAME', 'root'),
        'pass' => env('DB_PASSWORD', ''),
        'port' => (int) env('DB_PORT', 3306),
        'charset' => 'utf8mb4',
    ],
};

return [
    'paths' => [
        'migrations' => 'db/migrations',
        'seeds' => 'db/seeders',
    ],
    'environments' => [
        'default_migration_table' => 'phinx_migrations',
        'default_environment' => 'default',
        'default' => $connectionConfig,
    ],
    'version_order' => 'creation',
];
