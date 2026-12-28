<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

final class ChallengeRepository
{
    public const VALID_ACTIONS = ['visit_forum', 'post_reply', 'create_topic', 'give_reaction', 'chat_message'];

    public function __construct(private readonly PDO $db)
    {
    }

    public static function todayKey(): string
    {
        return date('Y-m-d');
    }

    /** @return array<int, array<string, mixed>> */
    public function listAll(): array
    {
        try {
            return $this->db->query(
                'SELECT * FROM vf_daily_challenges ORDER BY position ASC, id ASC'
            )->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listActive(): array
    {
        try {
            return $this->db->query(
                'SELECT * FROM vf_daily_challenges WHERE is_active = 1 ORDER BY position ASC, id ASC'
            )->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function forMemberToday(?int $memberId): array
    {
        $active = $this->listActive();
        if ($active === []) {
            return [];
        }

        $progressMap = [];
        if ($memberId !== null && $memberId > 0) {
            try {
                $stmt = $this->db->prepare(
                    'SELECT challenge_id, progress, is_claimed, claimed_at
                     FROM vf_member_challenge_progress
                     WHERE member_id = :mid AND day_key = :day'
                );
                $stmt->execute(['mid' => $memberId, 'day' => self::todayKey()]);
                while ($row = $stmt->fetch()) {
                    $progressMap[(int) $row['challenge_id']] = [
                        'progress'   => (int) $row['progress'],
                        'is_claimed' => (int) $row['is_claimed'] === 1,
                        'claimed_at' => $row['claimed_at'] !== null ? (int) $row['claimed_at'] : null,
                    ];
                }
            } catch (\Throwable) {
                $progressMap = [];
            }
        }

        $out = [];
        foreach ($active as $ch) {
            $cid = (int) $ch['id'];
            $target = max(1, (int) ($ch['target_count'] ?? 1));
            $st = $progressMap[$cid] ?? ['progress' => 0, 'is_claimed' => false, 'claimed_at' => null];
            $isVisit = (string) ($ch['action_type'] ?? '') === 'visit_forum';
            $prog = min($target, $st['progress']);
            if ($memberId !== null && $memberId > 0 && $isVisit && $prog < $target) {
                $prog = $target;
            }
            if ($st['is_claimed']) {
                $prog = $target;
            }
            $ch['progress'] = $prog;
            $ch['target_count'] = $target;
            $ch['percent'] = (int) min(100, round(($prog / $target) * 100));
            $ch['is_completed'] = $prog >= $target;
            $ch['is_claimed'] = $st['is_claimed'];
            $ch['reward_claimed'] = $st['is_claimed'];
            $ch['can_claim'] = $memberId !== null && $memberId > 0 && $prog >= $target && !$st['is_claimed'];
            $out[] = $ch;
        }

        return $out;
    }

    /**
     * @return array{today_actions: int, daily_goal: int, percent: int, active_challengers: int}
     */
    public function communityDailyStats(): array
    {
        $dayStart = strtotime(self::todayKey() . ' 00:00:00') ?: (time() - 86400);
        $posts = 0;
        $reactions = 0;
        $chats = 0;
        $challengers = 0;

        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_posts WHERE created_at >= :ts AND is_approved = 1');
            $stmt->execute(['ts' => $dayStart]);
            $posts = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_post_reactions WHERE created_at >= :ts');
            $stmt->execute(['ts' => $dayStart]);
            $reactions = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM vf_chat_messages WHERE created_at >= :ts');
            $stmt->execute(['ts' => $dayStart]);
            $chats = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
        }
        try {
            $stmt = $this->db->prepare('SELECT COUNT(DISTINCT member_id) FROM vf_member_challenge_progress WHERE day_key = :day');
            $stmt->execute(['day' => self::todayKey()]);
            $challengers = (int) $stmt->fetchColumn();
        } catch (\Throwable) {
        }

        $total = $posts + $reactions + $chats + $challengers;
        $goal = 30;
        $pct = (int) min(100, round(($total / $goal) * 100));
        return [
            'today_actions'      => $total,
            'daily_goal'         => $goal,
            'completed_today'    => $total,
            'community_goal'     => $goal,
            'percent'            => $pct,
            'active_challengers' => $challengers,
            'participants'       => $challengers,
        ];
    }

    public function recordAction(int $memberId, string $actionType, int $delta = 1): void
    {
        if ($memberId <= 0 || !in_array($actionType, self::VALID_ACTIONS, true)) {
            return;
        }
        $safeDelta = max(1, min(10, $delta));
        $day = self::todayKey();
        $now = time();

        try {
            $stmt = $this->db->prepare(
                'SELECT id, target_count FROM vf_daily_challenges WHERE is_active = 1 AND action_type = :act'
            );
            $stmt->execute(['act' => $actionType]);
            $challenges = $stmt->fetchAll();
            if ($challenges === []) {
                return;
            }

            $upsert = $this->db->prepare(
                'INSERT INTO vf_member_challenge_progress (challenge_id, member_id, day_key, progress, is_claimed, updated_at)
                 VALUES (:cid, :mid, :day, :prog, 0, :at)
                 ON DUPLICATE KEY UPDATE
                   progress = LEAST(:max_target, progress + :inc),
                   updated_at = VALUES(updated_at)'
            );

            foreach ($challenges as $ch) {
                $target = max(1, (int) $ch['target_count']);
                $upsert->execute([
                    'cid'        => (int) $ch['id'],
                    'mid'        => $memberId,
                    'day'        => $day,
                    'prog'       => min($target, $safeDelta),
                    'at'         => $now,
                    'max_target' => $target,
                    'inc'        => $safeDelta,
                ]);
            }
        } catch (\Throwable) {
            // Nie przerywamy głównej akcji użytkownika
        }
    }

    /**
     * @return array{ok: bool, reward?: int, streak?: int, title?: string, error?: string}
     */
    public function claim(int $memberId, int $challengeId): array
    {
        if ($memberId <= 0 || $challengeId <= 0) {
            return ['ok' => false, 'error' => 'Nieprawidłowe dane wyzwania.'];
        }

        $day = self::todayKey();
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $now = time();

        $this->db->beginTransaction();
        try {
            $chStmt = $this->db->prepare(
                'SELECT * FROM vf_daily_challenges WHERE id = :id AND is_active = 1 LIMIT 1'
            );
            $chStmt->execute(['id' => $challengeId]);
            $ch = $chStmt->fetch();
            if (!$ch) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Wyzwanie jest nieaktywne lub nie istnieje.'];
            }

            $target = max(1, (int) $ch['target_count']);
            $reward = max(1, (int) $ch['reward_points']);

            if ((string) $ch['action_type'] === 'visit_forum') {
                $this->db->prepare(
                    'INSERT INTO vf_member_challenge_progress (challenge_id, member_id, day_key, progress, is_claimed, updated_at)
                     VALUES (:cid, :mid, :day, :target, 0, :at)
                     ON DUPLICATE KEY UPDATE progress = GREATEST(progress, :target2), updated_at = VALUES(updated_at)'
                )->execute([
                    'cid'     => $challengeId,
                    'mid'     => $memberId,
                    'day'     => $day,
                    'target'  => $target,
                    'at'      => $now,
                    'target2' => $target,
                ]);
            }

            $pStmt = $this->db->prepare(
                'SELECT id, progress, is_claimed
                 FROM vf_member_challenge_progress
                 WHERE challenge_id = :cid AND member_id = :mid AND day_key = :day
                 LIMIT 1 FOR UPDATE'
            );
            $pStmt->execute(['cid' => $challengeId, 'mid' => $memberId, 'day' => $day]);
            $progRow = $pStmt->fetch();

            if (!$progRow || (int) $progRow['progress'] < $target) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Najpierw ukończ cel tego wyzwania.'];
            }
            if ((int) $progRow['is_claimed'] === 1) {
                $this->db->rollBack();
                return ['ok' => false, 'error' => 'Nagroda za to wyzwanie została już dziś odebrana.'];
            }

            $this->db->prepare(
                'UPDATE vf_member_challenge_progress SET is_claimed = 1, claimed_at = :at, updated_at = :at2 WHERE id = :id'
            )->execute(['at' => $now, 'at2' => $now, 'id' => (int) $progRow['id']]);

            $mStmt = $this->db->prepare('SELECT daily_streak, last_challenge_day FROM vf_members WHERE id = :id LIMIT 1 FOR UPDATE');
            $mStmt->execute(['id' => $memberId]);
            $mRow = $mStmt->fetch() ?: ['daily_streak' => 0, 'last_challenge_day' => null];
            $currentStreak = (int) ($mRow['daily_streak'] ?? 0);
            $lastDay = $mRow['last_challenge_day'] !== null ? (string) $mRow['last_challenge_day'] : null;

            if ($lastDay === $day) {
                $newStreak = max(1, $currentStreak);
            } elseif ($lastDay === $yesterday) {
                $newStreak = $currentStreak + 1;
            } else {
                $newStreak = 1;
            }

            $this->db->prepare(
                'UPDATE vf_members
                 SET reputation_points = reputation_points + :pts,
                     daily_streak = :streak,
                     last_challenge_day = :day
                 WHERE id = :id'
            )->execute([
                'pts'    => $reward,
                'streak' => $newStreak,
                'day'    => $day,
                'id'     => $memberId,
            ]);

            $this->db->commit();
            $comm = $this->communityDailyStats();
            return [
                'ok'                 => true,
                'reward'             => $reward,
                'reward_points'      => $reward,
                'streak'             => $newStreak,
                'title'              => (string) $ch['title'],
                'completed_today'    => $comm['today_actions'],
                'community_goal'     => $comm['daily_goal'],
                'community_percent'  => $comm['percent'],
                'participants'       => $comm['active_challengers'],
            ];
        } catch (\Throwable) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'error' => 'Nie udało się odebrać nagrody. Spróbuj ponownie.'];
        }
    }

    public function save(
        ?int $id,
        string $title,
        string $description,
        string $actionType,
        int $targetCount,
        int $rewardPoints,
        string $icon = 'flame',
        string $colorHex = '#2563eb',
        bool $isActive = true,
        int $position = 0
    ): int {
        $safeTitle = mb_substr(trim($title), 0, 120);
        $safeDesc = mb_substr(trim($description), 0, 260);
        $safeAction = in_array($actionType, self::VALID_ACTIONS, true) ? $actionType : 'post_reply';
        $safeTarget = max(1, min(100, $targetCount));
        $safeReward = max(1, min(50, $rewardPoints));
        $safeIcon = in_array($icon, ['flame', 'star', 'trophy', 'zap', 'heart', 'shield', 'award', 'crown'], true) ? $icon : 'flame';
        $safeColor = preg_match('/^#[0-9a-fA-F]{3,8}$/', trim($colorHex)) ? trim($colorHex) : '#2563eb';

        if ($id !== null && $id > 0) {
            $this->db->prepare(
                'UPDATE vf_daily_challenges
                 SET title = :title, description = :descr, action_type = :act, target_count = :target,
                     reward_points = :reward, icon = :icon, color_hex = :color, is_active = :active, position = :pos
                 WHERE id = :id'
            )->execute([
                'title'  => $safeTitle,
                'descr'  => $safeDesc,
                'act'    => $safeAction,
                'target' => $safeTarget,
                'reward' => $safeReward,
                'icon'   => $safeIcon,
                'color'  => $safeColor,
                'active' => $isActive ? 1 : 0,
                'pos'    => $position,
                'id'     => $id,
            ]);
            return $id;
        }

        $code = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $safeTitle) ?? 'quest');
        $code = trim($code, '-') ?: 'quest';
        $code = substr($code, 0, 44) . '-' . substr((string) time(), -4);
        $nextPos = $position > 0
            ? $position
            : ((int) $this->db->query('SELECT COALESCE(MAX(position), 0) FROM vf_daily_challenges')->fetchColumn()) + 1;

        $this->db->prepare(
            'INSERT INTO vf_daily_challenges
             (code, title, description, action_type, target_count, reward_points, icon, color_hex, is_active, position, created_at)
             VALUES (:code, :title, :descr, :act, :target, :reward, :icon, :color, :active, :pos, :at)'
        )->execute([
            'code'   => $code,
            'title'  => $safeTitle,
            'descr'  => $safeDesc,
            'act'    => $safeAction,
            'target' => $safeTarget,
            'reward' => $safeReward,
            'icon'   => $safeIcon,
            'color'  => $safeColor,
            'active' => $isActive ? 1 : 0,
            'pos'    => $nextPos,
            'at'     => time(),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $this->db->prepare('DELETE FROM vf_daily_challenges WHERE id = :id')->execute(['id' => $id]);
    }
}
