<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AchievementRepository;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ChallengeRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\ModRepository;
use VeloForum\Repository\ModTemplateRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\OnlineTimeRepository;
use VeloForum\Repository\PresenceRepository;
use VeloForum\Repository\ReactionRepository;
use VeloForum\Repository\TopicRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\ForumTreeService;
use VeloForum\Service\HtmlSanitizer;
use VeloForum\Service\MentionService;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;
use VeloForum\Service\UploadService;

final class TopicController
{
    public function __construct(
        private readonly View $view,
        private readonly ForumRepository $forums,
        private readonly TopicRepository $topics,
        private readonly ReactionRepository $reactions,
        private readonly NotificationRepository $notifications,
        private readonly ForumTreeService $tree,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly MentionService $mentions,
        private readonly PermissionService $permissions,
        private readonly AdminRepository $admin,
        private readonly ?ModRepository $mod = null,
        private readonly ?PresenceRepository $presence = null,
        private readonly ?UploadService $uploads = null,
        private readonly string $publicRoot = '',
        private readonly ?AchievementRepository $achievements = null,
        private readonly ?ChallengeRepository $challenges = null,
        private readonly ?ModTemplateRepository $modTemplates = null,
        private readonly ?OnlineTimeRepository $onlineTime = null
    ) {
    }

    public function show(array $params): void
    {
        $topicId = (int) ($params['id'] ?? 0);
        $topic = $this->topics->findById($topicId);
        $user = $this->auth->currentMember();
        if (!$topic) {
            $this->view->renderError(
                404,
                'Temat nie został znaleziony',
                'Wskazany wątek nie istnieje, został przeniesiony lub usunięty.',
                ['errorArea' => 'Tematy', 'currentUser' => $user]
            );
        }

        $forumId = (int) $topic['forum_id'];
        $forumPerms = $this->permissions->forForum($user, $forumId);
        if (!$forumPerms['can_view'] || !$forumPerms['can_read']) {
            $this->view->renderError(
                403,
                'Brak dostępu do tego wątku',
                'Twoja grupa nie posiada uprawnień do odczytu tematów w tym dziale.',
                ['errorArea' => 'Uprawnienia wątku', 'currentUser' => $user]
            );
        }

        if ((int) $topic['is_approved'] === 0 && !$forumPerms['can_moderate']) {
            $this->view->renderError(
                403,
                'Temat oczekuje na moderację',
                'Ten temat został przesłany do kolejki akceptacji i pojawi się publicznie po zatwierdzeniu przez moderatora.',
                ['errorArea' => 'Kolejka moderacji', 'currentUser' => $user]
            );
        }

        $this->topics->incrementViews($topicId);
        if (!isset($_SESSION['_vf_topic_reads']) || !is_array($_SESSION['_vf_topic_reads'])) {
            $_SESSION['_vf_topic_reads'] = [];
        }
        $_SESSION['_vf_topic_reads'][$topicId] = time();
        if ($user !== null && (int) ($user['id'] ?? 0) > 0) {
            $this->topics->recordTopicRead($topicId, (int) $user['id']);
        }
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'topic', $topicId, $forumId);
        }
        $perPage = 20;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $totalPosts = $this->topics->countPostsInTopic($topicId);
        $totalPages = max(1, (int) ceil($totalPosts / $perPage));
        $posts = $this->topics->postsInTopic($topicId, $page, $perPage);
        $allForums = $this->forums->allOrdered();
        $breadcrumbs = $this->tree->buildBreadcrumbs($allForums, $forumId);
        $forumAncestorIds = array_values(array_unique(array_merge(
            [$forumId],
            array_map(static fn (array $b): int => (int) ($b['id'] ?? 0), $breadcrumbs)
        )));
        $eligibleModTemplates = $this->modTemplates !== null
            ? $this->modTemplates->eligibleForMemberAndForum($user, $forumAncestorIds)
            : [];
        $topicFlash = $_SESSION['_vf_topic_flash'] ?? null;
        unset($_SESSION['_vf_topic_flash']);

        $postIds = array_map(static fn (array $p): int => (int) $p['id'], $posts);
        $authorIds = array_values(array_unique(array_filter(
            array_map(static fn (array $p): int => (int) ($p['author_id'] ?? 0), $posts),
            static fn (int $id): bool => $id > 0
        )));
        $solvedByAuthor = $this->topics->solvedCountsForAuthors($authorIds);
        $topicParticipants = $this->topics->participantsInTopic($topicId, 10);

        $localModAuthorIds = [];
        $checkedAuthors = [];
        foreach ($posts as $pRow) {
            $aid = (int) ($pRow['author_id'] ?? 0);
            if ($aid <= 0 || isset($checkedAuthors[$aid])) {
                continue;
            }
            $checkedAuthors[$aid] = true;
            $pseudoMember = [
                'id'                  => $aid,
                'primary_group_id'    => (int) ($pRow['member_primary_group_id'] ?? 3),
                'secondary_group_ids' => $pRow['member_secondary_group_ids'] ?? '[]',
                'is_admin'            => (int) ($pRow['member_is_admin'] ?? 0),
                'is_moderator'        => (int) ($pRow['member_is_moderator'] ?? 0),
                'is_banned'           => 0,
            ];
            if ($this->permissions->forForum($pseudoMember, $forumId)['can_moderate']) {
                $localModAuthorIds[$aid] = true;
            }
        }

        $authorSecondaryGroups = [];
        $allGroupsIndexed = [];
        foreach ($this->admin->listGroups() as $gRow) {
            $gid = (int) ($gRow['id'] ?? 0);
            if ($gid > 0) {
                $allGroupsIndexed[$gid] = $gRow;
            }
        }
        foreach ($posts as $pRow) {
            $aid = (int) ($pRow['author_id'] ?? 0);
            if ($aid <= 0 || isset($authorSecondaryGroups[$aid])) {
                continue;
            }
            $primaryGid = (int) ($pRow['member_primary_group_id'] ?? 0);
            $rawSec = $pRow['member_secondary_group_ids'] ?? '';
            $secIds = [];
            if (is_string($rawSec) && trim($rawSec) !== '') {
                $decoded = json_decode($rawSec, true);
                if (is_array($decoded)) {
                    $secIds = array_map('intval', $decoded);
                } else {
                    $secIds = array_map('intval', explode(',', $rawSec));
                }
            } elseif (is_array($rawSec)) {
                $secIds = array_map('intval', $rawSec);
            }
            $secList = [];
            foreach (array_unique($secIds) as $sgId) {
                if ($sgId > 0 && $sgId !== $primaryGid && isset($allGroupsIndexed[$sgId])) {
                    $secList[] = $allGroupsIndexed[$sgId];
                }
            }
            $authorSecondaryGroups[$aid] = $secList;
        }

        $reactionDefs = $this->reactions->allDefinitions();
        $postReactions = $this->reactions->forPosts($postIds, $user ? (int) $user['id'] : null);
        $postAttachments = $this->topics->attachmentsForPosts($postIds);
        $achievementsByAuthor = $this->achievements !== null ? $this->achievements->unlockedForMembers($authorIds) : [];
        $onlineTimeByAuthor = $this->onlineTime !== null ? $this->onlineTime->totalsForMembers($authorIds) : [];
        $topicPresence = $this->presence !== null
            ? $this->presence->activeSnapshot($topicId, 1200, 16)
            : ['topic_members' => [], 'topic_guests_count' => 0];
        $poll = $this->topics->pollForTopic($topicId, $user ? (int) $user['id'] : null);
        $tags = $this->topics->tagsForTopic($topicId);
        $isBookmarked = $user ? $this->topics->isBookmarked($topicId, (int) $user['id']) : false;
        $adjacentTopics = $this->topics->adjacentTopics(
            $forumId,
            $topicId,
            (int) ($topic['is_pinned'] ?? 0),
            (int) ($topic['last_post_at'] ?? 0)
        );

        $firstText = isset($posts[0]) ? strip_tags((string) $posts[0]['content_html']) : $topic['title'];
        $canonicalPath = "/topic/{$topic['id']}-{$topic['slug']}" . ($page > 1 ? "?page={$page}" : '');

        $this->view->render('topic', [
            'pageTitle'            => $topic['title'],
            'topic'                => $topic,
            'posts'                => $posts,
            'adjacentTopics'       => $adjacentTopics,
            'postAttachments'      => $postAttachments,
            'achievementsByAuthor' => $achievementsByAuthor,
            'topicPresence'        => $topicPresence,
            'topicReaders'         => $this->topics->listTopicReaders($topicId, 60),
            'solvedByAuthor'       => $solvedByAuthor,
            'topicParticipants'     => $topicParticipants,
            'localModAuthorIds'     => $localModAuthorIds,
            'authorSecondaryGroups' => $authorSecondaryGroups,
            'onlineTimeByAuthor'    => $onlineTimeByAuthor,
            'forumPerms'        => $forumPerms,
            'modNotePerms'      => $this->permissions->modNotePermissions($user, !empty($forumPerms['can_moderate'])),
            'categoryModGroups' => $this->permissions->categoryModeratorGroups($forumId),
            'isFollowing'       => $user ? $this->topics->isFollowing($topicId, (int) $user['id']) : false,
            'followCount'       => $this->topics->followCount($topicId),
            'breadcrumbs'       => $breadcrumbs,
            'page'              => $page,
            'perPage'           => $perPage,
            'totalPosts'        => $totalPosts,
            'totalPages'        => $totalPages,
            'reactionDefs'      => $reactionDefs,
            'postReactions'     => $postReactions,
            'poll'              => $poll,
            'tags'              => $tags,
            'prefixes'             => $this->admin->listPrefixes(),
            'profileFields'        => $this->admin->listProfileFields(),
            'allForums'            => $allForums,
            'eligibleModTemplates' => $eligibleModTemplates,
            'topicFlash'           => is_string($topicFlash) ? $topicFlash : null,
            'isBookmarked'         => $isBookmarked,
            'queuedNotice'      => ($_GET['queued'] ?? '') === '1',
            'currentUser'       => $user,
            'canAccessModCp'    => $this->permissions->canAccessModCp($user),
            'unreadCount'       => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'               => $this->seo->build([
                'title'       => $topic['title'] . ' — VeloForum',
                'description' => $firstText,
                'path'        => $canonicalPath,
                'og_type'     => 'article',
                'json_ld'     => [
                    $this->seo->breadcrumbJsonLd($breadcrumbs),
                    $this->seo->topicJsonLd($topic, $posts),
                ],
            ]),
        ]);
    }

    public function create(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user || (int) ($user['can_post'] ?? 0) !== 1) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został tymczasowo zablokowany przez administratora.');
        }

        $forumId = (int) ($params['id'] ?? 0);
        $forum = $this->forums->findById($forumId);
        $forumPerms = $this->permissions->forForum($user, $forumId);
        if (
            !$forum
            || (int) $forum['is_category'] === 1
            || !$forumPerms['can_view']
            || !$forumPerms['can_read']
            || !$forumPerms['can_create_topic']
            || ((int) ($forum['is_locked'] ?? 0) === 1 && !$forumPerms['can_moderate'])
        ) {
            http_response_code(403);
            exit('Nie masz uprawnień do zakładania tematów w tym dziale.');
        }

        $title = HtmlSanitizer::stripBidiAndControlChars(trim((string) ($_POST['title'] ?? '')));
        $body = trim((string) ($_POST['content'] ?? ''));

        if ($title === '' || mb_strlen($title) > 250 || $body === '') {
            View::redirect("/forum/{$forumId}");
        }

        $settings = $this->admin->settings();
        $title = View::applyWordFilter($title, $settings, false);
        $sanitized = HtmlSanitizer::sanitizeSubmittedContent($body);
        $sanitized = View::applyWordFilter($sanitized, $settings, true);
        $mentionResult = $this->mentions->process($sanitized);
        $isApproved = ((int) ($forum['require_approval'] ?? 0) === 0) || $forumPerms['can_moderate'];
        $prefixId = (int) ($_POST['prefix_id'] ?? 0);

        $topicId = $this->topics->createTopic(
            $forumId,
            (int) $user['id'],
            (string) $user['username'],
            $title,
            $mentionResult['html'],
            $this->auth->clientIp(),
            $isApproved,
            $prefixId > 0 ? $prefixId : null
        );
        $this->auth->recordMemberIpHistory((int) $user['id'], $this->auth->clientIp(), 'post');

        $tagsRaw = trim((string) ($_POST['tags'] ?? ''));
        if ($tagsRaw !== '') {
            $tagList = preg_split('/[,;]+/', $tagsRaw) ?: [];
            $this->topics->saveTags($topicId, $tagList);
        }

        if ((int) ($forum['allow_polls'] ?? 1) === 1 && $forumPerms['can_create_polls']) {
            $pollQuestion = trim((string) ($_POST['poll_question'] ?? ''));
            $pollOptionsRaw = trim((string) ($_POST['poll_options'] ?? ''));
            if ($pollQuestion !== '' && $pollOptionsRaw !== '') {
                $opts = preg_split('/\R+/', $pollOptionsRaw) ?: [];
                $this->topics->createPollForTopic($topicId, $pollQuestion, $opts);
            }
        }

        $topic = $this->topics->findById($topicId);
        $firstPostId = (int) ($topic['first_post_id'] ?? 0);
        if (
            $firstPostId > 0
            && $this->uploads !== null
            && $this->publicRoot !== ''
            && isset($_FILES['attachments'])
            && is_array($_FILES['attachments'])
        ) {
            $savedFiles = $this->uploads->uploadPostAttachments($_FILES['attachments'], (int) $user['id'], $this->publicRoot);
            if ($savedFiles !== []) {
                $this->topics->saveAttachments($firstPostId, $topicId, (int) $user['id'], $savedFiles);
            }
        }
        $notifiedIds = [(int) $user['id'] => true];

        if ($firstPostId > 0 && $mentionResult['mentionedMembers'] !== []) {
            $ids = array_map(static fn (array $m): int => (int) $m['id'], $mentionResult['mentionedMembers']);
            $this->topics->saveMentions($firstPostId, $ids);
            if ($isApproved) {
                foreach ($mentionResult['mentionedMembers'] as $mentioned) {
                    $mid = (int) $mentioned['id'];
                    if (isset($notifiedIds[$mid])) {
                        continue;
                    }
                    $notifiedIds[$mid] = true;
                    $this->notifications->create(
                        $mid,
                        (int) $user['id'],
                        (string) $user['username'],
                        'mention',
                        $topicId,
                        $firstPostId,
                        "{$user['username']} wspomniał(a) o Tobie w temacie „{$title}”."
                    );
                }
            }
        }

        if ($isApproved) {
            foreach ($this->forums->followerIds($forumId) as $followerId) {
                if (isset($notifiedIds[$followerId])) {
                    continue;
                }
                $notifiedIds[$followerId] = true;
                $this->notifications->create(
                    $followerId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'system',
                    $topicId,
                    $firstPostId ?: null,
                    "{$user['username']} utworzył(a) nowy temat „{$title}” w obserwowanym dziale."
                );
            }
        }

        if ($this->challenges !== null) {
            $this->challenges->recordAction((int) $user['id'], 'create_topic', 1);
        }

        if (!$isApproved) {
            View::redirect("/forum/{$forumId}?queued=1");
        }

        View::redirect("/topic/{$topicId}");
    }

    public function reply(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user || (int) ($user['can_post'] ?? 0) !== 1) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został tymczasowo zablokowany przez administratora.');
        }

        $topicId = (int) ($params['id'] ?? 0);
        $topic = $this->topics->findById($topicId);
        if (!$topic) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }

        $forumId = (int) $topic['forum_id'];
        $forumPerms = $this->permissions->forForum($user, $forumId);
        $isLocked = (int) $topic['is_locked'] === 1 || (int) ($topic['forum_is_locked'] ?? 0) === 1;
        if (!$forumPerms['can_view'] || !$forumPerms['can_read'] || !$forumPerms['can_reply'] || ($isLocked && !$forumPerms['can_moderate'])) {
            http_response_code(403);
            exit('Brak uprawnień do odpowiedzi lub temat/dział jest zamknięty.');
        }

        $body = trim((string) ($_POST['content'] ?? ''));
        if ($body === '') {
            View::redirect("/topic/{$topicId}");
        }

        $settings = $this->admin->settings();
        $sanitized = HtmlSanitizer::sanitizeSubmittedContent($body);
        $sanitized = View::applyWordFilter($sanitized, $settings, true);
        $mentionResult = $this->mentions->process($sanitized);
        $isApproved = ((int) ($topic['forum_require_approval'] ?? 0) === 0) || $forumPerms['can_moderate'];

        $postId = $this->topics->addReply(
            $topicId,
            $forumId,
            (int) $user['id'],
            (string) $user['username'],
            $mentionResult['html'],
            $this->auth->clientIp(),
            $isApproved
        );
        $this->auth->recordMemberIpHistory((int) $user['id'], $this->auth->clientIp(), 'post');

        if (
            $postId > 0
            && $this->uploads !== null
            && $this->publicRoot !== ''
            && isset($_FILES['attachments'])
            && is_array($_FILES['attachments'])
        ) {
            $savedFiles = $this->uploads->uploadPostAttachments($_FILES['attachments'], (int) $user['id'], $this->publicRoot);
            if ($savedFiles !== []) {
                $this->topics->saveAttachments($postId, $topicId, (int) $user['id'], $savedFiles);
            }
        }

        $notifiedIds = [(int) $user['id'] => true];
        if ($isApproved && !empty($topic['author_id'])) {
            $authorId = (int) $topic['author_id'];
            if (!isset($notifiedIds[$authorId])) {
                $this->notifications->create(
                    $authorId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'reply',
                    $topicId,
                    $postId,
                    "{$user['username']} odpowiedział(a) w Twoim temacie „{$topic['title']}”."
                );
                $notifiedIds[$authorId] = true;
            }
        }

        if ($mentionResult['mentionedMembers'] !== []) {
            $ids = array_map(static fn (array $m): int => (int) $m['id'], $mentionResult['mentionedMembers']);
            $this->topics->saveMentions($postId, $ids);
            if ($isApproved) {
                foreach ($mentionResult['mentionedMembers'] as $mentioned) {
                    $mid = (int) $mentioned['id'];
                    if (isset($notifiedIds[$mid])) {
                        continue;
                    }
                    $notifiedIds[$mid] = true;
                    $this->notifications->create(
                        $mid,
                        (int) $user['id'],
                        (string) $user['username'],
                        'mention',
                        $topicId,
                        $postId,
                        "{$user['username']} wspomniał(a) o Tobie w odpowiedzi w temacie „{$topic['title']}”."
                    );
                }
            }
        }

        if ($isApproved) {
            foreach ($this->topics->followerIds($topicId) as $followerId) {
                if (isset($notifiedIds[$followerId])) {
                    continue;
                }
                $notifiedIds[$followerId] = true;
                $this->notifications->create(
                    $followerId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'reply',
                    $topicId,
                    $postId,
                    "Nowa odpowiedź użytkownika {$user['username']} w obserwowanym temacie „{$topic['title']}”."
                );
            }
        }

        if ($this->challenges !== null) {
            $this->challenges->recordAction((int) $user['id'], 'post_reply', 1);
        }

        if (!$isApproved) {
            View::redirect("/topic/{$topicId}?queued=1");
        }

        View::redirect("/topic/{$topicId}#post-{$postId}");
    }

    public function react(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został zablokowany.');
        }

        $postId = (int) ($params['id'] ?? 0);
        $reactionId = (int) ($_POST['reaction_id'] ?? 0);
        $post = $this->topics->findPostById($postId);
        if (!$post) {
            http_response_code(404);
            exit('Post nie istnieje.');
        }

        $topicForReact = $this->topics->findById((int) $post['topic_id']);
        if (!$topicForReact) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }
        $reactPerms = $this->permissions->forForum($user, (int) $topicForReact['forum_id']);
        if (empty($reactPerms['can_view']) || empty($reactPerms['can_read'])) {
            http_response_code(403);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => false, 'error' => 'Brak uprawnień do tego działu.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            exit('Brak uprawnień do tego działu.');
        }

        if ((int) ($post['author_id'] ?? 0) === (int) $user['id']) {
            http_response_code(403);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => false, 'error' => 'Nie możesz reagować na własne posty.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            View::redirect('/topic/' . (int) $post['topic_id'] . '#post-' . $postId);
        }

        $quotaErr = $this->permissions->checkDailyReactionQuota($user, 'post', $postId);
        if ($quotaErr !== null) {
            http_response_code(429);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'ok'          => false,
                    'error'       => $quotaErr['error'],
                    'daily_limit' => $quotaErr['limit'],
                    'daily_used'  => $quotaErr['used'],
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
            $_SESSION['_vf_flash'] = $quotaErr['error'];
            View::redirect('/topic/' . (int) $post['topic_id'] . '#post-' . $postId);
        }

        $outcome = $this->reactions->toggle($postId, (int) $user['id'], $reactionId);
        $createdNotificationId = null;
        if ($outcome['action'] !== 'removed') {
            if ($this->challenges !== null) {
                $this->challenges->recordAction((int) $user['id'], 'give_reaction', 1);
            }
            if ($outcome['post_author_id'] !== null) {
                $createdNotificationId = $this->notifications->create(
                    (int) $outcome['post_author_id'],
                    (int) $user['id'],
                    (string) $user['username'],
                    'reaction',
                    (int) $post['topic_id'],
                    $postId,
                    "{$user['username']} zareagował(a) „{$outcome['reaction_label']}” na Twój post.",
                    [
                        'reaction_code'     => $outcome['reaction_code'] ?? null,
                        'reaction_emoji'    => $outcome['reaction_emoji'] ?? null,
                        'reaction_label'    => $outcome['reaction_label'] ?? null,
                        'reaction_icon_url' => $outcome['reaction_icon_url'] ?? null,
                    ]
                );
            }
        }

        $acceptsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if ($acceptsJson) {
            $fresh = $this->reactions->forPosts([$postId], (int) $user['id']);
            $postData = $fresh[$postId] ?? ['counts' => [], 'user_reaction' => null];
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'ok'                => true,
                'post_id'           => $postId,
                'action'            => $outcome['action'],
                'user_reaction'     => $postData['user_reaction'],
                'counts'            => $postData['counts'],
                'author_id'         => $outcome['post_author_id'],
                'author_reputation' => $outcome['author_reputation'] ?? null,
                'reaction_label'    => $outcome['reaction_label'] ?? null,
                'points'            => $outcome['points'] ?? 0,
                'notification_id'   => $createdNotificationId,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        View::redirect("/topic/{$post['topic_id']}#post-{$postId}");
    }

    public function editPost(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został zablokowany.');
        }

        $postId = (int) ($params['id'] ?? 0);
        $post = $this->topics->findPostById($postId);
        if (!$post) {
            http_response_code(404);
            exit('Post nie istnieje.');
        }

        $topic = $this->topics->findById((int) $post['topic_id']);
        $forumPerms = $topic ? $this->permissions->forForum($user, (int) $topic['forum_id']) : ['can_moderate' => false, 'can_edit_own' => false];
        $isOwner = (int) $post['author_id'] === (int) $user['id'] && !empty($forumPerms['can_edit_own']);
        $isMod = !empty($forumPerms['can_moderate']);
        if (!$isOwner && !$isMod) {
            http_response_code(403);
            exit('Brak uprawnień do edycji tego posta.');
        }

        $body = trim((string) ($_POST['content'] ?? ''));
        if ($body !== '') {
            $settings = $this->admin->settings();
            $sanitized = HtmlSanitizer::sanitizeSubmittedContent($body);
            $sanitized = View::applyWordFilter($sanitized, $settings, true);
            $mentionResult = $this->mentions->process($sanitized);
            $this->topics->updatePost($postId, $mentionResult['html'], (string) $user['username']);
            $ids = array_map(static fn (array $m): int => (int) $m['id'], $mentionResult['mentionedMembers']);
            $this->topics->saveMentions($postId, $ids);
        }

        if (
            $this->uploads !== null
            && $this->publicRoot !== ''
            && isset($_FILES['attachments'])
            && is_array($_FILES['attachments'])
        ) {
            $savedFiles = $this->uploads->uploadPostAttachments($_FILES['attachments'], (int) $user['id'], $this->publicRoot);
            if ($savedFiles !== []) {
                $this->topics->saveAttachments($postId, (int) $post['topic_id'], (int) $user['id'], $savedFiles);
            }
        }

        View::redirect("/topic/{$post['topic_id']}#post-{$postId}");
    }

    public function editTopic(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został zablokowany.');
        }

        $topicId = (int) ($params['id'] ?? 0);
        $topic = $this->topics->findById($topicId);
        if (!$topic) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }

        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        $isOwner = (int) ($topic['author_id'] ?? 0) === (int) $user['id'] && !empty($forumPerms['can_edit_own']);
        $isMod = !empty($forumPerms['can_moderate']);
        if (!$isOwner && !$isMod) {
            http_response_code(403);
            exit('Brak uprawnień do edycji tego tematu.');
        }

        $title = trim((string) ($_POST['title'] ?? ''));
        $prefixId = (int) ($_POST['prefix_id'] ?? 0);
        if ($title !== '' && mb_strlen($title) <= 250) {
            $this->topics->updateTopicMeta($topicId, $title, $prefixId > 0 ? $prefixId : null);
        }

        if (array_key_exists('tags', $_POST)) {
            $tagsRaw = trim((string) $_POST['tags']);
            $tagList = $tagsRaw !== '' ? (preg_split('/[,;]+/', $tagsRaw) ?: []) : [];
            $this->topics->saveTags($topicId, $tagList);
        }

        View::redirect("/topic/{$topicId}");
    }

    public function deletePost(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }

        $postId = (int) ($params['id'] ?? 0);
        $post = $this->topics->findPostById($postId);
        if (!$post) {
            http_response_code(404);
            exit('Post nie istnieje.');
        }

        $topic = $this->topics->findById((int) $post['topic_id']);
        $forumPerms = $topic ? $this->permissions->forForum($user, (int) $topic['forum_id']) : ['can_moderate' => false];
        if (empty($forumPerms['can_moderate']) || (int) ($post['is_first_post'] ?? 0) === 1) {
            http_response_code(403);
            exit('Brak uprawnień do usunięcia tego posta.');
        }

        if ($this->uploads !== null && $this->publicRoot !== '') {
            $atts = $this->topics->attachmentsForPosts([$postId]);
            foreach ($atts[$postId] ?? [] as $att) {
                $this->uploads->removeLocalFile($this->publicRoot, (string) ($att['stored_path'] ?? ''));
            }
        }
        $this->topics->deletePost($postId);
        View::redirect("/topic/{$post['topic_id']}");
    }

    public function saveModNote(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }

        $postId = (int) ($params['id'] ?? 0);
        $post = $this->topics->findPostById($postId);
        if (!$post) {
            http_response_code(404);
            exit('Post nie istnieje.');
        }

        $topic = $this->topics->findById((int) $post['topic_id']);
        $forumPerms = $topic ? $this->permissions->forForum($user, (int) $topic['forum_id']) : ['can_moderate' => false];
        $modNotePerms = $this->permissions->modNotePermissions($user, !empty($forumPerms['can_moderate']));

        $rawNote = trim((string) ($_POST['mod_note'] ?? ''));
        $rawType = strtolower(trim((string) ($_POST['mod_note_type'] ?? 'warning')));
        $noteType = in_array($rawType, ['info', 'warning', 'danger', 'success', 'rule'], true) ? $rawType : 'warning';
        $clear = !empty($_POST['clear_note']);
        $finalNote = $clear ? '' : $rawNote;
        $hasExistingNote = trim((string) ($post['mod_note'] ?? '')) !== '';

        if ($finalNote === '') {
            if (!$modNotePerms['can_delete']) {
                http_response_code(403);
                exit('Brak uprawnień do usuwania notatek moderatorskich.');
            }
        } elseif ($hasExistingNote) {
            if (!$modNotePerms['can_edit']) {
                http_response_code(403);
                exit('Brak uprawnień do edycji istniejącej notatki moderatorskiej.');
            }
        } else {
            if (!$modNotePerms['can_add']) {
                http_response_code(403);
                exit('Brak uprawnień do dodawania notatek moderatorskich.');
            }
        }

        $this->topics->updatePostModNote(
            $postId,
            $finalNote !== '' ? $finalNote : null,
            (int) $user['id'],
            (string) $user['username'],
            $noteType
        );

        if ($this->mod !== null) {
            $typeLabel = View::modNoteMeta($noteType)['short'];
            $detail = $finalNote === ''
                ? "Usunięto notatkę moderatora przy poście #{$postId}."
                : "[{$typeLabel}] Notatka moderatora przy poście #{$postId}: " . mb_substr($finalNote, 0, 120);
            $this->mod->logAction(
                (int) $user['id'],
                (string) $user['username'],
                $finalNote === '' ? 'mod_note_clear' : 'mod_note_set',
                'post',
                $postId,
                $detail
            );
        }

        View::redirect("/topic/{$post['topic_id']}#post-{$postId}");
    }

    public function togglePin(array $params): void
    {
        $topicId = (int) ($params['id'] ?? 0);
        $this->requireForumModeratorCsrf($topicId);
        $this->topics->togglePin($topicId);
        $redirect = trim((string) ($_POST['redirect'] ?? ''));
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            View::redirect($redirect);
        }
        View::redirect("/topic/{$topicId}");
    }

    public function toggleFeature(array $params): void
    {
        $topicId = (int) ($params['id'] ?? 0);
        $this->requireForumModeratorCsrf($topicId);
        $this->topics->toggleFeatured($topicId);
        $redirect = trim((string) ($_POST['redirect'] ?? ''));
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            View::redirect($redirect);
        }
        View::redirect("/topic/{$topicId}");
    }

    public function toggleLock(array $params): void
    {
        $topicId = (int) ($params['id'] ?? 0);
        $this->requireForumModeratorCsrf($topicId);
        $this->topics->toggleLock($topicId);
        $redirect = trim((string) ($_POST['redirect'] ?? ''));
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            View::redirect($redirect);
        }
        View::redirect("/topic/{$topicId}");
    }

    public function votePoll(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        $topicId = (int) ($params['id'] ?? 0);
        $optionId = (int) ($_POST['option_id'] ?? 0);
        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        if (!$topic) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }
        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        if (empty($forumPerms['can_view']) || empty($forumPerms['can_read'])) {
            http_response_code(403);
            exit('Brak uprawnień do głosowania w tym dziale.');
        }
        if ($optionId > 0) {
            $this->topics->votePoll($topicId, $optionId, (int) $user['id']);
        }
        View::redirect("/topic/{$topicId}");
    }

    public function toggleBestAnswer(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        $topicId = (int) ($params['id'] ?? 0);
        $postId = (int) ($_POST['post_id'] ?? 0);
        $topic = $this->topics->findById($topicId);
        if ($topic && (int) ($topic['forum_allow_best_answer'] ?? 1) === 1) {
            $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
            $isOwner = (int) $topic['author_id'] === (int) $user['id'];
            if ($isOwner || $forumPerms['can_moderate']) {
                $next = ((int) ($topic['best_answer_post_id'] ?? 0) === $postId) ? null : $postId;
                $this->topics->setBestAnswer($topicId, $next);
            }
        }
        View::redirect("/topic/{$topicId}#post-{$postId}");
    }

    public function toggleBookmark(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        $topicId = (int) ($params['id'] ?? 0);
        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        if (!$topic) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }
        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        if (empty($forumPerms['can_view']) || empty($forumPerms['can_read'])) {
            http_response_code(403);
            exit('Brak uprawnień do tego działu.');
        }
        $this->topics->toggleBookmark($topicId, (int) $user['id']);
        View::redirect("/topic/{$topicId}");
    }

    public function toggleFollow(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        $topicId = (int) ($params['id'] ?? 0);
        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        if (!$topic) {
            http_response_code(404);
            exit('Temat nie istnieje.');
        }
        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        if (empty($forumPerms['can_view']) || empty($forumPerms['can_read'])) {
            http_response_code(403);
            exit('Brak uprawnień do tego działu.');
        }
        $this->topics->toggleFollow($topicId, (int) $user['id']);
        View::redirect("/topic/{$topicId}");
    }

    public function reactors(array $params): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $postId = (int) ($params['id'] ?? 0);
        $post = $postId > 0 ? $this->topics->findPostById($postId) : null;
        if (!$post) {
            http_response_code(404);
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $topic = $this->topics->findById((int) $post['topic_id']);
        $user = $this->auth->currentMember();
        if (!$topic) {
            http_response_code(404);
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        if (empty($forumPerms['can_view']) || empty($forumPerms['can_read'])) {
            http_response_code(403);
            echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
            return;
        }
        $items = $this->reactions->reactorsForPost($postId);
        foreach ($items as &$it) {
            $it['formatted_html'] = View::formatUsername(
                (string) ($it['username'] ?? 'Użytkownik'),
                $it['group_color'] ?? null,
                $it['group_prefix'] ?? null,
                $it['group_suffix'] ?? null,
                $it['group_name'] ?? null
            );
        }
        unset($it);
        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function downloadAttachment(array $params): void
    {
        $attId = (int) ($params['id'] ?? 0);
        $att = $attId > 0 ? $this->topics->findAttachmentById($attId) : null;
        if (!$att) {
            http_response_code(404);
            exit('Załącznik nie został znaleziony.');
        }

        $user = $this->auth->currentMember();
        $forumPerms = $this->permissions->forForum($user, (int) $att['forum_id']);
        if (!$forumPerms['can_view'] || !$forumPerms['can_read']) {
            http_response_code(403);
            exit('Brak uprawnień do pobrania tego załącznika.');
        }

        $relPath = str_replace(['..', '\\'], '', (string) $att['stored_path']);
        $publicBase = rtrim($this->publicRoot, '/\\');
        $fullPath = false;

        if (str_starts_with($relPath, 'storage/attachments/') || str_starts_with($relPath, '/storage/attachments/')) {
            $appRoot = dirname($publicBase);
            $storageRoot = realpath($appRoot . '/storage/attachments');
            $candidate = realpath($appRoot . '/' . ltrim($relPath, '/'));
            if (
                $storageRoot !== false
                && $candidate !== false
                && str_starts_with($candidate, $storageRoot . DIRECTORY_SEPARATOR)
                && is_file($candidate)
            ) {
                $fullPath = $candidate;
            }
        } else {
            $uploadsRoot = realpath($publicBase . '/uploads');
            $candidate = realpath($publicBase . $relPath);
            if (
                $uploadsRoot !== false
                && $candidate !== false
                && str_starts_with($candidate, $uploadsRoot . DIRECTORY_SEPARATOR)
                && is_file($candidate)
            ) {
                $fullPath = $candidate;
            }
        }

        if ($fullPath === false) {
            $this->view->renderError(404, 'Brak pliku załącznika', 'Plik załącznika nie istnieje na serwerze.', ['currentUser' => $user]);
        }

        $this->topics->incrementAttachmentDownload($attId);
        $safeInlineImageMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/avif'];
        $rawMime = strtolower(trim((string) ($att['mime_type'] ?? '')));
        $isSafeInlineImage = (int) ($att['is_image'] ?? 0) === 1 && in_array($rawMime, $safeInlineImageMimes, true);
        $forceDownload = ($_GET['download'] ?? '') === '1';
        $serveMime = $isSafeInlineImage && !$forceDownload ? $rawMime : 'application/octet-stream';
        $disposition = ($isSafeInlineImage && !$forceDownload) ? 'inline' : 'attachment';
        $origName = preg_replace('/[\x00-\x1F\x7F"\\\\\/]+/', '_', (string) ($att['original_name'] ?: 'zalacznik')) ?: 'zalacznik';

        header('Content-Type: ' . $serveMime);
        header('Content-Length: ' . (string) filesize($fullPath));
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');
        header('X-Content-Type-Options: nosniff');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        header('Content-Disposition: ' . $disposition . '; filename="' . $origName . '"');
        readfile($fullPath);
        exit;
    }

    public function deleteAttachment(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }

        $attId = (int) ($params['id'] ?? 0);
        $att = $attId > 0 ? $this->topics->findAttachmentById($attId) : null;
        if (!$att) {
            http_response_code(404);
            exit('Załącznik nie istnieje.');
        }

        $forumPerms = $this->permissions->forForum($user, (int) $att['forum_id']);
        $post = $this->topics->findPostById((int) $att['post_id']);
        $uid = (int) $user['id'];
        $isUploader = (int) ($att['uploader_id'] ?? 0) === $uid;
        $isPostAuthor = $post && (int) ($post['author_id'] ?? 0) === $uid;
        $isOwner = ($isUploader || $isPostAuthor) && (!empty($forumPerms['can_edit_own']) || $isUploader);
        $isMod = !empty($forumPerms['can_moderate']);
        if (!$isOwner && !$isMod) {
            http_response_code(403);
            exit('Brak uprawnień do usunięcia załącznika.');
        }

        if ($this->uploads !== null && $this->publicRoot !== '') {
            $this->uploads->removeLocalFile($this->publicRoot, (string) $att['stored_path']);
        }
        $this->topics->deleteAttachment($attId);
        if (($_POST['redirect_to'] ?? '') === 'my-attachments') {
            View::redirect('/my-attachments?deleted=1');
        }
        View::redirect('/topic/' . (int) $att['topic_id'] . '#post-' . (int) $att['post_id']);
    }

    public function bulkDeleteMyAttachments(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }

        $rawIds = $_POST['attachment_ids'] ?? [];
        if (!is_array($rawIds)) {
            $rawIds = [];
        }
        $cleanIds = array_slice(
            array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn (int $id): bool => $id > 0))),
            0,
            50
        );

        $uid = (int) $user['id'];
        $deletedCount = 0;
        foreach ($cleanIds as $attId) {
            $att = $this->topics->findAttachmentById($attId);
            if (!$att) {
                continue;
            }
            $forumPerms = $this->permissions->forForum($user, (int) $att['forum_id']);
            $post = $this->topics->findPostById((int) $att['post_id']);
            $isUploader = (int) ($att['uploader_id'] ?? 0) === $uid;
            $isPostAuthor = $post && (int) ($post['author_id'] ?? 0) === $uid;
            $isOwner = ($isUploader || $isPostAuthor) && (!empty($forumPerms['can_edit_own']) || $isUploader);
            $isMod = !empty($forumPerms['can_moderate']);
            if (!$isOwner && !$isMod) {
                continue;
            }
            if ($this->uploads !== null && $this->publicRoot !== '') {
                $this->uploads->removeLocalFile($this->publicRoot, (string) $att['stored_path']);
            }
            $this->topics->deleteAttachment($attId);
            $deletedCount++;
        }

        View::redirect('/my-attachments?deleted=' . $deletedCount);
    }

    public function applyModTemplate(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user || (int) ($user['is_banned'] ?? 0) === 1) {
            View::redirect('/login');
        }
        if (array_key_exists('email_verified', $user) && (int) $user['email_verified'] === 0) {
            http_response_code(403);
            exit('Wymagane jest potwierdzenie adresu e-mail przed użyciem szablonów moderacyjnych.');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            exit('Twój adres IP został tymczasowo zablokowany przez administratora.');
        }

        // Ograniczenie częstotliwości użycia szablonów (maks. 10 na 60 sekund w sesji)
        $now = time();
        $recentHits = is_array($_SESSION['_vf_modtpl_rl'] ?? null) ? $_SESSION['_vf_modtpl_rl'] : [];
        $recentHits = array_values(array_filter($recentHits, static fn ($ts): bool => is_int($ts) && ($now - $ts) < 60));
        if (count($recentHits) >= 10) {
            $_SESSION['_vf_topic_flash'] = 'Przekroczono limit użycia szablonów moderacyjnych (maks. 10 na minutę). Odczekaj chwilę.';
            View::redirect('/topic/' . (int) ($params['id'] ?? 0));
        }

        $topicId = (int) ($params['id'] ?? 0);
        $templateId = (int) ($_POST['template_id'] ?? 0);
        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        $template = ($this->modTemplates !== null && $templateId > 0) ? $this->modTemplates->findById($templateId) : null;
        if (!$topic || !$template) {
            http_response_code(404);
            exit('Nie znaleziono wskazanego tematu lub szablonu moderacyjnego.');
        }

        $forumId = (int) $topic['forum_id'];
        $allForums = $this->forums->allOrdered();
        $breadcrumbs = $this->tree->buildBreadcrumbs($allForums, $forumId);
        $forumAncestorIds = array_values(array_unique(array_merge(
            [$forumId],
            array_map(static fn (array $b): int => (int) ($b['id'] ?? 0), $breadcrumbs)
        )));

        if (!$this->modTemplates->canMemberUse($user, $template, $forumAncestorIds)) {
            http_response_code(403);
            exit('Twoja grupa lub ten dział nie ma dostępu do wybranego szablonu moderacyjnego.');
        }

        $recentHits[] = $now;
        $_SESSION['_vf_modtpl_rl'] = $recentHits;

        $forumName = (string) ($topic['forum_name'] ?? 'Forum');
        $resolvedHtml = ModTemplateRepository::renderHtml((string) ($template['content_html'] ?? ''), [
            'topic_title'    => (string) ($topic['title'] ?? ''),
            'topic_author'   => (string) ($topic['author_name'] ?? 'Użytkownik'),
            'moderator_name' => (string) ($user['username'] ?? 'Moderator'),
            'forum_name'     => $forumName,
            'date'           => date('d.m.Y'),
        ]);

        $executedActions = [];
        $newPostId = 0;

        if (trim(strip_tags($resolvedHtml)) !== '' || preg_match('/<(img|iframe|video|hr)\b/i', $resolvedHtml)) {
            $cleanResolved = HtmlSanitizer::clean($resolvedHtml);
            $mentionResult = $this->mentions->process($cleanResolved);
            $finalHtml = HtmlSanitizer::clean($mentionResult['html']);
            $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $newPostId = $this->topics->addReply(
                $topicId,
                $forumId,
                (int) $user['id'],
                (string) $user['username'],
                $finalHtml,
                $ipAddress,
                true
            );
            $executedActions[] = 'dodano odpowiedź';
            if ($newPostId > 0 && $mentionResult['mentionedMembers'] !== []) {
                $ids = array_map(static fn (array $m): int => (int) $m['id'], $mentionResult['mentionedMembers']);
                $this->topics->saveMentions($newPostId, $ids);
            }
            $topicAuthorId = (int) ($topic['author_id'] ?? 0);
            if ($topicAuthorId > 0 && $topicAuthorId !== (int) $user['id']) {
                $this->notifications->create(
                    $topicAuthorId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'reply',
                    $topicId,
                    $newPostId > 0 ? $newPostId : null,
                    "{$user['username']} zastosował(a) szablon moderacyjny „{$template['title']}” w Twoim temacie „{$topic['title']}”."
                );
            }
        }

        $lockAction = (string) ($template['lock_action'] ?? 'none');
        $isCurrentlyLocked = (int) ($topic['is_locked'] ?? 0) === 1;
        if ($lockAction === 'lock' && !$isCurrentlyLocked) {
            $this->topics->toggleLock($topicId);
            $executedActions[] = 'zamknięto temat';
        } elseif ($lockAction === 'unlock' && $isCurrentlyLocked) {
            $this->topics->toggleLock($topicId);
            $executedActions[] = 'otwarto temat';
        }

        $pinAction = (string) ($template['pin_action'] ?? 'none');
        $isCurrentlyPinned = (int) ($topic['is_pinned'] ?? 0) === 1;
        if ($pinAction === 'pin' && !$isCurrentlyPinned) {
            $this->topics->togglePin($topicId);
            $executedActions[] = 'przypięto temat';
        } elseif ($pinAction === 'unpin' && $isCurrentlyPinned) {
            $this->topics->togglePin($topicId);
            $executedActions[] = 'odpięto temat';
        }

        $titlePrefix = trim((string) ($template['title_prefix'] ?? ''));
        $titleSuffix = trim((string) ($template['title_suffix'] ?? ''));
        $setPrefixId = !empty($template['set_prefix_id']) ? (int) $template['set_prefix_id'] : null;

        $nextTitle = (string) ($topic['title'] ?? '');
        $metaChanged = false;
        if ($titlePrefix !== '' && !str_starts_with($nextTitle, $titlePrefix)) {
            $nextTitle = $titlePrefix . ' ' . $nextTitle;
            $metaChanged = true;
            $executedActions[] = "dopisek „{$titlePrefix}”";
        }
        if ($titleSuffix !== '' && !str_ends_with($nextTitle, $titleSuffix)) {
            $nextTitle = $nextTitle . ' ' . $titleSuffix;
            $metaChanged = true;
            $executedActions[] = "dopisek „{$titleSuffix}”";
        }
        $nextPrefixId = $setPrefixId !== null ? $setPrefixId : (!empty($topic['prefix_id']) ? (int) $topic['prefix_id'] : null);
        if ($setPrefixId !== null && $setPrefixId !== (int) ($topic['prefix_id'] ?? 0)) {
            $metaChanged = true;
            $executedActions[] = 'zmieniono prefiks';
        }
        if ($metaChanged) {
            $this->topics->updateTopicMeta($topicId, $nextTitle, $nextPrefixId);
        }

        $moveToForumId = !empty($template['move_to_forum_id']) ? (int) $template['move_to_forum_id'] : 0;
        if ($moveToForumId > 0 && $moveToForumId !== $forumId) {
            $targetForum = $this->forums->findById($moveToForumId);
            if ($targetForum && (int) ($targetForum['is_category'] ?? 0) === 0) {
                $this->topics->moveTopic($topicId, $moveToForumId);
                $executedActions[] = 'przeniesiono do „' . (string) $targetForum['name'] . '”';
            }
        }

        $this->modTemplates->incrementUsedCount($templateId);
        if ($this->mod !== null) {
            $summary = $executedActions !== [] ? implode(', ', $executedActions) : 'zastosowano szablon';
            $this->mod->logAction(
                (int) $user['id'],
                (string) $user['username'],
                'mod_template',
                'topic',
                $topicId,
                'Szablon „' . (string) $template['title'] . '”: ' . $summary
            );
        }

        $_SESSION['_vf_topic_flash'] = 'Zastosowano szablon moderacyjny „' . (string) $template['title'] . '”'
            . ($executedActions !== [] ? ' (' . implode(', ', $executedActions) . ').' : '.');

        View::redirect('/topic/' . $topicId . ($newPostId > 0 ? '#post-' . $newPostId : ''));
    }

    public function apiLivePosts(array $params): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $topicId = (int) ($params['id'] ?? 0);
        $afterId = max(0, (int) ($_GET['after_id'] ?? 0));
        $user = $this->auth->currentMember();

        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        if (!$topic) {
            http_response_code(404);
            echo '{"ok":false,"posts":[]}';
            return;
        }

        $forumPerms = $this->permissions->forForum($user, (int) $topic['forum_id']);
        if (empty($forumPerms['can_view']) || empty($forumPerms['can_read'])) {
            http_response_code(403);
            echo '{"ok":false,"posts":[]}';
            return;
        }

        $rows = $this->topics->postsAfterId($topicId, $afterId, 15);
        $items = [];
        foreach ($rows as $p) {
            $pid = (int) ($p['id'] ?? 0);
            $aId = (int) ($p['author_id'] ?? 0);
            $aName = (string) ($p['member_username'] ?? $p['author_name'] ?? 'Gość');
            $aSlug = (string) ($p['member_slug'] ?? strtolower($aName));
            $createdAt = (int) ($p['created_at'] ?? time());
            $items[] = [
                'id'              => $pid,
                'author_id'       => $aId,
                'author_name'     => $aName,
                'author_html'     => View::formatUsername(
                    $aName,
                    $p['group_color'] ?? null,
                    $p['group_prefix'] ?? null,
                    $p['group_suffix'] ?? null,
                    $p['group_name'] ?? null
                ),
                'author_url'      => $aId > 0 ? View::url('/member/' . $aId . '-' . urlencode($aSlug)) : null,
                'avatar_url'      => View::safeMediaUrl($p['avatar_url'] ?? null),
                'group_name'      => (string) ($p['group_name'] ?? 'Użytkownik'),
                'group_color'     => View::safeGroupColor($p['group_color'] ?? null),
                'member_posts'    => (int) ($p['member_posts'] ?? 0),
                'member_rep'      => (int) ($p['member_reputation'] ?? 0),
                'is_online'       => View::isOnline(isset($p['member_last_activity']) ? (int) $p['member_last_activity'] : null),
                'created_at'      => $createdAt,
                'created_date'    => date('d.m.Y H:i', $createdAt),
                'created_rel'     => View::formatRelativeTime($createdAt),
                'content_html'    => HtmlSanitizer::clean((string) ($p['content_html'] ?? '')),
                'permalink'       => View::url('/topic/' . $topicId . '#post-' . $pid),
            ];
        }

        echo json_encode([
            'ok'          => true,
            'posts_count' => $this->topics->countPostsInTopic($topicId),
            'posts'       => $items,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function requireForumModeratorCsrf(int $topicId): void
    {
        $user = $this->auth->currentMember();
        $topic = $this->topics->findById($topicId);
        if (!$user || !$topic || !$this->permissions->forForum($user, (int) $topic['forum_id'])['can_moderate']) {
            http_response_code(403);
            exit('Brak uprawnień moderatorskich dla tego działu.');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF lub źródło żądania.');
        }
    }
}
