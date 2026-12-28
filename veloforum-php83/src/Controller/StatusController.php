<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\StatusRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\PermissionService;

final class StatusController
{
    public function __construct(
        private readonly StatusRepository $statuses,
        private readonly AdminRepository $admin,
        private readonly NotificationRepository $notifications,
        private readonly AuthService $auth,
        private readonly PermissionService $permissions
    ) {
    }

    public function apiList(): void
    {
        $user = $this->auth->currentMember();
        $viewerId = $user ? (int) $user['id'] : null;
        $limit = max(1, min(20, (int) ($_GET['limit'] ?? 15)));
        $filterMemberId = max(0, (int) ($_GET['member_id'] ?? 0));
        $dailyLimit = $this->dailyLimit();
        $dailyUsed = $viewerId !== null ? $this->statuses->countTodayByMember($viewerId) : 0;
        if ($filterMemberId > 0) {
            $this->json([
                'ok'          => true,
                'statuses'    => $this->statuses->listByMember($filterMemberId, $limit, $viewerId),
                'total_count' => $this->statuses->countByMember($filterMemberId),
                'daily_limit' => $dailyLimit,
                'daily_used'  => $dailyUsed,
            ]);
        }
        $this->json([
            'ok'          => true,
            'statuses'    => $this->statuses->listRecent($limit, $viewerId),
            'daily_limit' => $dailyLimit,
            'daily_used'  => $dailyUsed,
        ]);
    }

    public function apiCreate(): void
    {
        $user = $this->requireActiveMemberAndCsrf();
        $memberId = (int) $user['id'];

        $dailyLimit = $this->dailyLimit();
        if ($dailyLimit > 0) {
            $usedToday = $this->statuses->countTodayByMember($memberId);
            if ($usedToday >= $dailyLimit) {
                $this->json([
                    'ok'          => false,
                    'error'       => "Osiągnięto dzienny limit statusów ({$usedToday}/{$dailyLimit}). Kolejny dodasz jutro.",
                    'daily_limit' => $dailyLimit,
                    'daily_used'  => $usedToday,
                ], 429);
            }
        }

        $since = $this->statuses->secondsSinceLastStatus($memberId);
        if ($since < 10) {
            $wait = 10 - $since;
            $this->json(['ok' => false, 'error' => "Odczekaj {$wait} s przed dodaniem kolejnego statusu."], 429);
        }
        if (!$this->checkHourlyBurst('status_create_' . $memberId, 12)) {
            $this->auth->logSecurityEvent('spam_blocked', $memberId, (string) $user['username'], 'Przekroczono limit 12 statusów na godzinę.');
            $this->json(['ok' => false, 'error' => 'Osiągnięto limit 12 statusów w ciągu godziny.'], 429);
        }

        $content = $this->sanitizePlainText((string) ($_POST['content'] ?? ''), 280);
        if ($content === '') {
            $this->json(['ok' => false, 'error' => 'Treść statusu nie może być pusta.'], 422);
        }
        $dupHash = hash('sha256', mb_strtolower($content));
        if (($_SESSION['_vf_status_last_hash'] ?? '') === $dupHash && (time() - (int) ($_SESSION['_vf_status_last_at'] ?? 0)) < 180) {
            $this->json(['ok' => false, 'error' => 'Ten sam status został już dodany przed chwilą.'], 429);
        }

        $content = $this->applyWordFilter($content);
        $mood = strtolower(trim((string) ($_POST['mood'] ?? 'none')));
        if (!in_array($mood, StatusRepository::ALLOWED_MOODS, true)) {
            $mood = 'none';
        }

        $id = $this->statuses->createStatus($memberId, (string) $user['username'], $content, $mood);
        $_SESSION['_vf_status_last_hash'] = $dupHash;
        $_SESSION['_vf_status_last_at'] = time();
        $this->json($this->buildScopedPayload(['ok' => true, 'id' => $id], $memberId));
    }

    public function apiReply(): void
    {
        $user = $this->requireActiveMemberAndCsrf();
        $memberId = (int) $user['id'];

        $since = $this->statuses->secondsSinceLastReply($memberId);
        if ($since < 5) {
            $wait = 5 - $since;
            $this->json(['ok' => false, 'error' => "Odczekaj {$wait} s przed kolejną odpowiedzią."], 429);
        }
        if (!$this->checkHourlyBurst('status_reply_' . $memberId, 30)) {
            $this->auth->logSecurityEvent('spam_blocked', $memberId, (string) $user['username'], 'Przekroczono limit 30 odpowiedzi na statusy w ciągu godziny.');
            $this->json(['ok' => false, 'error' => 'Osiągnięto limit odpowiedzi na statusy w ciągu godziny.'], 429);
        }

        $statusId = (int) ($_POST['status_id'] ?? 0);
        $status = $statusId > 0 ? $this->statuses->findStatus($statusId) : null;
        if (!$status) {
            $this->json(['ok' => false, 'error' => 'Wybrany status nie istnieje.'], 404);
        }

        $content = $this->sanitizePlainText((string) ($_POST['content'] ?? ''), 240);
        if ($content === '') {
            $this->json(['ok' => false, 'error' => 'Wpisz treść odpowiedzi.'], 422);
        }
        $repHash = hash('sha256', $statusId . ':' . mb_strtolower($content));
        if (($_SESSION['_vf_status_rep_hash'] ?? '') === $repHash && (time() - (int) ($_SESSION['_vf_status_rep_at'] ?? 0)) < 60) {
            $this->json(['ok' => false, 'error' => 'Taka sama odpowiedź została już dodana przed chwilą.'], 429);
        }

        $content = $this->applyWordFilter($content);
        $replyId = $this->statuses->createReply($statusId, $memberId, (string) $user['username'], $content);
        $_SESSION['_vf_status_rep_hash'] = $repHash;
        $_SESSION['_vf_status_rep_at'] = time();

        $authorId = (int) $status['member_id'];
        if ($authorId !== $memberId) {
            $preview = mb_substr($content, 0, 70) . (mb_strlen($content) > 70 ? '…' : '');
            $this->notifications->create(
                $authorId,
                $memberId,
                (string) $user['username'],
                'reply',
                null,
                null,
                'odpowiedział(a) na Twój status: „' . $preview . '”',
                ['target_url' => '/#vf-status-' . $statusId]
            );
        }

        $this->json($this->buildScopedPayload(['ok' => true, 'reply_id' => $replyId], $memberId));
    }

    public function apiReact(): void
    {
        $user = $this->requireActiveMemberAndCsrf();
        $memberId = (int) $user['id'];

        $statusId = (int) ($_POST['status_id'] ?? 0);
        $reactionId = (int) ($_POST['reaction_id'] ?? 0);
        if ($statusId <= 0 || $reactionId <= 0) {
            $this->json(['ok' => false, 'error' => 'Nieprawidłowe parametry reakcji.'], 422);
        }

        $statusRow = $this->statuses->findStatus($statusId);
        if (!$statusRow) {
            $this->json(['ok' => false, 'error' => 'Nie znaleziono statusu.'], 404);
        }
        if ((int) ($statusRow['member_id'] ?? 0) === $memberId) {
            $this->json(['ok' => false, 'error' => 'Nie możesz reagować na własny status.'], 403);
        }

        $quotaErr = $this->permissions->checkDailyReactionQuota($user, 'status', $statusId);
        if ($quotaErr !== null) {
            $this->json([
                'ok'          => false,
                'error'       => $quotaErr['error'],
                'daily_limit' => $quotaErr['limit'],
                'daily_used'  => $quotaErr['used'],
            ], 429);
        }

        $res = $this->statuses->toggleReaction($statusId, $memberId, $reactionId);
        if ($res === null) {
            $this->json(['ok' => false, 'error' => 'Nie znaleziono statusu lub reakcji.'], 404);
        }

        if ($res['action'] === 'added' && $res['status_author_id'] !== $memberId) {
            $def = $res['reaction'];
            $this->notifications->create(
                (int) $res['status_author_id'],
                $memberId,
                (string) $user['username'],
                'reaction',
                null,
                null,
                'zareagował(a) (' . (string) $def['label'] . ') na Twój status.',
                [
                    'reaction_code'     => (string) $def['code'],
                    'reaction_emoji'    => (string) ($def['emoji'] ?? ''),
                    'reaction_label'    => (string) $def['label'],
                    'reaction_icon_url' => $def['icon_url'] ? (string) $def['icon_url'] : null,
                    'target_url'        => '/#vf-status-' . $statusId,
                ]
            );
        }

        $this->json($this->buildScopedPayload(['ok' => true, 'action' => $res['action']], $memberId));
    }

    public function apiDelete(): void
    {
        $user = $this->requireActiveMemberAndCsrf();
        $memberId = (int) $user['id'];
        $statusId = (int) ($_POST['status_id'] ?? 0);
        $status = $statusId > 0 ? $this->statuses->findStatus($statusId) : null;
        if (!$status) {
            $this->json(['ok' => false, 'error' => 'Nie znaleziono statusu.'], 404);
        }

        $isStaff = $this->permissions->isStaff($user);
        if (!$isStaff && (int) $status['member_id'] !== $memberId) {
            $this->json(['ok' => false, 'error' => 'Brak uprawnień do usunięcia tego statusu.'], 403);
        }

        $this->statuses->deleteStatus($statusId);
        $this->json($this->buildScopedPayload(['ok' => true], $memberId));
    }

    public function apiDeleteReply(): void
    {
        $user = $this->requireActiveMemberAndCsrf();
        $memberId = (int) $user['id'];
        $replyId = (int) ($_POST['reply_id'] ?? 0);
        $reply = $replyId > 0 ? $this->statuses->findReply($replyId) : null;
        if (!$reply) {
            $this->json(['ok' => false, 'error' => 'Nie znaleziono odpowiedzi.'], 404);
        }

        $isStaff = $this->permissions->isStaff($user);
        if (!$isStaff && (int) $reply['member_id'] !== $memberId) {
            $this->json(['ok' => false, 'error' => 'Brak uprawnień do usunięcia tej odpowiedzi.'], 403);
        }

        $this->statuses->deleteReply($replyId);
        $this->json($this->buildScopedPayload(['ok' => true], $memberId));
    }

    /**
     * @param array<string, mixed> $base
     * @return array<string, mixed>
     */
    private function buildScopedPayload(array $base, int $viewerId): array
    {
        $filterMemberId = max(0, (int) ($_POST['member_id'] ?? ($_GET['member_id'] ?? 0)));
        if ($filterMemberId > 0) {
            $base['statuses'] = $this->statuses->listByMember($filterMemberId, 15, $viewerId);
            $base['total_count'] = $this->statuses->countByMember($filterMemberId);
        } else {
            $base['statuses'] = $this->statuses->listRecent(15, $viewerId);
        }
        $base['daily_limit'] = $this->dailyLimit();
        $base['daily_used'] = $viewerId > 0 ? $this->statuses->countTodayByMember($viewerId) : 0;
        return $base;
    }

    private function dailyLimit(): int
    {
        $settings = $this->admin->settings();
        $raw = array_key_exists('status_daily_limit', $settings) ? (int) $settings['status_daily_limit'] : 5;
        return max(0, min(100, $raw));
    }

    /** @return array<string, mixed> */
    private function requireActiveMemberAndCsrf(): array
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            $this->json(['ok' => false, 'error' => 'Zaloguj się, aby korzystać z aktualizacji statusów.'], 401);
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            $this->json(['ok' => false, 'error' => 'Twoje konto lub adres IP ma ograniczone uprawnienia publikacji.'], 403);
        }
        $token = (string) ($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
        if (!Csrf::verifySameOrigin() || !Csrf::verify($token)) {
            $this->json(['ok' => false, 'error' => 'Nieprawidłowy token bezpieczeństwa. Odśwież stronę.'], 403);
        }
        return $user;
    }

    private function checkHourlyBurst(string $key, int $limit): bool
    {
        $now = time();
        $bucket = $_SESSION['_vf_burst_' . $key] ?? [];
        if (!is_array($bucket)) {
            $bucket = [];
        }
        $bucket = array_values(array_filter($bucket, static fn ($ts): bool => is_int($ts) && ($now - $ts) < 3600));
        if (count($bucket) >= $limit) {
            $_SESSION['_vf_burst_' . $key] = $bucket;
            return false;
        }
        $bucket[] = $now;
        $_SESSION['_vf_burst_' . $key] = $bucket;
        return true;
    }

    private function sanitizePlainText(string $raw, int $maxLen): string
    {
        $clean = \VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars($raw);
        $clean = trim($clean);
        if ($clean === '') {
            return '';
        }
        return mb_substr($clean, 0, $maxLen);
    }

    private function applyWordFilter(string $text): string
    {
        $settings = $this->admin->settings();
        if (($settings['word_filter_enabled'] ?? '0') !== '1') {
            return $text;
        }
        $rawList = (string) ($settings['word_filter_words'] ?? '');
        $replacement = (string) ($settings['word_filter_replacement'] ?? '***');
        if ($replacement === '') {
            $replacement = '***';
        }
        $words = preg_split('/[\r\n,]+/', $rawList) ?: [];
        foreach ($words as $w) {
            $word = trim($w);
            if ($word === '' || mb_strlen($word) < 2) {
                continue;
            }
            $pattern = '/\b' . preg_quote($word, '/') . '\b/iu';
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }
        return $text;
    }

    /** @param array<string, mixed> $payload */
    private function json(array $payload, int $status = 200): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=UTF-8');
            header('Cache-Control: no-store');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
