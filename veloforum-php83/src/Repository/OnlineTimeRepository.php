<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;

/**
 * Śledzi aktywny czas spędzony na forum z wielowarstwowym zabezpieczeniem anty-AFK i anty-farming:
 *  - serwerowy cooldown min. 25s między naliczeniami (odporność na wielokrotne karty i skrypty),
 *  - maksymalny przyrost 65s na pojedynczy aktywny ping,
 *  - twardy dzienny limit 16h (57 600s) na użytkownika,
 *  - blokada dla gości, botów i zbanowanych kont.
 */
final class OnlineTimeRepository
{
    public const MIN_PING_INTERVAL   = 25;
    public const MAX_CREDIT_PER_PING = 65;
    public const DEFAULT_PING_CREDIT = 30;
    public const SESSION_GAP_CUTOFF  = 150;
    public const DAILY_CAP_SECONDS   = 57600; // 16 godzin / dobę

    private bool $tableEnsured = false;

    public function __construct(private readonly PDO $db)
    {
    }

    public function ensureTable(): void
    {
        if ($this->tableEnsured) {
            return;
        }
        $this->tableEnsured = true;
        try {
            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS `vf_member_online_daily` (
                  `member_id` BIGINT UNSIGNED NOT NULL,
                  `day_ymd` DATE NOT NULL,
                  `seconds` INT UNSIGNED NOT NULL DEFAULT 0,
                  `last_ping_at` INT UNSIGNED NOT NULL DEFAULT 0,
                  PRIMARY KEY (`member_id`, `day_ymd`),
                  KEY `idx_vf_ot_day` (`day_ymd`, `seconds`),
                  CONSTRAINT `fk_vf_ot_member`
                    FOREIGN KEY (`member_id`) REFERENCES `vf_members` (`id`)
                    ON UPDATE CASCADE ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (\Throwable) {
            try {
                $this->db->exec(
                    "CREATE TABLE IF NOT EXISTS `vf_member_online_daily` (
                      `member_id` BIGINT UNSIGNED NOT NULL,
                      `day_ymd` DATE NOT NULL,
                      `seconds` INT UNSIGNED NOT NULL DEFAULT 0,
                      `last_ping_at` INT UNSIGNED NOT NULL DEFAULT 0,
                      PRIMARY KEY (`member_id`, `day_ymd`),
                      KEY `idx_vf_ot_day` (`day_ymd`, `seconds`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
                );
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Rejestruje aktywny impuls użytkownika z walidacją odstępu czasowego i limitu dobowego.
     *
     * @return array{credited: int, today_seconds: int, total_seconds: int, capped: bool}
     */
    public function recordActivePing(int $memberId, int $clientActiveSec = 30): array
    {
        if ($memberId <= 0) {
            return ['credited' => 0, 'today_seconds' => 0, 'total_seconds' => 0, 'capped' => false];
        }
        $this->ensureTable();

        $now = time();
        $todayYmd = date('Y-m-d', $now);
        $safeClientSec = max(10, min(self::MAX_CREDIT_PER_PING, $clientActiveSec));

        try {
            $stmt = $this->db->prepare(
                'SELECT seconds, last_ping_at FROM vf_member_online_daily WHERE member_id = :mid AND day_ymd = :day LIMIT 1'
            );
            $stmt->execute(['mid' => $memberId, 'day' => $todayYmd]);
            $row = $stmt->fetch();

            if (!$row) {
                $prevStmt = $this->db->prepare(
                    'SELECT MAX(last_ping_at) FROM vf_member_online_daily WHERE member_id = :mid'
                );
                $prevStmt->execute(['mid' => $memberId]);
                $lastAnyPing = (int) $prevStmt->fetchColumn();
                if ($lastAnyPing > 0 && ($now - $lastAnyPing) < self::MIN_PING_INTERVAL) {
                    return [
                        'credited'      => 0,
                        'today_seconds' => 0,
                        'total_seconds' => $this->totalSecondsForMember($memberId),
                        'capped'        => false,
                    ];
                }

                $credit = min(self::MAX_CREDIT_PER_PING, max(10, $safeClientSec));
                $ins = $this->db->prepare(
                    'INSERT IGNORE INTO vf_member_online_daily (member_id, day_ymd, seconds, last_ping_at)
                     VALUES (:mid, :day, :sec, :now)'
                );
                $ins->execute([
                    'mid' => $memberId,
                    'day' => $todayYmd,
                    'sec' => $credit,
                    'now' => $now,
                ]);

                if ($ins->rowCount() > 0) {
                    return [
                        'credited'      => $credit,
                        'today_seconds' => $credit,
                        'total_seconds' => $this->totalSecondsForMember($memberId),
                        'capped'        => false,
                    ];
                }

                // Równoległy insert stworzył wiersz chwilę wcześniej — pobierz go i zweryfikuj cooldown
                $stmt->execute(['mid' => $memberId, 'day' => $todayYmd]);
                $row = $stmt->fetch();
                if (!$row) {
                    return ['credited' => 0, 'today_seconds' => 0, 'total_seconds' => 0, 'capped' => false];
                }
            }

            $curSec = (int) ($row['seconds'] ?? 0);
            $lastPingAt = (int) ($row['last_ping_at'] ?? 0);
            $elapsed = $lastPingAt > 0 ? max(0, $now - $lastPingAt) : self::DEFAULT_PING_CREDIT;

            // Zabezpieczenie anty-farming: zbyt krótki odstęp (np. otwarte wiele kart lub bot)
            if ($lastPingAt > 0 && $elapsed < self::MIN_PING_INTERVAL) {
                return [
                    'credited'      => 0,
                    'today_seconds' => $curSec,
                    'total_seconds' => $this->totalSecondsForMember($memberId),
                    'capped'        => $curSec >= self::DAILY_CAP_SECONDS,
                ];
            }

            // Zabezpieczenie dziennego limitu (max 16h/dobę)
            if ($curSec >= self::DAILY_CAP_SECONDS) {
                $touch = $this->db->prepare(
                    'UPDATE vf_member_online_daily SET last_ping_at = :now WHERE member_id = :mid AND day_ymd = :day'
                );
                $touch->execute(['now' => $now, 'mid' => $memberId, 'day' => $todayYmd]);
                return [
                    'credited'      => 0,
                    'today_seconds' => $curSec,
                    'total_seconds' => $this->totalSecondsForMember($memberId),
                    'capped'        => true,
                ];
            }

            // Po przerwie AFK (> 150s) doliczamy wyłącznie bezpieczny bieżący cykl aktywności
            $rawCredit = ($elapsed <= self::SESSION_GAP_CUTOFF)
                ? min($elapsed, $safeClientSec, self::MAX_CREDIT_PER_PING)
                : min(self::DEFAULT_PING_CREDIT, $safeClientSec);

            $remainingCap = max(0, self::DAILY_CAP_SECONDS - $curSec);
            $credit = max(0, min($rawCredit, $remainingCap));
            $nextSec = $curSec + $credit;

            $upd = $this->db->prepare(
                'UPDATE vf_member_online_daily
                 SET seconds = :sec, last_ping_at = :now
                 WHERE member_id = :mid AND day_ymd = :day AND last_ping_at = :prev_ping'
            );
            $upd->execute([
                'sec'       => $nextSec,
                'now'       => $now,
                'mid'       => $memberId,
                'day'       => $todayYmd,
                'prev_ping' => $lastPingAt,
            ]);

            if ($upd->rowCount() === 0) {
                $credit = 0;
            }

            return [
                'credited'      => $credit,
                'today_seconds' => $credit > 0 ? $nextSec : $curSec,
                'total_seconds' => $this->totalSecondsForMember($memberId),
                'capped'        => $nextSec >= self::DAILY_CAP_SECONDS,
            ];
        } catch (\Throwable) {
            return ['credited' => 0, 'today_seconds' => 0, 'total_seconds' => 0, 'capped' => false];
        }
    }

    public function totalSecondsForMember(int $memberId): int
    {
        if ($memberId <= 0) {
            return 0;
        }
        $this->ensureTable();
        try {
            $stmt = $this->db->prepare(
                'SELECT COALESCE(SUM(seconds), 0) FROM vf_member_online_daily WHERE member_id = :mid'
            );
            $stmt->execute(['mid' => $memberId]);
            return (int) $stmt->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * Batch-pobiera łączny czas online (w sekundach) dla listy ID użytkowników (brak zapytań N+1).
     *
     * @param int[] $memberIds
     * @return array<int, int>
     */
    public function totalsForMembers(array $memberIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $memberIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return [];
        }
        $this->ensureTable();
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare(
                "SELECT member_id, COALESCE(SUM(seconds), 0) AS total_sec
                 FROM vf_member_online_daily
                 WHERE member_id IN ({$placeholders})
                 GROUP BY member_id"
            );
            $stmt->execute($ids);
            $map = [];
            foreach ($stmt->fetchAll() as $row) {
                $mid = (int) ($row['member_id'] ?? 0);
                if ($mid > 0) {
                    $map[$mid] = (int) ($row['total_sec'] ?? 0);
                }
            }
            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Zwraca mapę ['YYYY-MM-DD' => sekundy] dla ostatnich N dni (do połączenia z mapą aktywności .vf-heatmap).
     *
     * @return array<string, int>
     */
    public function dailySecondsForMember(int $memberId, int $days = 84): array
    {
        if ($memberId <= 0) {
            return [];
        }
        $this->ensureTable();
        $safeDays = max(7, min(180, $days));
        $sinceYmd = date('Y-m-d', strtotime('today') - (($safeDays - 1) * 86400));

        try {
            $stmt = $this->db->prepare(
                'SELECT day_ymd, seconds
                 FROM vf_member_online_daily
                 WHERE member_id = :mid AND day_ymd >= :since'
            );
            $stmt->execute(['mid' => $memberId, 'since' => $sinceYmd]);
            $map = [];
            foreach ($stmt->fetchAll() as $row) {
                $k = (string) ($row['day_ymd'] ?? '');
                $sec = (int) ($row['seconds'] ?? 0);
                if ($k !== '' && $sec > 0) {
                    $map[$k] = $sec;
                }
            }
            return $map;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Ranking użytkowników według aktywnego czasu online za wybrany okres: week | month | year | all.
     *
     * @return array<int, array<string, mixed>>
     */
    public function topMembers(string $period = 'week', int $limit = 5): array
    {
        $this->ensureTable();
        $safeLimit = max(1, min(15, $limit));
        $period = in_array($period, ['week', 'month', 'year', 'all'], true) ? $period : 'week';

        $sinceYmd = match ($period) {
            'week'  => date('Y-m-d', strtotime('-6 days')),
            'month' => date('Y-m-d', strtotime('-29 days')),
            'year'  => date('Y-m-d', strtotime('-364 days')),
            default => null,
        };

        try {
            $where = 'm.is_banned = 0';
            $params = [];
            if ($sinceYmd !== null) {
                $where .= ' AND o.day_ymd >= :since';
                $params['since'] = $sinceYmd;
            }

            $sql = "SELECT m.id, m.username, m.slug, m.avatar_url,
                           g.name AS group_name, g.color_hex AS group_color,
                           g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                           SUM(o.seconds) AS total_seconds
                    FROM vf_member_online_daily o
                    INNER JOIN vf_members m ON m.id = o.member_id
                    LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                    WHERE {$where}
                    GROUP BY m.id, m.username, m.slug, m.avatar_url, g.name, g.color_hex, g.prefix_html, g.suffix_html
                    HAVING total_seconds > 0
                    ORDER BY total_seconds DESC, m.id ASC
                    LIMIT {$safeLimit}";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $out = [];
            foreach ($rows as $r) {
                $sec = (int) ($r['total_seconds'] ?? 0);
                $out[] = [
                    'id'              => (int) $r['id'],
                    'username'        => (string) $r['username'],
                    'slug'            => (string) $r['slug'],
                    'avatar_url'      => View::safeMediaUrl($r['avatar_url'] ?? null),
                    'group_name'      => (string) ($r['group_name'] ?? 'Użytkownik'),
                    'group_color'     => View::safeGroupColor($r['group_color'] ?? null, '#64748b'),
                    'group_prefix'    => (string) ($r['group_prefix'] ?? ''),
                    'group_suffix'    => (string) ($r['group_suffix'] ?? ''),
                    'seconds'         => $sec,
                    'formatted_time'  => self::formatDuration($sec),
                    'formatted_html'  => View::formatUsername(
                        (string) $r['username'],
                        $r['group_color'] ?? null,
                        $r['group_prefix'] ?? null,
                        $r['group_suffix'] ?? null,
                        $r['group_name'] ?? null
                    ),
                    'group_html'      => View::formatGroupName(
                        (string) ($r['group_name'] ?? 'Użytkownik'),
                        $r['group_color'] ?? null,
                        $r['group_prefix'] ?? null,
                        $r['group_suffix'] ?? null
                    ),
                    'profile_url'     => View::url('/member/' . (int) $r['id'] . '-' . urlencode((string) $r['slug'])),
                ];
            }
            return $out;
        } catch (\Throwable) {
            return [];
        }
    }

    public static function formatDuration(int $seconds): string
    {
        $s = max(0, $seconds);
        if ($s === 0) {
            return '0m';
        }
        if ($s < 60) {
            return "{$s}s";
        }
        $totalMin = (int) floor($s / 60);
        $days = (int) floor($totalMin / 1440);
        $hours = (int) floor(($totalMin % 1440) / 60);
        $mins = $totalMin % 60;

        if ($days > 0) {
            return $hours > 0 ? "{$days}d {$hours}h" : "{$days}d";
        }
        if ($hours > 0) {
            return $mins > 0 ? "{$hours}h {$mins}m" : "{$hours}h";
        }
        return "{$mins}m";
    }
}
