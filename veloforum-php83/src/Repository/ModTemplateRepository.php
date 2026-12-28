<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Service\HtmlSanitizer;

/**
 * Repozytorium szablonów moderacyjnych (vf_moderation_templates) z kontrolą grup,
 * aktywnych działów (w tym dziedziczenia z kategorii nadrzędnych), bezpiecznym
 * podstawianiem zmiennych oraz pełną sanityzacją HTML.
 */
final class ModTemplateRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listAll(): array
    {
        try {
            $stmt = $this->db->query(
                'SELECT * FROM vf_moderation_templates ORDER BY position ASC, id ASC'
            );
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            return array_map([$this, 'hydrate'], $rows);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare('SELECT * FROM vf_moderation_templates WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return is_array($row) ? $this->hydrate($row) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    public function save(array $input): int
    {
        $id = max(0, (int) ($input['id'] ?? 0));
        $title = mb_substr(trim((string) ($input['title'] ?? '')), 0, 120);
        if (mb_strlen($title) < 2) {
            throw new \InvalidArgumentException('Nazwa szablonu moderacyjnego musi mieć minimum 2 znaki.');
        }

        $description = mb_substr(trim((string) ($input['description'] ?? '')), 0, 220);
        $colorHex = trim((string) ($input['color_hex'] ?? '#2563eb'));
        if (!preg_match('/^#[0-9a-f]{6}$/i', $colorHex)) {
            $colorHex = '#2563eb';
        }

        $rawHtml = mb_substr((string) ($input['content_html'] ?? ''), 0, 30000);
        $contentHtml = trim($rawHtml) !== '' ? HtmlSanitizer::clean($rawHtml) : '';

        $allowedGroups = self::normalizeIdArray($input['allowed_group_ids'] ?? []);
        $allowedForums = self::normalizeIdArray($input['allowed_forum_ids'] ?? []);

        $lockAction = (string) ($input['lock_action'] ?? 'none');
        if (!in_array($lockAction, ['none', 'lock', 'unlock'], true)) {
            $lockAction = 'none';
        }
        $pinAction = (string) ($input['pin_action'] ?? 'none');
        if (!in_array($pinAction, ['none', 'pin', 'unpin'], true)) {
            $pinAction = 'none';
        }

        $moveToForumId = isset($input['move_to_forum_id']) && (int) $input['move_to_forum_id'] > 0
            ? (int) $input['move_to_forum_id']
            : null;
        $setPrefixId = isset($input['set_prefix_id']) && (int) $input['set_prefix_id'] > 0
            ? (int) $input['set_prefix_id']
            : null;

        $titlePrefix = mb_substr(trim((string) ($input['title_prefix'] ?? '')), 0, 40);
        $titleSuffix = mb_substr(trim((string) ($input['title_suffix'] ?? '')), 0, 40);
        $isActive = !empty($input['is_active']) ? 1 : 0;
        $position = max(1, min(999, (int) ($input['position'] ?? 1)));
        $now = time();

        $groupsJson = json_encode($allowedGroups, JSON_UNESCAPED_UNICODE) ?: '[]';
        $forumsJson = json_encode($allowedForums, JSON_UNESCAPED_UNICODE) ?: '[]';

        if ($id > 0) {
            $stmt = $this->db->prepare(
                'UPDATE vf_moderation_templates
                 SET title = :title,
                     description = :description,
                     color_hex = :color_hex,
                     content_html = :content_html,
                     allowed_group_ids = :groups_json,
                     allowed_forum_ids = :forums_json,
                     lock_action = :lock_action,
                     pin_action = :pin_action,
                     move_to_forum_id = :move_to_forum_id,
                     set_prefix_id = :set_prefix_id,
                     title_prefix = :title_prefix,
                     title_suffix = :title_suffix,
                     is_active = :is_active,
                     position = :position,
                     updated_at = :updated_at
                 WHERE id = :id'
            );
            $stmt->execute([
                'title'            => $title,
                'description'      => $description,
                'color_hex'        => $colorHex,
                'content_html'     => $contentHtml,
                'groups_json'      => $groupsJson,
                'forums_json'      => $forumsJson,
                'lock_action'      => $lockAction,
                'pin_action'       => $pinAction,
                'move_to_forum_id' => $moveToForumId,
                'set_prefix_id'    => $setPrefixId,
                'title_prefix'     => $titlePrefix,
                'title_suffix'     => $titleSuffix,
                'is_active'        => $isActive,
                'position'         => $position,
                'updated_at'       => $now,
                'id'               => $id,
            ]);
            return $id;
        }

        $stmt = $this->db->prepare(
            'INSERT INTO vf_moderation_templates
                (title, description, color_hex, content_html, allowed_group_ids, allowed_forum_ids,
                 lock_action, pin_action, move_to_forum_id, set_prefix_id, title_prefix, title_suffix,
                 is_active, used_count, position, created_at, updated_at)
             VALUES
                (:title, :description, :color_hex, :content_html, :groups_json, :forums_json,
                 :lock_action, :pin_action, :move_to_forum_id, :set_prefix_id, :title_prefix, :title_suffix,
                 :is_active, 0, :position, :created_at, :updated_at)'
        );
        $stmt->execute([
            'title'            => $title,
            'description'      => $description,
            'color_hex'        => $colorHex,
            'content_html'     => $contentHtml,
            'groups_json'      => $groupsJson,
            'forums_json'      => $forumsJson,
            'lock_action'      => $lockAction,
            'pin_action'       => $pinAction,
            'move_to_forum_id' => $moveToForumId,
            'set_prefix_id'    => $setPrefixId,
            'title_prefix'     => $titlePrefix,
            'title_suffix'     => $titleSuffix,
            'is_active'        => $isActive,
            'position'         => $position,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function toggleActive(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $stmt = $this->db->prepare(
            'UPDATE vf_moderation_templates SET is_active = IF(is_active = 1, 0, 1), updated_at = :at WHERE id = :id'
        );
        $stmt->execute(['at' => time(), 'id' => $id]);
    }

    public function delete(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $stmt = $this->db->prepare('DELETE FROM vf_moderation_templates WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function incrementUsedCount(int $id): void
    {
        if ($id <= 0) {
            return;
        }
        $stmt = $this->db->prepare('UPDATE vf_moderation_templates SET used_count = used_count + 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Sprawdza ściśle uprawnienia użytkownika (grupa główna + dodatkowe) oraz
     * zakres działów (dział bezpośredni lub kategoria nadrzędna; pusta lista = wszystkie działy).
     *
     * @param array<string, mixed>|null $member
     * @param array<string, mixed>      $template
     * @param int[]                     $forumAncestorIds
     */
    public function canMemberUse(?array $member, array $template, array $forumAncestorIds): bool
    {
        if ($member === null || (int) ($member['is_banned'] ?? 0) === 1) {
            return false;
        }
        if (array_key_exists('email_verified', $member) && (int) $member['email_verified'] === 0) {
            return false;
        }
        if ((int) ($template['is_active'] ?? 0) !== 1) {
            return false;
        }

        $memberGroupIds = $this->extractMemberGroupIds($member);
        $allowedGroups = is_array($template['allowed_group_ids'] ?? null)
            ? $template['allowed_group_ids']
            : [];

        if ($allowedGroups === []) {
            if ((int) ($member['is_admin'] ?? 0) !== 1) {
                return false;
            }
        } else {
            $hasGroup = false;
            foreach ($memberGroupIds as $gid) {
                if (in_array($gid, $allowedGroups, true)) {
                    $hasGroup = true;
                    break;
                }
            }
            if (!$hasGroup) {
                return false;
            }
        }

        $allowedForums = is_array($template['allowed_forum_ids'] ?? null)
            ? $template['allowed_forum_ids']
            : [];
        if ($allowedForums === []) {
            return true;
        }

        foreach ($forumAncestorIds as $fid) {
            if (in_array((int) $fid, $allowedForums, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, mixed>|null $member
     * @param int[]                     $forumAncestorIds
     * @return array<int, array<string, mixed>>
     */
    public function eligibleForMemberAndForum(?array $member, array $forumAncestorIds): array
    {
        if ($member === null || (int) ($member['is_banned'] ?? 0) === 1) {
            return [];
        }
        $eligible = [];
        foreach ($this->listAll() as $tpl) {
            if ($this->canMemberUse($member, $tpl, $forumAncestorIds)) {
                $eligible[] = $tpl;
            }
        }
        return $eligible;
    }

    /**
     * Podstawia zmienne szablonu (po uprzednim escapowaniu HTML) i ponownie przepuszcza wynik przez HtmlSanitizer.
     *
     * @param array{topic_title: string, topic_author: string, moderator_name: string, forum_name: string, date?: string} $vars
     */
    public static function renderHtml(string $templateHtml, array $vars): string
    {
        $trimmed = trim($templateHtml);
        if ($trimmed === '') {
            return '';
        }

        $dateText = (string) ($vars['date'] ?? date('d.m.Y'));
        $escaped = [
            'topic_title'    => htmlspecialchars((string) ($vars['topic_title'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'topic_author'   => htmlspecialchars((string) ($vars['topic_author'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'moderator_name' => htmlspecialchars((string) ($vars['moderator_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'forum_name'     => htmlspecialchars((string) ($vars['forum_name'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'date'           => htmlspecialchars($dateText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        ];

        $replaced = preg_replace_callback(
            '/\{\{\s*(topic_title|topic_author|moderator_name|forum_name|date)\s*\}\}/i',
            static function (array $m) use ($escaped): string {
                $k = strtolower($m[1]);
                return $escaped[$k] ?? '';
            },
            $trimmed
        ) ?? $trimmed;

        return HtmlSanitizer::clean($replaced);
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function hydrate(array $row): array
    {
        $groups = json_decode((string) ($row['allowed_group_ids'] ?? '[]'), true);
        $forums = json_decode((string) ($row['allowed_forum_ids'] ?? '[]'), true);

        $row['id'] = (int) ($row['id'] ?? 0);
        $row['allowed_group_ids'] = self::normalizeIdArray(is_array($groups) ? $groups : []);
        $row['allowed_forum_ids'] = self::normalizeIdArray(is_array($forums) ? $forums : []);
        $row['move_to_forum_id'] = !empty($row['move_to_forum_id']) ? (int) $row['move_to_forum_id'] : null;
        $row['set_prefix_id'] = !empty($row['set_prefix_id']) ? (int) $row['set_prefix_id'] : null;
        $row['is_active'] = (int) ($row['is_active'] ?? 1);
        $row['used_count'] = (int) ($row['used_count'] ?? 0);
        $row['position'] = (int) ($row['position'] ?? 1);

        return $row;
    }

    /**
     * @param array<string, mixed> $member
     * @return int[]
     */
    private function extractMemberGroupIds(array $member): array
    {
        $ids = [];
        $primary = (int) ($member['primary_group_id'] ?? 0);
        if ($primary > 0) {
            $ids[] = $primary;
        }
        $rawSec = $member['secondary_group_ids'] ?? [];
        if (is_string($rawSec)) {
            $decoded = json_decode($rawSec, true);
            $rawSec = is_array($decoded) ? $decoded : [];
        }
        if (is_array($rawSec)) {
            foreach ($rawSec as $sg) {
                $v = (int) $sg;
                if ($v > 0) {
                    $ids[] = $v;
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param mixed $raw
     * @return int[]
     */
    private static function normalizeIdArray(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $v) {
            $id = (int) $v;
            if ($id > 0) {
                $out[] = $id;
            }
        }
        return array_values(array_unique($out));
    }
}
