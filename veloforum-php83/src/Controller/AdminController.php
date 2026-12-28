<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AchievementRepository;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ChallengeRepository;
use VeloForum\Repository\ChatRepository;
use VeloForum\Repository\CustomEmojiRepository;
use VeloForum\Repository\DonationRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\ModTemplateRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\ReactionRepository;
use VeloForum\Repository\ServerRepository;
use VeloForum\Service\AmxBansService;
use VeloForum\Service\AuthService;
use VeloForum\Service\GameQService;
use VeloForum\Service\PayPalService;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;
use VeloForum\Service\UploadService;

final class AdminController
{
    /**
     * @param array<string, mixed> $paypalEnvConfig
     */
    public function __construct(
        private readonly View $view,
        private readonly AdminRepository $admin,
        private readonly ForumRepository $forums,
        private readonly ReactionRepository $reactions,
        private readonly NotificationRepository $notifications,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly string $publicRoot = '',
        private readonly ?AchievementRepository $achievements = null,
        private readonly ?ChatRepository $chat = null,
        private readonly ?CustomEmojiRepository $customEmojis = null,
        private readonly ?ChallengeRepository $challenges = null,
        private readonly ?UploadService $uploads = null,
        private readonly ?DonationRepository $donations = null,
        private readonly ?DonationController $donationCtrl = null,
        private readonly array $paypalEnvConfig = [],
        private readonly ?ServerRepository $servers = null,
        private readonly ?PermissionService $permissions = null,
        private readonly ?ModTemplateRepository $modTemplates = null,
        private readonly ?AmxBansService $amxBans = null
    ) {
    }

    public function index(): void
    {
        $user = $this->requireAcpAccess();
        $allowedModules = $this->permissions
            ? $this->permissions->allowedAcpModules($user)
            : PermissionService::ACP_MODULES;
        $requestedTab = (string) ($_GET['tab'] ?? ($allowedModules[0] ?? 'overview'));
        if ($requestedTab === 'permissions') {
            $requestedTab = 'groups';
        }
        $tab = in_array($requestedTab, $allowedModules, true)
            ? $requestedTab
            : ($allowedModules[0] ?? 'overview');
        $memberQuery = trim((string) ($_GET['q'] ?? ''));
        $memberFilter = (string) ($_GET['filter'] ?? 'all');
        if (!in_array($memberFilter, ['all', 'staff', 'warned', 'banned'], true)) {
            $memberFilter = 'all';
        }
        $editMemberId = (int) ($_GET['edit'] ?? 0);
        $editingMember = $editMemberId > 0 ? $this->admin->findMemberById($editMemberId) : null;
        $needForums = in_array($tab, ['forums', 'mod_templates'], true);
        $forums = $needForums ? $this->forums->allOrdered() : [];
        $groups = $this->admin->listGroups();
        $editForumId = (int) ($_GET['edit_forum'] ?? 0);
        $editGroupId = (int) ($_GET['edit_group'] ?? ($_GET['group_id'] ?? 0));

        $editingForum = null;
        if ($editForumId > 0 && $needForums) {
            foreach ($forums as $f) {
                if ((int) $f['id'] === $editForumId) {
                    $editingForum = $f;
                    break;
                }
            }
        }

        $editingGroup = null;
        if ($editGroupId > 0) {
            foreach ($groups as $g) {
                if ((int) $g['id'] === $editGroupId) {
                    $editingGroup = $g;
                    break;
                }
            }
        }

        $allAcpMembers = $tab === 'members'
            ? $this->admin->listMembers($memberQuery, 300, $memberFilter)
            : [];
        $allCustomEmojis = ($this->customEmojis && $tab === 'emojis')
            ? $this->customEmojis->listAll()
            : [];
        $customEmojisTotal = $tab === 'emojis'
            ? count($allCustomEmojis)
            : (($this->customEmojis && $tab === 'overview') ? $this->customEmojis->countAll() : 0);
        $allRecentAwards = ($this->achievements && $tab === 'achievements')
            ? $this->achievements->recentAwards(150)
            : [];

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $membersPerPage = 15;
        $emojisPerPage = 18;
        $awardsPerPage = 12;

        $membersPage = $tab === 'members' ? min($page, max(1, (int) ceil(count($allAcpMembers) / $membersPerPage))) : 1;
        $emojisPage = $tab === 'emojis' ? min($page, max(1, (int) ceil(count($allCustomEmojis) / $emojisPerPage))) : 1;
        $awardsPage = $tab === 'achievements' ? min($page, max(1, (int) ceil(count($allRecentAwards) / $awardsPerPage))) : 1;

        $siteSettings = $this->admin->settings();
        $paypalSvc = new PayPalService($this->paypalEnvConfig, $siteSettings);
        // Never expose stored PayPal, AMXBans DB, or Steam Web API secrets back into view HTML
        $safeSettings = $siteSettings;
        $safeSettings['paypal_client_secret'] = '';
        $safeSettings['amxbans_db_pass'] = '';
        $safeSettings['steam_web_api_key'] = '';
        $steamApiKeySet = trim((string) ($siteSettings['steam_web_api_key'] ?? '')) !== '';

        $amxCfg = ($tab === 'amxbans' && $this->amxBans) ? $this->amxBans->config() : null;
        $amxSub = (string) ($_GET['sub'] ?? 'database');
        if (!in_array($amxSub, ['database', 'servers', 'admins', 'bans'], true)) {
            $amxSub = 'database';
        }
        $amxAdminsList = [];
        $amxBansList = [];
        $amxBansStats = ['total' => 0, 'active' => 0, 'permanent' => 0, 'expired_or_ub' => 0, 'admins' => 0];
        $amxError = null;
        $editingAmxAdmin = null;
        $amxServicePrefixes = [];
        $editingAmxPrefix = null;
        if ($tab === 'amxbans' && $this->amxBans) {
            $amxServicePrefixes = $this->amxBans->listServicePrefixes();
            $editAmxPrefixId = (int) ($_GET['edit_amx_prefix'] ?? 0);
            if ($editAmxPrefixId > 0) {
                foreach ($amxServicePrefixes as $spRow) {
                    if ((int) ($spRow['id'] ?? 0) === $editAmxPrefixId) {
                        $editingAmxPrefix = $spRow;
                        break;
                    }
                }
            }
        }
        if ($tab === 'amxbans' && $this->amxBans && $amxCfg && $amxCfg['is_configured']) {
            $amxBansStats = $this->amxBans->stats();
            $amxError = $this->amxBans->lastError();
            if ($amxError === null) {
                $amxAdminsList = $this->amxBans->enrichAdmins($this->amxBans->listAdmins(false));
                $amxBanQ = trim((string) ($_GET['amx_q'] ?? ''));
                $amxBansList = $this->amxBans->enrichBans($this->amxBans->listBans($amxBanQ, 'all', '', 1, 30, true)['items']);
                $editAmxAdminId = (int) ($_GET['edit_amx_admin'] ?? 0);
                if ($editAmxAdminId > 0) {
                    foreach ($amxAdminsList as $rowAdm) {
                        if ((int) ($rowAdm['id'] ?? 0) === $editAmxAdminId) {
                            $editingAmxAdmin = $rowAdm;
                            break;
                        }
                    }
                }
            }
        }
        $safeAmxCfg = $amxCfg;
        if (is_array($safeAmxCfg)) {
            $safeAmxCfg['db_pass'] = '';
        }

        $needMembersBrief = in_array($tab, ['achievements', 'amxbans', 'donations', 'servers', 'staff_contact'], true);
        $needGameServers = in_array($tab, ['servers', 'amxbans', 'overview'], true);
        $needPermissionsMatrix = ($tab === 'forums');
        $needNavMenu = in_array($tab, ['menu', 'overview'], true);
        $staffContactItems = [];
        $editingStaffContact = null;
        $staffContactMembersMap = [];
        $staffContactStaffList = [];
        if (in_array($tab, ['staff_contact', 'overview'], true)) {
            $decodedStaff = json_decode((string) ($safeSettings['staff_contact_items_json'] ?? '[]'), true);
            if (is_array($decodedStaff)) {
                $staffContactItems = array_values(array_filter($decodedStaff, static fn ($it): bool => is_array($it)));
            }
            $editScId = trim((string) ($_GET['edit_contact'] ?? ''));
            if ($tab === 'staff_contact' && $editScId !== '') {
                foreach ($staffContactItems as $scRow) {
                    if ((string) ($scRow['id'] ?? '') === $editScId) {
                        $editingStaffContact = $scRow;
                        break;
                    }
                }
            }
            if ($tab === 'staff_contact') {
                $staffContactStaffList = $this->admin->listMembers('', 120, 'staff');
                $neededIds = [];
                foreach ($staffContactItems as $scRow) {
                    $mid = (int) ($scRow['member_id'] ?? 0);
                    if ($mid > 0) {
                        $neededIds[] = $mid;
                    }
                }
                if (is_array($editingStaffContact) && (int) ($editingStaffContact['member_id'] ?? 0) > 0) {
                    $neededIds[] = (int) $editingStaffContact['member_id'];
                }
                $staffContactMembersMap = $this->admin->findMembersBriefByIds($neededIds);
                foreach ($staffContactStaffList as $stRow) {
                    $stId = (int) ($stRow['id'] ?? 0);
                    if ($stId > 0 && !isset($staffContactMembersMap[$stId])) {
                        $staffContactMembersMap[$stId] = $stRow;
                    }
                }
            }
        }

        $this->view->render('admin', [
            'pageTitle'          => 'Panel Administracyjny (ACP)',
            'tab'                => $tab,
            'page'               => $page,
            'stats'              => $this->admin->dashboardStats(),
            'healthStats'        => $tab === 'overview'
                ? $this->admin->systemHealthStats($this->publicRoot)
                : ['files' => 0, 'total_bytes' => 0, 'active_presence' => 0, 'open_reports' => 0],
            'settings'           => $safeSettings,
            'paypalSecretSet'    => $paypalSvc->hasSecret(),
            'steamApiKeySet'     => $steamApiKeySet,
            'amxBansCfg'         => $safeAmxCfg,
            'amxSub'             => $amxSub,
            'amxBansStats'       => $amxBansStats,
            'amxAdminsList'      => $amxAdminsList,
            'amxBansList'        => $amxBansList,
            'amxBansError'       => $amxError,
            'editingAmxAdmin'    => $editingAmxAdmin,
            'amxServicePrefixes' => $amxServicePrefixes,
            'editingAmxPrefix'   => $editingAmxPrefix,
            'amxBanQuery'        => trim((string) ($_GET['amx_q'] ?? '')),
            'amxCountryCatalog'  => AmxBansService::COUNTRY_CATALOG,
            'paypalEnvOverride'  => trim((string) ($this->paypalEnvConfig['client_id'] ?? '')) !== '',
            'donationsList'      => ($this->donations && $tab === 'donations')
                ? $this->donations->allForAdmin(50)
                : [],
            'donationSummary'    => ($this->donations && in_array($tab, ['donations', 'overview'], true))
                ? $this->donations->monthlySummary()
                : ['raised' => 0.0, 'count' => 0, 'total_all_time' => 0.0],
            'staffContactItems'      => $staffContactItems,
            'editingStaffContact'    => $editingStaffContact,
            'staffContactMembersMap' => $staffContactMembersMap,
            'staffContactStaffList'  => $staffContactStaffList,
            'navMenuItems'       => $needNavMenu ? $this->admin->navMenu() : [],
            'migrationLogs'      => $tab === 'overview' ? $this->admin->migrationLogs(10) : [],
            'forums'             => $forums,
            'editingForum'       => $editingForum,
            'members'            => array_slice($allAcpMembers, ($membersPage - 1) * $membersPerPage, $membersPerPage),
            'membersTotal'       => count($allAcpMembers),
            'membersPage'        => $membersPage,
            'membersPerPage'     => $membersPerPage,
            'memberCounts'       => $tab === 'members'
                ? $this->admin->memberStatusCounts()
                : ['all' => 0, 'staff' => 0, 'warned' => 0, 'banned' => 0],
            'memberFilter'       => $memberFilter,
            'editingMember'      => $editingMember,
            'editingMemberIpHistory' => $editingMember !== null
                ? $this->admin->getMemberIpHistory((int) $editingMember['id'], $editingMember)
                : null,
            'memberQuery'        => $memberQuery,
            'groups'             => $groups,
            'editingGroup'       => $editingGroup,
            'permissionsMatrix'  => $needPermissionsMatrix ? $this->admin->permissionsMatrix() : [],
            'reactionDefs'       => $tab === 'reactions' ? $this->reactions->allDefinitions() : [],
            'announcements'      => $tab === 'customize' ? $this->admin->listAnnouncements() : [],
            'prefixes'           => $tab === 'customize' ? $this->admin->listPrefixes() : [],
            'profileFields'      => $tab === 'customize' ? $this->admin->listProfileFields() : [],
            'achievements'       => ($this->achievements && $tab === 'achievements')
                ? $this->achievements->listAll(false)
                : [],
            'recentAwards'       => array_slice($allRecentAwards, ($awardsPage - 1) * $awardsPerPage, $awardsPerPage),
            'recentAwardsTotal'  => count($allRecentAwards),
            'awardsPage'         => $awardsPage,
            'awardsPerPage'      => $awardsPerPage,
            'allMembersBrief'    => $needMembersBrief ? $this->admin->listMembers('', 120, 'all') : [],
            'chatStats'          => ($this->chat && $tab === 'chat')
                ? $this->chat->statsSummary()
                : ['messages' => 0, 'muted' => 0],
            'chatMutedMembers'   => ($this->chat && $tab === 'chat') ? $this->chat->mutedMembers() : [],
            'customEmojiList'    => array_slice($allCustomEmojis, ($emojisPage - 1) * $emojisPerPage, $emojisPerPage),
            'customEmojisTotal'  => $customEmojisTotal,
            'emojisPage'         => $emojisPage,
            'emojisPerPage'      => $emojisPerPage,
            'dailyChallenges'    => ($this->challenges && in_array($tab, ['challenges', 'overview'], true))
                ? $this->challenges->listAll()
                : [],
            'gameServers'        => ($this->servers && $needGameServers) ? $this->servers->listAll(false) : [],
            'editingServer'      => ($tab === 'servers' && $this->servers && (int) ($_GET['edit_server'] ?? 0) > 0)
                ? $this->servers->findById((int) $_GET['edit_server'])
                : null,
            'gameQProtocols'     => $tab === 'servers' ? GameQService::protocols() : [],
            'modTemplates'       => ($this->modTemplates && $tab === 'mod_templates') ? $this->modTemplates->listAll() : [],
            'editingModTemplate' => ($tab === 'mod_templates' && $this->modTemplates && (int) ($_GET['edit_mod_template'] ?? 0) > 0)
                ? $this->modTemplates->findById((int) $_GET['edit_mod_template'])
                : null,
            'allowedAcpModules'  => $allowedModules,
            'acpModuleCatalog'   => PermissionService::acpModuleCatalog(),
            'isSuperAdmin'       => $this->permissions ? $this->permissions->isGlobalAdmin($user) : ((int) ($user['is_admin'] ?? 0) === 1),
            'permGroupId'        => (int) ($_GET['group_id'] ?? 0),
            'permissionService'  => $this->permissions,
            'securityQuery'      => trim((string) ($_GET['ip_q'] ?? '')),
            'securityOnlyShared' => (string) ($_GET['shared'] ?? '') === '1',
            'securityLogFilter'  => (static function (): string {
                $raw = (string) ($_GET['log_filter'] ?? $_GET['log_type'] ?? 'all');
                return in_array($raw, ['all', 'logins', 'failures', 'blocks'], true) ? $raw : 'all';
            })(),
            'securityIpData'     => $tab === 'security'
                ? $this->admin->listMembersWithIps(trim((string) ($_GET['ip_q'] ?? '')), (string) ($_GET['shared'] ?? '') === '1', 150)
                : ['members' => [], 'unique_ips' => 0, 'shared_ips' => 0],
            'securityIpBans'     => $tab === 'security' ? $this->admin->listIpBans() : [],
            'securityLogs'       => $tab === 'security'
                ? $this->admin->listSecurityLogs(
                    in_array((string) ($_GET['log_filter'] ?? $_GET['log_type'] ?? 'all'), ['all', 'logins', 'failures', 'blocks'], true)
                        ? (string) ($_GET['log_filter'] ?? $_GET['log_type'] ?? 'all')
                        : 'all',
                    80
                )
                : [],
            'flash'              => $_SESSION['_vf_acp_flash'] ?? null,
            'currentUser'        => $user,
            'canAccessModCp'     => $this->permissions ? $this->permissions->canAccessModCp($user) : true,
            'unreadCount'        => $this->notifications->unreadCount((int) $user['id']),
            'seo'                => $this->seo->build([
                'title'  => 'Panel Administracyjny — VeloForum',
                'path'   => '/admin',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
        unset($_SESSION['_vf_acp_flash']);
    }

    public function saveForum(): void
    {
        $this->requireModuleCsrf('forums');
        $id = (int) ($_POST['id'] ?? 0);
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));

        if ($name !== '') {
            $savedId = $this->admin->saveForum(
                $id > 0 ? $id : null,
                $parentId > 0 ? $parentId : null,
                (int) ($_POST['is_category'] ?? 0) === 1,
                $name,
                trim((string) ($_POST['description'] ?? '')),
                trim((string) ($_POST['seo_title'] ?? '')),
                trim((string) ($_POST['seo_description'] ?? '')),
                (int) ($_POST['position'] ?? 1),
                trim((string) ($_POST['redirect_url'] ?? '')),
                (int) ($_POST['is_locked'] ?? 0) === 1,
                (int) ($_POST['allow_polls'] ?? 1) === 1,
                (int) ($_POST['allow_best_answer'] ?? 1) === 1,
                (int) ($_POST['require_approval'] ?? 0) === 1
            );
            $_SESSION['_vf_acp_flash'] = "Zapisano strukturę i opcje działu „{$name}” (#{$savedId}).";
        }

        View::redirect('/admin?tab=forums');
    }

    public function reorderForum(): void
    {
        $this->requireModuleCsrf('forums');
        $id = (int) ($_POST['id'] ?? 0);
        $direction = (string) ($_POST['direction'] ?? 'up');
        if ($id > 0 && in_array($direction, ['up', 'down'], true)) {
            $this->admin->reorderForum($id, $direction);
            $_SESSION['_vf_acp_flash'] = 'Zaktualizowano kolejność działów w drzewie.';
        }
        View::redirect('/admin?tab=forums');
    }

    public function saveForumPermissions(): void
    {
        $this->requireModuleCsrf('forums');
        $forumId = (int) ($_POST['forum_id'] ?? 0);
        $cascade = (int) ($_POST['cascade_children'] ?? 0) === 1;
        $rawPerms = (array) ($_POST['perms'] ?? []);

        if ($forumId > 0) {
            $normalized = [];
            foreach ($this->admin->listGroups() as $g) {
                $gid = (int) $g['id'];
                $row = (array) ($rawPerms[$gid] ?? []);
                $normalized[$gid] = [
                    'can_view'         => !empty($row['can_view']),
                    'can_read'         => !empty($row['can_read']),
                    'can_create_topic' => !empty($row['can_create_topic']),
                    'can_reply'        => !empty($row['can_reply']),
                    'can_moderate'     => !empty($row['can_moderate']),
                ];
            }
            $this->admin->saveForumPermissions($forumId, $normalized, $cascade);
            $_SESSION['_vf_acp_flash'] = 'Zapisano macierz uprawnień działu' . ($cascade ? ' i podkategorii.' : '.');
        }

        $returnTo = (string) ($_POST['return_to'] ?? 'edit');
        if ($returnTo === 'tree') {
            View::redirect('/admin?tab=forums');
        }
        View::redirect('/admin?tab=forums&edit_forum=' . $forumId);
    }

    public function moveForumParent(): void
    {
        $this->requireModuleCsrf('forums');
        $id = (int) ($_POST['id'] ?? 0);
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        if ($id > 0) {
            $ok = $this->admin->moveForumParent($id, $parentId > 0 ? $parentId : null);
            $_SESSION['_vf_acp_flash'] = $ok
                ? 'Przeniesiono dział w strukturze kategorii.'
                : 'Nie można przenieść działu do wybranej lokalizacji (cykl lub nieprawidłowy dział nadrzędny).';
        }
        View::redirect('/admin?tab=forums');
    }

    public function toggleForumLock(): void
    {
        $this->requireModuleCsrf('forums');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $locked = $this->admin->toggleForumLock($id);
            if ($locked !== null) {
                $_SESSION['_vf_acp_flash'] = $locked
                    ? "Zamknięto dział #{$id} (tryb tylko do odczytu)."
                    : "Otwarto dział #{$id}.";
            }
        }
        View::redirect('/admin?tab=forums');
    }

    public function deleteForum(): void
    {
        $this->requireModuleCsrf('forums');
        $id = (int) ($_POST['id'] ?? 0);
        $mode = (string) ($_POST['delete_mode'] ?? 'move');
        $targetForumId = $mode === 'move' ? (int) ($_POST['target_forum_id'] ?? 0) : 0;
        if ($id > 0) {
            if ($mode === 'move' && ($targetForumId <= 0 || $targetForumId === $id)) {
                // Allow deleting empty categories/forums without requiring a target forum (reparenting children up)
                $targetForumId = -1;
            }
            try {
                $res = $this->admin->deleteForum($id, $targetForumId);
                if (!empty($res['deleted'])) {
                    $fname = (string) ($res['forum_name'] ?: ('#' . $id));
                    if ($targetForumId > 0 && ($res['target_name'] ?? '') !== '') {
                        $moved = (int) ($res['moved_topics'] ?? 0);
                        $children = (int) ($res['reparented_children'] ?? 0);
                        $extra = $children > 0 ? " (przeniesiono też {$children} poddziałów poziom wyżej)" : '';
                        $_SESSION['_vf_acp_flash'] = "Usunięto dział „{$fname}” i przeniesiono {$moved} tematów do „{$res['target_name']}”{$extra}.";
                    } elseif ($targetForumId === -1) {
                        $children = (int) ($res['reparented_children'] ?? 0);
                        $extra = $children > 0 ? " (zachowano {$children} poddziałów poziom wyżej)" : '';
                        $_SESSION['_vf_acp_flash'] = "Usunięto dział „{$fname}”{$extra}.";
                    } else {
                        $_SESSION['_vf_acp_flash'] = "Usunięto trwale dział „{$fname}” wraz z podrzędnymi tematami.";
                    }
                } else {
                    $_SESSION['_vf_acp_flash'] = 'Nie znaleziono wskazanego działu do usunięcia.';
                }
            } catch (\Throwable $e) {
                $_SESSION['_vf_acp_flash'] = 'Nie udało się usunąć działu: ' . $e->getMessage();
            }
        }
        View::redirect('/admin?tab=forums');
    }

    public function updateMember(): void
    {
        $actor = $this->requireModuleCsrf('members');
        $isSuper = $this->permissions ? $this->permissions->isGlobalAdmin($actor) : ((int) ($actor['is_admin'] ?? 0) === 1);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($memberId > 0) {
            $existing = $this->admin->findMemberById($memberId);
            if ($existing) {
                if (!$isSuper && $this->permissions && $this->permissions->isMemberIdAdmin($memberId)) {
                    $_SESSION['_vf_acp_flash'] = 'Odmowa bezpieczeństwa: tylko Super Administrator może edytować konto Administratora.';
                    View::redirect('/admin?tab=members');
                }
                $isSelf = (int) ($actor['id'] ?? 0) === $memberId;
                $username = trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['username'] ?? $existing['username'])));
                $rawEmail = trim((string) ($_POST['email'] ?? $existing['email']));
                $email = filter_var($rawEmail, FILTER_VALIDATE_EMAIL) !== false ? $rawEmail : (string) $existing['email'];
                $groupId = max(1, (int) ($_POST['primary_group_id'] ?? $existing['primary_group_id']));
                $secondary = array_map('intval', (array) ($_POST['secondary_group_ids'] ?? []));
                if ($this->permissions) {
                    $allGroups = $this->permissions->allGroups();
                    if (!$isSuper) {
                        if ((int) ($allGroups[$groupId]['is_admin'] ?? 0) === 1) {
                            $groupId = (int) $existing['primary_group_id'];
                        }
                        $secondary = array_values(array_filter(
                            $secondary,
                            static fn (int $gid): bool => (int) ($allGroups[$gid]['is_admin'] ?? 0) !== 1
                        ));
                    }
                    // Ochrona przed utratą własnych uprawnień Administratora
                    if ($isSelf && (int) ($allGroups[(int) $existing['primary_group_id']]['is_admin'] ?? 0) === 1 && (int) ($allGroups[$groupId]['is_admin'] ?? 0) !== 1) {
                        $groupId = (int) $existing['primary_group_id'];
                    }
                }
                $title = trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['member_title'] ?? '')));
                $avatarUrl = !empty($_POST['remove_avatar']) ? '' : (string) ($existing['avatar_url'] ?? '');
                $coverUrl = !empty($_POST['remove_cover']) ? '' : (string) ($existing['cover_url'] ?? '');
                $rawMusicUrl = trim((string) ($_POST['music_url'] ?? ''));
                $ytId = $rawMusicUrl !== '' ? View::extractYoutubeId($rawMusicUrl) : null;
                $musicUrl = $ytId !== null ? ('https://www.youtube.com/watch?v=' . $ytId) : '';
                $bio = trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['bio'] ?? '')));
                $signature = trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['signature'] ?? '')));
                $postsCount = (int) ($_POST['posts_count'] ?? $existing['posts_count']);
                $reputation = (int) ($_POST['reputation_points'] ?? $existing['reputation_points']);
                $warnings = (int) ($_POST['warning_points'] ?? ($existing['warning_points'] ?? 0));
                $isBanned = !$isSelf && (int) ($_POST['is_banned'] ?? 0) === 1;
                $banReason = $isBanned ? trim(\VeloForum\Service\HtmlSanitizer::stripBidiAndControlChars((string) ($_POST['ban_reason'] ?? ''))) : '';
                $bannedUntilRaw = trim((string) ($_POST['banned_until'] ?? ''));
                $bannedUntil = ($isBanned && $bannedUntilRaw !== '') ? (strtotime($bannedUntilRaw) ?: null) : null;
                $newPassword = trim((string) ($_POST['new_password'] ?? ''));
                $rawCustom = $_POST['custom_fields'] ?? null;
                $customFields = is_array($rawCustom) ? array_map(static fn ($v): string => (string) $v, $rawCustom) : null;

                $this->admin->updateMemberAdvanced(
                    $memberId,
                    $username !== '' ? $username : (string) $existing['username'],
                    $email !== '' ? $email : (string) $existing['email'],
                    $groupId,
                    $secondary,
                    $title,
                    $avatarUrl,
                    $bio,
                    $signature,
                    $postsCount,
                    $reputation,
                    $warnings,
                    $isBanned,
                    $banReason,
                    $bannedUntil,
                    $newPassword !== '' ? $newPassword : null,
                    $customFields,
                    $coverUrl,
                    $musicUrl
                );
                $_SESSION['_vf_acp_flash'] = "Zapisano pełny profil użytkownika {$username}.";
            }
        }

        View::redirect('/admin?tab=members');
    }

    public function createMember(): void
    {
        $actor = $this->requireModuleCsrf('members');
        $isSuper = $this->permissions ? $this->permissions->isGlobalAdmin($actor) : ((int) ($actor['is_admin'] ?? 0) === 1);
        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $groupId = max(1, (int) ($_POST['primary_group_id'] ?? 3));
        $title = trim((string) ($_POST['member_title'] ?? ''));

        if (!$isSuper && $this->permissions) {
            $allGroups = $this->permissions->allGroups();
            if ((int) ($allGroups[$groupId]['is_admin'] ?? 0) === 1) {
                $groupId = 3;
            }
        }

        if ($username !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($password) >= 8) {
            $this->admin->createMember($username, $email, $password, $groupId, $title);
            $_SESSION['_vf_acp_flash'] = "Utworzono nowe konto użytkownika {$username}.";
        } else {
            $_SESSION['_vf_acp_flash'] = 'Podaj poprawną nazwę, adres e-mail oraz hasło (min. 8 znaków).';
        }

        View::redirect('/admin?tab=members');
    }

    public function saveGroup(): void
    {
        $actor = $this->requireModuleCsrf('groups');
        $isSuper = $this->permissions ? $this->permissions->isGlobalAdmin($actor) : ((int) ($actor['is_admin'] ?? 0) === 1);
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $color = trim((string) ($_POST['color_hex'] ?? '#475569'));
        $wantsAdmin = (int) ($_POST['is_admin'] ?? 0) === 1;

        if (!$isSuper && $this->permissions) {
            $allGroups = $this->permissions->allGroups();
            if ($id > 0 && (int) ($allGroups[$id]['is_admin'] ?? 0) === 1) {
                $_SESSION['_vf_acp_flash'] = 'Odmowa bezpieczeństwa: tylko Super Administrator może edytować grupy administracyjne.';
                View::redirect('/admin?tab=groups');
            }
            $wantsAdmin = false;
        }

        if ($name !== '') {
            $parentGroupIdRaw = 0;
            if (array_key_exists('parent_group_id', $_POST)) {
                $parentGroupIdRaw = (int) $_POST['parent_group_id'];
            } elseif ($id > 0) {
                foreach ($this->admin->listGroups() as $existingG) {
                    if ((int) ($existingG['id'] ?? 0) === $id) {
                        $parentGroupIdRaw = (int) ($existingG['parent_group_id'] ?? 0);
                        break;
                    }
                }
            }
            $savedId = $this->admin->saveGroup(
                $id > 0 ? $id : null,
                $name,
                $color,
                $wantsAdmin,
                (int) ($_POST['is_moderator'] ?? 0) === 1,
                (int) ($_POST['can_post'] ?? 0) === 1,
                trim((string) ($_POST['description'] ?? '')),
                str_replace(["\r", "\n", "\0"], '', (string) ($_POST['prefix_html'] ?? '')),
                str_replace(["\r", "\n", "\0"], '', (string) ($_POST['suffix_html'] ?? '')),
                (int) ($_POST['can_create_polls'] ?? 0) === 1,
                (int) ($_POST['can_edit_own'] ?? 0) === 1,
                (int) ($_POST['can_report'] ?? 0) === 1,
                (int) ($_POST['bypass_flood'] ?? 0) === 1,
                (int) ($_POST['flood_seconds'] ?? 30),
                ((int) ($_POST['show_in_legend'] ?? 1)) === 1,
                (int) ($_POST['can_set_profile_cover'] ?? 0) === 1,
                (int) ($_POST['can_set_profile_music'] ?? 0) === 1,
                (int) ($_POST['can_use_chat'] ?? 0) === 1,
                (int) ($_POST['can_moderate_chat'] ?? 0) === 1,
                $parentGroupIdRaw > 0 ? $parentGroupIdRaw : null,
                max(0, min(10000, (int) ($_POST['daily_reaction_limit'] ?? 0)))
            );
            $copyFromId = (int) ($_POST['copy_permissions_from'] ?? 0);
            if ($copyFromId > 0 && $copyFromId !== $savedId) {
                $copiedCount = $this->admin->copyGroupPermissions($copyFromId, $savedId);
                $_SESSION['_vf_acp_flash'] = "Zapisano grupę „{$name}” (#{$savedId}) oraz skopiowano uprawnienia dostępu do {$copiedCount} działów.";
            } else {
                $_SESSION['_vf_acp_flash'] = "Zapisano ustawienia grupy „{$name}” (#{$savedId}).";
            }
        }
        $savedId = isset($savedId) ? (int) $savedId : $id;
        View::redirect($savedId > 0 ? '/admin?tab=groups&edit_group=' . $savedId : '/admin?tab=groups');
    }

    public function saveGroupLegend(): void
    {
        $user = $this->requireAcpAccess();
        $canLegend = $this->permissions === null
            || $this->permissions->canAccessAcpModule($user, 'group_legend')
            || $this->permissions->canAccessAcpModule($user, 'groups');
        if (!$canLegend) {
            http_response_code(403);
            exit('Brak uprawnień do zarządzania legendą grup.');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }

        $rawItems = $_POST['legend'] ?? [];
        $rows = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $gidKey => $item) {
                if (!is_array($item)) {
                    continue;
                }
                $gid = (int) $gidKey;
                if ($gid <= 0) {
                    continue;
                }
                $parentRaw = (int) ($item['parent_group_id'] ?? 0);
                $rows[] = [
                    'id'              => $gid,
                    'legend_order'    => max(0, min(9999, (int) ($item['legend_order'] ?? 0))),
                    'show_in_legend'  => !empty($item['show_in_legend']),
                    'parent_group_id' => $parentRaw > 0 ? $parentRaw : null,
                ];
            }
        }

        if ($rows !== []) {
            $this->admin->saveGroupLegendBulk($rows);
            if ($this->permissions !== null) {
                $this->permissions->resetCache();
            }
            $_SESSION['_vf_acp_flash'] = 'Zapisano kolejność, widoczność i strukturę Legendy grup.';
        }

        View::redirect('/admin?tab=group_legend');
    }

    public function copyGroupPermissions(): void
    {
        $this->requireModuleCsrf('groups');
        $sourceId = (int) ($_POST['source_group_id'] ?? 0);
        $targetId = (int) ($_POST['target_group_id'] ?? 0);
        $returnTo = trim((string) ($_POST['return_to'] ?? ''));

        if ($sourceId <= 0 || $targetId <= 0 || $sourceId === $targetId) {
            $_SESSION['_vf_acp_flash'] = 'Wybierz dwie różne grupy (źródłową oraz docelową), aby skopiować uprawnienia działów.';
        } else {
            $copied = $this->admin->copyGroupPermissions($sourceId, $targetId);
            $_SESSION['_vf_acp_flash'] = "Skopiowano uprawnienia dostępu do {$copied} działów między wybranymi grupami.";
        }

        if ($returnTo === 'edit' && $targetId > 0) {
            View::redirect('/admin?tab=groups&edit_group=' . $targetId);
        }
        View::redirect('/admin?tab=groups');
    }

    public function saveGroupPermissions(): void
    {
        $this->requireModuleCsrf('groups');
        $groupId = (int) ($_POST['group_id'] ?? 0);
        $cascadeMod = (int) ($_POST['cascade_moderation'] ?? 1) === 1;
        $rawPerms = (array) ($_POST['perms'] ?? []);

        if ($groupId > 0) {
            $normalized = [];
            foreach ($this->forums->allOrdered() as $f) {
                $fid = (int) $f['id'];
                $row = (array) ($rawPerms[$fid] ?? []);
                $normalized[$fid] = [
                    'can_view'         => !empty($row['can_view']),
                    'can_read'         => !empty($row['can_read']),
                    'can_create_topic' => !empty($row['can_create_topic']),
                    'can_reply'        => !empty($row['can_reply']),
                    'can_moderate'     => !empty($row['can_moderate']),
                ];
            }
            $this->admin->saveGroupPermissionsMatrix($groupId, $normalized, $cascadeMod);
            $_SESSION['_vf_acp_flash'] = 'Zapisano uprawnienia kategorii i działów dla wybranej grupy.';
        }

        View::redirect('/admin?tab=groups&edit_group=' . $groupId);
    }

    public function saveGranularPermissions(): void
    {
        $actor = $this->requireModuleCsrf('groups');
        $isSuper = $this->permissions ? $this->permissions->isGlobalAdmin($actor) : ((int) ($actor['is_admin'] ?? 0) === 1);
        $groupId = (int) ($_POST['group_id'] ?? 0);
        if ($groupId <= 0) {
            $_SESSION['_vf_acp_flash'] = 'Wybierz poprawną grupę do zapisania uprawnień.';
            View::redirect('/admin?tab=groups');
        }

        $allGroups = $this->permissions ? $this->permissions->allGroups() : [];
        $targetGroup = $allGroups[$groupId] ?? null;
        if (!$targetGroup) {
            $_SESSION['_vf_acp_flash'] = 'Nie znaleziono wskazanej grupy.';
            View::redirect('/admin?tab=groups');
        }

        if (!$isSuper && (int) ($targetGroup['is_admin'] ?? 0) === 1) {
            $_SESSION['_vf_acp_flash'] = 'Odmowa bezpieczeństwa: tylko Super Administrator może zmieniać uprawnienia grup administracyjnych.';
            View::redirect('/admin?tab=groups&edit_group=' . $groupId);
        }

        $actorAllowed = $this->permissions ? $this->permissions->allowedAcpModules($actor) : PermissionService::ACP_MODULES;
        $acpAccessEnabled = !isset($_POST['acp_access_enabled']) || !empty($_POST['acp_access_enabled']);
        $rawMods = ($acpAccessEnabled && is_array($_POST['acp_modules'] ?? null)) ? $_POST['acp_modules'] : [];
        $validSet = array_flip(PermissionService::ACP_MODULES);
        $selectedMods = [];
        foreach ($rawMods as $m) {
            $key = (string) $m;
            if (!isset($validSet[$key])) {
                continue;
            }
            // Anti-privilege-escalation: non-super-admins can only delegate modules they themselves hold
            if (!$isSuper && !in_array($key, $actorAllowed, true)) {
                continue;
            }
            $selectedMods[] = $key;
        }

        if ((int) ($targetGroup['is_admin'] ?? 0) === 1) {
            $selectedMods = ['*'];
        }

        $this->admin->saveGroupGranularPermissions($groupId, [
            'acp_modules'         => $selectedMods,
            'can_use_chat'        => !empty($_POST['can_use_chat']),
            'can_edit_own_chat'   => !empty($_POST['can_edit_own_chat']),
            'can_edit_any_chat'   => !empty($_POST['can_edit_any_chat']),
            'can_delete_own_chat' => !empty($_POST['can_delete_own_chat']),
            'can_delete_any_chat' => !empty($_POST['can_delete_any_chat']),
            'can_ban_chat'        => !empty($_POST['can_ban_chat']),
            'can_unban_chat'      => !empty($_POST['can_unban_chat']),
            'can_pin_chat'        => !empty($_POST['can_pin_chat']),
            'can_add_mod_note'    => !empty($_POST['can_add_mod_note']),
            'can_edit_mod_note'   => !empty($_POST['can_edit_mod_note']),
            'can_delete_mod_note' => !empty($_POST['can_delete_mod_note']),
            'can_manage_amxbans'  => !empty($_POST['can_manage_amxbans']),
        ]);

        if ($this->permissions) {
            $this->permissions->resetCache();
        }

        $_SESSION['_vf_acp_flash'] = 'Zapisano uprawnienia (moduły ACP, czat i notatki) dla grupy „' . (string) $targetGroup['name'] . '”.';
        View::redirect('/admin?tab=groups&edit_group=' . $groupId);
    }

    public function saveReaction(): void
    {
        $this->requireModuleCsrf('reactions');
        $id = (int) ($_POST['id'] ?? 0);
        $label = trim((string) ($_POST['label'] ?? ''));
        $points = (int) ($_POST['points'] ?? 1);
        $emoji = trim((string) ($_POST['emoji'] ?? ''));
        $iconUrl = trim((string) ($_POST['icon_url'] ?? ''));

        if ($this->uploads !== null && $this->publicRoot !== '' && !empty($_FILES['icon_file']['tmp_name'])) {
            $up = $this->uploads->uploadCustomIcon($_FILES['icon_file'], 'reactions', 'react_' . $id, $this->publicRoot);
            if (!empty($up['ok']) && !empty($up['url'])) {
                $iconUrl = (string) $up['url'];
            } else {
                $_SESSION['_vf_acp_flash'] = (string) ($up['error'] ?? 'Nie udało się przesłać ikony reakcji.');
                View::redirect('/admin?tab=reactions');
            }
        }

        if ($id > 0 && $label !== '') {
            $this->admin->updateReaction($id, $label, $points, $emoji, $iconUrl);
            $_SESSION['_vf_acp_flash'] = "Zaktualizowano reakcję „{$label}”.";
        }
        View::redirect('/admin?tab=reactions');
    }

    public function createReaction(): void
    {
        $this->requireModuleCsrf('reactions');
        $code = trim((string) ($_POST['code'] ?? ''));
        $label = trim((string) ($_POST['label'] ?? ''));
        $points = (int) ($_POST['points'] ?? 1);
        $emoji = trim((string) ($_POST['emoji'] ?? ''));
        $iconUrl = trim((string) ($_POST['icon_url'] ?? ''));

        if ($this->uploads !== null && $this->publicRoot !== '' && !empty($_FILES['icon_file']['tmp_name'])) {
            $up = $this->uploads->uploadCustomIcon($_FILES['icon_file'], 'reactions', 'react', $this->publicRoot);
            if (!empty($up['ok']) && !empty($up['url'])) {
                $iconUrl = (string) $up['url'];
            } else {
                $_SESSION['_vf_acp_flash'] = (string) ($up['error'] ?? 'Nie udało się przesłać ikony reakcji.');
                View::redirect('/admin?tab=reactions');
            }
        }

        $res = $this->admin->createReaction($code !== '' ? $code : $label, $label, $points, $emoji !== '' ? $emoji : null, $iconUrl !== '' ? $iconUrl : null);
        $_SESSION['_vf_acp_flash'] = !empty($res['ok'])
            ? "Dodano nową reakcję „{$label}”."
            : (string) ($res['error'] ?? 'Nie udało się dodać reakcji.');
        View::redirect('/admin?tab=reactions');
    }

    public function deleteReaction(): void
    {
        $this->requireModuleCsrf('reactions');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $ok = $this->admin->deleteReaction($id);
            $_SESSION['_vf_acp_flash'] = $ok
                ? 'Usunięto reakcję.'
                : 'Na forum musi pozostać przynajmniej jedna aktywna reakcja.';
        }
        View::redirect('/admin?tab=reactions');
    }

    public function saveCustomEmoji(): void
    {
        $this->requireModuleCsrf('emojis');
        if ($this->customEmojis === null) {
            View::redirect('/admin?tab=emojis');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $code = trim((string) ($_POST['code'] ?? ''));
        $label = trim((string) ($_POST['label'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Społeczność'));
        $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
        $isActive = (int) ($_POST['is_active'] ?? 1) === 1;

        if ($this->uploads !== null && $this->publicRoot !== '' && !empty($_FILES['emoji_file']['tmp_name'])) {
            $up = $this->uploads->uploadCustomIcon($_FILES['emoji_file'], 'emojis', 'em', $this->publicRoot);
            if (!empty($up['ok']) && !empty($up['url'])) {
                $imageUrl = (string) $up['url'];
            } else {
                $_SESSION['_vf_acp_flash'] = (string) ($up['error'] ?? 'Nie udało się przesłać pliku emoji.');
                View::redirect('/admin?tab=emojis');
            }
        }

        $res = $this->customEmojis->save($id > 0 ? $id : null, $code, $label, $imageUrl, $category, $isActive);
        $_SESSION['_vf_acp_flash'] = !empty($res['ok'])
            ? 'Zapisano własne emoji :' . CustomEmojiRepository::normalizeCode($code) . ':.'
            : (string) ($res['error'] ?? 'Nie udało się zapisać emoji.');
        View::redirect('/admin?tab=emojis');
    }

    public function deleteCustomEmoji(): void
    {
        $this->requireModuleCsrf('emojis');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->customEmojis !== null) {
            $existing = $this->customEmojis->findById($id);
            if ($existing && $this->uploads !== null && $this->publicRoot !== '') {
                $this->uploads->removeLocalFile($this->publicRoot, (string) ($existing['image_url'] ?? ''));
            }
            $this->customEmojis->delete($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto własne emoji społeczności.';
        }
        View::redirect('/admin?tab=emojis');
    }

    public function saveChallenge(): void
    {
        $this->requireModuleCsrf('challenges');
        if ($this->challenges === null) {
            View::redirect('/admin?tab=challenges');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            $this->challenges->save(
                $id > 0 ? $id : null,
                $title,
                trim((string) ($_POST['description'] ?? '')),
                (string) ($_POST['action_type'] ?? 'post_reply'),
                max(1, (int) ($_POST['target_count'] ?? 1)),
                max(1, (int) ($_POST['reward_points'] ?? 2)),
                (string) ($_POST['icon'] ?? 'flame'),
                (string) ($_POST['color_hex'] ?? '#2563eb'),
                !empty($_POST['is_active']),
                (int) ($_POST['position'] ?? 0)
            );
            $_SESSION['_vf_acp_flash'] = "Zapisano codzienne wyzwanie „{$title}”.";
        }
        View::redirect('/admin?tab=challenges');
    }

    public function deleteChallenge(): void
    {
        $this->requireModuleCsrf('challenges');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->challenges !== null) {
            $this->challenges->delete($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto codzienne wyzwanie.';
        }
        View::redirect('/admin?tab=challenges');
    }

    public function previewError(): void
    {
        $user = $this->requireAcpModule('settings');
        $code = (int) ($_GET['code'] ?? 403);
        if (!in_array($code, [403, 404, 429, 500, 503], true)) {
            $code = 403;
        }
        $copy = match ($code) {
            403 => ['Brak uprawnień do Panelu Administracyjnego', 'Twoje konto nie posiada roli Administratora wymaganej do otwarcia ACP.', 'Podgląd strony błędu 403 uruchomiony z ACP.', 'Panel Administracyjny (ACP)'],
            404 => ['Nie znaleziono wskazanej strony', 'Podany adres nie istnieje, został przeniesiony lub usunięty.', 'Użyj wyszukiwarki (Ctrl+K) lub wróć na stronę główną.', 'Nawigacja forum'],
            429 => ['Zbyt wiele żądań w krótkim czasie', 'System ochrony przeciw przeciążeniu chwilowo ograniczył liczbę operacji.', 'Odczekaj kilkadziesiąt sekund i spróbuj ponownie.', 'Ochrona anty-flood'],
            500 => ['Wewnętrzny błąd serwera', 'Wystąpił nieoczekiwany błąd podczas przetwarzania żądania.', 'Zdarzenie zostało zapisane w dziennikach serwera.', 'Diagnostyka'],
            503 => ['Forum w trybie konserwacji', (string) ($this->admin->settings()['maintenance_message'] ?? 'Trwają prace serwisowe. Wracamy za chwilę!'), 'Administratorzy mogą zalogować się w dowolnym momencie.', 'Prace serwisowe'],
        };
        $this->view->renderError($code, $copy[0], $copy[1], [
            'errorHint'   => $copy[2],
            'errorArea'   => $copy[3],
            'currentUser' => $user,
        ]);
    }

    public function saveSettings(): void
    {
        $this->requireModuleCsrf('settings');
        $allowedKeys = [
            'site_name',
            'site_description',
            'registration_enabled',
            'topics_per_page',
            'posts_per_page',
            'klipy_api_key',
            'word_filter_words',
            'word_filter_replacement',
            'maintenance_message',
        ];
        foreach ($allowedKeys as $key) {
            if (array_key_exists($key, $_POST)) {
                $this->admin->saveSetting($key, trim((string) $_POST[$key]));
            }
        }
        if (array_key_exists('status_daily_limit', $_POST)) {
            $statusDailyLimit = max(0, min(100, (int) $_POST['status_daily_limit']));
            $this->admin->saveSetting('status_daily_limit', (string) $statusDailyLimit);
        }
        $this->admin->saveSetting('word_filter_enabled', !empty($_POST['word_filter_enabled']) ? '1' : '0');
        $this->admin->saveSetting('maintenance_mode', !empty($_POST['maintenance_mode']) ? '1' : '0');
        $this->admin->saveSetting('auth_captcha_enabled', !empty($_POST['auth_captcha_enabled']) ? '1' : '0');
        $captchaType = ((string) ($_POST['auth_captcha_type'] ?? 'code')) === 'math' ? 'math' : 'code';
        $this->admin->saveSetting('auth_captcha_type', $captchaType);
        $maxAttempts = max(3, min(20, (int) ($_POST['auth_max_login_attempts'] ?? 5)));
        $lockoutMins = max(1, min(120, (int) ($_POST['auth_lockout_minutes'] ?? 15)));
        $this->admin->saveSetting('auth_max_login_attempts', (string) $maxAttempts);
        $this->admin->saveSetting('auth_lockout_minutes', (string) $lockoutMins);

        $this->admin->saveSetting('email_verification_enabled', !empty($_POST['email_verification_enabled']) ? '1' : '0');
        $verifyHours = max(1, min(168, (int) ($_POST['email_verification_expiry_hours'] ?? 24)));
        $this->admin->saveSetting('email_verification_expiry_hours', (string) $verifyHours);

        $fromName = mb_substr(trim(str_replace(["\r", "\n", "\0"], '', (string) ($_POST['email_from_name'] ?? ''))), 0, 80);
        if ($fromName !== '') {
            $this->admin->saveSetting('email_from_name', $fromName);
        }
        $fromAddr = trim(str_replace(["\r", "\n", "\0"], '', (string) ($_POST['email_from_address'] ?? '')));
        if ($fromAddr !== '' && filter_var($fromAddr, FILTER_VALIDATE_EMAIL) !== false) {
            $this->admin->saveSetting('email_from_address', $fromAddr);
        }
        $verifySubject = mb_substr(trim(str_replace(["\r", "\n", "\0"], '', (string) ($_POST['email_verify_subject'] ?? ''))), 0, 180);
        if ($verifySubject !== '') {
            $this->admin->saveSetting('email_verify_subject', $verifySubject);
        }
        if (array_key_exists('email_verify_template', $_POST)) {
            $rawTpl = mb_substr(trim((string) $_POST['email_verify_template']), 0, 16000);
            if ($rawTpl !== '') {
                $this->admin->saveSetting('email_verify_template', \VeloForum\Service\MailService::sanitizeEmailHtml($rawTpl));
            }
        }
        $newSteamKey = trim((string) ($_POST['steam_web_api_key'] ?? ''));
        if ($newSteamKey !== '') {
            $cleanSteamKey = preg_replace('/[^a-fA-F0-9]/', '', $newSteamKey) ?? '';
            if (strlen($cleanSteamKey) >= 16) {
                $this->admin->saveSetting('steam_web_api_key', mb_substr($cleanSteamKey, 0, 64));
            }
        } elseif (!empty($_POST['clear_steam_web_api_key'])) {
            $this->admin->saveSetting('steam_web_api_key', '');
        }

        $_SESSION['_vf_acp_flash'] = 'Zapisano globalne ustawienia forum, weryfikacji e-mail, integracji Steam Web API oraz bezpieczeństwa.';
        View::redirect('/admin?tab=settings');
    }

    public function verifyMemberEmail(): void
    {
        $this->requireModuleCsrf('members');
        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($memberId > 0 && $this->auth->manuallyVerifyMember($memberId)) {
            $_SESSION['_vf_acp_flash'] = 'Konto #' . $memberId . ' zostało ręcznie zweryfikowane i ma teraz pełny dostęp do forum.';
        } else {
            $_SESSION['_vf_acp_flash'] = 'Nie udało się aktywować wybranego konta (możliwe, że jest już zweryfikowane).';
        }
        View::redirect('/admin?tab=members');
    }

    public function saveCustomize(): void
    {
        $this->requireModuleCsrf('customize');

        $accent = (string) ($_POST['accent_color'] ?? 'blue');
        if (!in_array($accent, ['blue', 'teal', 'emerald', 'indigo', 'violet', 'amber', 'rose', 'slate'], true)) {
            $accent = 'blue';
        }
        $layout = (string) ($_POST['forum_layout'] ?? 'list');
        if (!in_array($layout, ['list', 'grid', 'compact'], true)) {
            $layout = 'list';
        }
        $sidebarPos = (string) ($_POST['sidebar_position'] ?? 'right');
        if (!in_array($sidebarPos, ['right', 'left', 'none'], true)) {
            $sidebarPos = 'right';
        }
        $heroStyle = (string) ($_POST['hero_style'] ?? 'dark-gradient');
        if (!in_array($heroStyle, ['dark-gradient', 'ocean', 'clean'], true)) {
            $heroStyle = 'dark-gradient';
        }
        $defaultTheme = (string) ($_POST['default_theme'] ?? 'light');
        if (!in_array($defaultTheme, ['light', 'dark'], true)) {
            $defaultTheme = 'light';
        }
        $cardRadius = (string) ($_POST['card_radius'] ?? 'rounded');
        if (!in_array($cardRadius, ['sharp', 'rounded', 'soft'], true)) {
            $cardRadius = 'rounded';
        }
        $surfaceStyle = (string) ($_POST['surface_style'] ?? 'classic');
        if (!in_array($surfaceStyle, ['classic', 'glass', 'flat'], true)) {
            $surfaceStyle = 'classic';
        }
        $accentCustomEnabled = !empty($_POST['accent_custom_enabled']) ? '1' : '0';
        $accentCustomHex = trim((string) ($_POST['accent_custom_hex'] ?? '#2563eb'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentCustomHex)) {
            $accentCustomHex = '#2563eb';
        }
        $accentCustomHex = strtolower($accentCustomHex);

        $avatarShape = (string) ($_POST['avatar_shape'] ?? 'default');
        if (!in_array($avatarShape, ['default', 'circle', 'squircle', 'square'], true)) {
            $avatarShape = 'default';
        }
        $forumMaxWidth = (string) ($_POST['forum_max_width'] ?? 'default');
        if (!in_array($forumMaxWidth, ['default', 'compact', 'comfort', 'wide'], true)) {
            $forumMaxWidth = 'default';
        }
        $headerStyle = (string) ($_POST['header_style'] ?? 'sticky');
        if (!in_array($headerStyle, ['sticky', 'static', 'compact'], true)) {
            $headerStyle = 'sticky';
        }
        $fontScale = (string) ($_POST['font_scale'] ?? 'normal');
        if (!in_array($fontScale, ['normal', 'compact', 'large'], true)) {
            $fontScale = 'normal';
        }
        $catHeaderStyle = (string) ($_POST['cat_header_style'] ?? 'default');
        if (!in_array($catHeaderStyle, ['default', 'accent-bar', 'accent-underline'], true)) {
            $catHeaderStyle = 'default';
        }
        $motionLevel = (string) ($_POST['motion_level'] ?? 'full');
        if (!in_array($motionLevel, ['full', 'reduced'], true)) {
            $motionLevel = 'full';
        }
        $siteLogoHeight = max(20, min(44, (int) ($_POST['site_logo_height'] ?? 28)));
        $siteLogoHideText = !empty($_POST['site_logo_hide_text']) ? '1' : '0';

        $heroCtaUrl = trim((string) ($_POST['hero_cta_url'] ?? ''));
        if ($heroCtaUrl !== '' && !preg_match('#^(https?://|/)#i', $heroCtaUrl)) {
            $heroCtaUrl = '';
        }

        $this->admin->saveSetting('accent_color', $accent);
        $this->admin->saveSetting('accent_custom_enabled', $accentCustomEnabled);
        $this->admin->saveSetting('accent_custom_hex', $accentCustomHex);
        $this->admin->saveSetting('default_theme', $defaultTheme);
        $this->admin->saveSetting('card_radius', $cardRadius);
        $this->admin->saveSetting('surface_style', $surfaceStyle);
        $this->admin->saveSetting('avatar_shape', $avatarShape);
        $this->admin->saveSetting('forum_max_width', $forumMaxWidth);
        $this->admin->saveSetting('header_style', $headerStyle);
        $this->admin->saveSetting('font_scale', $fontScale);
        $this->admin->saveSetting('cat_header_style', $catHeaderStyle);
        $this->admin->saveSetting('motion_level', $motionLevel);
        $this->admin->saveSetting('site_logo_height', (string) $siteLogoHeight);
        $this->admin->saveSetting('site_logo_hide_text', $siteLogoHideText);
        $this->admin->saveSetting('forum_layout', $layout);
        $this->admin->saveSetting('sidebar_position', $sidebarPos);
        $this->admin->saveSetting('hero_enabled', !empty($_POST['hero_enabled']) ? '1' : '0');
        $this->admin->saveSetting('hero_title', trim((string) ($_POST['hero_title'] ?? '')));
        $this->admin->saveSetting('hero_subtitle', trim((string) ($_POST['hero_subtitle'] ?? '')));
        $this->admin->saveSetting('hero_style', $heroStyle);
        $this->admin->saveSetting('hero_cta_label', mb_substr(trim((string) ($_POST['hero_cta_label'] ?? '')), 0, 60));
        $this->admin->saveSetting('hero_cta_url', mb_substr($heroCtaUrl, 0, 200));
        $this->admin->saveSetting('footer_text', mb_substr(trim((string) ($_POST['footer_text'] ?? '')), 0, 250));
        $this->admin->saveSetting('site_tagline', mb_substr(trim((string) ($_POST['site_tagline'] ?? '')), 0, 140));
        $this->admin->saveSetting('custom_widget_title', trim((string) ($_POST['custom_widget_title'] ?? '')));
        $this->admin->saveSetting('custom_widget_body', trim((string) ($_POST['custom_widget_body'] ?? '')));
        $this->admin->saveSetting('custom_widget_link_label', trim((string) ($_POST['custom_widget_link_label'] ?? '')));
        $this->admin->saveSetting('custom_widget_link_url', trim((string) ($_POST['custom_widget_link_url'] ?? '')));

        // Własne logo witryny w nagłówku (upload pliku, adres URL lub usunięcie)
        $logoNotice = '';
        if (!empty($_POST['remove_site_logo'])) {
            $this->admin->saveSetting('site_logo_url', '');
            $logoNotice = ' Usunięto własne logo witryny.';
        } elseif (
            $this->uploads !== null
            && $this->publicRoot !== ''
            && !empty($_FILES['site_logo_file'])
            && is_array($_FILES['site_logo_file'])
            && (int) ($_FILES['site_logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $upLogo = $this->uploads->uploadBrandLogo($_FILES['site_logo_file'], $this->publicRoot);
            if (!empty($upLogo['ok']) && !empty($upLogo['url'])) {
                $this->admin->saveSetting('site_logo_url', (string) $upLogo['url']);
                $logoNotice = ' Zapisano nowe logo witryny.';
            } else {
                $logoNotice = ' Błąd wgrywania logo: ' . (string) ($upLogo['error'] ?? 'nieznany błąd');
            }
        } elseif (array_key_exists('site_logo_url', $_POST)) {
            $rawLogo = trim((string) $_POST['site_logo_url']);
            if ($rawLogo === '') {
                $this->admin->saveSetting('site_logo_url', '');
            } else {
                $safeLogo = View::safeMediaUrl($rawLogo);
                if ($safeLogo !== null) {
                    $this->admin->saveSetting('site_logo_url', mb_substr($safeLogo, 0, 255));
                }
            }
        }

        // Favicon witryny (upload pliku, adres URL lub usunięcie)
        $faviconNotice = '';
        if (!empty($_POST['remove_site_favicon'])) {
            $this->admin->saveSetting('site_favicon_url', '');
            $faviconNotice = ' Usunięto własną faviconę.';
        } elseif (
            $this->uploads !== null
            && $this->publicRoot !== ''
            && !empty($_FILES['site_favicon_file'])
            && is_array($_FILES['site_favicon_file'])
            && (int) ($_FILES['site_favicon_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $up = $this->uploads->uploadFavicon($_FILES['site_favicon_file'], $this->publicRoot);
            if (!empty($up['ok']) && !empty($up['url'])) {
                $this->admin->saveSetting('site_favicon_url', (string) $up['url']);
                $faviconNotice = ' Zapisano nową faviconę witryny.';
            } else {
                $faviconNotice = ' Błąd wgrywania favicony: ' . (string) ($up['error'] ?? 'nieznany błąd');
            }
        } elseif (array_key_exists('site_favicon_url', $_POST)) {
            $rawFav = trim((string) $_POST['site_favicon_url']);
            if ($rawFav === '') {
                $this->admin->saveSetting('site_favicon_url', '');
            } else {
                $safeFav = View::safeMediaUrl($rawFav);
                if ($safeFav !== null) {
                    $this->admin->saveSetting('site_favicon_url', mb_substr($safeFav, 0, 255));
                }
            }
        }

        // Bezpieczny Custom CSS (blokada </style>)
        if (array_key_exists('custom_css', $_POST)) {
            $rawCss = (string) $_POST['custom_css'];
            $safeCss = mb_substr((string) preg_replace('#</\s*style#i', '', $rawCss), 0, 12000);
            $this->admin->saveSetting('custom_css', $safeCss);
        }

        // Linki społecznościowe w stopce
        foreach (['social_discord', 'social_youtube', 'social_x', 'social_github', 'social_facebook', 'social_tiktok'] as $socKey) {
            if (array_key_exists($socKey, $_POST)) {
                $url = trim((string) $_POST[$socKey]);
                if ($url !== '' && !preg_match('#^https?://#i', $url)) {
                    $url = '';
                }
                $this->admin->saveSetting($socKey, mb_substr($url, 0, 240));
            }
        }

        $defaultLabels = [
            'statuses'      => 'Aktualizacje statusów',
            'staff_contact' => 'Kontakt z administracją',
            'donations'     => 'Wsparcie forum (Dotacje)',
            'custom'        => 'Blok własny HTML/CTA',
            'activity'      => 'Ostatnia aktywność',
            'online_time'   => 'Top czasu online',
            'reputation'    => 'Liderzy reputacji',
            'tags'          => 'Popularne tagi',
            'reactions'     => 'Statystyka reakcji',
            'stats'         => 'Statystyki forum',
        ];
        $rawWidgets = (array) ($_POST['widgets'] ?? []);
        $normalizedWidgets = [];
        foreach ($defaultLabels as $wid => $wlabel) {
            $row = (array) ($rawWidgets[$wid] ?? []);
            $normalizedWidgets[] = [
                'id'      => $wid,
                'label'   => $wlabel,
                'enabled' => !empty($row['enabled']),
                'order'   => (int) ($row['order'] ?? (count($normalizedWidgets) + 1)),
            ];
        }
        usort($normalizedWidgets, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);
        $finalWidgets = array_map(static fn (array $w): array => [
            'id'      => $w['id'],
            'label'   => $w['label'],
            'enabled' => $w['enabled'],
        ], $normalizedWidgets);
        $this->admin->saveSetting('sidebar_widgets_json', json_encode($finalWidgets, JSON_UNESCAPED_UNICODE) ?: '[]');

        $_SESSION['_vf_acp_flash'] = 'Zapisano konfigurację wyglądu, układu, linków społecznościowych i CSS.' . $logoNotice . $faviconNotice;
        View::redirect('/admin?tab=customize');
    }

    public function saveNavMenu(): void
    {
        $this->requireModuleCsrf('menu');
        $action = trim((string) ($_POST['menu_action'] ?? $_POST['action'] ?? 'save_all'));
        if ($action === '') {
            $action = 'save_all';
        }
        $current = $this->admin->navMenu();

        if ($action === 'reset') {
            $this->admin->saveNavMenu($this->admin->defaultNavMenu());
            $_SESSION['_vf_acp_flash'] = 'Przywrócono domyślne menu nawigacji.';
            View::redirect('/admin?tab=menu');
        }

        if ($action === 'add') {
            $label = trim((string) ($_POST['label'] ?? ''));
            $href = trim((string) ($_POST['href'] ?? $_POST['url'] ?? '/'));
            if ($label !== '') {
                if (!preg_match('#^(https?://|/|\#)#i', $href)) {
                    $href = '/' . ltrim($href, '/');
                }
                $current[] = [
                    'id'             => 'nav-' . time() . '-' . count($current),
                    'label'          => mb_substr($label, 0, 40),
                    'href'           => mb_substr($href, 0, 220),
                    'icon'           => (string) ($_POST['icon'] ?? 'link'),
                    'visibility'     => (string) ($_POST['visibility'] ?? 'all'),
                    'new_tab'        => !empty($_POST['new_tab']),
                    'enabled'        => true,
                    'show_on_mobile' => !empty($_POST['show_on_mobile']),
                    'badge'          => mb_substr(trim((string) ($_POST['badge'] ?? '')), 0, 14),
                ];
                $this->admin->saveNavMenu($current);
                $_SESSION['_vf_acp_flash'] = 'Dodano nową pozycję do ujednoliconego menu (Desktop + Mobile).';
            }
            View::redirect('/admin?tab=menu');
        }

        // Helper to hydrate posted inline edits before delete / reorder / save_all
        $parsePostedItems = static function (array $posted): array {
            $out = [];
            foreach ($posted as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $label = trim((string) ($row['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $href = trim((string) ($row['href'] ?? $row['url'] ?? '/'));
                if ($href === '' || !preg_match('#^(https?://|/|\#)#i', $href)) {
                    $href = '/' . ltrim($href, '/');
                }
                $out[] = [
                    'id'             => (string) ($row['id'] ?? ''),
                    'label'          => mb_substr($label, 0, 40),
                    'href'           => mb_substr($href, 0, 220),
                    'icon'           => (string) ($row['icon'] ?? 'link'),
                    'visibility'     => (string) ($row['visibility'] ?? 'all'),
                    'new_tab'        => !empty($row['new_tab']),
                    'enabled'        => !empty($row['enabled']),
                    'show_on_mobile' => !empty($row['show_on_mobile']),
                    'badge'          => mb_substr(trim((string) ($row['badge'] ?? '')), 0, 14),
                ];
            }
            return $out;
        };

        $postedRaw = isset($_POST['items']) && is_array($_POST['items']) ? $_POST['items'] : [];
        $workingList = $postedRaw !== [] ? $parsePostedItems($postedRaw) : $current;
        if ($workingList === []) {
            $workingList = $current;
        }

        if ($action === 'delete') {
            $targetId = trim((string) ($_POST['item_id'] ?? ''));
            $filtered = array_values(array_filter(
                $workingList,
                static fn (array $row): bool => (string) ($row['id'] ?? '') !== $targetId
            ));
            $this->admin->saveNavMenu($filtered);
            $_SESSION['_vf_acp_flash'] = 'Usunięto pozycję z menu nawigacji.';
            View::redirect('/admin?tab=menu');
        }

        if ($action === 'toggle') {
            $targetId = trim((string) ($_POST['item_id'] ?? ''));
            foreach ($workingList as &$row) {
                if ((string) ($row['id'] ?? '') === $targetId) {
                    $row['enabled'] = empty($row['enabled']);
                    break;
                }
            }
            unset($row);
            $this->admin->saveNavMenu($workingList);
            $_SESSION['_vf_acp_flash'] = 'Zmieniono widoczność pozycji menu.';
            View::redirect('/admin?tab=menu');
        }

        if ($action === 'move_up' || $action === 'move_down') {
            $targetId = trim((string) ($_POST['item_id'] ?? ''));
            $idx = null;
            foreach ($workingList as $i => $row) {
                if ((string) ($row['id'] ?? '') === $targetId) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx !== null) {
                $swap = $action === 'move_up' ? $idx - 1 : $idx + 1;
                if ($swap >= 0 && $swap < count($workingList)) {
                    $tmp = $workingList[$idx];
                    $workingList[$idx] = $workingList[$swap];
                    $workingList[$swap] = $tmp;
                    $this->admin->saveNavMenu($workingList);
                    $_SESSION['_vf_acp_flash'] = 'Zmieniono kolejność pozycji w menu.';
                }
            }
            View::redirect('/admin?tab=menu');
        }

        $updated = $parsePostedItems($postedRaw);
        $this->admin->saveNavMenu($updated);
        $_SESSION['_vf_acp_flash'] = 'Zapisano zmiany w ujednoliconym menu nawigacji (Desktop + Mobile).';
        View::redirect('/admin?tab=menu');
    }

    public function saveDonations(): void
    {
        $this->requireModuleCsrf('donations');

        $mode = strtolower(trim((string) ($_POST['paypal_mode'] ?? 'sandbox')));
        if (!in_array($mode, ['sandbox', 'live'], true)) {
            $mode = 'sandbox';
        }
        $currency = strtoupper(trim((string) ($_POST['donation_currency'] ?? 'PLN')));
        if (!in_array($currency, ['PLN', 'EUR', 'USD', 'GBP'], true)) {
            $currency = 'PLN';
        }

        $goal = max(10, (int) ($_POST['donation_monthly_goal'] ?? 500));
        $minAmt = max(1, (int) ($_POST['donation_min_amount'] ?? 5));
        $repBonus = max(0, min(5000, (int) ($_POST['donation_rep_bonus'] ?? 15)));
        $targetForumId = max(0, (int) ($_POST['donation_forum_id'] ?? 0));

        $tierMins = is_array($_POST['rep_tier_min'] ?? null) ? $_POST['rep_tier_min'] : [];
        $tierPts  = is_array($_POST['rep_tier_pts'] ?? null) ? $_POST['rep_tier_pts'] : [];
        $tiersByAmt = [];
        $tierCount = min(count($tierMins), count($tierPts), 24);
        for ($i = 0; $i < $tierCount; $i++) {
            $amtVal = round((float) str_replace(',', '.', trim((string) $tierMins[$i])), 2);
            $ptsVal = max(0, min(10000, (int) $tierPts[$i]));
            if ($amtVal >= 1.0 && $amtVal <= 10000.0) {
                $key = number_format($amtVal, 2, '.', '');
                $tiersByAmt[$key] = ['min_amount' => $amtVal, 'rep' => $ptsVal];
            }
        }
        $tiersClean = array_values($tiersByAmt);
        usort($tiersClean, static fn (array $a, array $b): int => $a['min_amount'] <=> $b['min_amount']);
        $tiersClean = array_slice($tiersClean, 0, 12);
        $tiersJson = $tiersClean !== []
            ? (string) json_encode($tiersClean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : '';

        $presetsRaw = trim((string) ($_POST['donation_presets'] ?? '10,25,50,100'));
        $presetsClean = [];
        foreach (preg_split('/[,\s;]+/', $presetsRaw) ?: [] as $p) {
            $v = (int) round((float) str_replace(',', '.', trim($p)));
            if ($v >= 1 && $v <= 10000) {
                $presetsClean[] = $v;
            }
        }
        $presetsStr = $presetsClean !== [] ? implode(',', array_slice($presetsClean, 0, 6)) : '10,25,50,100';

        $this->admin->saveSetting('donations_enabled', !empty($_POST['donations_enabled']) ? '1' : '0');
        $this->admin->saveSetting('paypal_mode', $mode);
        $this->admin->saveSetting('paypal_client_id', trim((string) ($_POST['paypal_client_id'] ?? '')));

        // Write-only secret: update only if admin typed a new secret
        $newSecret = trim((string) ($_POST['paypal_client_secret'] ?? ''));
        if ($newSecret !== '') {
            $this->admin->saveSetting('paypal_client_secret', $newSecret);
        } elseif (!empty($_POST['clear_paypal_secret'])) {
            $this->admin->saveSetting('paypal_client_secret', '');
        }

        $this->admin->saveSetting('donation_currency', $currency);
        $this->admin->saveSetting('donation_monthly_goal', (string) $goal);
        $this->admin->saveSetting('donation_min_amount', (string) $minAmt);
        $this->admin->saveSetting('donation_presets', $presetsStr);
        $this->admin->saveSetting('donation_forum_id', (string) $targetForumId);
        $this->admin->saveSetting('donation_auto_topic', !empty($_POST['donation_auto_topic']) ? '1' : '0');
        $this->admin->saveSetting('donation_topic_title', mb_substr(trim((string) ($_POST['donation_topic_title'] ?? '')), 0, 200));
        $this->admin->saveSetting('donation_topic_body', mb_substr(trim((string) ($_POST['donation_topic_body'] ?? '')), 0, 2500));
        $this->admin->saveSetting('donation_rep_bonus', (string) $repBonus);
        $this->admin->saveSetting('donation_rep_tiers_json', $tiersJson);
        $this->admin->saveSetting('donation_allow_anonymous', !empty($_POST['donation_allow_anonymous']) ? '1' : '0');
        $this->admin->saveSetting('donation_description', mb_substr(trim((string) ($_POST['donation_description'] ?? '')), 0, 500));

        $_SESSION['_vf_acp_flash'] = 'Zapisano konfigurację modułu dotacji i progów reputacji.';
        View::redirect('/admin?tab=donations');
    }

    public function testPayPal(): void
    {
        $this->requireModuleCsrf('donations');
        $paypal = new PayPalService($this->paypalEnvConfig, $this->admin->settings());
        $res = $paypal->testConnection();
        $_SESSION['_vf_acp_flash'] = ($res['ok'] ? '✅ ' : '❌ ') . $res['message'];
        View::redirect('/admin?tab=donations');
    }

    public function addManualDonation(): void
    {
        $this->requireModuleCsrf('donations');
        if ($this->donations === null) {
            View::redirect('/admin?tab=donations');
        }
        $donorName = trim((string) ($_POST['donor_name'] ?? ''));
        $amount = round((float) str_replace(',', '.', (string) ($_POST['amount'] ?? '0')), 2);
        $message = trim((string) ($_POST['message'] ?? ''));
        $createTopic = !empty($_POST['create_topic']);

        if ($donorName === '' || $amount <= 0) {
            $_SESSION['_vf_acp_flash'] = 'Podaj nick darczyńcy oraz prawidłową kwotę większą od zera.';
            View::redirect('/admin?tab=donations');
        }

        $settings = $this->admin->settings();
        $currency = strtoupper((string) ($settings['donation_currency'] ?? 'PLN'));
        $matchedId = null;
        foreach ($this->admin->listMembers($donorName, 5, 'all') as $m) {
            if (strtolower((string) ($m['username'] ?? '')) === strtolower($donorName)) {
                $matchedId = (int) $m['id'];
                $donorName = (string) $m['username'];
                break;
            }
        }

        $donId = $this->donations->createManualCompleted($matchedId, $donorName, $amount, $currency, $message, null);
        $topicCreated = false;
        if ($createTopic && $this->donationCtrl !== null) {
            $saved = $this->donations->findById($donId);
            if ($saved !== null) {
                $settingsOverride = $settings;
                $settingsOverride['donation_auto_topic'] = '1';
                $topicCreated = $this->donationCtrl->finalizeCompletedDonation($saved, $settingsOverride) !== null;
            }
        }

        $_SESSION['_vf_acp_flash'] = "Dodano ręczną dotację ({$donorName} · {$amount} {$currency})" . ($topicCreated ? ' oraz utworzono temat w wybranym dziale.' : '.');
        View::redirect('/admin?tab=donations');
    }

    private function sanitizeStaffContactUrl(string $raw): string
    {
        $url = trim($raw);
        if ($url === '') {
            return '';
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return mb_substr($url, 0, 260);
        }
        if (preg_match('#^https?://#i', $url)) {
            return mb_substr($url, 0, 260);
        }
        return '';
    }

    /** @return array<int, array<string, mixed>> */
    private function loadStaffContactItems(): array
    {
        $raw = (string) ($this->admin->settings()['staff_contact_items_json'] ?? '[]');
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return array_values(array_filter($decoded, static fn ($it): bool => is_array($it)));
    }

    public function saveStaffContactSettings(): void
    {
        $this->requireModuleCsrf('staff_contact');
        $enabled = !empty($_POST['staff_contact_enabled']) ? '1' : '0';
        $title = trim((string) ($_POST['staff_contact_title'] ?? 'Kontakt z administracją'));
        if ($title === '') {
            $title = 'Kontakt z administracją';
        }
        $subtitle = trim((string) ($_POST['staff_contact_subtitle'] ?? ''));
        $ctaLabel = trim((string) ($_POST['staff_contact_cta_label'] ?? ''));
        $ctaUrl = $this->sanitizeStaffContactUrl((string) ($_POST['staff_contact_cta_url'] ?? ''));

        $this->admin->saveSetting('staff_contact_enabled', $enabled);
        $this->admin->saveSetting('staff_contact_title', mb_substr($title, 0, 90));
        $this->admin->saveSetting('staff_contact_subtitle', mb_substr($subtitle, 0, 180));
        $this->admin->saveSetting('staff_contact_cta_label', mb_substr($ctaLabel, 0, 60));
        $this->admin->saveSetting('staff_contact_cta_url', $ctaUrl);

        $_SESSION['_vf_acp_flash'] = 'Zapisano ustawienia modułu „Kontakt z administracją”.';
        View::redirect('/admin?tab=staff_contact');
    }

    public function saveStaffContactEntry(): void
    {
        $this->requireModuleCsrf('staff_contact');
        $items = $this->loadStaffContactItems();

        $entryId = trim((string) ($_POST['entry_id'] ?? ''));
        $memberId = max(0, (int) ($_POST['member_id'] ?? 0));
        $memberUsernameRaw = trim((string) ($_POST['member_username'] ?? ''));
        if ($memberId <= 0 && $memberUsernameRaw !== '') {
            if (ctype_digit($memberUsernameRaw)) {
                $foundById = $this->admin->findMemberById((int) $memberUsernameRaw);
                if ($foundById !== null) {
                    $memberId = (int) $foundById['id'];
                }
            }
            if ($memberId <= 0) {
                $foundByNick = $this->admin->findMemberByUsernameExact($memberUsernameRaw);
                if ($foundByNick !== null) {
                    $memberId = (int) $foundByNick['id'];
                }
            }
        }
        if ($memberId > 0 && $this->admin->findMemberById($memberId) === null) {
            $memberId = 0;
        }
        $customName = mb_substr(trim((string) ($_POST['custom_name'] ?? '')), 0, 80);
        $roleLabel = mb_substr(trim((string) ($_POST['role_label'] ?? '')), 0, 60);
        $specialty = mb_substr(trim((string) ($_POST['specialty'] ?? '')), 0, 110);
        $discordHandle = mb_substr(trim((string) ($_POST['discord_handle'] ?? '')), 0, 64);
        $discordUrl = $this->sanitizeStaffContactUrl((string) ($_POST['discord_url'] ?? ''));
        $steamUrl = $this->sanitizeStaffContactUrl((string) ($_POST['steam_url'] ?? ''));
        $emailRaw = trim((string) ($_POST['email'] ?? ''));
        $email = ($emailRaw !== '' && filter_var($emailRaw, FILTER_VALIDATE_EMAIL)) ? mb_substr($emailRaw, 0, 120) : '';
        $customUrl = $this->sanitizeStaffContactUrl((string) ($_POST['custom_url'] ?? ''));
        $customLabel = mb_substr(trim((string) ($_POST['custom_label'] ?? '')), 0, 40);
        $accentColor = trim((string) ($_POST['accent_color'] ?? '#2563eb'));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#2563eb';
        }
        $showPm = !empty($_POST['show_pm']);
        $isActive = !empty($_POST['is_active']);

        if ($memberId <= 0 && $customName === '') {
            $_SESSION['_vf_acp_flash'] = $memberUsernameRaw !== ''
                ? ('Nie znaleziono konta użytkownika „' . $memberUsernameRaw . '”. Wybierz podpowiedź z listy lub wpisz własną nazwę.')
                : 'Wybierz użytkownika z listy lub podaj własną nazwę opiekuna.';
            View::redirect('/admin?tab=staff_contact');
        }

        $record = [
            'id'             => $entryId !== '' ? preg_replace('/[^a-zA-Z0-9_-]/', '', $entryId) : ('sc_' . bin2hex(random_bytes(5))),
            'member_id'      => $memberId,
            'custom_name'    => $customName,
            'role_label'     => $roleLabel,
            'specialty'      => $specialty,
            'discord_handle' => $discordHandle,
            'discord_url'    => $discordUrl,
            'steam_url'      => $steamUrl,
            'email'          => $email,
            'custom_url'     => $customUrl,
            'custom_label'   => $customLabel !== '' ? $customLabel : 'Link',
            'accent_color'   => $accentColor,
            'show_pm'        => $showPm,
            'is_active'      => $isActive,
        ];

        $updated = false;
        foreach ($items as $idx => $existing) {
            if ((string) ($existing['id'] ?? '') === $record['id']) {
                $items[$idx] = $record;
                $updated = true;
                break;
            }
        }
        if (!$updated) {
            if (count($items) >= 24) {
                $_SESSION['_vf_acp_flash'] = 'Osiągnięto limit 24 wpisów w module Kontakt z administracją.';
                View::redirect('/admin?tab=staff_contact');
            }
            $items[] = $record;
        }

        $this->admin->saveSetting('staff_contact_items_json', json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
        $_SESSION['_vf_acp_flash'] = $updated ? 'Zaktualizowano kontakt z administracją.' : 'Dodano nowy kontakt do panelu bocznego.';
        View::redirect('/admin?tab=staff_contact');
    }

    public function deleteStaffContactEntry(): void
    {
        $this->requireModuleCsrf('staff_contact');
        $entryId = trim((string) ($_POST['entry_id'] ?? ''));
        $items = array_values(array_filter(
            $this->loadStaffContactItems(),
            static fn (array $it): bool => (string) ($it['id'] ?? '') !== $entryId
        ));
        $this->admin->saveSetting('staff_contact_items_json', json_encode($items, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
        $_SESSION['_vf_acp_flash'] = 'Usunięto wpis z modułu Kontakt z administracją.';
        View::redirect('/admin?tab=staff_contact');
    }

    public function moveStaffContactEntry(): void
    {
        $this->requireModuleCsrf('staff_contact');
        $entryId = trim((string) ($_POST['entry_id'] ?? ''));
        $dir = trim((string) ($_POST['direction'] ?? 'up')) === 'down' ? 1 : -1;
        $items = $this->loadStaffContactItems();
        foreach ($items as $idx => $it) {
            if ((string) ($it['id'] ?? '') === $entryId) {
                $targetIdx = $idx + $dir;
                if ($targetIdx >= 0 && $targetIdx < count($items)) {
                    $tmp = $items[$targetIdx];
                    $items[$targetIdx] = $items[$idx];
                    $items[$idx] = $tmp;
                    $this->admin->saveSetting('staff_contact_items_json', json_encode(array_values($items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]');
                }
                break;
            }
        }
        View::redirect('/admin?tab=staff_contact');
    }

    public function recountStats(): void
    {
        $this->requireModuleCsrf('overview');
        $this->admin->recountAllCounters();
        $_SESSION['_vf_acp_flash'] = 'Przeliczono i zsynchronizowano wszystkie liczniki tematów, postów i użytkowników.';
        View::redirect('/admin?tab=overview');
    }

    public function prunePresence(): void
    {
        $this->requireModuleCsrf('overview');
        $removed = $this->admin->prunePresence(1200);
        $_SESSION['_vf_acp_flash'] = "Wyczyszczono wygasłe sesje obecności (usunięto wpisów: {$removed}).";
        View::redirect('/admin?tab=overview');
    }

    public function exportJson(): void
    {
        $this->requireAcpModule('overview');
        $payload = $this->admin->exportStructureJson();
        $filename = 'veloforum-structure-' . date('Y-m-d') . '.json';
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function saveAnnouncement(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        $content = trim((string) ($_POST['content'] ?? ''));
        if ($title !== '' && $content !== '') {
            $this->admin->saveAnnouncement(
                $id > 0 ? $id : null,
                $title,
                $content,
                (string) ($_POST['tone'] ?? 'info'),
                (string) ($_POST['placement'] ?? 'home'),
                trim((string) ($_POST['link_label'] ?? '')),
                trim((string) ($_POST['link_url'] ?? '')),
                true
            );
            $_SESSION['_vf_acp_flash'] = "Opublikowano ogłoszenie globalne „{$title}”.";
        }
        View::redirect('/admin?tab=customize#announcements');
    }

    public function toggleAnnouncement(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->admin->toggleAnnouncement($id);
            $_SESSION['_vf_acp_flash'] = 'Zmieniono status wyświetlania ogłoszenia.';
        }
        View::redirect('/admin?tab=customize#announcements');
    }

    public function deleteAnnouncement(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->admin->deleteAnnouncement($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto ogłoszenie globalne.';
        }
        View::redirect('/admin?tab=customize#announcements');
    }

    public function savePrefix(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        $label = trim((string) ($_POST['label'] ?? ''));
        $color = trim((string) ($_POST['color_hex'] ?? '#2563eb'));
        if ($label !== '') {
            $this->admin->savePrefix($id > 0 ? $id : null, $label, $color, (int) ($_POST['position'] ?? 0));
            $_SESSION['_vf_acp_flash'] = "Zapisano prefiks tematów „{$label}”.";
        }
        View::redirect('/admin?tab=customize#prefixes');
    }

    public function deletePrefix(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->admin->deletePrefix($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto prefiks tematów.';
        }
        View::redirect('/admin?tab=customize#prefixes');
    }

    public function saveProfileField(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        $label = trim((string) ($_POST['label'] ?? ''));
        $fieldKey = trim((string) ($_POST['field_key'] ?? ''));
        if ($label !== '') {
            $this->admin->saveProfileField(
                $id > 0 ? $id : null,
                $fieldKey !== '' ? $fieldKey : $label,
                $label,
                trim((string) ($_POST['placeholder'] ?? '')),
                !empty($_POST['show_in_post']),
                (int) ($_POST['position'] ?? 0)
            );
            $_SESSION['_vf_acp_flash'] = "Zapisano dodatkowe pole profilu „{$label}”.";
        }
        View::redirect('/admin?tab=customize#profile-fields');
    }

    public function deleteProfileField(): void
    {
        $this->requireModuleCsrf('customize');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $this->admin->deleteProfileField($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto pole profilu.';
        }
        View::redirect('/admin?tab=customize#profile-fields');
    }

    public function saveAchievement(): void
    {
        $this->requireModuleCsrf('achievements');
        if ($this->achievements === null) {
            View::redirect('/admin?tab=achievements');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $title = trim((string) ($_POST['title'] ?? ''));
        if ($title !== '') {
            $this->achievements->save(
                $id > 0 ? $id : null,
                $title,
                trim((string) ($_POST['description'] ?? '')),
                (string) ($_POST['icon'] ?? 'trophy'),
                (string) ($_POST['color_hex'] ?? '#2563eb'),
                (string) ($_POST['rule_type'] ?? 'manual'),
                max(1, (int) ($_POST['rule_threshold'] ?? 1)),
                (int) ($_POST['is_active'] ?? 1) === 1,
                (int) ($_POST['position'] ?? 0)
            );
            $_SESSION['_vf_acp_flash'] = "Zapisano osiągnięcie „{$title}”.";
        }
        View::redirect('/admin?tab=achievements');
    }

    public function toggleAchievement(): void
    {
        $this->requireModuleCsrf('achievements');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->achievements !== null) {
            $this->achievements->toggleActive($id);
            $_SESSION['_vf_acp_flash'] = 'Zmieniono status osiągnięcia.';
        }
        View::redirect('/admin?tab=achievements');
    }

    public function deleteAchievement(): void
    {
        $this->requireModuleCsrf('achievements');
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0 && $this->achievements !== null) {
            $this->achievements->delete($id);
            $_SESSION['_vf_acp_flash'] = 'Usunięto osiągnięcie wraz z jego nadaniami.';
        }
        View::redirect('/admin?tab=achievements');
    }

    public function grantAchievement(): void
    {
        $user = $this->requireModuleCsrf('achievements');
        $achievementId = (int) ($_POST['achievement_id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $note = trim((string) ($_POST['note'] ?? ''));
        if ($achievementId > 0 && $memberId > 0 && $this->achievements !== null) {
            $this->achievements->grant(
                $achievementId,
                $memberId,
                (int) $user['id'],
                (string) $user['username'],
                $note
            );
            $ach = $this->achievements->findById($achievementId);
            if ($ach) {
                $this->notifications->create(
                    $memberId,
                    (int) $user['id'],
                    (string) $user['username'],
                    'system',
                    null,
                    null,
                    "Przyznano Ci osiągnięcie: „{$ach['title']}”!"
                );
            }
            $_SESSION['_vf_acp_flash'] = 'Przyznano osiągnięcie wybranemu użytkownikowi.';
        }
        View::redirect('/admin?tab=achievements#grant-award');
    }

    public function revokeAchievement(): void
    {
        $this->requireModuleCsrf('achievements');
        $achievementId = (int) ($_POST['achievement_id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        if ($achievementId > 0 && $memberId > 0 && $this->achievements !== null) {
            $this->achievements->revoke($achievementId, $memberId);
            $_SESSION['_vf_acp_flash'] = 'Cofnięto nadane osiągnięcie użytkownikowi.';
        }
        View::redirect('/admin?tab=achievements#grant-award');
    }

    public function banIp(): void
    {
        $user = $this->requireModuleCsrf('security');
        $ip = trim((string) ($_POST['ip_address'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $durationRaw = trim((string) ($_POST['duration_hours'] ?? '168'));
        $durationHours = $durationRaw === 'perm' ? null : max(1, min(8760, (int) $durationRaw));

        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            $_SESSION['_vf_acp_flash'] = 'Błąd: podaj poprawny adres IPv4 lub IPv6.';
            View::redirect('/admin?tab=security');
        }

        if ($this->admin->banIp($ip, $reason, (int) $user['id'], (string) $user['username'], $durationHours)) {
            $this->auth->logSecurityEvent(
                'ip_blocked',
                (int) $user['id'],
                (string) $user['username'],
                'Dodano blokadę IP ' . $ip . ($reason !== '' ? ': ' . $reason : ''),
                $ip
            );
            $_SESSION['_vf_acp_flash'] = "Adres IP {$ip} został zablokowany.";
        } else {
            $_SESSION['_vf_acp_flash'] = 'Nie udało się zapisać blokady adresu IP.';
        }
        View::redirect('/admin?tab=security');
    }

    public function unbanIp(): void
    {
        $user = $this->requireModuleCsrf('security');
        $banId = (int) ($_POST['ban_id'] ?? 0);
        if ($banId > 0) {
            $removedIp = $this->admin->unbanIp($banId);
            if ($removedIp !== null) {
                $this->auth->logSecurityEvent(
                    'ip_blocked',
                    (int) $user['id'],
                    (string) $user['username'],
                    'Zdjęto blokadę adresu IP ' . $removedIp . '.',
                    $removedIp
                );
                $_SESSION['_vf_acp_flash'] = "Odblokowano adres IP {$removedIp}.";
            }
        }
        View::redirect('/admin?tab=security');
    }

    public function saveModTemplate(): void
    {
        $user = $this->requireModuleCsrf('mod_templates');
        if ($this->modTemplates === null) {
            $_SESSION['_vf_acp_flash'] = 'Moduł szablonów moderacyjnych jest niedostępny.';
            View::redirect('/admin?tab=mod_templates');
        }

        $validGroupIds = array_map(static fn (array $g): int => (int) $g['id'], $this->admin->listGroups());
        $validForumIds = array_map(static fn (array $f): int => (int) $f['id'], $this->forums->allOrdered());
        $validPrefixIds = array_map(static fn (array $p): int => (int) $p['id'], $this->admin->listPrefixes());

        $rawGroups = is_array($_POST['allowed_group_ids'] ?? null) ? $_POST['allowed_group_ids'] : [];
        $allowedGroupIds = array_values(array_intersect(
            array_map('intval', $rawGroups),
            $validGroupIds
        ));

        $forumScope = (string) ($_POST['forum_scope'] ?? 'all');
        $allowedForumIds = [];
        if ($forumScope === 'selected') {
            $rawForums = is_array($_POST['allowed_forum_ids'] ?? null) ? $_POST['allowed_forum_ids'] : [];
            $allowedForumIds = array_values(array_intersect(
                array_map('intval', $rawForums),
                $validForumIds
            ));
        }

        $moveToForumId = (int) ($_POST['move_to_forum_id'] ?? 0);
        if ($moveToForumId > 0 && !in_array($moveToForumId, $validForumIds, true)) {
            $moveToForumId = 0;
        }
        $setPrefixId = (int) ($_POST['set_prefix_id'] ?? 0);
        if ($setPrefixId > 0 && !in_array($setPrefixId, $validPrefixIds, true)) {
            $setPrefixId = 0;
        }

        $id = (int) ($_POST['id'] ?? 0);
        try {
            $savedId = $this->modTemplates->save([
                'id'                => $id,
                'title'             => (string) ($_POST['title'] ?? ''),
                'description'       => (string) ($_POST['description'] ?? ''),
                'color_hex'         => (string) ($_POST['color_hex'] ?? '#2563eb'),
                'content_html'      => (string) ($_POST['content_html'] ?? ''),
                'allowed_group_ids' => $allowedGroupIds,
                'allowed_forum_ids' => $allowedForumIds,
                'lock_action'       => (string) ($_POST['lock_action'] ?? 'none'),
                'pin_action'        => (string) ($_POST['pin_action'] ?? 'none'),
                'move_to_forum_id'  => $moveToForumId > 0 ? $moveToForumId : null,
                'set_prefix_id'     => $setPrefixId > 0 ? $setPrefixId : null,
                'title_prefix'      => (string) ($_POST['title_prefix'] ?? ''),
                'title_suffix'      => (string) ($_POST['title_suffix'] ?? ''),
                'is_active'         => !empty($_POST['is_active']) ? 1 : 0,
                'position'          => (int) ($_POST['position'] ?? 1),
            ]);
            $this->auth->logSecurityEvent(
                'admin_action',
                (int) $user['id'],
                (string) $user['username'],
                ($id > 0 ? 'Zaktualizowano' : 'Utworzono') . ' szablon moderacyjny #' . $savedId . '.'
            );
            $_SESSION['_vf_acp_flash'] = $id > 0
                ? 'Zaktualizowano szablon moderacyjny.'
                : 'Utworzono nowy szablon moderacyjny.';
        } catch (\InvalidArgumentException $e) {
            $_SESSION['_vf_acp_flash'] = $e->getMessage();
        }
        View::redirect('/admin?tab=mod_templates');
    }

    public function toggleModTemplate(): void
    {
        $user = $this->requireModuleCsrf('mod_templates');
        $id = (int) ($_POST['id'] ?? 0);
        if ($this->modTemplates !== null && $id > 0) {
            $this->modTemplates->toggleActive($id);
            $this->auth->logSecurityEvent(
                'admin_action',
                (int) $user['id'],
                (string) $user['username'],
                'Zmieniono status aktywności szablonu moderacyjnego #' . $id . '.'
            );
            $_SESSION['_vf_acp_flash'] = 'Zmieniono status szablonu moderacyjnego.';
        }
        View::redirect('/admin?tab=mod_templates');
    }

    public function deleteModTemplate(): void
    {
        $user = $this->requireModuleCsrf('mod_templates');
        $id = (int) ($_POST['id'] ?? 0);
        if ($this->modTemplates !== null && $id > 0) {
            $this->modTemplates->delete($id);
            $this->auth->logSecurityEvent(
                'admin_action',
                (int) $user['id'],
                (string) $user['username'],
                'Usunięto szablon moderacyjny #' . $id . '.'
            );
            $_SESSION['_vf_acp_flash'] = 'Usunięto szablon moderacyjny.';
        }
        View::redirect('/admin?tab=mod_templates');
    }

    private function requireAcpAccess(): array
    {
        $user = $this->auth->currentMember();
        $allowed = $user !== null && ($this->permissions
            ? $this->permissions->canAccessAcp($user)
            : (int) ($user['is_admin'] ?? 0) === 1);
        if (!$allowed) {
            $this->view->renderError(
                403,
                'Brak uprawnień do Panelu Administracyjnego (ACP)',
                'Twoja grupa nie posiada dostępu do żadnej sekcji Panelu Administracyjnego (ACP).',
                [
                    'errorArea'   => 'Panel Administracyjny (ACP)',
                    'errorHint'   => $user
                        ? 'Jeśli potrzebujesz dostępu do wybranego modułu ACP, poproś głównego administratora o przydzielenie go w zakładce Uprawnienia (RBAC).'
                        : 'Zaloguj się na konto z uprawnieniami ACP, aby kontynuować.',
                    'currentUser' => $user,
                ]
            );
        }
        return $user;
    }

    private function requireAcpModule(string $module): array
    {
        $user = $this->requireAcpAccess();
        $hasAccess = $this->permissions
            ? $this->permissions->canAccessAcpModule($user, $module)
            : (int) ($user['is_admin'] ?? 0) === 1;
        if (!$hasAccess) {
            $this->view->renderError(
                403,
                'Brak dostępu do tego modułu ACP',
                'Twoja grupa posiada ograniczony dostęp do Panelu Administracyjnego i nie obejmuje modułu „' . $module . '”.',
                [
                    'errorArea'   => 'Kontrola dostępu RBAC',
                    'errorHint'   => 'Wróć do Panelu Administracyjnego, aby korzystać z przypisanych Ci modułów.',
                    'currentUser' => $user,
                ]
            );
        }
        return $user;
    }

    private function requireModuleCsrf(string $module): array
    {
        $user = $this->requireAcpModule($module);
        if (!Csrf::verify($_POST['_csrf'] ?? null) || !Csrf::verifySameOrigin()) {
            $this->view->renderError(
                403,
                'Wygasła sesja bezpieczeństwa formularza',
                'Token bezpieczeństwa (CSRF) jest nieprawidłowy lub wygasł. Odśwież stronę panelu i wyślij formularz ponownie.',
                [
                    'errorArea'   => 'Ochrona sesji ACP',
                    'errorHint'   => 'Ze względów bezpieczeństwa wszystkie operacje w ACP wymagają ważnego tokenu z tej samej domeny.',
                    'currentUser' => $user,
                ]
            );
        }
        return $user;
    }
}
