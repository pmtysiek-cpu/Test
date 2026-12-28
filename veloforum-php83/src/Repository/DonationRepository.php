<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;

final class DonationRepository
{
    public function __construct(private readonly PDO $db)
    {
    }

    public function createPending(
        string $paypalOrderId,
        ?int $memberId,
        string $donorName,
        bool $isAnonymous,
        float $amount,
        string $currency,
        string $message
    ): int {
        $stmt = $this->db->prepare(
            'INSERT INTO vf_donations
             (paypal_order_id, member_id, donor_name, is_anonymous, amount, currency, message, status, source, created_at)
             VALUES (:oid, :mid, :dname, :anon, :amt, :curr, :msg, "pending", "paypal", :now)'
        );
        $stmt->execute([
            'oid'   => $paypalOrderId,
            'mid'   => ($memberId !== null && $memberId > 0) ? $memberId : null,
            'dname' => mb_substr(trim($donorName), 0, 80) ?: 'Gość',
            'anon'  => $isAnonymous ? 1 : 0,
            'amt'   => number_format($amount, 2, '.', ''),
            'curr'  => strtoupper(substr($currency, 0, 3)),
            'msg'   => mb_substr(trim($message), 0, 280),
            'now'   => time(),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function createManualCompleted(
        ?int $memberId,
        string $donorName,
        float $amount,
        string $currency,
        string $message,
        ?int $topicId = null
    ): int {
        $now = time();
        $ref = 'MANUAL-' . $now . '-' . random_int(1000, 9999);
        $stmt = $this->db->prepare(
            'INSERT INTO vf_donations
             (paypal_order_id, member_id, donor_name, is_anonymous, amount, currency, message, status, topic_id, source, created_at, completed_at)
             VALUES (:oid, :mid, :dname, 0, :amt, :curr, :msg, "completed", :tid, "manual", :now, :comp)'
        );
        $stmt->execute([
            'oid'   => $ref,
            'mid'   => ($memberId !== null && $memberId > 0) ? $memberId : null,
            'dname' => mb_substr(trim($donorName), 0, 80) ?: 'Wspierający',
            'amt'   => number_format($amount, 2, '.', ''),
            'curr'  => strtoupper(substr($currency, 0, 3)),
            'msg'   => mb_substr(trim($message), 0, 280),
            'tid'   => ($topicId !== null && $topicId > 0) ? $topicId : null,
            'now'   => $now,
            'comp'  => $now,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findByOrderId(string $paypalOrderId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM vf_donations WHERE paypal_order_id = :oid LIMIT 1');
        $stmt->execute(['oid' => $paypalOrderId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT d.*, t.slug AS topic_slug, t.title AS topic_title
             FROM vf_donations d
             LEFT JOIN vf_topics t ON t.id = d.topic_id
             WHERE d.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Atomically transitions a pending donation to completed.
     * Returns true ONLY for the first caller so duplicate redirects never create duplicate topics.
     */
    public function markCompletedAtomically(
        int $id,
        string $captureId,
        string $payerEmail = '',
        ?float $capturedAmount = null
    ): bool {
        $sql = "UPDATE vf_donations
                SET status = 'completed',
                    paypal_capture_id = :cid,
                    payer_email = :email,
                    completed_at = :now"
             . ($capturedAmount !== null && $capturedAmount > 0 ? ', amount = :amt' : '')
             . " WHERE id = :id AND status = 'pending'";
        $params = [
            'cid'   => substr($captureId, 0, 80),
            'email' => substr($payerEmail, 0, 160),
            'now'   => time(),
            'id'    => $id,
        ];
        if ($capturedAmount !== null && $capturedAmount > 0) {
            $params['amt'] = number_format($capturedAmount, 2, '.', '');
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }

    public function attachTopic(int $donationId, int $topicId): void
    {
        $this->db->prepare('UPDATE vf_donations SET topic_id = :tid WHERE id = :id')
            ->execute(['tid' => $topicId, 'id' => $donationId]);
    }

    public function markCancelledByOrderId(string $paypalOrderId): void
    {
        $this->db->prepare(
            "UPDATE vf_donations SET status = 'cancelled' WHERE paypal_order_id = :oid AND status = 'pending'"
        )->execute(['oid' => $paypalOrderId]);
    }

    /**
     * @return array{raised: float, count: int, total_all_time: float}
     */
    public function monthlySummary(): array
    {
        try {
            $monthStart = time() - 30 * 86400;
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(CASE WHEN COALESCE(completed_at, created_at) >= :since THEN amount ELSE 0 END), 0) AS raised,
                        SUM(CASE WHEN COALESCE(completed_at, created_at) >= :since2 THEN 1 ELSE 0 END) AS cnt,
                        COALESCE(SUM(amount), 0) AS total_all
                 FROM vf_donations
                 WHERE status = 'completed'"
            );
            $stmt->execute(['since' => $monthStart, 'since2' => $monthStart]);
            $row = $stmt->fetch() ?: [];
            return [
                'raised'         => round((float) ($row['raised'] ?? 0), 2),
                'count'          => (int) ($row['cnt'] ?? 0),
                'total_all_time' => round((float) ($row['total_all'] ?? 0), 2),
            ];
        } catch (\Throwable) {
            return ['raised' => 0.0, 'count' => 0, 'total_all_time' => 0.0];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function recentCompleted(int $limit = 12): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT d.*,
                        m.username AS member_username, m.slug AS member_slug, m.avatar_url AS member_avatar,
                        g.color_hex AS group_color, g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                        t.slug AS topic_slug, t.title AS topic_title
                 FROM vf_donations d
                 LEFT JOIN vf_members m ON m.id = d.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 LEFT JOIN vf_topics t ON t.id = d.topic_id
                 WHERE d.status = 'completed'
                 ORDER BY COALESCE(d.completed_at, d.created_at) DESC, d.id DESC
                 LIMIT :lim"
            );
            $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function allForAdmin(int $limit = 50): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT d.*,
                        m.username AS member_username, m.slug AS member_slug,
                        t.slug AS topic_slug, t.title AS topic_title
                 FROM vf_donations d
                 LEFT JOIN vf_members m ON m.id = d.member_id
                 LEFT JOIN vf_topics t ON t.id = d.topic_id
                 ORDER BY d.created_at DESC, d.id DESC
                 LIMIT :lim'
            );
            $stmt->bindValue('lim', max(1, min(100, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function topDonors(int $limit = 5): array
    {
        try {
            $stmt = $this->db->prepare(
                "SELECT d.member_id,
                        MAX(COALESCE(m.username, d.donor_name)) AS display_name,
                        MAX(m.slug) AS member_slug,
                        MAX(g.color_hex) AS group_color,
                        MAX(g.prefix_html) AS group_prefix,
                        MAX(g.suffix_html) AS group_suffix,
                        SUM(d.amount) AS total_amount,
                        COUNT(*) AS donations_count
                 FROM vf_donations d
                 LEFT JOIN vf_members m ON m.id = d.member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE d.status = 'completed' AND d.is_anonymous = 0
                 GROUP BY COALESCE(CAST(d.member_id AS CHAR), LOWER(d.donor_name)), d.member_id
                 ORDER BY total_amount DESC
                 LIMIT :lim"
            );
            $stmt->bindValue('lim', max(1, min(20, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Returns completed donations for a specific member profile.
     * Strictly excludes anonymous donations unless viewed by the donor themselves or a global admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function forMember(int $memberId, bool $includeAnonymous = false, int $limit = 20): array
    {
        if ($memberId <= 0) {
            return [];
        }
        try {
            $anonFilter = $includeAnonymous ? '' : ' AND d.is_anonymous = 0';
            $stmt = $this->db->prepare(
                "SELECT d.id, d.paypal_order_id, d.amount, d.currency, d.message, d.is_anonymous,
                        d.topic_id, d.source, d.created_at, d.completed_at,
                        t.slug AS topic_slug, t.title AS topic_title
                 FROM vf_donations d
                 LEFT JOIN vf_topics t ON t.id = d.topic_id
                 WHERE d.member_id = :mid AND d.status = \"completed\"{$anonFilter}
                 ORDER BY COALESCE(d.completed_at, d.created_at) DESC, d.id DESC
                 LIMIT :lim"
            );
            $stmt->bindValue('mid', $memberId, PDO::PARAM_INT);
            $stmt->bindValue('lim', max(1, min(50, $limit)), PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array{total: float, count: int, currency: string, last_at: int|null}
     */
    public function memberSummary(int $memberId, bool $includeAnonymous = false): array
    {
        if ($memberId <= 0) {
            return ['total' => 0.0, 'count' => 0, 'currency' => 'PLN', 'last_at' => null];
        }
        try {
            $anonFilter = $includeAnonymous ? '' : ' AND is_anonymous = 0';
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(amount), 0) AS total_amount,
                        COUNT(*) AS cnt,
                        MAX(currency) AS currency,
                        MAX(COALESCE(completed_at, created_at)) AS last_at
                 FROM vf_donations
                 WHERE member_id = :mid AND status = \"completed\"{$anonFilter}"
            );
            $stmt->execute(['mid' => $memberId]);
            $row = $stmt->fetch() ?: [];
            return [
                'total'    => round((float) ($row['total_amount'] ?? 0), 2),
                'count'    => (int) ($row['cnt'] ?? 0),
                'currency' => strtoupper((string) ($row['currency'] ?: 'PLN')),
                'last_at'  => !empty($row['last_at']) ? (int) $row['last_at'] : null,
            ];
        } catch (\Throwable) {
            return ['total' => 0.0, 'count' => 0, 'currency' => 'PLN', 'last_at' => null];
        }
    }
}
