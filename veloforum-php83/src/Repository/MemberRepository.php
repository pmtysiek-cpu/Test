<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

final class MemberRepository
{
    private bool $profileVisitorsSchemaChecked = false;

    public function __construct(private readonly PDO $db)
    {
    }

    public function stats(): array
    {
        $counts = $this->db->query(
            'SELECT
                (SELECT COUNT(*) FROM vf_members) AS members,
                (SELECT COUNT(*) FROM vf_topics WHERE is_approved = 1) AS topics,
                (SELECT COUNT(*) FROM vf_posts WHERE is_approved = 1) AS posts'
        )->fetch() ?: ['members' => 0, 'topics' => 0, 'posts' => 0];
        $newest = $this->db->query(
            'SELECT m.id, m.username, m.slug, m.joined_at,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             ORDER BY m.id DESC
             LIMIT 1'
        )->fetch();

        return [
            'members' => (int) ($counts['members'] ?? 0),
            'topics'  => (int) ($counts['topics'] ?? 0),
            'posts'   => (int) ($counts['posts'] ?? 0),
            'newest'  => $newest ?: null,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function onlineMembers(int $limit = 12, int $windowSeconds = 1200): array
    {
        $cutoff = time() - $windowSeconds;
        $stmt = $this->db->prepare(
            'SELECT m.id, m.username, m.slug, m.avatar_url, m.joined_at, m.last_activity_at,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.is_banned = 0
               AND m.last_activity_at IS NOT NULL
               AND m.last_activity_at >= :cutoff
             ORDER BY m.last_activity_at DESC, m.id DESC
             LIMIT :limit'
        );
        $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function countOnline(int $windowSeconds = 1200): int
    {
        $cutoff = time() - $windowSeconds;
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM vf_members WHERE is_banned = 0 AND last_activity_at IS NOT NULL AND last_activity_at >= :cutoff'
        );
        $stmt->execute(['cutoff' => $cutoff]);
        return (int) $stmt->fetchColumn();
    }

    public function findProfileById(int $memberId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id, m.username, m.slug, m.avatar_url, m.cover_url, m.music_url, m.chat_muted_until,
                    m.member_title, m.bio, m.signature,
                    m.custom_fields, m.posts_count, m.reputation_points, m.warning_points,
                    m.joined_at, m.last_activity_at, m.is_banned,
                    m.primary_group_id, m.secondary_group_ids,
                    m.steam_id64, m.steam_id2, m.steam_id3, m.steam_persona,
                    m.steam_avatar_url, m.steam_profile_url, m.steam_level,
                    m.steam_country, m.steam_vac_banned, m.steam_cs16_hours,
                    m.steam_cs2_hours, m.steam_linked_at,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                    g.is_admin, g.is_moderator,
                    COALESCE(g.can_set_profile_cover, 0) AS can_set_profile_cover,
                    COALESCE(g.can_set_profile_music, 0) AS can_set_profile_music
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $memberId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function hoverCardById(int $memberId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT m.id, m.username, m.slug, m.avatar_url, m.cover_url, m.member_title,
                    m.posts_count, m.reputation_points, m.joined_at, m.last_activity_at, m.is_banned,
                    (SELECT COUNT(*) FROM vf_topics t WHERE t.author_id = m.id AND t.is_approved = 1) AS topics_count,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $memberId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @return array<int, array<string, mixed>> */
    public function searchByPrefix(string $query, int $limit = 10, bool $includeBanned = false): array
    {
        $trimmed = trim($query);
        $safeLimit = max(1, min(25, $limit));
        $banFilter = $includeBanned ? '1=1' : 'm.is_banned = 0';

        if ($trimmed === '') {
            $stmt = $this->db->prepare(
                "SELECT m.id, m.username, m.slug, m.avatar_url, m.member_title, m.steam_id2,
                        m.posts_count, m.reputation_points, m.warning_points, m.is_banned, m.last_activity_at,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_members m
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE {$banFilter}
                 ORDER BY COALESCE(m.last_activity_at, 0) DESC, m.reputation_points DESC, m.posts_count DESC
                 LIMIT :limit"
            );
            $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $trimmed);
        $prefixLike = $escaped . '%';
        $containsLike = '%' . $escaped . '%';
        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.avatar_url, m.member_title, m.steam_id2,
                    m.posts_count, m.reputation_points, m.warning_points, m.is_banned, m.last_activity_at,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE {$banFilter} AND m.username LIKE :contains ESCAPE '\\\\'
             ORDER BY (CASE WHEN m.username LIKE :prefix ESCAPE '\\\\' THEN 0 ELSE 1 END), m.posts_count DESC, m.reputation_points DESC
             LIMIT :limit"
        );
        $stmt->bindValue('contains', $containsLike);
        $stmt->bindValue('prefix', $prefixLike);
        $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param string[] $usernames
     * @return array<int, array<string, mixed>>
     */
    public function findByUsernames(array $usernames): array
    {
        $clean = array_values(array_unique(array_filter(array_map('trim', $usernames))));
        if ($clean === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.primary_group_id,
                    g.color_hex AS group_color, g.name AS group_name,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.username IN ({$placeholders}) AND m.is_banned = 0"
        );
        $stmt->execute($clean);
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function findBriefWithGroupsByIds(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($clean === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.primary_group_id,
                    g.color_hex AS group_color, g.name AS group_name,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id IN ({$placeholders}) AND m.is_banned = 0"
        );
        $stmt->execute($clean);
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $ids
     * @return array<int, array<string, mixed>>
     */
    public function findStaffContactMembers(array $ids): array
    {
        $clean = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if ($clean === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($clean), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.avatar_url, m.last_activity_at, m.member_title,
                    g.color_hex AS group_color, g.name AS group_name,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id IN ({$placeholders}) AND m.is_banned = 0"
        );
        $stmt->execute($clean);
        $rows = $stmt->fetchAll();
        $byId = [];
        foreach ($rows as $row) {
            $byId[(int) $row['id']] = $row;
        }
        return $byId;
    }

    public function countAllMembers(string $search = '', ?int $groupId = null): int
    {
        $where = [];
        $params = [];
        $trimmed = trim($search);
        if ($trimmed !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $trimmed) . '%';
            $where[] = '(m.username LIKE :q1 OR m.member_title LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($groupId !== null && $groupId > 0) {
            $where[] = '(m.primary_group_id = :gid OR m.secondary_group_ids LIKE :gid_json1 OR m.secondary_group_ids LIKE :gid_json2 OR m.secondary_group_ids LIKE :gid_json3 OR m.secondary_group_ids = :gid_json4)';
            $params['gid'] = $groupId;
            $params['gid_json1'] = '[' . $groupId . ',%';
            $params['gid_json2'] = '%,' . $groupId . ',%';
            $params['gid_json3'] = '%,' . $groupId . ']';
            $params['gid_json4'] = '[' . $groupId . ']';
        }
        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM vf_members m {$whereSql}");
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function listAllMembers(string $search = '', string $sort = 'reputation', int $limit = 50, int $offset = 0, ?int $groupId = null): array
    {
        $orderBy = match ($sort) {
            'posts'  => 'm.posts_count DESC, m.reputation_points DESC',
            'newest' => 'm.joined_at DESC, m.id DESC',
            default  => 'm.reputation_points DESC, m.posts_count DESC',
        };
        $safeLimit = max(1, min(120, $limit));
        $safeOffset = max(0, $offset);

        $where = [];
        $params = [];
        $trimmed = trim($search);
        if ($trimmed !== '') {
            $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $trimmed) . '%';
            $where[] = '(m.username LIKE :q1 OR m.member_title LIKE :q2)';
            $params['q1'] = $like;
            $params['q2'] = $like;
        }
        if ($groupId !== null && $groupId > 0) {
            $where[] = '(m.primary_group_id = :gid OR m.secondary_group_ids LIKE :gid_json1 OR m.secondary_group_ids LIKE :gid_json2 OR m.secondary_group_ids LIKE :gid_json3 OR m.secondary_group_ids = :gid_json4)';
            $params['gid'] = $groupId;
            $params['gid_json1'] = '[' . $groupId . ',%';
            $params['gid_json2'] = '%,' . $groupId . ',%';
            $params['gid_json3'] = '%,' . $groupId . ']';
            $params['gid_json4'] = '[' . $groupId . ']';
        }
        $whereSql = $where !== [] ? ('WHERE ' . implode(' AND ', $where)) : '';

        $stmt = $this->db->prepare(
            "SELECT m.id, m.username, m.slug, m.avatar_url, m.cover_url, m.member_title,
                    m.posts_count, m.reputation_points, m.joined_at, m.last_activity_at, m.is_banned,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             {$whereSql}
             ORDER BY {$orderBy}
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $safeLimit, PDO::PARAM_INT);
        $stmt->bindValue('offset', $safeOffset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @param int[] $memberIds
     * @return array<int, int>
     */
    public function topicsCountMap(array $memberIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $memberIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT author_id, COUNT(*) AS cnt
             FROM vf_topics
             WHERE is_approved = 1 AND author_id IN ({$placeholders})
             GROUP BY author_id"
        );
        $stmt->execute($ids);
        $map = [];
        while ($row = $stmt->fetch()) {
            $map[(int) $row['author_id']] = (int) $row['cnt'];
        }
        return $map;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function leaderboard(string $metric = 'reputation', string $period = 'all', int $limit = 5): array
    {
        $metric = in_array($metric, ['reputation', 'posts', 'topics'], true) ? $metric : 'reputation';
        $period = in_array($period, ['week', 'month', 'year', 'all'], true) ? $period : 'all';
        $safeLimit = max(1, min(20, $limit));

        $cutoff = match ($period) {
            'week'  => time() - 7 * 86400,
            'month' => time() - 30 * 86400,
            'year'  => time() - 365 * 86400,
            default => null,
        };

        if ($metric === 'posts') {
            if ($cutoff === null) {
                $stmt = $this->db->prepare(
                    'SELECT m.id, m.username, m.slug, m.avatar_url,
                            m.posts_count AS score,
                            g.name AS group_name, g.color_hex AS group_color,
                            g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                     FROM vf_members m
                     INNER JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE m.is_banned = 0 AND m.posts_count > 0
                     ORDER BY m.posts_count DESC, m.reputation_points DESC, m.id ASC
                     LIMIT :lim'
                );
                $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
                $stmt->execute();
                return $stmt->fetchAll();
            }

            $stmt = $this->db->prepare(
                'SELECT m.id, m.username, m.slug, m.avatar_url,
                        COUNT(p.id) AS score,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_posts p
                 INNER JOIN vf_members m ON m.id = p.author_id
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE p.is_approved = 1 AND p.created_at >= :cutoff AND m.is_banned = 0
                 GROUP BY m.id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                 HAVING score > 0
                 ORDER BY score DESC, m.posts_count DESC, m.id ASC
                 LIMIT :lim'
            );
            $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        if ($metric === 'topics') {
            $whereCutoff = $cutoff !== null ? ' AND t.created_at >= :cutoff' : '';
            $stmt = $this->db->prepare(
                "SELECT m.id, m.username, m.slug, m.avatar_url,
                        COUNT(t.id) AS score,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_topics t
                 INNER JOIN vf_members m ON m.id = t.author_id
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE t.is_approved = 1{$whereCutoff} AND m.is_banned = 0
                 GROUP BY m.id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                 HAVING score > 0
                 ORDER BY score DESC, m.posts_count DESC, m.id ASC
                 LIMIT :lim"
            );
            if ($cutoff !== null) {
                $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            }
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        // metric === 'reputation'
        if ($cutoff === null) {
            $stmt = $this->db->prepare(
                'SELECT m.id, m.username, m.slug, m.avatar_url,
                        m.reputation_points AS score,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_members m
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE m.is_banned = 0 AND m.reputation_points > 0
                 ORDER BY m.reputation_points DESC, m.posts_count DESC, m.id ASC
                 LIMIT :lim'
            );
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        $stmt = $this->db->prepare(
            'SELECT m.id, m.username, m.slug, m.avatar_url,
                    COALESCE(SUM(r.points), 0) AS score,
                    g.name AS group_name, g.color_hex AS group_color,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_post_reactions pr
             INNER JOIN vf_reactions r ON r.id = pr.reaction_id
             INNER JOIN vf_posts p ON p.id = pr.post_id
             INNER JOIN vf_members m ON m.id = p.author_id
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE p.is_approved = 1 AND pr.created_at >= :cutoff AND m.is_banned = 0
             GROUP BY m.id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
             HAVING score > 0
             ORDER BY score DESC, m.reputation_points DESC, m.id ASC
             LIMIT :lim'
        );
        $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
        $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function topSolvedLeader(): ?array
    {
        try {
            $row = $this->db->query(
                'SELECT m.id, m.username, m.slug, m.avatar_url,
                        COUNT(p.id) AS score,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_topics t
                 INNER JOIN vf_posts p ON p.id = t.best_answer_post_id
                 INNER JOIN vf_members m ON m.id = p.author_id
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE t.is_approved = 1 AND p.is_approved = 1 AND m.is_banned = 0
                 GROUP BY m.id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                 HAVING score > 0
                 ORDER BY score DESC, m.reputation_points DESC, m.id ASC
                 LIMIT 1'
            )->fetch();
            return $row ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function countTopicsByMember(int $memberId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_topics WHERE author_id = :id');
        $stmt->execute(['id' => $memberId]);
        return (int) $stmt->fetchColumn();
    }

    public function countPostsByMember(int $memberId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_posts WHERE author_id = :id AND is_approved = 1');
        $stmt->execute(['id' => $memberId]);
        return (int) $stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function recentTopicsByMember(int $memberId, int $limit = 12, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            'SELECT t.*, f.name AS forum_name, f.slug AS forum_slug,
                    tp.label AS prefix_label, tp.color_hex AS prefix_color,
                    (SELECT p1.id FROM vf_posts p1 WHERE p1.topic_id = t.id AND p1.is_first_post = 1 ORDER BY p1.id ASC LIMIT 1) AS first_post_id,
                    (SELECT COUNT(*)
                       FROM vf_posts p1
                       INNER JOIN vf_post_reactions pr ON pr.post_id = p1.id
                      WHERE p1.topic_id = t.id AND p1.is_first_post = 1) AS reactions_count,
                    COALESCE((SELECT SUM(r.points)
                       FROM vf_posts p1
                       INNER JOIN vf_post_reactions pr ON pr.post_id = p1.id
                       INNER JOIN vf_reactions r ON r.id = pr.reaction_id
                      WHERE p1.topic_id = t.id AND p1.is_first_post = 1), 0) AS reputation_points
             FROM vf_topics t
             INNER JOIN vf_forums f ON f.id = t.forum_id
             LEFT JOIN vf_topic_prefixes tp ON tp.id = t.prefix_id
             WHERE t.author_id = :id
             ORDER BY t.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('id', $memberId, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $firstPostIds = array_values(array_filter(array_map(
            static fn (array $r): int => (int) ($r['first_post_id'] ?? 0),
            $rows
        )));
        $rxByPost = $this->topReactionsForPosts($firstPostIds);
        foreach ($rows as &$r) {
            $fpId = (int) ($r['first_post_id'] ?? 0);
            $r['top_reactions'] = $fpId > 0 ? ($rxByPost[$fpId] ?? []) : [];
        }
        unset($r);
        return $rows;
    }

    /** @return array<int, array<string, mixed>> */
    public function recentPostsByMember(int $memberId, int $limit = 12, int $offset = 0): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.id, p.topic_id, p.content_html, p.is_first_post, p.created_at,
                    t.title AS topic_title, t.slug AS topic_slug, t.is_pinned, t.is_locked,
                    (t.best_answer_post_id = p.id) AS is_best_answer,
                    tp.label AS prefix_label, tp.color_hex AS prefix_color,
                    f.id AS forum_id, f.name AS forum_name, f.slug AS forum_slug,
                    (SELECT COUNT(*) FROM vf_post_reactions pr WHERE pr.post_id = p.id) AS reactions_count,
                    COALESCE((SELECT SUM(r.points)
                       FROM vf_post_reactions pr
                       INNER JOIN vf_reactions r ON r.id = pr.reaction_id
                      WHERE pr.post_id = p.id), 0) AS reputation_points
             FROM vf_posts p
             INNER JOIN vf_topics t ON t.id = p.topic_id
             INNER JOIN vf_forums f ON f.id = t.forum_id
             LEFT JOIN vf_topic_prefixes tp ON tp.id = t.prefix_id
             WHERE p.author_id = :id AND p.is_approved = 1
             ORDER BY p.created_at DESC
             LIMIT :limit OFFSET :offset'
        );
        $stmt->bindValue('id', $memberId, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->bindValue('offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $postIds = array_values(array_filter(array_map(
            static fn (array $r): int => (int) ($r['id'] ?? 0),
            $rows
        )));
        $rxByPost = $this->topReactionsForPosts($postIds);
        foreach ($rows as &$r) {
            $pid = (int) ($r['id'] ?? 0);
            $r['top_reactions'] = $rxByPost[$pid] ?? [];
        }
        unset($r);
        return $rows;
    }

    /**
     * Batch-loads distinct reaction definitions + counts for a list of post IDs.
     * Safe across both fresh and legacy upgraded schemas (optional emoji/icon_url columns).
     *
     * @param int[] $postIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    private function topReactionsForPosts(array $postIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $postIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = [];
        try {
            $stmt = $this->db->prepare(
                "SELECT pr.post_id, r.id AS reaction_id, r.code, r.label, r.emoji, r.icon_url, r.points, COUNT(*) AS cnt
                 FROM vf_post_reactions pr
                 INNER JOIN vf_reactions r ON r.id = pr.reaction_id
                 WHERE pr.post_id IN ({$placeholders})
                 GROUP BY pr.post_id, r.id, r.code, r.label, r.emoji, r.icon_url, r.points
                 ORDER BY cnt DESC, r.points DESC, r.id ASC"
            );
            $stmt->execute($ids);
            $rows = $stmt->fetchAll();
        } catch (\Throwable) {
            try {
                $stmt = $this->db->prepare(
                    "SELECT pr.post_id, r.id AS reaction_id, r.code, r.label, r.points, COUNT(*) AS cnt
                     FROM vf_post_reactions pr
                     INNER JOIN vf_reactions r ON r.id = pr.reaction_id
                     WHERE pr.post_id IN ({$placeholders})
                     GROUP BY pr.post_id, r.id, r.code, r.label, r.points
                     ORDER BY cnt DESC, r.points DESC, r.id ASC"
                );
                $stmt->execute($ids);
                $rows = $stmt->fetchAll();
            } catch (\Throwable) {
                return [];
            }
        }

        $grouped = [];
        foreach ($rows as $row) {
            $pid = (int) ($row['post_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }
            if (!isset($grouped[$pid])) {
                $grouped[$pid] = [];
            }
            if (count($grouped[$pid]) < 4) {
                $grouped[$pid][] = [
                    'reaction_id' => (int) ($row['reaction_id'] ?? 0),
                    'code'        => (string) ($row['code'] ?? 'like'),
                    'label'       => (string) ($row['label'] ?? 'Lubię to'),
                    'emoji'       => isset($row['emoji']) ? (string) $row['emoji'] : '',
                    'icon_url'    => isset($row['icon_url']) ? (string) $row['icon_url'] : '',
                    'points'      => (int) ($row['points'] ?? 0),
                    'count'       => (int) ($row['cnt'] ?? 0),
                ];
            }
        }
        return $grouped;
    }

    /** @return array<int, array<string, mixed>> */
    public function reactionBreakdownForMember(int $memberId): array
    {
        $stmt = $this->db->prepare(
            'SELECT r.id, r.code, r.label, r.points, COALESCE(agg.total, 0) AS total
             FROM vf_reactions r
             LEFT JOIN (
                 SELECT pr.reaction_id, COUNT(*) AS total
                 FROM vf_posts p
                 INNER JOIN vf_post_reactions pr ON pr.post_id = p.id
                 WHERE p.author_id = :id AND p.is_approved = 1
                 GROUP BY pr.reaction_id
             ) agg ON agg.reaction_id = r.id
             ORDER BY total DESC, r.id ASC'
        );
        $stmt->execute(['id' => $memberId]);
        return $stmt->fetchAll();
    }

    /** @param array<string, string>|null $customFields */
    public function updateOwnProfile(
        int $memberId,
        string $memberTitle,
        string $bio,
        string $signature,
        ?string $avatarUrl,
        ?array $customFields = null,
        ?string $coverUrl = null,
        bool $updateCover = false,
        ?string $musicUrl = null,
        bool $updateMusic = false
    ): void {
        $sql = 'UPDATE vf_members
                SET member_title = :member_title,
                    bio = :bio,
                    signature = :signature,
                    avatar_url = :avatar_url';
        $params = [
            'id'           => $memberId,
            'member_title' => mb_substr(trim($memberTitle), 0, 120),
            'bio'          => mb_substr(trim($bio), 0, 1200),
            'signature'    => mb_substr(trim($signature), 0, 400),
            'avatar_url'   => $avatarUrl !== null && trim($avatarUrl) !== '' ? mb_substr(trim($avatarUrl), 0, 500) : null,
        ];

        if ($updateCover) {
            $sql .= ', cover_url = :cover_url';
            $params['cover_url'] = $coverUrl !== null && trim($coverUrl) !== '' ? mb_substr(trim($coverUrl), 0, 500) : null;
        }

        if ($updateMusic) {
            $sql .= ', music_url = :music_url';
            $params['music_url'] = $musicUrl !== null && trim($musicUrl) !== '' ? mb_substr(trim($musicUrl), 0, 500) : null;
        }

        if ($customFields !== null) {
            $cleanFields = [];
            foreach ($customFields as $k => $v) {
                $key = preg_replace('/[^a-z0-9_]+/i', '', (string) $k) ?? '';
                $val = trim(mb_substr((string) $v, 0, 200));
                if ($key !== '' && $val !== '') {
                    $cleanFields[$key] = $val;
                }
            }
            $sql .= ', custom_fields = :custom_fields';
            $params['custom_fields'] = $cleanFields !== [] ? json_encode($cleanFields, JSON_UNESCAPED_UNICODE) : null;
        }

        $sql .= ' WHERE id = :id';
        $this->db->prepare($sql)->execute($params);
    }

    /** @param array<string, mixed> $profile */
    public function saveSteamProfile(int $memberId, array $profile): void
    {
        $stmt = $this->db->prepare(
            'UPDATE vf_members
             SET steam_id64 = :s64,
                 steam_id2 = :s2,
                 steam_id3 = :s3,
                 steam_persona = :persona,
                 steam_avatar_url = :avatar,
                 steam_profile_url = :purl,
                 steam_level = :lvl,
                 steam_country = :country,
                 steam_vac_banned = :vac,
                 steam_cs16_hours = :cs16,
                 steam_cs2_hours = :cs2,
                 steam_linked_at = :linked
             WHERE id = :id'
        );
        $stmt->execute([
            's64'     => mb_substr((string) ($profile['steam_id64'] ?? ''), 0, 24),
            's2'      => mb_substr((string) ($profile['steam_id2'] ?? ''), 0, 36),
            's3'      => mb_substr((string) ($profile['steam_id3'] ?? ''), 0, 36),
            'persona' => mb_substr((string) ($profile['steam_persona'] ?? ''), 0, 80),
            'avatar'  => !empty($profile['steam_avatar_url']) ? mb_substr((string) $profile['steam_avatar_url'], 0, 500) : null,
            'purl'    => mb_substr((string) ($profile['steam_profile_url'] ?? ''), 0, 255),
            'lvl'     => max(0, min(5000, (int) ($profile['steam_level'] ?? 0))),
            'country' => !empty($profile['steam_country']) ? strtoupper(substr((string) $profile['steam_country'], 0, 2)) : null,
            'vac'     => !empty($profile['steam_vac_banned']) ? 1 : 0,
            'cs16'    => max(0, min(99999, (int) ($profile['steam_cs16_hours'] ?? 0))),
            'cs2'     => max(0, min(99999, (int) ($profile['steam_cs2_hours'] ?? 0))),
            'linked'  => (int) ($profile['steam_linked_at'] ?? time()),
            'id'      => $memberId,
        ]);
    }

    public function unlinkSteamProfile(int $memberId): void
    {
        $this->db->prepare(
            'UPDATE vf_members
             SET steam_id64 = NULL,
                 steam_id2 = NULL,
                 steam_id3 = NULL,
                 steam_persona = NULL,
                 steam_avatar_url = NULL,
                 steam_profile_url = NULL,
                 steam_level = 0,
                 steam_country = NULL,
                 steam_vac_banned = 0,
                 steam_cs16_hours = 0,
                 steam_cs2_hours = 0,
                 steam_linked_at = NULL
             WHERE id = :id'
        )->execute(['id' => $memberId]);
    }

    public function ensureProfileVisitorsSchema(): void
    {
        if ($this->profileVisitorsSchemaChecked) {
            return;
        }
        $this->profileVisitorsSchemaChecked = true;
        try {
            $this->db->exec(
                'CREATE TABLE IF NOT EXISTS `vf_profile_visitors` (
                    `profile_member_id` BIGINT UNSIGNED NOT NULL,
                    `visitor_member_id` BIGINT UNSIGNED NOT NULL,
                    `visited_at` INT UNSIGNED NOT NULL,
                    `visits_count` INT UNSIGNED NOT NULL DEFAULT 1,
                    PRIMARY KEY (`profile_member_id`, `visitor_member_id`),
                    KEY `idx_vf_pvis_profile_time` (`profile_member_id`, `visited_at` DESC)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
        } catch (\Throwable) {
            // Ignorujemy jeśli brak uprawnień DDL
        }
    }

    public function recordProfileVisit(int $profileMemberId, int $visitorMemberId): void
    {
        if ($profileMemberId <= 0 || $visitorMemberId <= 0 || $profileMemberId === $visitorMemberId) {
            return;
        }
        $this->ensureProfileVisitorsSchema();
        $now = time();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_profile_visitors (profile_member_id, visitor_member_id, visited_at, visits_count)
                 VALUES (:pid, :vid, :now1, 1)
                 ON DUPLICATE KEY UPDATE
                   visits_count = IF((:now2 - visited_at) >= 300, visits_count + 1, visits_count),
                   visited_at = :now3'
            );
            $stmt->execute([
                'pid'  => $profileMemberId,
                'vid'  => $visitorMemberId,
                'now1' => $now,
                'now2' => $now,
                'now3' => $now,
            ]);
        } catch (\Throwable) {
            // Nie przerywamy wyświetlania profilu
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function recentProfileVisitors(int $profileMemberId, int $limit = 10): array
    {
        if ($profileMemberId <= 0) {
            return [];
        }
        $this->ensureProfileVisitorsSchema();
        $safeLim = max(1, min(30, $limit));
        try {
            $stmt = $this->db->prepare(
                'SELECT v.visitor_member_id AS id, v.visited_at, v.visits_count,
                        m.username, m.slug, m.avatar_url, m.last_activity_at,
                        g.name AS group_name, g.color_hex AS group_color,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_profile_visitors v
                 INNER JOIN vf_members m ON m.id = v.visitor_member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE v.profile_member_id = :pid
                   AND m.is_banned = 0
                 ORDER BY v.visited_at DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('pid', $profileMemberId, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLim, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    public function countProfileVisitors(int $profileMemberId): int
    {
        if ($profileMemberId <= 0) {
            return 0;
        }
        $this->ensureProfileVisitorsSchema();
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM vf_profile_visitors v
                 INNER JOIN vf_members m ON m.id = v.visitor_member_id
                 WHERE v.profile_member_id = :pid
                   AND m.is_banned = 0'
            );
            $stmt->execute(['pid' => $profileMemberId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }
}

