<?php

declare(strict_types=1);

namespace App\Core;

use App\Config\Database;

final class Logger
{
    public static function log(?int $userId, ?string $actorEmail, string $action, string $details = ''): void
    {
        if (!Database::isConfigured()) {
            return;
        }

        try {
            $pdo = Database::getConnection();
            $stmt = $pdo->prepare(
                'INSERT INTO activity_logs (user_id, actor_email, action, details, ip_address)
                 VALUES (:user_id, :actor_email, :action, :details, :ip_address)'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':actor_email' => $actorEmail !== null ? mb_substr($actorEmail, 0, 190) : null,
                ':action' => mb_substr($action, 0, 80),
                ':details' => $details,
                ':ip_address' => client_ip(),
            ]);
        } catch (\Throwable $e) {
            error_log('[AlvaResto Logger] ' . $e->getMessage());
        }
    }
}
