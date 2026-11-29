<?php

declare(strict_types=1);

namespace App\Core;

use PDO;
use SessionHandlerInterface;

final class PgSessionHandler implements SessionHandlerInterface
{
    private ?string $lastReadId = null;
    private ?string $lastReadData = null;
    private int $lastReadActivity = 0;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $ttl = max(300, (int) ini_get('session.gc_maxlifetime'));
        $cutoff = time() - $ttl;

        $stmt = $this->pdo->prepare(
            'SELECT data, last_activity FROM php_sessions WHERE id = :id AND last_activity >= :cutoff LIMIT 1'
        );
        $stmt->execute([
            ':id' => $id,
            ':cutoff' => $cutoff,
        ]);
        $row = $stmt->fetch();
        if ($row === false || !isset($row['data'])) {
            $this->lastReadId = null;
            $this->lastReadData = null;
            $this->lastReadActivity = 0;
            return '';
        }

        $data = (string) $row['data'];
        $this->lastReadId = $id;
        $this->lastReadData = $data;
        $this->lastReadActivity = (int) ($row['last_activity'] ?? 0);
        return $data;
    }

    public function write(string $id, string $data): bool
    {
        $now = time();

        // Skip redundant DB write on read-only requests when data did not change within 5 minutes.
        if (
            $this->lastReadId === $id
            && $this->lastReadData === $data
            && ($now - $this->lastReadActivity) < 300
        ) {
            return true;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO php_sessions (id, data, last_activity)
             VALUES (:id, :data, :last_activity)
             ON CONFLICT (id) DO UPDATE
             SET data = EXCLUDED.data,
                 last_activity = EXCLUDED.last_activity'
        );

        $ok = $stmt->execute([
            ':id' => $id,
            ':data' => $data,
            ':last_activity' => $now,
        ]);

        if ($ok) {
            $this->lastReadId = $id;
            $this->lastReadData = $data;
            $this->lastReadActivity = $now;
        }

        return $ok;
    }

    public function destroy(string $id): bool
    {
        $this->lastReadId = null;
        $this->lastReadData = null;
        $this->lastReadActivity = 0;

        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE id = :id');
        return $stmt->execute([':id' => $id]);
    }

    public function gc(int $max_lifetime): int|false
    {
        $cutoff = time() - $max_lifetime;
        $stmt = $this->pdo->prepare('DELETE FROM php_sessions WHERE last_activity < :cutoff');
        if (!$stmt->execute([':cutoff' => $cutoff])) {
            return false;
        }
        return $stmt->rowCount();
    }
}
