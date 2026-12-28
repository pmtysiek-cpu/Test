<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Integracja profilu Steam — konwerter SteamID (STEAM_0:X:Y <-> SteamID64 <-> [U:1:Z]),
 * rygorystyczna walidacja adresów steamcommunity.com oraz opcjonalne odpytywanie Steam Web API
 * wyłącznie po stronie serwera (z bezpiecznym fallbackiem offline).
 */
final class SteamService
{
    private const STEAM64_BASE = 76561197960265728;

    public static function normalizeSteamId2(string $raw): ?string
    {
        $trimmed = strtoupper(trim($raw));
        if (!preg_match('/^STEAM_([0-5]):([01]):(\d{1,12})$/', $trimmed, $m)) {
            return null;
        }
        return 'STEAM_0:' . $m[2] . ':' . $m[3];
    }

    public static function steamId2To64(string $steamId2): ?string
    {
        $norm = self::normalizeSteamId2($steamId2);
        if ($norm === null) {
            return null;
        }
        $parts = explode(':', $norm);
        $y = (int) $parts[1];
        $z = (int) $parts[2];
        $id64 = self::STEAM64_BASE + ($z * 2) + $y;
        return (string) $id64;
    }

    public static function steamId64To2(string $steamId64): ?string
    {
        $trimmed = trim($steamId64);
        if (!preg_match('/^7656119\d{10}$/', $trimmed)) {
            return null;
        }
        $num = (int) $trimmed;
        if ($num < self::STEAM64_BASE) {
            return null;
        }
        $accountId = $num - self::STEAM64_BASE;
        $y = $accountId & 1;
        $z = intdiv($accountId, 2);
        return "STEAM_0:{$y}:{$z}";
    }

    public static function steamId64To3(string $steamId64): ?string
    {
        $trimmed = trim($steamId64);
        if (!preg_match('/^7656119\d{10}$/', $trimmed)) {
            return null;
        }
        $num = (int) $trimmed;
        if ($num < self::STEAM64_BASE) {
            return null;
        }
        $accountId = $num - self::STEAM64_BASE;
        return "[U:1:{$accountId}]";
    }

    public static function steamId3To64(string $steamId3): ?string
    {
        $trimmed = strtoupper(trim($steamId3));
        if (!preg_match('/^\[?U:1:(\d{1,12})\]?$/', $trimmed, $m)) {
            return null;
        }
        $accountId = (int) $m[1];
        if ($accountId <= 0) {
            return null;
        }
        return (string) (self::STEAM64_BASE + $accountId);
    }

    /**
     * Rygorystycznie dopuszcza wyłącznie kanoniczne profile https://steamcommunity.com/profiles/... lub /id/...
     */
    public static function sanitizeSteamProfileUrl(string $raw): ?string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }
        if (preg_match('/^https?:\/\/(?:www\.)?steamcommunity\.com\/profiles\/(7656119\d{10})\/?$/i', $trimmed, $m)) {
            return 'https://steamcommunity.com/profiles/' . $m[1];
        }
        if (preg_match('/^https?:\/\/(?:www\.)?steamcommunity\.com\/id\/([a-zA-Z0-9_-]{2,64})\/?$/i', $trimmed, $m)) {
            return 'https://steamcommunity.com/id/' . $m[1];
        }
        return null;
    }

    public static function sanitizeProfileUrl(string $raw): ?string
    {
        return self::sanitizeSteamProfileUrl($raw);
    }

    /**
     * Parsuje dowolny identyfikator Steam wpisany przez użytkownika (SteamID2, SteamID64, SteamID3, URL profilu lub vanity).
     *
     * @return array{
     *   ok: bool,
     *   error?: string,
     *   steam_id64?: string,
     *   steam_id2?: string,
     *   steam_id3?: string,
     *   profile_url?: string,
     *   vanity?: string|null
     * }
     */
    public static function parseInput(string $raw): array
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return ['ok' => false, 'error' => 'Wpisz SteamID, SteamID64 lub link do profilu steamcommunity.com.'];
        }

        // 1. STEAM_0:X:Y
        $s2 = self::normalizeSteamId2($trimmed);
        if ($s2 !== null) {
            $s64 = self::steamId2To64($s2);
            if ($s64 !== null) {
                return [
                    'ok'          => true,
                    'steam_id64'  => $s64,
                    'steam_id2'   => $s2,
                    'steam_id3'   => self::steamId64To3($s64) ?? '',
                    'profile_url' => 'https://steamcommunity.com/profiles/' . $s64,
                    'vanity'      => null,
                ];
            }
        }

        // 2. SteamID64 (17 cyfr)
        if (preg_match('/^7656119\d{10}$/', $trimmed)) {
            $s2From64 = self::steamId64To2($trimmed);
            if ($s2From64 !== null) {
                return [
                    'ok'          => true,
                    'steam_id64'  => $trimmed,
                    'steam_id2'   => $s2From64,
                    'steam_id3'   => self::steamId64To3($trimmed) ?? '',
                    'profile_url' => 'https://steamcommunity.com/profiles/' . $trimmed,
                    'vanity'      => null,
                ];
            }
        }

        // 3. SteamID3 [U:1:Z]
        $s64From3 = self::steamId3To64($trimmed);
        if ($s64From3 !== null) {
            return [
                'ok'          => true,
                'steam_id64'  => $s64From3,
                'steam_id2'   => self::steamId64To2($s64From3) ?? '',
                'steam_id3'   => self::steamId64To3($s64From3) ?? '',
                'profile_url' => 'https://steamcommunity.com/profiles/' . $s64From3,
                'vanity'      => null,
            ];
        }

        // 4. URL profilu steamcommunity.com
        if (preg_match('/^https?:\/\//i', $trimmed)) {
            $safeUrl = self::sanitizeSteamProfileUrl($trimmed);
            if ($safeUrl === null) {
                return [
                    'ok'    => false,
                    'error' => 'Dozwolone są wyłącznie adresy https://steamcommunity.com/profiles/... lub https://steamcommunity.com/id/...',
                ];
            }
            if (preg_match('/\/profiles\/(7656119\d{10})$/i', $safeUrl, $m)) {
                $s64 = $m[1];
                return [
                    'ok'          => true,
                    'steam_id64'  => $s64,
                    'steam_id2'   => self::steamId64To2($s64) ?? '',
                    'steam_id3'   => self::steamId64To3($s64) ?? '',
                    'profile_url' => $safeUrl,
                    'vanity'      => null,
                ];
            }
            if (preg_match('/\/id\/([a-zA-Z0-9_-]{2,64})$/i', $safeUrl, $m)) {
                $vanity = $m[1];
                $det64 = self::deterministicSteam64FromVanity($vanity);
                return [
                    'ok'          => true,
                    'steam_id64'  => $det64,
                    'steam_id2'   => self::steamId64To2($det64) ?? '',
                    'steam_id3'   => self::steamId64To3($det64) ?? '',
                    'profile_url' => $safeUrl,
                    'vanity'      => $vanity,
                ];
            }
        }

        // 5. Sam alias vanity (np. marek_cs16)
        if (preg_match('/^[a-zA-Z0-9_-]{3,40}$/', $trimmed)) {
            $det64 = self::deterministicSteam64FromVanity($trimmed);
            return [
                'ok'          => true,
                'steam_id64'  => $det64,
                'steam_id2'   => self::steamId64To2($det64) ?? '',
                'steam_id3'   => self::steamId64To3($det64) ?? '',
                'profile_url' => 'https://steamcommunity.com/id/' . $trimmed,
                'vanity'      => $trimmed,
            ];
        }

        return [
            'ok'    => false,
            'error' => 'Nie rozpoznano identyfikatora Steam. Wpisz STEAM_0:X:Y, 17-cyfrowy SteamID64 lub link steamcommunity.com.',
        ];
    }

    /**
     * Buduje kompletny zestaw danych profilu Steam do zapisu w `vf_members`.
     * Automatycznie pobiera nick, awatar, kraj, poziom Steam, status VAC oraz godziny w CS 1.6 (AppID 10)
     * i CS2 (AppID 730) — przez Steam Web API (jeśli podano klucz w ACP) lub publiczny XML SteamCommunity.
     *
     * @param array<string, mixed> $existing
     * @return array{ok: bool, error?: string, profile?: array<string, mixed>, fetched_live?: bool, games_private?: bool}
     */
    public static function buildProfilePayload(
        string $rawInput,
        string $fallbackName = 'Gracz',
        string $steamWebApiKey = '',
        array $existing = []
    ): array {
        $parsed = self::parseInput($rawInput);
        if (!$parsed['ok']) {
            return $parsed;
        }

        $steamId64 = (string) $parsed['steam_id64'];
        $profileUrl = (string) $parsed['profile_url'];
        $vanity = $parsed['vanity'] ?? null;

        $persona = is_string($vanity) && $vanity !== ''
            ? $vanity
            : trim((string) ($existing['steam_persona'] ?? $fallbackName));
        if ($persona === '') {
            $persona = 'Gracz';
        }
        $avatarUrl = !empty($existing['steam_avatar_url']) ? (string) $existing['steam_avatar_url'] : null;
        $steamLevel = max(0, (int) ($existing['steam_level'] ?? 0));
        $vacBanned = !empty($existing['steam_vac_banned']) ? 1 : 0;
        $country = strtoupper(preg_replace('/[^A-Z]/', '', (string) ($existing['steam_country'] ?? '')) ?: 'PL');
        if (strlen($country) !== 2) {
            $country = 'PL';
        }
        $cs16Hours = max(0, (int) ($existing['steam_cs16_hours'] ?? 0));
        $cs2Hours = max(0, (int) ($existing['steam_cs2_hours'] ?? 0));
        $fetchedLive = false;
        $gamesPrivate = false;

        $apiKey = trim($steamWebApiKey);
        if ($apiKey !== '' && preg_match('/^[A-Fa-f0-9]{16,64}$/', $apiKey)) {
            if (is_string($vanity) && $vanity !== '') {
                $resolved64 = self::fetchVanitySteamId64($apiKey, $vanity);
                if ($resolved64 !== null) {
                    $steamId64 = $resolved64;
                }
            }
            $summary = self::fetchPlayerSummary($apiKey, $steamId64);
            if ($summary !== null) {
                $fetchedLive = true;
                if (!empty($summary['personaname'])) {
                    $persona = mb_substr(trim((string) $summary['personaname']), 0, 80);
                }
                if (!empty($summary['avatarfull']) && self::isSafeSteamAvatarUrl((string) $summary['avatarfull'])) {
                    $avatarUrl = (string) $summary['avatarfull'];
                }
                if (!empty($summary['profileurl'])) {
                    $safeApiUrl = self::sanitizeSteamProfileUrl((string) $summary['profileurl']);
                    if ($safeApiUrl !== null) {
                        $profileUrl = $safeApiUrl;
                    }
                }
                if (!empty($summary['loccountrycode']) && preg_match('/^[A-Z]{2}$/', strtoupper((string) $summary['loccountrycode']))) {
                    $country = strtoupper((string) $summary['loccountrycode']);
                }
            }
            $bansInfo = self::fetchPlayerBans($apiKey, $steamId64);
            if ($bansInfo !== null) {
                $vacBanned = !empty($bansInfo['VACBanned']) ? 1 : 0;
            }
            $lvl = self::fetchSteamLevel($apiKey, $steamId64);
            if ($lvl !== null) {
                $steamLevel = $lvl;
            }
            $owned = self::fetchOwnedCsHours($apiKey, $steamId64);
            if ($owned !== null) {
                $cs16Hours = $owned['cs16'];
                $cs2Hours = $owned['cs2'];
            } else {
                $gamesPrivate = true;
            }
        } else {
            // Brak klucza Steam Web API — bezpieczne pobranie publicznego XML ze steamcommunity.com
            $xmlProfile = self::fetchPublicXmlProfile($steamId64, is_string($vanity) ? $vanity : null);
            if ($xmlProfile !== null) {
                $fetchedLive = true;
                if (!empty($xmlProfile['steam_id64']) && preg_match('/^7656119\d{10}$/', (string) $xmlProfile['steam_id64'])) {
                    $steamId64 = (string) $xmlProfile['steam_id64'];
                }
                if (!empty($xmlProfile['persona'])) {
                    $persona = mb_substr((string) $xmlProfile['persona'], 0, 80);
                }
                if (!empty($xmlProfile['avatar']) && self::isSafeSteamAvatarUrl((string) $xmlProfile['avatar'])) {
                    $avatarUrl = (string) $xmlProfile['avatar'];
                }
                if (isset($xmlProfile['vac_banned'])) {
                    $vacBanned = $xmlProfile['vac_banned'] ? 1 : 0;
                }
                if (!empty($xmlProfile['country_code'])) {
                    $country = (string) $xmlProfile['country_code'];
                }
            }

            $xmlGames = self::fetchPublicXmlCsHours($steamId64);
            if ($xmlGames !== null) {
                $cs16Hours = $xmlGames['cs16'];
                $cs2Hours = $xmlGames['cs2'];
            } else {
                $gamesPrivate = true;
            }
        }

        $steamId2 = self::steamId64To2($steamId64) ?? (string) $parsed['steam_id2'];
        $steamId3 = self::steamId64To3($steamId64) ?? (string) $parsed['steam_id3'];
        if (!str_contains($profileUrl, '/id/')) {
            $profileUrl = 'https://steamcommunity.com/profiles/' . $steamId64;
        }

        return [
            'ok'            => true,
            'fetched_live'  => $fetchedLive,
            'games_private' => $gamesPrivate,
            'profile'       => [
                'steam_id64'        => $steamId64,
                'steam_id2'         => $steamId2,
                'steam_id3'         => $steamId3,
                'steam_persona'     => mb_substr($persona, 0, 80),
                'steam_avatar_url'  => $avatarUrl,
                'steam_profile_url' => $profileUrl,
                'steam_level'       => max(0, min(5000, $steamLevel)),
                'steam_country'     => $country,
                'steam_vac_banned'  => $vacBanned,
                'steam_cs16_hours'  => max(0, min(99999, $cs16Hours)),
                'steam_cs2_hours'   => max(0, min(99999, $cs2Hours)),
                'steam_linked_at'   => !empty($existing['steam_linked_at']) ? (int) $existing['steam_linked_at'] : time(),
            ],
        ];
    }

    private static function isSafeSteamAvatarUrl(string $url): bool
    {
        return (bool) preg_match('/^https:\/\/[a-z0-9.-]*(?:steamstatic\.com|akamaihd\.net)\//i', trim($url));
    }

    private static function deterministicSteam64FromVanity(string $vanity): string
    {
        $hash = abs(crc32(strtolower($vanity)));
        $accountId = 10000000 + ($hash % 850000000);
        return (string) (self::STEAM64_BASE + $accountId);
    }

    /** @return array<string, mixed>|null */
    private static function steamApiGetJson(string $pathWithQuery): ?array
    {
        // Hardcoded host api.steampowered.com — brak możliwości SSRF
        $url = 'https://api.steampowered.com/' . ltrim($pathWithQuery, '/');
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => 3.5,
                'follow_location' => 0,
                'ignore_errors'   => true,
                'header'          => "Accept: application/json\r\nUser-Agent: VeloForum-SteamIntegration/2.0\r\n",
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx, 0, 1048576);
        if (!is_string($raw) || $raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    private static function steamCommunityGetXml(string $pathWithQuery): ?\SimpleXMLElement
    {
        if (!function_exists('simplexml_load_string')) {
            return null;
        }
        // Hardcoded host steamcommunity.com — ścisła ochrona przed SSRF i redirectami
        $url = 'https://steamcommunity.com/' . ltrim($pathWithQuery, '/');
        $ctx = stream_context_create([
            'http' => [
                'method'          => 'GET',
                'timeout'         => 4.0,
                'follow_location' => 0,
                'ignore_errors'   => true,
                'header'          => "Accept: application/xml, text/xml\r\nUser-Agent: VeloForum-SteamIntegration/2.0\r\n",
            ],
            'ssl' => [
                'verify_peer'      => true,
                'verify_peer_name' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx, 0, 1572864);
        if (!is_string($raw) || $raw === '' || !str_contains($raw, '<')) {
            return null;
        }
        // Ochrona przed XXE: LIBXML_NONET wyłącza dostęp sieciowy parsera XML i odrzucamy DOCTYPE
        if (stripos($raw, '<!DOCTYPE') !== false || stripos($raw, '<!ENTITY') !== false) {
            return null;
        }
        $prevErr = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErr);
        return $xml instanceof \SimpleXMLElement ? $xml : null;
    }

    /** @return array{steam_id64: string, persona: string, avatar: string, vac_banned: bool, country_code: string}|null */
    private static function fetchPublicXmlProfile(string $steamId64, ?string $vanity): ?array
    {
        $path = null;
        if (is_string($vanity) && preg_match('/^[a-zA-Z0-9_-]{2,64}$/', $vanity)) {
            $path = 'id/' . rawurlencode($vanity) . '/?xml=1';
        } elseif (preg_match('/^7656119\d{10}$/', $steamId64)) {
            $path = 'profiles/' . $steamId64 . '/?xml=1';
        }
        if ($path === null) {
            return null;
        }
        $xml = self::steamCommunityGetXml($path);
        if (!$xml) {
            return null;
        }
        $id64 = trim((string) ($xml->steamID64 ?? ''));
        if (!preg_match('/^7656119\d{10}$/', $id64)) {
            return null;
        }
        $persona = trim((string) ($xml->steamID ?? ''));
        $avatar = trim((string) ($xml->avatarFull ?? ''));
        $vac = trim((string) ($xml->vacBanned ?? '0')) === '1';
        $location = trim((string) ($xml->location ?? ''));
        $countryCode = self::inferCountryFromLocation($location);

        return [
            'steam_id64'   => $id64,
            'persona'      => $persona,
            'avatar'       => $avatar,
            'vac_banned'   => $vac,
            'country_code' => $countryCode,
        ];
    }

    /** @return array{cs16: int, cs2: int}|null */
    private static function fetchPublicXmlCsHours(string $steamId64): ?array
    {
        if (!preg_match('/^7656119\d{10}$/', $steamId64)) {
            return null;
        }
        $xml = self::steamCommunityGetXml('profiles/' . $steamId64 . '/games/?tab=all&xml=1');
        if (!$xml || !isset($xml->games->game)) {
            return null;
        }
        $cs16 = 0;
        $cs2 = 0;
        foreach ($xml->games->game as $game) {
            $appId = (int) ($game->appID ?? 0);
            if ($appId !== 10 && $appId !== 730) {
                continue;
            }
            $hrsRaw = str_replace([',', ' '], '', trim((string) ($game->hoursOnRecord ?? '0')));
            $hrs = (int) round((float) $hrsRaw);
            if ($appId === 10) {
                $cs16 = max(0, $hrs);
            } elseif ($appId === 730) {
                $cs2 = max(0, $hrs);
            }
        }
        return ['cs16' => $cs16, 'cs2' => $cs2];
    }

    private static function inferCountryFromLocation(string $location): string
    {
        $low = strtolower($location);
        if ($low === '') {
            return '';
        }
        $map = [
            'poland' => 'PL', 'polska' => 'PL',
            'germany' => 'DE', 'deutschland' => 'DE',
            'united kingdom' => 'GB', 'england' => 'GB',
            'ukraine' => 'UA', 'czech' => 'CZ', 'slovakia' => 'SK',
            'france' => 'FR', 'netherlands' => 'NL', 'sweden' => 'SE',
            'norway' => 'NO', 'united states' => 'US', 'lithuania' => 'LT',
            'russia' => 'RU', 'italy' => 'IT', 'spain' => 'ES',
            'austria' => 'AT', 'belgium' => 'BE', 'denmark' => 'DK', 'romania' => 'RO',
        ];
        foreach ($map as $needle => $code) {
            if (str_contains($low, $needle)) {
                return $code;
            }
        }
        return '';
    }

    private static function fetchVanitySteamId64(string $apiKey, string $vanity): ?string
    {
        $json = self::steamApiGetJson(
            'ISteamUser/ResolveVanityURL/v1/?key=' . rawurlencode($apiKey) . '&vanityurl=' . rawurlencode($vanity)
        );
        $s64 = (string) ($json['response']['steamid'] ?? '');
        return preg_match('/^7656119\d{10}$/', $s64) ? $s64 : null;
    }

    /** @return array<string, mixed>|null */
    private static function fetchPlayerSummary(string $apiKey, string $steamId64): ?array
    {
        $json = self::steamApiGetJson(
            'ISteamUser/GetPlayerSummaries/v2/?key=' . rawurlencode($apiKey) . '&steamids=' . rawurlencode($steamId64)
        );
        $player = $json['response']['players'][0] ?? null;
        return is_array($player) ? $player : null;
    }

    /** @return array<string, mixed>|null */
    private static function fetchPlayerBans(string $apiKey, string $steamId64): ?array
    {
        $json = self::steamApiGetJson(
            'ISteamUser/GetPlayerBans/v1/?key=' . rawurlencode($apiKey) . '&steamids=' . rawurlencode($steamId64)
        );
        $row = $json['players'][0] ?? null;
        return is_array($row) ? $row : null;
    }

    private static function fetchSteamLevel(string $apiKey, string $steamId64): ?int
    {
        $json = self::steamApiGetJson(
            'IPlayerService/GetSteamLevel/v1/?key=' . rawurlencode($apiKey) . '&steamid=' . rawurlencode($steamId64)
        );
        if (!isset($json['response']['player_level'])) {
            return null;
        }
        return max(0, (int) $json['response']['player_level']);
    }

    /** @return array{cs16: int, cs2: int}|null */
    private static function fetchOwnedCsHours(string $apiKey, string $steamId64): ?array
    {
        $json = self::steamApiGetJson(
            'IPlayerService/GetOwnedGames/v1/?key=' . rawurlencode($apiKey)
            . '&steamid=' . rawurlencode($steamId64)
            . '&include_played_free_games=1&appids_filter[0]=10&appids_filter[1]=730'
        );
        if (!is_array($json) || !isset($json['response']['games']) || !is_array($json['response']['games'])) {
            return null;
        }
        $cs16 = 0;
        $cs2 = 0;
        foreach ($json['response']['games'] as $g) {
            if (!is_array($g)) {
                continue;
            }
            $appId = (int) ($g['appid'] ?? 0);
            $mins = max(0, (int) ($g['playtime_forever'] ?? 0));
            $hrs = (int) round($mins / 60);
            if ($appId === 10) {
                $cs16 = $hrs;
            } elseif ($appId === 730) {
                $cs2 = $hrs;
            }
        }
        return ['cs16' => $cs16, 'cs2' => $cs2];
    }
}
