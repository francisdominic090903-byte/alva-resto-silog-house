<?php

declare(strict_types=1);

use App\Config\Database;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\OrderController;
use App\Controllers\PublicController;
use App\Core\Router;

// Allow PHP's built-in development server (`php -S 127.0.0.1:8000 -t public api/index.php`)
// to serve static files from public/ safely while routing everything else here.
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (is_string($reqPath) && $reqPath !== '/' && $reqPath !== '') {
        $publicDir = realpath(dirname(__DIR__) . '/public');
        $candidate = realpath(dirname(__DIR__) . '/public' . $reqPath);
        if (
            $publicDir !== false
            && $candidate !== false
            && str_starts_with($candidate, $publicDir . DIRECTORY_SEPARATOR)
            && is_file($candidate)
        ) {
            return false;
        }
    }
}

require_once dirname(__DIR__) . '/src/bootstrap.php';

$router = new Router();
$publicController = new PublicController();
$authController = new AuthController();
$cartController = new CartController();
$orderController = new OrderController();
$adminController = new AdminController();

// Public Promotional & Dynamic Menu Routes (Phase 2)
$router->get('/', static fn () => $publicController->home());
$router->get('/about', static fn () => $publicController->about());
$router->get('/menu', static fn () => $publicController->menu());
$router->get('/gallery', static fn () => $publicController->gallery());
$router->get('/contact', static fn () => $publicController->contact());
$router->post('/contact', static fn () => $publicController->submitContact());

// Customer Authentication Routes (Phase 3A)
$router->get('/register', static fn () => $authController->showRegister());
$router->post('/register', static fn () => $authController->register());
$router->get('/signup', static fn () => $authController->showRegister());
$router->post('/signup', static fn () => $authController->register());
$router->get('/login', static fn () => $authController->showLogin());
$router->post('/login', static fn () => $authController->login());
$router->post('/logout', static fn () => $authController->logout());

// Cart & Checkout Routes (Phase 3A)
$router->get('/cart', static fn () => $cartController->index());
$router->post('/cart/add', static fn () => $cartController->add());
$router->post('/cart/update', static fn () => $cartController->update());
$router->post('/cart/remove', static fn () => $cartController->remove());
$router->post('/cart/clear', static fn () => $cartController->clear());
$router->post('/checkout', static fn () => $orderController->checkout());

// Customer Order History & Cancellation Routes (Phase 3A)
$router->get('/orders', static fn () => $orderController->index());
$router->post('/orders/cancel', static fn () => $orderController->cancel());

// Admin Panel Routes (Phase 3B)
$router->get('/admin', static fn () => $adminController->dashboard());
$router->get('/admin/menu', static fn () => $adminController->menu());
$router->post('/admin/menu/create', static fn () => $adminController->createMenu());
$router->post('/admin/menu/update', static fn () => $adminController->updateMenu());
$router->post('/admin/menu/toggle', static fn () => $adminController->toggleMenu());
$router->post('/admin/menu/delete', static fn () => $adminController->deleteMenu());
$router->get('/admin/orders', static fn () => $adminController->orders());
$router->post('/admin/orders/status', static fn () => $adminController->updateOrderStatus());
$router->get('/admin/promotions', static fn () => $adminController->promotions());
$router->post('/admin/promotions/create', static fn () => $adminController->createPromotion());
$router->post('/admin/promotions/update', static fn () => $adminController->updatePromotion());
$router->post('/admin/promotions/toggle', static fn () => $adminController->togglePromotion());
$router->post('/admin/promotions/delete', static fn () => $adminController->deletePromotion());
$router->get('/admin/emails', static fn () => $adminController->emails());
$router->post('/admin/emails/send', static fn () => $adminController->sendEmail());
$router->get('/admin/logs', static fn () => $adminController->logs());

// System Health Endpoint (redacted in production for unauthenticated callers)
$router->get('/health', static function (): void {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, private');

    $isDebug = filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN);
    $showDetails = $isDebug || \App\Core\Auth::isAdmin();

    $requiredTables = [
        'users',
        'php_sessions',
        'menu_items',
        'promotions',
        'orders',
        'order_items',
        'menu_search_logs',
        'activity_logs',
    ];

    $dbConfigured = Database::isConfigured();
    $dbConnected = false;
    $tablesFound = [];
    $missingTables = $requiredTables;
    $sessionLastActivityType = null;
    $dbError = $GLOBALS['app_db_error'] ?? null;

    if ($dbConfigured && $dbError === null) {
        try {
            $pdo = Database::getConnection();
            $pingStmt = $pdo->prepare('SELECT 1');
            $pingStmt->execute();
            $pingStmt->fetchColumn();
            $dbConnected = true;

            if ($showDetails) {
                $placeholders = implode(',', array_fill(0, count($requiredTables), '?'));
                $stmt = $pdo->prepare(
                    "SELECT table_name
                     FROM information_schema.tables
                     WHERE table_schema = 'public'
                       AND table_name IN ({$placeholders})
                     ORDER BY table_name"
                );
                $stmt->execute($requiredTables);
                $tablesFound = $stmt->fetchAll(\PDO::FETCH_COLUMN);
                $missingTables = array_values(array_diff($requiredTables, $tablesFound));

                $colStmt = $pdo->prepare(
                    "SELECT data_type
                     FROM information_schema.columns
                     WHERE table_schema = 'public'
                       AND table_name = 'php_sessions'
                       AND column_name = 'last_activity'
                     LIMIT 1"
                );
                $colStmt->execute();
                $colType = $colStmt->fetchColumn();
                $sessionLastActivityType = is_string($colType) ? $colType : null;
            } else {
                $missingTables = [];
            }
        } catch (\Throwable $e) {
            $dbError = $e->getMessage();
        }
    }

    $status = ($dbConnected && empty($missingTables)) ? 'ok' : ($dbConfigured ? 'degraded' : 'pending_env');
    if ($status !== 'ok' && !$isDebug) {
        http_response_code(503);
    }

    if (!$showDetails) {
        echo json_encode(['status' => $status], JSON_UNESCAPED_SLASHES);
        return;
    }

    $visits = (int) ($_SESSION['_health_visits'] ?? 0) + 1;
    $_SESSION['_health_visits'] = $visits;
    $publicDbError = ($dbError !== null && !$isDebug) ? 'Database unavailable' : $dbError;

    echo json_encode([
        'status' => $status,
        'app' => env('APP_NAME', 'Alva Resto Silog House'),
        'php_version' => PHP_VERSION,
        'extensions' => [
            'pdo_pgsql' => extension_loaded('pdo_pgsql'),
            'openssl' => extension_loaded('openssl'),
            'mbstring' => extension_loaded('mbstring'),
            'curl' => extension_loaded('curl'),
        ],
        'database' => [
            'configured' => $dbConfigured,
            'connected' => $dbConnected,
            'tables_found' => $tablesFound,
            'missing_tables' => $missingTables,
            'php_sessions_last_activity_type' => $sessionLastActivityType,
            'error' => $publicDbError,
        ],
        'session' => [
            'driver' => $GLOBALS['app_session_driver'] ?? 'files',
            'id_present' => session_id() !== '',
            'visit_count' => $visits,
        ],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
});

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
