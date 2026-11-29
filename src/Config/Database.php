<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    public static function isConfigured(): bool
    {
        $url = env('DATABASE_URL');
        if ($url === null || trim($url) === '') {
            return false;
        }
        return !str_contains($url, 'YOUR_PROJECT_REF') && !str_contains($url, 'YOUR_DB_PASSWORD');
    }

    public static function getConnection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $databaseUrl = env('DATABASE_URL');
        if ($databaseUrl === null || trim($databaseUrl) === '') {
            throw new RuntimeException('DATABASE_URL environment variable is not set.');
        }

        $parts = parse_url($databaseUrl);
        if ($parts === false || empty($parts['host'])) {
            throw new RuntimeException('DATABASE_URL format is invalid.');
        }

        $host = $parts['host'];
        $port = isset($parts['port']) ? (int) $parts['port'] : 5432;
        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : 'postgres';
        if ($dbname === '') {
            $dbname = 'postgres';
        }

        $user = isset($parts['user']) ? rawurldecode($parts['user']) : '';
        $pass = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';

        $queryParams = [];
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $queryParams);
        }

        $sslMode = isset($queryParams['sslmode']) && is_string($queryParams['sslmode'])
            ? $queryParams['sslmode']
            : 'require';

        $dsn = sprintf(
            'pgsql:host=%s;port=%d;dbname=%s;sslmode=%s',
            $host,
            $port,
            $dbname,
            $sslMode
        );

        try {
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 8,
            ]);
        } catch (\PDOException $e) {
            // Never expose credentials, hostnames, or raw connection strings to callers.
            error_log('[AlvaResto Database] ' . $e->getMessage());
            throw new RuntimeException('Database connection failed.');
        }

        self::$instance = $pdo;
        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
