<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Controller\Admin\AdminAppearanceTrait;
use VeloForum\Controller\Admin\AdminCommunityTrait;
use VeloForum\Controller\Admin\AdminDonationsStaffTrait;
use VeloForum\Controller\Admin\AdminForumsTrait;
use VeloForum\Controller\Admin\AdminSecurityModTrait;
use VeloForum\Controller\Admin\AdminUsersGroupsTrait;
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
    use AdminForumsTrait;
    use AdminUsersGroupsTrait;
    use AdminCommunityTrait;
    use AdminAppearanceTrait;
    use AdminDonationsStaffTrait;
    use AdminSecurityModTrait;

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
