<?php

declare(strict_types=1);

namespace VeloForum\Core;

use PDO;
use SessionHandlerInterface;

/**
 * Przechowuje sesje PHP bezpośrednio w bazie MySQL (tabela vf_sessions),
 * dzięki czemu w katalogu storage/ nie powstają żadne pliki sess_*,
 * a użytkownicy pozostają zalogowani przez pełny okres TTL (domyślnie 30 dni).
 */
final class DatabaseSessionHandler implements SessionHandlerInterface
{
    private static bool $tableEnsured = false;

    private ?string $lastReadId = null;

    private ?string $lastReadPayload = null;

    private int $lastReadUpdatedAt = 0;

    public function __construct(
        private readonly PDO $db,
        private readonly int $ttlSeconds = 2592000
    ) {
    }

    public function ensureTable(): void
    {
        if (self::$tableEnsured) {
            return;
        }
        $this->db->exec(
            'CREATE TABLE IF NOT EXISTS vf_sessions (
                id VARCHAR(128) NOT NULL,
                payload MEDIUMBLOB NOT NULL,
                updated_at INT UNSIGNED NOT NULL,
                PRIMARY KEY (id),
                KEY idx_vf_sessions_updated (updated_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
        self::$tableEnsured = true;
    }

    private function isMissingTableError(\Throwable $e): bool
    {
        $code = (string) $e->getCode();
        if ($code === '42S02') {
            return true;
        }
        return stripos($e->getMessage(), '42S02') !== false
            || stripos($e->getMessage(), "doesn't exist") !== false;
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
        $minTs = time() - max(300, $this->ttlSeconds);
        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $stmt = $this->db->prepare(
                    'SELECT payload, updated_at FROM vf_sessions WHERE id = :id AND updated_at >= :min_ts LIMIT 1'
                );
                $stmt->execute(['id' => $id, 'min_ts' => $minTs]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                if (is_array($row) && isset($row['payload']) && is_string($row['payload'])) {
                    $this->lastReadId = $id;
                    $this->lastReadPayload = $row['payload'];
                    $this->lastReadUpdatedAt = (int) ($row['updated_at'] ?? 0);
                    return $row['payload'];
                }
                $this->lastReadId = $id;
                $this->lastReadPayload = '';
                $this->lastReadUpdatedAt = 0;
                return '';
            } catch (\Throwable $e) {
                if ($attempt === 0 && $this->isMissingTableError($e)) {
                    try {
                        $this->ensureTable();
                        continue;
                    } catch (\Throwable) {
                        return '';
                    }
                }
                return '';
            }
        }
        return '';
    }

    public function write(string $id, string $data): bool
    {
        $now = time();
        if (
            $this->lastReadId === $id
            && $this->lastReadPayload === $data
            && $this->lastReadUpdatedAt > 0
            && ($now - $this->lastReadUpdatedAt) < 300
        ) {
            return true;
        }
        // Unikaj zapisywania zupełnie pustych sesji gości do MySQL
        if ($data === '' && ($this->lastReadPayload === null || $this->lastReadPayload === '')) {
            return true;
        }

        for ($attempt = 0; $attempt < 2; $attempt++) {
            try {
                $stmt = $this->db->prepare(
                    'INSERT INTO vf_sessions (id, payload, updated_at)
                     VALUES (:id, :payload, :updated_at)
                     ON DUPLICATE KEY UPDATE payload = VALUES(payload), updated_at = VALUES(updated_at)'
                );
                $stmt->bindValue(':id', $id, PDO::PARAM_STR);
                $stmt->bindValue(':payload', $data, PDO::PARAM_LOB);
                $stmt->bindValue(':updated_at', $now, PDO::PARAM_INT);
                $ok = $stmt->execute();
                if ($ok) {
                    $this->lastReadId = $id;
                    $this->lastReadPayload = $data;
                    $this->lastReadUpdatedAt = $now;
                }
                return $ok;
            } catch (\Throwable $e) {
                if ($attempt === 0 && $this->isMissingTableError($e)) {
                    try {
                        $this->ensureTable();
                        continue;
                    } catch (\Throwable) {
                        return false;
                    }
                }
                return false;
            }
        }
        return false;
    }

    public function destroy(string $id): bool
    {
        try {
            $stmt = $this->db->prepare('DELETE FROM vf_sessions WHERE id = :id');
            $this->lastReadId = null;
            $this->lastReadPayload = null;
            $this->lastReadUpdatedAt = 0;
            return $stmt->execute(['id' => $id]);
        } catch (\Throwable) {
            return false;
        }
    }

    public function gc(int $max_lifetime): int|false
    {
        try {
            $effectiveTtl = max($max_lifetime, $this->ttlSeconds);
            $cutoff = time() - max(300, $effectiveTtl);
            $stmt = $this->db->prepare('DELETE FROM vf_sessions WHERE updated_at < :cutoff');
            $stmt->execute(['cutoff' => $cutoff]);
            return $stmt->rowCount();
        } catch (\Throwable) {
            return false;
        }
    }
}
