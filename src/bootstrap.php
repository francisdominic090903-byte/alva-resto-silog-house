<?php

declare(strict_types=1);

use App\Config\Database;
use App\Config\Env;
use App\Core\Csrf;
use App\Core\PgSessionHandler;

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/vendor/autoload.php';

Env::load(APP_ROOT);

date_default_timezone_set('Asia/Manila');

$isDebug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
ini_set('display_errors', $isDebug ? '1' : '0');
error_reporting($isDebug ? E_ALL : (E_ALL & ~E_DEPRECATED));

if (PHP_SAPI !== 'cli') {
    set_exception_handler(static function (\Throwable $e) use ($isDebug): void {
        error_log('[AlvaResto Uncaught] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
        }
        if ($isDebug) {
            echo '<pre>' . e($e->getMessage() . "\n" . $e->getTraceAsString()) . '</pre>';
        } else {
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Something went wrong | Alva Resto</title></head>'
                . '<body style="font-family:Inter,system-ui,sans-serif;background:#FAF5EB;color:#2C1A12;padding:48px;text-align:center;">'
                . '<h1>Something went wrong</h1><p>Please try again in a moment or call Alva Resto at 0997 612 3892.</p>'
                . '<p><a href="/" style="color:#92400E;font-weight:700;">Return to Home</a></p></body></html>';
        }
        exit(1);
    });

    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
        header('Cache-Control: private, no-cache');
        if (is_https()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

$GLOBALS['app_db_error'] = null;
$GLOBALS['app_session_driver'] = 'files';

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    session_cache_limiter('');
    session_name('alva_resto_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (Database::isConfigured()) {
        try {
            $pdo = Database::getConnection();
            $handler = new PgSessionHandler($pdo);
            session_set_save_handler($handler, true);
            $GLOBALS['app_session_driver'] = 'pgsql';
        } catch (\Throwable $e) {
            $GLOBALS['app_db_error'] = $e->getMessage();
            error_log('[AlvaResto Bootstrap] PostgreSQL session handler fallback: ' . $e->getMessage());
        }
    }

    session_start();
    Csrf::token();
}
