<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Service\AmxBansService;
use VeloForum\Service\AuthService;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;

final class AmxBansController
{
    public function __construct(
        private readonly View $view,
        private readonly AmxBansService $amxBans,
        private readonly AdminRepository $adminRepo,
        private readonly AuthService $auth,
        private readonly PermissionService $permissions,
        private readonly SeoService $seo
    ) {
    }

    public function index(): void
    {
        $user = $this->auth->currentMember();
        $cfg = $this->amxBans->config();
        $canManage = $this->permissions->canManageAmxBans($user);
        $canOpenAcp = $this->permissions->canAccessAcpModule($user, 'amxbans');

        if (!$cfg['enabled'] && !$canOpenAcp) {
            $this->view->renderError(
                403,
                'Moduł AMXBans jest wyłączony',
                'Administrator forum tymczasowo wyłączył publiczny podgląd listy banów CS 1.6.',
                [
                    'errorArea'   => 'AMXBans CS 1.6',
                    'currentUser' => $user,
                ]
            );
            return;
        }

        $section = (string) ($_GET['view'] ?? 'bans');
        if ($section === 'admins' && !$cfg['show_admins_tab']) {
            $section = 'bans';
        }
        if (!in_array($section, ['bans', 'admins', 'stats'], true)) {
            $section = 'bans';
        }
        $query = trim((string) ($_GET['q'] ?? ''));
        $status = (string) ($_GET['status'] ?? 'all');
        if (!in_array($status, ['all', 'active', 'permanent', 'timed', 'expired'], true)) {
            $status = 'all';
        }
        $server = trim((string) ($_GET['server'] ?? ''));
        $sort = (string) ($_GET['sort'] ?? 'newest');
        if (!in_array($sort, ['newest', 'longest', 'kicks'], true)) {
            $sort = 'newest';
        }
        $checkQuery = trim((string) ($_GET['check'] ?? ''));
        $checkResult = null;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $showFullIp = $cfg['show_ip_public'] || $canManage;

        $stats = ['total' => 0, 'active' => 0, 'permanent' => 0, 'expired_or_ub' => 0, 'admins' => 0];
        $bansData = ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
        $adminsList = [];
        $connectedServers = $this->amxBans->connectedServers();
        $serverNames = [];
        foreach ($connectedServers as $cs) {
            $sn = trim((string) ($cs['name'] ?? ''));
            if ($sn !== '') {
                $serverNames[$sn] = $sn;
            }
        }
        $servicePrefixes = $this->amxBans->listServicePrefixes();
        $prefixFilterId = max(0, (int) ($_GET['prefix'] ?? 0));
        $analytics = ['top_admins' => [], 'top_countries' => [], 'top_reasons' => [], 'by_server' => []];
        $steamHistoryMap = [];
        $connectionError = null;

        if ($cfg['is_configured']) {
            $stats = $this->amxBans->stats();
            $connectionError = $this->amxBans->lastError();
            if ($connectionError === null) {
                foreach ($this->amxBans->listServerNames() as $sn) {
                    $serverNames[$sn] = $sn;
                }
                if ($checkQuery !== '') {
                    $checkResult = $this->amxBans->checkPlayerBan($checkQuery, $showFullIp);
                }
                if ($section === 'admins') {
                    $adminsList = $this->amxBans->enrichAdmins($this->amxBans->listAdmins(true, $query));
                    if ($prefixFilterId > 0) {
                        $adminsList = array_values(array_filter(
                            $adminsList,
                            static fn (array $a): bool => (int) ($a['service_prefix_id'] ?? 0) === $prefixFilterId
                        ));
                    }
                } elseif ($section === 'stats') {
                    $analytics = $this->amxBans->analyticsSummary();
                } else {
                    $bansData = $this->amxBans->listBans($query, $status, $server, $page, $cfg['per_page'], $showFullIp, $sort);
                    $bansData['items'] = $this->amxBans->enrichBans($bansData['items']);
                    foreach ($bansData['items'] as $bRow) {
                        $sid = trim((string) ($bRow['player_id'] ?? ''));
                        if ($sid !== '' && (int) ($bRow['recidivism_count'] ?? 1) > 1 && !isset($steamHistoryMap[$sid])) {
                            $steamHistoryMap[$sid] = $this->amxBans->findBanHistoryBySteamId($sid, 8);
                        }
                    }
                }
                $connectionError = $this->amxBans->lastError();
            }
        }

        $appealForumUrl = $cfg['appeal_forum_id'] > 0
            ? View::url('/forum/' . (int) $cfg['appeal_forum_id'])
            : '';

        $flash = $_SESSION['_vf_amx_flash'] ?? null;
        unset($_SESSION['_vf_amx_flash']);
        $flashType = $_SESSION['_vf_amx_flash_type'] ?? 'info';
        unset($_SESSION['_vf_amx_flash_type']);

        $safeCfg = $cfg;
        $safeCfg['db_pass'] = '';
        $safeCfg['db_user'] = '';
        $safeCfg['db_host'] = '';
        $safeCfg['db_name'] = '';

        $this->view->render('amxbans', [
            'pageTitle'        => $cfg['page_title'],
            'seo'              => $this->seo->build([
                'title'       => $cfg['page_title'],
                'description' => $cfg['page_subtitle'],
                'path'        => '/bans',
            ]),
            'currentUser'      => $user,
            'amxCfg'           => $safeCfg,
            'stats'            => $stats,
            'section'          => $section,
            'query'            => $query,
            'status'           => $status,
            'server'           => $server,
            'sort'             => $sort,
            'checkQuery'       => $checkQuery,
            'checkResult'      => $checkResult,
            'serverNames'      => array_values($serverNames),
            'connectedServers' => $connectedServers,
            'bansData'         => $bansData,
            'adminsList'       => $adminsList,
            'servicePrefixes'  => $servicePrefixes,
            'prefixFilterId'   => $prefixFilterId,
            'analytics'        => $analytics,
            'steamHistoryMap'  => $steamHistoryMap,
            'countryCatalog'   => AmxBansService::COUNTRY_CATALOG,
            'appealForumUrl'   => $appealForumUrl,
            'canManage'        => $canManage,
            'canOpenAcp'       => $canOpenAcp,
            'showFullIp'       => $showFullIp,
            'connectionError'  => $connectionError,
            'flash'            => $flash,
            'flashType'        => $flashType,
        ]);
    }

    public function addBan(): void
    {
        $user = $this->requirePublicManageCsrf();
        $nick = trim((string) ($_POST['player_nick'] ?? ''));
        $reason = trim((string) ($_POST['ban_reason'] ?? ''));
        $steamId = trim((string) ($_POST['player_id'] ?? ''));
        $playerIp = trim((string) ($_POST['player_ip'] ?? ''));
        $banLength = max(0, (int) ($_POST['ban_length'] ?? 0));
        $banType = (string) ($_POST['ban_type'] ?? 'S');
        $serverName = trim((string) ($_POST['server_name'] ?? 'Strona WWW (AMXBans)'));
        $countryCode = trim((string) ($_POST['player_country_code'] ?? ''));

        if ($nick === '' || $reason === '' || ($steamId === '' && $playerIp === '')) {
            $this->setPublicFlash('Podaj nick gracza, powód oraz SteamID lub adres IP.', 'error');
            View::redirect('/bans');
        }

        $ok = $this->amxBans->addBan([
            'player_nick'         => $nick,
            'player_id'           => $steamId !== '' ? $steamId : 'VALVE_ID_LAN',
            'player_ip'           => $playerIp !== '' ? $playerIp : '0.0.0.0',
            'player_country_code' => $countryCode,
            'admin_member_id'     => (int) ($user['id'] ?? 0),
            'admin_ip'            => (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
            'admin_id'            => 'FORUM_UID_' . (int) ($user['id'] ?? 0),
            'admin_nick'          => (string) ($user['username'] ?? 'Administrator'),
            'ban_type'            => $banType,
            'ban_reason'          => $reason,
            'ban_length'          => $banLength,
            'server_name'         => $serverName !== '' ? $serverName : 'Strona WWW (AMXBans)',
        ]);

        if ($ok) {
            $this->setPublicFlash('Dodano bana dla gracza „' . $nick . '”.', 'success');
        } else {
            $this->setPublicFlash($this->amxBans->lastError() ?? 'Nie udało się dodać bana.', 'error');
        }
        View::redirect('/bans');
    }

    public function editBan(): void
    {
        $this->requirePublicManageCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $nick = trim((string) ($_POST['player_nick'] ?? ''));
        $reason = trim((string) ($_POST['ban_reason'] ?? ''));
        $steamId = trim((string) ($_POST['player_id'] ?? ''));
        $playerIp = trim((string) ($_POST['player_ip'] ?? ''));
        $banLength = max(0, (int) ($_POST['ban_length'] ?? 0));
        $banType = (string) ($_POST['ban_type'] ?? 'S');
        $serverName = trim((string) ($_POST['server_name'] ?? 'Strona WWW (AMXBans)'));
        $countryCode = trim((string) ($_POST['player_country_code'] ?? ''));

        if ($bid <= 0 || $nick === '' || $reason === '') {
            $this->setPublicFlash('Nieprawidłowe dane edycji bana.', 'error');
            View::redirect('/bans');
        }

        $payload = [
            'player_nick' => $nick,
            'player_id'   => $steamId !== '' ? $steamId : 'VALVE_ID_LAN',
            'player_ip'   => $playerIp !== '' ? $playerIp : '0.0.0.0',
            'ban_type'    => $banType,
            'ban_reason'  => $reason,
            'ban_length'  => $banLength,
            'server_name' => $serverName,
        ];
        if ($countryCode !== '') {
            $payload['player_country_code'] = $countryCode;
        }
        $ok = $this->amxBans->updateBan($bid, $payload);

        $this->setPublicFlash(
            $ok ? "Zaktualizowano bana #{$bid}." : ($this->amxBans->lastError() ?? 'Błąd aktualizacji bana.'),
            $ok ? 'success' : 'error'
        );
        View::redirect('/bans');
    }

    public function unban(): void
    {
        $this->requirePublicManageCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->unban($bid);
        $this->setPublicFlash(
            $ok ? "Gracz z bana #{$bid} został odbanowany (UB)." : 'Nie udało się zdjąć bana.',
            $ok ? 'success' : 'error'
        );
        View::redirect('/bans');
    }

    public function reban(): void
    {
        $this->requirePublicManageCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->reban($bid);
        $this->setPublicFlash(
            $ok ? "Przywrócono aktywność bana #{$bid}." : 'Nie udało się przywrócić bana.',
            $ok ? 'success' : 'error'
        );
        View::redirect('/bans');
    }

    public function deleteBan(): void
    {
        $this->requirePublicManageCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->deleteBan($bid);
        $this->setPublicFlash(
            $ok ? "Usunięto wpis bana #{$bid} z bazy AMXBans." : 'Nie udało się usunąć wpisu bana.',
            $ok ? 'success' : 'error'
        );
        View::redirect('/bans');
    }

    // ==================== ACP ACTIONS ====================

    public function saveSettings(): void
    {
        $this->requireAcpCsrf();

        $port = (int) ($_POST['amxbans_db_port'] ?? 3306);
        if ($port < 1 || $port > 65535) {
            $port = 3306;
        }
        $perPage = (int) ($_POST['amxbans_per_page'] ?? 20);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 20;
        }
        $prefix = AmxBansService::sanitizePrefix((string) ($_POST['amxbans_db_prefix'] ?? 'amx_'));

        $cleanHost = preg_replace('/[^a-zA-Z0-9._:\-\[\]]/', '', trim((string) ($_POST['amxbans_db_host'] ?? ''))) ?? '';
        $cleanDbName = preg_replace('/[^a-zA-Z0-9_$-]/', '', trim((string) ($_POST['amxbans_db_name'] ?? ''))) ?? '';

        $this->adminRepo->saveSetting('amxbans_enabled', !empty($_POST['amxbans_enabled']) ? '1' : '0');
        $this->adminRepo->saveSetting('amxbans_page_title', mb_substr(trim((string) ($_POST['amxbans_page_title'] ?? 'AMXBans CS 1.6')), 0, 120));
        $this->adminRepo->saveSetting('amxbans_page_subtitle', mb_substr(trim((string) ($_POST['amxbans_page_subtitle'] ?? '')), 0, 240));
        $this->adminRepo->saveSetting('amxbans_db_host', mb_substr($cleanHost, 0, 190));
        $this->adminRepo->saveSetting('amxbans_db_port', (string) $port);
        $this->adminRepo->saveSetting('amxbans_db_name', mb_substr($cleanDbName, 0, 128));
        $this->adminRepo->saveSetting('amxbans_db_user', mb_substr(trim((string) ($_POST['amxbans_db_user'] ?? '')), 0, 128));
        $this->adminRepo->saveSetting('amxbans_db_prefix', $prefix);
        $this->adminRepo->saveSetting('amxbans_per_page', (string) $perPage);
        $this->adminRepo->saveSetting('amxbans_show_ip_public', !empty($_POST['amxbans_show_ip_public']) ? '1' : '0');
        $this->adminRepo->saveSetting('amxbans_show_admins_tab', !empty($_POST['amxbans_show_admins_tab']) ? '1' : '0');
        $appealForumId = max(0, (int) ($_POST['amxbans_appeal_forum_id'] ?? 0));
        $this->adminRepo->saveSetting('amxbans_appeal_forum_id', (string) $appealForumId);

        $newPass = (string) ($_POST['amxbans_db_pass'] ?? '');
        if ($newPass !== '') {
            $this->adminRepo->saveSetting('amxbans_db_pass', $newPass);
        } elseif (!empty($_POST['amxbans_clear_db_pass'])) {
            $this->adminRepo->saveSetting('amxbans_db_pass', '');
        }

        $_SESSION['_vf_acp_flash'] = 'Zapisano konfigurację bazy danych i modułu AMXBans CS 1.6.';
        View::redirect('/admin?tab=amxbans');
    }

    public function testConnection(): void
    {
        $this->requireAcpCsrf();
        $res = $this->amxBans->testConnection();
        $_SESSION['_vf_acp_flash'] = ($res['ok'] ? '✅ ' : '❌ ') . $res['message'];
        View::redirect('/admin?tab=amxbans');
    }

    public function saveAdmin(): void
    {
        $this->requireAcpCsrf();

        $typedAccess = AmxBansService::sanitizeAccessFlags((string) ($_POST['access'] ?? ''));
        $accessFlags = $_POST['access_flags'] ?? [];
        if ($typedAccess !== '') {
            $accessStr = $typedAccess;
        } elseif (is_array($accessFlags) && $accessFlags !== []) {
            $accessStr = AmxBansService::sanitizeAccessFlags(implode('', array_map('strval', $accessFlags)));
        } else {
            $accessStr = 'z';
        }

        $assignedServerIds = [];
        if (isset($_POST['assigned_server_ids']) && is_array($_POST['assigned_server_ids'])) {
            foreach ($_POST['assigned_server_ids'] as $sid) {
                $sidInt = (int) $sid;
                if ($sidInt > 0) {
                    $assignedServerIds[] = $sidInt;
                }
            }
        }

        $serviceComment = mb_substr(trim((string) ($_POST['service_comment'] ?? '')), 0, 255);

        $ok = $this->amxBans->saveAdmin([
            'id'                  => (int) ($_POST['id'] ?? 0),
            'username'            => (string) ($_POST['username'] ?? ''),
            'nickname'            => (string) ($_POST['nickname'] ?? ''),
            'steamid'             => (string) ($_POST['steamid'] ?? ''),
            'password'            => (string) ($_POST['password'] ?? ''),
            'flags'               => (string) ($_POST['flags'] ?? 'ce'),
            'access'              => $accessStr,
            'days'                => (int) ($_POST['days'] ?? 0),
            'ashow'               => !empty($_POST['ashow']),
            'forum_member_id'     => max(0, (int) ($_POST['forum_member_id'] ?? 0)),
            'service_prefix_id'   => max(0, (int) ($_POST['service_prefix_id'] ?? 0)),
            'service_label'       => '',
            'service_comment'     => $serviceComment,
            'assigned_server_ids' => $assignedServerIds,
        ]);

        $_SESSION['_vf_acp_flash'] = $ok
            ? 'Zapisano konto admina / usługi AMXX oraz przypisanie do użytkownika forum.'
            : ('❌ ' . ($this->amxBans->lastError() ?? 'Nie udało się zapisać admina AMXX.'));
        View::redirect('/admin?tab=amxbans&sub=admins');
    }

    public function deleteAdmin(): void
    {
        $this->requireAcpCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->amxBans->deleteAdmin($id);
        $_SESSION['_vf_acp_flash'] = $ok
            ? "Usunięto admina AMXX #{$id}."
            : '❌ Nie udało się usunąć admina AMXX.';
        View::redirect('/admin?tab=amxbans&sub=admins');
    }

    public function saveServicePrefix(): void
    {
        $this->requireAcpCsrf();
        $res = $this->amxBans->saveServicePrefix([
            'id'        => (int) ($_POST['id'] ?? 0),
            'name'      => (string) ($_POST['name'] ?? ''),
            'color_hex' => (string) ($_POST['color_hex'] ?? '#2563eb'),
            'position'  => (int) ($_POST['position'] ?? 1),
        ]);
        $_SESSION['_vf_acp_flash'] = !empty($res['ok'])
            ? 'Zapisano prefiks usługi AMXBans.'
            : ('❌ ' . (string) ($res['error'] ?? 'Nie udało się zapisać prefiksu usługi.'));
        View::redirect('/admin?tab=amxbans&sub=admins');
    }

    public function deleteServicePrefix(): void
    {
        $this->requireAcpCsrf();
        $id = (int) ($_POST['id'] ?? 0);
        $ok = $this->amxBans->deleteServicePrefix($id);
        $_SESSION['_vf_acp_flash'] = $ok
            ? "Usunięto prefiks usługi AMXBans #{$id}."
            : '❌ Nie udało się usunąć prefiksu usługi.';
        View::redirect('/admin?tab=amxbans&sub=admins');
    }

    public function acpAddBan(): void
    {
        $user = $this->requireAcpCsrf();
        $nick = trim((string) ($_POST['player_nick'] ?? ''));
        $reason = trim((string) ($_POST['ban_reason'] ?? ''));
        $steamId = trim((string) ($_POST['player_id'] ?? ''));
        $playerIp = trim((string) ($_POST['player_ip'] ?? ''));
        $banLength = max(0, (int) ($_POST['ban_length'] ?? 0));
        $countryCode = trim((string) ($_POST['player_country_code'] ?? ''));
        $serverName = trim((string) ($_POST['server_name'] ?? 'Panel ACP (AMXBans)'));

        if ($nick === '' || $reason === '') {
            $_SESSION['_vf_acp_flash'] = '❌ Podaj nick gracza i powód bana.';
            View::redirect('/admin?tab=amxbans&sub=bans');
        }

        $ok = $this->amxBans->addBan([
            'player_nick'         => $nick,
            'player_id'           => $steamId !== '' ? $steamId : 'VALVE_ID_LAN',
            'player_ip'           => $playerIp !== '' ? $playerIp : '0.0.0.0',
            'player_country_code' => $countryCode,
            'admin_member_id'     => (int) ($user['id'] ?? 0),
            'admin_ip'            => (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
            'admin_id'            => 'FORUM_ACP_' . (int) ($user['id'] ?? 0),
            'admin_nick'          => (string) ($user['username'] ?? 'ACP Admin'),
            'ban_type'            => $playerIp !== '' ? 'SI' : 'S',
            'ban_reason'          => $reason,
            'ban_length'          => $banLength,
            'server_name'         => $serverName !== '' ? $serverName : 'Panel ACP (AMXBans)',
        ]);

        $_SESSION['_vf_acp_flash'] = $ok
            ? "Dodano bana dla gracza „{$nick}”."
            : ('❌ ' . ($this->amxBans->lastError() ?? 'Nie udało się dodać bana.'));
        View::redirect('/admin?tab=amxbans&sub=bans');
    }

    public function acpUnban(): void
    {
        $this->requireAcpCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->unban($bid);
        $_SESSION['_vf_acp_flash'] = $ok ? "Odbanowano wpis #{$bid} (UB)." : '❌ Błąd odbanowania.';
        View::redirect('/admin?tab=amxbans&sub=bans');
    }

    public function acpReban(): void
    {
        $this->requireAcpCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->reban($bid);
        $_SESSION['_vf_acp_flash'] = $ok ? "Przywrócono bana #{$bid}." : '❌ Błąd przywracania bana.';
        View::redirect('/admin?tab=amxbans&sub=bans');
    }

    public function acpDeleteBan(): void
    {
        $this->requireAcpCsrf();
        $bid = (int) ($_POST['bid'] ?? 0);
        $ok = $this->amxBans->deleteBan($bid);
        $_SESSION['_vf_acp_flash'] = $ok ? "Usunięto bana #{$bid}." : '❌ Błąd usuwania bana.';
        View::redirect('/admin?tab=amxbans&sub=bans');
    }

    /** @return array<string, mixed> */
    private function requirePublicManageCsrf(): array
    {
        $user = $this->auth->currentMember();
        if (!$user || !$this->permissions->canManageAmxBans($user)) {
            $this->view->renderError(403, 'Brak uprawnień AMXBans', 'Twoja grupa nie ma uprawnień do zarządzania banami CS 1.6.', [
                'errorArea'   => 'AMXBans CS 1.6',
                'currentUser' => $user,
            ]);
            exit;
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            $this->setPublicFlash('Sesja formularza wygasła (błędny token CSRF). Spróbuj ponownie.', 'error');
            View::redirect('/bans');
        }
        return $user;
    }

    /** @return array<string, mixed> */
    private function requireAcpCsrf(): array
    {
        $user = $this->auth->currentMember();
        if (!$user || !$this->permissions->canAccessAcpModule($user, 'amxbans')) {
            $this->view->renderError(403, 'Brak dostępu do modułu AMXBans w ACP', 'Wymagane uprawnienie do modułu ACP: AMXBans CS 1.6.', [
                'errorArea'   => 'Panel Administracyjny (ACP)',
                'currentUser' => $user,
            ]);
            exit;
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            $_SESSION['_vf_acp_flash'] = '❌ Nieprawidłowy token bezpieczeństwa CSRF.';
            View::redirect('/admin?tab=amxbans');
        }
        return $user;
    }

    private function setPublicFlash(string $msg, string $type = 'info'): void
    {
        $_SESSION['_vf_amx_flash'] = $msg;
        $_SESSION['_vf_amx_flash_type'] = $type;
    }
}
