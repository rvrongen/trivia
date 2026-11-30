<?php
declare(strict_types=1);

/**
 * Configuratie voor Trivia.
 *
 * Alle waarden kunnen via omgevingsvariabelen worden gezet (aanbevolen),
 * bijvoorbeeld in Apache/nginx of via export in de shell:
 *   DB_DRIVER=mysql DB_HOST=127.0.0.1 DB_NAME=trivia DB_USER=trivia ...
 *
 * Zonder omgevingsvariabelen worden de standaardwaarden hieronder gebruikt.
 */

function trivia_config(): array
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }

    $env = static function (string $key, string $default): string {
        $value = getenv($key);
        return ($value === false || $value === '') ? $default : $value;
    };

    $config = [
        'driver'         => strtolower($env('DB_DRIVER', 'mysql')),
        'host'           => $env('DB_HOST', '127.0.0.1'),
        'port'           => $env('DB_PORT', '3306'),
        'database'       => $env('DB_NAME', 'trivia'),
        'user'           => $env('DB_USER', 'trivia'),
        'password'       => $env('DB_PASSWORD', ''),
        'sqlite_path'    => $env('DB_SQLITE_PATH', sys_get_temp_dir() . '/trivia.sqlite'),
        'admin_password' => $env('ADMIN_PASSWORD', 'trivia-admin'),
    ];

    return $config;
}
