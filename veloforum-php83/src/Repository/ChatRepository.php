<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;

final class ChatRepository
{
    /** @var array<int, array<string, mixed>>|null */
    private ?array $reactionDefsCache = null;

    public function __construct(private readonly PDO $db)
    {
    }

    /** @return array<int, array<string, mixed>> */
    public function reactionDefinitions(): array
    {
        if ($this->reactionDefsCache !== null) {
            return $this->reactionDefsCache;
        }
        try {
            $rows = $this->db->query(
                'SELECT id, code, label, emoji, icon_url, points, position FROM vf_reactions ORDER BY position ASC, id ASC'
            )->fetchAll();
            if (is_array($rows)) {
                foreach ($rows as &$row) {
                    $row['color_hex'] = View::reactionColorHex($row);
                }
                unset($row);
                $this->reactionDefsCache = $rows;
            } else {
                $this->reactionDefsCache = [];
            }
        } catch (\Throwable) {
            $this->reactionDefsCache = [];
        }
        return $this->reactionDefsCache;
    }

    public function resolveReactionDef(string $key): ?array
    {
        $needle = trim($key);
        if ($needle === '') {
            return null;
        }
        foreach ($this->reactionDefinitions() as $def) {
            if ((string) ($def['code'] ?? '') === $needle || (string) ($def['emoji'] ?? '') === $needle) {
                return $def;
            }
        }
        return null;
    }

    /** @return array<int, array<string, mixed>> */
    public function recentMessages(int $limit = 45, int $afterId = 0, ?int $viewerId = null): array
    {
        try {
            $safeLimit = max(5, min(80, $limit));
            if ($afterId > 0) {
                $stmt = $this->db->prepare(
                    'SELECT c.*, m.slug, m.avatar_url,
                            g.name AS group_name, g.color_hex AS group_color,
                            g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                     FROM vf_chat_messages c
                     LEFT JOIN vf_members m ON m.id = c.member_id
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE c.id > :after_id
                     ORDER BY c.id ASC
                     LIMIT :lim'
                );
                $stmt->bindValue('after_id', $afterId, PDO::PARAM_INT);
                $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll();
            } else {
                $stmt = $this->db->prepare(
                    'SELECT sub.* FROM (
                        SELECT c.*, m.slug, m.avatar_url,
                               g.name AS group_name, g.color_hex AS group_color,
                               g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                        FROM vf_chat_messages c
                        LEFT JOIN vf_members m ON m.id = c.member_id
                        LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                        ORDER BY c.id DESC
                        LIMIT :lim
                    ) sub ORDER BY sub.id ASC'
                );
                $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                $stmt->execute();
                $rows = $stmt->fetchAll();
            }

            if ($rows === []) {
                return [];
            }

            $msgIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $reactionsMap = $this->reactionsForMessages($msgIds, $viewerId);

            foreach ($rows as &$r) {
                $id = (int) $r['id'];
                $r['reactions'] = $reactionsMap[$id] ?? [];
            }
            unset($r);

            $this->enrichMentionsInRows($rows);

            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function olderMessages(int $beforeId, int $limit = 25, ?int $viewerId = null): array
    {
        if ($beforeId <= 0) {
            return [];
        }
        try {
            $safeLimit = max(5, min(60, $limit));
            $stmt = $this->db->prepare(
                'SELECT sub.* FROM (
                    SELECT c.*, m.slug, m.avatar_url,
                           g.name AS group_name, g.color_hex AS group_color,
                           g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                    FROM vf_chat_messages c
                    LEFT JOIN vf_members m ON m.id = c.member_id
                    LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                    WHERE c.id < :before_id
                    ORDER BY c.id DESC
                    LIMIT :lim
                ) sub ORDER BY sub.id ASC'
            );
            $stmt->bindValue('before_id', $beforeId, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
            if ($rows === []) {
                return [];
            }
            $msgIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
            $reactionsMap = $this->reactionsForMessages($msgIds, $viewerId);
            foreach ($rows as &$r) {
                $r['reactions'] = $reactionsMap[(int) $r['id']] ?? [];
            }
            unset($r);
            $this->enrichMentionsInRows($rows);
            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    public function hasOlderThan(int $beforeId): bool
    {
        if ($beforeId <= 0) {
            return false;
        }
        try {
            $stmt = $this->db->prepare('SELECT 1 FROM vf_chat_messages WHERE id < :id LIMIT 1');
            $stmt->execute(['id' => $beforeId]);
            return (bool) $stmt->fetchColumn();
        } catch (\Throwable) {
            return false;
        }
    }

    public function pinnedMessage(?int $viewerId = null): ?array
    {
        try {
            $stmt = $this->db->query(
                'SELECT c.*, m.slug, m.avatar_url,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_chat_messages c
                 LEFT JOIN vf_members m ON m.id = c.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE c.is_pinned = 1
                 ORDER BY c.id DESC
                 LIMIT 1'
            );
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            $reactionsMap = $this->reactionsForMessages([(int) $row['id']], $viewerId);
            $row['reactions'] = $reactionsMap[(int) $row['id']] ?? [];
            $single = [$row];
            $this->enrichMentionsInRows($single);
            return $single[0];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param int[] $messageIds
     * @return array<int, array<int, array{emoji: string, count: int, reacted: bool, reactors: array<int, array<string, mixed>>}>>
     */
    public function reactionsForMessages(array $messageIds, ?int $viewerId = null): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $messageIds), static fn (int $i): bool => $i > 0)));
        if ($cleanIds === []) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT cr.id, cr.message_id, cr.member_id, cr.emoji, cr.created_at,
                        m.username, m.slug, m.avatar_url,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_chat_reactions cr
                 LEFT JOIN vf_members m ON m.id = cr.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE cr.message_id IN ({$placeholders})
                 ORDER BY cr.created_at ASC, cr.id ASC"
            );
            $stmt->execute($cleanIds);

            $grouped = [];
            while ($row = $stmt->fetch()) {
                $mid = (int) $row['message_id'];
                $rawEmoji = (string) $row['emoji'];
                $def = $this->resolveReactionDef($rawEmoji);
                $canonicalKey = $def ? (string) $def['code'] : $rawEmoji;
                $memberId = (int) $row['member_id'];
                $username = (string) ($row['username'] ?: ('Użytkownik #' . $memberId));
                $slug = (string) ($row['slug'] ?: strtolower($username));

                if (!isset($grouped[$mid][$canonicalKey])) {
                    $grouped[$mid][$canonicalKey] = [
                        'emoji'     => $canonicalKey,
                        'code'      => $def ? (string) $def['code'] : $canonicalKey,
                        'label'     => $def ? (string) $def['label'] : $canonicalKey,
                        'points'    => $def ? (int) ($def['points'] ?? 0) : 0,
                        'icon_html' => $def ? View::renderReactionIcon($def, 15) : View::e($rawEmoji),
                        'color_hex' => $def ? View::reactionColorHex($def) : View::reactionColorHex(['code' => $canonicalKey, 'emoji' => $rawEmoji]),
                        'count'     => 0,
                        'reacted'   => false,
                        'reactors'  => [],
                        '_firstId'  => (int) $row['id'],
                    ];
                }
                $grouped[$mid][$canonicalKey]['count']++;
                if ($viewerId !== null && $memberId === $viewerId) {
                    $grouped[$mid][$canonicalKey]['reacted'] = true;
                }
                $grouped[$mid][$canonicalKey]['reactors'][] = [
                    'id'             => $memberId,
                    'username'       => $username,
                    'slug'           => $slug,
                    'avatar_url'     => View::safeMediaUrl($row['avatar_url'] ?? null),
                    'group_name'     => (string) ($row['group_name'] ?? 'Użytkownik'),
                    'formatted_html' => View::formatUsername(
                        $username,
                        $row['group_color'] ?? null,
                        $row['group_prefix'] ?? null,
                        $row['group_suffix'] ?? null,
                        $row['group_name'] ?? null
                    ),
                    'profile_url'    => View::url('/member/' . $memberId . '-' . urlencode($slug)),
                ];
            }

            $out = [];
            foreach ($grouped as $mid => $emojiMap) {
                $items = array_values($emojiMap);
                usort($items, static function (array $a, array $b): int {
                    if ($b['count'] !== $a['count']) {
                        return $b['count'] <=> $a['count'];
                    }
                    return $a['_firstId'] <=> $b['_firstId'];
                });
                $out[$mid] = array_map(static function (array $item): array {
                    unset($item['_firstId']);
                    return $item;
                }, $items);
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public function lastMessageTimestampByMember(int $memberId): int
    {
        try {
            $stmt = $this->db->prepare('SELECT MAX(created_at) FROM vf_chat_messages WHERE member_id = :mid');
            $stmt->execute(['mid' => $memberId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    public function findById(int $messageId): ?array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM vf_chat_messages WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $messageId]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    public function send(
        int $memberId,
        string $username,
        string $rawText,
        ?string $attachmentUrl = null,
        ?string $replyToUsername = null,
        int $maxLength = 400
    ): array {
        $text = trim($rawText);
        $safeGif = self::validateKlipyUrl($attachmentUrl);

        if ($text === '' && $safeGif === null) {
            return ['ok' => false, 'error' => 'Wpisz treść wiadomości lub wybierz GIF.'];
        }

        $isAction = false;
        if (str_starts_with($text, '/me ')) {
            $isAction = true;
            $text = trim(substr($text, 4));
            if ($text === '') {
                return ['ok' => false, 'error' => 'Podaj treść akcji po /me.'];
            }
        }

        if (mb_strlen($text) > $maxLength) {
            $text = mb_substr($text, 0, $maxLength);
        }

        $bodyHtml = $this->formatBodyHtml($text);
        $replyTo = $replyToUsername !== null && trim($replyToUsername) !== ''
            ? mb_substr(trim($replyToUsername), 0, 120)
            : null;

        $stmt = $this->db->prepare(
            'INSERT INTO vf_chat_messages
             (member_id, username, body_html, attachment_url, is_action, is_pinned, reply_to_username, created_at)
             VALUES (:mid, :uname, :html, :att, :act, 0, :reply, :at)'
        );
        $stmt->execute([
            'mid'   => $memberId,
            'uname' => mb_substr($username, 0, 120),
            'html'  => $bodyHtml,
            'att'   => $safeGif,
            'act'   => $isAction ? 1 : 0,
            'reply' => $replyTo,
            'at'    => time(),
        ]);

        return ['ok' => true, 'id' => (int) $this->db->lastInsertId()];
    }

    /** @return array<int, array<string, mixed>> */
    public function toggleReaction(int $messageId, int $memberId, string $reactionKey): array
    {
        $res = $this->toggleReactionWithMeta($messageId, $memberId, $reactionKey);
        return $res['reactions'];
    }

    /**
     * @return array{reactions: array<int, array<string, mixed>>, author_id: int, added: bool, def: array<string, mixed>|null}
     */
    public function toggleReactionWithMeta(int $messageId, int $memberId, string $reactionKey): array
    {
        $targetDef = $this->resolveReactionDef($reactionKey);
        if (!$targetDef) {
            return [
                'reactions' => $this->reactionsForMessages([$messageId], $memberId)[$messageId] ?? [],
                'author_id' => 0,
                'added'     => false,
                'def'       => null,
            ];
        }

        $canonicalCode = (string) $targetDef['code'];
        $targetPoints = (int) ($targetDef['points'] ?? 0);

        $msgStmt = $this->db->prepare('SELECT member_id FROM vf_chat_messages WHERE id = :id LIMIT 1');
        $msgStmt->execute(['id' => $messageId]);
        $authorId = (int) ($msgStmt->fetchColumn() ?: 0);
        if ($authorId === $memberId) {
            return [
                'reactions' => $this->reactionsForMessages([$messageId], $memberId)[$messageId] ?? [],
                'author_id' => $authorId,
                'added'     => false,
                'def'       => null,
            ];
        }

        $check = $this->db->prepare(
            'SELECT emoji FROM vf_chat_reactions WHERE message_id = :mid AND member_id = :uid'
        );
        $check->execute(['mid' => $messageId, 'uid' => $memberId]);
        $existingKeys = array_map('strval', $check->fetchAll(PDO::FETCH_COLUMN));

        $hadSame = false;
        $oldPoints = 0;
        foreach ($existingKeys as $ek) {
            $prevDef = $this->resolveReactionDef($ek);
            if ($ek === $canonicalCode || ($prevDef && (string) $prevDef['code'] === $canonicalCode)) {
                $hadSame = true;
            }
            if ($prevDef) {
                $oldPoints += (int) ($prevDef['points'] ?? 0);
            }
        }

        $newPoints = $hadSame ? 0 : $targetPoints;
        $repDelta = $newPoints - $oldPoints;

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'DELETE FROM vf_chat_reactions WHERE message_id = :mid AND member_id = :uid'
            )->execute(['mid' => $messageId, 'uid' => $memberId]);

            if (!$hadSame) {
                $this->db->prepare(
                    'INSERT INTO vf_chat_reactions (message_id, member_id, emoji, created_at) VALUES (:mid, :uid, :em, :at)'
                )->execute(['mid' => $messageId, 'uid' => $memberId, 'em' => $canonicalCode, 'at' => time()]);
            }

            if ($authorId > 0 && $authorId !== $memberId && $repDelta !== 0) {
                $this->db->prepare(
                    'UPDATE vf_members SET reputation_points = GREATEST(0, reputation_points + :delta) WHERE id = :aid'
                )->execute(['delta' => $repDelta, 'aid' => $authorId]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return [
            'reactions' => $this->reactionsForMessages([$messageId], $memberId)[$messageId] ?? [],
            'author_id' => $authorId,
            'added'     => !$hadSame,
            'def'       => $targetDef,
        ];
    }

    /** @return array{ok: bool, body_html?: string, edited_at?: int, edited_by?: string, error?: string} */
    public function editMessage(
        int $messageId,
        string $rawText,
        string $editorName,
        int $maxLength = 400
    ): array {
        $existing = $this->findById($messageId);
        if (!$existing) {
            return ['ok' => false, 'error' => 'Wiadomość nie istnieje.'];
        }
        $text = trim($rawText);
        if ($text === '') {
            return ['ok' => false, 'error' => 'Treść wiadomości nie może być pusta.'];
        }

        $isAction = false;
        if (str_starts_with($text, '/me ')) {
            $isAction = true;
            $text = trim(substr($text, 4));
            if ($text === '') {
                return ['ok' => false, 'error' => 'Podaj treść akcji po /me.'];
            }
        }

        if (mb_strlen($text) > $maxLength) {
            $text = mb_substr($text, 0, $maxLength);
        }

        $bodyHtml = $this->formatBodyHtml($text);
        $now = time();
        $cleanEditor = mb_substr(trim($editorName), 0, 120);

        $this->db->prepare(
            'UPDATE vf_chat_messages
             SET body_html = :html, is_action = :act, edited_at = :eat, edited_by = :eby
             WHERE id = :id'
        )->execute([
            'html' => $bodyHtml,
            'act'  => $isAction ? 1 : 0,
            'eat'  => $now,
            'eby'  => $cleanEditor,
            'id'   => $messageId,
        ]);

        $rows = [[
            'body_html'         => $bodyHtml,
            'reply_to_username' => $existing['reply_to_username'] ?? null,
        ]];
        $this->enrichMentionsInRows($rows);

        return [
            'ok'        => true,
            'body_html' => (string) $rows[0]['body_html'],
            'is_action' => $isAction,
            'edited_at' => $now,
            'edited_by' => $cleanEditor,
        ];
    }

    public static function htmlToPlainText(string $html, bool $isAction = false): string
    {
        $text = preg_replace_callback(
            '/<div\b[^>]*class="[^"]*\bvf-chat-embed\b[^"]*"[^>]*data-raw-url="([^"]+)"[^>]*>[\s\S]*?<\/div>\s*/i',
            static fn (array $m): string => html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') . ' ',
            $html
        ) ?? $html;
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim($text);
        if ($isAction && $text !== '' && !str_starts_with($text, '/me ')) {
            $text = '/me ' . $text;
        }
        return $text;
    }

    public function deleteMessage(int $messageId): void
    {
        $this->db->prepare('DELETE FROM vf_chat_messages WHERE id = :id')->execute(['id' => $messageId]);
    }

    public function togglePin(int $messageId): bool
    {
        $msg = $this->findById($messageId);
        if (!$msg) {
            return false;
        }
        $wasPinned = (int) ($msg['is_pinned'] ?? 0) === 1;
        $this->db->exec('UPDATE vf_chat_messages SET is_pinned = 0 WHERE is_pinned = 1');
        if (!$wasPinned) {
            $this->db->prepare('UPDATE vf_chat_messages SET is_pinned = 1 WHERE id = :id')->execute(['id' => $messageId]);
            return true;
        }
        return false;
    }

    public function clearAll(): void
    {
        $this->db->exec('DELETE FROM vf_chat_reactions');
        $this->db->exec('DELETE FROM vf_chat_messages');
    }

    public function muteMember(int $memberId, int $minutes): void
    {
        $until = $minutes > 0 ? time() + ($minutes * 60) : null;
        $this->db->prepare('UPDATE vf_members SET chat_muted_until = :until WHERE id = :id')
            ->execute(['until' => $until, 'id' => $memberId]);
    }

    public function muteMemberWithReason(
        int $memberId,
        int $minutes,
        string $reason,
        int $moderatorId,
        string $moderatorName
    ): ?array {
        $targetStmt = $this->db->prepare('SELECT id, username FROM vf_members WHERE id = :id LIMIT 1');
        $targetStmt->execute(['id' => $memberId]);
        $target = $targetStmt->fetch();
        if (!$target) {
            return null;
        }

        $cleanReason = trim(mb_substr($reason, 0, 240));
        $until = $minutes > 0 ? time() + ($minutes * 60) : null;

        try {
            $this->db->prepare('UPDATE vf_members SET chat_muted_until = :until, chat_mute_reason = :reason WHERE id = :id')
                ->execute([
                    'until'  => $until,
                    'reason' => $minutes > 0 ? ($cleanReason !== '' ? $cleanReason : null) : null,
                    'id'     => $memberId,
                ]);
        } catch (\Throwable) {
            $this->muteMember($memberId, $minutes);
        }

        try {
            $this->db->prepare(
                'INSERT INTO vf_chat_ban_logs
                 (moderator_id, moderator_name, target_member_id, target_username, action, duration_minutes, reason, created_at)
                 VALUES (:mid, :mname, :tid, :tname, :act, :dur, :reason, :at)'
            )->execute([
                'mid'    => $moderatorId,
                'mname'  => mb_substr($moderatorName, 0, 120),
                'tid'    => $memberId,
                'tname'  => (string) $target['username'],
                'act'    => $minutes > 0 ? 'ban' : 'unban',
                'dur'    => max(0, $minutes),
                'reason' => $cleanReason !== '' ? $cleanReason : null,
                'at'     => time(),
            ]);
        } catch (\Throwable) {
            // Ignorujemy jeśli tabela logów jeszcze nie istnieje
        }

        return [
            'id'       => $memberId,
            'username' => (string) $target['username'],
            'until'    => $until,
        ];
    }

    public function logClearHistory(int $moderatorId, string $moderatorName): void
    {
        try {
            $this->db->prepare(
                'INSERT INTO vf_chat_ban_logs
                 (moderator_id, moderator_name, target_member_id, target_username, action, duration_minutes, reason, created_at)
                 VALUES (:mid, :mname, NULL, :tname, :act, 0, :reason, :at)'
            )->execute([
                'mid'    => $moderatorId,
                'mname'  => mb_substr($moderatorName, 0, 120),
                'tname'  => 'Czat społeczności',
                'act'    => 'clear',
                'reason' => 'Wyczyszczono historię wiadomości czatu',
                'at'     => time(),
            ]);
        } catch (\Throwable) {
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function banHistory(int $limit = 40): array
    {
        try {
            $safeLimit = max(5, min(100, $limit));
            $stmt = $this->db->prepare(
                'SELECT id, moderator_id, moderator_name, target_member_id, target_username, action, duration_minutes, reason, created_at
                 FROM vf_chat_ban_logs
                 ORDER BY created_at DESC, id DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function touchTyping(int $memberId, string $username, bool $isTyping = true): void
    {
        try {
            if (!$isTyping) {
                $this->db->prepare('DELETE FROM vf_chat_typing WHERE member_id = :mid')
                    ->execute(['mid' => $memberId]);
                return;
            }
            $this->db->prepare(
                'INSERT INTO vf_chat_typing (member_id, username, updated_at)
                 VALUES (:mid, :uname, :now)
                 ON DUPLICATE KEY UPDATE username = VALUES(username), updated_at = VALUES(updated_at)'
            )->execute([
                'mid'   => $memberId,
                'uname' => mb_substr($username, 0, 120),
                'now'   => time(),
            ]);
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    public function touchChatPresence(int $memberId): void
    {
        if ($memberId <= 0) {
            return;
        }
        $now = time();
        try {
            $this->db->prepare('UPDATE vf_members SET last_activity_at = :now WHERE id = :id AND is_banned = 0')
                ->execute(['now' => $now, 'id' => $memberId]);
            $this->db->prepare('UPDATE vf_presence SET updated_at = :now WHERE member_id = :id')
                ->execute(['now' => $now, 'id' => $memberId]);
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function activeTypingUsers(?int $excludeMemberId = null, int $limit = 20): array
    {
        try {
            $now = time();
            $cutoff = $now - 7;
            $this->db->prepare('DELETE FROM vf_chat_typing WHERE updated_at < :cutoff')
                ->execute(['cutoff' => $cutoff - 15]);
            $stmt = $this->db->prepare(
                'SELECT t.member_id,
                        COALESCE(m.username, t.username) AS username,
                        COALESCE(m.slug, LOWER(t.username)) AS slug,
                        m.avatar_url,
                        g.color_hex AS group_color,
                        g.name AS group_name,
                        g.prefix_html AS group_prefix,
                        g.suffix_html AS group_suffix
                 FROM vf_chat_typing t
                 INNER JOIN vf_members m ON m.id = t.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE t.updated_at >= :cutoff
                   AND m.is_banned = 0
                   AND (m.chat_muted_until IS NULL OR m.chat_muted_until <= :now)
                 ORDER BY t.updated_at DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $stmt->bindValue('now', $now, PDO::PARAM_INT);
            $stmt->bindValue('lim', max(1, min(30, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            $out = [];
            foreach ($stmt->fetchAll() as $row) {
                $mid = (int) $row['member_id'];
                if ($excludeMemberId !== null && $mid === $excludeMemberId) {
                    continue;
                }
                $uname = (string) $row['username'];
                $slug = (string) ($row['slug'] ?: strtolower($uname));
                $out[] = [
                    'id'             => $mid,
                    'username'       => $uname,
                    'avatar_url'     => View::safeMediaUrl($row['avatar_url'] ?? null),
                    'group_color'    => (string) ($row['group_color'] ?: '#2563eb'),
                    'formatted_html' => View::formatUsername(
                        $uname,
                        $row['group_color'] ?? null,
                        $row['group_prefix'] ?? null,
                        $row['group_suffix'] ?? null,
                        $row['group_name'] ?? null
                    ),
                    'profile_url'    => View::url('/member/' . $mid . '-' . urlencode($slug)),
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function onlineChatUsers(int $limit = 24): array
    {
        $cutoff = time() - 600;
        $seen = [];
        $list = [];
        try {
            $stmt = $this->db->prepare(
                'SELECT p.member_id AS id,
                        COALESCE(m.username, p.username) AS username,
                        COALESCE(m.slug, p.slug) AS slug,
                        COALESCE(m.avatar_url, p.avatar_url) AS avatar_url,
                        COALESCE(g.color_hex, p.group_color, \'#2563eb\') AS group_color,
                        COALESCE(g.name, p.group_name, \'Użytkownik\') AS group_name,
                        COALESCE(g.prefix_html, \'\') AS group_prefix,
                        COALESCE(g.suffix_html, \'\') AS group_suffix,
                        MAX(p.updated_at) AS last_seen
                 FROM vf_presence p
                 LEFT JOIN vf_members m ON m.id = p.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE p.updated_at >= :cutoff AND p.member_id IS NOT NULL
                   AND (m.id IS NULL OR m.is_banned = 0)
                 GROUP BY p.member_id, username, slug, avatar_url, group_color, group_name, group_prefix, group_suffix
                 ORDER BY last_seen DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $stmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) {
                $mid = (int) ($row['id'] ?? 0);
                if ($mid <= 0 || isset($seen[$mid])) {
                    continue;
                }
                $seen[$mid] = true;
                $uname = (string) $row['username'];
                $slug = (string) ($row['slug'] ?: strtolower($uname));
                $list[] = [
                    'id'             => $mid,
                    'username'       => $uname,
                    'slug'           => $slug,
                    'avatar_url'     => View::safeMediaUrl($row['avatar_url'] ?? null),
                    'group_color'    => (string) $row['group_color'],
                    'group_name'     => (string) $row['group_name'],
                    'formatted_html' => View::formatUsername($uname, $row['group_color'], $row['group_prefix'], $row['group_suffix'], $row['group_name']),
                    'profile_url'    => View::url('/member/' . $mid . '-' . urlencode($slug)),
                ];
            }

            if (count($list) < $limit) {
                $mStmt = $this->db->prepare(
                    'SELECT m.id, m.username, m.slug, m.avatar_url,
                            g.color_hex AS group_color, g.name AS group_name,
                            g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                     FROM vf_members m
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE m.is_banned = 0 AND m.last_activity_at IS NOT NULL AND m.last_activity_at >= :cutoff
                     ORDER BY m.last_activity_at DESC
                     LIMIT :lim'
                );
                $mStmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
                $mStmt->bindValue('lim', $limit, PDO::PARAM_INT);
                $mStmt->execute();
                foreach ($mStmt->fetchAll() as $row) {
                    $mid = (int) ($row['id'] ?? 0);
                    if ($mid <= 0 || isset($seen[$mid])) {
                        continue;
                    }
                    $seen[$mid] = true;
                    $uname = (string) $row['username'];
                    $slug = (string) ($row['slug'] ?: strtolower($uname));
                    $list[] = [
                        'id'             => $mid,
                        'username'       => $uname,
                        'slug'           => $slug,
                        'avatar_url'     => View::safeMediaUrl($row['avatar_url'] ?? null),
                        'group_color'    => (string) ($row['group_color'] ?: '#2563eb'),
                        'group_name'     => (string) ($row['group_name'] ?? 'Użytkownik'),
                        'formatted_html' => View::formatUsername($uname, $row['group_color'] ?? null, $row['group_prefix'] ?? null, $row['group_suffix'] ?? null, $row['group_name'] ?? null),
                        'profile_url'    => View::url('/member/' . $mid . '-' . urlencode($slug)),
                    ];
                }
            }
        } catch (\Throwable) {
        }
        return array_slice($list, 0, $limit);
    }

    /** @return array<int, array{id: int, username: string}> */
    public function extractMentionedMembers(string $rawText, ?string $replyToUsername = null): array
    {
        $names = [];
        if (preg_match_all('/(?<![A-Za-z0-9_])@([A-Za-z0-9_.-]{2,40})/u', $rawText, $matches)) {
            foreach ($matches[1] as $n) {
                $names[mb_strtolower($n)] = true;
            }
        }
        if ($replyToUsername !== null && trim($replyToUsername) !== '') {
            $names[mb_strtolower(trim($replyToUsername))] = true;
        }
        if ($names === []) {
            return [];
        }
        try {
            $keys = array_slice(array_keys($names), 0, 8);
            $placeholders = implode(',', array_fill(0, count($keys), '?'));
            $stmt = $this->db->prepare("SELECT id, username FROM vf_members WHERE is_banned = 0 AND LOWER(username) IN ({$placeholders})");
            $stmt->execute($keys);
            return array_map(
                static fn (array $r): array => ['id' => (int) $r['id'], 'username' => (string) $r['username']],
                $stmt->fetchAll()
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function mutedMembers(): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT m.id, m.username, m.slug, m.chat_muted_until, m.chat_mute_reason,
                        g.color_hex AS group_color, g.name AS group_name
                 FROM vf_members m
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE m.chat_muted_until IS NOT NULL AND m.chat_muted_until > :now
                 ORDER BY m.chat_muted_until DESC'
            );
            $stmt->execute(['now' => time()]);
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function statsSummary(): array
    {
        try {
            return [
                'messages' => (int) $this->db->query('SELECT COUNT(*) FROM vf_chat_messages')->fetchColumn(),
                'muted'    => count($this->mutedMembers()),
            ];
        } catch (\Throwable) {
            return ['messages' => 0, 'muted' => 0];
        }
    }

    /**
     * Returns Top 5 chat authors (all-time), current calendar month Chat King,
     * and the logged-in viewer's rank + totals for the chat footer panel.
     *
     * @return array{
     *   month_label: string,
     *   total_messages: int,
     *   top5: array<int, array<string, mixed>>,
     *   monthly_king: array<string, mixed>|null,
     *   viewer: array<string, mixed>|null
     * }
     */
    public function leaderboardStats(?int $viewerId = null): array
    {
        $monthsPl = [
            1  => 'Styczeń',
            2  => 'Luty',
            3  => 'Marzec',
            4  => 'Kwiecień',
            5  => 'Maj',
            6  => 'Czerwiec',
            7  => 'Lipiec',
            8  => 'Sierpień',
            9  => 'Wrzesień',
            10 => 'Październik',
            11 => 'Listopad',
            12 => 'Grudzień',
        ];
        $monthNum = (int) date('n');
        $yearNum = (int) date('Y');
        $monthLabel = ($monthsPl[$monthNum] ?? date('F')) . ' ' . $yearNum;
        $monthStart = mktime(0, 0, 0, $monthNum, 1, $yearNum) ?: (time() - 30 * 86400);

        $result = [
            'month_label'    => $monthLabel,
            'total_messages' => 0,
            'top5'           => [],
            'monthly_king'   => null,
            'viewer'         => null,
        ];

        $formatEntry = static function (array $row, ?int $rank = null): array {
            $mid = (int) ($row['member_id'] ?? $row['id'] ?? 0);
            $uname = (string) ($row['username'] ?? ('Użytkownik #' . $mid));
            $slug = (string) ($row['slug'] ?: strtolower($uname));
            $entry = [
                'member_id'      => $mid,
                'username'       => $uname,
                'slug'           => $slug,
                'avatar_url'     => View::safeMediaUrl($row['avatar_url'] ?? null),
                'group_color'    => (string) ($row['group_color'] ?: '#2563eb'),
                'group_name'     => (string) ($row['group_name'] ?? 'Użytkownik'),
                'formatted_html' => View::formatUsername(
                    $uname,
                    $row['group_color'] ?? null,
                    $row['group_prefix'] ?? null,
                    $row['group_suffix'] ?? null,
                    $row['group_name'] ?? null
                ),
                'profile_url'    => View::url('/member/' . $mid . '-' . urlencode($slug)),
                'count'          => (int) ($row['msg_count'] ?? 0),
            ];
            if ($rank !== null) {
                $entry['rank'] = $rank;
            }
            return $entry;
        };

        try {
            $result['total_messages'] = (int) $this->db->query('SELECT COUNT(*) FROM vf_chat_messages')->fetchColumn();

            $topStmt = $this->db->query(
                'SELECT c.member_id,
                        COALESCE(m.username, MAX(c.username)) AS username,
                        COALESCE(m.slug, LOWER(MAX(c.username))) AS slug,
                        m.avatar_url,
                        g.name AS group_name,
                        g.color_hex AS group_color,
                        g.prefix_html AS group_prefix,
                        g.suffix_html AS group_suffix,
                        COUNT(*) AS msg_count,
                        MAX(c.created_at) AS last_at
                 FROM vf_chat_messages c
                 LEFT JOIN vf_members m ON m.id = c.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE c.member_id > 0
                 GROUP BY c.member_id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                 ORDER BY msg_count DESC, last_at DESC, c.member_id ASC
                 LIMIT 5'
            );
            $rankIdx = 1;
            foreach ($topStmt->fetchAll() as $row) {
                $result['top5'][] = $formatEntry($row, $rankIdx);
                $rankIdx++;
            }

            $kingStmt = $this->db->prepare(
                'SELECT c.member_id,
                        COALESCE(m.username, MAX(c.username)) AS username,
                        COALESCE(m.slug, LOWER(MAX(c.username))) AS slug,
                        m.avatar_url,
                        g.name AS group_name,
                        g.color_hex AS group_color,
                        g.prefix_html AS group_prefix,
                        g.suffix_html AS group_suffix,
                        COUNT(*) AS msg_count,
                        MAX(c.created_at) AS last_at
                 FROM vf_chat_messages c
                 LEFT JOIN vf_members m ON m.id = c.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE c.member_id > 0 AND c.created_at >= :month_start
                 GROUP BY c.member_id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                 ORDER BY msg_count DESC, last_at DESC, c.member_id ASC
                 LIMIT 1'
            );
            $kingStmt->bindValue('month_start', $monthStart, PDO::PARAM_INT);
            $kingStmt->execute();
            $kingRow = $kingStmt->fetch();
            if ($kingRow) {
                $result['monthly_king'] = $formatEntry($kingRow);
            }

            if ($viewerId !== null && $viewerId > 0) {
                $vStmt = $this->db->prepare(
                    'SELECT m.id AS member_id, m.username, m.slug, m.avatar_url,
                            g.name AS group_name, g.color_hex AS group_color,
                            g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                     FROM vf_members m
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE m.id = :vid
                     LIMIT 1'
                );
                $vStmt->execute(['vid' => $viewerId]);
                $vRow = $vStmt->fetch();
                if ($vRow) {
                    $vcStmt = $this->db->prepare(
                        'SELECT COUNT(*) AS total_cnt,
                                SUM(CASE WHEN created_at >= :month_start THEN 1 ELSE 0 END) AS month_cnt,
                                MAX(created_at) AS last_at
                         FROM vf_chat_messages
                         WHERE member_id = :vid'
                    );
                    $vcStmt->bindValue('month_start', $monthStart, PDO::PARAM_INT);
                    $vcStmt->bindValue('vid', $viewerId, PDO::PARAM_INT);
                    $vcStmt->execute();
                    $vcRow = $vcStmt->fetch() ?: [];
                    $viewerCount = (int) ($vcRow['total_cnt'] ?? 0);
                    $viewerMonthCount = (int) ($vcRow['month_cnt'] ?? 0);
                    $viewerLastAt = (int) ($vcRow['last_at'] ?? 0);

                    $viewerRank = null;
                    if ($viewerCount > 0) {
                        $rStmt = $this->db->prepare(
                            'SELECT COUNT(*) FROM (
                                SELECT member_id, COUNT(*) AS cnt, MAX(created_at) AS last_at
                                FROM vf_chat_messages
                                WHERE member_id > 0 AND member_id <> :vid
                                GROUP BY member_id
                                HAVING cnt > :vcnt
                                    OR (cnt = :vcnt2 AND last_at > :vlast)
                                    OR (cnt = :vcnt3 AND last_at = :vlast2 AND member_id < :vid2)
                            ) ranked'
                        );
                        $rStmt->bindValue('vid', $viewerId, PDO::PARAM_INT);
                        $rStmt->bindValue('vcnt', $viewerCount, PDO::PARAM_INT);
                        $rStmt->bindValue('vcnt2', $viewerCount, PDO::PARAM_INT);
                        $rStmt->bindValue('vlast', $viewerLastAt, PDO::PARAM_INT);
                        $rStmt->bindValue('vcnt3', $viewerCount, PDO::PARAM_INT);
                        $rStmt->bindValue('vlast2', $viewerLastAt, PDO::PARAM_INT);
                        $rStmt->bindValue('vid2', $viewerId, PDO::PARAM_INT);
                        $rStmt->execute();
                        $viewerRank = ((int) $rStmt->fetchColumn()) + 1;
                    }

                    $inTop5 = false;
                    foreach ($result['top5'] as $tItem) {
                        if ((int) $tItem['member_id'] === $viewerId) {
                            $inTop5 = true;
                            break;
                        }
                    }
                    $neededForTop5 = 0;
                    if (!$inTop5 && count($result['top5']) >= 5) {
                        $fifthCount = (int) ($result['top5'][4]['count'] ?? 0);
                        $neededForTop5 = max(1, ($fifthCount - $viewerCount) + 1);
                    }

                    $viewerPayload = $formatEntry($vRow, $viewerRank);
                    $viewerPayload['count'] = $viewerCount;
                    $viewerPayload['monthly_count'] = $viewerMonthCount;
                    $viewerPayload['rank'] = $viewerRank;
                    $viewerPayload['needed_for_top5'] = $neededForTop5;
                    $result['viewer'] = $viewerPayload;
                }
            }
        } catch (\Throwable) {
        }

        return $result;
    }

    public static function validateKlipyUrl(?string $url): ?string
    {
        $raw = trim((string) $url);
        if ($raw === '' || strlen($raw) > 500) {
            return null;
        }
        if (str_starts_with($raw, 'data:image/')) {
            return null;
        }
        $parts = @parse_url($raw);
        if (!is_array($parts)) {
            return null;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') {
            return null;
        }
        if ($host === 'klipy.com' || str_ends_with($host, '.klipy.com') || str_ends_with($host, '.klipy.co')) {
            return $raw;
        }
        return null;
    }

    private function formatBodyHtml(string $text): string
    {
        $placeholders = [];
        $idx = 0;

        // 1. Extract http(s) URLs before escaping & @mention parsing so URLs with '@' stay intact
        $tokenized = preg_replace_callback(
            '~https?://[^\s<>"\']+~iu',
            static function (array $m) use (&$placeholders, &$idx): string {
                $rawUrl = $m[0];
                $trailing = '';
                while ($rawUrl !== '' && preg_match('/[.,!?;:)\]]$/u', $rawUrl)) {
                    $trailing = substr($rawUrl, -1) . $trailing;
                    $rawUrl = substr($rawUrl, 0, -1);
                }
                if ($rawUrl === '' || !filter_var($rawUrl, FILTER_VALIDATE_URL)) {
                    return $m[0];
                }
                $parts = parse_url($rawUrl);
                $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                $host = strtolower((string) ($parts['host'] ?? ''));
                if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
                    return $m[0];
                }

                $safeUrl = View::e($rawUrl);
                $token = '%%VF_URL_' . (++$idx) . '%%';

                // Check YouTube URL (watch?v=, youtu.be/, shorts/, live/, embed/)
                $ytId = null;
                if (
                    $host === 'youtu.be'
                    || $host === 'youtube.com'
                    || $host === 'www.youtube.com'
                    || $host === 'm.youtube.com'
                    || $host === 'music.youtube.com'
                ) {
                    $path = (string) ($parts['path'] ?? '');
                    if ($host === 'youtu.be') {
                        if (preg_match('~^/([A-Za-z0-9_-]{11})(?:/|$)~', $path, $ym)) {
                            $ytId = $ym[1];
                        }
                    } else {
                        $queryArr = [];
                        parse_str((string) ($parts['query'] ?? ''), $queryArr);
                        if (!empty($queryArr['v']) && is_string($queryArr['v']) && preg_match('/^[A-Za-z0-9_-]{11}$/', $queryArr['v'])) {
                            $ytId = $queryArr['v'];
                        } elseif (preg_match('~^/(?:shorts|embed|live)/([A-Za-z0-9_-]{11})(?:/|$)~', $path, $ym)) {
                            $ytId = $ym[1];
                        }
                    }
                }

                if ($ytId !== null) {
                    $embedSrc = 'https://www.youtube-nocookie.com/embed/' . $ytId;
                    $placeholders[$token] =
                        '<div class="vf-chat-embed vf-chat-embed-yt" data-raw-url="' . $safeUrl . '">'
                        . '<div class="vf-chat-yt-ratio">'
                        . '<iframe src="' . $embedSrc . '" title="Film YouTube" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>'
                        . '</div>'
                        . '<a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer ugc" class="vf-chat-embed-link">YouTube · Otwórz w nowej karcie ↗</a>'
                        . '</div>';
                    return $token . $trailing;
                }

                // Check direct image URL
                $pathOnly = (string) ($parts['path'] ?? '');
                if (preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/i', $pathOnly)) {
                    $placeholders[$token] =
                        '<div class="vf-chat-embed vf-chat-embed-img" data-raw-url="' . $safeUrl . '">'
                        . '<button type="button" class="vf-chat-embed-img-btn" data-vf-lightbox-src="' . $safeUrl . '" data-vf-lightbox-alt="Obraz udostępniony na czacie" title="Kliknij, aby powiększyć">'
                        . '<img src="' . $safeUrl . '" alt="Obraz udostępniony na czacie" loading="eager" decoding="async">'
                        . '</button>'
                        . '</div>';
                    return $token . $trailing;
                }

                // Regular safe clickable URL
                $displayUrl = mb_strlen($rawUrl) > 64 ? (mb_substr($rawUrl, 0, 61) . '…') : $rawUrl;
                $placeholders[$token] = '<a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer ugc" class="vf-chat-link">' . View::e($displayUrl) . '</a>';
                return $token . $trailing;
            },
            $text
        ) ?? $text;

        $escaped = View::e($tokenized);
        $escaped = nl2br($escaped, false);
        $escaped = preg_replace(
            '/(?<![A-Za-z0-9_])@([A-Za-z0-9_.-]{2,40})/u',
            '<span class="vf-chat-mention"><span class="vf-chat-mention-at">@</span>$1</span>',
            $escaped
        ) ?? $escaped;

        if ($placeholders !== []) {
            $escaped = strtr($escaped, $placeholders);
        }
        return $escaped;
    }

    /**
     * Resolves @mentions (both new and legacy vf-mention-chip markup) and reply_to_username
     * against vf_members + vf_groups so only the nickname receives group formatting while '@' stays plain.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    private function enrichMentionsInRows(array &$rows): void
    {
        if ($rows === []) {
            return;
        }

        $namesLower = [];
        $chipRegex = '/<span class="(?:vf-mention-chip|vf-chat-mention)">(?:<span class="vf-chat-mention-at">@<\/span>|@)([A-Za-z0-9_.-]{2,40})<\/span>/u';
        $rawRegex = '/(?<![A-Za-z0-9_\/">])@([A-Za-z0-9_.-]{2,40})/u';

        foreach ($rows as $r) {
            $html = (string) ($r['body_html'] ?? '');
            if ($html !== '') {
                if (preg_match_all($chipRegex, $html, $m1)) {
                    foreach ($m1[1] as $n) {
                        $namesLower[mb_strtolower($n)] = true;
                    }
                }
                if (preg_match_all($rawRegex, $html, $m2)) {
                    foreach ($m2[1] as $n) {
                        $namesLower[mb_strtolower($n)] = true;
                    }
                }
            }
            $replyTo = trim((string) ($r['reply_to_username'] ?? ''));
            if ($replyTo !== '') {
                $namesLower[mb_strtolower($replyTo)] = true;
            }
        }

        $membersByLower = [];
        if ($namesLower !== []) {
            try {
                $keys = array_keys($namesLower);
                $placeholders = implode(',', array_fill(0, count($keys), '?'));
                $stmt = $this->db->prepare(
                    "SELECT m.id, m.username, m.slug,
                            g.name AS group_name, g.color_hex AS group_color,
                            g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                     FROM vf_members m
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE LOWER(m.username) IN ({$placeholders})"
                );
                $stmt->execute($keys);
                while ($m = $stmt->fetch()) {
                    $membersByLower[mb_strtolower((string) $m['username'])] = $m;
                }
            } catch (\Throwable) {
                $membersByLower = [];
            }
        }

        $renderMention = static function (string $matchedName) use ($membersByLower): string {
            $lower = mb_strtolower($matchedName);
            $member = $membersByLower[$lower] ?? null;
            if (!$member) {
                return '<span class="vf-chat-mention"><span class="vf-chat-mention-at">@</span><span>' . View::e($matchedName) . '</span></span>';
            }
            $mid = (int) $member['id'];
            $slug = (string) ($member['slug'] ?? strtolower((string) $member['username']));
            $url = View::url('/member/' . $mid . '-' . urlencode($slug));
            $formatted = View::formatUsername(
                (string) $member['username'],
                $member['group_color'] ?? null,
                $member['group_prefix'] ?? null,
                $member['group_suffix'] ?? null,
                $member['group_name'] ?? null
            );
            return '<a href="' . View::e($url) . '" class="vf-chat-mention"><span class="vf-chat-mention-at">@</span>' . $formatted . '</a>';
        };

        foreach ($rows as &$r) {
            $html = (string) ($r['body_html'] ?? '');
            if ($html !== '') {
                $html = preg_replace_callback($chipRegex, static fn (array $m): string => $renderMention($m[1]), $html) ?? $html;
                $html = preg_replace_callback($rawRegex, static fn (array $m): string => $renderMention($m[1]), $html) ?? $html;
                $r['body_html'] = $html;
            }
            $replyTo = trim((string) ($r['reply_to_username'] ?? ''));
            if ($replyTo !== '') {
                $rm = $membersByLower[mb_strtolower($replyTo)] ?? null;
                $r['reply_to_html'] = $rm
                    ? View::formatUsername(
                        (string) $rm['username'],
                        $rm['group_color'] ?? null,
                        $rm['group_prefix'] ?? null,
                        $rm['group_suffix'] ?? null,
                        $rm['group_name'] ?? null
                    )
                    : View::e($replyTo);
            } else {
                $r['reply_to_html'] = null;
            }
        }
        unset($r);
    }
}
