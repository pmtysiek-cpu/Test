<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;

final class StatusRepository
{
    public const ALLOWED_MOODS = ['none', 'gaming', 'coding', 'music', 'chill', 'idea'];

    public function __construct(private readonly PDO $db)
    {
    }

    /**
     * Pobiera ostatnie aktualizacje statusów wraz z autorem, grupą, reakcjami i odpowiedziami.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listRecent(int $limit = 10, ?int $viewerId = null): array
    {
        $safeLimit = max(1, min(30, $limit));
        $stmt = $this->db->prepare(
            "SELECT s.id, s.member_id, s.author_name, s.content, s.mood, s.created_at,
                    m.username AS live_username, m.slug AS author_slug, m.avatar_url AS author_avatar,
                    g.color_hex AS author_color, g.prefix_html AS author_prefix, g.suffix_html AS author_suffix, g.name AS author_group_name
             FROM vf_status_updates s
             LEFT JOIN vf_members m ON m.id = s.member_id
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT {$safeLimit}"
        );
        $stmt->execute();
        return $this->hydrateStatuses($stmt->fetchAll(), $viewerId);
    }

    /**
     * Pobiera aktualizacje statusów wybranego użytkownika (na profil).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listByMember(int $memberId, int $limit = 15, ?int $viewerId = null): array
    {
        $safeLimit = max(1, min(30, $limit));
        $stmt = $this->db->prepare(
            "SELECT s.id, s.member_id, s.author_name, s.content, s.mood, s.created_at,
                    m.username AS live_username, m.slug AS author_slug, m.avatar_url AS author_avatar,
                    g.color_hex AS author_color, g.prefix_html AS author_prefix, g.suffix_html AS author_suffix, g.name AS author_group_name
             FROM vf_status_updates s
             LEFT JOIN vf_members m ON m.id = s.member_id
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE s.member_id = :mid
             ORDER BY s.created_at DESC, s.id DESC
             LIMIT {$safeLimit}"
        );
        $stmt->execute(['mid' => $memberId]);
        return $this->hydrateStatuses($stmt->fetchAll(), $viewerId);
    }

    public function countByMember(int $memberId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_status_updates WHERE member_id = :mid');
        $stmt->execute(['mid' => $memberId]);
        return (int) $stmt->fetchColumn();
    }

    public function countTodayByMember(int $memberId): int
    {
        $todayStart = strtotime('today') ?: (time() - (time() % 86400));
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM vf_status_updates WHERE member_id = :mid AND created_at >= :since'
        );
        $stmt->execute(['mid' => $memberId, 'since' => $todayStart]);
        return (int) $stmt->fetchColumn();
    }

    /**
     * Agreguje dzienną aktywność użytkownika (posty + tematy + statusy + opcjonalnie czas online)
     * za ostatnie N dni (domyślnie 84 = 12 tyg.) w jednym zapytaniu SQL.
     *
     * @param array<string, int> $onlineDailySeconds Mapa ['YYYY-MM-DD' => sekundy]
     * @return array{cells: array<int, array{date: string, label: string, count: int, online_seconds: int, online_label: string, level: int}>, total: int, total_online_seconds: int, active_days: int}
     */
    public function dailyActivityForMember(int $memberId, int $days = 84, array $onlineDailySeconds = []): array
    {
        $safeDays = max(7, min(180, $days));
        $todayStart = strtotime('today');
        $sinceTs = $todayStart - (($safeDays - 1) * 86400);

        $countsByDate = [];
        try {
            $stmt = $this->db->prepare(
                "SELECT day_key, COUNT(*) AS cnt FROM (
                    SELECT FROM_UNIXTIME(created_at, '%Y-%m-%d') AS day_key
                    FROM vf_posts
                    WHERE author_id = :mid1 AND created_at >= :since1 AND is_approved = 1
                    UNION ALL
                    SELECT FROM_UNIXTIME(created_at, '%Y-%m-%d') AS day_key
                    FROM vf_topics
                    WHERE author_id = :mid2 AND created_at >= :since2
                    UNION ALL
                    SELECT FROM_UNIXTIME(created_at, '%Y-%m-%d') AS day_key
                    FROM vf_status_updates
                    WHERE member_id = :mid3 AND created_at >= :since3
                ) combined
                GROUP BY day_key"
            );
            $stmt->execute([
                'mid1'   => $memberId,
                'since1' => $sinceTs,
                'mid2'   => $memberId,
                'since2' => $sinceTs,
                'mid3'   => $memberId,
                'since3' => $sinceTs,
            ]);
            foreach ($stmt->fetchAll() as $row) {
                $key = (string) ($row['day_key'] ?? '');
                if ($key !== '') {
                    $countsByDate[$key] = (int) $row['cnt'];
                }
            }
        } catch (\Throwable $e) {
            $countsByDate = [];
        }

        $cells = [];
        $total = 0;
        $totalOnlineSeconds = 0;
        $activeDays = 0;
        for ($i = $safeDays - 1; $i >= 0; $i--) {
            $ts = $todayStart - ($i * 86400);
            $dateKey = date('Y-m-d', $ts);
            $count = $countsByDate[$dateKey] ?? 0;
            $onlineSec = max(0, (int) ($onlineDailySeconds[$dateKey] ?? 0));
            $total += $count;
            $totalOnlineSeconds += $onlineSec;
            if ($count > 0 || $onlineSec >= 60) {
                $activeDays++;
            }
            // Waga łączna: wpisy + aktywny czas online (każde 20 min online = +1 punkt, max +4 z samego czasu)
            $onlineWeight = $onlineSec >= 60 ? min(4, max(1, (int) floor($onlineSec / 1200) + ($onlineSec >= 300 ? 1 : 0))) : 0;
            $score = $count + $onlineWeight;
            $level = 0;
            if ($score >= 6) {
                $level = 4;
            } elseif ($score >= 4) {
                $level = 3;
            } elseif ($score >= 2) {
                $level = 2;
            } elseif ($score >= 1) {
                $level = 1;
            }
            $cells[] = [
                'date'           => $dateKey,
                'label'          => date('d.m.Y', $ts),
                'count'          => $count,
                'online_seconds' => $onlineSec,
                'online_label'   => $onlineSec >= 60 ? OnlineTimeRepository::formatDuration($onlineSec) : '',
                'level'          => $level,
            ];
        }

        return [
            'cells'                => $cells,
            'total'                => $total,
            'total_online_seconds' => $totalOnlineSeconds,
            'active_days'          => $activeDays,
        ];
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function hydrateStatuses(array $rows, ?int $viewerId = null): array
    {
        if (!$rows) {
            return [];
        }

        $statusIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($statusIds), '?'));

        // Odpowiedzi na statusy
        $repliesByStatus = [];
        $rStmt = $this->db->prepare(
            "SELECT r.id, r.status_id, r.member_id, r.author_name, r.content, r.created_at,
                    m.username AS live_username, m.slug AS author_slug, m.avatar_url AS author_avatar,
                    g.color_hex AS author_color, g.prefix_html AS author_prefix, g.suffix_html AS author_suffix, g.name AS author_group_name
             FROM vf_status_replies r
             LEFT JOIN vf_members m ON m.id = r.member_id
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE r.status_id IN ({$placeholders})
             ORDER BY r.created_at ASC, r.id ASC"
        );
        $rStmt->execute($statusIds);
        foreach ($rStmt->fetchAll() as $rep) {
            $sid = (int) $rep['status_id'];
            $repliesByStatus[$sid][] = [
                'id'                => (int) $rep['id'],
                'status_id'         => $sid,
                'member_id'         => (int) $rep['member_id'],
                'author_name'       => (string) ($rep['live_username'] ?: $rep['author_name']),
                'author_slug'       => (string) ($rep['author_slug'] ?: 'uzytkownik'),
                'author_avatar'     => $rep['author_avatar'] ? (string) $rep['author_avatar'] : null,
                'author_color'      => $rep['author_color'] ? (string) $rep['author_color'] : null,
                'author_prefix'     => $rep['author_prefix'] ? (string) $rep['author_prefix'] : null,
                'author_suffix'     => $rep['author_suffix'] ? (string) $rep['author_suffix'] : null,
                'author_group_name' => $rep['author_group_name'] ? (string) $rep['author_group_name'] : null,
                'content'           => (string) $rep['content'],
                'created_at'        => (int) $rep['created_at'],
            ];
        }

        // Reakcje na statusy wraz z listą użytkowników, którzy zareagowali
        $reactionsByStatus = [];
        $viewerReactionByStatus = [];
        $rxStmt = $this->db->prepare(
            "SELECT sr.status_id, sr.member_id, sr.reaction_id, sr.created_at,
                    rd.code, rd.label, rd.emoji, rd.icon_url, rd.points,
                    m.username AS reactor_username, m.slug AS reactor_slug, m.avatar_url AS reactor_avatar,
                    g.color_hex AS reactor_color, g.prefix_html AS reactor_prefix, g.suffix_html AS reactor_suffix, g.name AS reactor_group_name
             FROM vf_status_reactions sr
             INNER JOIN vf_reactions rd ON rd.id = sr.reaction_id
             LEFT JOIN vf_members m ON m.id = sr.member_id
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE sr.status_id IN ({$placeholders})
             ORDER BY sr.created_at DESC, sr.member_id DESC"
        );
        $rxStmt->execute($statusIds);
        foreach ($rxStmt->fetchAll() as $rx) {
            $sid = (int) $rx['status_id'];
            $rid = (int) $rx['reaction_id'];
            if (!isset($reactionsByStatus[$sid][$rid])) {
                $reactionsByStatus[$sid][$rid] = [
                    'reaction_id' => $rid,
                    'code'        => (string) $rx['code'],
                    'label'       => (string) $rx['label'],
                    'emoji'       => (string) ($rx['emoji'] ?? ''),
                    'icon_url'    => $rx['icon_url'] ? (string) $rx['icon_url'] : null,
                    'points'      => (int) $rx['points'],
                    'color_hex'   => View::reactionColorHex($rx),
                    'count'       => 0,
                    'reactors'    => [],
                ];
            }
            $rMid = (int) $rx['member_id'];
            $rName = (string) ($rx['reactor_username'] ?: ('Użytkownik #' . $rMid));
            $rSlug = (string) ($rx['reactor_slug'] ?: 'uzytkownik');
            $reactionsByStatus[$sid][$rid]['count']++;
            $reactionsByStatus[$sid][$rid]['reactors'][] = [
                'member_id'      => $rMid,
                'username'       => $rName,
                'slug'           => $rSlug,
                'avatar_url'     => $rx['reactor_avatar'] ? (string) $rx['reactor_avatar'] : null,
                'group_color'    => $rx['reactor_color'] ? (string) $rx['reactor_color'] : null,
                'group_name'     => (string) ($rx['reactor_group_name'] ?: 'Użytkownik'),
                'formatted_html' => View::formatUsername(
                    $rName,
                    $rx['reactor_color'] ?? null,
                    $rx['reactor_prefix'] ?? null,
                    $rx['reactor_suffix'] ?? null,
                    $rx['reactor_group_name'] ?? null
                ),
                'profile_url'    => View::url('/member/' . $rMid . '-' . urlencode($rSlug)),
            ];
            if ($viewerId !== null && $rMid === $viewerId) {
                $viewerReactionByStatus[$sid] = $rid;
            }
        }

        $result = [];
        foreach ($rows as $row) {
            $sid = (int) $row['id'];
            $mood = (string) ($row['mood'] ?? 'none');
            if (!in_array($mood, self::ALLOWED_MOODS, true)) {
                $mood = 'none';
            }
            $result[] = [
                'id'                 => $sid,
                'member_id'          => (int) $row['member_id'],
                'author_name'        => (string) ($row['live_username'] ?: $row['author_name']),
                'author_slug'        => (string) ($row['author_slug'] ?: 'uzytkownik'),
                'author_avatar'      => $row['author_avatar'] ? (string) $row['author_avatar'] : null,
                'author_color'       => $row['author_color'] ? (string) $row['author_color'] : null,
                'author_prefix'      => $row['author_prefix'] ? (string) $row['author_prefix'] : null,
                'author_suffix'      => $row['author_suffix'] ? (string) $row['author_suffix'] : null,
                'author_group_name'  => $row['author_group_name'] ? (string) $row['author_group_name'] : null,
                'content'            => (string) $row['content'],
                'mood'               => $mood,
                'created_at'         => (int) $row['created_at'],
                'replies'            => $repliesByStatus[$sid] ?? [],
                'reactions'          => array_values($reactionsByStatus[$sid] ?? []),
                'viewer_reaction_id' => $viewerReactionByStatus[$sid] ?? null,
            ];
        }

        return $result;
    }

    /** @return array<string, mixed>|null */
    public function findStatus(int $statusId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, member_id, author_name, content, mood, created_at FROM vf_status_updates WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $statusId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<string, mixed>|null */
    public function findReply(int $replyId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, status_id, member_id, author_name, content, created_at FROM vf_status_replies WHERE id = :id LIMIT 1'
        );
        $stmt->execute(['id' => $replyId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function secondsSinceLastStatus(int $memberId): int
    {
        $stmt = $this->db->prepare(
            'SELECT MAX(created_at) FROM vf_status_updates WHERE member_id = :mid'
        );
        $stmt->execute(['mid' => $memberId]);
        $last = (int) $stmt->fetchColumn();
        if ($last <= 0) {
            return 9999;
        }
        return max(0, time() - $last);
    }

    public function secondsSinceLastReply(int $memberId): int
    {
        $stmt = $this->db->prepare(
            'SELECT MAX(created_at) FROM vf_status_replies WHERE member_id = :mid'
        );
        $stmt->execute(['mid' => $memberId]);
        $last = (int) $stmt->fetchColumn();
        if ($last <= 0) {
            return 9999;
        }
        return max(0, time() - $last);
    }

    public function createStatus(int $memberId, string $authorName, string $content, string $mood = 'none'): int
    {
        $safeMood = in_array($mood, self::ALLOWED_MOODS, true) ? $mood : 'none';
        $stmt = $this->db->prepare(
            'INSERT INTO vf_status_updates (member_id, author_name, content, mood, created_at)
             VALUES (:mid, :aname, :content, :mood, :at)'
        );
        $stmt->execute([
            'mid'     => $memberId,
            'aname'   => mb_substr($authorName, 0, 64),
            'content' => mb_substr($content, 0, 280),
            'mood'    => $safeMood,
            'at'      => time(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function createReply(int $statusId, int $memberId, string $authorName, string $content): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO vf_status_replies (status_id, member_id, author_name, content, created_at)
             VALUES (:sid, :mid, :aname, :content, :at)'
        );
        $stmt->execute([
            'sid'     => $statusId,
            'mid'     => $memberId,
            'aname'   => mb_substr($authorName, 0, 64),
            'content' => mb_substr($content, 0, 240),
            'at'      => time(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Przełącza reakcję na statusie i aktualizuje reputację autora statusu.
     *
     * @return array{action: string, reaction: array<string, mixed>, status_author_id: int}|null
     */
    public function toggleReaction(int $statusId, int $memberId, int $reactionId): ?array
    {
        $status = $this->findStatus($statusId);
        if (!$status) {
            return null;
        }

        $defStmt = $this->db->prepare(
            'SELECT id, code, label, emoji, icon_url, points FROM vf_reactions WHERE id = :rid LIMIT 1'
        );
        $defStmt->execute(['rid' => $reactionId]);
        $def = $defStmt->fetch();
        if (!$def) {
            return null;
        }

        $authorId = (int) $status['member_id'];
        if ($authorId === $memberId) {
            return null;
        }
        $existingStmt = $this->db->prepare(
            'SELECT sr.reaction_id, rd.points
             FROM vf_status_reactions sr
             LEFT JOIN vf_reactions rd ON rd.id = sr.reaction_id
             WHERE sr.status_id = :sid AND sr.member_id = :mid
             LIMIT 1'
        );
        $existingStmt->execute(['sid' => $statusId, 'mid' => $memberId]);
        $existing = $existingStmt->fetch();

        $action = 'added';
        $repDelta = (int) $def['points'];

        $this->db->beginTransaction();
        try {
            if ($existing && (int) $existing['reaction_id'] === $reactionId) {
                $this->db->prepare(
                    'DELETE FROM vf_status_reactions WHERE status_id = :sid AND member_id = :mid'
                )->execute(['sid' => $statusId, 'mid' => $memberId]);
                $action = 'removed';
                $repDelta = -(int) $def['points'];
            } elseif ($existing) {
                $this->db->prepare(
                    'UPDATE vf_status_reactions SET reaction_id = :rid, created_at = :at
                     WHERE status_id = :sid AND member_id = :mid'
                )->execute([
                    'rid' => $reactionId,
                    'at'  => time(),
                    'sid' => $statusId,
                    'mid' => $memberId,
                ]);
                $action = 'updated';
                $repDelta = (int) $def['points'] - (int) ($existing['points'] ?? 0);
            } else {
                $this->db->prepare(
                    'INSERT INTO vf_status_reactions (status_id, member_id, reaction_id, created_at)
                     VALUES (:sid, :mid, :rid, :at)'
                )->execute([
                    'sid' => $statusId,
                    'mid' => $memberId,
                    'rid' => $reactionId,
                    'at'  => time(),
                ]);
                $action = 'added';
                $repDelta = (int) $def['points'];
            }

            if ($repDelta !== 0 && $authorId !== $memberId) {
                $this->db->prepare(
                    'UPDATE vf_members SET reputation_points = reputation_points + :delta WHERE id = :aid'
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
            'action'           => $action,
            'reaction'         => $def,
            'status_author_id' => $authorId,
        ];
    }

    public function deleteStatus(int $statusId): void
    {
        $this->db->prepare('DELETE FROM vf_status_replies WHERE status_id = :sid')->execute(['sid' => $statusId]);
        $this->db->prepare('DELETE FROM vf_status_reactions WHERE status_id = :sid')->execute(['sid' => $statusId]);
        $this->db->prepare('DELETE FROM vf_status_updates WHERE id = :sid')->execute(['sid' => $statusId]);
    }

    public function deleteReply(int $replyId): void
    {
        $this->db->prepare('DELETE FROM vf_status_replies WHERE id = :rid')->execute(['rid' => $replyId]);
    }
}
