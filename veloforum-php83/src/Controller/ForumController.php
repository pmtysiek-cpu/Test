<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AchievementRepository;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ChallengeRepository;
use VeloForum\Repository\ChatRepository;
use VeloForum\Repository\DonationRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\MemberRepository;
use VeloForum\Repository\MessageRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\OnlineTimeRepository;
use VeloForum\Repository\PresenceRepository;
use VeloForum\Repository\ServerRepository;
use VeloForum\Repository\StatusRepository;
use VeloForum\Repository\TopicRepository;
use VeloForum\Repository\ReactionRepository;
use VeloForum\Service\AmxBansService;
use VeloForum\Service\AuthService;
use VeloForum\Service\ForumTreeService;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;
use VeloForum\Service\SteamService;
use VeloForum\Service\UploadService;

final class ForumController
{
    public function __construct(
        private readonly View $view,
        private readonly ForumRepository $forums,
        private readonly TopicRepository $topics,
        private readonly MemberRepository $members,
        private readonly NotificationRepository $notifications,
        private readonly ForumTreeService $tree,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly ReactionRepository $reactions,
        private readonly PermissionService $permissions,
        private readonly AdminRepository $admin,
        private readonly ?PresenceRepository $presence = null,
        private readonly ?UploadService $uploads = null,
        private readonly string $publicRoot = '',
        private readonly ?MessageRepository $messages = null,
        private readonly ?AchievementRepository $achievements = null,
        private readonly ?ChatRepository $chat = null,
        private readonly ?ChallengeRepository $challenges = null,
        private readonly ?DonationRepository $donations = null,
        private readonly ?ServerRepository $servers = null,
        private readonly ?StatusRepository $statuses = null,
        private readonly ?AmxBansService $amxBans = null,
        private readonly ?OnlineTimeRepository $onlineTime = null
    ) {
    }

    public function index(): void
    {
        $user = $this->auth->currentMember();
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'home', null, null);
        }
        $flatAll = $this->forums->allOrdered();
        $flat = array_values(array_filter(
            $flatAll,
            fn (array $f): bool => $this->permissions->forForum($user, (int) $f['id'])['can_view']
        ));
        $forumModGroups = [];
        foreach ($flat as $f) {
            $fid = (int) $f['id'];
            $mods = $this->permissions->categoryModeratorGroups($fid);
            if ($mods !== []) {
                $forumModGroups[$fid] = $mods;
            }
        }

        $categories = $this->tree->buildTree($flat);
        $latestTopics = $this->filterReadableTopics($user, $this->topics->latestGlobal(24), 8);
        $featuredTopics = $this->filterReadableTopics($user, $this->topics->featuredGlobal(18), 6);
        $stats = $this->members->stats();
        $solvedTopicsCount = $this->topics->countSolvedTopics();
        $siteSettings = $this->admin->settings();
        $layout = (string) ($_GET['layout'] ?? ($siteSettings['forum_layout'] ?? 'list'));
        if (!in_array($layout, ['list', 'grid', 'compact'], true)) {
            $layout = 'list';
        }

        $readAllAt = (int) ($_SESSION['_vf_read_all_at'] ?? 0);
        $topicReads = isset($_SESSION['_vf_topic_reads']) && is_array($_SESSION['_vf_topic_reads']) ? $_SESSION['_vf_topic_reads'] : [];
        $unreadForumsMap = [];
        foreach ($flat as $fItem) {
            $fid = (int) $fItem['id'];
            $lastPostAt = (int) ($fItem['last_post_at'] ?? 0);
            $lastTopicId = (int) ($fItem['last_topic_id'] ?? 0);
            if ($lastPostAt > 0 && $lastPostAt > $readAllAt) {
                $readAt = $lastTopicId > 0 ? (int) ($topicReads[$lastTopicId] ?? 0) : 0;
                $unreadForumsMap[$fid] = $readAt < $lastPostAt;
            } else {
                $unreadForumsMap[$fid] = false;
            }
        }

        $presenceSnapshot = $this->presence !== null
            ? $this->presence->activeSnapshot(null, 1200, 24)
            : [
                'online_members'       => $this->members->onlineMembers(24, 1200),
                'online_members_count' => $this->members->countOnline(1200),
                'online_guests_count'  => 0,
            ];
        $presenceSnapshot['online_members'] = $this->sanitizeOnlineMembersForViewer(
            $user,
            $presenceSnapshot['online_members'] ?? []
        );

        $viewerId = $user ? (int) $user['id'] : null;
        $chatEnabled = ($siteSettings['chat_enabled'] ?? '1') === '1';
        $chatAllowGuests = ($siteSettings['chat_allow_guests'] ?? '1') === '1';
        $chatMessages = ($this->chat !== null && $chatEnabled && ($user !== null || $chatAllowGuests))
            ? $this->chat->recentMessages(30, 0, $viewerId)
            : [];
        $chatHasOlder = ($this->chat !== null && $chatMessages !== [])
            ? $this->chat->hasOlderThan((int) $chatMessages[0]['id'])
            : false;
        $chatPinned = ($this->chat !== null && $chatEnabled && ($user !== null || $chatAllowGuests))
            ? $this->chat->pinnedMessage($viewerId)
            : null;
        $chatLeaderboard = ($this->chat !== null && $chatEnabled && ($user !== null || $chatAllowGuests))
            ? $this->chat->leaderboardStats($viewerId)
            : null;

        if ($this->challenges !== null && $viewerId !== null && $viewerId > 0) {
            $todayVisitKey = '_vf_visit_day_' . $viewerId;
            $todayStr = date('Y-m-d');
            if (($_SESSION[$todayVisitKey] ?? '') !== $todayStr) {
                $this->challenges->recordAction($viewerId, 'visit_forum', 1);
                $_SESSION[$todayVisitKey] = $todayStr;
            }
        }
        $dailyChallenges = $this->challenges !== null ? $this->challenges->forMemberToday($viewerId) : [];
        $communityDailyStats = $this->challenges !== null ? $this->challenges->communityDailyStats() : null;
        $challengeFlash = $_SESSION['_vf_challenge_flash'] ?? null;
        unset($_SESSION['_vf_challenge_flash']);

        $chatOnlineUsers = $this->chat !== null ? $this->chat->onlineChatUsers(24) : [];
        $recentOnline24h = $this->presence !== null ? $this->presence->recentOnlineMembers(24, 60) : [];
        $gameServers = ($this->servers !== null && ($siteSettings['servers_enabled'] ?? '1') === '1')
            ? $this->servers->listAll(true)
            : [];
        $gameServerSummary = ServerRepository::summarize($gameServers);
        $statusUpdates = $this->statuses !== null ? $this->statuses->listRecent(15, $viewerId) : [];
        $statusDailyLimit = max(0, min(100, (int) (array_key_exists('status_daily_limit', $siteSettings) ? $siteSettings['status_daily_limit'] : 5)));
        $statusDailyUsed = ($this->statuses !== null && $viewerId !== null) ? $this->statuses->countTodayByMember($viewerId) : 0;

        $rawStaffContacts = json_decode((string) ($siteSettings['staff_contact_items_json'] ?? '[]'), true);
        $staffContacts = [];
        if (is_array($rawStaffContacts) && $rawStaffContacts !== []) {
            $memberIdsNeeded = [];
            foreach ($rawStaffContacts as $scRow) {
                if (is_array($scRow) && !empty($scRow['is_active']) && !empty($scRow['member_id'])) {
                    $memberIdsNeeded[] = (int) $scRow['member_id'];
                }
            }
            $staffMembersMap = $memberIdsNeeded !== [] ? $this->members->findStaffContactMembers($memberIdsNeeded) : [];
            $onlineCutoff = time() - 1200;
            foreach ($rawStaffContacts as $scRow) {
                if (!is_array($scRow) || empty($scRow['is_active'])) {
                    continue;
                }
                $mid = (int) ($scRow['member_id'] ?? 0);
                $mData = $mid > 0 ? ($staffMembersMap[$mid] ?? null) : null;
                $scRow['member'] = $mData;
                $scRow['is_online'] = $mData !== null && !empty($mData['last_activity_at']) && ((int) $mData['last_activity_at'] >= $onlineCutoff);
                $staffContacts[] = $scRow;
            }
        }

        $featuredTopicIds = array_map(static fn (array $t): int => (int) ($t['id'] ?? 0), $featuredTopics);
        $hotTopicsMap = $this->topics->hotTopicsMap($featuredTopicIds);

        $this->view->render('home', [
            'pageTitle'           => 'Strona główna społeczności',
            'categories'          => $categories,
            'forumModGroups'      => $forumModGroups,
            'featuredTopics'      => $featuredTopics,
            'hotTopicsMap'        => $hotTopicsMap,
            'latestTopics'        => $latestTopics,
            'reactionPulse'       => [],
            'totalReactions'      => $this->reactions->countAllReactions(),
            'topReputation'       => $this->members->leaderboard('reputation', 'all', 5),
            'topOnlineTime'       => $this->onlineTime !== null ? $this->onlineTime->topMembers('week', 5) : [],
            'popularTags'         => $this->topics->popularTags(10),
            'onlineMembers'       => $presenceSnapshot['online_members'],
            'onlineCount'         => (int) $presenceSnapshot['online_members_count'],
            'onlineGuestsCount'   => (int) $presenceSnapshot['online_guests_count'],
            'recentOnline24h'     => $recentOnline24h,
            'chatOnlineUsers'     => $chatOnlineUsers,
            'unreadForumsMap'     => $unreadForumsMap,
            'solvedTopicsCount'   => $solvedTopicsCount,
            'totalChatMessages'   => $chatLeaderboard !== null
                ? (int) ($chatLeaderboard['total_messages'] ?? 0)
                : ($this->chat !== null ? (int) ($this->chat->statsSummary()['messages'] ?? 0) : 0),
            'layout'              => $layout,
            'stats'               => $stats,
            'forumGroups'         => $this->admin->listGroups(),
            'chatMessages'        => $chatMessages,
            'chatHasOlder'        => $chatHasOlder,
            'chatPinned'          => $chatPinned,
            'chatLeaderboard'     => $chatLeaderboard,
            'canUseChat'          => $this->permissions->canUseChat($user),
            'canModerateChat'     => $this->permissions->canModerateChat($user),
            'chatPerms'           => $this->permissions->chatPermissions($user),
            'canManageServersAcp' => $this->permissions->canAccessAcpModule($user, 'servers'),
            'canManageChatAcp'    => $this->permissions->canAccessAcpModule($user, 'chat'),
            'canManageStaffContactAcp' => $this->permissions->canAccessAcpModule($user, 'staff_contact'),
            'isChatMuted'         => $this->permissions->isChatMuted($user),
            'dailyChallenges'     => $dailyChallenges,
            'communityDailyStats' => $communityDailyStats,
            'challengeFlash'      => $challengeFlash,
            'donationSummary'     => $this->donations ? $this->donations->monthlySummary() : ['raised' => 0.0, 'count' => 0, 'total_all_time' => 0.0],
            'gameServers'         => $gameServers,
            'gameServerSummary'   => $gameServerSummary,
            'statusUpdates'       => $statusUpdates,
            'statusDailyLimit'    => $statusDailyLimit,
            'statusDailyUsed'     => $statusDailyUsed,
            'staffContacts'       => $staffContacts,
            'currentUser'         => $user,
            'canAccessModCp'      => $this->permissions->canAccessModCp($user),
            'unreadCount'         => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'                 => $this->seo->build([
                'title'       => ($siteSettings['site_name'] ?? 'VeloForum') . ' — Nowoczesne forum dyskusjne społeczności',
                'description' => $siteSettings['site_description'] ?? 'Dołącz do dyskusji w działach tematycznych, przeglądaj wątki i wymieniaj się wiedzą ze społecznością.',
                'path'        => '/',
                'json_ld'     => [$this->seo->homeJsonLd()],
            ]),
        ]);
    }

    public function claimChallenge(): void
    {
        $user = $this->auth->currentMember();
        $acceptsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        if (!$user) {
            if ($acceptsJson) {
                http_response_code(401);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => false, 'error' => 'Zaloguj się, aby odebrać nagrodę za wyzwanie.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            if ($acceptsJson) {
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => false, 'error' => 'Nieprawidłowy token CSRF.'], JSON_UNESCAPED_UNICODE);
                return;
            }
            $this->view->renderError(403, 'Nieprawidłowy token bezpieczeństwa', 'Odśwież stronę główną i odbierz nagrodę ponownie.', ['currentUser' => $user]);
        }

        $challengeId = (int) ($_POST['challenge_id'] ?? 0);
        $res = $this->challenges !== null
            ? $this->challenges->claim((int) $user['id'], $challengeId)
            : ['ok' => false, 'error' => 'Moduł wyzwań jest niedostępny.'];

        if ($acceptsJson) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(!empty($res['ok']) ? 200 : 422);
            echo json_encode($res, JSON_UNESCAPED_UNICODE);
            return;
        }

        $_SESSION['_vf_challenge_flash'] = !empty($res['ok'])
            ? sprintf('Ukończono „%s”! +%d pkt reputacji (seria: %d dni).', (string) ($res['title'] ?? 'Wyzwanie'), (int) ($res['reward'] ?? 1), (int) ($res['streak'] ?? 1))
            : (string) ($res['error'] ?? 'Nie udało się odebrać nagrody.');
        View::redirect('/#daily-challenges');
    }

    public function show(array $params): void
    {
        $forumId = (int) ($params['id'] ?? 0);
        $forum = $this->forums->findById($forumId);
        $user = $this->auth->currentMember();
        if (!$forum) {
            $this->view->renderError(
                404,
                'Dział nie został znaleziony',
                'Wskazany dział lub kategoria nie istnieje albo został usunięty przez administrację.',
                ['errorArea' => 'Działy forum', 'currentUser' => $user]
            );
        }

        $forumPerms = $this->permissions->forForum($user, $forumId);
        if (!$forumPerms['can_view'] || !$forumPerms['can_read']) {
            $this->view->renderError(
                403,
                'Brak dostępu do tego działu',
                'Twoja grupa nie posiada uprawnień do przeglądania zawartości tego działu.',
                [
                    'errorArea'   => 'Uprawnienia działu',
                    'errorHint'   => $user ? 'Ten dział może być przeznaczony wyłącznie dla wybranych rang lub ekipy forum.' : 'Zaloguj się, aby sprawdzić czy Twoje konto ma dostęp.',
                    'currentUser' => $user,
                ]
            );
        }

        if (!empty($forum['redirect_url'])) {
            $safeRedir = View::safeMediaUrl((string) $forum['redirect_url']);
            if ($safeRedir !== null) {
                View::redirect($safeRedir);
            }
        }
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'forum', null, $forumId);
        }

        $flat = $this->forums->allOrdered();
        $breadcrumbs = $this->tree->buildBreadcrumbs($flat, $forumId);
        $visibleFlat = array_values(array_filter(
            $flat,
            fn (array $s): bool => $this->permissions->forForum($user, (int) $s['id'])['can_view']
        ));
        $subforums = $this->tree->childrenOfNode($visibleFlat, $forumId);
        $perPage = 25;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $sort = (string) ($_GET['sort'] ?? 'activity');
        if (!in_array($sort, ['activity', 'newest', 'replies', 'views'], true)) {
            $sort = 'activity';
        }
        $filter = (string) ($_GET['filter'] ?? 'all');
        if (!in_array($filter, ['all', 'solved', 'polls'], true)) {
            $filter = 'all';
        }
        $prefixFilter = max(0, (int) ($_GET['prefix'] ?? 0));
        $prefixIdArg = $prefixFilter > 0 ? $prefixFilter : null;
        $totalTopics = $this->topics->countByForum($forumId, $filter, $prefixIdArg);
        $totalPages = max(1, (int) ceil($totalTopics / $perPage));
        $topics = $this->topics->listByForum($forumId, $page, $perPage, $sort, $filter, $prefixIdArg);
        $topicIds = array_map(static fn (array $t): int => (int) $t['id'], $topics);
        $topicTags = $this->topics->tagsForTopics($topicIds);
        $topicAttachmentCounts = $this->topics->attachmentCountsForTopics($topicIds);
        $hotTopicsMap = $this->topics->hotTopicsMap($topicIds);
        $prefixes = $this->admin->listPrefixes();

        $readAllAt = (int) ($_SESSION['_vf_read_all_at'] ?? 0);
        $topicReads = isset($_SESSION['_vf_topic_reads']) && is_array($_SESSION['_vf_topic_reads']) ? $_SESSION['_vf_topic_reads'] : [];
        $unreadTopicsMap = [];
        foreach ($topics as $tpRow) {
            $tid = (int) $tpRow['id'];
            $lpAt = (int) ($tpRow['last_post_at'] ?? $tpRow['created_at'] ?? 0);
            $readAt = (int) ($topicReads[$tid] ?? 0);
            $unreadTopicsMap[$tid] = $lpAt > $readAllAt && $readAt < $lpAt;
        }
        $unreadForumsMap = [];
        foreach ($subforums as $sf) {
            $sfid = (int) $sf['id'];
            $sfLp = (int) ($sf['last_post_at'] ?? 0);
            $sfTid = (int) ($sf['last_topic_id'] ?? 0);
            $sfReadAt = $sfTid > 0 ? (int) ($topicReads[$sfTid] ?? 0) : 0;
            $unreadForumsMap[$sfid] = $sfLp > 0 && $sfLp > $readAllAt && $sfReadAt < $sfLp;
        }

        $canonicalPath = "/forum/{$forum['id']}-{$forum['slug']}" . ($page > 1 ? "?page={$page}" : '');

        $this->view->render('forum', [
            'pageTitle'             => $forum['seo_title'] ?: $forum['name'],
            'forum'                 => $forum,
            'forumPerms'            => $forumPerms,
            'categoryModGroups'     => $this->permissions->categoryModeratorGroups($forumId),
            'isFollowing'           => $user ? $this->forums->isFollowing($forumId, (int) $user['id']) : false,
            'followCount'           => $this->forums->followCount($forumId),
            'breadcrumbs'           => $breadcrumbs,
            'subforums'             => $subforums,
            'unreadForumsMap'       => $unreadForumsMap,
            'topics'                => $topics,
            'unreadTopicsMap'       => $unreadTopicsMap,
            'hotTopicsMap'          => $hotTopicsMap,
            'topicTags'             => $topicTags,
            'topicAttachmentCounts' => $topicAttachmentCounts,
            'prefixes'              => $prefixes,
            'prefixFilter'      => $prefixFilter,
            'sort'              => $sort,
            'filter'            => $filter,
            'page'              => $page,
            'perPage'           => $perPage,
            'totalTopics'       => $totalTopics,
            'totalPages'        => $totalPages,
            'queuedNotice'      => ($_GET['queued'] ?? '') === '1',
            'currentUser'       => $user,
            'canAccessModCp'    => $this->permissions->canAccessModCp($user),
            'unreadCount'       => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'               => $this->seo->build([
                'title'       => ($forum['seo_title'] ?: $forum['name']) . ' — VeloForum',
                'description' => $forum['seo_description'] ?: ($forum['description'] ?: "Dyskusje w dziale {$forum['name']}."),
                'path'        => $canonicalPath,
                'json_ld'     => [$this->seo->breadcrumbJsonLd($breadcrumbs)],
            ]),
        ]);
    }

    public function toggleFollow(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }
        $forumId = (int) ($params['id'] ?? 0);
        if ($forumId > 0 && $this->permissions->forForum($user, $forumId)['can_view']) {
            $this->forums->toggleFollow($forumId, (int) $user['id']);
        }
        View::redirect("/forum/{$forumId}");
    }

    public function byTag(array $params): void
    {
        $user = $this->auth->currentMember();
        $slug = trim((string) ($params['slug'] ?? ''));
        $rawResults = $slug !== '' ? $this->topics->listByTag($slug, 150) : [];
        $allResults = $this->filterReadableTopics($user, $rawResults, 150);
        $tagLabel = $allResults[0]['tag_label'] ?? $slug;
        $perPage = 15;
        $totalItems = count($allResults);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $totalPages));
        $results = array_slice($allResults, ($page - 1) * $perPage, $perPage);

        $this->view->render('search', [
            'pageTitle'      => 'Tag: #' . $tagLabel,
            'query'          => '#' . $tagLabel,
            'results'        => $results,
            'page'           => $page,
            'perPage'        => $perPage,
            'totalItems'     => $totalItems,
            'paginationBase' => '/tag/' . urlencode($slug),
            'currentUser'    => $user,
            'canAccessModCp' => $this->permissions->canAccessModCp($user),
            'unreadCount'    => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'            => $this->seo->build([
                'title' => "Tematy z tagiem #{$tagLabel} — VeloForum",
                'path'  => '/tag/' . urlencode($slug),
            ]),
        ]);
    }

    public function bookmarks(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        $allResults = $this->filterReadableTopics($user, $this->topics->bookmarkedByMember((int) $user['id'], 150), 150);
        $perPage = 15;
        $totalItems = count($allResults);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $totalPages));
        $results = array_slice($allResults, ($page - 1) * $perPage, $perPage);
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'bookmarks', null, null);
        }

        $this->view->render('search', [
            'pageTitle'      => 'Zapisane wątki',
            'query'          => 'Zapisane wątki',
            'results'        => $results,
            'page'           => $page,
            'perPage'        => $perPage,
            'totalItems'     => $totalItems,
            'paginationBase' => '/bookmarks',
            'currentUser'    => $user,
            'canAccessModCp' => $this->permissions->canAccessModCp($user),
            'unreadCount'    => $this->notifications->unreadCount((int) $user['id']),
            'seo'            => $this->seo->build([
                'title'  => 'Zapisane wątki — VeloForum',
                'path'   => '/bookmarks',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
    }

    public function myAttachments(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        $uid = (int) $user['id'];
        $type = (string) ($_GET['type'] ?? 'all');
        if (!in_array($type, ['all', 'images', 'files'], true)) {
            $type = 'all';
        }
        $sort = (string) ($_GET['sort'] ?? 'newest');
        if (!in_array($sort, ['newest', 'largest', 'downloads', 'name'], true)) {
            $sort = 'newest';
        }
        $query = trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 100));
        $deletedCount = max(0, (int) ($_GET['deleted'] ?? 0));

        $rawAttachments = $this->topics->attachmentsByMember($uid, $type, $query, $sort, 200);
        $attachments = array_values(array_filter(
            $rawAttachments,
            function (array $att) use ($user, $uid): bool {
                if ((int) ($att['uploader_id'] ?? 0) === $uid) {
                    return true;
                }
                $perms = $this->permissions->forForum($user, (int) ($att['forum_id'] ?? 0));
                return !empty($perms['can_view']) && !empty($perms['can_read']);
            }
        ));
        $stats = $this->topics->attachmentStatsByMember($uid);
        $quotaBytes = 50 * 1024 * 1024; // 50 MB na użytkownika

        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'attachments', null, null);
        }

        $this->view->render('my_attachments', [
            'pageTitle'      => 'Moje załączniki',
            'attachments'    => $attachments,
            'stats'          => $stats,
            'quotaBytes'     => $quotaBytes,
            'filterType'     => $type,
            'sortBy'         => $sort,
            'searchQuery'    => $query,
            'deletedCount'   => $deletedCount,
            'currentUser'    => $user,
            'canAccessModCp' => $this->permissions->canAccessModCp($user),
            'unreadCount'    => $this->notifications->unreadCount($uid),
            'seo'            => $this->seo->build([
                'title'  => 'Moje załączniki — VeloForum',
                'path'   => '/my-attachments',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
    }

    public function search(): void
    {
        $user = $this->auth->currentMember();
        $query = trim((string) ($_GET['q'] ?? ''));
        $rawResults = mb_strlen($query) >= 2 ? $this->topics->search($query, 150) : [];
        $allResults = $this->filterReadableTopics($user, $rawResults, 120);
        $perPage = 15;
        $totalItems = count($allResults);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $totalPages));
        $results = array_slice($allResults, ($page - 1) * $perPage, $perPage);
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'search', null, null);
        }

        $this->view->render('search', [
            'pageTitle'      => 'Wyszukiwarka',
            'query'          => $query,
            'results'        => $results,
            'page'           => $page,
            'perPage'        => $perPage,
            'totalItems'     => $totalItems,
            'paginationBase' => '/search' . ($query !== '' ? '?q=' . urlencode($query) : ''),
            'currentUser'    => $user,
            'canAccessModCp' => $this->permissions->canAccessModCp($user),
            'unreadCount'    => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'            => $this->seo->build([
                'title'  => $query !== '' ? "Wyniki: {$query} — VeloForum" : 'Wyszukiwarka — VeloForum',
                'path'   => '/search',
                'robots' => 'noindex, follow',
            ]),
        ]);
    }

    public function activityFeed(): void
    {
        $user = $this->auth->currentMember();
        $tab = (string) ($_GET['tab'] ?? 'activity');
        if (!in_array($tab, ['activity', 'latest', 'solved', 'polls'], true)) {
            $tab = 'activity';
        }
        $allTopics = $this->filterReadableTopics($user, $this->topics->latestTopicsFiltered($tab, 150), 150);
        $perPage = 15;
        $totalItems = count($allTopics);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $totalPages));
        $latestTopics = array_slice($allTopics, ($page - 1) * $perPage, $perPage);

        $topicIds = array_map(static fn (array $t): int => (int) $t['id'], $latestTopics);
        $topicTags = $this->topics->tagsForTopics($topicIds);
        $hotTopicsMap = $this->topics->hotTopicsMap($topicIds);
        $readAllAt = (int) ($_SESSION['_vf_read_all_at'] ?? 0);
        $topicReads = isset($_SESSION['_vf_topic_reads']) && is_array($_SESSION['_vf_topic_reads']) ? $_SESSION['_vf_topic_reads'] : [];
        $unreadTopicsMap = [];
        foreach ($latestTopics as $tpRow) {
            $tid = (int) $tpRow['id'];
            $lpAt = (int) ($tpRow['last_post_at'] ?? $tpRow['created_at'] ?? 0);
            $readAt = (int) ($topicReads[$tid] ?? 0);
            $unreadTopicsMap[$tid] = $lpAt > $readAllAt && $readAt < $lpAt;
        }
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'activity', null, null);
        }

        $tabTitles = [
            'activity' => 'Co nowego?',
            'latest'   => 'Najnowsze tematy',
            'solved'   => 'Rozwiązane wątki',
            'polls'    => 'Tematy z ankietą',
        ];

        $this->view->render('activity', [
            'pageTitle'       => $tabTitles[$tab] ?? 'Co nowego?',
            'tab'             => $tab,
            'latestTopics'    => $latestTopics,
            'page'            => $page,
            'perPage'         => $perPage,
            'totalItems'      => $totalItems,
            'topicTags'       => $topicTags,
            'unreadTopicsMap' => $unreadTopicsMap,
            'hotTopicsMap'    => $hotTopicsMap,
            'currentUser'     => $user,
            'canAccessModCp'  => $this->permissions->canAccessModCp($user),
            'unreadCount'     => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'             => $this->seo->build([
                'title'       => ($tabTitles[$tab] ?? 'Co nowego w społeczności') . ' — VeloForum',
                'description' => 'Bieżący strumień najnowszych tematów, rozwiązań i odpowiedzi na forum.',
                'path'        => '/activity',
            ]),
        ]);
    }

    public function markAllRead(): void
    {
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }
        $_SESSION['_vf_read_all_at'] = time();
        $user = $this->auth->currentMember();
        if ($user) {
            $this->notifications->markAllRead((int) $user['id']);
        }
        View::redirect('/?marked=1');
    }

    public function membersDirectory(): void
    {
        $query = trim((string) ($_GET['q'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'reputation');
        if (!in_array($sort, ['reputation', 'posts', 'newest'], true)) {
            $sort = 'reputation';
        }
        $selectedGroupId = max(0, (int) ($_GET['group'] ?? 0));
        $groupFilter = $selectedGroupId > 0 ? $selectedGroupId : null;
        $groups = $this->admin->listGroups();

        $perPage = 12;
        $totalMembers = $this->members->countAllMembers($query, $groupFilter);
        $totalPages = max(1, (int) ceil($totalMembers / $perPage));
        $page = max(1, min((int) ($_GET['page'] ?? 1), $totalPages));
        $list = $this->members->listAllMembers($query, $sort, $perPage, ($page - 1) * $perPage, $groupFilter);
        $memberIds = array_map(static fn (array $m): int => (int) $m['id'], $list);
        $topicsCountMap = $this->members->topicsCountMap($memberIds);
        $achievementsByMember = $this->achievements !== null ? $this->achievements->unlockedForMembers($memberIds) : [];
        $user = $this->auth->currentMember();
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'members', null, null);
        }
        $memberActivityMap = [];
        if ($this->presence !== null && $memberIds !== []) {
            $rawActivities = $this->presence->currentActivityForMembers($memberIds, PresenceRepository::ACTIVE_WINDOW_SECONDS);
            foreach ($list as $mItem) {
                $mid = (int) ($mItem['id'] ?? 0);
                if ($mid <= 0) {
                    continue;
                }
                $mLastAt = isset($mItem['last_activity_at']) ? (int) $mItem['last_activity_at'] : null;
                if (isset($rawActivities[$mid]) || View::isOnline($mLastAt)) {
                    $memberActivityMap[$mid] = $this->describePresenceActivity($user, $rawActivities[$mid] ?? null, $mid);
                }
            }
        }

        $this->view->render('members', [
            'pageTitle'            => 'Użytkownicy społeczności',
            'members'              => $list,
            'groups'               => $groups,
            'selectedGroupId'      => $selectedGroupId,
            'page'                 => $page,
            'perPage'              => $perPage,
            'totalMembers'         => $totalMembers,
            'topicsCountMap'       => $topicsCountMap,
            'achievementsByMember' => $achievementsByMember,
            'memberActivityMap'    => $memberActivityMap,
            'query'                => $query,
            'sort'                 => $sort,
            'currentUser'          => $user,
            'canAccessModCp'       => $this->permissions->canAccessModCp($user),
            'unreadCount'          => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'                  => $this->seo->build([
                'title'       => 'Użytkownicy — VeloForum',
                'description' => 'Katalog członków społeczności oraz ranking reputacji.',
                'path'        => '/members',
            ]),
        ]);
    }

    public function online(): void
    {
        $user = $this->auth->currentMember();
        if ($this->presence !== null) {
            $sessionKey = $this->presence->resolveSessionKey($user);
            $this->presence->touch($sessionKey, $user, 'online', null, null);
        }

        $filter = strtolower(trim((string) ($_GET['filter'] ?? 'all')));
        if (!in_array($filter, ['all', 'members', 'guests'], true)) {
            $filter = 'all';
        }
        $sort = strtolower(trim((string) ($_GET['sort'] ?? 'recent')));
        if (!in_array($sort, ['recent', 'name'], true)) {
            $sort = 'recent';
        }

        $snapshot = $this->presence !== null
            ? $this->presence->activeSnapshot(null, PresenceRepository::ACTIVE_WINDOW_SECONDS, 200)
            : ['online_members' => [], 'online_members_count' => 0, 'online_guests_count' => 0];

        $onlineMembers = $this->sanitizeOnlineMembersForViewer($user, $snapshot['online_members'] ?? []);
        foreach ($onlineMembers as &$om) {
            $om['is_guest'] = false;
        }
        unset($om);

        $rawGuests = $this->presence !== null
            ? $this->presence->activeGuests(PresenceRepository::GUEST_ACTIVE_WINDOW_SECONDS, 200)
            : [];
        $onlineGuests = $this->sanitizeOnlineMembersForViewer($user, $rawGuests);

        $membersCount = count($onlineMembers);
        $guestsCount = count($onlineGuests);
        $totalCount = $membersCount + $guestsCount;

        $entries = match ($filter) {
            'members' => $onlineMembers,
            'guests'  => $onlineGuests,
            default   => array_merge($onlineMembers, $onlineGuests),
        };

        usort($entries, static function (array $a, array $b) use ($sort): int {
            if ($sort === 'name') {
                $gCmp = (!empty($a['is_guest']) ? 1 : 0) <=> (!empty($b['is_guest']) ? 1 : 0);
                if ($gCmp !== 0) {
                    return $gCmp;
                }
                return strcasecmp((string) ($a['username'] ?? ''), (string) ($b['username'] ?? ''));
            }
            return ((int) ($b['last_seen'] ?? 0)) <=> ((int) ($a['last_seen'] ?? 0));
        });

        $this->view->render('online', [
            'pageTitle'      => 'Osoby online',
            'entries'        => $entries,
            'membersCount'   => $membersCount,
            'guestsCount'    => $guestsCount,
            'totalCount'     => $totalCount,
            'filter'         => $filter,
            'sort'           => $sort,
            'currentUser'    => $user,
            'canAccessModCp' => $this->permissions->canAccessModCp($user),
            'unreadCount'    => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'            => $this->seo->build([
                'title'       => 'Osoby online — VeloForum',
                'description' => 'Lista aktywnych użytkowników oraz gości aktualnie przeglądających forum.',
                'path'        => '/online',
            ]),
        ]);
    }

    public function memberProfile(array $params): void
    {
        $memberId = (int) ($params['id'] ?? 0);
        $member = $this->members->findProfileById($memberId);
        if (!$member) {
            http_response_code(404);
            echo 'Użytkownik nie został znaleziony.';
            return;
        }

        $tab = (string) ($_GET['tab'] ?? 'posts');
        if (!in_array($tab, ['posts', 'topics', 'statuses', 'steam', 'reactions', 'donations', 'about'], true)) {
            $tab = 'posts';
        }

        $user = $this->auth->currentMember();
        $viewerId = $user ? (int) $user['id'] : null;
        if ($this->presence !== null) {
            $this->presence->touch($this->presence->resolveSessionKey($user), $user, 'member', null, null, $memberId);
        }
        if (
            $user !== null
            && empty($user['is_banned'])
            && $viewerId !== null
            && $viewerId > 0
            && $viewerId !== $memberId
            && ($this->presence === null || !$this->presence->isBotRequest())
        ) {
            $this->members->recordProfileVisit($memberId, $viewerId);
        }
        $profileVisitors = $this->members->recentProfileVisitors($memberId, 10);
        $profileVisitorsCount = $this->members->countProfileVisitors($memberId);
        $memberLastAct = isset($member['last_activity_at']) ? (int) $member['last_activity_at'] : null;
        $rawMemberPresence = $this->presence !== null
            ? $this->presence->currentActivityForMember($memberId, PresenceRepository::ACTIVE_WINDOW_SECONDS)
            : null;
        $memberCurrentActivity = ($rawMemberPresence !== null || View::isOnline($memberLastAct))
            ? $this->describePresenceActivity($user, $rawMemberPresence, $memberId)
            : null;
        $profileError = (string) ($_SESSION['_vf_profile_error'] ?? '');
        unset($_SESSION['_vf_profile_error']);
        $steamFlash = (string) ($_SESSION['_vf_steam_flash'] ?? '');
        unset($_SESSION['_vf_steam_flash']);
        $steamError = (string) ($_SESSION['_vf_steam_error'] ?? '');
        unset($_SESSION['_vf_steam_error']);
        $isProfileGlobalStaff = $this->permissions->isGlobalStaff($member);
        $supervisedForums = [];
        if (!$isProfileGlobalStaff) {
            $modIds = array_flip($this->permissions->moderatedForumIds($member));
            foreach ($this->forums->allOrdered() as $f) {
                if (isset($modIds[(int) $f['id']])) {
                    $supervisedForums[] = $f;
                }
            }
        }

        $topicsCount = $this->members->countTopicsByMember($memberId);
        $postsTotalCount = $this->members->countPostsByMember($memberId);
        $solvedCount = $this->topics->countSolvedByMember($memberId);
        $memberStatuses = $this->statuses !== null
            ? $this->statuses->listByMember($memberId, 15, $viewerId)
            : [];
        $memberStatusesCount = $this->statuses !== null
            ? $this->statuses->countByMember($memberId)
            : 0;
        $memberSiteSettings = $this->admin->settings();
        $statusDailyLimit = max(0, min(100, (int) (array_key_exists('status_daily_limit', $memberSiteSettings) ? $memberSiteSettings['status_daily_limit'] : 5)));
        $statusDailyUsed = ($this->statuses !== null && $viewerId !== null) ? $this->statuses->countTodayByMember($viewerId) : 0;
        $onlineDailyMap = $this->onlineTime !== null
            ? $this->onlineTime->dailySecondsForMember($memberId, 84)
            : [];
        $memberOnlineSeconds = $this->onlineTime !== null
            ? $this->onlineTime->totalSecondsForMember($memberId)
            : 0;
        $activityHeatmap = $this->statuses !== null
            ? $this->statuses->dailyActivityForMember($memberId, 84, $onlineDailyMap)
            : ['cells' => [], 'total' => 0, 'total_online_seconds' => 0, 'active_days' => 0];
        $perPage = 10;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $topicsPage = $tab === 'topics' ? min($page, max(1, (int) ceil($topicsCount / $perPage))) : 1;
        $postsPage = $tab === 'posts' ? min($page, max(1, (int) ceil($postsTotalCount / $perPage))) : 1;

        $achievementShowcase = $this->achievements !== null
            ? $this->achievements->profileShowcase($memberId, [
                'posts_count'       => (int) ($member['posts_count'] ?? 0),
                'topics_count'      => $topicsCount,
                'reputation_points' => (int) ($member['reputation_points'] ?? 0),
                'solved_count'      => $solvedCount,
            ])
            : [];

        $includeAnonDonations = $user !== null
            && ((int) $user['id'] === $memberId || $this->permissions->isGlobalAdmin($user));
        $memberDonations = $this->donations !== null
            ? $this->donations->forMember($memberId, $includeAnonDonations, 20)
            : [];
        $memberDonationSummary = $this->donations !== null
            ? $this->donations->memberSummary($memberId, $includeAnonDonations)
            : ['total' => 0.0, 'count' => 0, 'currency' => 'PLN', 'last_at' => null];

        $ownedServers = $this->servers !== null
            ? $this->servers->listByOwner($memberId)
            : [];

        $steamBans = [];
        $steamAmxLinks = [];
        if ($this->amxBans !== null) {
            $steamAmxLinks = $this->amxBans->listLinksForMember($memberId);
            $memberSteam2 = trim((string) ($member['steam_id2'] ?? ''));
            if ($memberSteam2 !== '' && $this->amxBans->config()['is_configured']) {
                $steamBans = $this->amxBans->findBanHistoryBySteamId($memberSteam2, 10);
            }
        }

        $secondaryGroups = [];
        $rawSec = $member['secondary_group_ids'] ?? '';
        $parsedSec = [];
        if (is_array($rawSec)) {
            $parsedSec = $rawSec;
        } else {
            $rawSecStr = trim((string) $rawSec);
            if ($rawSecStr !== '') {
                $decodedSec = json_decode($rawSecStr, true);
                if (is_array($decodedSec)) {
                    $parsedSec = $decodedSec;
                } else {
                    $parsedSec = explode(',', trim($rawSecStr, "[] \t\n\r"));
                }
            }
        }
        if ($parsedSec !== []) {
            $secIds = array_values(array_unique(array_filter(
                array_map('intval', $parsedSec),
                static fn (int $gid): bool => $gid > 0 && $gid !== (int) ($member['primary_group_id'] ?? 0)
            )));
            if ($secIds !== []) {
                try {
                    foreach ($this->admin->listGroups() as $grpRow) {
                        if (in_array((int) ($grpRow['id'] ?? 0), $secIds, true)) {
                            $secondaryGroups[] = $grpRow;
                        }
                    }
                } catch (\Throwable) {
                    $secondaryGroups = [];
                }
            }
        }

        $this->view->render('member', [
            'pageTitle'            => 'Profil: ' . $member['username'],
            'member'               => $member,
            'secondaryGroups'      => $secondaryGroups,
            'profileFields'        => $this->admin->listProfileFields(),
            'isProfileGlobalStaff' => $isProfileGlobalStaff,
            'isStaffViewer'        => $this->permissions->isStaff($user),
            'supervisedForums'     => $supervisedForums,
            'ownedServers'         => $ownedServers,
            'steamBans'            => $steamBans,
            'steamAmxLinks'        => $steamAmxLinks,
            'countryCatalog'       => AmxBansService::COUNTRY_CATALOG,
            'steamFlash'           => $steamFlash,
            'steamError'           => $steamError,
            'canSetCover'          => $this->permissions->canSetProfileCover($user),
            'canSetMusic'          => $this->permissions->canSetProfileMusic($user),
            'youtubeVideoId'       => View::extractYoutubeId($member['music_url'] ?? null),
            'achievementShowcase'  => $achievementShowcase,
            'memberDonations'      => $memberDonations,
            'memberDonationSummary'=> $memberDonationSummary,
            'memberStatuses'       => $memberStatuses,
            'memberStatusesCount'  => $memberStatusesCount,
            'statusDailyLimit'     => $statusDailyLimit,
            'statusDailyUsed'      => $statusDailyUsed,
            'activityHeatmap'      => $activityHeatmap,
            'memberOnlineSeconds'  => $memberOnlineSeconds,
            'profileVisitors'      => $profileVisitors,
            'profileVisitorsCount' => $profileVisitorsCount,
            'memberCurrentActivity'=> $memberCurrentActivity,
            'tab'                  => $tab,
            'page'                 => $tab === 'topics' ? $topicsPage : $postsPage,
            'perPage'              => $perPage,
            'topicsCount'          => $topicsCount,
            'postsTotalCount'      => $postsTotalCount,
            'solvedCount'          => $solvedCount,
            'recentTopics'         => $this->filterReadableTopics($user, $this->members->recentTopicsByMember($memberId, $perPage, ($topicsPage - 1) * $perPage), $perPage),
            'recentPosts'          => $this->filterReadableTopics($user, $this->members->recentPostsByMember($memberId, $perPage, ($postsPage - 1) * $perPage), $perPage),
            'reactionStats'        => $this->members->reactionBreakdownForMember($memberId),
            'saved'                => ($_GET['saved'] ?? '') === '1',
            'profileError'         => $profileError,
            'currentUser'          => $user,
            'canAccessModCp'       => $this->permissions->canAccessModCp($user),
            'unreadCount'          => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'seo'                  => $this->seo->build([
                'title'       => $member['username'] . ' — Profil użytkownika — VeloForum',
                'description' => $member['bio'] ?: ('Profil członka społeczności ' . $member['username']),
                'path'        => "/member/{$member['id']}-{$member['slug']}",
            ]),
        ]);
    }

    public function updateProfile(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo 'Nieprawidłowy token CSRF.';
            return;
        }

        $oldAvatar = (string) ($user['avatar_url'] ?? '');
        $avatarUrl = $oldAvatar;
        $removeAvatar = !empty($_POST['remove_avatar']);

        if ($removeAvatar) {
            if ($this->uploads !== null && $this->publicRoot !== '') {
                $this->uploads->removeLocalFile($this->publicRoot, $oldAvatar);
            }
            $avatarUrl = '';
        } elseif (
            $this->uploads !== null
            && $this->publicRoot !== ''
            && isset($_FILES['avatar_file'])
            && is_array($_FILES['avatar_file'])
            && (int) ($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $uploadResult = $this->uploads->uploadAvatar($_FILES['avatar_file'], (int) $user['id'], $this->publicRoot);
            if ($uploadResult['ok'] && !empty($uploadResult['url'])) {
                if ($oldAvatar !== '' && $oldAvatar !== $uploadResult['url']) {
                    $this->uploads->removeLocalFile($this->publicRoot, $oldAvatar);
                }
                $avatarUrl = (string) $uploadResult['url'];
            } else {
                $_SESSION['_vf_profile_error'] = (string) ($uploadResult['error'] ?? 'Nie udało się wgrać avatara.');
                View::redirect('/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?edit=1');
            }
        }

        $canSetCover = $this->permissions->canSetProfileCover($user);
        $oldCover = (string) ($user['cover_url'] ?? '');
        $coverUrl = $oldCover;
        if ($canSetCover) {
            $removeCover = !empty($_POST['remove_cover']);

            if ($removeCover) {
                if ($this->uploads !== null && $this->publicRoot !== '') {
                    $this->uploads->removeLocalFile($this->publicRoot, $oldCover);
                }
                $coverUrl = '';
            } elseif (
                $this->uploads !== null
                && $this->publicRoot !== ''
                && isset($_FILES['cover_file'])
                && is_array($_FILES['cover_file'])
                && (int) ($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ) {
                $coverUpload = $this->uploads->uploadCover($_FILES['cover_file'], (int) $user['id'], $this->publicRoot);
                if ($coverUpload['ok'] && !empty($coverUpload['url'])) {
                    if ($oldCover !== '' && $oldCover !== $coverUpload['url']) {
                        $this->uploads->removeLocalFile($this->publicRoot, $oldCover);
                    }
                    $coverUrl = (string) $coverUpload['url'];
                } else {
                    $_SESSION['_vf_profile_error'] = (string) ($coverUpload['error'] ?? 'Nie udało się wgrać tła profilowego.');
                    View::redirect('/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?edit=1');
                }
            }
        }

        $canSetMusic = $this->permissions->canSetProfileMusic($user);
        $musicUrl = (string) ($user['music_url'] ?? '');
        if ($canSetMusic) {
            $rawMusic = trim((string) ($_POST['music_url'] ?? ''));
            if ($rawMusic === '') {
                $musicUrl = '';
            } else {
                $ytId = View::extractYoutubeId($rawMusic);
                if ($ytId === null) {
                    $_SESSION['_vf_profile_error'] = 'Podaj prawidłowy link do filmu YouTube (np. https://youtu.be/... lub https://youtube.com/watch?v=...).';
                    View::redirect('/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?edit=1');
                }
                $musicUrl = 'https://www.youtube.com/watch?v=' . $ytId;
            }
        }

        $rawCustom = $_POST['custom_fields'] ?? null;
        $customFields = is_array($rawCustom) ? array_map(static fn ($v): string => (string) $v, $rawCustom) : null;

        $this->members->updateOwnProfile(
            (int) $user['id'],
            (string) ($_POST['member_title'] ?? ''),
            (string) ($_POST['bio'] ?? ''),
            (string) ($_POST['signature'] ?? ''),
            $avatarUrl !== '' ? $avatarUrl : null,
            $customFields,
            $canSetCover ? ($coverUrl !== '' ? $coverUrl : null) : null,
            $canSetCover,
            $canSetMusic ? ($musicUrl !== '' ? $musicUrl : null) : null,
            $canSetMusic
        );

        View::redirect('/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?saved=1');
    }

    public function saveSteamProfile(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo 'Nieprawidłowy token CSRF.';
            return;
        }

        $redirectUrl = '/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?tab=steam';
        $steamInput = trim((string) ($_POST['steam_input'] ?? ''));
        if ($steamInput === '') {
            $_SESSION['_vf_steam_error'] = 'Podaj adres URL profilu Steam, SteamID (STEAM_0:X:Y), SteamID64 lub SteamID3.';
            View::redirect($redirectUrl);
        }

        $settings = $this->admin->settings();
        $apiKey = trim((string) ($settings['steam_web_api_key'] ?? ''));

        $res = SteamService::buildProfilePayload(
            $steamInput,
            (string) ($user['username'] ?? 'Gracz'),
            $apiKey,
            $user
        );

        if (empty($res['ok']) || !is_array($res['profile'] ?? null)) {
            $_SESSION['_vf_steam_error'] = (string) ($res['error'] ?? 'Nie rozpoznano identyfikatora Steam. Użyj STEAM_0:X:Y, 17-cyfrowego SteamID64, [U:1:...] lub linku https://steamcommunity.com/profiles/... /id/...');
            View::redirect($redirectUrl);
        }

        $profile = $res['profile'];
        $this->members->saveSteamProfile((int) $user['id'], $profile);

        if (!empty($res['fetched_live']) && empty($res['games_private'])) {
            $_SESSION['_vf_steam_flash'] = sprintf(
                'Profil Steam został połączony — automatycznie pobrano dane (CS 1.6: %d h, CS2: %d h).',
                (int) ($profile['steam_cs16_hours'] ?? 0),
                (int) ($profile['steam_cs2_hours'] ?? 0)
            );
        } elseif (!empty($res['fetched_live']) && !empty($res['games_private'])) {
            $_SESSION['_vf_steam_flash'] = 'Profil Steam został połączony i pobrano podstawowe dane. Lista gier Steam jest prywatna — ustaw „Szczegóły gry” jako Publiczne, aby zsynchronizować godziny w CS 1.6 i CS2.';
        } else {
            $_SESSION['_vf_steam_flash'] = 'Profil Steam został połączony. Jeśli serwer ma ograniczony dostęp do Steam, spróbuj odświeżyć dane później.';
        }
        View::redirect($redirectUrl);
    }

    public function refreshSteamProfile(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo 'Nieprawidłowy token CSRF.';
            return;
        }

        $redirectUrl = '/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?tab=steam';
        $existingInput = trim((string) ($user['steam_profile_url'] ?: $user['steam_id64'] ?: $user['steam_id2'] ?: ''));
        if ($existingInput === '') {
            $_SESSION['_vf_steam_error'] = 'Najpierw połącz swoje konto Steam, aby móc odświeżyć statystyki.';
            View::redirect($redirectUrl);
        }

        $settings = $this->admin->settings();
        $apiKey = trim((string) ($settings['steam_web_api_key'] ?? ''));

        $res = SteamService::buildProfilePayload(
            $existingInput,
            (string) ($user['username'] ?? 'Gracz'),
            $apiKey,
            $user
        );

        if (empty($res['ok']) || !is_array($res['profile'] ?? null)) {
            $_SESSION['_vf_steam_error'] = (string) ($res['error'] ?? 'Nie udało się odświeżyć profilu Steam.');
            View::redirect($redirectUrl);
        }

        $profile = $res['profile'];
        $this->members->saveSteamProfile((int) $user['id'], $profile);

        if (!empty($res['fetched_live']) && empty($res['games_private'])) {
            $_SESSION['_vf_steam_flash'] = sprintf(
                'Odświeżono dane ze Steam (CS 1.6: %d h, CS2: %d h).',
                (int) ($profile['steam_cs16_hours'] ?? 0),
                (int) ($profile['steam_cs2_hours'] ?? 0)
            );
        } elseif (!empty($res['games_private'])) {
            $_SESSION['_vf_steam_flash'] = 'Zaktualizowano profil Steam, ale lista gier jest prywatna (godziny nie zostały udostępnione przez Steam).';
        } else {
            $_SESSION['_vf_steam_flash'] = 'Odświeżono zapis profilu Steam.';
        }
        View::redirect($redirectUrl);
    }

    public function unlinkSteamProfile(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo 'Nieprawidłowy token CSRF.';
            return;
        }

        $this->members->unlinkSteamProfile((int) $user['id']);
        $_SESSION['_vf_steam_flash'] = 'Odłączono konto Steam od Twojego profilu forum.';
        View::redirect('/member/' . (int) $user['id'] . '-' . urlencode((string) $user['slug']) . '?tab=steam');
    }

    public function apiLeaderboards(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $metric = (string) ($_GET['metric'] ?? 'reputation');
        if (!in_array($metric, ['reputation', 'posts', 'topics'], true)) {
            $metric = 'reputation';
        }
        $period = (string) ($_GET['period'] ?? 'all');
        if (!in_array($period, ['week', 'month', 'year', 'all'], true)) {
            $period = 'all';
        }

        $rows = $this->members->leaderboard($metric, $period, 5);
        $unit = match ($metric) {
            'posts'  => 'postów',
            'topics' => 'tematów',
            default  => 'pkt',
        };

        $payloadRows = [];
        foreach ($rows as $r) {
            $payloadRows[] = [
                'id'             => (int) $r['id'],
                'username'       => (string) $r['username'],
                'slug'           => (string) $r['slug'],
                'avatar_url'     => View::safeMediaUrl($r['avatar_url'] ?? null),
                'score'          => (int) ($r['score'] ?? 0),
                'group_name'     => (string) ($r['group_name'] ?? ''),
                'group_color'    => View::safeGroupColor($r['group_color'] ?? null, '#475569'),
                'formatted_html' => View::formatUsername(
                    (string) $r['username'],
                    $r['group_color'] ?? null,
                    $r['group_prefix'] ?? null,
                    $r['group_suffix'] ?? null,
                    $r['group_name'] ?? null
                ),
                'profile_url'    => View::url('/member/' . (int) $r['id'] . '-' . urlencode((string) $r['slug'])),
            ];
        }

        echo json_encode([
            'ok'     => true,
            'metric' => $metric,
            'period' => $period,
            'unit'   => $unit,
            'rows'   => $payloadRows,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiMemberSearch(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, max-age=15');

        $now = time();
        $rl = is_array($_SESSION['_vf_member_search_rl'] ?? null) ? $_SESSION['_vf_member_search_rl'] : ['win' => $now, 'cnt' => 0];
        if (($now - (int) ($rl['win'] ?? 0)) > 30) {
            $rl = ['win' => $now, 'cnt' => 0];
        }
        $rl['cnt'] = (int) ($rl['cnt'] ?? 0) + 1;
        $_SESSION['_vf_member_search_rl'] = $rl;
        if ($rl['cnt'] > 60) {
            http_response_code(429);
            echo '{"items":[],"error":"Zbyt wiele zapytań wyszukiwania. Spróbuj za chwilę."}';
            return;
        }

        $query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 64);
        $limit = max(1, min(12, (int) ($_GET['limit'] ?? 10)));
        $viewer = $this->auth->currentMember();
        $isStaff = $viewer !== null && $this->permissions->canAccessModCp($viewer);
        $includeBanned = $isStaff && ((string) ($_GET['include_banned'] ?? '0') === '1');
        $rows = $this->members->searchByPrefix($query, $limit, $includeBanned);

        $items = [];
        foreach ($rows as $r) {
            $item = [
                'id'                => (int) $r['id'],
                'username'          => (string) $r['username'],
                'slug'              => (string) ($r['slug'] ?? strtolower((string) $r['username'])),
                'avatar_url'        => View::safeMediaUrl($r['avatar_url'] ?? null),
                'member_title'      => (string) ($r['member_title'] ?? ''),
                'group_name'        => (string) ($r['group_name'] ?? ''),
                'group_color'       => View::safeGroupColor($r['group_color'] ?? null, '#475569'),
                'group_prefix'      => (string) ($r['group_prefix'] ?? ''),
                'group_suffix'      => (string) ($r['group_suffix'] ?? ''),
                'formatted_html'    => View::formatUsername(
                    (string) $r['username'],
                    $r['group_color'] ?? null,
                    $r['group_prefix'] ?? null,
                    $r['group_suffix'] ?? null,
                    $r['group_name'] ?? null
                ),
                'is_online'         => View::isOnline(isset($r['last_activity_at']) ? (int) $r['last_activity_at'] : null),
                'posts_count'       => (int) ($r['posts_count'] ?? 0),
                'reputation_points' => (int) ($r['reputation_points'] ?? 0),
            ];
            if ($isStaff) {
                $item['warning_points'] = (int) ($r['warning_points'] ?? 0);
                $item['is_banned'] = (int) ($r['is_banned'] ?? 0) === 1;
                $item['steam_id2'] = (string) ($r['steam_id2'] ?? '');
            }
            $items[] = $item;
        }

        echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
    }

    public function apiMemberCard(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, no-cache, max-age=0');
        $memberId = (int) ($_GET['id'] ?? 0);
        if ($memberId <= 0) {
            http_response_code(400);
            echo '{"ok":false}';
            return;
        }
        $m = $this->members->hoverCardById($memberId);
        if (!$m) {
            http_response_code(404);
            echo '{"ok":false}';
            return;
        }
        $unlocked = $this->achievements !== null
            ? array_slice($this->achievements->unlockedForMembers([$memberId])[$memberId] ?? [], 0, 5)
            : [];
        $achPayload = [];
        foreach ($unlocked as $ach) {
            $achPayload[] = [
                'title' => (string) ($ach['title'] ?? ''),
                'color' => View::safeGroupColor($ach['color_hex'] ?? null, '#2563eb'),
                'svg'   => View::achievementIconSvg((string) ($ach['icon'] ?? 'trophy')),
            ];
        }

        $viewer = $this->auth->currentMember();
        $isSelf = $viewer !== null && (int) ($viewer['id'] ?? 0) === (int) $m['id'];
        $rawPresence = $this->presence !== null
            ? $this->presence->currentActivityForMember((int) $m['id'], PresenceRepository::ACTIVE_WINDOW_SECONDS)
            : null;
        $isOnline = $rawPresence !== null || View::isOnline(isset($m['last_activity_at']) ? (int) $m['last_activity_at'] : null);
        $viewing = $isOnline ? $this->describePresenceActivity($viewer, $rawPresence, (int) $m['id']) : null;
        $onlineSeconds = $this->onlineTime !== null ? $this->onlineTime->totalSecondsForMember((int) $m['id']) : 0;
        $slug = (string) ($m['slug'] ?? strtolower((string) $m['username']));
        echo json_encode([
            'ok'                => true,
            'id'                => (int) $m['id'],
            'is_self'           => $isSelf,
            'username'          => (string) $m['username'],
            'avatar_url'        => View::safeMediaUrl($m['avatar_url'] ?? null),
            'cover_url'         => View::safeMediaUrl($m['cover_url'] ?? null),
            'member_title'      => (string) ($m['member_title'] ?? ''),
            'group_name'        => (string) ($m['group_name'] ?? ''),
            'group_color'       => View::safeGroupColor($m['group_color'] ?? null, '#475569'),
            'formatted_html'    => View::formatUsername(
                (string) $m['username'],
                $m['group_color'] ?? null,
                $m['group_prefix'] ?? null,
                $m['group_suffix'] ?? null,
                $m['group_name'] ?? null
            ),
            'is_online'         => $isOnline,
            'presence_text'     => $isOnline
                ? 'Aktywny teraz'
                : View::presenceText(
                    isset($m['last_activity_at']) ? (int) $m['last_activity_at'] : null,
                    isset($m['joined_at']) ? (int) $m['joined_at'] : null
                ),
            'viewing_text'      => $viewing['text'] ?? null,
            'viewing_prefix'    => $viewing['prefix'] ?? null,
            'viewing_target'    => $viewing['target'] ?? null,
            'viewing_url'       => $viewing['url'] ?? null,
            'joined_text'       => !empty($m['joined_at']) ? date('d.m.Y', (int) $m['joined_at']) : '—',
            'posts_count'       => (int) ($m['posts_count'] ?? 0),
            'topics_count'      => (int) ($m['topics_count'] ?? 0),
            'reputation_points' => (int) ($m['reputation_points'] ?? 0),
            'online_seconds'    => $onlineSeconds,
            'online_time_text'  => OnlineTimeRepository::formatDuration($onlineSeconds),
            'profile_url'       => View::url('/member/' . (int) $m['id'] . '-' . urlencode($slug)),
            'pm_url'            => $isSelf ? '' : View::url('/messages/compose/' . (int) $m['id']),
            'achievements'      => $achPayload,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiQuickSearch(): void
    {
        $user = $this->auth->currentMember();
        $query = trim((string) ($_GET['q'] ?? ''));
        $rawTopics = $this->topics->quickSearch($query, 18);
        $topics = $this->filterReadableTopics($user, $rawTopics, 5);
        $rawForums = $this->forums->searchForums($query, 12);
        $forums = [];
        foreach ($rawForums as $f) {
            $fid = (int) ($f['id'] ?? 0);
            if ($fid > 0 && $this->permissions->forForum($user, $fid)['can_view']) {
                $forums[] = $f;
                if (count($forums) >= 4) {
                    break;
                }
            }
        }
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'topics'  => $topics,
            'forums'  => $forums,
            'members' => $this->members->searchByPrefix($query, 4),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiKlipy(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: private, no-store, max-age=0');

        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode([
                'configured' => false,
                'error'      => 'Zaloguj się, aby wyszukiwać GIF-y i klipy.',
                'items'      => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $now = time();
        $rl = is_array($_SESSION['_vf_klipy_rl'] ?? null) ? $_SESSION['_vf_klipy_rl'] : ['win' => $now, 'cnt' => 0];
        if (($now - (int) ($rl['win'] ?? 0)) > 60) {
            $rl = ['win' => $now, 'cnt' => 0];
        }
        $rl['cnt'] = (int) ($rl['cnt'] ?? 0) + 1;
        $_SESSION['_vf_klipy_rl'] = $rl;
        if ($rl['cnt'] > 25) {
            http_response_code(429);
            echo json_encode([
                'configured' => true,
                'error'      => 'Zbyt wiele zapytań do Klipy.com. Spróbuj ponownie za chwilę.',
                'items'      => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $settings = $this->admin->settings();
        $apiKey = trim((string) ($settings['klipy_api_key'] ?? ''));
        $query = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
        $type = (string) ($_GET['type'] ?? 'gifs');
        if (!in_array($type, ['gifs', 'clips', 'stickers'], true)) {
            $type = 'gifs';
        }

        if ($apiKey === '') {
            echo json_encode([
                'configured' => false,
                'items'      => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $safeKey = rawurlencode($apiKey);
        $endpoint = $query !== ''
            ? "https://api.klipy.com/api/v1/{$safeKey}/{$type}/search?q=" . rawurlencode($query) . '&per_page=16&page=1'
            : "https://api.klipy.com/api/v1/{$safeKey}/{$type}/trending?per_page=16&page=1";

        $rawJson = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($endpoint);
            if ($ch !== false) {
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => false,
                    CURLOPT_MAXREDIRS      => 0,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_TIMEOUT        => 5,
                    CURLOPT_CONNECTTIMEOUT => 3,
                    CURLOPT_HTTPHEADER     => ['Accept: application/json', 'User-Agent: VeloForum/6.12'],
                ]);
                $resp = curl_exec($ch);
                $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if (is_string($resp) && $code >= 200 && $code < 300) {
                    $rawJson = $resp;
                }
            }
        } elseif ((bool) ini_get('allow_url_fopen')) {
            $ctx = stream_context_create([
                'http' => [
                    'method'          => 'GET',
                    'timeout'         => 5,
                    'follow_location' => 0,
                    'max_redirects'   => 0,
                    'header'          => "Accept: application/json\r\nUser-Agent: VeloForum/6.12\r\n",
                ],
                'ssl' => [
                    'verify_peer'      => true,
                    'verify_peer_name' => true,
                ],
            ]);
            $resp = @file_get_contents($endpoint, false, $ctx);
            if (is_string($resp)) {
                $rawJson = $resp;
            }
        }

        if ($rawJson === '') {
            echo json_encode([
                'configured' => true,
                'error'      => 'Nie udało się połączyć z API Klipy.com. Możesz wkleić link bezpośrednio.',
                'items'      => [],
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $decoded = json_decode($rawJson, true);
        $rows = [];
        if (is_array($decoded)) {
            if (isset($decoded['data']['data']) && is_array($decoded['data']['data'])) {
                $rows = $decoded['data']['data'];
            } elseif (isset($decoded['data']) && is_array($decoded['data'])) {
                $rows = $decoded['data'];
            } elseif (isset($decoded['results']) && is_array($decoded['results'])) {
                $rows = $decoded['results'];
            }
        }

        $items = [];
        foreach (array_slice($rows, 0, 16) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $file = $row['file'] ?? [];
            $previewUrl = '';
            $mediaUrl = '';
            $mediaType = 'gif';

            if (is_array($file)) {
                $previewUrl = (string) ($file['sm']['webp']['url'] ?? $file['sm']['gif']['url'] ?? $file['md']['gif']['url'] ?? $file['hd']['gif']['url'] ?? $file['sm']['jpg']['url'] ?? '');
                if ($type === 'clips' && !empty($file['hd']['mp4']['url'])) {
                    $mediaUrl = (string) $file['hd']['mp4']['url'];
                    $mediaType = 'mp4';
                } elseif (!empty($file['md']['mp4']['url']) && empty($file['md']['gif']['url'])) {
                    $mediaUrl = (string) $file['md']['mp4']['url'];
                    $mediaType = 'mp4';
                } else {
                    $mediaUrl = (string) ($file['hd']['gif']['url'] ?? $file['md']['gif']['url'] ?? $file['hd']['webp']['url'] ?? $file['md']['webp']['url'] ?? $previewUrl);
                    $mediaType = str_ends_with(strtolower($mediaUrl), '.mp4') ? 'mp4' : 'gif';
                }
            }
            if ($previewUrl === '' && !empty($row['thumbnail_url'])) {
                $previewUrl = (string) $row['thumbnail_url'];
            }
            if ($mediaUrl === '' && !empty($row['url'])) {
                $mediaUrl = (string) $row['url'];
            }
            if ($mediaUrl === '' || !str_starts_with($mediaUrl, 'https://')) {
                continue;
            }
            if ($previewUrl === '') {
                $previewUrl = $mediaUrl;
            }

            $items[] = [
                'id'         => (string) ($row['id'] ?? $row['slug'] ?? count($items)),
                'title'      => mb_substr((string) ($row['title'] ?? 'Klipy'), 0, 80),
                'previewUrl' => $previewUrl,
                'mediaUrl'   => $mediaUrl,
                'mediaType'  => $mediaType,
            ];
        }

        echo json_encode([
            'configured' => true,
            'items'      => $items,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiPresencePing(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if (!Csrf::verifySameOrigin()) {
            http_response_code(403);
            echo '{"ok":false,"error":"Nieprawidłowe źródło żądania."}';
            return;
        }

        $user = $this->auth->currentMember();
        $rawPageType = trim((string) ($_POST['page_type'] ?? $_GET['page_type'] ?? 'home'));
        $allowedPageTypes = ['home', 'forum', 'topic', 'members', 'member', 'activity', 'messages', 'bookmarks', 'attachments', 'donations', 'amxbans', 'notifications', 'mod', 'admin', 'search'];
        $pageType = in_array($rawPageType, $allowedPageTypes, true) ? $rawPageType : 'home';
        $topicId = max(0, (int) ($_POST['topic_id'] ?? $_GET['topic_id'] ?? 0));
        $forumId = max(0, (int) ($_POST['forum_id'] ?? $_GET['forum_id'] ?? 0));
        $targetMemberId = max(0, (int) ($_POST['target_member_id'] ?? $_GET['target_member_id'] ?? 0));

        $safeTopicId = null;
        $safeForumId = null;
        $safeTargetMemberId = ($pageType === 'member' && $targetMemberId > 0) ? $targetMemberId : null;
        if ($topicId > 0) {
            $t = $this->topics->findById($topicId);
            if ($t && $this->permissions->forForum($user, (int) $t['forum_id'])['can_read']) {
                $safeTopicId = $topicId;
                $safeForumId = (int) $t['forum_id'];
            }
        } elseif ($forumId > 0 && $this->permissions->forForum($user, $forumId)['can_view']) {
            $safeForumId = $forumId;
        }

        if ($this->presence !== null) {
            $this->presence->touch(
                $this->presence->resolveSessionKey($user),
                $user,
                $pageType,
                $safeTopicId,
                $safeForumId,
                $safeTargetMemberId
            );
        }

        $wantLiveActivity = $pageType === 'home' || (string) ($_POST['has_live_activity'] ?? $_GET['has_live_activity'] ?? '') === '1';
        $this->outputLivePayload($user, $safeTopicId, $wantLiveActivity);
    }

    public function apiPresenceLeave(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        if (!Csrf::verifySameOrigin()) {
            http_response_code(403);
            echo '{"ok":false}';
            return;
        }
        $user = $this->auth->currentMember();
        if ($this->presence !== null) {
            $this->presence->leave($this->presence->resolveSessionKey($user), $user);
        }
        echo '{"ok":true}';
    }

    public function apiPresenceLive(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $user = $this->auth->currentMember();
        $topicId = max(0, (int) ($_GET['topic_id'] ?? 0));
        $pageType = trim((string) ($_GET['page_type'] ?? 'home'));
        $wantLiveActivity = $pageType === 'home' || (string) ($_GET['has_live_activity'] ?? '') === '1';
        $this->outputLivePayload($user, $topicId > 0 ? $topicId : null, $wantLiveActivity);
    }

    /**
     * Filtruje listę tematów według uprawnień can_read zalogowanego użytkownika (lub gościa).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function filterReadableTopics(?array $user, array $rows, int $limit): array
    {
        $out = [];
        $permCache = [];
        foreach ($rows as $row) {
            $fid = (int) ($row['forum_id'] ?? 0);
            if ($fid <= 0) {
                continue;
            }
            if (!array_key_exists($fid, $permCache)) {
                $p = $this->permissions->forForum($user, $fid);
                $permCache[$fid] = !empty($p['can_view']) && !empty($p['can_read']);
            }
            if ($permCache[$fid]) {
                $out[] = $row;
                if (count($out) >= $limit) {
                    break;
                }
            }
        }
        return $out;
    }

    /**
     * Zamienia wpis obecności użytkownika na bezpieczny opis tego, co aktualnie przegląda (z uwzględnieniem uprawnień).
     *
     * @param array<string, mixed>|null $row
     * @param array<int, bool> $permCache
     * @return array{prefix: string, target: ?string, text: string, url: ?string, kind: string}
     */
    private function describePresenceActivity(?array $viewer, ?array $row, int $subjectMemberId = 0, array &$permCache = []): array
    {
        if ($row === null) {
            return [
                'prefix' => 'Przegląda stronę główną',
                'target' => null,
                'text'   => 'Przegląda stronę główną',
                'url'    => View::url('/'),
                'kind'   => 'home',
            ];
        }

        $pageType = (string) ($row['page_type'] ?? 'home');
        $fid = isset($row['forum_id']) ? (int) $row['forum_id'] : 0;
        $canReadForum = true;
        if ($fid > 0) {
            if (!array_key_exists($fid, $permCache)) {
                $p = $this->permissions->forForum($viewer, $fid);
                $permCache[$fid] = !empty($p['can_view']) && !empty($p['can_read']);
            }
            $canReadForum = $permCache[$fid];
        }

        if ($pageType === 'topic' && !empty($row['topic_id']) && !empty($row['topic_title'])) {
            if ($canReadForum) {
                $tTitle = mb_substr(trim((string) $row['topic_title']), 0, 72);
                $tSlug = (string) ($row['topic_slug'] ?? 'temat');
                return [
                    'prefix' => 'Czyta temat:',
                    'target' => $tTitle,
                    'text'   => 'Czyta temat: ' . $tTitle,
                    'url'    => View::url('/topic/' . (int) $row['topic_id'] . '-' . urlencode($tSlug)),
                    'kind'   => 'topic',
                ];
            }
            return [
                'prefix' => 'Przegląda forum',
                'target' => null,
                'text'   => 'Przegląda forum',
                'url'    => null,
                'kind'   => 'home',
            ];
        }

        if ($pageType === 'forum' && $fid > 0 && !empty($row['forum_name'])) {
            if ($canReadForum) {
                $fName = mb_substr(trim((string) $row['forum_name']), 0, 64);
                $fSlug = (string) ($row['forum_slug'] ?? 'dzial');
                return [
                    'prefix' => 'Przegląda dział:',
                    'target' => $fName,
                    'text'   => 'Przegląda dział: ' . $fName,
                    'url'    => View::url('/forum/' . $fid . '-' . urlencode($fSlug)),
                    'kind'   => 'forum',
                ];
            }
            return [
                'prefix' => 'Przegląda forum',
                'target' => null,
                'text'   => 'Przegląda forum',
                'url'    => null,
                'kind'   => 'home',
            ];
        }

        if ($pageType === 'member') {
            $tmid = isset($row['target_member_id']) ? (int) $row['target_member_id'] : 0;
            $tmName = trim((string) ($row['target_member_name'] ?? ''));
            $tmSlug = (string) ($row['target_member_slug'] ?? 'profil');
            if ($tmid > 0 && $tmName !== '') {
                if ($subjectMemberId > 0 && $tmid === $subjectMemberId) {
                    return [
                        'prefix' => 'Przegląda swój profil',
                        'target' => null,
                        'text'   => 'Przegląda swój profil',
                        'url'    => View::url('/member/' . $tmid . '-' . urlencode($tmSlug)),
                        'kind'   => 'member',
                    ];
                }
                return [
                    'prefix' => 'Przegląda profil:',
                    'target' => $tmName,
                    'text'   => 'Przegląda profil: ' . $tmName,
                    'url'    => View::url('/member/' . $tmid . '-' . urlencode($tmSlug)),
                    'kind'   => 'member',
                ];
            }
            return [
                'prefix' => 'Przegląda profil użytkownika',
                'target' => null,
                'text'   => 'Przegląda profil użytkownika',
                'url'    => null,
                'kind'   => 'member',
            ];
        }

        return match ($pageType) {
            'messages'      => ['prefix' => 'Korzysta z Messengera', 'target' => null, 'text' => 'Korzysta z Messengera', 'url' => null, 'kind' => 'messages'],
            'activity'      => ['prefix' => 'Przegląda strumień aktywności', 'target' => null, 'text' => 'Przegląda strumień aktywności', 'url' => View::url('/activity'), 'kind' => 'activity'],
            'members'       => ['prefix' => 'Przegląda listę użytkowników', 'target' => null, 'text' => 'Przegląda listę użytkowników', 'url' => View::url('/members'), 'kind' => 'members'],
            'online'        => ['prefix' => 'Przegląda listę osób online', 'target' => null, 'text' => 'Przegląda listę osób online', 'url' => View::url('/online'), 'kind' => 'online'],
            'donations'     => ['prefix' => 'Przegląda stronę dotacji', 'target' => null, 'text' => 'Przegląda stronę dotacji', 'url' => View::url('/donations'), 'kind' => 'donations'],
            'amxbans'       => ['prefix' => 'Przegląda listę banów', 'target' => null, 'text' => 'Przegląda listę banów', 'url' => View::url('/amxbans'), 'kind' => 'amxbans'],
            'search'        => ['prefix' => 'Korzysta z wyszukiwarki', 'target' => null, 'text' => 'Korzysta z wyszukiwarki', 'url' => View::url('/search'), 'kind' => 'search'],
            'bookmarks'     => ['prefix' => 'Przegląda zapisane wątki', 'target' => null, 'text' => 'Przegląda zapisane wątki', 'url' => null, 'kind' => 'bookmarks'],
            'attachments'   => ['prefix' => 'Zarządza załącznikami', 'target' => null, 'text' => 'Zarządza załącznikami', 'url' => null, 'kind' => 'attachments'],
            'notifications' => ['prefix' => 'Sprawdza powiadomienia', 'target' => null, 'text' => 'Sprawdza powiadomienia', 'url' => null, 'kind' => 'notifications'],
            'mod'           => $this->permissions->isStaff($viewer)
                ? ['prefix' => 'Panel moderatora', 'target' => null, 'text' => 'Panel moderatora', 'url' => null, 'kind' => 'mod']
                : ['prefix' => 'Przegląda forum', 'target' => null, 'text' => 'Przegląda forum', 'url' => View::url('/'), 'kind' => 'home'],
            'admin'         => $this->permissions->isStaff($viewer)
                ? ['prefix' => 'Panel administracyjny', 'target' => null, 'text' => 'Panel administracyjny', 'url' => null, 'kind' => 'admin']
                : ['prefix' => 'Przegląda forum', 'target' => null, 'text' => 'Przegląda forum', 'url' => View::url('/'), 'kind' => 'home'],
            default         => ['prefix' => 'Przegląda stronę główną', 'target' => null, 'text' => 'Przegląda stronę główną', 'url' => View::url('/'), 'kind' => 'home'],
        };
    }

    /**
     * Usuwa tytuły/ID prywatnych wątków z listy obecności, jeśli oglądający nie ma prawa can_read,
     * i dołącza bezpieczny opis tego, co użytkownik aktualnie przegląda.
     *
     * @param array<int, array<string, mixed>> $members
     * @return array<int, array<string, mixed>>
     */
    private function sanitizeOnlineMembersForViewer(?array $user, array $members): array
    {
        $permCache = [];
        $out = [];
        foreach ($members as $m) {
            $fid = isset($m['forum_id']) ? (int) $m['forum_id'] : 0;
            if ($fid > 0) {
                if (!array_key_exists($fid, $permCache)) {
                    $p = $this->permissions->forForum($user, $fid);
                    $permCache[$fid] = !empty($p['can_view']) && !empty($p['can_read']);
                }
                if (!$permCache[$fid]) {
                    $m['topic_id'] = null;
                    $m['topic_title'] = null;
                    $m['topic_slug'] = null;
                    $m['forum_name'] = null;
                    $m['forum_slug'] = null;
                    $m['page_type'] = 'home';
                }
            }
            $act = $this->describePresenceActivity($user, $m, (int) ($m['id'] ?? 0), $permCache);
            $m['viewing_text'] = $act['text'];
            $m['viewing_prefix'] = $act['prefix'];
            $m['viewing_target'] = $act['target'];
            $m['viewing_url'] = $act['url'];
            unset($m['forum_id']);
            $out[] = $m;
        }
        return $out;
    }

    private function outputLivePayload(?array $user, ?int $topicId, bool $includeHomeWidgets = true): void
    {
        $canReadTopic = false;
        $topicState = null;
        $topicReaders = [];
        if ($topicId !== null && $topicId > 0) {
            $t = $this->topics->findById($topicId);
            if ($t) {
                $perms = $this->permissions->forForum($user, (int) $t['forum_id']);
                $canReadTopic = !empty($perms['can_view']) && !empty($perms['can_read']);
            }
            if ($canReadTopic) {
                $state = $this->topics->topicRealtimeState($topicId);
                if ($state) {
                    $topicState = [
                        'posts_count'      => (int) $state['posts_count'],
                        'last_post_id'     => (int) ($state['last_post_id'] ?? 0),
                        'last_post_at'     => (int) ($state['last_post_at'] ?? 0),
                        'last_poster_name' => (string) ($state['last_poster_name'] ?? ''),
                    ];
                }
                foreach ($this->topics->listTopicReaders($topicId, 60) as $r) {
                    $rId = (int) ($r['member_id'] ?? 0);
                    $rName = (string) ($r['username'] ?? 'Użytkownik');
                    $rSlug = (string) ($r['slug'] ?? strtolower($rName));
                    $rAt = (int) ($r['read_at'] ?? 0);
                    $topicReaders[] = [
                        'member_id'     => $rId,
                        'username'      => $rName,
                        'username_html' => View::formatUsername(
                            $rName,
                            $r['group_color'] ?? null,
                            $r['group_prefix'] ?? null,
                            $r['group_suffix'] ?? null,
                            $r['group_name'] ?? null
                        ),
                        'profile_url'   => View::url('/member/' . $rId . '-' . urlencode($rSlug)),
                        'avatar_url'    => View::safeMediaUrl($r['avatar_url'] ?? null),
                        'is_online'     => View::isOnline(isset($r['last_activity_at']) ? (int) $r['last_activity_at'] : null),
                        'read_at'       => $rAt,
                        'read_date'     => $rAt > 0 ? date('d.m.Y H:i', $rAt) : '—',
                        'read_relative' => View::formatRelativeTime($rAt),
                    ];
                }
            }
        }

        $safeTopicIdForPresence = $canReadTopic ? $topicId : null;
        $snapshot = $this->presence !== null
            ? $this->presence->activeSnapshot($safeTopicIdForPresence, 1200, 24)
            : [
                'online_members'       => $this->members->onlineMembers(24, 1200),
                'online_members_count' => $this->members->countOnline(1200),
                'online_guests_count'  => 0,
                'topic_members'        => [],
                'topic_guests_count'   => 0,
            ];

        $onlineMembers = $this->sanitizeOnlineMembersForViewer($user, $snapshot['online_members'] ?? []);

        $latestActivity = null;
        $forumStatsPayload = null;
        $recent24hCount = null;
        if ($includeHomeWidgets) {
            $latestRaw = $this->filterReadableTopics($user, $this->topics->latestGlobal(24), 8);
            $latestActivity = [];
            foreach ($latestRaw as $lt) {
                $ltId = (int) $lt['id'];
                $ltSlug = (string) ($lt['slug'] ?? 'temat');
                $lpId = (int) ($lt['last_poster_id'] ?? 0);
                $lpName = (string) ($lt['last_poster_name'] ?? $lt['author_name'] ?? 'Gość');
                $lpSlug = (string) ($lt['last_poster_slug'] ?? strtolower($lpName));
                $latestActivity[] = [
                    'id'                 => $ltId,
                    'title'              => (string) $lt['title'],
                    'url'                => View::url("/topic/{$ltId}-" . urlencode($ltSlug)),
                    'forum_name'         => (string) ($lt['forum_name'] ?? ''),
                    'forum_url'          => View::url('/forum/' . (int) $lt['forum_id'] . '-' . urlencode((string) ($lt['forum_slug'] ?? 'dzial'))),
                    'last_poster_id'     => $lpId,
                    'last_poster_name'   => $lpName,
                    'last_poster_html'   => View::formatUsername(
                        $lpName,
                        $lt['last_poster_color'] ?? null,
                        $lt['last_poster_prefix'] ?? null,
                        $lt['last_poster_suffix'] ?? null,
                        $lt['last_poster_group'] ?? null
                    ),
                    'last_poster_url'    => $lpId > 0 ? View::url('/member/' . $lpId . '-' . urlencode($lpSlug)) : null,
                    'last_poster_avatar' => View::safeMediaUrl($lt['last_poster_avatar'] ?? null),
                    'last_poster_color'  => View::avatarBgColor($lt['last_poster_color'] ?? null, $lpName),
                    'relative_time'      => View::formatRelativeTime((int) ($lt['last_post_at'] ?? time())),
                    'last_post_at'       => (int) ($lt['last_post_at'] ?? 0),
                    'posts_count'        => (int) ($lt['posts_count'] ?? 1),
                    'prefix_label'       => !empty($lt['prefix_label']) ? (string) $lt['prefix_label'] : null,
                    'prefix_color'       => !empty($lt['prefix_color']) ? (string) $lt['prefix_color'] : null,
                ];
            }

            $stats = $this->members->stats();
            $chatSummaryLive = $this->chat !== null ? $this->chat->statsSummary() : ['messages' => 0];
            $forumStatsPayload = [
                'members'       => (int) ($stats['members'] ?? 0),
                'topics'        => (int) ($stats['topics'] ?? 0),
                'posts'         => (int) ($stats['posts'] ?? 0),
                'chat-messages' => (int) ($chatSummaryLive['messages'] ?? 0),
            ];
            $recent24hCount = $this->presence !== null ? $this->presence->countRecentOnline(24) : null;
        }

        $latestUnreadNotifs = [];
        if ($user) {
            $rawUnread = $this->notifications->recentUnreadForMember((int) $user['id'], 5);
            foreach ($rawUnread as $un) {
                $nType = (string) ($un['type'] ?? 'system');
                $nTopicId = !empty($un['topic_id']) ? (int) $un['topic_id'] : null;
                $nPostId = !empty($un['post_id']) ? (int) $un['post_id'] : null;
                $nUrl = View::url(NotificationRepository::resolveTargetUrl($un, $user));
                $latestUnreadNotifs[] = [
                    'id'                => (int) ($un['id'] ?? 0),
                    'type'              => $nType,
                    'actor_name'        => (string) ($un['actor_name'] ?? ''),
                    'message'           => (string) ($un['message'] ?? ''),
                    'topic_id'          => $nTopicId,
                    'post_id'           => $nPostId,
                    'reaction_emoji'    => $un['reaction_emoji'] ?? null,
                    'reaction_label'    => $un['reaction_label'] ?? null,
                    'reaction_icon_url' => $un['reaction_icon_url'] ?? null,
                    'icon_html'         => View::notificationIconHtml($un),
                    'relative_time'     => View::formatRelativeTime((int) ($un['created_at'] ?? time())),
                    'url'               => $nUrl,
                    'kind_label'        => match ($nType) {
                        'reaction'    => 'Nowa reakcja na Twój post',
                        'reply'       => 'Nowa odpowiedź w temacie',
                        'mention'     => 'Wzmianka o Tobie',
                        'donation'    => 'Nowe wsparcie',
                        'warning'     => 'Ostrzeżenie moderacyjne',
                        'achievement' => 'Nowe osiągnięcie',
                        'message'     => 'Nowa wiadomość prywatna',
                        default       => 'Nowe powiadomienie',
                    },
                ];
            }
        }

        echo json_encode([
            'ok'                          => true,
            'server_time'                 => time(),
            'unread_count'                => $user ? $this->notifications->unreadCount((int) $user['id']) : 0,
            'unread_messages_count'       => ($user && $this->messages !== null) ? $this->messages->unreadCountForMember((int) $user['id']) : 0,
            'latest_unread_notifications' => $latestUnreadNotifs,
            'online_members'              => $onlineMembers,
            'online_members_count'        => (int) $snapshot['online_members_count'],
            'online_guests_count'         => (int) $snapshot['online_guests_count'],
            'topic_members'               => $canReadTopic ? $snapshot['topic_members'] : [],
            'topic_guests_count'          => $canReadTopic ? (int) $snapshot['topic_guests_count'] : 0,
            'topic_state'                 => $topicState,
            'topic_readers'               => $topicReaders,
            'topic_readers_count'         => count($topicReaders),
            'latest_activity'             => $latestActivity,
            'forum_stats'                 => $forumStatsPayload,
            'recent_24h_count'            => $recent24hCount,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiOnlineTimePing(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($this->onlineTime === null) {
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }
        $user = $this->auth->currentMember();
        if (!$user || !empty($user['is_banned'])) {
            http_response_code(401);
            echo json_encode(['ok' => false], JSON_UNESCAPED_UNICODE);
            return;
        }
        if ($this->presence !== null && $this->presence->isBotRequest()) {
            echo json_encode(['ok' => true, 'credited' => 0], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null))) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'csrf_token' => Csrf::token()], JSON_UNESCAPED_UNICODE);
            return;
        }

        $clientSec = (int) ($_POST['active_sec'] ?? 30);
        $res = $this->onlineTime->recordActivePing((int) $user['id'], $clientSec);

        echo json_encode([
            'ok'            => true,
            'credited'      => (int) ($res['credited'] ?? 0),
            'today_seconds' => (int) ($res['today_seconds'] ?? 0),
            'total_seconds' => (int) ($res['total_seconds'] ?? 0),
            'capped'        => !empty($res['capped']),
            'formatted'     => OnlineTimeRepository::formatDuration((int) ($res['total_seconds'] ?? 0)),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiOnlineTimeTop(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        $period = (string) ($_GET['period'] ?? 'week');
        if (!in_array($period, ['week', 'month', 'year', 'all'], true)) {
            $period = 'week';
        }
        $rows = $this->onlineTime !== null ? $this->onlineTime->topMembers($period, 5) : [];

        echo json_encode([
            'ok'     => true,
            'period' => $period,
            'rows'   => $rows,
        ], JSON_UNESCAPED_UNICODE);
    }
}
