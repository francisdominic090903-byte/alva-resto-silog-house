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
    header('Location: ' . $path, true, $status);
    exit;
}

/**
 * Store a flash notification in the session.
 */
function flash(string $type, string $message): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return;
    }
    $_SESSION['_flashes'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Pop and return all pending flash notifications.
 *
 * @return array<int, array{type: string, message: string}>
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
