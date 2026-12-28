<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ServerRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\GameQService;
use VeloForum\Service\PermissionService;

final class ServerController
{
    public function __construct(
        private readonly ServerRepository $servers,
        private readonly GameQService $gameQ,
        private readonly AdminRepository $admin,
        private readonly AuthService $auth,
        private readonly ?PermissionService $permissions = null
    ) {
    }

    /**
     * GET /api/servers/live
     * Zwraca aktualny stan serwerów (z bazy lub odświeżony przez GameQ, gdy cache wygasł).
     * Zapytania sieciowe nie blokują renderowania strony głównej — wykonywane są asynchronicznie!
     */
    public function live(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');

        $settings = $this->admin->settings();
        $enabled = ($settings['servers_enabled'] ?? '1') === '1';
        if (!$enabled) {
            echo json_encode(['ok' => true, 'enabled' => false, 'servers' => [], 'summary' => ServerRepository::summarize([])]);
            return;
        }

        $ttl = max(15, min(600, (int) ($settings['servers_refresh_seconds'] ?? 60)));
        $user = $this->auth->currentMember();
        $canManageServers = !empty($user) && (
            $this->permissions !== null
                ? $this->permissions->canAccessAcpModule($user, 'servers')
                : (int) ($user['is_admin'] ?? 0) === 1
        );
        $force = $canManageServers && (($_GET['force'] ?? '') === '1');

        // Proste ograniczenie częstotliwości odświeżania w sesji (ochrona przed zasypywaniem serwerów gier)
        $now = time();
        $lastSessionPoll = (int) ($_SESSION['_vf_gameq_last_poll'] ?? 0);
        $canPollNetwork = $force || ($now - $lastSessionPoll >= 12);

        $list = $this->servers->listAll(true);
        $polledAny = false;
        $maxPollsPerReq = $force ? 8 : 3;
        $polledCount = 0;

        foreach ($list as $idx => $srv) {
            $stale = ($now - (int) ($srv['last_queried_at'] ?? 0)) >= $ttl;
            if (($force || $stale) && $canPollNetwork && $polledCount < $maxPollsPerReq) {
                $status = $this->gameQ->queryServer($srv);
                $this->servers->updateQueryCache((int) $srv['id'], $status);
                $polledAny = true;
                $polledCount++;
            }
        }

        if ($polledAny) {
            $_SESSION['_vf_gameq_last_poll'] = $now;
            $list = $this->servers->listAll(true);
        }

        $summary = ServerRepository::summarize($list);
        echo json_encode([
            'ok'       => true,
            'enabled'  => true,
            'refreshed' => $polledAny,
            'servers'  => $list,
            'summary'  => $summary,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * POST /admin/servers/save — dodaje nowy serwer lub aktualizuje istniejący.
     */
    public function save(): void
    {
        $this->requireAdminPost();

        $id = max(0, (int) ($_POST['server_id'] ?? 0));
        $name = trim((string) ($_POST['name'] ?? ''));
        $gameType = GameQService::normalizeGameType((string) ($_POST['game_type'] ?? 'cs2'));
        $protoMeta = GameQService::protocols()[$gameType] ?? ['default_port' => 27015];
        $rawPort = (int) ($_POST['port'] ?? 0);
        $parsedAddr = GameQService::parseAddressInput((string) ($_POST['host'] ?? ''), $rawPort > 0 ? $rawPort : (int) $protoMeta['default_port']);
        $host = $parsedAddr['host'];
        $port = $parsedAddr['port'];
        $queryPort = (int) ($_POST['query_port'] ?? 0);
        if ($queryPort <= 0) {
            $queryPort = $port;
        }

        if (!GameQService::isValidHostSyntax($host)) {
            $this->redirectAdmin('Nieprawidłowy adres IP lub domena serwera.');
        }
        if (!GameQService::isValidPort($port) || !GameQService::isValidPort($queryPort)) {
            $this->redirectAdmin('Port gry oraz port zapytań GameQ muszą mieścić się w zakresie 1024–65535.');
        }

        // Ochrona przed zapytaniami do sieci lokalnej / wewnętrznej już przy zapisie w ACP (dla IP oraz nazw domenowych)
        $hostLower = strtolower($host);
        if (
            $hostLower === 'localhost'
            || str_ends_with($hostLower, '.local')
            || str_ends_with($hostLower, '.internal')
            || str_ends_with($hostLower, '.localhost')
            || (filter_var($host, FILTER_VALIDATE_IP) !== false && $this->gameQ->resolveSafePublicIp($host) === null)
        ) {
            $this->redirectAdmin('Adres serwera musi wskazywać na publiczny serwer (adresy lokalne i wewnętrzne są zablokowane ze względów bezpieczeństwa).');
        }
        if (filter_var($host, FILTER_VALIDATE_IP) === false && $this->gameQ->hostResolvesToPrivateIp($host)) {
            $this->redirectAdmin('Podana domena wskazuje na adres wewnętrzny lub lokalny — zapis został zablokowany ze względów bezpieczeństwa.');
        }

        $ownerUserIds = [];
        $rawOwnersInput = $_POST['owner_user_ids'] ?? null;
        if (is_array($rawOwnersInput)) {
            foreach ($rawOwnersInput as $rawOid) {
                $oid = max(0, (int) $rawOid);
                if ($oid > 0 && !in_array($oid, $ownerUserIds, true)) {
                    $ownerUserIds[] = $oid;
                    if (count($ownerUserIds) >= 8) {
                        break;
                    }
                }
            }
        } elseif (!empty($_POST['owner_user_id'])) {
            $legacyOid = max(0, (int) $_POST['owner_user_id']);
            if ($legacyOid > 0) {
                $ownerUserIds[] = $legacyOid;
            }
        }

        $autoNamed = false;
        if ($name === '') {
            $name = "{$host}:{$port}";
            $autoNamed = true;
        }

        $savedId = $this->servers->save([
            'name'            => $name,
            'game_type'       => $gameType,
            'host'            => $host,
            'port'            => $port,
            'query_port'      => $queryPort,
            'connect_url'     => $_POST['connect_url'] ?? '',
            'shop_url'        => $_POST['shop_url'] ?? '',
            'bans_url'        => $_POST['bans_url'] ?? '',
            'gametracker_url' => $_POST['gametracker_url'] ?? '',
            'badge_label'     => $_POST['badge_label'] ?? '',
            'owner_user_id'   => $ownerUserIds[0] ?? null,
            'owner_user_ids'  => $ownerUserIds,
            'color_hex'       => $_POST['color_hex'] ?? '',
            'position'        => (int) ($_POST['position'] ?? 0),
            'max_players'       => (int) ($_POST['max_players'] ?? 32),
            'map_name'          => $_POST['map_name'] ?? '',
            'is_active'         => isset($_POST['is_active']) ? 1 : 0,
            'amxbans_connected' => isset($_POST['amxbans_connected']) ? 1 : 0,
        ], $id);

        if (!empty($_POST['query_now'])) {
            $srv = $this->servers->findById($savedId);
            if ($srv) {
                $status = $this->gameQ->queryServer($srv);
                $this->servers->updateQueryCache($savedId, $status);
                if ($autoNamed && !empty($status['motd']) && mb_strlen((string) $status['motd']) >= 3) {
                    $name = mb_substr((string) $status['motd'], 0, 120);
                    $this->servers->save(array_merge($srv, ['name' => $name]), $savedId);
                }
            }
        }

        $msg = $id > 0
            ? "Zaktualizowano serwer „{$name}”."
            : "Dodano nowy serwer „{$name}” do listy GameQ.";
        $this->redirectAdmin($msg);
    }

    /**
     * POST /admin/servers/delete
     */
    public function delete(): void
    {
        $this->requireAdminPost();
        $id = max(0, (int) ($_POST['server_id'] ?? 0));
        if ($id > 0) {
            $this->servers->delete($id);
            $this->redirectAdmin('Usunięto serwer z listy GameQ.');
        }
        $this->redirectAdmin('Nie znaleziono wskazanego serwera.');
    }

    /**
     * POST /admin/servers/toggle
     */
    public function toggle(): void
    {
        $this->requireAdminPost();
        $id = max(0, (int) ($_POST['server_id'] ?? 0));
        if ($id > 0) {
            $active = $this->servers->toggleActive($id);
            $this->redirectAdmin($active ? 'Serwer został włączony na stronie głównej.' : 'Serwer został ukryty na stronie głównej.');
        }
        $this->redirectAdmin('Nie znaleziono wskazanego serwera.');
    }

    /**
     * POST /admin/servers/toggle-amxbans — przełącza podłączenie serwera do AMXBans CS 1.6.
     */
    public function toggleAmxBans(): void
    {
        $user = $this->auth->currentMember();
        $canManage = !empty($user) && (
            $this->permissions !== null
                ? ($this->permissions->canAccessAcpModule($user, 'servers') || $this->permissions->canAccessAcpModule($user, 'amxbans'))
                : (int) ($user['is_admin'] ?? 0) === 1
        );
        if (!$canManage) {
            http_response_code(403);
            exit('Brak uprawnień do zmiany powiązania serwera z AMXBans.');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Błąd weryfikacji tokenu bezpieczeństwa CSRF.');
        }

        $id = max(0, (int) ($_POST['server_id'] ?? 0));
        $redirectTarget = ((string) ($_POST['redirect_tab'] ?? 'servers')) === 'amxbans'
            ? '/admin?tab=amxbans&sub=servers'
            : '/admin?tab=servers';

        if ($id > 0) {
            $connected = $this->servers->toggleAmxBansConnected($id);
            $_SESSION['_vf_acp_flash'] = $connected
                ? 'Serwer został podłączony do systemu AMXBans CS 1.6.'
                : 'Serwer został odłączony od systemu AMXBans (nie będzie wyświetlany z przyciskiem Banlisty).';
        } else {
            $_SESSION['_vf_acp_flash'] = 'Nie znaleziono wskazanego serwera.';
        }
        View::redirect($redirectTarget);
    }

    /**
     * POST /admin/servers/refresh — ręczny test / odpytanie GameQ jednego lub wszystkich serwerów.
     */
    public function refresh(): void
    {
        $this->requireAdminPost();
        $id = max(0, (int) ($_POST['server_id'] ?? 0));

        if ($id > 0) {
            $srv = $this->servers->findById($id);
            if (!$srv) {
                $this->redirectAdmin('Nie znaleziono serwera do odpytania.');
            }
            $status = $this->gameQ->queryServer($srv);
            $this->servers->updateQueryCache($id, $status);
            $stateText = $status['is_online']
                ? "ONLINE ({$status['current_players']}/{$status['max_players']} · mapa: {$status['map_name']} · {$status['ping_ms']} ms)"
                : 'OFFLINE (brak odpowiedzi GameQ lub adres niedostępny)';
            $this->redirectAdmin("Test GameQ dla „{$srv['name']}”: {$stateText}.");
        }

        $all = $this->servers->listAll(false);
        $onlineCount = 0;
        foreach (array_slice($all, 0, 12) as $srv) {
            $status = $this->gameQ->queryServer($srv);
            $this->servers->updateQueryCache((int) $srv['id'], $status);
            if ($status['is_online']) {
                $onlineCount++;
            }
        }
        $this->redirectAdmin("Odświeżono status GameQ dla " . count($all) . " serwerów (online: {$onlineCount}).");
    }

    /**
     * POST /admin/servers/settings — konfiguracja modułu listy serwerów.
     */
    public function saveSettings(): void
    {
        $this->requireAdminPost();

        $title = mb_substr(trim((string) ($_POST['servers_title'] ?? 'Lista serwerów społeczności')), 0, 90);
        if ($title === '') {
            $title = 'Lista serwerów społeczności';
        }
        $position = (string) ($_POST['servers_position'] ?? 'top');
        if (!in_array($position, ['top', 'below_chat', 'bottom'], true)) {
            $position = 'top';
        }
        $ttl = max(15, min(600, (int) ($_POST['servers_refresh_seconds'] ?? 60)));

        $this->admin->saveSettings([
            'servers_enabled'            => isset($_POST['servers_enabled']) ? '1' : '0',
            'servers_title'              => $title,
            'servers_position'           => $position,
            'servers_refresh_seconds'    => (string) $ttl,
            'servers_show_players_modal' => isset($_POST['servers_show_players_modal']) ? '1' : '0',
        ]);

        $this->redirectAdmin('Zapisano ustawienia modułu listy serwerów (GameQ).');
    }

    private function requireAdminPost(): void
    {
        $user = $this->auth->currentMember();
        $canManage = !empty($user) && (
            $this->permissions !== null
                ? $this->permissions->canAccessAcpModule($user, 'servers')
                : (int) ($user['is_admin'] ?? 0) === 1
        );
        if (!$canManage) {
            http_response_code(403);
            exit('Brak uprawnień do zarządzania modułem serwerów w ACP.');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(419);
            exit('Błąd weryfikacji tokenu bezpieczeństwa CSRF.');
        }
    }

    private function redirectAdmin(string $flash): never
    {
        $_SESSION['_vf_acp_flash'] = $flash;
        View::redirect('/admin?tab=servers');
    }
}
