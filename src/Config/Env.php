<?php

declare(strict_types=1);

namespace App\Config;

use Dotenv\Dotenv;

final class Env
{
    private static bool $loaded = false;

    public static function load(string $rootPath): void
    {
        if (self::$loaded) {
            return;
        }

        if (class_exists(Dotenv::class) && is_file($rootPath . '/.env')) {
            $dotenv = Dotenv::createImmutable($rootPath);
            $dotenv->safeLoad();
        }

        self::$loaded = true;
    }
}
