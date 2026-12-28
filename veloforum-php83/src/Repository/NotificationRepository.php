<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

final class NotificationRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function unreadCount(int $recipientId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM vf_notifications WHERE recipient_id = :uid AND is_read = 0'
        );
        $stmt->execute(['uid' => $recipientId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentForMember(int $recipientId, int $limit = 30): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*, t.title AS topic_title, t.slug AS topic_slug
             FROM vf_notifications n
             LEFT JOIN vf_topics t ON t.id = n.topic_id
             WHERE n.recipient_id = :uid
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('uid', $recipientId, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function latestId(int $recipientId): int
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(MAX(id), 0) FROM vf_notifications WHERE recipient_id = :uid'
        );
        $stmt->execute(['uid' => $recipientId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function newSinceId(int $recipientId, int $afterId, int $limit = 15): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*, t.title AS topic_title, t.slug AS topic_slug
             FROM vf_notifications n
             LEFT JOIN vf_topics t ON t.id = n.topic_id
             WHERE n.recipient_id = :uid AND n.id > :after_id
             ORDER BY n.id ASC
             LIMIT :limit'
        );
        $stmt->bindValue('uid', $recipientId, PDO::PARAM_INT);
        $stmt->bindValue('after_id', max(0, $afterId), PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(30, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentUnreadForMember(int $recipientId, int $limit = 6): array
    {
        $stmt = $this->db->prepare(
            'SELECT n.*, t.title AS topic_title, t.slug AS topic_slug
             FROM vf_notifications n
             LEFT JOIN vf_topics t ON t.id = n.topic_id
             WHERE n.recipient_id = :uid AND n.is_read = 0
             ORDER BY n.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('uid', $recipientId, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(20, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $item
     * @param array<string, mixed>|null $currentUser
     */
    public static function resolveTargetUrl(array $item, ?array $currentUser = null): string
    {
        $rawTarget = trim((string) ($item['target_url'] ?? ''));
        if ($rawTarget !== '' && str_starts_with($rawTarget, '/') && !str_starts_with($rawTarget, '//')) {
            return $rawTarget;
        }

        $type = (string) ($item['type'] ?? 'system');
        $topicId = !empty($item['topic_id']) ? (int) $item['topic_id'] : null;
        $postId = !empty($item['post_id']) ? (int) $item['post_id'] : null;
        $topicSlug = trim((string) ($item['topic_slug'] ?? ''));
        if ($topicId !== null && $topicId > 0) {
            $baseTopic = $topicSlug !== '' ? "/topic/{$topicId}-" . urlencode($topicSlug) : "/topic/{$topicId}";
            return $baseTopic . ($postId ? "#post-{$postId}" : '');
        }

        $msgLower = mb_strtolower((string) ($item['message'] ?? ''));
        if (str_contains($msgLower, 'na czacie') || str_contains($msgLower, 'czacie społeczności') || str_contains($msgLower, 'czat')) {
            return '/#vf-community-chat';
        }
        if (str_contains($msgLower, 'status')) {
            return '/#vf-status-widget';
        }
        if ($type === 'message' || str_contains($msgLower, 'messenger')) {
            return '/messages';
        }
        if ($type === 'donation') {
            return '/donations';
        }
        if ($type === 'achievement') {
            if ($currentUser && !empty($currentUser['id'])) {
                return '/member/' . (int) $currentUser['id'] . '-' . urlencode((string) ($currentUser['slug'] ?? 'profil')) . '#vf-profile-achievements';
            }
            return '/notifications';
        }
        if ($type === 'warning') {
            if ($currentUser && !empty($currentUser['id'])) {
                return '/member/' . (int) $currentUser['id'] . '-' . urlencode((string) ($currentUser['slug'] ?? 'profil'));
            }
            return '/notifications';
        }
        $actorId = !empty($item['actor_id']) ? (int) $item['actor_id'] : 0;
        if ($actorId > 0) {
            return '/member/' . $actorId;
        }
        return '/notifications';
    }

    /**
     * @param array{reaction_code?: string|null, reaction_emoji?: string|null, reaction_label?: string|null, reaction_icon_url?: string|null, target_url?: string|null} $meta
     */
    public function create(
        int $recipientId,
        ?int $actorId,
        string $actorName,
        string $type,
        ?int $topicId,
        ?int $postId,
        string $message,
        array $meta = []
    ): ?int {
        if ($actorId !== null && $recipientId === $actorId) {
            return null;
        }

        $safeType = in_array($type, ['reply', 'reaction', 'mention', 'donation', 'warning', 'achievement', 'message', 'system'], true)
            ? $type
            : 'system';

        $rCode = isset($meta['reaction_code']) && trim((string) $meta['reaction_code']) !== ''
            ? mb_substr(trim((string) $meta['reaction_code']), 0, 48) : null;
        $rEmoji = isset($meta['reaction_emoji']) && trim((string) $meta['reaction_emoji']) !== ''
            ? mb_substr(trim((string) $meta['reaction_emoji']), 0, 32) : null;
        $rLabel = isset($meta['reaction_label']) && trim((string) $meta['reaction_label']) !== ''
            ? mb_substr(trim((string) $meta['reaction_label']), 0, 64) : null;
        $rIcon = isset($meta['reaction_icon_url']) && trim((string) $meta['reaction_icon_url']) !== ''
            ? mb_substr(trim((string) $meta['reaction_icon_url']), 0, 500) : null;
        $rawTargetUrl = isset($meta['target_url']) ? trim((string) $meta['target_url']) : '';
        $targetUrl = ($rawTargetUrl !== '' && str_starts_with($rawTargetUrl, '/') && !str_starts_with($rawTargetUrl, '//'))
            ? mb_substr($rawTargetUrl, 0, 500)
            : null;

        try {
            $this->db->prepare(
                'INSERT INTO vf_notifications
                 (recipient_id, actor_id, actor_name, type, topic_id, post_id, message, reaction_code, reaction_emoji, reaction_label, reaction_icon_url, target_url, is_read, created_at)
                 VALUES (:rec, :act, :aname, :type, :tid, :pid, :msg, :rcode, :remoji, :rlabel, :ricon, :turl, 0, :at)'
            )->execute([
                'rec'    => $recipientId,
                'act'    => $actorId,
                'aname'  => $actorName,
                'type'   => $safeType,
                'tid'    => $topicId,
                'pid'    => $postId,
                'msg'    => mb_substr($message, 0, 250),
                'rcode'  => $rCode,
                'remoji' => $rEmoji,
                'rlabel' => $rLabel,
                'ricon'  => $rIcon,
                'turl'   => $targetUrl,
                'at'     => time(),
            ]);
            return (int) $this->db->lastInsertId() ?: null;
        } catch (\Throwable) {
            try {
                $this->db->prepare(
                    'INSERT INTO vf_notifications
                     (recipient_id, actor_id, actor_name, type, topic_id, post_id, message, reaction_code, reaction_emoji, reaction_label, reaction_icon_url, is_read, created_at)
                     VALUES (:rec, :act, :aname, :type, :tid, :pid, :msg, :rcode, :remoji, :rlabel, :ricon, 0, :at)'
                )->execute([
                    'rec'    => $recipientId,
                    'act'    => $actorId,
                    'aname'  => $actorName,
                    'type'   => $safeType,
                    'tid'    => $topicId,
                    'pid'    => $postId,
                    'msg'    => mb_substr($message, 0, 250),
                    'rcode'  => $rCode,
                    'remoji' => $rEmoji,
                    'rlabel' => $rLabel,
                    'ricon'  => $rIcon,
                    'at'     => time(),
                ]);
                return (int) $this->db->lastInsertId() ?: null;
            } catch (\Throwable) {
                $fallbackType = in_array($safeType, ['reply', 'reaction', 'mention', 'system'], true) ? $safeType : 'system';
                $this->db->prepare(
                    'INSERT INTO vf_notifications
                     (recipient_id, actor_id, actor_name, type, topic_id, post_id, message, is_read, created_at)
                     VALUES (:rec, :act, :aname, :type, :tid, :pid, :msg, 0, :at)'
                )->execute([
                    'rec'   => $recipientId,
                    'act'   => $actorId,
                    'aname' => $actorName,
                    'type'  => $fallbackType,
                    'tid'   => $topicId,
                    'pid'   => $postId,
                    'msg'   => mb_substr($message, 0, 250),
                    'at'    => time(),
                ]);
                return (int) $this->db->lastInsertId() ?: null;
            }
        }
    }

    public function markRead(int $recipientId, int $notificationId): void
    {
        if ($notificationId <= 0) {
            return;
        }
        $this->db->prepare('UPDATE vf_notifications SET is_read = 1 WHERE id = :id AND recipient_id = :uid')
            ->execute(['id' => $notificationId, 'uid' => $recipientId]);
    }

    public function markAllRead(int $recipientId): void
    {
        $this->db->prepare('UPDATE vf_notifications SET is_read = 1 WHERE recipient_id = :uid')
            ->execute(['uid' => $recipientId]);
    }
}
