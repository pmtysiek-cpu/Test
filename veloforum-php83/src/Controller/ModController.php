<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\ModRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\TopicRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\HtmlSanitizer;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;

final class ModController
{
    public function __construct(
        private readonly View $view,
        private readonly ModRepository $mods,
        private readonly AdminRepository $admin,
        private readonly ForumRepository $forums,
        private readonly TopicRepository $topics,
        private readonly NotificationRepository $notifications,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly PermissionService $permissions
    ) {
    }

    public function index(): void
    {
        $user = $this->requireModerator();
        $tab = (string) ($_GET['tab'] ?? 'reports');
        $allowedTabs = ['reports', 'queue', 'notes', 'topics', 'warnings', 'logs'];
        if (!in_array($tab, $allowedTabs, true)) {
            $tab = 'reports';
        }

        $isGlobalStaff = $this->permissions->isGlobalStaff($user);
        $allowedForumIds = $isGlobalStaff ? null : $this->permissions->moderatedForumIds($user);
        $allForums = $this->forums->allOrdered();
        $supervisedForums = [];
        if ($allowedForumIds !== null) {
            $set = array_flip($allowedForumIds);
            foreach ($allForums as $f) {
                if (isset($set[(int) $f['id']])) {
                    $supervisedForums[] = $f;
                }
            }
        }

        $allReports = $this->mods->listReports(null, 200, $allowedForumIds);
        $allHiddenPosts = $this->mods->hiddenPosts(200, $allowedForumIds);
        $allModNoted = $this->mods->postsWithModNotes(200, $allowedForumIds);
        $allRecentTopics = $this->mods->recentTopicsForMod(200, $allowedForumIds);
        $allMembersRaw = $this->admin->listMembers('', 200);
        $bannedMembersCount = 0;
        $warnedMembersCount = 0;
        foreach ($allMembersRaw as $mRow) {
            if ((int) ($mRow['is_banned'] ?? 0) === 1) {
                $bannedMembersCount++;
            }
            if ((int) ($mRow['warning_points'] ?? 0) > 0) {
                $warnedMembersCount++;
            }
        }
        $sanctionFilter = (string) ($_GET['status'] ?? 'all');
        if (!in_array($sanctionFilter, ['all', 'banned', 'warned'], true)) {
            $sanctionFilter = 'all';
        }
        $allMembers = array_values(array_filter(
            $allMembersRaw,
            static function (array $mRow) use ($sanctionFilter): bool {
                if ($sanctionFilter === 'banned') {
                    return (int) ($mRow['is_banned'] ?? 0) === 1;
                }
                if ($sanctionFilter === 'warned') {
                    return (int) ($mRow['warning_points'] ?? 0) > 0;
                }
                return true;
            }
        ));
        usort($allMembers, static function (array $a, array $b): int {
            $banCmp = ((int) ($b['is_banned'] ?? 0)) <=> ((int) ($a['is_banned'] ?? 0));
            if ($banCmp !== 0) {
                return $banCmp;
            }
            $warnCmp = ((int) ($b['warning_points'] ?? 0)) <=> ((int) ($a['warning_points'] ?? 0));
            if ($warnCmp !== 0) {
                return $warnCmp;
            }
            return ((int) ($b['id'] ?? 0)) <=> ((int) ($a['id'] ?? 0));
        });
        $allModLogs = $this->mods->recentLogs(200);

        $perPage = 10;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $slice = static function (array $items, bool $active) use ($page, $perPage): array {
            if (!$active) {
                return array_slice($items, 0, $perPage);
            }
            $totalPages = max(1, (int) ceil(count($items) / $perPage));
            $safePage = min($page, $totalPages);
            return array_slice($items, ($safePage - 1) * $perPage, $perPage);
        };

        $openReportsCount = 0;
        foreach ($allReports as $r) {
            if (($r['status'] ?? '') === 'open') {
                $openReportsCount++;
            }
        }
        $weeklyStats = $this->mods->weeklyModerationStats($allowedForumIds);

        $this->view->render('mod', [
            'pageTitle'          => 'Panel Moderatora (ModCP)',
            'tab'                => $tab,
            'page'               => $page,
            'perPage'            => $perPage,
            'isGlobalStaff'      => $isGlobalStaff,
            'supervisedForums'   => $supervisedForums,
            'weeklyStats'        => $weeklyStats,
            'reports'            => $slice($allReports, $tab === 'reports'),
            'reportsTotal'       => count($allReports),
            'openReportsCount'   => $openReportsCount,
            'hiddenPosts'        => $slice($allHiddenPosts, $tab === 'queue'),
            'hiddenPostsTotal'   => count($allHiddenPosts),
            'modNotedPosts'      => $slice($allModNoted, $tab === 'notes'),
            'modNotedTotal'      => count($allModNoted),
            'recentTopics'       => $slice($allRecentTopics, $tab === 'topics'),
            'recentTopicsTotal'  => count($allRecentTopics),
            'forums'             => $allForums,
            'members'            => $slice($allMembers, $tab === 'warnings'),
            'membersTotal'       => count($allMembers),
            'membersAllTotal'    => count($allMembersRaw),
            'bannedMembersCount' => $bannedMembersCount,
            'warnedMembersCount' => $warnedMembersCount,
            'sanctionFilter'     => $sanctionFilter,
            'modLogs'            => $slice($allModLogs, $tab === 'logs'),
            'modLogsTotal'       => count($allModLogs),
            'currentUser'        => $user,
            'canAccessModCp'     => true,
            'unreadCount'       => $this->notifications->unreadCount((int) $user['id']),
            'flash'             => (string) ($_GET['saved'] ?? ''),
            'seo'               => $this->seo->build([
                'title'  => 'Panel Moderatora — VeloForum',
                'path'   => '/mod',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
    }

    public function reportPost(array $params): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        $this->verifyCsrf();

        if ((int) ($user['is_banned'] ?? 0) === 1 || $this->auth->isIpBanned() !== null) {
            $this->view->renderError(403, 'Konto ograniczone', 'Zablokowane konto lub adres IP nie może wysyłać zgłoszeń.', [
                'errorArea'   => 'Zgłoszenia',
                'currentUser' => $user,
            ]);
        }

        $now = time();
        $repBucket = is_array($_SESSION['_vf_report_rl'] ?? null) ? $_SESSION['_vf_report_rl'] : [];
        $repBucket = array_values(array_filter($repBucket, static fn ($ts): bool => is_int($ts) && ($now - $ts) < 600));
        if (count($repBucket) >= 8) {
            $_SESSION['_vf_report_rl'] = $repBucket;
            $this->auth->logSecurityEvent('spam_blocked', (int) $user['id'], (string) $user['username'], 'Przekroczony limit zgłoszeń postów (8 / 10 min).');
            $this->view->renderError(429, 'Zbyt wiele zgłoszeń', 'Osiągnięto limit wysyłania zgłoszeń. Odczekaj chwilę przed kolejnym zgłoszeniem.', [
                'errorArea'   => 'Zgłoszenia',
                'currentUser' => $user,
            ]);
        }

        $postId = (int) ($params['id'] ?? 0);
        $post = $this->topics->findPostById($postId);
        $topic = $post ? $this->topics->findById((int) $post['topic_id']) : null;
        if (!$post || !$topic || !$this->permissions->forForum($user, (int) $topic['forum_id'])['can_read']) {
            $this->view->renderError(404, 'Nie znaleziono posta', 'Zgłaszany wpis nie istnieje lub nie masz do niego dostępu.', [
                'errorArea'   => 'Zgłoszenia',
                'currentUser' => $user,
            ]);
        }

        $category = trim((string) ($_POST['category'] ?? 'other'));
        if (!in_array($category, ['spam', 'abuse', 'offtopic', 'nsfw', 'other'], true)) {
            $category = 'other';
        }
        $reason = mb_substr(trim(HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['reason'] ?? ''))), 0, 500);
        if ($reason !== '') {
            $repBucket[] = $now;
            $_SESSION['_vf_report_rl'] = $repBucket;
            $this->mods->createReport(
                $postId,
                (int) $post['topic_id'],
                (int) $user['id'],
                (string) $user['username'],
                $category,
                $reason
            );
        }

        View::redirect("/topic/{$post['topic_id']}?reported=1#post-{$postId}");
    }

    public function handleReport(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $reportId = (int) ($_POST['report_id'] ?? 0);
        $decision = (string) ($_POST['decision'] ?? 'resolve');
        $note = trim((string) ($_POST['note'] ?? ''));
        $report = $this->mods->findReportById($reportId);

        if ($report) {
            $topic = $this->topics->findById((int) $report['topic_id']);
            if ($topic && !$this->permissions->forForum($user, (int) $topic['forum_id'])['can_moderate']) {
                http_response_code(403);
                exit('Brak uprawnień do moderowania tego działu.');
            }

            $status = $decision === 'dismiss' ? 'dismissed' : 'resolved';
            $this->mods->resolveReport(
                $reportId,
                $status,
                (int) $user['id'],
                (string) $user['username'],
                $note
            );

            if ($decision === 'resolve_hide') {
                $this->topics->setPostApproval((int) $report['post_id'], false);
                $this->mods->logAction(
                    (int) $user['id'],
                    (string) $user['username'],
                    'hide_post',
                    'post',
                    (int) $report['post_id'],
                    "Ukryto post #{$report['post_id']} w wyniku zgłoszenia #{$reportId}"
                );
            } elseif ($decision === 'resolve_warn') {
                $reportedPost = $this->topics->findPostById((int) $report['post_id']);
                $postAuthorId = $reportedPost ? (int) ($reportedPost['author_id'] ?? 0) : 0;
                if ($postAuthorId > 0 && $postAuthorId !== (int) $user['id']) {
                    $targetMember = $this->admin->findMemberById($postAuthorId);
                    $actorIsAdmin = (int) ($user['is_admin'] ?? 0) === 1;
                    $actorIsGlobalStaff = $this->permissions->isGlobalStaff($user);
                    $targetIsAdmin = $targetMember !== null && (int) ($targetMember['is_admin'] ?? 0) === 1;
                    $targetIsMod = $targetMember !== null && (int) ($targetMember['is_moderator'] ?? 0) === 1;
                    $canWarnTarget = $targetMember !== null
                        && !($targetIsAdmin && !$actorIsAdmin)
                        && !($targetIsMod && !$actorIsAdmin && !$actorIsGlobalStaff);
                    if ($canWarnTarget) {
                        $warnReason = $note !== '' ? $note : 'Ostrzeżenie za zgłoszony post #' . (int) $report['post_id'];
                        $this->mods->issueWarning($postAuthorId, 1, false, $warnReason, null);
                        $this->notifications->create(
                            $postAuthorId,
                            (int) $user['id'],
                            (string) $user['username'],
                            'system',
                            (int) $report['topic_id'],
                            (int) $report['post_id'],
                            "Otrzymałeś +1 pkt ostrzeżeń w związku ze zgłoszeniem: {$warnReason}"
                        );
                        $this->mods->logAction(
                            (int) $user['id'],
                            (string) $user['username'],
                            'warn_from_report',
                            'member',
                            $postAuthorId,
                            "Ostrzeżenie +1 pkt ze zgłoszenia #{$reportId}: {$warnReason}"
                        );
                    }
                }
            } elseif ($decision === 'resolve_note') {
                $noteType = strtolower(trim((string) ($_POST['mod_note_type'] ?? 'warning')));
                if (!in_array($noteType, ['info', 'warning', 'danger', 'success', 'rule'], true)) {
                    $noteType = 'warning';
                }
                $noteBody = $note !== '' ? $note : 'Post został sprawdzony przez moderację w związku ze zgłoszeniem.';
                $this->topics->updatePostModNote(
                    (int) $report['post_id'],
                    $noteBody,
                    (int) $user['id'],
                    (string) $user['username'],
                    $noteType
                );
                $typeLabel = View::modNoteMeta($noteType)['short'];
                $this->mods->logAction(
                    (int) $user['id'],
                    (string) $user['username'],
                    'mod_note_set',
                    'post',
                    (int) $report['post_id'],
                    "[{$typeLabel}] Dodano notatkę ze zgłoszenia #{$reportId}: " . mb_substr($noteBody, 0, 120)
                );
            }

            $this->mods->logAction(
                (int) $user['id'],
                (string) $user['username'],
                $status === 'dismissed' ? 'dismiss_report' : 'resolve_report',
                'report',
                $reportId,
                $note !== '' ? $note : "Zamknięto zgłoszenie #{$reportId} ({$status})"
            );
        }

        View::redirect('/mod?tab=reports&saved=report');
    }

    public function togglePostApproval(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $postId = (int) ($_POST['post_id'] ?? 0);
        $action = (string) ($_POST['action'] ?? 'approve');
        $post = $this->topics->findPostById($postId);

        if ($post) {
            $topic = $this->topics->findById((int) $post['topic_id']);
            if ($topic && !$this->permissions->forForum($user, (int) $topic['forum_id'])['can_moderate']) {
                http_response_code(403);
                exit('Brak uprawnień do moderowania tego działu.');
            }

            if ($action === 'delete') {
                $this->topics->deletePost($postId);
                $this->mods->logAction(
                    (int) $user['id'],
                    (string) $user['username'],
                    'delete_post',
                    'post',
                    $postId,
                    "Usunięto post #{$postId} z tematu #{$post['topic_id']}"
                );
            } else {
                $approve = $action === 'approve';
                $this->topics->setPostApproval($postId, $approve);
                $this->mods->logAction(
                    (int) $user['id'],
                    (string) $user['username'],
                    $approve ? 'approve_post' : 'hide_post',
                    'post',
                    $postId,
                    ($approve ? 'Przywrócono' : 'Ukryto') . " post #{$postId}"
                );
            }
        }

        $redirect = (string) ($_POST['redirect'] ?? '/mod?tab=queue&saved=post');
        View::redirect($redirect !== '' ? $redirect : '/mod?tab=queue&saved=post');
    }

    public function clearModNote(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $postId = (int) ($_POST['post_id'] ?? 0);
        $post = $postId > 0 ? $this->topics->findPostById($postId) : null;
        if ($post) {
            $topic = $this->topics->findById((int) $post['topic_id']);
            if ($topic && !$this->permissions->forForum($user, (int) $topic['forum_id'])['can_moderate']) {
                http_response_code(403);
                exit('Brak uprawnień do moderowania tego działu.');
            }
            $this->topics->updatePostModNote($postId, null, (int) $user['id'], (string) $user['username']);
            $this->mods->logAction(
                (int) $user['id'],
                (string) $user['username'],
                'mod_note_clear',
                'post',
                $postId,
                "Usunięto notatkę moderatora przy poście #{$postId} z poziomu ModCP"
            );
        }

        View::redirect('/mod?tab=notes&saved=note_cleared');
    }

    public function moveTopic(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $topicId = (int) ($_POST['topic_id'] ?? 0);
        $targetForumId = (int) ($_POST['target_forum_id'] ?? 0);
        $redirect = trim((string) ($_POST['redirect'] ?? ''));
        $topic = $topicId > 0 ? $this->topics->findById($topicId) : null;
        $targetForum = $targetForumId > 0 ? $this->forums->findById($targetForumId) : null;
        if (
            $topic
            && $targetForum
            && (int) ($targetForum['is_category'] ?? 0) === 0
            && trim((string) ($targetForum['redirect_url'] ?? '')) === ''
            && $targetForumId !== (int) $topic['forum_id']
        ) {
            if (!$this->permissions->forForum($user, (int) $topic['forum_id'])['can_moderate']) {
                http_response_code(403);
                exit('Brak uprawnień do przenoszenia tematów z tego działu.');
            }
            $targetPerms = $this->permissions->forForum($user, $targetForumId);
            if (!$targetPerms['can_view']) {
                http_response_code(403);
                exit('Brak dostępu do wskazanego działu docelowego.');
            }
            $this->topics->moveTopic($topicId, $targetForumId);
            $this->mods->logAction(
                (int) $user['id'],
                (string) $user['username'],
                'move_topic',
                'topic',
                $topicId,
                "Przeniesiono temat #{$topicId} do działu „{$targetForum['name']}” (#{$targetForumId})"
            );
            $_SESSION['_vf_topic_flash'] = 'Przeniesiono temat do działu „' . (string) $targetForum['name'] . '”.';
        }

        View::redirect($redirect !== '' ? $redirect : '/mod?tab=topics&saved=moved');
    }

    public function warnMember(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $memberId = (int) ($_POST['member_id'] ?? 0);
        $points = max(0, min(10, (int) ($_POST['points'] ?? 1)));
        $reason = trim((string) ($_POST['reason'] ?? 'Naruszenie regulaminu społeczności.'));
        $applyBan = !empty($_POST['apply_ban']);
        $banHours = (int) ($_POST['ban_hours'] ?? 0);
        $bannedUntil = ($applyBan && $banHours > 0) ? time() + ($banHours * 3600) : null;

        if ($memberId > 0 && $memberId !== (int) $user['id']) {
            $targetMember = $this->admin->findMemberById($memberId);
            if (!$targetMember) {
                View::redirect('/mod?tab=warnings');
            }
            $actorIsAdmin = (int) ($user['is_admin'] ?? 0) === 1;
            $actorIsGlobalStaff = $this->permissions->isGlobalStaff($user);
            $targetIsAdmin = (int) ($targetMember['is_admin'] ?? 0) === 1;
            $targetIsMod = (int) ($targetMember['is_moderator'] ?? 0) === 1;
            if ($targetIsAdmin && !$actorIsAdmin) {
                http_response_code(403);
                exit('Brak uprawnień do nakładania ostrzeżeń lub blokad na konto Administratora.');
            }
            if ($targetIsMod && !$actorIsAdmin && !$actorIsGlobalStaff) {
                http_response_code(403);
                exit('Brak uprawnień do nakładania sankcji na członka globalnej moderacji.');
            }
            if ($applyBan && $targetIsMod && !$actorIsAdmin) {
                http_response_code(403);
                exit('Blokadę konta moderatora może nałożyć wyłącznie Administrator.');
            }

            $this->mods->issueWarning($memberId, $points, $applyBan, $reason, $bannedUntil);
            $this->notifications->create(
                $memberId,
                (int) $user['id'],
                (string) $user['username'],
                'system',
                null,
                null,
                "Otrzymałeś ostrzeżenie (+{$points} pkt) od moderatora: {$reason}"
            );
            $this->mods->logAction(
                (int) $user['id'],
                (string) $user['username'],
                $applyBan ? 'warn_and_ban' : 'warn_member',
                'member',
                $memberId,
                "Nadano +{$points} pkt ostrzeżeń" . ($applyBan ? ' oraz blokadę konta' : '') . ": {$reason}"
            );
        }

        View::redirect('/mod?tab=warnings&saved=warn');
    }

    public function clearSanctions(): void
    {
        $user = $this->requireModerator();
        $this->verifyCsrf();

        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($memberId > 0) {
            if ($memberId === (int) $user['id']) {
                http_response_code(403);
                exit('Nie możesz samodzielnie zdjąć ostrzeżeń ani blokady z własnego konta.');
            }
            $targetMember = $this->admin->findMemberById($memberId);
            if (!$targetMember) {
                View::redirect('/mod?tab=warnings');
            }
            $actorIsAdmin = (int) ($user['is_admin'] ?? 0) === 1;
            $actorIsGlobalStaff = $this->permissions->isGlobalStaff($user);
            if ((int) ($targetMember['is_admin'] ?? 0) === 1 && !$actorIsAdmin) {
                http_response_code(403);
                exit('Brak uprawnień do modyfikacji sankcji konta Administratora.');
            }
            if ((int) ($targetMember['is_moderator'] ?? 0) === 1 && !$actorIsAdmin && !$actorIsGlobalStaff) {
                http_response_code(403);
                exit('Brak uprawnień do modyfikacji sankcji członka globalnej moderacji.');
            }

            $this->mods->clearSanctions($memberId);
            $this->notifications->create(
                $memberId,
                (int) $user['id'],
                (string) $user['username'],
                'system',
                null,
                null,
                'Moderator wyzerował Twoje punkty ostrzeżeń i zdjął ewentualną blokadę konta.'
            );
            $this->mods->logAction(
                (int) $user['id'],
                (string) $user['username'],
                'clear_sanctions',
                'member',
                $memberId,
                "Wyzerowano ostrzeżenia oraz zdjęto blokadę konta użytkownika #{$memberId}"
            );
        }

        View::redirect('/mod?tab=warnings&saved=cleared');
    }

    private function requireModerator(): array
    {
        $user = $this->auth->currentMember();
        if (
            !$user
            || (int) ($user['is_banned'] ?? 0) === 1
            || $this->auth->isIpBanned() !== null
            || !$this->permissions->canAccessModCp($user)
        ) {
            $this->view->renderError(
                403,
                'Brak uprawnień do Panelu Moderatora (ModCP)',
                'Dostęp do ModCP wymaga aktywnej roli Moderatora, Opiekuna kategorii lub Administratora.',
                [
                    'errorArea'   => 'Panel Moderatora (ModCP)',
                    'errorHint'   => $user
                        ? 'Wróć na forum lub skontaktuj się z administracją, jeśli powinieneś posiadać rolę moderatorską.'
                        : 'Zaloguj się na konto członka ekipy forum, aby otworzyć ModCP.',
                    'currentUser' => $user,
                ]
            );
        }
        return $user;
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::verify($_POST['_csrf'] ?? null) || !Csrf::verifySameOrigin()) {
            $this->view->renderError(
                403,
                'Nieprawidłowy token bezpieczeństwa',
                'Sesja formularza wygasła lub żądanie nie przeszło weryfikacji bezpieczeństwa. Wróć i spróbuj ponownie.',
                [
                    'errorArea'   => 'Ochrona sesji',
                    'currentUser' => $this->auth->currentMember(),
                ]
            );
        }
    }
}
