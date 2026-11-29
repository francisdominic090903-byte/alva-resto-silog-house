<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;

final class Auth
{
    private const SESSION_KEY = '_auth_user';

    /**
     * @return array{id: int, fullname: string, email: string, phone: ?string, address: ?string, role: string}|null
     */
    public static function user(): ?array
    {
        $user = $_SESSION[self::SESSION_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
            unset($_SESSION['_csrf_token']);
            Csrf::token();
        }

        $role = (string) ($user['role'] ?? 'customer');
        $payload = [
            'id' => (int) $user['id'],
            'fullname' => (string) $user['fullname'],
            'email' => (string) $user['email'],
            'phone' => isset($user['phone']) ? (string) $user['phone'] : null,
            'address' => isset($user['address']) ? (string) $user['address'] : null,
            'role' => $role,
        ];

        $_SESSION[self::SESSION_KEY] = $payload;
        $_SESSION['user_id'] = $payload['id'];
        $_SESSION['fullname'] = $payload['fullname'];
        $_SESSION['email'] = $payload['email'];
        $_SESSION['role'] = $payload['role'];
    }

    public static function saveIntendedUrl(string $path): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        if (is_safe_local_path($path)) {
            $_SESSION['_intended_url'] = $path;
        }
    }

    public static function pullIntendedUrl(string $default = '/menu'): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return $default;
        }
        $intended = $_SESSION['_intended_url'] ?? null;
        unset($_SESSION['_intended_url']);
        if (is_safe_local_path($intended)) {
            return (string) $intended;
        }
        return $default;
    }

    public static function logout(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'] ?: '/',
                    'domain' => $params['domain'] ?: '',
                    'secure' => (bool) $params['secure'],
                    'httponly' => (bool) $params['httponly'],
                    'samesite' => $params['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();
    }

    public static function requireAuth(): void
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
        }
        if (!self::check()) {
            if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                self::saveIntendedUrl(current_path());
            }
            flash('error', 'Please log in to continue.');
            redirect('/login');
        }
    }

    public static function requireAdmin(): void
    {
        if (PHP_SAPI !== 'cli' && !headers_sent()) {
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
        }
        if (!self::check()) {
            flash('error', 'Admin login required.');
            redirect('/login');
        }

        if (!self::isAdmin()) {
            http_response_code(403);
            echo '403 Forbidden: Administrator access required.';
            exit;
        }

        // Re-verify live admin role in PostgreSQL so demoted/deleted admins lose access immediately.
        $userId = self::id();
        if ($userId !== null && Database::isConfigured()) {
            try {
                $pdo = Database::getConnection();
                $stmt = $pdo->prepare('SELECT role FROM users WHERE id = :id LIMIT 1');
                $stmt->execute([':id' => $userId]);
                $liveRole = $stmt->fetchColumn();
                if ($liveRole !== 'admin') {
                    self::logout();
                    http_response_code(403);
                    echo '403 Forbidden: Administrator privileges revoked.';
                    exit;
                }
            } catch (\Throwable $e) {
                error_log('[AlvaResto Auth] Admin role recheck error: ' . $e->getMessage());
            }
        }
    }
}
