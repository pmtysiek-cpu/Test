<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

/**
 * Zarządza obecnością użytkowników i gości w czasie rzeczywistym (strona główna, działy, konkretne tematy).
 */
final class PresenceRepository
{
    public const ACTIVE_WINDOW_SECONDS = 1200;
    public const GUEST_ACTIVE_WINDOW_SECONDS = 300;

    private const BOT_UA_PATTERN = '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|facebot|twitterbot|discordbot|telegrambot|whatsapp|slackbot|linkedinbot|pinterest|bingpreview|embedly|quora|outbrain|vkshare|curl|wget|python|httpie|postman|axios|got\/|node-fetch|undici|go-http-client|java\/|php\/|libwww|lwp-trivial|headless|phantom|selenium|playwright|puppeteer|lighthouse|gtmetrix|pagespeed|uptimerobot|pingdom|statuscake|hetrix|betteruptime|checkly|datadog|newrelic|ahrefs|semrush|mj12bot|dotbot|yandex|baiduspider|duckduckbot|applebot|petalbot|bytespider|gptbot|claudebot|anthropic|ccbot|oai-searchbot|perplexitybot|dataforseo|screaming\s*frog|censys|shodan|zgrab|masscan|nmap/i';

    private bool $schemaChecked = false;

    public function __construct(private readonly PDO $db)
    {
    }

    public function ensureSchema(): void
    {
        if ($this->schemaChecked) {
            return;
        }
        $this->schemaChecked = true;
        try {
            $col = $this->db->query("SHOW COLUMNS FROM `vf_presence` LIKE 'target_member_id'")->fetch();
            if (!$col) {
                $this->db->exec('ALTER TABLE `vf_presence` ADD COLUMN `target_member_id` BIGINT UNSIGNED NULL DEFAULT NULL AFTER `forum_id`');
            }
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    public function isBotRequest(): bool
    {
        $ua = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        if ($ua === '' || strlen($ua) < 12) {
            return true;
        }
        if (preg_match(self::BOT_UA_PATTERN, $ua) === 1) {
            return true;
        }
        // Prefetch / prerender probes should not inflate guest count
        $purpose = strtolower(trim((string) ($_SERVER['HTTP_SEC_PURPOSE'] ?? $_SERVER['HTTP_PURPOSE'] ?? $_SERVER['HTTP_X_PURPOSE'] ?? '')));
        if ($purpose !== '' && (str_contains($purpose, 'prefetch') || str_contains($purpose, 'preview'))) {
            return true;
        }
        return false;
    }

    private function resolveClientIp(): string
    {
        $candidates = [
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
        ];
        $xff = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
        if ($xff !== '') {
            $first = trim(explode(',', $xff)[0]);
            if ($first !== '') {
                $candidates[] = $first;
            }
        }
        $candidates[] = $_SERVER['REMOTE_ADDR'] ?? '';
        foreach ($candidates as $ip) {
            $clean = trim((string) $ip);
            if ($clean !== '' && filter_var($clean, FILTER_VALIDATE_IP) !== false) {
                return $clean;
            }
        }
        return '0.0.0.0';
    }

    public function resolveGuestKey(): string
    {
        $ip = $this->resolveClientIp();
        $ua = strtolower(mb_substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 160));
        return 'g:' . hash('sha256', $ip . '|' . $ua);
    }

    public function resolveSessionKey(?array $user = null): string
    {
        if ($user === null) {
            return $this->resolveGuestKey();
        }
        $sid = session_id();
        if ($sid === '') {
            $sid = 'u:' . (int) ($user['id'] ?? 0) . ':' . $this->resolveClientIp();
        }
        return hash('sha256', $sid);
    }

    public function touch(
        string $sessionKey,
        ?array $user,
        string $pageType = 'home',
        ?int $topicId = null,
        ?int $forumId = null,
        ?int $targetMemberId = null
    ): void {
        if ($user === null && $this->isBotRequest()) {
            return;
        }

        $this->ensureSchema();
        $now = time();
        $cleanType = preg_replace('/[^a-z0-9_-]/i', '', $pageType) ?: 'home';
        $cleanType = mb_substr($cleanType, 0, 24);
        $tid = ($topicId !== null && $topicId > 0) ? $topicId : null;
        $fid = ($forumId !== null && $forumId > 0) ? $forumId : null;
        $tmid = ($targetMemberId !== null && $targetMemberId > 0) ? $targetMemberId : null;
        $guestKey = $this->resolveGuestKey();
        $effectiveKey = $user === null ? $guestKey : $sessionKey;

        try {
            if ($user !== null) {
                // Usuń ewentualny poprzedni wpis gościa dla tego samego IP/przeglądarki po zalogowaniu
                $this->db->prepare('DELETE FROM vf_presence WHERE session_key = :gsk AND member_id IS NULL')
                    ->execute(['gsk' => $guestKey]);
            }

            $stmt = $this->db->prepare(
                'INSERT INTO vf_presence
                 (session_key, member_id, username, slug, avatar_url, group_color, group_name, page_type, topic_id, forum_id, target_member_id, updated_at)
                 VALUES (:sk, :mid, :uname, :slug, :av, :gcol, :gname, :ptype, :tid, :fid, :tmid, :now)
                 ON DUPLICATE KEY UPDATE
                   member_id = VALUES(member_id),
                   username = VALUES(username),
                   slug = VALUES(slug),
                   avatar_url = VALUES(avatar_url),
                   group_color = VALUES(group_color),
                   group_name = VALUES(group_name),
                   page_type = VALUES(page_type),
                   topic_id = VALUES(topic_id),
                   forum_id = VALUES(forum_id),
                   target_member_id = VALUES(target_member_id),
                   updated_at = VALUES(updated_at)'
            );
            $stmt->execute([
                'sk'    => $effectiveKey,
                'mid'   => $user ? (int) $user['id'] : null,
                'uname' => $user ? mb_substr((string) $user['username'], 0, 120) : null,
                'slug'  => $user ? mb_substr((string) $user['slug'], 0, 160) : null,
                'av'    => $user && !empty($user['avatar_url']) ? mb_substr((string) $user['avatar_url'], 0, 500) : null,
                'gcol'  => $user ? (string) ($user['color_hex'] ?? '#2563eb') : null,
                'gname' => $user ? mb_substr((string) ($user['group_name'] ?? ''), 0, 120) : null,
                'ptype' => $cleanType,
                'tid'   => $tid,
                'fid'   => $fid,
                'tmid'  => $tmid,
                'now'   => $now,
            ]);

            if ($user) {
                $lastSync = (int) ($_SESSION['_vf_presence_member_ts'] ?? 0);
                if (($now - $lastSync) >= 20) {
                    $this->db->prepare('UPDATE vf_members SET last_activity_at = :now WHERE id = :id')
                        ->execute(['now' => $now, 'id' => (int) $user['id']]);
                    $_SESSION['_vf_presence_member_ts'] = $now;
                }
            }

            if (mt_rand(1, 10) === 1) {
                $this->pruneExpired(self::ACTIVE_WINDOW_SECONDS);
            }
        } catch (\Throwable) {
            // Nie przerywamy żądania jeśli tabela obecności jest w trakcie aktualizacji
        }
    }

    public function leave(string $sessionKey, ?array $user = null): void
    {
        try {
            $keys = [$sessionKey];
            if ($user === null) {
                $gsk = $this->resolveGuestKey();
                if ($gsk !== $sessionKey) {
                    $keys[] = $gsk;
                }
            }
            $stmt = $this->db->prepare('DELETE FROM vf_presence WHERE session_key = :sk');
            foreach ($keys as $k) {
                $stmt->execute(['sk' => $k]);
            }
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    public function pruneExpired(int $windowSeconds = self::ACTIVE_WINDOW_SECONDS): void
    {
        $now = time();
        $cutoff = $now - $windowSeconds;
        $guestCutoff = $now - min($windowSeconds, self::GUEST_ACTIVE_WINDOW_SECONDS);
        $this->db->prepare('DELETE FROM vf_presence WHERE updated_at < :cutoff OR (member_id IS NULL AND updated_at < :gcutoff)')
            ->execute(['cutoff' => $cutoff, 'gcutoff' => $guestCutoff]);
    }

    /**
     * @return array{
     *   online_members: array<int, array<string, mixed>>,
     *   online_members_count: int,
     *   online_guests_count: int,
     *   topic_members: array<int, array<string, mixed>>,
     *   topic_guests_count: int
     * }
     */
    public function activeSnapshot(?int $topicId = null, int $windowSeconds = self::ACTIVE_WINDOW_SECONDS, int $limit = 16): array
    {
        $now = time();
        $cutoff = $now - $windowSeconds;
        $guestCutoff = $now - min($windowSeconds, self::GUEST_ACTIVE_WINDOW_SECONDS);
        $onlineMembers = [];
        $onlineGuestsCount = 0;
        $topicMembers = [];
        $topicGuestsCount = 0;

        $this->ensureSchema();
        try {
            $fetchLim = max($limit * 3, 60);
            $stmt = $this->db->prepare(
                'SELECT p.member_id AS id,
                        COALESCE(pm.username, p.username) AS username,
                        COALESCE(pm.slug, p.slug) AS slug,
                        COALESCE(pm.avatar_url, p.avatar_url) AS avatar_url,
                        COALESCE(pg.color_hex, p.group_color) AS group_color,
                        COALESCE(pg.name, p.group_name) AS group_name,
                        COALESCE(pg.prefix_html, \'\') AS group_prefix,
                        COALESCE(pg.suffix_html, \'\') AS group_suffix,
                        p.page_type, p.topic_id, p.forum_id, p.target_member_id,
                        p.updated_at AS last_seen,
                        t.title AS topic_title, t.slug AS topic_slug,
                        f.name AS forum_name, f.slug AS forum_slug,
                        tm.username AS target_member_name, tm.slug AS target_member_slug
                 FROM vf_presence p
                 LEFT JOIN vf_members pm ON pm.id = p.member_id
                 LEFT JOIN vf_groups pg ON pg.id = pm.primary_group_id
                 LEFT JOIN vf_topics t ON t.id = p.topic_id
                 LEFT JOIN vf_forums f ON f.id = COALESCE(p.forum_id, t.forum_id)
                 LEFT JOIN vf_members tm ON tm.id = p.target_member_id
                 WHERE p.updated_at >= :cutoff AND p.member_id IS NOT NULL
                   AND (pm.id IS NULL OR pm.is_banned = 0)
                 ORDER BY p.updated_at DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $stmt->bindValue('lim', $fetchLim, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();

            $seenIds = [];
            foreach ($rows as $row) {
                $mid = (int) ($row['id'] ?? 0);
                if ($mid <= 0 || isset($seenIds[$mid])) {
                    continue;
                }
                $seenIds[$mid] = true;
                $onlineMembers[] = [
                    'id'                 => $mid,
                    'username'           => (string) $row['username'],
                    'slug'               => (string) $row['slug'],
                    'avatar_url'         => $row['avatar_url'],
                    'group_color'        => (string) ($row['group_color'] ?: '#2563eb'),
                    'group_name'         => (string) ($row['group_name'] ?? ''),
                    'group_prefix'       => (string) ($row['group_prefix'] ?? ''),
                    'group_suffix'       => (string) ($row['group_suffix'] ?? ''),
                    'page_type'          => (string) $row['page_type'],
                    'forum_id'           => $row['forum_id'] !== null ? (int) $row['forum_id'] : null,
                    'forum_name'         => $row['forum_name'] !== null ? (string) $row['forum_name'] : null,
                    'forum_slug'         => $row['forum_slug'] !== null ? (string) $row['forum_slug'] : null,
                    'topic_id'           => $row['topic_id'] !== null ? (int) $row['topic_id'] : null,
                    'topic_title'        => $row['topic_title'] !== null ? (string) $row['topic_title'] : null,
                    'topic_slug'         => $row['topic_slug'] !== null ? (string) $row['topic_slug'] : null,
                    'target_member_id'   => $row['target_member_id'] !== null ? (int) $row['target_member_id'] : null,
                    'target_member_name' => $row['target_member_name'] !== null ? (string) $row['target_member_name'] : null,
                    'target_member_slug' => $row['target_member_slug'] !== null ? (string) $row['target_member_slug'] : null,
                    'last_seen'          => (int) $row['last_seen'],
                ];
            }

            // Fallback z vf_members.last_activity_at dla sesji jeszcze przed pierwszym pingiem JS
            $mStmt = $this->db->prepare(
                'SELECT m.id, m.username, m.slug, m.avatar_url, m.last_activity_at,
                        g.color_hex AS group_color, g.name AS group_name,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_members m
                 INNER JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE m.is_banned = 0 AND m.last_activity_at IS NOT NULL AND m.last_activity_at >= :cutoff
                 ORDER BY m.last_activity_at DESC
                 LIMIT :lim'
            );
            $mStmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $mStmt->bindValue('lim', $limit, PDO::PARAM_INT);
            $mStmt->execute();
            foreach ($mStmt->fetchAll() as $mRow) {
                $mid = (int) ($mRow['id'] ?? 0);
                if ($mid <= 0 || isset($seenIds[$mid])) {
                    continue;
                }
                $seenIds[$mid] = true;
                $onlineMembers[] = [
                    'id'                 => $mid,
                    'username'           => (string) $mRow['username'],
                    'slug'               => (string) $mRow['slug'],
                    'avatar_url'         => $mRow['avatar_url'],
                    'group_color'        => (string) ($mRow['group_color'] ?: '#2563eb'),
                    'group_name'         => (string) ($mRow['group_name'] ?? ''),
                    'group_prefix'       => (string) ($mRow['group_prefix'] ?? ''),
                    'group_suffix'       => (string) ($mRow['group_suffix'] ?? ''),
                    'page_type'          => 'home',
                    'forum_id'           => null,
                    'forum_name'         => null,
                    'forum_slug'         => null,
                    'topic_id'           => null,
                    'topic_title'        => null,
                    'topic_slug'         => null,
                    'target_member_id'   => null,
                    'target_member_name' => null,
                    'target_member_slug' => null,
                    'last_seen'          => (int) $mRow['last_activity_at'],
                ];
            }

            // Liczymy wyłącznie świeże, zdeduplikowane wpisy gości (klucz g:... z ostatnich 5 min)
            $gStmt = $this->db->prepare(
                "SELECT COUNT(*) FROM vf_presence WHERE updated_at >= :gcutoff AND member_id IS NULL AND session_key LIKE 'g:%'"
            );
            $gStmt->execute(['gcutoff' => $guestCutoff]);
            $onlineGuestsCount = (int) $gStmt->fetchColumn();

            if ($topicId !== null && $topicId > 0) {
                $tStmt = $this->db->prepare(
                    'SELECT p.member_id AS id,
                            COALESCE(pm.username, p.username) AS username,
                            COALESCE(pm.slug, p.slug) AS slug,
                            COALESCE(pm.avatar_url, p.avatar_url) AS avatar_url,
                            COALESCE(pg.color_hex, p.group_color) AS group_color,
                            COALESCE(pg.name, p.group_name) AS group_name,
                            COALESCE(pg.prefix_html, \'\') AS group_prefix,
                            COALESCE(pg.suffix_html, \'\') AS group_suffix,
                            MAX(p.updated_at) AS last_seen
                     FROM vf_presence p
                     LEFT JOIN vf_members pm ON pm.id = p.member_id
                     LEFT JOIN vf_groups pg ON pg.id = pm.primary_group_id
                     WHERE p.topic_id = :tid AND p.updated_at >= :cutoff AND p.member_id IS NOT NULL
                       AND (pm.id IS NULL OR pm.is_banned = 0)
                     GROUP BY p.member_id, username, slug, avatar_url, group_color, group_name, group_prefix, group_suffix
                     ORDER BY last_seen DESC
                     LIMIT 20'
                );
                $tStmt->execute(['tid' => $topicId, 'cutoff' => $cutoff]);
                foreach ($tStmt->fetchAll() as $tRow) {
                    $topicMembers[] = [
                        'id'           => (int) $tRow['id'],
                        'username'     => (string) $tRow['username'],
                        'slug'         => (string) $tRow['slug'],
                        'avatar_url'   => $tRow['avatar_url'],
                        'group_color'  => (string) ($tRow['group_color'] ?: '#2563eb'),
                        'group_name'   => (string) ($tRow['group_name'] ?? ''),
                        'group_prefix' => (string) ($tRow['group_prefix'] ?? ''),
                        'group_suffix' => (string) ($tRow['group_suffix'] ?? ''),
                        'last_seen'    => (int) $tRow['last_seen'],
                    ];
                }

                $tgStmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM vf_presence WHERE topic_id = :tid AND updated_at >= :gcutoff AND member_id IS NULL AND session_key LIKE 'g:%'"
                );
                $tgStmt->execute(['tid' => $topicId, 'gcutoff' => $guestCutoff]);
                $topicGuestsCount = (int) $tgStmt->fetchColumn();
            }
        } catch (\Throwable) {
            // Bezpieczny fallback
        }

        return [
            'online_members'       => array_slice($onlineMembers, 0, $limit),
            'online_members_count' => count($onlineMembers),
            'online_guests_count'  => $onlineGuestsCount,
            'topic_members'        => $topicMembers,
            'topic_guests_count'   => $topicGuestsCount,
        ];
    }

    /**
     * Zwraca szczegółową listę aktywnych gości online (co aktualnie przeglądają) do strony /online.
     *
     * @return array<int, array<string, mixed>>
     */
    public function activeGuests(int $windowSeconds = self::GUEST_ACTIVE_WINDOW_SECONDS, int $limit = 150): array
    {
        $safeLimit = max(1, min(300, $limit));
        $guestCutoff = time() - min($windowSeconds, self::GUEST_ACTIVE_WINDOW_SECONDS);
        $this->ensureSchema();

        try {
            $stmt = $this->db->prepare(
                "SELECT p.session_key, p.page_type, p.topic_id, p.forum_id, p.target_member_id,
                        p.updated_at AS last_seen,
                        t.title AS topic_title, t.slug AS topic_slug,
                        f.name AS forum_name, f.slug AS forum_slug,
                        tm.username AS target_member_name, tm.slug AS target_member_slug
                 FROM vf_presence p
                 LEFT JOIN vf_topics t ON t.id = p.topic_id
                 LEFT JOIN vf_forums f ON f.id = COALESCE(p.forum_id, t.forum_id)
                 LEFT JOIN vf_members tm ON tm.id = p.target_member_id
                 WHERE p.updated_at >= :gcutoff AND p.member_id IS NULL AND p.session_key LIKE 'g:%'
                 ORDER BY p.updated_at DESC
                 LIMIT :lim"
            );
            $stmt->bindValue('gcutoff', $guestCutoff, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();

            $guests = [];
            foreach ($stmt->fetchAll() as $row) {
                $guests[] = [
                    'id'                 => 0,
                    'is_guest'           => true,
                    'guest_tag'          => strtoupper(substr((string) ($row['session_key'] ?? ''), 2, 6)),
                    'username'           => 'Gość',
                    'slug'               => '',
                    'avatar_url'         => null,
                    'group_color'        => '#64748b',
                    'group_name'         => 'Gość',
                    'group_prefix'       => '',
                    'group_suffix'       => '',
                    'page_type'          => (string) ($row['page_type'] ?? 'home'),
                    'forum_id'           => $row['forum_id'] !== null ? (int) $row['forum_id'] : null,
                    'forum_name'         => $row['forum_name'] !== null ? (string) $row['forum_name'] : null,
                    'forum_slug'         => $row['forum_slug'] !== null ? (string) $row['forum_slug'] : null,
                    'topic_id'           => $row['topic_id'] !== null ? (int) $row['topic_id'] : null,
                    'topic_title'        => $row['topic_title'] !== null ? (string) $row['topic_title'] : null,
                    'topic_slug'         => $row['topic_slug'] !== null ? (string) $row['topic_slug'] : null,
                    'target_member_id'   => $row['target_member_id'] !== null ? (int) $row['target_member_id'] : null,
                    'target_member_name' => $row['target_member_name'] !== null ? (string) $row['target_member_name'] : null,
                    'target_member_slug' => $row['target_member_slug'] !== null ? (string) $row['target_member_slug'] : null,
                    'last_seen'          => (int) ($row['last_seen'] ?? time()),
                ];
            }
            return $guests;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Zwraca członków aktywnych w ostatnich 24h lub 48h (posortowanych od najświeższej aktywności).
     *
     * @return array<int, array<string, mixed>>
     */
    public function recentOnlineMembers(int $hours = 24, int $limit = 60): array
    {
        $safeHours = $hours === 48 ? 48 : 24;
        $safeLimit = max(5, min(120, $limit));
        $cutoff = time() - ($safeHours * 3600);

        try {
            $stmt = $this->db->prepare(
                'SELECT m.id, m.username, m.slug, m.avatar_url, m.last_activity_at,
                        g.color_hex AS group_color, g.name AS group_name,
                        g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
                 FROM vf_members m
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE m.is_banned = 0
                   AND m.last_activity_at IS NOT NULL
                   AND m.last_activity_at >= :cutoff
                 ORDER BY m.last_activity_at DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('cutoff', $cutoff, PDO::PARAM_INT);
            $stmt->bindValue('lim', $safeLimit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();

            $out = [];
            foreach ($rows as $row) {
                $out[] = [
                    'id'           => (int) $row['id'],
                    'username'     => (string) $row['username'],
                    'slug'         => (string) $row['slug'],
                    'avatar_url'   => $row['avatar_url'],
                    'group_color'  => (string) ($row['group_color'] ?: '#2563eb'),
                    'group_name'   => (string) ($row['group_name'] ?? ''),
                    'group_prefix' => (string) ($row['group_prefix'] ?? ''),
                    'group_suffix' => (string) ($row['group_suffix'] ?? ''),
                    'last_seen'    => (int) $row['last_activity_at'],
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public function countRecentOnline(int $hours = 24): int
    {
        $safeHours = $hours === 48 ? 48 : 24;
        $cutoff = time() - ($safeHours * 3600);
        try {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*)
                 FROM vf_members
                 WHERE is_banned = 0
                   AND last_activity_at IS NOT NULL
                   AND last_activity_at >= :cutoff'
            );
            $stmt->execute(['cutoff' => $cutoff]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Zwraca najświeższy wpis obecności (co aktualnie przegląda) dla pojedynczego użytkownika online.
     *
     * @return array<string, mixed>|null
     */
    public function currentActivityForMember(int $memberId, int $windowSeconds = self::ACTIVE_WINDOW_SECONDS): ?array
    {
        if ($memberId <= 0) {
            return null;
        }
        $map = $this->currentActivityForMembers([$memberId], $windowSeconds);
        return $map[$memberId] ?? null;
    }

    /**
     * Zwraca mapę [member_id => najświeższy wpis obecności] dla listy użytkowników online.
     *
     * @param array<int, int> $memberIds
     * @return array<int, array<string, mixed>>
     */
    public function currentActivityForMembers(array $memberIds, int $windowSeconds = self::ACTIVE_WINDOW_SECONDS): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $memberIds), static fn (int $v): bool => $v > 0)));
        if ($ids === []) {
            return [];
        }
        $this->ensureSchema();
        $cutoff = time() - $windowSeconds;
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        try {
            $sql = "SELECT p.member_id AS id, p.page_type, p.topic_id, p.forum_id, p.target_member_id, p.updated_at AS last_seen,
                           t.title AS topic_title, t.slug AS topic_slug, t.forum_id AS topic_forum_id,
                           f.name AS forum_name, f.slug AS forum_slug,
                           tm.username AS target_member_name, tm.slug AS target_member_slug
                    FROM vf_presence p
                    LEFT JOIN vf_topics t ON t.id = p.topic_id
                    LEFT JOIN vf_forums f ON f.id = COALESCE(p.forum_id, t.forum_id)
                    LEFT JOIN vf_members tm ON tm.id = p.target_member_id
                    WHERE p.member_id IN ({$placeholders})
                      AND p.updated_at >= ?
                    ORDER BY p.updated_at DESC";
            $stmt = $this->db->prepare($sql);
            $params = $ids;
            $params[] = $cutoff;
            $stmt->execute($params);
            $map = [];
            foreach ($stmt->fetchAll() as $row) {
                $mid = (int) ($row['id'] ?? 0);
                if ($mid <= 0 || isset($map[$mid])) {
                    continue;
                }
                $effForumId = $row['forum_id'] !== null
                    ? (int) $row['forum_id']
                    : ($row['topic_forum_id'] !== null ? (int) $row['topic_forum_id'] : null);
                $map[$mid] = [
                    'id'                 => $mid,
                    'page_type'          => (string) ($row['page_type'] ?? 'home'),
                    'topic_id'           => $row['topic_id'] !== null ? (int) $row['topic_id'] : null,
                    'topic_title'        => $row['topic_title'] !== null ? (string) $row['topic_title'] : null,
                    'topic_slug'         => $row['topic_slug'] !== null ? (string) $row['topic_slug'] : null,
                    'forum_id'           => $effForumId,
                    'forum_name'         => $row['forum_name'] !== null ? (string) $row['forum_name'] : null,
                    'forum_slug'         => $row['forum_slug'] !== null ? (string) $row['forum_slug'] : null,
                    'target_member_id'   => $row['target_member_id'] !== null ? (int) $row['target_member_id'] : null,
                    'target_member_name' => $row['target_member_name'] !== null ? (string) $row['target_member_name'] : null,
                    'target_member_slug' => $row['target_member_slug'] !== null ? (string) $row['target_member_slug'] : null,
                    'last_seen'          => (int) ($row['last_seen'] ?? 0),
                ];
            }
            return $map;
        } catch (\Throwable) {
            return [];
        }
    }
}
