<?php

declare(strict_types=1);

namespace VeloForum\Repository;

use PDO;
use VeloForum\Core\View;
use VeloForum\Service\GameQService;

final class ServerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listAll(bool $onlyActive = false): array
    {
        $sql = 'SELECT s.*,
                       m.username AS owner_username,
                       m.slug AS owner_slug,
                       m.avatar_url AS owner_avatar,
                       g.color_hex AS owner_group_color,
                       g.name AS owner_group_name,
                       g.prefix_html AS owner_group_prefix,
                       g.suffix_html AS owner_group_suffix
                FROM vf_game_servers s
                LEFT JOIN vf_members m ON m.id = s.owner_user_id
                LEFT JOIN vf_groups g ON g.id = m.primary_group_id';
        if ($onlyActive) {
            $sql .= ' WHERE s.is_active = 1';
        }
        $sql .= ' ORDER BY s.position ASC, s.id ASC';

        $rows = $this->pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $ownersById = $this->loadOwnersMapForRows($rows);
        return array_map(fn (array $row): array => $this->hydrate($row, $ownersById), $rows);
    }

    /**
     * Zwraca aktywne serwery, których właścicielem jest wskazany użytkownik.
     *
     * @return list<array<string, mixed>>
     */
    public function listByOwner(int $memberId): array
    {
        if ($memberId <= 0) {
            return [];
        }
        $all = $this->listAll(true);
        $owned = [];
        foreach ($all as $srv) {
            $ids = is_array($srv['owner_user_ids'] ?? null) ? $srv['owner_user_ids'] : [];
            if (in_array($memberId, $ids, true)) {
                $owned[] = $srv;
            }
        }
        return $owned;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT s.*,
                    m.username AS owner_username,
                    m.slug AS owner_slug,
                    m.avatar_url AS owner_avatar,
                    g.color_hex AS owner_group_color,
                    g.name AS owner_group_name,
                    g.prefix_html AS owner_group_prefix,
                    g.suffix_html AS owner_group_suffix
             FROM vf_game_servers s
             LEFT JOIN vf_members m ON m.id = s.owner_user_id
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE s.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return null;
        }
        $ownersById = $this->loadOwnersMapForRows([$row]);
        return $this->hydrate($row, $ownersById);
    }

    /**
     * Zapisuje nowy serwer lub aktualizuje istniejący (gdy $id > 0).
     *
     * @param array<string, mixed> $data
     */
    public function save(array $data, int $id = 0): int
    {
        $name = mb_substr(trim((string) ($data['name'] ?? '')), 0, 120);
        $gameType = GameQService::normalizeGameType((string) ($data['game_type'] ?? 'cs2'));
        $protoMeta = GameQService::PROTOCOLS[$gameType] ?? GameQService::PROTOCOLS['cs2'];

        $host = GameQService::sanitizeHost((string) ($data['host'] ?? ''));
        $port = (int) ($data['port'] ?? $protoMeta['default_port']);
        $queryPort = (int) ($data['query_port'] ?? 0);
        if ($queryPort <= 0) {
            $queryPort = $port;
        }

        $connectUrl = GameQService::isSafeConnectUrl($data['connect_url'] ?? null);
        $shopUrl = GameQService::isSafeExternalUrl($data['shop_url'] ?? null);
        $bansUrl = GameQService::isSafeExternalUrl($data['bans_url'] ?? null);
        $gtUrl = GameQService::isSafeExternalUrl($data['gametracker_url'] ?? null);
        $badgeLabel = mb_substr(trim((string) ($data['badge_label'] ?? '')), 0, 32);
        $rawOwnerIds = [];
        if (isset($data['owner_user_ids']) && is_array($data['owner_user_ids'])) {
            foreach ($data['owner_user_ids'] as $cand) {
                $cid = (int) $cand;
                if ($cid > 0 && !in_array($cid, $rawOwnerIds, true)) {
                    $rawOwnerIds[] = $cid;
                    if (count($rawOwnerIds) >= 8) {
                        break;
                    }
                }
            }
        } elseif (!empty($data['owner_user_id'])) {
            $cid = (int) $data['owner_user_id'];
            if ($cid > 0) {
                $rawOwnerIds[] = $cid;
            }
        }

        $validatedOwnerIds = [];
        if ($rawOwnerIds !== []) {
            $placeholders = implode(',', array_fill(0, count($rawOwnerIds), '?'));
            $ownerCheck = $this->pdo->prepare("SELECT id FROM vf_members WHERE id IN ({$placeholders})");
            $ownerCheck->execute($rawOwnerIds);
            $existingIds = array_map('intval', $ownerCheck->fetchAll(PDO::FETCH_COLUMN));
            $existingLookup = array_flip($existingIds);
            foreach ($rawOwnerIds as $cid) {
                if (isset($existingLookup[$cid])) {
                    $validatedOwnerIds[] = $cid;
                }
            }
        }
        $ownerUserId = $validatedOwnerIds[0] ?? null;
        $ownerUserIdsJson = $validatedOwnerIds !== []
            ? (json_encode($validatedOwnerIds) ?: null)
            : null;

        $colorHex = trim((string) ($data['color_hex'] ?? ''));
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $colorHex)) {
            $colorHex = $protoMeta['color'];
        }
        $position = max(0, min(999, (int) ($data['position'] ?? 0)));
        $isActive = !empty($data['is_active']) ? 1 : 0;
        $amxConnected = !empty($data['amxbans_connected']) ? 1 : 0;
        $maxPlayers = max(0, min(2048, (int) ($data['max_players'] ?? 32)));
        $mapName = mb_substr(trim((string) ($data['map_name'] ?? '')), 0, 64);

        if ($id > 0) {
            $stmt = $this->pdo->prepare(
                'UPDATE vf_game_servers
                 SET name = :name,
                     game_type = :game_type,
                     host = :host,
                     port = :port,
                     query_port = :query_port,
                     connect_url = :connect_url,
                     shop_url = :shop_url,
                     bans_url = :bans_url,
                     gametracker_url = :gametracker_url,
                     badge_label = :badge_label,
                     owner_user_id = :owner_user_id,
                     owner_user_ids_json = :owner_user_ids_json,
                     color_hex = :color_hex,
                     position = :position,
                     is_active = :is_active,
                     amxbans_connected = :amxbans_connected,
                     max_players = IF(:max_players > 0, :max_players2, max_players),
                     map_name = IF(:map_name <> \'\', :map_name2, map_name)
                 WHERE id = :id'
            );
            $stmt->execute([
                'id'                  => $id,
                'name'                => $name,
                'game_type'           => $gameType,
                'host'                => $host,
                'port'                => $port,
                'query_port'          => $queryPort,
                'connect_url'         => $connectUrl,
                'shop_url'            => $shopUrl,
                'bans_url'            => $bansUrl,
                'gametracker_url'     => $gtUrl,
                'badge_label'         => $badgeLabel !== '' ? $badgeLabel : null,
                'owner_user_id'       => $ownerUserId,
                'owner_user_ids_json' => $ownerUserIdsJson,
                'color_hex'           => $colorHex,
                'position'            => $position,
                'is_active'           => $isActive,
                'amxbans_connected'   => $amxConnected,
                'max_players'         => $maxPlayers,
                'max_players2'        => $maxPlayers,
                'map_name'            => $mapName,
                'map_name2'           => $mapName,
            ]);
            return $id;
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO vf_game_servers
                (name, game_type, host, port, query_port, connect_url, shop_url, bans_url, gametracker_url,
                 badge_label, owner_user_id, owner_user_ids_json, color_hex, position, is_active, amxbans_connected, is_online, current_players, max_players,
                 map_name, motd, ping_ms, players_json, last_queried_at, created_at)
             VALUES
                (:name, :game_type, :host, :port, :query_port, :connect_url, :shop_url, :bans_url, :gametracker_url,
                 :badge_label, :owner_user_id, :owner_user_ids_json, :color_hex, :position, :is_active, :amxbans_connected, 0, 0, :max_players,
                 :map_name, \'\', 0, \'[]\', 0, :created_at)'
        );
        $stmt->execute([
            'name'                => $name,
            'game_type'           => $gameType,
            'host'                => $host,
            'port'                => $port,
            'query_port'          => $queryPort,
            'connect_url'         => $connectUrl,
            'shop_url'            => $shopUrl,
            'bans_url'            => $bansUrl,
            'gametracker_url'     => $gtUrl,
            'badge_label'         => $badgeLabel !== '' ? $badgeLabel : null,
            'owner_user_id'       => $ownerUserId,
            'owner_user_ids_json' => $ownerUserIdsJson,
            'color_hex'           => $colorHex,
            'position'            => $position,
            'is_active'           => $isActive,
            'amxbans_connected'   => $amxConnected,
            'max_players'         => $maxPlayers,
            'map_name'            => $mapName !== '' ? $mapName : '—',
            'created_at'          => time(),
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id): void
    {
        $stmt = $this->pdo->prepare('DELETE FROM vf_game_servers WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public function toggleActive(int $id): bool
    {
        $row = $this->findById($id);
        if (!$row) {
            return false;
        }
        $next = !empty($row['is_active']) ? 0 : 1;
        $stmt = $this->pdo->prepare('UPDATE vf_game_servers SET is_active = :active WHERE id = :id');
        $stmt->execute(['active' => $next, 'id' => $id]);
        return $next === 1;
    }

    public function toggleAmxBansConnected(int $id): bool
    {
        $row = $this->findById($id);
        if (!$row) {
            return false;
        }
        $next = !empty($row['amxbans_connected']) ? 0 : 1;
        $stmt = $this->pdo->prepare('UPDATE vf_game_servers SET amxbans_connected = :conn WHERE id = :id');
        $stmt->execute(['conn' => $next, 'id' => $id]);
        return $next === 1;
    }

    /**
     * Aktualizuje zapisany w bazie cache stanu serwera z odpytania GameQ.
     *
     * @param array{is_online:bool,current_players:int,max_players:int,map_name:string,motd:string,ping_ms:int,players:list<array{name:string,score:int,duration:int}>} $status
     */
    public function updateQueryCache(int $id, array $status): void
    {
        $playersJson = json_encode($status['players'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
        $stmt = $this->pdo->prepare(
            'UPDATE vf_game_servers
             SET is_online = :is_online,
                 current_players = :current_players,
                 max_players = IF(:max_players > 0, :max_players2, max_players),
                 map_name = :map_name,
                 motd = :motd,
                 ping_ms = :ping_ms,
                 players_json = :players_json,
                 last_queried_at = :queried_at
             WHERE id = :id'
        );
        $stmt->execute([
            'id'              => $id,
            'is_online'       => $status['is_online'] ? 1 : 0,
            'current_players' => max(0, (int) $status['current_players']),
            'max_players'     => max(0, (int) $status['max_players']),
            'max_players2'    => max(0, (int) $status['max_players']),
            'map_name'        => mb_substr((string) ($status['map_name'] ?: '—'), 0, 64),
            'motd'            => mb_substr((string) ($status['motd'] ?? ''), 0, 120),
            'ping_ms'         => max(0, (int) $status['ping_ms']),
            'players_json'    => $playersJson,
            'queried_at'      => time(),
        ]);
    }

    /**
     * @param list<array<string, mixed>> $servers
     * @return array{online_servers:int, total_servers:int, total_players:int, total_slots:int, fill_percent:int}
     */
    public static function summarize(array $servers): array
    {
        $onlineServers = 0;
        $totalPlayers = 0;
        $totalSlots = 0;
        foreach ($servers as $s) {
            if (!empty($s['is_online'])) {
                $onlineServers++;
                $totalPlayers += (int) ($s['current_players'] ?? 0);
            }
            $totalSlots += (int) ($s['max_players'] ?? 0);
        }
        $fillPercent = $totalSlots > 0 ? min(100, (int) round(($totalPlayers / $totalSlots) * 100)) : 0;

        return [
            'online_servers' => $onlineServers,
            'total_servers'  => count($servers),
            'total_players'  => $totalPlayers,
            'total_slots'    => $totalSlots,
            'fill_percent'   => $fillPercent,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return list<int>
     */
    private function extractRowOwnerIds(array $row): array
    {
        $ids = [];
        $rawJson = trim((string) ($row['owner_user_ids_json'] ?? ''));
        if ($rawJson !== '') {
            $decoded = json_decode($rawJson, true);
            if (is_array($decoded)) {
                foreach ($decoded as $val) {
                    $cid = (int) $val;
                    if ($cid > 0 && !in_array($cid, $ids, true)) {
                        $ids[] = $cid;
                        if (count($ids) >= 8) {
                            break;
                        }
                    }
                }
            }
        }
        $legacyId = (int) ($row['owner_user_id'] ?? 0);
        if ($legacyId > 0 && !in_array($legacyId, $ids, true)) {
            array_unshift($ids, $legacyId);
            $ids = array_slice($ids, 0, 8);
        }
        return $ids;
    }

    /**
     * Jednym zapytaniem SQL dociąga dane wszystkich właścicieli przypisanych do listy serwerów (brak N+1).
     *
     * @param list<array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function loadOwnersMapForRows(array $rows): array
    {
        $allIds = [];
        foreach ($rows as $r) {
            foreach ($this->extractRowOwnerIds($r) as $oid) {
                $allIds[$oid] = $oid;
            }
        }
        if ($allIds === []) {
            return [];
        }
        $idList = array_values($allIds);
        $placeholders = implode(',', array_fill(0, count($idList), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT m.id, m.username, m.slug, m.avatar_url,
                    g.color_hex AS group_color, g.name AS group_name,
                    g.prefix_html AS group_prefix, g.suffix_html AS group_suffix
             FROM vf_members m
             LEFT JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id IN ({$placeholders})"
        );
        $stmt->execute($idList);
        $map = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $m) {
            $mid = (int) $m['id'];
            $uname = (string) $m['username'];
            $gColor = $m['group_color'] !== null ? (string) $m['group_color'] : '#2563eb';
            $gName = $m['group_name'] !== null ? (string) $m['group_name'] : 'Użytkownik';
            $gPrefix = $m['group_prefix'] !== null ? (string) $m['group_prefix'] : null;
            $gSuffix = $m['group_suffix'] !== null ? (string) $m['group_suffix'] : null;
            $map[$mid] = [
                'id'             => $mid,
                'username'       => $uname,
                'slug'           => (string) ($m['slug'] ?: strtolower($uname)),
                'avatar_url'     => $m['avatar_url'] !== null ? (string) $m['avatar_url'] : null,
                'group_color'    => $gColor,
                'group_name'     => $gName,
                'group_prefix'   => $gPrefix,
                'group_suffix'   => $gSuffix,
                'formatted_html' => View::formatUsername($uname, $gColor, $gPrefix, $gSuffix, $gName),
            ];
        }
        return $map;
    }

    /**
     * @param array<string, mixed> $row
     * @param array<int, array<string, mixed>> $ownersById
     * @return array<string, mixed>
     */
    private function hydrate(array $row, array $ownersById = []): array
    {
        $gameType = GameQService::normalizeGameType((string) ($row['game_type'] ?? 'cs2'));
        $proto = GameQService::PROTOCOLS[$gameType] ?? GameQService::PROTOCOLS['cs2'];

        $players = [];
        $decoded = json_decode((string) ($row['players_json'] ?? '[]'), true);
        if (is_array($decoded)) {
            foreach ($decoded as $p) {
                if (!is_array($p)) {
                    continue;
                }
                $players[] = [
                    'name'     => (string) ($p['name'] ?? ''),
                    'score'    => (int) ($p['score'] ?? 0),
                    'duration' => (int) ($p['duration'] ?? 0),
                ];
            }
        }

        $host = (string) ($row['host'] ?? '');
        $port = (int) ($row['port'] ?? $proto['default_port']);
        $connectUrl = GameQService::isSafeConnectUrl($row['connect_url'] ?? null)
            ?? GameQService::buildDefaultConnectUrl($gameType, $host, $port);

        $cur = (int) ($row['current_players'] ?? 0);
        $max = max(0, (int) ($row['max_players'] ?? 0));
        $fill = $max > 0 ? min(100, (int) round(($cur / $max) * 100)) : 0;

        $ownerIds = $this->extractRowOwnerIds($row);
        $owners = [];
        foreach ($ownerIds as $oid) {
            if (isset($ownersById[$oid])) {
                $owners[] = $ownersById[$oid];
            }
        }
        if ($owners === [] && !empty($row['owner_user_id']) && !empty($row['owner_username'])) {
            $fbName = (string) $row['owner_username'];
            $fbColor = $row['owner_group_color'] !== null ? (string) $row['owner_group_color'] : '#2563eb';
            $fbGroup = $row['owner_group_name'] !== null ? (string) $row['owner_group_name'] : 'Użytkownik';
            $fbPrefix = $row['owner_group_prefix'] !== null ? (string) $row['owner_group_prefix'] : null;
            $fbSuffix = $row['owner_group_suffix'] !== null ? (string) $row['owner_group_suffix'] : null;
            $owners[] = [
                'id'             => (int) $row['owner_user_id'],
                'username'       => $fbName,
                'slug'           => (string) ($row['owner_slug'] ?? 'profil'),
                'avatar_url'     => $row['owner_avatar'] !== null ? (string) $row['owner_avatar'] : null,
                'group_color'    => $fbColor,
                'group_name'     => $fbGroup,
                'group_prefix'   => $fbPrefix,
                'group_suffix'   => $fbSuffix,
                'formatted_html' => View::formatUsername($fbName, $fbColor, $fbPrefix, $fbSuffix, $fbGroup),
            ];
        }
        $primaryOwner = $owners[0] ?? null;

        return [
            'id'                => (int) $row['id'],
            'name'              => (string) $row['name'],
            'game_type'         => $gameType,
            'game_label'        => $proto['label'],
            'game_short'        => $proto['short'],
            'host'              => $host,
            'port'              => $port,
            'query_port'        => (int) ($row['query_port'] ?: $port),
            'address'           => $host . ':' . $port,
            'connect_url'       => $connectUrl,
            'custom_connect'    => (string) ($row['connect_url'] ?? ''),
            'shop_url'          => GameQService::isSafeExternalUrl($row['shop_url'] ?? null),
            'bans_url'          => GameQService::isSafeExternalUrl($row['bans_url'] ?? null),
            'gametracker_url'   => GameQService::isSafeExternalUrl($row['gametracker_url'] ?? null),
            'badge_label'       => trim((string) ($row['badge_label'] ?? '')),
            'owner_user_id'     => $primaryOwner ? (int) $primaryOwner['id'] : null,
            'owner_user_ids'    => array_values(array_map(static fn (array $o): int => (int) $o['id'], $owners)),
            'owners'            => $owners,
            'owner_username'    => $primaryOwner ? (string) $primaryOwner['username'] : null,
            'owner_slug'        => $primaryOwner ? (string) $primaryOwner['slug'] : null,
            'owner_avatar'      => $primaryOwner ? $primaryOwner['avatar_url'] : null,
            'owner_group_color' => $primaryOwner ? (string) $primaryOwner['group_color'] : null,
            'owner_group_name'  => $primaryOwner ? (string) $primaryOwner['group_name'] : null,
            'owner_group_prefix'=> $primaryOwner ? $primaryOwner['group_prefix'] : null,
            'owner_group_suffix'=> $primaryOwner ? $primaryOwner['group_suffix'] : null,
            'color_hex'         => (string) ($row['color_hex'] ?: $proto['color']),
            'position'          => (int) ($row['position'] ?? 0),
            'is_active'         => (int) ($row['is_active'] ?? 1) === 1,
            'amxbans_connected' => (int) ($row['amxbans_connected'] ?? 0) === 1,
            'is_online'         => (int) ($row['is_online'] ?? 0) === 1,
            'current_players'   => $cur,
            'max_players'       => $max,
            'fill_percent'      => $fill,
            'map_name'          => (string) ($row['map_name'] ?: '—'),
            'motd'              => (string) ($row['motd'] ?? ''),
            'ping_ms'           => (int) ($row['ping_ms'] ?? 0),
            'players'           => $players,
            'last_queried_at'   => (int) ($row['last_queried_at'] ?? 0),
            'created_at'        => (int) ($row['created_at'] ?? 0),
        ];
    }
}
