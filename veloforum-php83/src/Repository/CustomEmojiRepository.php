<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;

final class CustomEmojiRepository
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $activeCache = null;

    public function __construct(private readonly PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function listAll(): array
    {
        try {
            return $this->db->query(
                'SELECT * FROM vf_custom_emojis ORDER BY position ASC, id ASC'
            )->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function countAll(): int
    {
        try {
            return (int) $this->db->query('SELECT COUNT(*) FROM vf_custom_emojis')->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listActive(): array
    {
        if ($this->activeCache !== null) {
            return $this->activeCache;
        }
        try {
            $this->activeCache = $this->db->query(
                'SELECT id, code, label, image_url, category, position
                 FROM vf_custom_emojis
                 WHERE is_active = 1
                 ORDER BY position ASC, id ASC'
            )->fetchAll();
            return $this->activeCache;
        } catch (\Throwable) {
            return [];
        }
    }

    public function findById(int $id): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM vf_custom_emojis WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function findActiveByCode(string $code): ?array
    {
        $clean = self::normalizeCode($code);
        if ($clean === '') {
            return null;
        }
        foreach ($this->listActive() as $em) {
            if ((string) ($em['code'] ?? '') === $clean) {
                return $em;
            }
        }
        return null;
    }

    public static function normalizeCode(string $raw): string
    {
        $clean = strtolower(trim($raw, " \t\n\r\0\x0B:"));
        $clean = preg_replace('/[^a-z0-9_]+/', '_', $clean) ?? '';
        $clean = trim($clean, '_');
        if (strlen($clean) < 2) {
            return '';
        }
        return substr($clean, 0, 32);
    }

    /**
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function save(
        ?int $id,
        string $code,
        string $label,
        string $imageUrl,
        string $category = 'Społeczność',
        bool $isActive = true,
        int $position = 0
    ): array {
        $normCode = self::normalizeCode($code);
        if ($normCode === '') {
            return ['ok' => false, 'error' => 'Kod emoji musi mieć 2–32 znaki (litery a-z, cyfry lub _).'];
        }
        $safeUrl = View::safeMediaUrl($imageUrl);
        if ($safeUrl === null) {
            return ['ok' => false, 'error' => 'Podaj bezpieczny adres grafiki (/uploads/... lub https://...).'];
        }
        $safeLabel = mb_substr(trim($label) !== '' ? trim($label) : $normCode, 0, 64);
        $safeCat = mb_substr(trim($category) !== '' ? trim($category) : 'Społeczność', 0, 48);
        $this->activeCache = null;

        try {
            if ($id !== null && $id > 0) {
                $stmt = $this->db->prepare(
                    'UPDATE vf_custom_emojis
                     SET code = :code, label = :label, image_url = :url, category = :cat, is_active = :active, position = :pos
                     WHERE id = :id'
                );
                $stmt->execute([
                    'code'   => $normCode,
                    'label'  => $safeLabel,
                    'url'    => mb_substr($safeUrl, 0, 512),
                    'cat'    => $safeCat,
                    'active' => $isActive ? 1 : 0,
                    'pos'    => $position,
                    'id'     => $id,
                ]);
                return ['ok' => true, 'id' => $id];
            }

            $nextPos = $position > 0
                ? $position
                : ((int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_custom_emojis')->fetchColumn()) + 1;

            $stmt = $this->db->prepare(
                'INSERT INTO vf_custom_emojis (code, label, image_url, category, is_active, position, created_at)
                 VALUES (:code, :label, :url, :cat, :active, :pos, :at)'
            );
            $stmt->execute([
                'code'   => $normCode,
                'label'  => $safeLabel,
                'url'    => mb_substr($safeUrl, 0, 512),
                'cat'    => $safeCat,
                'active' => $isActive ? 1 : 0,
                'pos'    => $nextPos,
                'at'     => time(),
            ]);
            return ['ok' => true, 'id' => (int) $this->db->lastInsertId()];
        } catch (\Throwable) {
            return ['ok' => false, 'error' => 'Emoji o takim kodzie (:' . $normCode . ':) już istnieje.'];
        }
    }

    public function delete(int $id): void
    {
        $this->activeCache = null;
        $this->db->prepare('DELETE FROM vf_custom_emojis WHERE id = :id')->execute(['id' => $id]);
    }
}
