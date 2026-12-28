<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Natywny silnik zapytań serwerów gier kompatybilny z protokołami GameQ
 * (Source A2S_INFO / A2S_PLAYER, Minecraft Java SLP, Minecraft Bedrock RakNet,
 * FiveM/RedM JSON, SA-MP / Open.MP, TeamSpeak 3 oraz ogólny ping TCP).
 *
 * Jeżeli w projekcie zainstalowano pakiet Composer `austinb/gameq`,
 * serwis automatycznie wykrywa jego obecność i może z niego korzystać,
 * a w przeciwnym razie używa wbudowanych, szybkich implementacji PHP 8.3.
 */
final class GameQService
{
    public const PROTOCOLS = [
        'cs2'          => ['label' => 'Counter-Strike 2',     'short' => 'CS2',      'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#ea580c'],
        'cs16'         => ['label' => 'Counter-Strike 1.6',   'short' => 'CS 1.6',   'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#d97706'],
        'csgo'         => ['label' => 'CS:GO / Legacy',       'short' => 'CS:GO',    'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#f59e0b'],
        'minecraft'    => ['label' => 'Minecraft (Java)',     'short' => 'MC Java',  'default_port' => 25565, 'query_offset' => 0,     'connect_scheme' => 'copy',      'color' => '#16a34a'],
        'minecraft_be' => ['label' => 'Minecraft (Bedrock)',  'short' => 'MC PE/BE', 'default_port' => 19132, 'query_offset' => 0,     'connect_scheme' => 'minecraft', 'color' => '#059669'],
        'fivem'        => ['label' => 'FiveM / GTA V RP',     'short' => 'FiveM',    'default_port' => 30120, 'query_offset' => 0,     'connect_scheme' => 'fivem',     'color' => '#e11d48'],
        'rust'         => ['label' => 'Rust',                 'short' => 'Rust',     'default_port' => 28015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#dc2626'],
        'gmod'         => ['label' => "Garry's Mod",          'short' => 'GMod',     'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#2563eb'],
        'tf2'          => ['label' => 'Team Fortress 2',      'short' => 'TF2',      'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'steam',     'color' => '#c2410c'],
        'dayz'         => ['label' => 'DayZ Standalone',      'short' => 'DayZ',     'default_port' => 2302,  'query_offset' => 24714, 'connect_scheme' => 'steam',     'color' => '#475569'],
        'ark'          => ['label' => 'ARK: Survival',        'short' => 'ARK',      'default_port' => 7777,  'query_offset' => 19238, 'connect_scheme' => 'steam',     'color' => '#0891b2'],
        'samp'         => ['label' => 'SA-MP / Open.MP',      'short' => 'SA-MP',    'default_port' => 7777,  'query_offset' => 0,     'connect_scheme' => 'samp',      'color' => '#7c3aed'],
        'ts3'          => ['label' => 'TeamSpeak 3',          'short' => 'TS3',      'default_port' => 9987,  'query_offset' => 10011, 'connect_scheme' => 'ts3',       'color' => '#0284c7'],
        'custom'       => ['label' => 'Inny serwer (TCP)',    'short' => 'TCP',      'default_port' => 27015, 'query_offset' => 0,     'connect_scheme' => 'copy',      'color' => '#4f46e5'],
    ];

    private const SOCKET_TIMEOUT_SEC = 1.2;
    private const MAX_RESPONSE_BYTES = 16384;
    private const MAX_PLAYERS_RETURN = 48;

    /**
     * @return array<string, array{label:string, short:string, default_port:int, query_offset:int, connect_scheme:string, color:string}>
     */
    public static function protocols(): array
    {
        return self::PROTOCOLS;
    }

    public static function normalizeGameType(string $type): string
    {
        $key = strtolower(trim($type));
        return isset(self::PROTOCOLS[$key]) ? $key : 'cs2';
    }

    /**
     * Informacja o aktywnym silniku zapytań GameQ (wyświetlana w panelu ACP).
     *
     * @return array{mode:string, label:string, composer_installed:bool, protocols_count:int}
     */
    public static function engineInfo(): array
    {
        $hasComposerGameQ = class_exists('\\GameQ\\GameQ');
        return [
            'mode'               => $hasComposerGameQ ? 'composer_gameq' : 'native_php83',
            'label'              => $hasComposerGameQ
                ? 'Composer austinb/gameq + Natywny fallback PHP 8.3'
                : 'Natywny silnik GameQ (PHP 8.3 — bez zewnętrznych zależności)',
            'composer_installed' => $hasComposerGameQ,
            'protocols_count'    => count(self::PROTOCOLS),
        ];
    }

    /**
     * Inteligentnie rozdziela wpisany adres typu "193.33.176.24:27015" na host i port.
     *
     * @return array{host:string, port:int}
     */
    public static function parseAddressInput(string $rawHost, int $fallbackPort = 0): array
    {
        $clean = trim($rawHost);
        $clean = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean, 2)[0];
        $port = $fallbackPort;

        if (preg_match('/^([a-zA-Z0-9.-]+):(\d{2,5})$/', $clean, $m)) {
            $clean = $m[1];
            $parsedPort = (int) $m[2];
            if ($parsedPort >= 1024 && $parsedPort <= 65535) {
                $port = $parsedPort;
            }
        }

        return [
            'host' => self::sanitizeHost($clean),
            'port' => $port,
        ];
    }

    public static function sanitizeHost(string $host): string
    {
        $clean = trim($host);
        $clean = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $clean) ?? $clean;
        $clean = explode('/', $clean, 2)[0];
        $clean = explode(':', $clean, 2)[0];
        $clean = trim($clean, " \t\n\r\0\x0B[]");
        if (strlen($clean) > 253) {
            $clean = substr($clean, 0, 253);
        }
        return $clean;
    }

    public static function isValidHostSyntax(string $host): bool
    {
        if ($host === '' || strlen($host) > 253) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        return (bool) preg_match('/^(?=.{1,253}$)(?:[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?\.)+[a-zA-Z]{2,63}$/', $host);
    }

    public static function isValidPort(int $port): bool
    {
        return $port >= 1024 && $port <= 65535;
    }

    public static function isSafeConnectUrl(?string $url): ?string
    {
        $u = trim((string) $url);
        if ($u === '') {
            return null;
        }
        if (strlen($u) > 300 || preg_match('/[\r\n\0\s]/', $u)) {
            return null;
        }
        if (preg_match('#^(steam|fivem|ts3server|samp|minecraft|https)://#i', $u)) {
            return $u;
        }
        return null;
    }

    public static function isSafeExternalUrl(?string $url): ?string
    {
        $u = trim((string) $url);
        if ($u === '') {
            return null;
        }
        if (strlen($u) > 300 || preg_match('/[\r\n\0]/', $u)) {
            return null;
        }
        if (str_starts_with($u, '/') && !str_starts_with($u, '//')) {
            return $u;
        }
        if (preg_match('#^https?://#i', $u) && filter_var($u, FILTER_VALIDATE_URL) !== false) {
            return $u;
        }
        return null;
    }

    public static function buildDefaultConnectUrl(string $gameType, string $host, int $port): ?string
    {
        $meta = self::PROTOCOLS[self::normalizeGameType($gameType)] ?? self::PROTOCOLS['cs2'];
        return match ($meta['connect_scheme']) {
            'steam'     => "steam://connect/{$host}:{$port}",
            'fivem'     => "fivem://connect/{$host}:{$port}",
            'ts3'       => "ts3server://{$host}?port={$port}",
            'samp'      => "samp://{$host}:{$port}",
            'minecraft' => "minecraft://?addExternalServer=VeloForum|{$host}:{$port}",
            default     => null,
        };
    }

    /**
     * Rozwiązuje nazwę hosta i rygorystycznie weryfikuje, że wszystkie adresy IP są publiczne
     * (blokuje loopback, sieci lokalne RFC1918, CGNAT, adresy metadanych chmury i zakresy zarezerwowane).
     */
    public function resolveSafePublicIp(string $host): ?string
    {
        $clean = self::sanitizeHost($host);
        if (!self::isValidHostSyntax($clean)) {
            return null;
        }
        $lower = strtolower($clean);
        if (
            $lower === 'localhost'
            || str_ends_with($lower, '.local')
            || str_ends_with($lower, '.internal')
            || str_ends_with($lower, '.localhost')
        ) {
            return null;
        }

        if (filter_var($clean, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $this->isPublicIpv4($clean) ? $clean : null;
        }
        if (filter_var($clean, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return null;
        }

        // Jeśli domena ma rekordy AAAA wskazujące na sieci prywatne/lokalne, odrzuć
        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($clean, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $rec) {
                    $ip6 = (string) ($rec['ipv6'] ?? '');
                    if ($ip6 !== '' && filter_var($ip6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return null;
                    }
                }
            }
        }

        // Dla nazw domenowych sprawdzamy wszystkie rekordy A — żaden nie może być prywatny
        $ips = @gethostbynamel($clean);
        if (!is_array($ips) || $ips === []) {
            return null;
        }

        $safeIps = [];
        foreach ($ips as $ip) {
            if (!is_string($ip) || !$this->isPublicIpv4($ip)) {
                return null;
            }
            $safeIps[] = $ip;
        }

        return $safeIps[0] ?? null;
    }

    /**
     * Zwraca true, jeśli nazwa domenowa rozwiązuje się na jakikolwiek adres prywatny/lokalny (IPv4 lub IPv6).
     */
    public function hostResolvesToPrivateIp(string $host): bool
    {
        $clean = self::sanitizeHost($host);
        if (!self::isValidHostSyntax($clean)) {
            return true;
        }
        $ips = @gethostbynamel($clean);
        if (is_array($ips)) {
            foreach ($ips as $ip) {
                if (!is_string($ip) || !$this->isPublicIpv4($ip)) {
                    return true;
                }
            }
        }
        if (function_exists('dns_get_record')) {
            $aaaa = @dns_get_record($clean, DNS_AAAA);
            if (is_array($aaaa)) {
                foreach ($aaaa as $rec) {
                    $ip6 = (string) ($rec['ipv6'] ?? '');
                    if ($ip6 !== '' && filter_var($ip6, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return true;
                    }
                }
            }
        }
        return false;
    }

    private function isPublicIpv4(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }
        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        // Blokuj dodatkowo CGNAT 100.64.0.0/10, loopback 127.0.0.0/8, link-local 169.254.0.0/16, multicast >= 224.0.0.0
        $unsigned = sprintf('%u', $long);
        $num = (int) $unsigned;
        if (($num & 0xFFC00000) === 0x64400000) { // 100.64.0.0/10
            return false;
        }
        if (($num & 0xFF000000) === 0x7F000000) { // 127.0.0.0/8
            return false;
        }
        if (($num & 0xFFFF0000) === 0xA9FE0000) { // 169.254.0.0/16
            return false;
        }
        if ($num >= 0xE0000000) { // 224.0.0.0+
            return false;
        }
        return true;
    }

    /**
     * Odpytuje serwer gry za pomocą natywnego protokołu GameQ.
     *
     * @param array<string, mixed> $serverRow
     * @return array{
     *   is_online: bool,
     *   current_players: int,
     *   max_players: int,
     *   map_name: string,
     *   motd: string,
     *   ping_ms: int,
     *   players: list<array{name:string, score:int, duration:int}>
     * }
     */
    public function queryServer(array $serverRow): array
    {
        $offline = [
            'is_online'       => false,
            'current_players' => 0,
            'max_players'     => max(0, (int) ($serverRow['max_players'] ?? 0)),
            'map_name'        => (string) ($serverRow['map_name'] ?? '—'),
            'motd'            => '',
            'ping_ms'         => 0,
            'players'         => [],
        ];

        $host = self::sanitizeHost((string) ($serverRow['host'] ?? ''));
        $port = (int) ($serverRow['port'] ?? 0);
        $queryPort = (int) ($serverRow['query_port'] ?? 0);
        if ($queryPort <= 0) {
            $queryPort = $port;
        }
        $gameType = self::normalizeGameType((string) ($serverRow['game_type'] ?? 'cs2'));

        $targetHost = $host;
        $targetPort = $queryPort;

        // Dla Minecraft Java sprawdź opcjonalny rekord DNS SRV (_minecraft._tcp.domena),
        // dzięki czemu samo wpisanie domeny np. play.serwer.pl działa od razu bez ręcznego portu
        if ($gameType === 'minecraft' && filter_var($host, FILTER_VALIDATE_IP) === false && function_exists('dns_get_record')) {
            $srvRecords = @dns_get_record('_minecraft._tcp.' . $host, DNS_SRV);
            if (is_array($srvRecords) && isset($srvRecords[0]['target'], $srvRecords[0]['port'])) {
                $srvTarget = self::sanitizeHost((string) $srvRecords[0]['target']);
                $srvPort = (int) $srvRecords[0]['port'];
                if (self::isValidHostSyntax($srvTarget) && self::isValidPort($srvPort)) {
                    $targetHost = $srvTarget;
                    $targetPort = $srvPort;
                }
            }
        }

        if (!self::isValidPort($port) || !self::isValidPort($targetPort)) {
            return $offline;
        }

        $safeIp = $this->resolveSafePublicIp($targetHost);
        if ($safeIp === null) {
            return $offline;
        }

        // Opcjonalny mostek dla biblioteki Composer `austinb/gameq` (jeśli administrator ją zainstalował)
        if (class_exists('\\GameQ\\GameQ')) {
            $viaComposer = $this->queryViaComposerGameQ($gameType, $safeIp, $targetPort, $offline);
            if ($viaComposer !== null) {
                return $viaComposer;
            }
        }

        return match ($gameType) {
            'cs2', 'cs16', 'csgo', 'rust', 'gmod', 'tf2', 'dayz', 'ark'
                => $this->querySourceA2S($safeIp, $targetPort, $offline),
            'minecraft'
                => $this->queryMinecraftJava($safeIp, $host, $targetPort, $offline),
            'minecraft_be'
                => $this->queryMinecraftBedrock($safeIp, $targetPort, $offline),
            'fivem'
                => $this->queryFiveM($safeIp, $targetPort, $offline),
            'samp'
                => $this->querySamp($safeIp, $targetPort, $offline),
            'ts3'
                => $this->queryTeamSpeak3($safeIp, $targetPort, $offline),
            default
                => $this->queryGenericTcp($safeIp, $targetPort, $offline),
        };
    }

    /**
     * Opcjonalny adapter dla zewnętrznej biblioteki `austinb/gameq` (Composer).
     * Korzysta wyłącznie ze zweryfikowanego publicznego IP ($safeIp) i dozwolonego portu.
     *
     * @param array<string, mixed> $fallback
     * @return array{is_online:bool,current_players:int,max_players:int,map_name:string,motd:string,ping_ms:int,players:list<array{name:string,score:int,duration:int}>}|null
     */
    private function queryViaComposerGameQ(string $gameType, string $safeIp, int $queryPort, array $fallback): ?array
    {
        $typeMap = [
            'cs2'          => 'csgo',
            'cs16'         => 'cs16',
            'csgo'         => 'csgo',
            'minecraft'    => 'minecraft',
            'minecraft_be' => 'minecraftpe',
            'fivem'        => 'gta5m',
            'rust'         => 'rust',
            'gmod'         => 'gmod',
            'tf2'          => 'tf2',
            'dayz'         => 'dayz',
            'ark'          => 'arkse',
            'samp'         => 'samp',
            'ts3'          => 'teamspeak3',
        ];
        if (!isset($typeMap[$gameType])) {
            return null;
        }

        try {
            $t0 = microtime(true);
            $gqClass = '\\GameQ\\GameQ';
            /** @var object $gq */
            $gq = new $gqClass();
            $gq->setOption('timeout', self::SOCKET_TIMEOUT_SEC);
            $gq->addServer([
                'id'   => 'srv',
                'type' => $typeMap[$gameType],
                'host' => "{$safeIp}:{$queryPort}",
            ]);
            $results = $gq->process();
            $pingMs = (int) round((microtime(true) - $t0) * 1000);

            $row = $results['srv'] ?? null;
            if (!is_array($row) || empty($row['gq_online'])) {
                return null; // Fallback do naszego natywnego silnika PHP 8.3
            }

            $playerList = [];
            foreach (array_slice((array) ($row['players'] ?? []), 0, self::MAX_PLAYERS_RETURN) as $pl) {
                if (!is_array($pl)) {
                    continue;
                }
                $pName = trim((string) ($pl['gq_name'] ?? ($pl['name'] ?? '')));
                if ($pName !== '') {
                    $playerList[] = [
                        'name'     => mb_substr($pName, 0, 48),
                        'score'    => (int) ($pl['gq_score'] ?? ($pl['score'] ?? 0)),
                        'duration' => max(0, (int) round((float) ($pl['gq_time'] ?? ($pl['time'] ?? 0)))),
                    ];
                }
            }

            return [
                'is_online'       => true,
                'current_players' => max(0, (int) ($row['gq_numplayers'] ?? ($row['num_players'] ?? count($playerList)))),
                'max_players'     => max(0, (int) ($row['gq_maxplayers'] ?? ($row['max_players'] ?? ($fallback['max_players'] ?? 0)))),
                'map_name'        => $this->cleanText((string) ($row['gq_mapname'] ?? ($row['map'] ?? '—')), 64) ?: '—',
                'motd'            => $this->cleanText((string) ($row['gq_hostname'] ?? ($row['hostname'] ?? '')), 120),
                'ping_ms'         => max(1, min(9999, $pingMs)),
                'players'         => $playerList,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Source / GoldSrc Engine A2S_INFO + A2S_PLAYER (z obsługą challenge-response Valve).
     *
     * @param array<string, mixed> $fallback
     * @return array{is_online:bool,current_players:int,max_players:int,map_name:string,motd:string,ping_ms:int,players:list<array{name:string,score:int,duration:int}>}
     */
    private function querySourceA2S(string $ip, int $port, array $fallback): array
    {
        $sock = @stream_socket_client("udp://{$ip}:{$port}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }

        stream_set_timeout($sock, 1, 200000);
        $infoPacket = "\xFF\xFF\xFF\xFFTSource Engine Query\x00";
        $t0 = microtime(true);
        @fwrite($sock, $infoPacket);
        $raw = @fread($sock, self::MAX_RESPONSE_BYTES);
        $pingMs = (int) round((microtime(true) - $t0) * 1000);

        if (!is_string($raw) || strlen($raw) < 6) {
            fclose($sock);
            return $fallback;
        }

        // Challenge-response (0x41 = 'A') wymagany m.in. przez CS2 / nowoczesne serwery Source
        if (substr($raw, 0, 5) === "\xFF\xFF\xFF\xFF\x41" && strlen($raw) >= 9) {
            $challenge = substr($raw, 5, 4);
            $t1 = microtime(true);
            @fwrite($sock, $infoPacket . $challenge);
            $raw = @fread($sock, self::MAX_RESPONSE_BYTES);
            $pingMs = (int) round((microtime(true) - $t1) * 1000);
            if (!is_string($raw) || strlen($raw) < 6) {
                fclose($sock);
                return $fallback;
            }
        }

        $header = substr($raw, 0, 5);
        $offset = 5;
        $motd = '';
        $map = '—';
        $players = 0;
        $maxPlayers = 0;

        if ($header === "\xFF\xFF\xFF\xFF\x49") {
            // Standard Source Engine A2S_INFO ('I')
            $offset += 1; // protocol byte
            $motd = $this->readCString($raw, $offset);
            $map = $this->readCString($raw, $offset);
            $this->readCString($raw, $offset); // folder
            $this->readCString($raw, $offset); // game
            $offset += 2; // app id
            if ($offset + 2 <= strlen($raw)) {
                $players = ord($raw[$offset]);
                $maxPlayers = ord($raw[$offset + 1]);
            }
        } elseif ($header === "\xFF\xFF\xFF\xFF\x6D") {
            // Starszy GoldSrc A2S_INFO ('m') — CS 1.6
            $this->readCString($raw, $offset); // address
            $motd = $this->readCString($raw, $offset);
            $map = $this->readCString($raw, $offset);
            $this->readCString($raw, $offset); // folder
            $this->readCString($raw, $offset); // game
            if ($offset + 2 <= strlen($raw)) {
                $players = ord($raw[$offset]);
                $maxPlayers = ord($raw[$offset + 1]);
            }
        } else {
            fclose($sock);
            return $fallback;
        }

        // Opcjonalnie pobierz listę aktywnych graczy (A2S_PLAYER)
        $playerList = [];
        if ($players > 0) {
            @fwrite($sock, "\xFF\xFF\xFF\xFF\x55\xFF\xFF\xFF\xFF");
            $chRaw = @fread($sock, 2048);
            if (is_string($chRaw) && substr($chRaw, 0, 5) === "\xFF\xFF\xFF\xFF\x41" && strlen($chRaw) >= 9) {
                $pChallenge = substr($chRaw, 5, 4);
                @fwrite($sock, "\xFF\xFF\xFF\xFF\x55" . $pChallenge);
                $pRaw = @fread($sock, self::MAX_RESPONSE_BYTES);
                if (is_string($pRaw) && substr($pRaw, 0, 5) === "\xFF\xFF\xFF\xFF\x44" && strlen($pRaw) >= 6) {
                    $count = ord($pRaw[5]);
                    $pOff = 6;
                    for ($i = 0; $i < $count && count($playerList) < self::MAX_PLAYERS_RETURN; $i++) {
                        if ($pOff >= strlen($pRaw)) {
                            break;
                        }
                        $pOff += 1; // index
                        $pName = trim($this->readCString($pRaw, $pOff));
                        if ($pOff + 8 > strlen($pRaw)) {
                            break;
                        }
                        $unpacked = unpack('lscore/fduration', substr($pRaw, $pOff, 8));
                        $pOff += 8;
                        if ($pName !== '') {
                            $playerList[] = [
                                'name'     => mb_substr($pName, 0, 48),
                                'score'    => (int) ($unpacked['score'] ?? 0),
                                'duration' => max(0, (int) round((float) ($unpacked['duration'] ?? 0))),
                            ];
                        }
                    }
                }
            }
        }

        fclose($sock);

        return [
            'is_online'       => true,
            'current_players' => max(0, $players),
            'max_players'     => max(0, $maxPlayers),
            'map_name'        => $this->cleanText($map, 64) ?: '—',
            'motd'            => $this->cleanText($motd, 120),
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => $playerList,
        ];
    }

    /**
     * Minecraft Java Modern Server List Ping (TCP 0x00 Handshake + Status Request).
     *
     * @param array<string, mixed> $fallback
     */
    private function queryMinecraftJava(string $ip, string $hostHeader, int $port, array $fallback): array
    {
        $t0 = microtime(true);
        $sock = @stream_socket_client("tcp://{$ip}:{$port}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        stream_set_timeout($sock, 1, 200000);

        $hostBytes = substr($hostHeader, 0, 253);
        $handshakeData = "\x00"
            . $this->packVarInt(760)
            . $this->packVarInt(strlen($hostBytes))
            . $hostBytes
            . pack('n', $port)
            . "\x01";
        $handshakePacket = $this->packVarInt(strlen($handshakeData)) . $handshakeData;
        $statusRequest = "\x01\x00";

        @fwrite($sock, $handshakePacket . $statusRequest);

        $packetLen = $this->readVarInt($sock);
        if ($packetLen === null || $packetLen <= 0 || $packetLen > self::MAX_RESPONSE_BYTES) {
            fclose($sock);
            return $fallback;
        }
        $packetId = $this->readVarInt($sock);
        if ($packetId !== 0) {
            fclose($sock);
            return $fallback;
        }
        $jsonLen = $this->readVarInt($sock);
        if ($jsonLen === null || $jsonLen <= 0 || $jsonLen > self::MAX_RESPONSE_BYTES) {
            fclose($sock);
            return $fallback;
        }

        $json = '';
        $remaining = $jsonLen;
        while ($remaining > 0) {
            $chunk = @fread($sock, min(4096, $remaining));
            if (!is_string($chunk) || $chunk === '') {
                break;
            }
            $json .= $chunk;
            $remaining -= strlen($chunk);
        }
        fclose($sock);

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return $fallback;
        }

        $online = (int) ($decoded['players']['online'] ?? 0);
        $max = (int) ($decoded['players']['max'] ?? 0);
        $versionName = (string) ($decoded['version']['name'] ?? 'Minecraft');
        $desc = $decoded['description'] ?? '';
        if (is_array($desc)) {
            $desc = (string) ($desc['text'] ?? '');
        }
        $desc = preg_replace('/§[0-9a-fk-or]/iu', '', (string) $desc) ?? (string) $desc;

        $playerList = [];
        if (is_array($decoded['players']['sample'] ?? null)) {
            foreach (array_slice($decoded['players']['sample'], 0, self::MAX_PLAYERS_RETURN) as $sample) {
                $pName = trim((string) ($sample['name'] ?? ''));
                if ($pName !== '') {
                    $playerList[] = [
                        'name'     => mb_substr($pName, 0, 48),
                        'score'    => 0,
                        'duration' => 0,
                    ];
                }
            }
        }

        return [
            'is_online'       => true,
            'current_players' => max(0, $online),
            'max_players'     => max(0, $max),
            'map_name'        => $this->cleanText($versionName, 64) ?: 'Minecraft',
            'motd'            => $this->cleanText($desc, 120),
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => $playerList,
        ];
    }

    /**
     * Minecraft Bedrock RakNet Unconnected Ping (UDP).
     *
     * @param array<string, mixed> $fallback
     */
    private function queryMinecraftBedrock(string $ip, int $port, array $fallback): array
    {
        $sock = @stream_socket_client("udp://{$ip}:{$port}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }
        stream_set_timeout($sock, 1, 200000);

        $magic = "\x00\xFF\xFF\x00\xFE\xFE\xFE\xFE\xFD\xFD\xFD\xFD\x12\x34\x56\x78";
        $packet = "\x01" . pack('J', (int) (microtime(true) * 1000)) . $magic . pack('J', 2);

        $t0 = microtime(true);
        @fwrite($sock, $packet);
        $raw = @fread($sock, 4096);
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        fclose($sock);

        if (!is_string($raw) || strlen($raw) < 35 || ord($raw[0]) !== 0x1C) {
            return $fallback;
        }

        $strLen = unpack('n', substr($raw, 33, 2))[1] ?? 0;
        $payload = substr($raw, 35, $strLen);
        $parts = explode(';', $payload);
        if (count($parts) < 6) {
            return $fallback;
        }

        return [
            'is_online'       => true,
            'current_players' => max(0, (int) ($parts[4] ?? 0)),
            'max_players'     => max(0, (int) ($parts[5] ?? 0)),
            'map_name'        => $this->cleanText((string) ($parts[7] ?? ($parts[3] ?? 'Bedrock')), 64) ?: 'Bedrock',
            'motd'            => $this->cleanText((string) ($parts[1] ?? ''), 120),
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => [],
        ];
    }

    /**
     * FiveM / RedM — zapytanie HTTP bezpośrednio do zweryfikowanego publicznego IP (zero SSRF redirectów).
     *
     * @param array<string, mixed> $fallback
     */
    private function queryFiveM(string $ip, int $port, array $fallback): array
    {
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => self::SOCKET_TIMEOUT_SEC,
                'follow_location' => 0,
                'max_redirects'   => 0,
                'ignore_errors'   => true,
                'header'          => "Accept: application/json\r\nUser-Agent: VeloForum-GameQ/1.0\r\n",
            ],
        ]);

        $t0 = microtime(true);
        $infoRaw = @file_get_contents("http://{$ip}:{$port}/info.json", false, $ctx, 0, self::MAX_RESPONSE_BYTES);
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        if (!is_string($infoRaw) || $infoRaw === '') {
            return $fallback;
        }
        $info = json_decode($infoRaw, true);
        if (!is_array($info)) {
            return $fallback;
        }

        $maxPlayers = (int) ($info['vars']['sv_maxClients'] ?? 64);
        $mapName = (string) ($info['vars']['gametype'] ?? ($info['vars']['sv_projectName'] ?? 'Los Santos RP'));
        $motd = (string) ($info['vars']['sv_projectDesc'] ?? ($info['vars']['sv_projectName'] ?? ''));

        $playersRaw = @file_get_contents("http://{$ip}:{$port}/players.json", false, $ctx, 0, self::MAX_RESPONSE_BYTES);
        $playersData = is_string($playersRaw) ? json_decode($playersRaw, true) : null;
        $playerList = [];
        $currentPlayers = 0;
        if (is_array($playersData)) {
            $currentPlayers = count($playersData);
            foreach (array_slice($playersData, 0, self::MAX_PLAYERS_RETURN) as $pl) {
                $pName = trim((string) ($pl['name'] ?? ''));
                if ($pName !== '') {
                    $playerList[] = [
                        'name'     => mb_substr($pName, 0, 48),
                        'score'    => (int) ($pl['ping'] ?? 0),
                        'duration' => 0,
                    ];
                }
            }
        }

        return [
            'is_online'       => true,
            'current_players' => max(0, $currentPlayers),
            'max_players'     => max(0, $maxPlayers),
            'map_name'        => $this->cleanText($mapName, 64) ?: 'FiveM',
            'motd'            => $this->cleanText($motd, 120),
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => $playerList,
        ];
    }

    /**
     * SA-MP / Open.MP (UDP `SAMP` info packet).
     *
     * @param array<string, mixed> $fallback
     */
    private function querySamp(string $ip, int $port, array $fallback): array
    {
        $sock = @stream_socket_client("udp://{$ip}:{$port}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }
        stream_set_timeout($sock, 1, 200000);

        $octets = array_map('intval', explode('.', $ip));
        if (count($octets) !== 4) {
            fclose($sock);
            return $fallback;
        }

        $packet = 'SAMP'
            . chr($octets[0]) . chr($octets[1]) . chr($octets[2]) . chr($octets[3])
            . chr($port & 0xFF) . chr(($port >> 8) & 0xFF)
            . 'i';

        $t0 = microtime(true);
        @fwrite($sock, $packet);
        $raw = @fread($sock, 4096);
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        fclose($sock);

        if (!is_string($raw) || strlen($raw) < 16 || substr($raw, 0, 4) !== 'SAMP') {
            return $fallback;
        }

        $off = 12;
        $players = unpack('v', substr($raw, $off, 2))[1] ?? 0;
        $off += 2;
        $maxPlayers = unpack('v', substr($raw, $off, 2))[1] ?? 0;
        $off += 2;

        $hostLen = unpack('V', substr($raw, $off, 4))[1] ?? 0;
        $off += 4;
        $hostname = substr($raw, $off, min($hostLen, 128));
        $off += $hostLen;

        $modeLen = ($off + 4 <= strlen($raw)) ? (unpack('V', substr($raw, $off, 4))[1] ?? 0) : 0;
        $off += 4;
        $gamemode = ($modeLen > 0 && $off < strlen($raw)) ? substr($raw, $off, min($modeLen, 64)) : 'San Andreas';

        return [
            'is_online'       => true,
            'current_players' => max(0, (int) $players),
            'max_players'     => max(0, (int) $maxPlayers),
            'map_name'        => $this->cleanText($gamemode, 64) ?: 'San Andreas',
            'motd'            => $this->cleanText($hostname, 120),
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => [],
        ];
    }

    /**
     * TeamSpeak 3 ServerQuery (TCP banner check).
     *
     * @param array<string, mixed> $fallback
     */
    private function queryTeamSpeak3(string $ip, int $queryPort, array $fallback): array
    {
        $t0 = microtime(true);
        $sock = @stream_socket_client("tcp://{$ip}:{$queryPort}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        stream_set_timeout($sock, 1, 0);
        $banner = @fread($sock, 512);
        @fwrite($sock, "quit\n");
        fclose($sock);

        if (!is_string($banner) || stripos($banner, 'TS3') === false) {
            return $fallback;
        }

        return [
            'is_online'       => true,
            'current_players' => max(0, (int) ($fallback['current_players'] ?? 0)),
            'max_players'     => max(32, (int) ($fallback['max_players'] ?? 64)),
            'map_name'        => 'Voice TS3',
            'motd'            => 'TeamSpeak 3 Server Online',
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => [],
        ];
    }

    /**
     * Ogólny ping TCP dla niestandardowych serwerów gier.
     *
     * @param array<string, mixed> $fallback
     */
    private function queryGenericTcp(string $ip, int $port, array $fallback): array
    {
        $t0 = microtime(true);
        $sock = @stream_socket_client("tcp://{$ip}:{$port}", $errno, $errstr, self::SOCKET_TIMEOUT_SEC);
        if (!is_resource($sock)) {
            return $fallback;
        }
        $pingMs = (int) round((microtime(true) - $t0) * 1000);
        fclose($sock);

        return [
            'is_online'       => true,
            'current_players' => max(0, (int) ($fallback['current_players'] ?? 0)),
            'max_players'     => max(0, (int) ($fallback['max_players'] ?? 0)),
            'map_name'        => (string) ($fallback['map_name'] ?: 'Online'),
            'motd'            => '',
            'ping_ms'         => max(1, min(9999, $pingMs)),
            'players'         => [],
        ];
    }

    private function readCString(string $buf, int &$offset): string
    {
        $len = strlen($buf);
        if ($offset >= $len) {
            return '';
        }
        $end = strpos($buf, "\x00", $offset);
        if ($end === false) {
            $str = substr($buf, $offset);
            $offset = $len;
            return $str;
        }
        $str = substr($buf, $offset, $end - $offset);
        $offset = $end + 1;
        return $str;
    }

    private function packVarInt(int $value): string
    {
        $out = '';
        while (true) {
            if (($value & ~0x7F) === 0) {
                $out .= chr($value);
                return $out;
            }
            $out .= chr(($value & 0x7F) | 0x80);
            $value >>= 7;
        }
    }

    /**
     * @param resource $sock
     */
    private function readVarInt($sock): ?int
    {
        $result = 0;
        $numRead = 0;
        do {
            $byte = @fread($sock, 1);
            if (!is_string($byte) || $byte === '') {
                return null;
            }
            $val = ord($byte);
            $result |= ($val & 0x7F) << (7 * $numRead);
            $numRead++;
            if ($numRead > 5) {
                return null;
            }
        } while (($val & 0x80) !== 0);

        return $result;
    }

    private function cleanText(string $text, int $maxLen): string
    {
        $clean = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text) ?? '';
        $clean = trim(preg_replace('/\s+/', ' ', $clean) ?? '');
        if ($clean === '') {
            return '';
        }
        return mb_substr($clean, 0, $maxLen);
    }
}
