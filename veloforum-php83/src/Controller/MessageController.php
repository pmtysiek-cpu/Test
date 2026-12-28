<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\CustomEmojiRepository;
use VeloForum\Repository\MemberRepository;
use VeloForum\Repository\MessageRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\PresenceRepository;
use VeloForum\Repository\ReactionRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\HtmlSanitizer;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;

final class MessageController
{
    public function __construct(
        private readonly View $view,
        private readonly MessageRepository $messages,
        private readonly MemberRepository $members,
        private readonly NotificationRepository $notifications,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly PermissionService $permissions,
        private readonly ?PresenceRepository $presence = null,
        private readonly ?CustomEmojiRepository $customEmojis = null,
        private readonly ?ReactionRepository $reactions = null
    ) {
    }

    /** @return array<int, array<string, mixed>> */
    private function reactionDefinitions(): array
    {
        if ($this->reactions === null) {
            return [];
        }
        try {
            $defs = $this->reactions->allDefinitions();
            foreach ($defs as &$d) {
                $d['color_hex'] = View::reactionColorHex($d);
                $d['icon_html'] = View::renderReactionIcon($d, 16);
            }
            unset($d);
            return $defs;
        } catch (\Throwable) {
            return [];
        }
    }

    public function compose(array $params = []): void
    {
        $routeTarget = isset($params['id']) ? trim((string) $params['id']) : '';
        $this->index($routeTarget !== '' ? $routeTarget : null, true);
    }

    public function index(?string $routeTarget = null, bool $forceCompose = false): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }

        $memberId = (int) $user['id'];
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'messages', null, null);
        }

        $activeConvId = (int) ($_GET['c'] ?? 0);
        $rawTarget = trim((string) (
            $routeTarget
            ?? $_GET['compose']
            ?? $_GET['to']
            ?? $_GET['recipient']
            ?? $_GET['member']
            ?? ''
        ));
        $composeMode = strtolower(trim((string) ($_GET['mode'] ?? ''))) === 'group' ? 'group' : 'dm';

        $composeRequested = $forceCompose
            || $rawTarget !== ''
            || $composeMode === 'group'
            || (($_GET['new'] ?? '') === '1')
            || isset($_GET['compose']);

        $composeRecipient = null;
        $composeWarning = '';
        if ($rawTarget !== '') {
            $target = null;
            if (ctype_digit($rawTarget) && (int) $rawTarget > 0) {
                $target = $this->members->findProfileById((int) $rawTarget);
            } else {
                $matches = $this->members->findByUsernames([$rawTarget]);
                if ($matches !== []) {
                    $target = $this->members->findProfileById((int) $matches[0]['id']);
                }
            }

            if ($target === null) {
                $composeWarning = 'Nie znaleziono wskazanego odbiorcy. Wyszukaj użytkownika poniżej.';
            } elseif ((int) $target['id'] === $memberId) {
                $composeWarning = 'Nie możesz wysłać prywatnej wiadomości do samego siebie.';
            } elseif ((int) ($target['is_banned'] ?? 0) === 1) {
                $composeWarning = 'Wybrany użytkownik ma zablokowane konto i nie może odbierać wiadomości.';
            } else {
                $composeRecipient = $target;
            }
        }

        if ($composeRequested) {
            $activeConvId = 0;
        }

        $explicitConvSelected = (($_GET['c'] ?? '') !== '') || $composeRequested;
        $forceList = (($_GET['list'] ?? '') === '1');

        $conversations = $this->messages->listConversationsForMember($memberId, 50);

        $activeConversation = null;
        $threadMessages = [];
        $messageReactions = [];
        $pinnedMessages = [];
        $reactionDefs = $this->reactionDefinitions();
        if ($activeConvId > 0) {
            $activeConversation = $this->messages->findConversationForMember($activeConvId, $memberId);
            if ($activeConversation !== null) {
                $this->messages->markConversationRead($activeConvId, $memberId);
                $threadMessages = $this->messages->messagesInConversation($activeConvId, 0, 100);
                $msgIds = array_map(static fn (array $m): int => (int) $m['id'], $threadMessages);
                $messageReactions = $this->messages->reactionsForMessages($msgIds, $memberId, $reactionDefs);
                $pinnedMessages = $this->messages->listPinnedMessages($activeConvId);
                foreach ($conversations as &$cItem) {
                    if ((int) $cItem['id'] === $activeConvId) {
                        $cItem['is_unread'] = false;
                    }
                }
                unset($cItem);
            }
        }

        $existingConvWithRecipient = null;
        if ($composeRecipient !== null && $composeMode === 'dm') {
            $targetId = (int) $composeRecipient['id'];
            foreach ($conversations as $cRow) {
                if (empty($cRow['is_group']) && (int) ($cRow['peer_id'] ?? 0) === $targetId) {
                    $existingConvWithRecipient = $cRow;
                    break;
                }
            }
        }

        $showCompose = $composeRequested;
        $mobileThreadOpen = ($activeConversation !== null || $composeRequested) && !$forceList;

        $pmError = (string) ($_SESSION['_vf_pm_error'] ?? '');
        unset($_SESSION['_vf_pm_error']);
        if ($pmError === '' && $composeWarning !== '') {
            $pmError = $composeWarning;
        }
        $pmSuccess = (string) ($_SESSION['_vf_pm_success'] ?? '');
        unset($_SESSION['_vf_pm_success']);

        $this->view->render('messages', [
            'pageTitle'                 => $composeMode === 'group'
                ? 'Nowa grupa — Messenger'
                : ($composeRecipient !== null ? 'Nowa wiadomość do ' . (string) $composeRecipient['username'] : 'Messenger'),
            'conversations'             => $conversations,
            'activeConversation'        => $activeConversation,
            'threadMessages'            => $threadMessages,
            'messageReactions'          => $messageReactions,
            'pinnedMessages'            => $pinnedMessages,
            'reactionDefs'              => $reactionDefs,
            'pmReactionEmojis'          => MessageRepository::ALLOWED_REACTIONS,
            'composeRecipient'          => $composeRecipient,
            'composeMode'               => $composeMode,
            'existingConvWithRecipient' => $existingConvWithRecipient,
            'showCompose'               => $showCompose,
            'mobileThreadOpen'          => $mobileThreadOpen,
            'pmError'                   => $pmError,
            'pmSuccess'                 => $pmSuccess,
            'currentUser'               => $user,
            'canAccessModCp'            => $this->permissions->canAccessModCp($user),
            'unreadCount'               => $this->notifications->unreadCount($memberId),
            'unreadMessagesCount'       => $this->messages->unreadCountForMember($memberId),
            'seo'                       => $this->seo->build([
                'title'  => 'Messenger — VeloForum',
                'path'   => '/messages',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
    }

    private function checkPmRateLimit(int $memberId): ?string
    {
        $now = time();
        $window = 300;
        $maxAllowed = 20;
        $bucket = $_SESSION['_vf_pm_rate_' . $memberId] ?? [];
        if (!is_array($bucket)) {
            $bucket = [];
        }
        $bucket = array_values(array_filter($bucket, static fn ($ts): bool => is_int($ts) && ($now - $ts) < $window));
        if (count($bucket) >= $maxAllowed) {
            $_SESSION['_vf_pm_rate_' . $memberId] = $bucket;
            return 'Przekroczono limit wysyłania wiadomości prywatnych (maks. 20 / 5 min). Odczekaj chwilę.';
        }
        $bucket[] = $now;
        $_SESSION['_vf_pm_rate_' . $memberId] = $bucket;
        return null;
    }

    public function send(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Zablokowane konto lub IP nie może wysyłać wiadomości.');
        }

        $senderId = (int) $user['id'];
        $isGroupMode = (string) ($_POST['is_group'] ?? '0') === '1';

        $rateErr = $this->checkPmRateLimit($senderId);
        if ($rateErr !== null) {
            $this->auth->logSecurityEvent('spam_blocked', $senderId, (string) $user['username'], 'Przekroczony limit wysyłania wiadomości prywatnych.');
            $_SESSION['_vf_pm_error'] = $rateErr;
            View::redirect($isGroupMode ? '/messages/compose?mode=group' : '/messages/compose');
        }

        $subject = mb_substr(trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['subject'] ?? ''))), 0, 140);
        $rawBody = mb_substr(trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['content'] ?? ''))), 0, 4000);
        $cleanHtml = HtmlSanitizer::sanitizeSubmittedContent($rawBody);

        if ($isGroupMode) {
            $rawIds = $_POST['recipient_ids'] ?? [];
            if (!is_array($rawIds)) {
                $rawIds = [$rawIds];
            }
            $validIds = [];
            foreach (array_slice($rawIds, 0, 25) as $ridRaw) {
                $rid = (int) $ridRaw;
                if ($rid <= 0 || $rid === $senderId || in_array($rid, $validIds, true)) {
                    continue;
                }
                $profile = $this->members->findProfileById($rid);
                if ($profile && (int) ($profile['is_banned'] ?? 0) === 0) {
                    $validIds[] = $rid;
                }
            }

            if ($validIds === []) {
                $_SESSION['_vf_pm_error'] = 'Dodaj co najmniej jednego aktywnego uczestnika do grupy.';
                View::redirect('/messages/compose?mode=group');
            }
            if ($subject === '') {
                $_SESSION['_vf_pm_error'] = 'Podaj nazwę grupy w Messengerze.';
                View::redirect('/messages/compose?mode=group');
            }
            if ($cleanHtml === '') {
                $_SESSION['_vf_pm_error'] = 'Wpisz pierwszą wiadomość powitalną dla grupy.';
                View::redirect('/messages/compose?mode=group');
            }

            $convId = $this->messages->createGroupConversation(
                $senderId,
                (string) $user['username'],
                $validIds,
                $subject,
                $cleanHtml
            );

            foreach ($validIds as $rid) {
                $this->notifications->create(
                    $rid,
                    $senderId,
                    (string) $user['username'],
                    'message',
                    null,
                    null,
                    "{$user['username']} dodał(a) Cię do grupy „{$subject}” w Messengerze.",
                    ['target_url' => '/messages?c=' . $convId]
                );
            }

            View::redirect('/messages?c=' . $convId);
        }

        $recipientId = (int) ($_POST['recipient_id'] ?? 0);
        $recipientUsername = trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['recipient_username'] ?? '')));

        $recipient = null;
        if ($recipientId > 0) {
            $recipient = $this->members->findProfileById($recipientId);
        } elseif ($recipientUsername !== '') {
            $matches = $this->members->findByUsernames([$recipientUsername]);
            if ($matches !== []) {
                $recipient = $this->members->findProfileById((int) $matches[0]['id']);
            }
        }

        if (!$recipient || (int) $recipient['id'] === $senderId || (int) ($recipient['is_banned'] ?? 0) === 1) {
            $_SESSION['_vf_pm_error'] = 'Wybierz poprawnego odbiorcę wiadomości (innego aktywnego członka społeczności).';
            View::redirect('/messages/compose');
        }

        if ($cleanHtml === '') {
            $_SESSION['_vf_pm_error'] = 'Treść wiadomości nie może być pusta.';
            View::redirect('/messages/compose/' . (int) $recipient['id']);
        }

        $convId = $this->messages->createConversation(
            $senderId,
            (string) $user['username'],
            (int) $recipient['id'],
            $subject,
            $cleanHtml
        );

        View::redirect('/messages?c=' . $convId);
    }

    public function addMember(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Zablokowane konto nie może zapraszać do grup.');
        }

        $convId = (int) ($params['id'] ?? 0);
        $memberId = (int) $user['id'];
        $conv = $this->messages->findConversationForMember($convId, $memberId);
        if (!$conv) {
            $_SESSION['_vf_pm_error'] = 'Nie znaleziono konwersacji lub brak dostępu.';
            View::redirect('/messages');
        }
        if (empty($conv['is_group'])) {
            $_SESSION['_vf_pm_error'] = 'Dodawanie kolejnych uczestników jest dostępne w czatach grupowych.';
            View::redirect('/messages?c=' . $convId);
        }

        $targetId = (int) ($_POST['member_id'] ?? 0);
        $targetUsername = trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['member_username'] ?? '')));
        $target = null;
        if ($targetId > 0) {
            $target = $this->members->findProfileById($targetId);
        } elseif ($targetUsername !== '') {
            $matches = $this->members->findByUsernames([$targetUsername]);
            if ($matches !== []) {
                $target = $this->members->findProfileById((int) $matches[0]['id']);
            }
        }

        if (!$target || (int) ($target['is_banned'] ?? 0) === 1) {
            $_SESSION['_vf_pm_error'] = 'Nie znaleziono aktywnego użytkownika do dodania.';
            View::redirect('/messages?c=' . $convId);
        }

        $existingIds = array_map(static fn (array $p): int => (int) $p['id'], (array) ($conv['participants'] ?? []));
        if (in_array((int) $target['id'], $existingIds, true)) {
            $_SESSION['_vf_pm_error'] = 'Ten użytkownik należy już do tej grupy.';
            View::redirect('/messages?c=' . $convId);
        }
        if (count($existingIds) >= 25) {
            $_SESSION['_vf_pm_error'] = 'Grupa osiągnęła maksymalny limit 25 uczestników.';
            View::redirect('/messages?c=' . $convId);
        }

        if ($this->messages->addParticipant($convId, (int) $target['id'])) {
            $groupTitle = (string) ($conv['subject'] ?? 'Grupa');
            $this->notifications->create(
                (int) $target['id'],
                $memberId,
                (string) $user['username'],
                'message',
                null,
                null,
                "{$user['username']} dodał(a) Cię do grupy „{$groupTitle}” w Messengerze.",
                ['target_url' => '/messages?c=' . $convId]
            );
            $_SESSION['_vf_pm_success'] = 'Dodano ' . (string) $target['username'] . ' do grupy.';
        }

        View::redirect('/messages?c=' . $convId);
    }

    public function reply(array $params): void
    {
        $user = $this->auth->currentMember();
        $wantsJson = $this->wantsJsonResponse();

        if (!$user) {
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => 'Wymagane logowanie.'], 401);
            }
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => 'Nieprawidłowy token CSRF.'], 403);
            }
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => 'Konto lub adres IP jest zablokowany.'], 403);
            }
            http_response_code(403);
            exit('Zablokowane konto nie może odpowiadać w konwersacjach.');
        }

        $convId = (int) ($params['id'] ?? 0);
        $memberId = (int) $user['id'];
        $rateErr = $this->checkPmRateLimit($memberId);
        if ($rateErr !== null) {
            $this->auth->logSecurityEvent('spam_blocked', $memberId, (string) $user['username'], 'Przekroczony limit odpowiedzi w wiadomościach prywatnych.');
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => $rateErr], 429);
            }
            $_SESSION['_vf_pm_error'] = $rateErr;
            View::redirect('/messages?c=' . $convId);
        }

        $conv = $this->messages->findConversationForMember($convId, $memberId);
        if (!$conv) {
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => 'Konwersacja nie istnieje lub brak dostępu.'], 404);
            }
            $this->view->renderError(404, 'Nie znaleziono konwersacji', 'Ta rozmowa prywatna nie istnieje lub nie jesteś jej uczestnikiem.', [
                'errorArea'   => 'Messenger',
                'currentUser' => $user,
            ]);
        }

        $rawBody = mb_substr(trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['content'] ?? ''))), 0, 4000);
        $cleanHtml = HtmlSanitizer::sanitizeSubmittedContent($rawBody);
        if ($cleanHtml === '') {
            if ($wantsJson) {
                $this->jsonResponse(['ok' => false, 'error' => 'Wiadomość nie może być pusta.'], 422);
            }
            View::redirect('/messages?c=' . $convId);
        }

        $msgId = $this->messages->addReply($convId, $memberId, (string) $user['username'], $cleanHtml);

        if ($wantsJson) {
            $newMsgs = $this->messages->messagesInConversation($convId, max(0, $msgId - 1), 10);
            $created = null;
            foreach ($newMsgs as $m) {
                if ((int) $m['id'] === $msgId) {
                    $created = $this->serializeMessage($m, $memberId, []);
                    break;
                }
            }
            $this->jsonResponse([
                'ok'                    => true,
                'message'               => $created,
                'unread_messages_count' => $this->messages->unreadCountForMember($memberId),
            ]);
        }

        View::redirect('/messages?c=' . $convId);
    }

    public function apiReact(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            $this->jsonResponse(['ok' => false, 'error' => 'Wymagane logowanie.'], 401);
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Sesja wygasła — odświeżono token, spróbuj ponownie.',
                'csrf_token' => Csrf::token(),
            ], 403);
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            $this->jsonResponse(['ok' => false, 'error' => 'Konto lub adres IP jest zablokowany.'], 403);
        }

        $memberId = (int) $user['id'];
        $msgId = (int) ($_POST['message_id'] ?? 0);
        $reactionKey = trim((string) ($_POST['reaction_code'] ?? $_POST['code'] ?? $_POST['emoji'] ?? $_POST['reaction_id'] ?? ''));

        if ($msgId <= 0 || $reactionKey === '') {
            $this->jsonResponse(['ok' => false, 'error' => 'Nieprawidłowa reakcja.'], 422);
        }

        $msgRow = $this->messages->findMessageById($msgId);
        if (!$msgRow) {
            $this->jsonResponse(['ok' => false, 'error' => 'Wiadomość nie istnieje.'], 404);
        }

        $conv = $this->messages->findConversationForMember((int) $msgRow['conversation_id'], $memberId);
        if (!$conv) {
            $this->jsonResponse(['ok' => false, 'error' => 'Brak dostępu do tej konwersacji.'], 403);
        }

        if ((int) ($msgRow['sender_id'] ?? 0) === $memberId) {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Nie możesz reagować na własne wiadomości.',
                'csrf_token' => Csrf::token(),
            ], 403);
        }

        $reactionDefs = $this->reactionDefinitions();
        try {
            $res = $this->messages->toggleMessageReaction($msgId, $memberId, $reactionKey, $reactionDefs);
        } catch (\Throwable) {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Nie udało się zapisać reakcji w bazie danych.',
                'csrf_token' => Csrf::token(),
            ], 500);
        }

        if (($res['action'] ?? '') === 'invalid') {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Wybrana reakcja nie jest dostępna.',
                'csrf_token' => Csrf::token(),
            ], 422);
        }

        $this->jsonResponse([
            'ok'         => true,
            'action'     => $res['action'],
            'message_id' => $msgId,
            'reactions'  => $res['reactions'],
            'csrf_token' => Csrf::token(),
        ]);
    }

    public function apiTogglePin(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            $this->jsonResponse(['ok' => false, 'error' => 'Wymagane logowanie.'], 401);
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Sesja wygasła — odświeżono token, spróbuj ponownie.',
                'csrf_token' => Csrf::token(),
            ], 403);
        }
        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            $this->jsonResponse(['ok' => false, 'error' => 'Konto lub adres IP jest zablokowany.'], 403);
        }

        $memberId = (int) $user['id'];
        $msgId = (int) ($_POST['message_id'] ?? 0);
        if ($msgId <= 0) {
            $this->jsonResponse(['ok' => false, 'error' => 'Nieprawidłowa wiadomość.'], 422);
        }

        $msgRow = $this->messages->findMessageById($msgId);
        if (!$msgRow) {
            $this->jsonResponse(['ok' => false, 'error' => 'Wiadomość nie istnieje.'], 404);
        }

        $convId = (int) $msgRow['conversation_id'];
        $conv = $this->messages->findConversationForMember($convId, $memberId);
        if (!$conv) {
            $this->jsonResponse(['ok' => false, 'error' => 'Brak dostępu do tej konwersacji.'], 403);
        }

        try {
            $res = $this->messages->toggleMessagePin($msgId, $memberId);
        } catch (\Throwable) {
            $this->jsonResponse([
                'ok'         => false,
                'error'      => 'Nie udało się zmienić przypięcia wiadomości.',
                'csrf_token' => Csrf::token(),
            ], 500);
        }

        if (($res['action'] ?? '') === 'missing') {
            $this->jsonResponse(['ok' => false, 'error' => 'Wiadomość nie istnieje.'], 404);
        }

        $pinnedList = $this->messages->listPinnedMessages($convId);
        $this->jsonResponse([
            'ok'              => true,
            'action'          => $res['action'],
            'message_id'      => $msgId,
            'is_pinned'       => (bool) $res['is_pinned'],
            'pinned_messages' => $pinnedList,
            'csrf_token'      => Csrf::token(),
        ]);
    }

    public function leave(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }

        $convId = (int) ($params['id'] ?? 0);
        if ($convId > 0) {
            $wasGroup = $this->messages->leaveConversation($convId, (int) $user['id']);
            $_SESSION['_vf_pm_success'] = $wasGroup
                ? 'Opuszczono grupę w Messengerze.'
                : 'Opuszczono rozmowę.';
        }
        View::redirect('/messages');
    }

    public function apiLive(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $memberId = (int) $user['id'];
        $convId = (int) ($_GET['c'] ?? 0);
        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));

        $newMessages = [];
        $activeConvId = 0;
        $peerLastReadAt = 0;
        $reactionsMap = [];
        $pinnedMessages = [];
        $reactionDefs = $this->reactionDefinitions();
        if ($convId > 0) {
            $conv = $this->messages->findConversationForMember($convId, $memberId);
            if ($conv !== null) {
                $activeConvId = $convId;
                $peerLastReadAt = (int) ($conv['peer_last_read_at'] ?? 0);
                $this->messages->markConversationRead($convId, $memberId);
                $rows = $this->messages->messagesInConversation($convId, $afterId, 50);
                $recentAll = $this->messages->messagesInConversation($convId, 0, 100);
                $recentIds = array_map(static fn (array $m): int => (int) $m['id'], $recentAll);
                $reactionsMap = $this->messages->reactionsForMessages($recentIds, $memberId, $reactionDefs);
                $pinnedMessages = $this->messages->listPinnedMessages($convId);
                foreach ($rows as $m) {
                    $mid = (int) $m['id'];
                    $newMessages[] = $this->serializeMessage($m, $memberId, $reactionsMap[$mid] ?? []);
                }
            }
        }

        $conversations = $this->messages->listConversationsForMember($memberId, 40);
        $convPayload = [];
        foreach ($conversations as $c) {
            $convPayload[] = [
                'id'                => (int) $c['id'],
                'subject'           => (string) $c['subject'],
                'is_group'          => !empty($c['is_group']),
                'participant_count' => (int) ($c['participant_count'] ?? 2),
                'last_snippet'      => (string) $c['last_snippet'],
                'last_message_at'   => (int) $c['last_message_at'],
                'relative_time'     => View::formatRelativeTime((int) $c['last_message_at']),
                'is_unread'         => (bool) $c['is_unread'] && (int) $c['id'] !== $activeConvId,
                'peer_id'           => $c['peer_id'],
                'peer_username'     => (string) $c['peer_username'],
                'peer_color'        => $c['peer_color'],
                'peer_prefix'       => (string) $c['peer_prefix'],
                'peer_suffix'       => (string) $c['peer_suffix'],
                'peer_group'        => $c['peer_group'],
                'peer_online'       => !empty($c['is_group'])
                    ? ((int) ($c['online_count'] ?? 0) > 0)
                    : View::isOnline($c['peer_last_activity_at'] !== null ? (int) $c['peer_last_activity_at'] : null),
            ];
        }

        echo json_encode([
            'ok'                     => true,
            'unread_messages_count'  => $this->messages->unreadCountForMember($memberId),
            'active_conversation_id' => $activeConvId,
            'peer_last_read_at'      => $peerLastReadAt,
            'new_messages'           => $newMessages,
            'message_reactions'      => $reactionsMap,
            'pinned_messages'        => $pinnedMessages,
            'conversations'          => $convPayload,
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * @param array<int, array<string, mixed>> $reactions
     * @return array<string, mixed>
     */
    private function serializeMessage(array $m, int $viewerId, array $reactions = []): array
    {
        $senderId = (int) ($m['sender_id'] ?? 0);
        $contentHtml = HtmlSanitizer::formatMessengerHtml((string) ($m['content_html'] ?? ''));
        if ($this->customEmojis !== null) {
            $contentHtml = View::renderCustomEmojis($contentHtml, $this->customEmojis->listActive());
        }
        return [
            'id'             => (int) $m['id'],
            'sender_id'      => $senderId,
            'sender_name'    => (string) ($m['sender_name'] ?? 'Użytkownik'),
            'sender_slug'    => (string) ($m['sender_slug'] ?? 'user'),
            'sender_avatar'  => $m['sender_avatar'] ?: null,
            'sender_color'   => $m['sender_color'] ?: null,
            'sender_prefix'  => (string) ($m['sender_prefix'] ?? ''),
            'sender_suffix'  => (string) ($m['sender_suffix'] ?? ''),
            'sender_group'   => $m['sender_group'] ?: null,
            'is_mine'        => $senderId === $viewerId,
            'is_pinned'      => !empty($m['pinned_at']),
            'pinned_at'      => !empty($m['pinned_at']) ? (int) $m['pinned_at'] : null,
            'pinned_by_name' => (string) ($m['pinned_by_name'] ?? ''),
            'content_html'   => $contentHtml,
            'created_at'     => (int) ($m['created_at'] ?? time()),
            'relative_time'  => View::formatRelativeTime((int) ($m['created_at'] ?? time())),
            'reactions'      => $reactions,
        ];
    }

    private function wantsJsonResponse(): bool
    {
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        $xhr = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        return str_contains($accept, 'application/json') || $xhr === 'fetch' || $xhr === 'xmlhttprequest';
    }

    private function jsonResponse(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
