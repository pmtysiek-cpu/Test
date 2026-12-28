<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ChallengeRepository;
use VeloForum\Repository\ChatRepository;
use VeloForum\Repository\CustomEmojiRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\PermissionService;

final class ChatController
{
    public function __construct(
        private readonly ChatRepository $chat,
        private readonly AdminRepository $admin,
        private readonly AuthService $auth,
        private readonly PermissionService $permissions,
        private readonly ?CustomEmojiRepository $customEmojis = null,
        private readonly ?ChallengeRepository $challenges = null,
        private readonly ?NotificationRepository $notifications = null
    ) {
    }

    public function apiLive(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $user = $this->auth->currentMember();
        $settings = $this->admin->settings();
        if (($settings['chat_enabled'] ?? '1') !== '1') {
            echo json_encode(['ok' => true, 'enabled' => false, 'messages' => [], 'pinned' => null], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$user && ($settings['chat_allow_guests'] ?? '1') !== '1') {
            echo json_encode(['ok' => true, 'enabled' => true, 'guest_hidden' => true, 'messages' => [], 'pinned' => null], JSON_UNESCAPED_UNICODE);
            return;
        }

        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
        $beforeId = max(0, (int) ($_GET['before_id'] ?? 0));
        $viewerId = $user ? (int) $user['id'] : null;

        if ($viewerId !== null && $viewerId > 0) {
            $lastHb = (int) ($_SESSION['_vf_chat_hb'] ?? 0);
            if ((time() - $lastHb) >= 15) {
                $_SESSION['_vf_chat_hb'] = time();
                $this->chat->touchChatPresence($viewerId);
            }
        }

        if ($beforeId > 0) {
            $older = $this->chat->olderMessages($beforeId, 25, $viewerId);
            $oldestId = $older !== [] ? (int) $older[0]['id'] : 0;
            echo json_encode([
                'ok'       => true,
                'enabled'  => true,
                'mode'     => 'older',
                'has_more' => $oldestId > 0 ? $this->chat->hasOlderThan($oldestId) : false,
                'messages' => array_map(fn (array $m): array => $this->formatMessagePayload($m, $user), $older),
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $messages = $this->chat->recentMessages(30, $afterId, $viewerId);
        $pinned = $this->chat->pinnedMessage($viewerId);
        $oldestId = ($afterId === 0 && $messages !== []) ? (int) $messages[0]['id'] : 0;

        $reactionDefsPayload = array_map(
            static fn (array $d): array => [
                'id'        => (int) $d['id'],
                'code'      => (string) $d['code'],
                'label'     => (string) $d['label'],
                'emoji'     => (string) ($d['emoji'] ?? '👍'),
                'icon_url'  => View::safeMediaUrl($d['icon_url'] ?? null),
                'icon_html' => View::renderReactionIcon($d, 16),
                'points'    => (int) ($d['points'] ?? 0),
                'color_hex' => View::reactionColorHex($d),
            ],
            $this->chat->reactionDefinitions()
        );

        $typingUsers = $this->chat->activeTypingUsers($viewerId);
        $onlineUsers = $this->chat->onlineChatUsers(24);
        $chatPerms = $this->permissions->chatPermissions($user);

        echo json_encode([
            'ok'               => true,
            'enabled'          => true,
            'can_use'          => $chatPerms['can_use'],
            'can_moderate'     => $chatPerms['can_moderate_any'],
            'chat_perms'       => $chatPerms,
            'is_muted'         => $this->permissions->isChatMuted($user),
            'allow_gif'        => ($settings['chat_allow_gif'] ?? '1') === '1',
            'allow_reactions'  => ($settings['chat_allow_reactions'] ?? '1') === '1',
            'reaction_defs'    => $reactionDefsPayload,
            'typing_users'     => $typingUsers,
            'online_users'     => $onlineUsers,
            'online_count'     => count($onlineUsers),
            'has_more'         => $oldestId > 0 ? $this->chat->hasOlderThan($oldestId) : false,
            'messages'         => array_map(fn (array $m): array => $this->formatMessagePayload($m, $user), $messages),
            'pinned'           => $pinned ? $this->formatMessagePayload($pinned, $user) : null,
            'leaderboard'      => $this->chat->leaderboardStats($viewerId),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiSend(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Zaloguj się, aby pisać na czacie.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Nieprawidłowy token bezpieczeństwa CSRF lub źródło żądania.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $settings = $this->admin->settings();
        if (($settings['chat_enabled'] ?? '1') !== '1') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Czat jest obecnie wyłączony przez administratora.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->permissions->canUseChat($user)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Twoja grupa nie ma uprawnień do pisania na czacie.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($this->permissions->isChatMuted($user)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Twoje konto jest tymczasowo wyciszone na czacie.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Twój adres IP został zablokowany przez administrację.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $isChatMod = $this->permissions->canModerateChat($user);
        $floodSeconds = max(0, (int) ($settings['chat_flood_seconds'] ?? 3));
        if ($floodSeconds > 0 && !$isChatMod) {
            $lastTs = $this->chat->lastMessageTimestampByMember((int) $user['id']);
            if ($lastTs > 0 && (time() - $lastTs) < $floodSeconds) {
                $wait = $floodSeconds - (time() - $lastTs);
                http_response_code(429);
                echo json_encode(['ok' => false, 'error' => "Odczekaj {$wait} s przed kolejną wiadomością."], JSON_UNESCAPED_UNICODE);
                return;
            }
        }
        if (!$isChatMod && !$this->checkSessionRateLimit('chat_send_burst', 15, 60)) {
            $this->auth->logSecurityEvent('spam_blocked', (int) $user['id'], (string) $user['username'], 'Przekroczony limit 15 wiadomości/min na czacie.');
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Zbyt wiele wiadomości w ciągu minuty. Odczekaj chwilę.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $maxLen = max(60, min(1000, (int) ($settings['chat_max_length'] ?? 400)));
        $strippedMsg = \VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['message'] ?? ''));
        $rawText = View::applyWordFilter($strippedMsg, $settings, false);
        $normMsg = mb_strtolower(trim($rawText));
        $lastHash = (string) ($_SESSION['_vf_chat_last_hash'] ?? '');
        $lastAt = (int) ($_SESSION['_vf_chat_last_at'] ?? 0);
        if (!$isChatMod && $normMsg !== '' && $lastHash === hash('sha256', $normMsg) && (time() - $lastAt) < 30) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Nie wysyłaj identycznej wiadomości pod rząd (ochrona anty-spam).'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $allowGif = ($settings['chat_allow_gif'] ?? '1') === '1';
        $gifUrl = $allowGif ? trim((string) ($_POST['attachment_url'] ?? '')) : '';
        $replyTo = trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['reply_to_username'] ?? '')));

        $result = $this->chat->send(
            (int) $user['id'],
            (string) $user['username'],
            $rawText,
            $gifUrl !== '' ? $gifUrl : null,
            $replyTo !== '' ? $replyTo : null,
            $maxLen
        );
        if ($result['ok'] && $normMsg !== '') {
            $_SESSION['_vf_chat_last_hash'] = hash('sha256', $normMsg);
            $_SESSION['_vf_chat_last_at'] = time();
        }

        if (!$result['ok']) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $result['error'] ?? 'Nie udało się wysłać wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $newId = (int) ($result['id'] ?? 0);
        $this->chat->touchTyping((int) $user['id'], (string) $user['username'], false);

        if ($this->notifications !== null) {
            $mentioned = $this->chat->extractMentionedMembers($rawText, $replyTo !== '' ? $replyTo : null);
            foreach ($mentioned as $targetMember) {
                $targetId = (int) $targetMember['id'];
                if ($targetId > 0 && $targetId !== (int) $user['id']) {
                    $this->notifications->create(
                        $targetId,
                        (int) $user['id'],
                        (string) $user['username'],
                        'mention',
                        null,
                        null,
                        "{$user['username']} oznaczył(a) Cię na czacie społeczności.",
                        ['target_url' => $newId > 0 ? ('/#vf-chat-msg-' . $newId) : '/#vf-community-chat']
                    );
                }
            }
        }

        if ($this->challenges !== null) {
            $this->challenges->recordAction((int) $user['id'], 'chat_message', 1);
        }
        $fresh = $this->chat->recentMessages(10, max(0, $newId - 1), (int) $user['id']);
        $created = null;
        foreach ($fresh as $row) {
            if ((int) $row['id'] === $newId) {
                $created = $this->formatMessagePayload($row, $user);
                break;
            }
        }

        echo json_encode([
            'ok'          => true,
            'message'     => $created,
            'leaderboard' => $this->chat->leaderboardStats((int) $user['id']),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiReact(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak autoryzacji lub tokena CSRF.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null || $this->permissions->isChatMuted($user)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Twoje konto lub IP jest zablokowane lub wyciszone na czacie.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->checkSessionRateLimit('chat_react', 20, 10)) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Zbyt wiele reakcji w krótkim czasie. Odczekaj chwilę.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $settings = $this->admin->settings();
        if (($settings['chat_allow_reactions'] ?? '1') !== '1' || !$this->permissions->canUseChat($user)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Reakcje na czacie są wyłączone.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $msgId = (int) ($_POST['message_id'] ?? 0);
        $reactionKey = trim((string) ($_POST['emoji'] ?? $_POST['reaction_code'] ?? ''));
        $msgRow = $msgId > 0 ? $this->chat->findById($msgId) : null;
        if (!$msgRow) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Wiadomość nie istnieje.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ((int) ($msgRow['member_id'] ?? 0) === (int) $user['id']) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Nie możesz reagować na własne wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $quotaErr = $this->permissions->checkDailyReactionQuota($user, 'chat', $msgId);
        if ($quotaErr !== null) {
            http_response_code(429);
            echo json_encode([
                'ok'          => false,
                'error'       => $quotaErr['error'],
                'daily_limit' => $quotaErr['limit'],
                'daily_used'  => $quotaErr['used'],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $reactRes = $this->chat->toggleReactionWithMeta($msgId, (int) $user['id'], $reactionKey);
        $reactions = $reactRes['reactions'];
        if (!empty($reactRes['added'])) {
            if ($this->challenges !== null) {
                $this->challenges->recordAction((int) $user['id'], 'give_reaction', 1);
            }
            $authorId = (int) ($reactRes['author_id'] ?? 0);
            $def = is_array($reactRes['def'] ?? null) ? $reactRes['def'] : null;
            if ($this->notifications !== null && $authorId > 0 && $authorId !== (int) $user['id'] && $def !== null) {
                $rLabel = (string) ($def['label'] ?? 'Reakcja');
                $this->notifications->create(
                    $authorId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'reaction',
                    null,
                    null,
                    "{$user['username']} zareagował(a) „{$rLabel}” na Twoją wiadomość na czacie.",
                    [
                        'reaction_code'     => (string) ($def['code'] ?? ''),
                        'reaction_emoji'    => isset($def['emoji']) ? (string) $def['emoji'] : null,
                        'reaction_label'    => $rLabel,
                        'reaction_icon_url' => isset($def['icon_url']) ? (string) $def['icon_url'] : null,
                        'target_url'        => '/#vf-chat-msg-' . $msgId,
                    ]
                );
            }
        }
        echo json_encode([
            'ok'         => true,
            'message_id' => $msgId,
            'reactions'  => $reactions,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiEdit(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak autoryzacji lub tokena CSRF.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Zablokowane konto lub adres IP nie może edytować wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->checkSessionRateLimit('chat_edit', 15, 20)) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Zbyt wiele edycji w krótkim czasie. Odczekaj chwilę.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $msgId = (int) ($_POST['message_id'] ?? 0);
        $msg = $msgId > 0 ? $this->chat->findById($msgId) : null;
        if (!$msg) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Wiadomość nie istnieje.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $chatPerms = $this->permissions->chatPermissions($user);
        $isOwn = (int) $msg['member_id'] === (int) $user['id'];
        if ($isOwn && $this->permissions->isChatMuted($user) && !$chatPerms['can_edit_any']) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Wyciszone konto nie może edytować wiadomości na czacie.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $canEdit = $isOwn
            ? $chatPerms['can_edit_own']
            : ($chatPerms['can_edit_any'] && $this->permissions->canTargetChatMember($user, (int) $msg['member_id']));

        if (!$canEdit) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do edycji tej wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $settings = $this->admin->settings();
        $maxLen = max(60, min(1000, (int) ($settings['chat_max_length'] ?? 400)));
        $strippedEdit = \VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['message'] ?? ''));
        $rawText = View::applyWordFilter($strippedEdit, $settings, false);

        $res = $this->chat->editMessage($msgId, $rawText, (string) $user['username'], $maxLen);
        if (empty($res['ok'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $res['error'] ?? 'Nie udało się zapisać zmian.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $renderedHtml = (string) ($res['body_html'] ?? '');
        if ($this->customEmojis !== null) {
            $renderedHtml = View::renderCustomEmojis($renderedHtml, $this->customEmojis->listActive());
        }

        echo json_encode([
            'ok'              => true,
            'message_id'      => $msgId,
            'body_html'       => $renderedHtml,
            'plain_text'      => ChatRepository::htmlToPlainText((string) ($res['body_html'] ?? ''), !empty($res['is_action'])),
            'is_action'       => !empty($res['is_action']),
            'edited_at'       => (int) ($res['edited_at'] ?? time()),
            'edited_by'       => (string) ($res['edited_by'] ?? $user['username']),
            'edited_relative' => View::formatRelativeTime((int) ($res['edited_at'] ?? time())),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiDelete(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user || (int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }

        $msgId = (int) ($_POST['message_id'] ?? 0);
        $msg = $msgId > 0 ? $this->chat->findById($msgId) : null;
        if (!$msg) {
            http_response_code(404);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }

        $chatPerms = $this->permissions->chatPermissions($user);
        $isOwn = (int) $msg['member_id'] === (int) $user['id'];
        $canDel = $isOwn
            ? $chatPerms['can_delete_own']
            : ($chatPerms['can_delete_any'] && $this->permissions->canTargetChatMember($user, (int) $msg['member_id']));
        if (!$canDel) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do usunięcia tej wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $this->chat->deleteMessage($msgId);
        echo json_encode(['ok' => true, 'deleted_id' => $msgId], JSON_UNESCAPED_UNICODE);
    }

    public function apiPin(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        $chatPerms = $this->permissions->chatPermissions($user);
        if (!$user || (int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null || !$chatPerms['can_pin'] || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do przypinania wiadomości.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $msgId = (int) ($_POST['message_id'] ?? 0);
        if ($msgId <= 0 || !$this->chat->findById($msgId)) {
            http_response_code(404);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }

        $pinned = $this->chat->togglePin($msgId);
        $pinnedMsg = $pinned ? $this->chat->pinnedMessage((int) $user['id']) : null;

        echo json_encode([
            'ok'        => true,
            'is_pinned' => $pinned,
            'pinned'    => $pinnedMsg ? $this->formatMessagePayload($pinnedMsg, $user) : null,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiTyping(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user || (int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->permissions->canUseChat($user) || $this->permissions->isChatMuted($user)) {
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->checkSessionRateLimit('chat_typing', 15, 10)) {
            http_response_code(429);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }
        $isTyping = (string) ($_POST['is_typing'] ?? '1') !== '0';
        $this->chat->touchTyping((int) $user['id'], (string) $user['username'], $isTyping);
        echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    }

    private function verifySameOrigin(): bool
    {
        $host = strtolower(trim((string) ($_SERVER['HTTP_HOST'] ?? '')));
        if ($host === '') {
            return true;
        }
        $hostOnly = explode(':', $host)[0];
        foreach (['HTTP_ORIGIN', 'HTTP_REFERER'] as $header) {
            $val = trim((string) ($_SERVER[$header] ?? ''));
            if ($val === '') {
                continue;
            }
            $parsedHost = strtolower((string) parse_url($val, PHP_URL_HOST));
            if ($parsedHost !== '' && $parsedHost !== $hostOnly) {
                return false;
            }
            return true;
        }
        return true;
    }

    private function checkSessionRateLimit(string $bucket, int $maxHits, int $windowSec): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return true;
        }
        $now = time();
        $key = '_vf_rl_' . $bucket;
        $hits = is_array($_SESSION[$key] ?? null) ? $_SESSION[$key] : [];
        $hits = array_values(array_filter($hits, static fn ($ts): bool => is_int($ts) && ($now - $ts) < $windowSec));
        if (count($hits) >= $maxHits) {
            $_SESSION[$key] = $hits;
            return false;
        }
        $hits[] = $now;
        $_SESSION[$key] = $hits;
        return true;
    }

    public function apiModeration(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        $user = $this->auth->currentMember();
        $chatPerms = $this->permissions->chatPermissions($user);
        if (!$user || (!$chatPerms['can_ban'] && !$chatPerms['can_unban'] && !$chatPerms['can_clear'])) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do panelu blokad czatu.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $activeBans = array_map(static function (array $row): array {
            $until = (int) ($row['chat_muted_until'] ?? 0);
            $remMin = max(1, (int) ceil(($until - time()) / 60));
            return [
                'id'            => (int) $row['id'],
                'username'      => (string) $row['username'],
                'slug'          => (string) ($row['slug'] ?? strtolower((string) $row['username'])),
                'group_name'    => (string) ($row['group_name'] ?? ''),
                'group_color'   => (string) ($row['group_color'] ?? '#2563eb'),
                'reason'        => (string) ($row['chat_mute_reason'] ?? ''),
                'until'         => $until,
                'until_text'    => $until > 0 ? date('d.m.Y H:i', $until) : '—',
                'remaining_min' => $remMin,
            ];
        }, $this->chat->mutedMembers());

        $history = array_map(static function (array $log): array {
            return [
                'id'               => (int) $log['id'],
                'moderator_name'   => (string) $log['moderator_name'],
                'target_member_id' => $log['target_member_id'] !== null ? (int) $log['target_member_id'] : null,
                'target_username'  => (string) $log['target_username'],
                'action'           => (string) $log['action'],
                'duration_minutes' => (int) ($log['duration_minutes'] ?? 0),
                'reason'           => (string) ($log['reason'] ?? ''),
                'created_at'       => (int) $log['created_at'],
                'relative_time'    => View::formatRelativeTime((int) $log['created_at']),
            ];
        }, $this->chat->banHistory(40));

        echo json_encode([
            'ok'          => true,
            'chat_perms'  => $chatPerms,
            'active_bans' => $activeBans,
            'history'     => $history,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiBan(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak autoryzacji lub tokena CSRF.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $memberId = (int) ($_POST['member_id'] ?? 0);
        $minutes = max(0, min(43200, (int) ($_POST['minutes'] ?? 0)));
        $reason = trim((string) ($_POST['reason'] ?? ''));

        $chatPerms = $this->permissions->chatPermissions($user);
        $hasActionPerm = $minutes > 0 ? $chatPerms['can_ban'] : $chatPerms['can_unban'];
        if (!$hasActionPerm) {
            http_response_code(403);
            echo json_encode([
                'ok'    => false,
                'error' => $minutes > 0
                    ? 'Twoja grupa nie posiada uprawnienia do banowania na czacie.'
                    : 'Twoja grupa nie posiada uprawnienia do odbanowywania na czacie.',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($memberId <= 0 || $memberId === (int) $user['id']) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Wybierz poprawnego użytkownika (nie możesz zablokować samego siebie).'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if (!$this->permissions->canTargetChatMember($user, $memberId)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Odmowa bezpieczeństwa: nie możesz nakładać ani zmieniać blokad dla Administratora.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $res = $this->chat->muteMemberWithReason(
            $memberId,
            $minutes,
            $reason,
            (int) $user['id'],
            (string) $user['username']
        );
        if (!$res) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'error' => 'Nie znaleziono wskazanego użytkownika.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        if ($this->notifications !== null && $minutes > 0) {
            $reasonPart = $reason !== '' ? " Powód: {$reason}" : '';
            $this->notifications->create(
                $memberId,
                (int) $user['id'],
                (string) $user['username'],
                'warning',
                null,
                null,
                "Nałożono blokadę czatu na {$minutes} min.{$reasonPart}"
            );
        }

        echo json_encode([
            'ok'       => true,
            'member'   => $res,
            'minutes'  => $minutes,
            'message'  => $minutes > 0
                ? "Zablokowano użytkownika {$res['username']} na czacie ({$minutes} min)."
                : "Zdjęto blokadę czatu dla użytkownika {$res['username']}.",
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiClearHistory(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        $chatPerms = $this->permissions->chatPermissions($user);
        if (!$user || !$chatPerms['can_clear'] || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do czyszczenia historii czatu.'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $this->chat->clearAll();
        $this->chat->logClearHistory((int) $user['id'], (string) $user['username']);
        echo json_encode(['ok' => true, 'message' => 'Historia czatu została wyczyszczona.'], JSON_UNESCAPED_UNICODE);
    }

    public function apiMute(): void
    {
        $user = $this->auth->currentMember();
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $minutes = max(0, min(43200, (int) ($_POST['minutes'] ?? 0)));
        $chatPerms = $this->permissions->chatPermissions($user);
        $hasActionPerm = $minutes > 0 ? $chatPerms['can_ban'] : $chatPerms['can_unban'];

        if (!$user || !$hasActionPerm || !$this->verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Brak uprawnień do zarządzania blokadami czatu.');
        }

        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($memberId > 0 && $memberId !== (int) $user['id'] && $this->permissions->canTargetChatMember($user, $memberId)) {
            $this->chat->muteMemberWithReason($memberId, $minutes, $reason, (int) $user['id'], (string) $user['username']);
        }

        $acceptsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($acceptsJson) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['ok' => true, 'member_id' => $memberId, 'minutes' => $minutes], JSON_UNESCAPED_UNICODE);
            return;
        }

        $_SESSION['_vf_acp_flash'] = $minutes > 0
            ? "Nałożono blokadę czatu dla użytkownika #{$memberId} ({$minutes} min)."
            : "Zdjęto blokadę czatu dla użytkownika #{$memberId}.";
        View::redirect('/admin?tab=chat');
    }

    public function saveSettings(): void
    {
        $user = $this->auth->currentMember();
        if (!$user || !$this->permissions->canAccessAcpModule($user, 'chat') || !Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Wymagane uprawnienia modułu Czat w ACP.');
        }

        $position = (string) ($_POST['chat_position'] ?? 'top');
        if (!in_array($position, ['top', 'bottom', 'hidden'], true)) {
            $position = 'top';
        }

        $this->admin->saveSetting('chat_enabled', !empty($_POST['chat_enabled']) ? '1' : '0');
        $this->admin->saveSetting('chat_title', mb_substr(trim((string) ($_POST['chat_title'] ?? 'Czat społeczności')), 0, 80) ?: 'Czat społeczności');
        $this->admin->saveSetting('chat_announcement', mb_substr(trim((string) ($_POST['chat_announcement'] ?? '')), 0, 320));
        $this->admin->saveSetting('chat_position', $position);
        $this->admin->saveSetting('chat_max_length', (string) max(80, min(1000, (int) ($_POST['chat_max_length'] ?? 400))));
        $this->admin->saveSetting('chat_flood_seconds', (string) max(0, min(60, (int) ($_POST['chat_flood_seconds'] ?? 3))));
        $this->admin->saveSetting('chat_allow_guests', !empty($_POST['chat_allow_guests']) ? '1' : '0');
        $this->admin->saveSetting('chat_allow_gif', !empty($_POST['chat_allow_gif']) ? '1' : '0');
        $this->admin->saveSetting('chat_allow_reactions', !empty($_POST['chat_allow_reactions']) ? '1' : '0');

        $_SESSION['_vf_acp_flash'] = 'Zapisano ustawienia modułu czatu na żywo.';
        View::redirect('/admin?tab=chat');
    }

    public function clearHistory(): void
    {
        $user = $this->auth->currentMember();
        $chatPerms = $this->permissions->chatPermissions($user);
        if (!$user || (!$this->permissions->canAccessAcpModule($user, 'chat') && !$chatPerms['can_clear']) || !Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Wymagane uprawnienia do czyszczenia historii czatu.');
        }

        $this->chat->clearAll();
        $this->chat->logClearHistory((int) $user['id'], (string) $user['username']);
        $_SESSION['_vf_acp_flash'] = 'Wyczyszczono całą historię wiadomości czatu na żywo.';
        View::redirect('/admin?tab=chat');
    }

    /** @return array<string, mixed> */
    public function formatMessagePayload(array $row, ?array $viewer): array
    {
        $memberId = (int) $row['member_id'];
        $username = (string) $row['username'];
        $slug = (string) ($row['slug'] ?? strtolower($username));
        $chatPerms = $this->permissions->chatPermissions($viewer);
        $isOwn = $viewer && (int) $viewer['id'] === $memberId;
        $canTarget = $viewer ? $this->permissions->canTargetChatMember($viewer, $memberId) : false;

        $attUrl = View::safeMediaUrl($row['attachment_url'] ?? null);
        $rawBodyHtml = (string) $row['body_html'];
        $bodyHtml = $rawBodyHtml;
        if ($this->customEmojis !== null) {
            $bodyHtml = View::renderCustomEmojis($bodyHtml, $this->customEmojis->listActive());
        }

        $mentionsViewer = false;
        if ($viewer !== null && !$isOwn) {
            $viewerName = trim((string) ($viewer['username'] ?? ''));
            if ($viewerName !== '') {
                $replyName = trim((string) ($row['reply_to_username'] ?? ''));
                if ($replyName !== '' && mb_strtolower($replyName) === mb_strtolower($viewerName)) {
                    $mentionsViewer = true;
                } else {
                    $plainBody = html_entity_decode(strip_tags($bodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (preg_match('/(?<![A-Za-z0-9_])@' . preg_quote($viewerName, '/') . '(?![A-Za-z0-9_.-])/iu', $plainBody)) {
                        $mentionsViewer = true;
                    }
                }
            }
        }

        $isAction = (int) ($row['is_action'] ?? 0) === 1;
        $editedAt = !empty($row['edited_at']) ? (int) $row['edited_at'] : null;

        return [
            'id'                => (int) $row['id'],
            'member_id'         => $memberId,
            'username'          => $username,
            'profile_url'       => View::url('/member/' . $memberId . '-' . urlencode($slug)),
            'avatar_url'        => View::safeMediaUrl($row['avatar_url'] ?? null),
            'formatted_html'    => View::formatUsername(
                $username,
                $row['group_color'] ?? null,
                $row['group_prefix'] ?? null,
                $row['group_suffix'] ?? null,
                $row['group_name'] ?? null
            ),
            'body_html'         => $bodyHtml,
            'plain_text'        => ChatRepository::htmlToPlainText($rawBodyHtml, $isAction),
            'attachment_url'    => ($attUrl !== null && $attUrl !== '') ? $attUrl : null,
            'is_action'         => $isAction,
            'is_pinned'         => (int) ($row['is_pinned'] ?? 0) === 1,
            'reply_to_username' => $row['reply_to_username'] !== null ? (string) $row['reply_to_username'] : null,
            'reply_to_html'     => !empty($row['reply_to_html']) ? (string) $row['reply_to_html'] : null,
            'mentions_viewer'   => $mentionsViewer,
            'edited_at'         => $editedAt,
            'edited_by'         => !empty($row['edited_by']) ? (string) $row['edited_by'] : null,
            'edited_relative'   => $editedAt ? View::formatRelativeTime($editedAt) : null,
            'created_at'        => (int) $row['created_at'],
            'relative_time'     => View::formatRelativeTime((int) $row['created_at']),
            'reactions'         => $row['reactions'] ?? [],
            'can_edit'          => $isOwn ? $chatPerms['can_edit_own'] : ($chatPerms['can_edit_any'] && $canTarget),
            'can_delete'        => $isOwn ? $chatPerms['can_delete_own'] : ($chatPerms['can_delete_any'] && $canTarget),
            'can_pin'           => $chatPerms['can_pin'],
        ];
    }
}
