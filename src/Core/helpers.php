<?php

declare(strict_types=1);

use App\Core\Csrf;

/**
 * Escape string safely for HTML and email templates.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Retrieve environment variable with fallback default.
 */
function env(string $key, ?string $default = null): ?string
{
    $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
    if ($value === false || $value === null || $value === '') {
        return $default;
    }
    return (string) $value;
}

/**
 * Format currency in Philippine Peso (₱).
 */
function format_php(float|int|string $amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

/**
 * Detect whether the current request arrived over HTTPS (direct or proxied by Vercel).
 */
function is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
        $firstProto = strtolower(trim(explode(',', (string) $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        if ($firstProto === 'https') {
            return true;
        }
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
}

/**
 * Resolve client IP address safely behind proxies (preferring Vercel headers).
 */
function client_ip(): string
{
    foreach (['HTTP_X_VERCEL_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR'] as $header) {
        $raw = $_SERVER[$header] ?? '';
        if (is_string($raw) && $raw !== '') {
            $candidate = trim(explode(',', $raw)[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
    }
    $remote = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($remote, FILTER_VALIDATE_IP) ? (string) $remote : '0.0.0.0';
}

/**
 * Send an HTTP redirect and terminate execution.
 */
function redirect(string $path, int $status = 302): never
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    header('Location: ' . $path, true, $status);
    exit;
}

/**
 * Store a flash notification in the session.
 *
 * @param array{label: string, href: string}|null $action
 */
function flash(string $type, string $message, ?array $action = null): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $entry = [
        'type' => $type,
        'message' => $message,
    ];
    if (
        $action !== null
        && isset($action['label'], $action['href'])
        && is_string($action['label'])
        && is_string($action['href'])
        && $action['label'] !== ''
        && is_safe_local_path($action['href'])
    ) {
        $entry['action'] = [
            'label' => $action['label'],
            'href' => $action['href'],
        ];
    }
    $_SESSION['_flashes'][] = $entry;
}

/**
 * Derive a short modal title for a flash notification.
 */
function flash_title(string $type, string $message): string
{
    if ($type === 'error') {
        return 'Notice';
    }
    if ($type === 'success') {
        if (stripos($message, 'added') === 0 && stripos($message, 'cart') !== false) {
            return 'Added to Cart';
        }
        if (stripos($message, 'order') === 0 && stripos($message, 'placed') !== false) {
            return 'Order Placed';
        }
        if (stripos($message, 'message received') === 0) {
            return 'Message Sent';
        }
        if (stripos($message, 'welcome back') === 0) {
            return 'Signed In';
        }
        if (stripos($message, 'account created') === 0) {
            return 'Account Created';
        }
        return 'Success';
    }
    return 'Update';
}

/**
 * Pop and return all pending flash notifications.
 *
 * @return array<int, array{type: string, message: string, action?: array{label: string, href: string}}>
 */
function get_flashes(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return [];
    }
    $flashes = $_SESSION['_flashes'] ?? [];
    unset($_SESSION['_flashes']);
    return is_array($flashes) ? $flashes : [];
}

/**
 * Return the normalized current request path (without query string).
 */
function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '/';
    $path = parse_url((string) $uri, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '/';
    }
    $trimmed = '/' . trim($path, '/');
    return $trimmed === '//' ? '/' : $trimmed;
}

/**
 * Convenience helper to render a hidden CSRF input field.
 */
function csrf_field(): string
{
    return Csrf::field();
}

/**
 * Total quantity of items currently stored in the session cart.
 */
function cart_item_count(): int
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return 0;
    }
    $cart = $_SESSION['cart'] ?? [];
    if (!is_array($cart)) {
        return 0;
    }
    $total = 0;
    foreach ($cart as $qty) {
        $total += max(0, (int) $qty);
    }
    return $total;
}

/**
 * Retrieve previously flashed form input value.
 */
function old(string $key, string $default = ''): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return $default;
    }
    $old = $_SESSION['_old'] ?? [];
    if (!is_array($old) || !isset($old[$key])) {
        return $default;
    }
    return (string) $old[$key];
}

/**
 * Validate that a redirect target is strictly a local relative path (no protocol, host, backslash, or control chars).
 */
function is_safe_local_path(mixed $candidate): bool
{
    if (!is_string($candidate) || $candidate === '') {
        return false;
    }
    if (!str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
        return false;
    }
    if (str_contains($candidate, '\\') || preg_match('/[\r\n\x00-\x1f]/', $candidate) === 1) {
        return false;
    }
    return parse_url($candidate, PHP_URL_HOST) === null && parse_url($candidate, PHP_URL_SCHEME) === null;
}

/**
 * Redirect safely to a local path from POST return_to input or fallback.
 */
function redirect_back_local(string $fallback = '/'): never
{
    $candidate = $_POST['return_to'] ?? '';
    if (is_safe_local_path($candidate)) {
        redirect($candidate);
    }
    redirect($fallback);
}

/**
 * Append a cache-busting version query parameter using filemtime() with a Vercel-safe fallback.
 */
function asset_url(string $path): string
{
    $normalized = '/' . ltrim($path, '/');
    $baseDir = defined('APP_ROOT') ? APP_ROOT : dirname(__DIR__, 2);

    $candidates = [
        $baseDir . '/public' . $normalized,
    ];
    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    if (is_string($docRoot) && $docRoot !== '') {
        $candidates[] = rtrim($docRoot, '/\\') . $normalized;
    }

    $version = null;
    foreach ($candidates as $filePath) {
        if (is_file($filePath)) {
            $mtime = @filemtime($filePath);
            if ($mtime !== false) {
                $version = (string) $mtime;
                break;
            }
        }
    }

    if ($version === null) {
        $deployRef = env('VERCEL_GIT_COMMIT_SHA') ?? env('VERCEL_DEPLOYMENT_ID');
        if ($deployRef !== null && $deployRef !== '') {
            $version = substr(preg_replace('/[^a-zA-Z0-9_-]/', '', $deployRef) ?? '', 0, 12);
        }
    }

    if ($version === null || $version === '') {
        $entryFile = $baseDir . '/api/index.php';
        $entryMtime = is_file($entryFile) ? @filemtime($entryFile) : false;
        $version = $entryMtime !== false ? (string) $entryMtime : '1';
    }

    $separator = str_contains($normalized, '?') ? '&' : '?';
    return $normalized . $separator . 'v=' . $version;
}
