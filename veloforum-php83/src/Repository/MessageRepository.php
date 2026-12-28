<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;

/**
 * Repozytorium prywatnych wiadomości i konwersacji grupowych (Messenger)
 * wraz z odizolowanymi reakcjami na wiadomości (nie wliczają się do ogólnych reakcji/reputacji).
 */
final class MessageRepository
{
    /** @var array<int, string> */
    public const ALLOWED_REACTIONS = ['❤️', '😂', '😮', '😢', '😡', '👍', '🔥'];

    private bool $reactionsTableEnsured = false;
    private bool $schemaEnsured = false;

    public function __construct(private readonly PDO $db)
    {
    }

    public function ensureSchema(): void
    {
        if ($this->schemaEnsured) {
            return;
        }
        $this->schemaEnsured = true;
        try {
            $colGrp = $this->db->query("SHOW COLUMNS FROM `vf_conversations` LIKE 'is_group'")->fetch();
            if (!$colGrp) {
                $this->db->exec('ALTER TABLE `vf_conversations` ADD COLUMN `is_group` TINYINT(1) NOT NULL DEFAULT 0 AFTER `subject`');
                try {
                    $this->db->exec(
                        'UPDATE `vf_conversations` c
                         SET c.`is_group` = 1
                         WHERE (SELECT COUNT(*) FROM `vf_conversation_participants` cp WHERE cp.`conversation_id` = c.`id` AND cp.`is_deleted` = 0) > 2'
                    );
                } catch (\Throwable) {
                    // Ignorujemy błąd backfillu
                }
            }
        } catch (\Throwable) {
            // Ignorujemy brak uprawnień ALTER
        }
        try {
            $colPinAt = $this->db->query("SHOW COLUMNS FROM `vf_messages` LIKE 'pinned_at'")->fetch();
            if (!$colPinAt) {
                $this->db->exec('ALTER TABLE `vf_messages` ADD COLUMN `pinned_at` INT UNSIGNED NULL DEFAULT NULL AFTER `created_at`');
            }
            $colPinBy = $this->db->query("SHOW COLUMNS FROM `vf_messages` LIKE 'pinned_by'")->fetch();
            if (!$colPinBy) {
                $this->db->exec('ALTER TABLE `vf_messages` ADD COLUMN `pinned_by` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `pinned_at`');
            }
        } catch (\Throwable) {
            // Ignorujemy brak uprawnień ALTER
        }
    }

    public function ensureReactionsTable(): void
    {
        if ($this->reactionsTableEnsured) {
            return;
        }
        $this->reactionsTableEnsured = true;
        try {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS `vf_message_reactions` (
                  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `message_id` BIGINT UNSIGNED NOT NULL,
                  `member_id` BIGINT UNSIGNED NOT NULL,
                  `emoji` VARCHAR(64) NOT NULL,
                  `created_at` INT UNSIGNED NOT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uniq_vf_msg_react` (`message_id`, `member_id`),
                  KEY `idx_vf_msg_react_msg` (`message_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (\Throwable) {
            // Jeśli użytkownik DB nie ma uprawnień CREATE TABLE, próbujemy dalej na istniejącej tabeli
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM `vf_message_reactions` LIKE 'emoji'")->fetch();
            if (is_array($col)) {
                $type = strtolower((string) ($col['Type'] ?? ''));
                if (preg_match('/varchar\((\d+)\)/', $type, $m) && (int) $m[1] < 64) {
                    $this->db->exec('ALTER TABLE `vf_message_reactions` MODIFY `emoji` VARCHAR(64) NOT NULL');
                }
            }
        } catch (\Throwable) {
            // Ignorujemy brak uprawnień ALTER
        }
    }

    /**
     * Dopasowuje klucz reakcji (code, id lub emoji) do definicji reakcji forum (vf_reactions).
     *
     * @param array<int, array<string, mixed>> $reactionDefs
     * @return array<string, mixed>|null
     */
    private function matchReactionDef(string $rawKey, array $reactionDefs): ?array
    {
        $clean = trim($rawKey);
        if ($clean === '') {
            return null;
        }
        $low = mb_strtolower($clean, 'UTF-8');
        foreach ($reactionDefs as $def) {
            $code = mb_strtolower(trim((string) ($def['code'] ?? '')), 'UTF-8');
            $emoji = trim((string) ($def['emoji'] ?? ''));
            $idStr = (string) ((int) ($def['id'] ?? 0));
            if (($code !== '' && $code === $low) || ($emoji !== '' && $emoji === $clean) || ($idStr !== '0' && $idStr === $clean)) {
                return $def;
            }
        }
        return null;
    }

    /**
     * Zwraca ustandaryzowane metadane reakcji (identyczne z czatem/statusami/postami).
     *
     * @param array<int, array<string, mixed>> $reactionDefs
     * @return array{reaction_id: int, code: string, label: string, emoji: string, icon_url: string, icon_html: string, color_hex: string}
     */
    private function hydrateReactionMeta(string $storedKey, array $reactionDefs): array
    {
        $def = $this->matchReactionDef($storedKey, $reactionDefs);
        if ($def !== null) {
            $code = trim((string) ($def['code'] ?? $storedKey));
            $emoji = trim((string) ($def['emoji'] ?? '👍'));
            $label = trim((string) ($def['label'] ?? $code));
            $iconUrl = trim((string) ($def['icon_url'] ?? ''));
            return [
                'reaction_id' => (int) ($def['id'] ?? 0),
                'code'        => $code !== '' ? $code : $storedKey,
                'label'       => $label !== '' ? $label : $storedKey,
                'emoji'       => $emoji !== '' ? $emoji : '👍',
                'icon_url'    => $iconUrl,
                'icon_html'   => View::renderReactionIcon($def, 16),
                'color_hex'   => View::reactionColorHex($def),
            ];
        }
        return [
            'reaction_id' => 0,
            'code'        => $storedKey,
            'label'       => $storedKey,
            'emoji'       => $storedKey,
            'icon_url'    => '',
            'icon_html'   => View::e($storedKey),
            'color_hex'   => '#3b82f6',
        ];
    }

    public function unreadCountForMember(int $memberId): int
    {
        if ($memberId <= 0) {
            return 0;
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(DISTINCT cp.conversation_id)
                 FROM vf_conversation_participants cp
                 INNER JOIN vf_conversations c ON c.id = cp.conversation_id
                 LEFT JOIN vf_messages lm ON lm.id = c.last_message_id
                 WHERE cp.member_id = :mid
                   AND cp.is_deleted = 0
                   AND c.last_message_at > cp.last_read_at
                   AND (lm.sender_id IS NULL OR lm.sender_id <> :mid2)'
            );
            $stmt->execute(['mid' => $memberId, 'mid2' => $memberId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @param array<int, int> $convIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function participantsByConversationIds(array $convIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $convIds), static fn (int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return [];
        }
        try {
            $ph = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT cp.conversation_id, cp.member_id, cp.last_read_at, cp.joined_at,
                        m.username, m.slug, m.avatar_url, m.last_activity_at,
                        g.color_hex AS group_color, g.prefix_html AS group_prefix,
                        g.suffix_html AS group_suffix, g.name AS group_name
                 FROM vf_conversation_participants cp
                 INNER JOIN vf_members m ON m.id = cp.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE cp.conversation_id IN ({$ph}) AND cp.is_deleted = 0
                 ORDER BY cp.joined_at ASC, cp.member_id ASC"
            );
            $stmt->execute($cleanIds);
            $map = [];
            foreach ($stmt->fetchAll() as $p) {
                $cid = (int) $p['conversation_id'];
                $map[$cid][] = [
                    'id'               => (int) $p['member_id'],
                    'username'         => (string) ($p['username'] ?: 'Użytkownik'),
                    'slug'             => (string) ($p['slug'] ?: 'user'),
                    'avatar_url'       => $p['avatar_url'] ?: null,
                    'last_activity_at' => $p['last_activity_at'] !== null ? (int) $p['last_activity_at'] : null,
                    'last_read_at'     => (int) ($p['last_read_at'] ?? 0),
                    'group_color'      => $p['group_color'] ?: null,
                    'group_prefix'     => (string) ($p['group_prefix'] ?? ''),
                    'group_suffix'     => (string) ($p['group_suffix'] ?? ''),
                    'group_name'       => $p['group_name'] ?: null,
                    'is_online'        => View::isOnline($p['last_activity_at'] !== null ? (int) $p['last_activity_at'] : null),
                ];
            }
            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listParticipants(int $convId): array
    {
        if ($convId <= 0) {
            return [];
        }
        $map = $this->participantsByConversationIds([$convId]);
        return $map[$convId] ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function listConversationsForMember(int $memberId, int $limit = 40): array
    {
        if ($memberId <= 0) {
            return [];
        }
        $this->ensureSchema();
        try {
            $stmt = $this->db->prepare(
                'SELECT c.id, c.subject, c.is_group, c.starter_id, c.last_message_id, c.last_message_at, c.created_at,
                        cp.last_read_at,
                        lm.sender_id AS last_sender_id, lm.sender_name AS last_sender_name, lm.content_html AS last_content_html
                 FROM vf_conversation_participants cp
                 INNER JOIN vf_conversations c ON c.id = cp.conversation_id
                 LEFT JOIN vf_messages lm ON lm.id = c.last_message_id
                 WHERE cp.member_id = :mid AND cp.is_deleted = 0
                 ORDER BY c.last_message_at DESC, c.id DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('mid', $memberId, PDO::PARAM_INT);
            $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rawRows = $stmt->fetchAll();
        } catch (\Throwable) {
            // Fallback jeśli starsza tabela nie ma jeszcze kolumny is_group
            try {
                $stmt = $this->db->prepare(
                    'SELECT c.id, c.subject, 0 AS is_group, c.starter_id, c.last_message_id, c.last_message_at, c.created_at,
                            cp.last_read_at,
                            lm.sender_id AS last_sender_id, lm.sender_name AS last_sender_name, lm.content_html AS last_content_html
                     FROM vf_conversation_participants cp
                     INNER JOIN vf_conversations c ON c.id = cp.conversation_id
                     LEFT JOIN vf_messages lm ON lm.id = c.last_message_id
                     WHERE cp.member_id = :mid AND cp.is_deleted = 0
                     ORDER BY c.last_message_at DESC, c.id DESC
                     LIMIT :lim'
                );
                $stmt->bindValue('mid', $memberId, PDO::PARAM_INT);
                $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
                $stmt->execute();
                $rawRows = $stmt->fetchAll();
            } catch (\Throwable) {
                return [];
            }
        }

        if ($rawRows === []) {
            return [];
        }

        $convIds = array_map(static fn (array $r): int => (int) $r['id'], $rawRows);
        $partsMap = $this->participantsByConversationIds($convIds);

        $rows = [];
        foreach ($rawRows as $row) {
            $cid = (int) $row['id'];
            $parts = $partsMap[$cid] ?? [];
            $others = array_values(array_filter($parts, static fn (array $p): bool => (int) $p['id'] !== $memberId));
            $isGroup = ((int) ($row['is_group'] ?? 0) === 1) || count($parts) > 2;
            $peer = $others[0] ?? null;
            $onlineOthers = 0;
            foreach ($others as $op) {
                if (!empty($op['is_online'])) {
                    $onlineOthers++;
                }
            }

            $isUnread = ((int) ($row['last_message_at'] ?? 0) > (int) ($row['last_read_at'] ?? 0))
                && ((int) ($row['last_sender_id'] ?? 0) !== $memberId);
            $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($row['last_content_html'] ?? ''))) ?? '');
            if ($isGroup && $plain !== '' && !empty($row['last_sender_name'])) {
                $prefixName = ((int) ($row['last_sender_id'] ?? 0) === $memberId) ? 'Ty' : (string) $row['last_sender_name'];
                $plain = $prefixName . ': ' . $plain;
            }
            $snippet = mb_strlen($plain) > 90 ? (mb_substr($plain, 0, 87) . '…') : $plain;

            $rows[] = [
                'id'                    => $cid,
                'subject'               => (string) $row['subject'],
                'is_group'              => $isGroup,
                'participant_count'     => count($parts),
                'participants'          => $parts,
                'online_count'          => $onlineOthers,
                'last_message_id'       => $row['last_message_id'] !== null ? (int) $row['last_message_id'] : null,
                'last_message_at'       => (int) ($row['last_message_at'] ?? 0),
                'last_sender_id'        => $row['last_sender_id'] !== null ? (int) $row['last_sender_id'] : null,
                'last_sender_name'      => (string) ($row['last_sender_name'] ?? ''),
                'last_snippet'          => $snippet,
                'is_unread'             => $isUnread,
                'peer_id'               => $peer !== null ? (int) $peer['id'] : null,
                'peer_username'         => $peer !== null ? (string) $peer['username'] : 'Użytkownik',
                'peer_slug'             => $peer !== null ? (string) $peer['slug'] : 'user',
                'peer_avatar'           => $peer !== null ? $peer['avatar_url'] : null,
                'peer_last_activity_at' => $peer !== null ? $peer['last_activity_at'] : null,
                'peer_color'            => $peer !== null ? $peer['group_color'] : null,
                'peer_prefix'           => $peer !== null ? (string) $peer['group_prefix'] : '',
                'peer_suffix'           => $peer !== null ? (string) $peer['group_suffix'] : '',
                'peer_group'            => $peer !== null ? $peer['group_name'] : null,
            ];
        }
        return $rows;
    }

    public function findConversationForMember(int $convId, int $memberId): ?array
    {
        if ($convId <= 0 || $memberId <= 0) {
            return null;
        }
        $this->ensureSchema();
        try {
            $stmt = $this->db->prepare(
                'SELECT c.id, c.subject, c.is_group, c.starter_id, c.last_message_id, c.last_message_at, c.created_at,
                        cp.last_read_at
                 FROM vf_conversation_participants cp
                 INNER JOIN vf_conversations c ON c.id = cp.conversation_id
                 WHERE cp.conversation_id = :cid AND cp.member_id = :mid AND cp.is_deleted = 0
                 LIMIT 1'
            );
            $stmt->execute(['cid' => $convId, 'mid' => $memberId]);
            $row = $stmt->fetch();
        } catch (\Throwable) {
            try {
                $stmt = $this->db->prepare(
                    'SELECT c.id, c.subject, 0 AS is_group, c.starter_id, c.last_message_id, c.last_message_at, c.created_at,
                            cp.last_read_at
                     FROM vf_conversation_participants cp
                     INNER JOIN vf_conversations c ON c.id = cp.conversation_id
                     WHERE cp.conversation_id = :cid AND cp.member_id = :mid AND cp.is_deleted = 0
                     LIMIT 1'
                );
                $stmt->execute(['cid' => $convId, 'mid' => $memberId]);
                $row = $stmt->fetch();
            } catch (\Throwable) {
                return null;
            }
        }

        if (!$row) {
            return null;
        }

        $parts = $this->listParticipants($convId);
        $others = array_values(array_filter($parts, static fn (array $p): bool => (int) $p['id'] !== $memberId));
        $isGroup = ((int) ($row['is_group'] ?? 0) === 1) || count($parts) > 2;
        $peer = $others[0] ?? null;

        $peerLastReadAt = 0;
        $onlineOthers = 0;
        foreach ($others as $op) {
            if ((int) ($op['last_read_at'] ?? 0) > $peerLastReadAt) {
                $peerLastReadAt = (int) $op['last_read_at'];
            }
            if (!empty($op['is_online'])) {
                $onlineOthers++;
            }
        }

        $row['is_group'] = $isGroup;
        $row['participants'] = $parts;
        $row['participant_count'] = count($parts);
        $row['online_count'] = $onlineOthers;
        $row['peer_last_read_at'] = $peerLastReadAt;
        $row['peer_id'] = $peer !== null ? (int) $peer['id'] : null;
        $row['peer_username'] = $peer !== null ? (string) $peer['username'] : 'Użytkownik';
        $row['peer_slug'] = $peer !== null ? (string) $peer['slug'] : 'user';
        $row['peer_avatar'] = $peer !== null ? $peer['avatar_url'] : null;
        $row['peer_last_activity_at'] = $peer !== null ? $peer['last_activity_at'] : null;
        $row['peer_color'] = $peer !== null ? $peer['group_color'] : null;
        $row['peer_prefix'] = $peer !== null ? (string) $peer['group_prefix'] : '';
        $row['peer_suffix'] = $peer !== null ? (string) $peer['group_suffix'] : '';
        $row['peer_group'] = $peer !== null ? $peer['group_name'] : null;

        return $row;
    }

    /** @return array<int, array<string, mixed>> */
    public function messagesInConversation(int $convId, int $afterId = 0, int $limit = 80): array
    {
        if ($convId <= 0) {
            return [];
        }
        $this->ensureSchema();
        $safeAfter = max(0, $afterId);
        $safeLimit = max(1, min(200, $limit));
        try {
            if ($safeAfter === 0) {
                $stmt = $this->db->prepare(
                    'SELECT ms.id, ms.conversation_id, ms.sender_id,
                            COALESCE(m.username, ms.sender_name) AS sender_name,
                            m.slug AS sender_slug, m.avatar_url AS sender_avatar,
                            g.color_hex AS sender_color, g.prefix_html AS sender_prefix,
                            g.suffix_html AS sender_suffix, g.name AS sender_group,
                            ms.content_html, ms.created_at,
                            ms.pinned_at, ms.pinned_by, pm.username AS pinned_by_name
                     FROM vf_messages ms
                     LEFT JOIN vf_members m ON m.id = ms.sender_id
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     LEFT JOIN vf_members pm ON pm.id = ms.pinned_by
                     WHERE ms.conversation_id = :cid
                     ORDER BY ms.id DESC
                     LIMIT :lim'
                );
                $stmt->bindValue('cid', $convId, PDO::PARAM_INT);
                $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                $stmt->execute();
                return array_reverse($stmt->fetchAll());
            }

            $stmt = $this->db->prepare(
                'SELECT ms.id, ms.conversation_id, ms.sender_id,
                        COALESCE(m.username, ms.sender_name) AS sender_name,
                        m.slug AS sender_slug, m.avatar_url AS sender_avatar,
                        g.color_hex AS sender_color, g.prefix_html AS sender_prefix,
                        g.suffix_html AS sender_suffix, g.name AS sender_group,
                        ms.content_html, ms.created_at,
                        ms.pinned_at, ms.pinned_by, pm.username AS pinned_by_name
                 FROM vf_messages ms
                 LEFT JOIN vf_members m ON m.id = ms.sender_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 LEFT JOIN vf_members pm ON pm.id = ms.pinned_by
                 WHERE ms.conversation_id = :cid AND ms.id > :after_id
                 ORDER BY ms.id ASC
                 LIMIT :lim'
            );
            $stmt->bindValue('cid', $convId, PDO::PARAM_INT);
            $stmt->bindValue('after_id', $safeAfter, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            // Fallback jeśli brak kolumn pinned_at/pinned_by
            try {
                if ($safeAfter === 0) {
                    $stmt = $this->db->prepare(
                        'SELECT ms.id, ms.conversation_id, ms.sender_id,
                                COALESCE(m.username, ms.sender_name) AS sender_name,
                                m.slug AS sender_slug, m.avatar_url AS sender_avatar,
                                g.color_hex AS sender_color, g.prefix_html AS sender_prefix,
                                g.suffix_html AS sender_suffix, g.name AS sender_group,
                                ms.content_html, ms.created_at,
                                NULL AS pinned_at, NULL AS pinned_by, NULL AS pinned_by_name
                         FROM vf_messages ms
                         LEFT JOIN vf_members m ON m.id = ms.sender_id
                         LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                         WHERE ms.conversation_id = :cid
                         ORDER BY ms.id DESC
                         LIMIT :lim'
                    );
                    $stmt->bindValue('cid', $convId, PDO::PARAM_INT);
                    $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                    $stmt->execute();
                    return array_reverse($stmt->fetchAll());
                }
                $stmt = $this->db->prepare(
                    'SELECT ms.id, ms.conversation_id, ms.sender_id,
                            COALESCE(m.username, ms.sender_name) AS sender_name,
                            m.slug AS sender_slug, m.avatar_url AS sender_avatar,
                            g.color_hex AS sender_color, g.prefix_html AS sender_prefix,
                            g.suffix_html AS sender_suffix, g.name AS sender_group,
                            ms.content_html, ms.created_at,
                            NULL AS pinned_at, NULL AS pinned_by, NULL AS pinned_by_name
                     FROM vf_messages ms
                     LEFT JOIN vf_members m ON m.id = ms.sender_id
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE ms.conversation_id = :cid AND ms.id > :after_id
                     ORDER BY ms.id ASC
                     LIMIT :lim'
                );
                $stmt->bindValue('cid', $convId, PDO::PARAM_INT);
                $stmt->bindValue('after_id', $safeAfter, PDO::PARAM_INT);
                $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            } catch (\Throwable) {
                return [];
            }
        }
    }

    /**
     * Pobiera listę przypiętych wiadomości w konwersacji (od najnowszego przypięcia).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listPinnedMessages(int $convId, int $limit = 25): array
    {
        if ($convId <= 0) {
            return [];
        }
        $this->ensureSchema();
        try {
            $stmt = $this->db->prepare(
                'SELECT ms.id, ms.conversation_id, ms.sender_id,
                        COALESCE(m.username, ms.sender_name) AS sender_name,
                        g.color_hex AS sender_color,
                        ms.content_html, ms.created_at,
                        ms.pinned_at, ms.pinned_by,
                        COALESCE(pm.username, "") AS pinned_by_name
                 FROM vf_messages ms
                 LEFT JOIN vf_members m ON m.id = ms.sender_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 LEFT JOIN vf_members pm ON pm.id = ms.pinned_by
                 WHERE ms.conversation_id = :cid AND ms.pinned_at IS NOT NULL
                 ORDER BY ms.pinned_at DESC, ms.id DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('cid', $convId, PDO::PARAM_INT);
            $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            $out = [];
            foreach ($stmt->fetchAll() as $r) {
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($r['content_html'] ?? ''))) ?? '');
                $snippet = mb_strlen($plain) > 120 ? (mb_substr($plain, 0, 117) . '…') : $plain;
                $out[] = [
                    'id'             => (int) $r['id'],
                    'sender_id'      => (int) ($r['sender_id'] ?? 0),
                    'sender_name'    => (string) ($r['sender_name'] ?: 'Użytkownik'),
                    'sender_color'   => $r['sender_color'] ?: null,
                    'snippet'        => $snippet !== '' ? $snippet : 'Wiadomość',
                    'created_at'     => (int) ($r['created_at'] ?? 0),
                    'pinned_at'      => (int) ($r['pinned_at'] ?? 0),
                    'pinned_by'      => (int) ($r['pinned_by'] ?? 0),
                    'pinned_by_name' => trim((string) ($r['pinned_by_name'] ?? '')),
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Przypina lub odpina wiadomość w konwersacji.
     *
     * @return array{action: string, is_pinned: bool, pinned_at: int|null}
     */
    public function toggleMessagePin(int $messageId, int $memberId): array
    {
        $this->ensureSchema();
        $sel = $this->db->prepare('SELECT id, pinned_at FROM vf_messages WHERE id = :id LIMIT 1');
        $sel->execute(['id' => $messageId]);
        $row = $sel->fetch();
        if (!$row) {
            return ['action' => 'missing', 'is_pinned' => false, 'pinned_at' => null];
        }
        $wasPinned = !empty($row['pinned_at']);
        if ($wasPinned) {
            $this->db->prepare('UPDATE vf_messages SET pinned_at = NULL, pinned_by = NULL WHERE id = :id')
                ->execute(['id' => $messageId]);
            return ['action' => 'unpinned', 'is_pinned' => false, 'pinned_at' => null];
        }
        $now = time();
        $this->db->prepare('UPDATE vf_messages SET pinned_at = :pat, pinned_by = :pby WHERE id = :id')
            ->execute(['pat' => $now, 'pby' => $memberId, 'id' => $messageId]);
        return ['action' => 'pinned', 'is_pinned' => true, 'pinned_at' => $now];
    }

    public function findMessageById(int $messageId): ?array
    {
        if ($messageId <= 0) {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id, conversation_id, sender_id FROM vf_messages WHERE id = :id LIMIT 1'
            );
            $stmt->execute(['id' => $messageId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Pobiera odizolowane reakcje Messengera dla zestawu ID wiadomości.
     *
     * @param array<int, int> $messageIds
     * @param array<int, array<string, mixed>> $reactionDefs
     * @return array<int, array<int, array<string, mixed>>>
     */
    public function reactionsForMessages(array $messageIds, int $viewerId, array $reactionDefs = []): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $messageIds), static fn (int $v): bool => $v > 0)));
        if ($cleanIds === []) {
            return [];
        }
        $this->ensureReactionsTable();
        try {
            $ph = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT r.message_id, r.member_id, r.emoji, COALESCE(m.username, 'Użytkownik') AS username
                 FROM vf_message_reactions r
                 LEFT JOIN vf_members m ON m.id = r.member_id
                 WHERE r.message_id IN ({$ph})
                 ORDER BY r.id ASC"
            );
            $stmt->execute($cleanIds);
            $grouped = [];
            foreach ($stmt->fetchAll() as $row) {
                $mid = (int) $row['message_id'];
                $rawKey = trim((string) $row['emoji']);
                if ($rawKey === '') {
                    continue;
                }
                $meta = $this->hydrateReactionMeta($rawKey, $reactionDefs);
                $bucketKey = $meta['code'];
                if (!isset($grouped[$mid][$bucketKey])) {
                    $grouped[$mid][$bucketKey] = [
                        'reaction_id' => $meta['reaction_id'],
                        'code'        => $meta['code'],
                        'label'       => $meta['label'],
                        'emoji'       => $meta['emoji'],
                        'icon_url'    => $meta['icon_url'],
                        'icon_html'   => $meta['icon_html'],
                        'color_hex'   => $meta['color_hex'],
                        'count'       => 0,
                        'mine'        => false,
                        'reacted'     => false,
                        'users'       => [],
                    ];
                }
                $grouped[$mid][$bucketKey]['count']++;
                if ((int) $row['member_id'] === $viewerId) {
                    $grouped[$mid][$bucketKey]['mine'] = true;
                    $grouped[$mid][$bucketKey]['reacted'] = true;
                }
                $grouped[$mid][$bucketKey]['users'][] = (string) $row['username'];
            }
            $out = [];
            foreach ($grouped as $mid => $byCode) {
                $out[$mid] = array_values($byCode);
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Przełącza prywatną reakcję w Messengerze (wyłącznie w tabeli vf_message_reactions —
     * bez wpływu na globalne statystyki reakcji i reputację użytkownika).
     *
     * @param array<int, array<string, mixed>> $reactionDefs
     * @return array{action: string, reactions: array<int, array<string, mixed>>}
     */
    public function toggleMessageReaction(int $messageId, int $memberId, string $reactionKey, array $reactionDefs = []): array
    {
        $this->ensureReactionsTable();

        $raw = trim($reactionKey);
        if ($raw === '') {
            return ['action' => 'invalid', 'reactions' => []];
        }

        $canonicalKey = '';
        if ($reactionDefs !== []) {
            $matched = $this->matchReactionDef($raw, $reactionDefs);
            if ($matched !== null) {
                $code = trim((string) ($matched['code'] ?? ''));
                $canonicalKey = $code !== '' ? $code : trim((string) ($matched['emoji'] ?? ''));
            }
        }
        if ($canonicalKey === '' && in_array($raw, self::ALLOWED_REACTIONS, true)) {
            $canonicalKey = $raw;
        }
        if ($canonicalKey === '') {
            return ['action' => 'invalid', 'reactions' => []];
        }

        $canonicalKey = mb_substr($canonicalKey, 0, 64);

        $sel = $this->db->prepare(
            'SELECT id, emoji FROM vf_message_reactions WHERE message_id = :mid AND member_id = :uid LIMIT 1'
        );
        $sel->execute(['mid' => $messageId, 'uid' => $memberId]);
        $existing = $sel->fetch();

        $action = 'added';
        if ($existing) {
            $existingRaw = trim((string) $existing['emoji']);
            $existingMeta = $this->hydrateReactionMeta($existingRaw, $reactionDefs);
            $isSame = ($existingRaw === $canonicalKey) || ($existingMeta['code'] === $canonicalKey);
            if ($isSame) {
                $this->db->prepare('DELETE FROM vf_message_reactions WHERE id = :id')
                    ->execute(['id' => (int) $existing['id']]);
                $action = 'removed';
            } else {
                $this->db->prepare('UPDATE vf_message_reactions SET emoji = :em, created_at = :at WHERE id = :id')
                    ->execute(['em' => $canonicalKey, 'at' => time(), 'id' => (int) $existing['id']]);
                $action = 'updated';
            }
        } else {
            $this->db->prepare(
                'INSERT INTO vf_message_reactions (message_id, member_id, emoji, created_at)
                 VALUES (:mid, :uid, :em, :at)'
            )->execute([
                'mid' => $messageId,
                'uid' => $memberId,
                'em'  => $canonicalKey,
                'at'  => time(),
            ]);
            $action = 'added';
        }

        $all = $this->reactionsForMessages([$messageId], $memberId, $reactionDefs);
        return [
            'action'    => $action,
            'reactions' => $all[$messageId] ?? [],
        ];
    }

    public function markConversationRead(int $convId, int $memberId): void
    {
        if ($convId <= 0 || $memberId <= 0) {
            return;
        }
        try {
            $this->db->prepare(
                'UPDATE vf_conversation_participants
                 SET last_read_at = :now
                 WHERE conversation_id = :cid AND member_id = :mid'
            )->execute(['now' => time(), 'cid' => $convId, 'mid' => $memberId]);
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    public function createConversation(
        int $senderId,
        string $senderName,
        int $recipientId,
        string $subject,
        string $contentHtml
    ): int {
        return $this->createConversationWithParticipants(
            $senderId,
            $senderName,
            [$recipientId],
            $subject,
            $contentHtml,
            false
        );
    }

    /**
     * @param array<int, int> $recipientIds
     */
    public function createGroupConversation(
        int $senderId,
        string $senderName,
        array $recipientIds,
        string $groupName,
        string $contentHtml
    ): int {
        return $this->createConversationWithParticipants(
            $senderId,
            $senderName,
            $recipientIds,
            $groupName,
            $contentHtml,
            true
        );
    }

    /**
     * @param array<int, int> $recipientIds
     */
    private function createConversationWithParticipants(
        int $senderId,
        string $senderName,
        array $recipientIds,
        string $subject,
        string $contentHtml,
        bool $isGroup
    ): int {
        $this->ensureSchema();
        $now = time();
        $cleanSubject = mb_substr(trim($subject), 0, 185);
        if ($cleanSubject === '') {
            $cleanSubject = $isGroup ? 'Nowa grupa' : 'Wiadomość prywatna';
        }

        $cleanRecipients = array_values(array_unique(array_filter(
            array_map('intval', $recipientIds),
            static fn (int $rid): bool => $rid > 0 && $rid !== $senderId
        )));

        $this->db->beginTransaction();
        try {
            try {
                $this->db->prepare(
                    'INSERT INTO vf_conversations (subject, is_group, starter_id, last_message_at, created_at)
                     VALUES (:subj, :igrp, :sid, :now, :now2)'
                )->execute([
                    'subj' => $cleanSubject,
                    'igrp' => $isGroup ? 1 : 0,
                    'sid'  => $senderId,
                    'now'  => $now,
                    'now2' => $now,
                ]);
            } catch (\Throwable) {
                $this->db->prepare(
                    'INSERT INTO vf_conversations (subject, starter_id, last_message_at, created_at)
                     VALUES (:subj, :sid, :now, :now2)'
                )->execute([
                    'subj' => $cleanSubject,
                    'sid'  => $senderId,
                    'now'  => $now,
                    'now2' => $now,
                ]);
            }
            $convId = (int) $this->db->lastInsertId();

            $pStmt = $this->db->prepare(
                'INSERT INTO vf_conversation_participants (conversation_id, member_id, last_read_at, is_deleted, joined_at)
                 VALUES (:cid, :mid, :read_at, 0, :joined)'
            );
            $pStmt->execute([
                'cid'     => $convId,
                'mid'     => $senderId,
                'read_at' => $now,
                'joined'  => $now,
            ]);
            foreach ($cleanRecipients as $rid) {
                $pStmt->execute([
                    'cid'     => $convId,
                    'mid'     => $rid,
                    'read_at' => 0,
                    'joined'  => $now,
                ]);
            }

            $mStmt = $this->db->prepare(
                'INSERT INTO vf_messages (conversation_id, sender_id, sender_name, content_html, created_at)
                 VALUES (:cid, :sid, :sname, :body, :at)'
            );
            $mStmt->execute([
                'cid'   => $convId,
                'sid'   => $senderId,
                'sname' => mb_substr($senderName, 0, 120),
                'body'  => $contentHtml,
                'at'    => $now,
            ]);
            $msgId = (int) $this->db->lastInsertId();

            $this->db->prepare(
                'UPDATE vf_conversations SET last_message_id = :mid, last_message_at = :at WHERE id = :cid'
            )->execute(['mid' => $msgId, 'at' => $now, 'cid' => $convId]);

            $this->db->commit();
            return $convId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function addParticipant(int $convId, int $memberId): bool
    {
        if ($convId <= 0 || $memberId <= 0) {
            return false;
        }
        $this->ensureSchema();
        try {
            $now = time();
            $this->db->prepare(
                'INSERT INTO vf_conversation_participants (conversation_id, member_id, last_read_at, is_deleted, joined_at)
                 VALUES (:cid, :mid, 0, 0, :joined)
                 ON DUPLICATE KEY UPDATE is_deleted = 0'
            )->execute([
                'cid'    => $convId,
                'mid'    => $memberId,
                'joined' => $now,
            ]);
            try {
                $this->db->prepare('UPDATE vf_conversations SET is_group = 1 WHERE id = :cid')
                    ->execute(['cid' => $convId]);
            } catch (\Throwable) {
                // Ignorujemy jeśli brak kolumny is_group
            }
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function addReply(int $convId, int $senderId, string $senderName, string $contentHtml): int
    {
        $now = time();
        $this->db->beginTransaction();
        try {
            $mStmt = $this->db->prepare(
                'INSERT INTO vf_messages (conversation_id, sender_id, sender_name, content_html, created_at)
                 VALUES (:cid, :sid, :sname, :body, :at)'
            );
            $mStmt->execute([
                'cid'   => $convId,
                'sid'   => $senderId,
                'sname' => mb_substr($senderName, 0, 120),
                'body'  => $contentHtml,
                'at'    => $now,
            ]);
            $msgId = (int) $this->db->lastInsertId();

            $this->db->prepare(
                'UPDATE vf_conversations SET last_message_id = :mid, last_message_at = :at WHERE id = :cid'
            )->execute(['mid' => $msgId, 'at' => $now, 'cid' => $convId]);

            $this->db->prepare(
                'UPDATE vf_conversation_participants
                 SET is_deleted = 0
                 WHERE conversation_id = :cid'
            )->execute(['cid' => $convId]);

            $this->db->prepare(
                'UPDATE vf_conversation_participants
                 SET last_read_at = :now
                 WHERE conversation_id = :cid AND member_id = :mid'
            )->execute(['now' => $now, 'cid' => $convId, 'mid' => $senderId]);

            $this->db->commit();
            return $msgId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function leaveConversation(int $convId, int $memberId): bool
    {
        $this->ensureSchema();
        $isGroup = false;
        try {
            $conv = $this->findConversationForMember($convId, $memberId);
            $isGroup = !empty($conv['is_group']);
        } catch (\Throwable) {
            $isGroup = false;
        }

        try {
            if ($isGroup) {
                $this->db->prepare(
                    'DELETE FROM vf_conversation_participants
                     WHERE conversation_id = :cid AND member_id = :mid'
                )->execute(['cid' => $convId, 'mid' => $memberId]);

                $cntStmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM vf_conversation_participants WHERE conversation_id = :cid AND is_deleted = 0'
                );
                $cntStmt->execute(['cid' => $convId]);
                if ((int) $cntStmt->fetchColumn() === 0) {
                    $this->db->prepare('DELETE FROM vf_conversations WHERE id = :cid')->execute(['cid' => $convId]);
                }
            } else {
                $this->db->prepare(
                    'UPDATE vf_conversation_participants
                     SET is_deleted = 1
                     WHERE conversation_id = :cid AND member_id = :mid'
                )->execute(['cid' => $convId, 'mid' => $memberId]);
            }
        } catch (\Throwable) {
            // Ignorujemy
        }
        return $isGroup;
    }
}
