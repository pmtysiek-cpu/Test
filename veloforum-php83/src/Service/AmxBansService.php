<?php

declare(strict_types=1);

namespace VeloForum\Service;

use PDO;
use PDOException;
use VeloForum\Repository\AdminRepository;

/**
 * Pełna integracja z zewnętrzną bazą MySQL AMXBans 6.x / GM-AMXBans dla Counter-Strike 1.6 (AMX Mod X).
 * Obsługuje tabele `{prefix}bans`, `{prefix}amxadmins` oraz opcjonalnie `{prefix}serverinfo`.
 */
final class AmxBansService
{
    private ?PDO $remotePdo = null;
    private ?string $lastError = null;

    /** @var array<string, string> */
    public const COUNTRY_CATALOG = [
        'PL' => 'Polska',
        'DE' => 'Niemcy',
        'UA' => 'Ukraina',
        'CZ' => 'Czechy',
        'SK' => 'Słowacja',
        'GB' => 'Wielka Brytania',
        'FR' => 'Francja',
        'NL' => 'Holandia',
        'SE' => 'Szwecja',
        'NO' => 'Norwegia',
        'LT' => 'Litwa',
        'US' => 'USA',
        'RU' => 'Rosja',
        'IT' => 'Włochy',
        'ES' => 'Hiszpania',
        'AT' => 'Austria',
        'BE' => 'Belgia',
        'DK' => 'Dania',
        'RO' => 'Rumunia',
        'XX' => 'Nieznany',
    ];

    public function __construct(
        private readonly AdminRepository $adminRepo,
        private readonly ?PDO $localDb = null
    ) {
    }

    /**
     * @return array{
     *   enabled: bool,
     *   page_title: string,
     *   page_subtitle: string,
     *   db_host: string,
     *   db_port: int,
     *   db_name: string,
     *   db_user: string,
     *   db_pass: string,
     *   db_prefix: string,
     *   per_page: int,
     *   show_ip_public: bool,
     *   show_admins_tab: bool,
     *   appeal_forum_id: int,
     *   has_password: bool,
     *   is_configured: bool
     * }
     */
    public function config(): array
    {
        $s = $this->adminRepo->settings();
        $host = trim((string) ($s['amxbans_db_host'] ?? ''));
        $port = (int) ($s['amxbans_db_port'] ?? 3306);
        if ($port < 1 || $port > 65535) {
            $port = 3306;
        }
        $name = trim((string) ($s['amxbans_db_name'] ?? ''));
        $user = trim((string) ($s['amxbans_db_user'] ?? ''));
        $pass = (string) ($s['amxbans_db_pass'] ?? '');
        $prefix = self::sanitizePrefix((string) ($s['amxbans_db_prefix'] ?? 'amx_'));
        $perPage = (int) ($s['amxbans_per_page'] ?? 20);
        if ($perPage < 5 || $perPage > 100) {
            $perPage = 20;
        }

        return [
            'enabled'         => ($s['amxbans_enabled'] ?? '1') === '1',
            'page_title'      => trim((string) ($s['amxbans_page_title'] ?? 'AMXBans CS 1.6')) ?: 'AMXBans CS 1.6',
            'page_subtitle'   => trim((string) ($s['amxbans_page_subtitle'] ?? 'Centralna lista banów i administracji serwerów Counter-Strike 1.6 (AMX Mod X)')),
            'db_host'         => $host,
            'db_port'         => $port,
            'db_name'         => $name,
            'db_user'         => $user,
            'db_pass'         => $pass,
            'db_prefix'       => $prefix,
            'per_page'        => $perPage,
            'show_ip_public'  => ($s['amxbans_show_ip_public'] ?? '0') === '1',
            'show_admins_tab' => ($s['amxbans_show_admins_tab'] ?? '1') === '1',
            'appeal_forum_id' => max(0, (int) ($s['amxbans_appeal_forum_id'] ?? 0)),
            'has_password'    => $pass !== '',
            'is_configured'   => $host !== '' && $name !== '' && $user !== '',
        ];
    }

    public static function sanitizePrefix(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '' || !preg_match('/^[a-zA-Z0-9_]{1,24}$/', $trimmed)) {
            return 'amx_';
        }
        return $trimmed;
    }

    public static function maskIp(string $ip): string
    {
        $parts = explode('.', trim($ip));
        if (count($parts) === 4) {
            return $parts[0] . '.' . $parts[1] . '.*.*';
        }
        return 'Ukryty';
    }

    public static function banStatus(array $ban, ?int $now = null): string
    {
        $now = $now ?? time();
        $len = (int) ($ban['ban_length'] ?? 0);
        $exp = (int) ($ban['expired'] ?? 0);
        $created = (int) ($ban['ban_created'] ?? 0);
        if ($len < 0) {
            return 'unbanned';
        }
        if ($exp === 1) {
            return 'expired';
        }
        if ($len === 0) {
            return 'permanent';
        }
        if (($created + $len * 60) <= $now) {
            return 'expired';
        }
        return 'active';
    }

    public static function formatDuration(int $minutes): string
    {
        if ($minutes < 0) {
            return 'Odbanowany (UB)';
        }
        if ($minutes === 0) {
            return 'Na zawsze (Perm)';
        }
        if ($minutes < 60) {
            return $minutes . ' min';
        }
        if ($minutes < 1440) {
            $h = intdiv($minutes, 60);
            $m = $minutes % 60;
            return $m > 0 ? "{$h} godz. {$m} min" : "{$h} godz.";
        }
        $d = intdiv($minutes, 1440);
        $remH = intdiv($minutes % 1440, 60);
        if ($remH > 0) {
            return "{$d} dni {$remH} godz.";
        }
        return $d === 1 ? '1 dzień' : "{$d} dni";
    }

    public function lastError(): ?string
    {
        return $this->lastError;
    }

    public static function normalizeCountryCode(?string $code): string
    {
        $c = strtoupper(trim((string) $code));
        return isset(self::COUNTRY_CATALOG[$c]) ? $c : 'XX';
    }

    /** @return array{code: string, name: string} */
    public static function getCountryMeta(?string $code): array
    {
        $c = self::normalizeCountryCode($code);
        return ['code' => $c, 'name' => self::COUNTRY_CATALOG[$c]];
    }

    public static function inferCountryFromIp(?string $ip): string
    {
        $parts = explode('.', trim((string) $ip));
        if (count($parts) < 2 || !ctype_digit($parts[0]) || !ctype_digit($parts[1])) {
            return 'XX';
        }
        $a = (int) $parts[0];
        $b = (int) $parts[1];
        if (in_array($a, [83, 89, 77, 79, 91, 178, 31, 46, 185, 195, 5], true)) {
            if ($a === 83 || $a === 89 || $a === 79) {
                return 'PL';
            }
            if ($a === 178 && $b >= 180) {
                return 'PL';
            }
            if ($a === 185 && $b >= 100 && $b <= 150) {
                return 'DE';
            }
            if ($a === 91 && $b >= 200) {
                return 'UA';
            }
            if ($a === 46 && $b >= 150) {
                return 'CZ';
            }
            if ($a === 31 && $b >= 128) {
                return 'GB';
            }
            if ($a === 77 && $b >= 250) {
                return 'PL';
            }
            if ($a === 5 && $b >= 170) {
                return 'PL';
            }
            return 'PL';
        }
        if (in_array($a, [80, 84, 87, 93], true)) {
            return 'DE';
        }
        if (in_array($a, [92, 95], true)) {
            return 'UA';
        }
        if ($a === 88) {
            return 'CZ';
        }
        if ($a === 90) {
            return 'FR';
        }
        if ($a === 81 || $a === 82) {
            return 'GB';
        }
        if ($a === 85) {
            return 'SE';
        }
        if ($a === 104 || $a === 172) {
            return 'US';
        }
        return 'PL';
    }

    public static function renderCountryFlagSvg(?string $code, string $class = 'vf-flag-svg'): string
    {
        $meta = self::getCountryMeta($code);
        $c = $meta['code'];
        $title = htmlspecialchars($meta['name'] . ' (' . $c . ')', ENT_QUOTES, 'UTF-8');
        $cls = htmlspecialchars($class, ENT_QUOTES, 'UTF-8');

        $inner = match ($c) {
            'PL' => '<rect width="20" height="7" fill="#ffffff"/><rect y="7" width="20" height="7" fill="#dc143c"/>',
            'DE' => '<rect width="20" height="4.67" fill="#111827"/><rect y="4.67" width="20" height="4.67" fill="#dc2626"/><rect y="9.33" width="20" height="4.67" fill="#facc15"/>',
            'UA' => '<rect width="20" height="7" fill="#0057b7"/><rect y="7" width="20" height="7" fill="#ffd700"/>',
            'CZ' => '<rect width="20" height="7" fill="#ffffff"/><rect y="7" width="20" height="7" fill="#d7141a"/><polygon points="0,0 9,7 0,14" fill="#11457e"/>',
            'SK' => '<rect width="20" height="4.67" fill="#ffffff"/><rect y="4.67" width="20" height="4.67" fill="#0b4ea2"/><rect y="9.33" width="20" height="4.67" fill="#ee1c25"/><rect x="4" y="4" width="3.5" height="5.5" rx="1.4" fill="#ee1c25" stroke="#ffffff" stroke-width="0.6"/>',
            'GB' => '<rect width="20" height="14" fill="#012169"/><path d="M0,0 L20,14 M20,0 L0,14" stroke="#ffffff" stroke-width="2.6"/><path d="M0,0 L20,14 M20,0 L0,14" stroke="#c8102e" stroke-width="1.2"/><path d="M10,0 V14 M0,7 H20" stroke="#ffffff" stroke-width="4"/><path d="M10,0 V14 M0,7 H20" stroke="#c8102e" stroke-width="2.2"/>',
            'FR' => '<rect width="6.67" height="14" fill="#0055a4"/><rect x="6.67" width="6.67" height="14" fill="#ffffff"/><rect x="13.33" width="6.67" height="14" fill="#ef4135"/>',
            'NL' => '<rect width="20" height="4.67" fill="#ae1c28"/><rect y="4.67" width="20" height="4.67" fill="#ffffff"/><rect y="9.33" width="20" height="4.67" fill="#21468b"/>',
            'SE' => '<rect width="20" height="14" fill="#006aa7"/><rect x="5.5" width="3" height="14" fill="#fecc00"/><rect y="5.5" width="20" height="3" fill="#fecc00"/>',
            'NO' => '<rect width="20" height="14" fill="#ba0c2f"/><rect x="5" width="4" height="14" fill="#ffffff"/><rect y="5" width="20" height="4" fill="#ffffff"/><rect x="6" width="2" height="14" fill="#00205b"/><rect y="6" width="20" height="2" fill="#00205b"/>',
            'LT' => '<rect width="20" height="4.67" fill="#fdb913"/><rect y="4.67" width="20" height="4.67" fill="#006a44"/><rect y="9.33" width="20" height="4.67" fill="#c1272d"/>',
            'US' => '<rect width="20" height="14" fill="#b22234"/><rect y="2" width="20" height="2" fill="#ffffff"/><rect y="6" width="20" height="2" fill="#ffffff"/><rect y="10" width="20" height="2" fill="#ffffff"/><rect width="9" height="8" fill="#3c3b6e"/>',
            'RU' => '<rect width="20" height="4.67" fill="#ffffff"/><rect y="4.67" width="20" height="4.67" fill="#0039a6"/><rect y="9.33" width="20" height="4.67" fill="#d52b1e"/>',
            'IT' => '<rect width="6.67" height="14" fill="#009246"/><rect x="6.67" width="6.67" height="14" fill="#ffffff"/><rect x="13.33" width="6.67" height="14" fill="#ce2b37"/>',
            'ES' => '<rect width="20" height="3.5" fill="#aa151b"/><rect y="3.5" width="20" height="7" fill="#f1bf00"/><rect y="10.5" width="20" height="3.5" fill="#aa151b"/>',
            'AT' => '<rect width="20" height="4.67" fill="#ed2939"/><rect y="4.67" width="20" height="4.67" fill="#ffffff"/><rect y="9.33" width="20" height="4.67" fill="#ed2939"/>',
            'BE' => '<rect width="6.67" height="14" fill="#111827"/><rect x="6.67" width="6.67" height="14" fill="#facc15"/><rect x="13.33" width="6.67" height="14" fill="#ef4444"/>',
            'DK' => '<rect width="20" height="14" fill="#c60c30"/><rect x="5.5" width="2.8" height="14" fill="#ffffff"/><rect y="5.6" width="20" height="2.8" fill="#ffffff"/>',
            'RO' => '<rect width="6.67" height="14" fill="#002b7f"/><rect x="6.67" width="6.67" height="14" fill="#fcd116"/><rect x="13.33" width="6.67" height="14" fill="#ce1126"/>',
            default => '<rect width="20" height="14" fill="#64748b"/><circle cx="10" cy="7" r="4" fill="none" stroke="#f8fafc" stroke-width="1.2"/><path d="M6,7 H14 M10,3 V11" stroke="#f8fafc" stroke-width="0.9"/>',
        };

        return '<svg class="' . $cls . '" viewBox="0 0 20 14" width="20" height="14" role="img" aria-label="' . $title . '"><title>' . $title . '</title>' . $inner . '</svg>';
    }

    public static function sanitizeAccessFlags(string $raw): string
    {
        $clean = preg_replace('/[^a-z]/', '', strtolower(trim($raw))) ?? '';
        if ($clean === '') {
            return '';
        }
        $chars = array_values(array_unique(str_split($clean)));
        return implode('', $chars);
    }

    private function connect(): ?PDO
    {
        if ($this->remotePdo instanceof PDO) {
            return $this->remotePdo;
        }
        $cfg = $this->config();
        if (!$cfg['is_configured']) {
            $this->lastError = 'Baza danych AMXBans nie została jeszcze skonfigurowana w ACP.';
            return null;
        }

        $safeHost = preg_replace('/[^a-zA-Z0-9._:\-\[\]]/', '', $cfg['db_host']) ?? '';
        $safeDb = preg_replace('/[^a-zA-Z0-9_$-]/', '', $cfg['db_name']) ?? '';
        if ($safeHost === '' || $safeDb === '') {
            $this->lastError = 'Nieprawidłowa nazwa hosta lub bazy danych AMXBans.';
            return null;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $safeHost,
            $cfg['db_port'],
            $safeDb
        );

        try {
            $this->remotePdo = new PDO($dsn, $cfg['db_user'], $cfg['db_pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 4,
            ]);
            $this->lastError = null;
            return $this->remotePdo;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] Connection failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się połączyć z zewnętrzną bazą danych AMXBans. Sprawdź dane logowania oraz dostęp sieciowy serwera MySQL.';
            return null;
        }
    }

    /**
     * Testuje połączenie z bazą MySQL AMXBans i weryfikuje istnienie tabel `{prefix}bans` i `{prefix}amxadmins`.
     * @return array{ok: bool, message: string, mysql_version?: string, bans_count?: int, admins_count?: int}
     */
    public function testConnection(): array
    {
        $this->remotePdo = null;
        $cfg = $this->config();
        if (!$cfg['is_configured']) {
            return [
                'ok'      => false,
                'message' => 'Uzupełnij Host, Nazwę bazy oraz Użytkownika MySQL i zapisz ustawienia przed testem.',
            ];
        }

        $pdo = $this->connect();
        if (!$pdo) {
            return [
                'ok'      => false,
                'message' => $this->lastError ?? 'Nie udało się nawiązać połączenia z bazą MySQL AMXBans.',
            ];
        }

        $pfx = $cfg['db_prefix'];
        try {
            $version = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
            $bansCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$pfx}bans`")->fetchColumn();
            $adminsCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$pfx}amxadmins`")->fetchColumn();

            return [
                'ok'            => true,
                'mysql_version' => $version,
                'bans_count'    => $bansCount,
                'admins_count'  => $adminsCount,
                'message'       => sprintf(
                    'Połączono z MySQL %s (%s). Zweryfikowano tabele %sbans (%d wpisów) i %samxadmins (%d kont).',
                    $version,
                    $cfg['db_name'],
                    $pfx,
                    $bansCount,
                    $pfx,
                    $adminsCount
                ),
            ];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] Table verification failed: ' . $e->getMessage());
            return [
                'ok'      => false,
                'message' => "Połączono z bazą {$cfg['db_name']}, ale nie znaleziono tabel `{$pfx}bans` lub `{$pfx}amxadmins`. Sprawdź prefiks tabel.",
            ];
        }
    }

    /**
     * @return array{total: int, active: int, permanent: int, expired_or_ub: int, admins: int}
     */
    public function stats(): array
    {
        $empty = ['total' => 0, 'active' => 0, 'permanent' => 0, 'expired_or_ub' => 0, 'admins' => 0];
        $pdo = $this->connect();
        if (!$pdo) {
            return $empty;
        }
        $pfx = $this->config()['db_prefix'];
        $now = time();

        try {
            $stmt = $pdo->prepare(
                "SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN expired = 0 AND (ban_length = 0 OR (ban_length > 0 AND (ban_created + ban_length * 60) > :now1)) THEN 1 ELSE 0 END) AS active,
                    SUM(CASE WHEN expired = 0 AND ban_length = 0 THEN 1 ELSE 0 END) AS permanent
                 FROM `{$pfx}bans`"
            );
            $stmt->execute(['now1' => $now]);
            $row = $stmt->fetch() ?: [];
            $total = (int) ($row['total'] ?? 0);
            $active = (int) ($row['active'] ?? 0);
            $permanent = (int) ($row['permanent'] ?? 0);

            $adminsCount = (int) $pdo->query("SELECT COUNT(*) FROM `{$pfx}amxadmins` WHERE ashow = 1")->fetchColumn();

            return [
                'total'         => $total,
                'active'        => $active,
                'permanent'     => $permanent,
                'expired_or_ub' => max(0, $total - $active),
                'admins'        => $adminsCount,
            ];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] stats() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się odczytać statystyk z bazy AMXBans.';
            return $empty;
        }
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, pages: int, page: int}
     */
    public function listBans(
        string $query = '',
        string $status = 'all',
        string $server = '',
        int $page = 1,
        int $perPage = 20,
        bool $allowIpSearch = false,
        string $sort = 'newest'
    ): array {
        $empty = ['items' => [], 'total' => 0, 'pages' => 1, 'page' => 1];
        $pdo = $this->connect();
        if (!$pdo) {
            return $empty;
        }
        $pfx = $this->config()['db_prefix'];
        $now = time();
        $where = [];
        $params = [];

        $q = trim($query);
        if ($q !== '') {
            $like = '%' . $q . '%';
            if ($allowIpSearch) {
                $where[] = '(player_nick LIKE :q1 OR player_id LIKE :q2 OR player_ip LIKE :q3 OR admin_nick LIKE :q4 OR ban_reason LIKE :q5 OR server_name LIKE :q6)';
                $params['q3'] = $like;
            } else {
                $where[] = '(player_nick LIKE :q1 OR player_id LIKE :q2 OR admin_nick LIKE :q4 OR ban_reason LIKE :q5 OR server_name LIKE :q6)';
            }
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
            $params['q6'] = $like;
        }

        if ($status === 'active') {
            $where[] = 'expired = 0 AND (ban_length = 0 OR (ban_length > 0 AND (ban_created + ban_length * 60) > :st_now))';
            $params['st_now'] = $now;
        } elseif ($status === 'permanent') {
            $where[] = 'expired = 0 AND ban_length = 0';
        } elseif ($status === 'timed') {
            $where[] = 'expired = 0 AND ban_length > 0 AND (ban_created + ban_length * 60) > :st_now';
            $params['st_now'] = $now;
        } elseif ($status === 'expired') {
            $where[] = '(expired = 1 OR ban_length < 0 OR (ban_length > 0 AND (ban_created + ban_length * 60) <= :st_now))';
            $params['st_now'] = $now;
        }

        if (trim($server) !== '') {
            $where[] = 'server_name = :srv';
            $params['srv'] = trim($server);
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $orderSql = match ($sort) {
            'longest' => 'CASE WHEN ban_length = 0 THEN 999999999 ELSE ban_length END DESC, ban_created DESC, bid DESC',
            'kicks'   => 'ban_kicks DESC, ban_created DESC, bid DESC',
            default   => 'ban_created DESC, bid DESC',
        };

        try {
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM `{$pfx}bans` {$whereSql}");
            $countStmt->execute($params);
            $total = (int) $countStmt->fetchColumn();

            $perPage = max(5, min(100, $perPage));
            $pages = max(1, (int) ceil($total / $perPage));
            $safePage = max(1, min($page, $pages));
            $offset = ($safePage - 1) * $perPage;

            $sql = "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                           ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                    FROM `{$pfx}bans`
                    {$whereSql}
                    ORDER BY {$orderSql}
                    LIMIT {$perPage} OFFSET {$offset}";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $items = $stmt->fetchAll() ?: [];

            return [
                'items' => $items,
                'total' => $total,
                'pages' => $pages,
                'page'  => $safePage,
            ];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] listBans() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się pobrać listy banów z bazy AMXBans.';
            return $empty;
        }
    }

    /**
     * Oblicza pozostały czas i procent upływu dla aktywnego bana czasowego.
     *
     * @param array<string, mixed> $ban
     * @return array{label: string, progress_pct: int}|null
     */
    public static function remainingBanMeta(array $ban, ?int $now = null): ?array
    {
        $now ??= time();
        $lengthMin = (int) ($ban['ban_length'] ?? 0);
        if ((int) ($ban['expired'] ?? 0) === 1 || $lengthMin <= 0) {
            return null;
        }
        $created = (int) ($ban['ban_created'] ?? 0);
        $totalSec = $lengthMin * 60;
        $endTs = $created + $totalSec;
        $remSec = $endTs - $now;
        if ($remSec <= 0 || $totalSec <= 0) {
            return null;
        }
        $elapsedSec = max(0, $now - $created);
        $pct = (int) min(100, max(3, round(($elapsedSec / $totalSec) * 100)));

        $remMin = (int) ceil($remSec / 60);
        if ($remMin < 60) {
            $label = "Pozostało {$remMin} min";
        } elseif ($remMin < 1440) {
            $h = intdiv($remMin, 60);
            $m = $remMin % 60;
            $label = $m > 0 ? "Pozostało {$h} godz. {$m} min" : "Pozostało {$h} godz.";
        } else {
            $d = intdiv($remMin, 1440);
            $h = intdiv($remMin % 1440, 60);
            $label = $h > 0 ? "Pozostało {$d} d {$h} godz." : "Pozostało {$d} d";
        }

        return [
            'label'        => $label,
            'progress_pct' => $pct,
        ];
    }

    /**
     * Błyskawiczne sprawdzenie, czy podany gracz (SteamID2/SteamID64/SteamID3/URL Steam/Nick) ma aktywnego bana.
     *
     * @return array{query: string, normalized: string, active_ban: array<string, mixed>|null, total_matches: int}
     */
    public function checkPlayerBan(string $rawInput, bool $allowIp = false): array
    {
        $clean = trim($rawInput);
        $empty = [
            'query'         => $clean,
            'normalized'    => $clean,
            'active_ban'    => null,
            'total_matches' => 0,
        ];
        if ($clean === '') {
            return $empty;
        }

        $steamId2 = null;
        $parsed = SteamService::parseInput($clean);
        if (!empty($parsed['ok']) && !empty($parsed['steam_id2'])) {
            $steamId2 = (string) $parsed['steam_id2'];
        }
        $normalized = $steamId2 ?? $clean;

        $pdo = $this->connect();
        if (!$pdo) {
            $empty['normalized'] = $normalized;
            return $empty;
        }

        $pfx = $this->config()['db_prefix'];
        $now = time();

        try {
            if ($steamId2 !== null) {
                $altSteam = str_starts_with($steamId2, 'STEAM_0:')
                    ? ('STEAM_1:' . substr($steamId2, 8))
                    : $steamId2;
                $stmt = $pdo->prepare(
                    "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                            ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                     FROM `{$pfx}bans`
                     WHERE player_id = :s1 OR player_id = :s2
                     ORDER BY ban_created DESC, bid DESC
                     LIMIT 25"
                );
                $stmt->execute(['s1' => $steamId2, 's2' => $altSteam]);
            } elseif ($allowIp && filter_var($clean, FILTER_VALIDATE_IP) !== false) {
                $stmt = $pdo->prepare(
                    "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                            ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                     FROM `{$pfx}bans`
                     WHERE player_ip = :ip OR player_nick = :nick
                     ORDER BY ban_created DESC, bid DESC
                     LIMIT 25"
                );
                $stmt->execute(['ip' => $clean, 'nick' => $clean]);
            } else {
                $stmt = $pdo->prepare(
                    "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                            ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                     FROM `{$pfx}bans`
                     WHERE player_id = :exact OR LOWER(player_nick) = LOWER(:nick)
                     ORDER BY ban_created DESC, bid DESC
                     LIMIT 25"
                );
                $stmt->execute(['exact' => $clean, 'nick' => $clean]);
            }

            $rows = $stmt->fetchAll() ?: [];
            $enriched = $this->enrichBans($rows);
            $activeBan = null;
            foreach ($enriched as $row) {
                $st = self::banStatus($row, $now);
                if ($st === 'active' || $st === 'permanent') {
                    $activeBan = $row;
                    break;
                }
            }

            return [
                'query'         => $clean,
                'normalized'    => $normalized,
                'active_ban'    => $activeBan,
                'total_matches' => count($enriched),
            ];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] checkPlayerBan() failed: ' . $e->getMessage());
            $empty['normalized'] = $normalized;
            return $empty;
        }
    }

    /** @return string[] */
    public function listServerNames(): array
    {
        $pdo = $this->connect();
        if (!$pdo) {
            return [];
        }
        $pfx = $this->config()['db_prefix'];
        $names = [];
        try {
            $rows = $pdo->query("SELECT DISTINCT server_name FROM `{$pfx}bans` WHERE server_name IS NOT NULL AND server_name <> '' ORDER BY server_name ASC LIMIT 50")->fetchAll();
            foreach ($rows as $r) {
                $n = trim((string) ($r['server_name'] ?? ''));
                if ($n !== '') {
                    $names[$n] = $n;
                }
            }
        } catch (PDOException) {
        }
        try {
            $rows = $pdo->query("SELECT hostname FROM `{$pfx}serverinfo` WHERE hostname IS NOT NULL AND hostname <> '' ORDER BY hostname ASC LIMIT 50")->fetchAll();
            foreach ($rows as $r) {
                $n = trim((string) ($r['hostname'] ?? ''));
                if ($n !== '') {
                    $names[$n] = $n;
                }
            }
        } catch (PDOException) {
        }
        return array_values($names);
    }

    /** @return array<string, mixed>|null */
    public function findBan(int $bid): ?array
    {
        if ($bid <= 0) {
            return null;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return null;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $stmt = $pdo->prepare(
                "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                        ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                 FROM `{$pfx}bans` WHERE bid = :bid LIMIT 1"
            );
            $stmt->execute(['bid' => $bid]);
            $row = $stmt->fetch();
            return $row ?: null;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] findBan() failed: ' . $e->getMessage());
            return null;
        }
    }

    public function addBan(array $data): bool
    {
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        $banType = strtoupper(trim((string) ($data['ban_type'] ?? 'S')));
        if (!in_array($banType, ['S', 'SI'], true)) {
            $banType = 'S';
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO `{$pfx}bans`
                 (player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick, ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks)
                 VALUES
                 (:player_ip, :player_id, :player_nick, :admin_ip, :admin_id, :admin_nick, :ban_type, :ban_reason, :ban_created, :ban_length, :server_ip, :server_name, 0, 0)"
            );
            $ok = $stmt->execute([
                'player_ip'   => mb_substr(trim((string) ($data['player_ip'] ?? '0.0.0.0')), 0, 32),
                'player_id'   => mb_substr(trim((string) ($data['player_id'] ?? 'VALVE_ID_LAN')), 0, 35),
                'player_nick' => mb_substr(trim((string) ($data['player_nick'] ?? 'Gracz')), 0, 100),
                'admin_ip'    => mb_substr(trim((string) ($data['admin_ip'] ?? '127.0.0.1')), 0, 32),
                'admin_id'    => mb_substr(trim((string) ($data['admin_id'] ?? 'STEAM_ID_WEB')), 0, 35),
                'admin_nick'  => mb_substr(trim((string) ($data['admin_nick'] ?? 'Administrator')), 0, 100),
                'ban_type'    => $banType,
                'ban_reason'  => mb_substr(trim((string) ($data['ban_reason'] ?? 'Złamanie regulaminu')), 0, 255),
                'ban_created' => time(),
                'ban_length'  => max(0, (int) ($data['ban_length'] ?? 0)),
                'server_ip'   => mb_substr(trim((string) ($data['server_ip'] ?? 'WWW')), 0, 32),
                'server_name' => mb_substr(trim((string) ($data['server_name'] ?? 'Strona WWW (AMXBans)')), 0, 100),
            ]);
            if ($ok) {
                $newBid = (int) $pdo->lastInsertId();
                if ($newBid > 0) {
                    $countryCode = isset($data['player_country_code']) && trim((string) $data['player_country_code']) !== ''
                        ? self::normalizeCountryCode((string) $data['player_country_code'])
                        : self::inferCountryFromIp((string) ($data['player_ip'] ?? ''));
                    $adminMid = isset($data['admin_member_id']) && (int) $data['admin_member_id'] > 0
                        ? (int) $data['admin_member_id']
                        : null;
                    $this->saveBanMeta($newBid, $countryCode, $adminMid);
                }
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] addBan() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się zapisać bana w bazie AMXBans.';
            return false;
        }
    }

    public function updateBan(int $bid, array $data): bool
    {
        if ($bid <= 0) {
            return false;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        $banType = strtoupper(trim((string) ($data['ban_type'] ?? 'S')));
        if (!in_array($banType, ['S', 'SI'], true)) {
            $banType = 'S';
        }

        try {
            $stmt = $pdo->prepare(
                "UPDATE `{$pfx}bans`
                 SET player_nick = :player_nick,
                     player_id = :player_id,
                     player_ip = :player_ip,
                     ban_type = :ban_type,
                     ban_reason = :ban_reason,
                     ban_length = :ban_length,
                     server_name = :server_name,
                     expired = 0
                 WHERE bid = :bid"
            );
            $ok = $stmt->execute([
                'player_nick' => mb_substr(trim((string) ($data['player_nick'] ?? '')), 0, 100),
                'player_id'   => mb_substr(trim((string) ($data['player_id'] ?? '')), 0, 35),
                'player_ip'   => mb_substr(trim((string) ($data['player_ip'] ?? '')), 0, 32),
                'ban_type'    => $banType,
                'ban_reason'  => mb_substr(trim((string) ($data['ban_reason'] ?? '')), 0, 255),
                'ban_length'  => max(0, (int) ($data['ban_length'] ?? 0)),
                'server_name' => mb_substr(trim((string) ($data['server_name'] ?? 'Strona WWW (AMXBans)')), 0, 100),
                'bid'         => $bid,
            ]);
            if ($ok && array_key_exists('player_country_code', $data)) {
                $existingMeta = $this->listBanMetaMap([$bid])[$bid] ?? null;
                $countryCode = self::normalizeCountryCode((string) $data['player_country_code']);
                $adminMid = isset($data['admin_member_id']) && (int) $data['admin_member_id'] > 0
                    ? (int) $data['admin_member_id']
                    : (isset($existingMeta['admin_member_id']) ? (int) $existingMeta['admin_member_id'] : null);
                $this->saveBanMeta($bid, $countryCode, $adminMid);
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] updateBan() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się zaktualizować bana w bazie AMXBans.';
            return false;
        }
    }

    public function unban(int $bid): bool
    {
        if ($bid <= 0) {
            return false;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $stmt = $pdo->prepare("UPDATE `{$pfx}bans` SET expired = 1, ban_length = -1 WHERE bid = :bid");
            return $stmt->execute(['bid' => $bid]);
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] unban() failed: ' . $e->getMessage());
            return false;
        }
    }

    public function reban(int $bid): bool
    {
        if ($bid <= 0) {
            return false;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $stmt = $pdo->prepare(
                "UPDATE `{$pfx}bans`
                 SET expired = 0,
                     ban_length = CASE WHEN ban_length < 0 THEN 0 ELSE ban_length END
                 WHERE bid = :bid"
            );
            return $stmt->execute(['bid' => $bid]);
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] reban() failed: ' . $e->getMessage());
            return false;
        }
    }

    public function deleteBan(int $bid): bool
    {
        if ($bid <= 0) {
            return false;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $stmt = $pdo->prepare("DELETE FROM `{$pfx}bans` WHERE bid = :bid");
            $ok = $stmt->execute(['bid' => $bid]);
            if ($ok) {
                $this->deleteBanMeta($bid);
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] deleteBan() failed: ' . $e->getMessage());
            return false;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listAdmins(bool $onlyVisible = false, string $query = ''): array
    {
        $pdo = $this->connect();
        if (!$pdo) {
            return [];
        }
        $pfx = $this->config()['db_prefix'];
        $where = [];
        $params = [];
        if ($onlyVisible) {
            $where[] = 'ashow = 1';
        }
        $q = trim($query);
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = '(nickname LIKE :q1 OR username LIKE :q2 OR steamid LIKE :q3 OR access LIKE :q4)';
            $params = ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        try {
            $stmt = $pdo->prepare(
                "SELECT id, username, access, flags, steamid, nickname, ashow, created, expired, days
                 FROM `{$pfx}amxadmins`
                 {$whereSql}
                 ORDER BY id ASC
                 LIMIT 200"
            );
            $stmt->execute($params);
            return $stmt->fetchAll() ?: [];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] listAdmins() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się pobrać listy adminów AMXX.';
            return [];
        }
    }

    public function saveAdmin(array $data): bool
    {
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        $id = (int) ($data['id'] ?? 0);
        $username = mb_substr(trim((string) ($data['username'] ?? '')), 0, 64);
        $nickname = mb_substr(trim((string) ($data['nickname'] ?? $username)), 0, 64);
        $steamid = mb_substr(trim((string) ($data['steamid'] ?? '')), 0, 35);
        $password = trim((string) ($data['password'] ?? ''));
        $flags = preg_replace('/[^a-z]/', '', strtolower(trim((string) ($data['flags'] ?? 'ce')))) ?: 'ce';
        $access = self::sanitizeAccessFlags((string) ($data['access'] ?? '')) ?: 'z';
        $ashow = !empty($data['ashow']) ? 1 : 0;
        $days = max(0, (int) ($data['days'] ?? 0));
        $now = time();
        $expired = $days > 0 ? ($now + $days * 86400) : 0;

        if ($username === '') {
            $this->lastError = 'Podaj login / SteamID admina.';
            return false;
        }
        if ($steamid === '' && str_contains($flags, 'c')) {
            $steamid = $username;
        }

        $forumMemberId = isset($data['forum_member_id']) && (int) $data['forum_member_id'] > 0
            ? (int) $data['forum_member_id']
            : null;
        $servicePrefixId = isset($data['service_prefix_id']) && (int) $data['service_prefix_id'] > 0
            ? (int) $data['service_prefix_id']
            : null;
        $serviceLabel = mb_substr(trim((string) ($data['service_label'] ?? '')), 0, 80);
        $serviceComment = mb_substr(trim((string) ($data['service_comment'] ?? '')), 0, 255);
        $assignedServerIds = [];
        if (isset($data['assigned_server_ids']) && is_array($data['assigned_server_ids'])) {
            foreach ($data['assigned_server_ids'] as $sid) {
                $sidInt = (int) $sid;
                if ($sidInt > 0 && !in_array($sidInt, $assignedServerIds, true)) {
                    $assignedServerIds[] = $sidInt;
                }
            }
        }

        try {
            if ($id > 0) {
                if ($password !== '') {
                    $stmt = $pdo->prepare(
                        "UPDATE `{$pfx}amxadmins`
                         SET username = :username, password = :password, access = :access, flags = :flags,
                             steamid = :steamid, nickname = :nickname, ashow = :ashow, expired = :expired, days = :days
                         WHERE id = :id"
                    );
                    $ok = $stmt->execute([
                        'username' => $username,
                        'password' => $password,
                        'access'   => $access,
                        'flags'    => $flags,
                        'steamid'  => $steamid,
                        'nickname' => $nickname,
                        'ashow'    => $ashow,
                        'expired'  => $expired,
                        'days'     => $days,
                        'id'       => $id,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE `{$pfx}amxadmins`
                         SET username = :username, access = :access, flags = :flags,
                             steamid = :steamid, nickname = :nickname, ashow = :ashow, expired = :expired, days = :days
                         WHERE id = :id"
                    );
                    $ok = $stmt->execute([
                        'username' => $username,
                        'access'   => $access,
                        'flags'    => $flags,
                        'steamid'  => $steamid,
                        'nickname' => $nickname,
                        'ashow'    => $ashow,
                        'expired'  => $expired,
                        'days'     => $days,
                        'id'       => $id,
                    ]);
                }
                if ($ok) {
                    $this->saveAdminLink($id, $forumMemberId, $serviceLabel, $serviceComment, $assignedServerIds, $steamid, $nickname, $servicePrefixId);
                }
                return $ok;
            }

            $stmt = $pdo->prepare(
                "INSERT INTO `{$pfx}amxadmins`
                 (username, password, access, flags, steamid, nickname, ashow, created, expired, days)
                 VALUES
                 (:username, :password, :access, :flags, :steamid, :nickname, :ashow, :created, :expired, :days)"
            );
            $ok = $stmt->execute([
                'username' => $username,
                'password' => $password,
                'access'   => $access,
                'flags'    => $flags,
                'steamid'  => $steamid,
                'nickname' => $nickname,
                'ashow'    => $ashow,
                'created'  => $now,
                'expired'  => $expired,
                'days'     => $days,
            ]);
            if ($ok) {
                $newId = (int) $pdo->lastInsertId();
                if ($newId > 0) {
                    $this->saveAdminLink($newId, $forumMemberId, $serviceLabel, $serviceComment, $assignedServerIds, $steamid, $nickname, $servicePrefixId);
                }
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] saveAdmin() failed: ' . $e->getMessage());
            $this->lastError = 'Nie udało się zapisać konta admina AMXX.';
            return false;
        }
    }

    public function deleteAdmin(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return false;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $stmt = $pdo->prepare("DELETE FROM `{$pfx}amxadmins` WHERE id = :id");
            $ok = $stmt->execute(['id' => $id]);
            if ($ok) {
                $this->deleteAdminLink($id);
            }
            return $ok;
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] deleteAdmin() failed: ' . $e->getMessage());
            return false;
        }
    }

    // ==================== LOCAL METADATA & ENRICHMENT (bez modyfikacji schematu AMXBans) ====================

    /** @return array<int, array{id: int, name: string, color_hex: string, position: int}> */
    public function listServicePrefixes(): array
    {
        if (!$this->localDb) {
            return [];
        }
        try {
            $rows = $this->localDb->query(
                'SELECT id, name, color_hex, position FROM vf_amxbans_service_prefixes ORDER BY position ASC, id ASC'
            )->fetchAll() ?: [];
            $out = [];
            foreach ($rows as $r) {
                $hex = trim((string) ($r['color_hex'] ?? '#2563eb'));
                if (!preg_match('/^#[0-9a-fA-F]{6}$/', $hex)) {
                    $hex = '#2563eb';
                }
                $out[] = [
                    'id'        => (int) ($r['id'] ?? 0),
                    'name'      => (string) ($r['name'] ?? ''),
                    'color_hex' => strtolower($hex),
                    'position'  => (int) ($r['position'] ?? 1),
                ];
            }
            return $out;
        } catch (PDOException) {
            return [];
        }
    }

    /** @return array{ok: bool, id?: int, error?: string} */
    public function saveServicePrefix(array $data): array
    {
        if (!$this->localDb) {
            return ['ok' => false, 'error' => 'Brak połączenia z lokalną bazą forum.'];
        }
        $id = max(0, (int) ($data['id'] ?? 0));
        $name = mb_substr(trim((string) ($data['name'] ?? '')), 0, 48);
        if ($name === '') {
            return ['ok' => false, 'error' => 'Podaj nazwę prefiksu usługi (np. ADMIN DD2, VIP, SVIP).'];
        }
        $color = strtolower(trim((string) ($data['color_hex'] ?? '#2563eb')));
        if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
            $color = '#2563eb';
        }
        $position = max(1, min(999, (int) ($data['position'] ?? 1)));

        try {
            if ($id > 0) {
                $stmt = $this->localDb->prepare(
                    'UPDATE vf_amxbans_service_prefixes SET name = :name, color_hex = :color, position = :pos WHERE id = :id'
                );
                $stmt->execute([
                    'name'  => $name,
                    'color' => $color,
                    'pos'   => $position,
                    'id'    => $id,
                ]);
                return ['ok' => true, 'id' => $id];
            }
            $stmt = $this->localDb->prepare(
                'INSERT INTO vf_amxbans_service_prefixes (name, color_hex, position, created_at) VALUES (:name, :color, :pos, :at)'
            );
            $stmt->execute([
                'name'  => $name,
                'color' => $color,
                'pos'   => $position,
                'at'    => time(),
            ]);
            return ['ok' => true, 'id' => (int) $this->localDb->lastInsertId()];
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] saveServicePrefix() failed: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Nie udało się zapisać prefiksu usługi.'];
        }
    }

    public function deleteServicePrefix(int $id): bool
    {
        if (!$this->localDb || $id <= 0) {
            return false;
        }
        try {
            $this->localDb->prepare('UPDATE vf_amxbans_admin_links SET service_prefix_id = NULL WHERE service_prefix_id = :id')
                ->execute(['id' => $id]);
            $stmt = $this->localDb->prepare('DELETE FROM vf_amxbans_service_prefixes WHERE id = :id');
            return $stmt->execute(['id' => $id]);
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] deleteServicePrefix() failed: ' . $e->getMessage());
            return false;
        }
    }

    /** @param int[] $assignedServerIds */
    public function saveAdminLink(
        int $amxAdminId,
        ?int $forumMemberId,
        string $serviceLabel,
        string $serviceComment,
        array $assignedServerIds,
        string $steamid = '',
        string $nickname = '',
        ?int $servicePrefixId = null
    ): void {
        if (!$this->localDb || $amxAdminId <= 0) {
            return;
        }
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $assignedServerIds), static fn (int $v): bool => $v > 0)));
        $cleanLabel = mb_substr(trim($serviceLabel), 0, 80);
        $cleanComment = mb_substr(trim($serviceComment), 0, 255);
        $cleanPrefixId = ($servicePrefixId !== null && $servicePrefixId > 0) ? $servicePrefixId : null;
        try {
            if ($forumMemberId === null && $cleanPrefixId === null && $cleanLabel === '' && $cleanComment === '' && $cleanIds === []) {
                $this->deleteAdminLink($amxAdminId);
                return;
            }
            $stmt = $this->localDb->prepare(
                'INSERT INTO vf_amxbans_admin_links (amx_admin_id, steamid, nickname, forum_member_id, service_prefix_id, service_label, service_comment, assigned_server_ids, updated_at)
                 VALUES (:aid, :sid, :nick, :mid, :spfx, :srv_label, :srv_comment, :srv_ids, :now)
                 ON DUPLICATE KEY UPDATE
                    steamid = VALUES(steamid),
                    nickname = VALUES(nickname),
                    forum_member_id = VALUES(forum_member_id),
                    service_prefix_id = VALUES(service_prefix_id),
                    service_label = VALUES(service_label),
                    service_comment = VALUES(service_comment),
                    assigned_server_ids = VALUES(assigned_server_ids),
                    updated_at = VALUES(updated_at)'
            );
            $stmt->execute([
                'aid'         => $amxAdminId,
                'sid'         => mb_substr(trim($steamid), 0, 48),
                'nick'        => mb_substr(trim($nickname), 0, 100),
                'mid'         => $forumMemberId,
                'spfx'        => $cleanPrefixId,
                'srv_label'   => $cleanLabel,
                'srv_comment' => $cleanComment,
                'srv_ids'     => $cleanIds !== [] ? (json_encode($cleanIds) ?: null) : null,
                'now'         => time(),
            ]);
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] saveAdminLink() failed: ' . $e->getMessage());
        }
    }

    public function deleteAdminLink(int $amxAdminId): void
    {
        if (!$this->localDb || $amxAdminId <= 0) {
            return;
        }
        try {
            $stmt = $this->localDb->prepare('DELETE FROM vf_amxbans_admin_links WHERE amx_admin_id = :aid');
            $stmt->execute(['aid' => $amxAdminId]);
        } catch (PDOException) {
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listAdminLinksMap(): array
    {
        if (!$this->localDb) {
            return [];
        }
        try {
            $rows = $this->localDb->query(
                'SELECT l.amx_admin_id, l.forum_member_id, l.service_prefix_id, l.service_label, l.service_comment, l.assigned_server_ids,
                        p.name AS service_prefix_name, p.color_hex AS service_prefix_color,
                        m.username AS forum_username, m.slug AS forum_slug, m.steam_id2 AS forum_steam_id2,
                        g.color_hex AS forum_group_color
                 FROM vf_amxbans_admin_links l
                 LEFT JOIN vf_amxbans_service_prefixes p ON p.id = l.service_prefix_id
                 LEFT JOIN vf_members m ON m.id = l.forum_member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id'
            )->fetchAll() ?: [];
            $map = [];
            foreach ($rows as $r) {
                $aid = (int) ($r['amx_admin_id'] ?? 0);
                if ($aid <= 0) {
                    continue;
                }
                $decoded = json_decode((string) ($r['assigned_server_ids'] ?? ''), true);
                $r['assigned_server_ids'] = is_array($decoded) ? array_values(array_map('intval', $decoded)) : [];
                $map[$aid] = $r;
            }
            return $map;
        } catch (PDOException) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listLinksForMember(int $memberId): array
    {
        if (!$this->localDb || $memberId <= 0) {
            return [];
        }
        try {
            $stmt = $this->localDb->prepare(
                'SELECT l.amx_admin_id, l.service_prefix_id, l.service_label, l.service_comment, l.assigned_server_ids,
                        p.name AS service_prefix_name, p.color_hex AS service_prefix_color
                 FROM vf_amxbans_admin_links l
                 LEFT JOIN vf_amxbans_service_prefixes p ON p.id = l.service_prefix_id
                 WHERE l.forum_member_id = :mid
                 ORDER BY l.amx_admin_id ASC'
            );
            $stmt->execute(['mid' => $memberId]);
            $rows = $stmt->fetchAll() ?: [];
            if ($rows === []) {
                return [];
            }

            $serverNamesById = [];
            foreach ($this->connectedServers() as $srv) {
                $serverNamesById[(int) $srv['id']] = (string) $srv['name'];
            }

            $remoteById = [];
            if ($this->config()['is_configured']) {
                foreach ($this->listAdmins(false) as $adm) {
                    $remoteById[(int) ($adm['id'] ?? 0)] = $adm;
                }
            }

            $result = [];
            foreach ($rows as $r) {
                $aid = (int) ($r['amx_admin_id'] ?? 0);
                $decoded = json_decode((string) ($r['assigned_server_ids'] ?? ''), true);
                $sIds = is_array($decoded) ? array_values(array_map('intval', $decoded)) : [];
                $sNames = [];
                foreach ($sIds as $sid) {
                    if (isset($serverNamesById[$sid])) {
                        $sNames[] = $serverNamesById[$sid];
                    }
                }
                $remote = $remoteById[$aid] ?? null;
                $comment = trim((string) ($r['service_comment'] ?? ''));
                $legacyLabel = trim((string) ($r['service_label'] ?? ''));
                $result[] = [
                    'amx_admin_id'          => $aid,
                    'service_prefix_id'     => !empty($r['service_prefix_id']) ? (int) $r['service_prefix_id'] : null,
                    'service_prefix_name'   => (string) ($r['service_prefix_name'] ?? ''),
                    'service_prefix_color'  => (string) ($r['service_prefix_color'] ?? ''),
                    'service_label'         => $legacyLabel,
                    'service_comment'       => $comment !== '' ? $comment : $legacyLabel,
                    'assigned_server_ids'   => $sIds,
                    'assigned_server_names' => $sNames,
                    'nickname'              => (string) ($remote['nickname'] ?? ('AMXX #' . $aid)),
                    'access'                => (string) ($remote['access'] ?? ''),
                    'steamid'               => (string) ($remote['steamid'] ?? ''),
                    'expired'               => (int) ($remote['expired'] ?? 0),
                ];
            }
            return $result;
        } catch (PDOException) {
            return [];
        }
    }

    public function saveBanMeta(int $bid, string $countryCode, ?int $adminMemberId): void
    {
        if (!$this->localDb || $bid <= 0) {
            return;
        }
        try {
            $stmt = $this->localDb->prepare(
                'INSERT INTO vf_amxbans_ban_meta (bid, player_country_code, admin_member_id, updated_at)
                 VALUES (:bid, :cc, :amid, :now)
                 ON DUPLICATE KEY UPDATE
                    player_country_code = VALUES(player_country_code),
                    admin_member_id = VALUES(admin_member_id),
                    updated_at = VALUES(updated_at)'
            );
            $stmt->execute([
                'bid'  => $bid,
                'cc'   => self::normalizeCountryCode($countryCode),
                'amid' => $adminMemberId,
                'now'  => time(),
            ]);
        } catch (PDOException $e) {
            error_log('[VeloForum AMXBans] saveBanMeta() failed: ' . $e->getMessage());
        }
    }

    public function deleteBanMeta(int $bid): void
    {
        if (!$this->localDb || $bid <= 0) {
            return;
        }
        try {
            $stmt = $this->localDb->prepare('DELETE FROM vf_amxbans_ban_meta WHERE bid = :bid');
            $stmt->execute(['bid' => $bid]);
        } catch (PDOException) {
        }
    }

    /**
     * @param int[] $bids
     * @return array<int, array<string, mixed>>
     */
    public function listBanMetaMap(array $bids): array
    {
        if (!$this->localDb || $bids === []) {
            return [];
        }
        $cleanBids = array_values(array_unique(array_filter(array_map('intval', $bids), static fn (int $v): bool => $v > 0)));
        if ($cleanBids === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($cleanBids), '?'));
        try {
            $stmt = $this->localDb->prepare(
                "SELECT bm.bid, bm.player_country_code, bm.admin_member_id,
                        m.username AS admin_forum_username, m.slug AS admin_forum_slug,
                        g.color_hex AS admin_forum_color
                 FROM vf_amxbans_ban_meta bm
                 LEFT JOIN vf_members m ON m.id = bm.admin_member_id
                 LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                 WHERE bm.bid IN ({$placeholders})"
            );
            $stmt->execute($cleanBids);
            $map = [];
            foreach ($stmt->fetchAll() ?: [] as $r) {
                $map[(int) $r['bid']] = $r;
            }
            return $map;
        } catch (PDOException) {
            return [];
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function connectedServers(): array
    {
        if (!$this->localDb) {
            return [];
        }
        try {
            return $this->localDb->query(
                'SELECT id, name, game_type, host, port, current_players, max_players, map_name, is_online, color_hex, badge_label
                 FROM vf_game_servers
                 WHERE amxbans_connected = 1 AND is_active = 1
                 ORDER BY position ASC, id ASC'
            )->fetchAll() ?: [];
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * @param array<int, array<string, mixed>> $admins
     * @return array<int, array<string, mixed>>
     */
    public function enrichAdmins(array $admins): array
    {
        if ($admins === []) {
            return [];
        }
        $links = $this->listAdminLinksMap();
        $serversById = [];
        foreach ($this->connectedServers() as $srv) {
            $serversById[(int) $srv['id']] = (string) $srv['name'];
        }
        foreach ($admins as &$adm) {
            $aid = (int) ($adm['id'] ?? 0);
            $link = $links[$aid] ?? null;
            $adm['forum_member_id'] = !empty($link['forum_member_id']) ? (int) $link['forum_member_id'] : null;
            $adm['forum_username'] = (string) ($link['forum_username'] ?? '');
            $adm['forum_slug'] = (string) ($link['forum_slug'] ?? '');
            $adm['forum_group_color'] = (string) ($link['forum_group_color'] ?? '#2563eb');
            $adm['service_prefix_id'] = !empty($link['service_prefix_id']) ? (int) $link['service_prefix_id'] : null;
            $adm['service_prefix_name'] = (string) ($link['service_prefix_name'] ?? '');
            $adm['service_prefix_color'] = (string) ($link['service_prefix_color'] ?? '');
            $adm['service_label'] = (string) ($link['service_label'] ?? '');
            $adm['service_comment'] = (string) ($link['service_comment'] ?? '');
            $sIds = is_array($link['assigned_server_ids'] ?? null) ? $link['assigned_server_ids'] : [];
            $adm['assigned_server_ids'] = $sIds;
            $sNames = [];
            foreach ($sIds as $sid) {
                if (isset($serversById[$sid])) {
                    $sNames[] = $serversById[$sid];
                }
            }
            $adm['assigned_server_names'] = $sNames;
        }
        unset($adm);
        return $admins;
    }

    /**
     * @param array<int, array<string, mixed>> $bans
     * @return array<int, array<string, mixed>>
     */
    public function enrichBans(array $bans): array
    {
        if ($bans === []) {
            return [];
        }

        $bids = [];
        $steamIds = [];
        foreach ($bans as $b) {
            $bid = (int) ($b['bid'] ?? 0);
            if ($bid > 0) {
                $bids[] = $bid;
            }
            $sid = trim((string) ($b['player_id'] ?? ''));
            if (preg_match('/^STEAM_[01]:[01]:\d+$/i', $sid)) {
                $steamIds[$sid] = $sid;
            }
        }

        $metaMap = $this->listBanMetaMap($bids);

        // Budujemy słownik mapowania adminów AMXX -> konto na forum (po steamid, nickname, username)
        $forumBySteam = [];
        $forumByNick = [];
        $forumByMemberId = [];
        $links = $this->listAdminLinksMap();
        if ($links !== []) {
            $remoteAdmins = $this->listAdmins(false);
            foreach ($remoteAdmins as $adm) {
                $aid = (int) ($adm['id'] ?? 0);
                $link = $links[$aid] ?? null;
                if (!$link || empty($link['forum_member_id']) || empty($link['forum_username'])) {
                    continue;
                }
                $entry = [
                    'id'        => (int) $link['forum_member_id'],
                    'username'  => (string) $link['forum_username'],
                    'slug'      => (string) ($link['forum_slug'] ?? ''),
                    'color_hex' => (string) ($link['forum_group_color'] ?? '#2563eb'),
                ];
                $forumByMemberId[$entry['id']] = $entry;
                $aSid = strtoupper(trim((string) ($adm['steamid'] ?? '')));
                if ($aSid !== '') {
                    $forumBySteam[$aSid] = $entry;
                }
                $aNick = mb_strtolower(trim((string) ($adm['nickname'] ?? '')));
                if ($aNick !== '') {
                    $forumByNick[$aNick] = $entry;
                }
                $aUser = mb_strtolower(trim((string) ($adm['username'] ?? '')));
                if ($aUser !== '') {
                    $forumByNick[$aUser] = $entry;
                }
            }
        }

        // Dodatkowy fallback: powiązanie po SteamID2 zapisanym bezpośrednio w profilu użytkownika forum
        if ($this->localDb) {
            try {
                $mRows = $this->localDb->query(
                    "SELECT m.id, m.username, m.slug, m.steam_id2, g.color_hex
                     FROM vf_members m
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE m.steam_id2 IS NOT NULL AND m.steam_id2 <> ''"
                )->fetchAll() ?: [];
                foreach ($mRows as $mr) {
                    $entry = [
                        'id'        => (int) $mr['id'],
                        'username'  => (string) $mr['username'],
                        'slug'      => (string) ($mr['slug'] ?? ''),
                        'color_hex' => (string) ($mr['color_hex'] ?? '#2563eb'),
                    ];
                    $sidKey = strtoupper(trim((string) $mr['steam_id2']));
                    if ($sidKey !== '' && !isset($forumBySteam[$sidKey])) {
                        $forumBySteam[$sidKey] = $entry;
                    }
                    $forumByMemberId[$entry['id']] = $entry;
                }
            } catch (PDOException) {
            }
        }

        // Zbieramy brakujące ID użytkowników z prefiksu FORUM_UID_ / FORUM_ACP_
        $extraMemberIds = [];
        foreach ($bans as $b) {
            $aidStr = trim((string) ($b['admin_id'] ?? ''));
            if (preg_match('/^FORUM_(?:UID|ACP)_(\d+)$/', $aidStr, $m)) {
                $mid = (int) $m[1];
                if ($mid > 0 && !isset($forumByMemberId[$mid])) {
                    $extraMemberIds[$mid] = $mid;
                }
            }
        }
        if ($this->localDb && $extraMemberIds !== []) {
            $ph = implode(',', array_fill(0, count($extraMemberIds), '?'));
            try {
                $st = $this->localDb->prepare(
                    "SELECT m.id, m.username, m.slug, g.color_hex
                     FROM vf_members m
                     LEFT JOIN vf_groups g ON g.id = m.primary_group_id
                     WHERE m.id IN ({$ph})"
                );
                $st->execute(array_values($extraMemberIds));
                foreach ($st->fetchAll() ?: [] as $mr) {
                    $forumByMemberId[(int) $mr['id']] = [
                        'id'        => (int) $mr['id'],
                        'username'  => (string) $mr['username'],
                        'slug'      => (string) ($mr['slug'] ?? ''),
                        'color_hex' => (string) ($mr['color_hex'] ?? '#2563eb'),
                    ];
                }
            } catch (PDOException) {
            }
        }

        // Recydywa (liczba wszystkich banów danego SteamID w bazie AMXBans)
        $recidivismMap = [];
        $pdo = $this->connect();
        if ($pdo && $steamIds !== []) {
            $pfx = $this->config()['db_prefix'];
            $vals = array_values($steamIds);
            $ph = implode(',', array_fill(0, count($vals), '?'));
            try {
                $st = $pdo->prepare("SELECT player_id, COUNT(*) AS cnt FROM `{$pfx}bans` WHERE player_id IN ({$ph}) GROUP BY player_id");
                $st->execute($vals);
                foreach ($st->fetchAll() ?: [] as $rc) {
                    $recidivismMap[(string) $rc['player_id']] = (int) $rc['cnt'];
                }
            } catch (PDOException) {
            }
        }

        foreach ($bans as &$b) {
            $bid = (int) ($b['bid'] ?? 0);
            $meta = $metaMap[$bid] ?? null;
            $cc = !empty($meta['player_country_code'])
                ? self::normalizeCountryCode((string) $meta['player_country_code'])
                : self::inferCountryFromIp((string) ($b['player_ip'] ?? ''));
            $cMeta = self::getCountryMeta($cc);
            $b['player_country_code'] = $cMeta['code'];
            $b['country_name'] = $cMeta['name'];

            $adminForum = null;
            if (!empty($meta['admin_member_id']) && !empty($meta['admin_forum_username'])) {
                $adminForum = [
                    'id'        => (int) $meta['admin_member_id'],
                    'username'  => (string) $meta['admin_forum_username'],
                    'slug'      => (string) ($meta['admin_forum_slug'] ?? ''),
                    'color_hex' => (string) ($meta['admin_forum_color'] ?? '#2563eb'),
                ];
            } else {
                $aidStr = trim((string) ($b['admin_id'] ?? ''));
                $aidUpper = strtoupper($aidStr);
                $aNickLower = mb_strtolower(trim((string) ($b['admin_nick'] ?? '')));
                if (preg_match('/^FORUM_(?:UID|ACP)_(\d+)$/', $aidStr, $m) && isset($forumByMemberId[(int) $m[1]])) {
                    $adminForum = $forumByMemberId[(int) $m[1]];
                } elseif ($aidUpper !== '' && isset($forumBySteam[$aidUpper])) {
                    $adminForum = $forumBySteam[$aidUpper];
                } elseif ($aNickLower !== '' && isset($forumByNick[$aNickLower])) {
                    $adminForum = $forumByNick[$aNickLower];
                }
            }
            $b['admin_forum_member'] = $adminForum;

            $sid = trim((string) ($b['player_id'] ?? ''));
            $b['recidivism_count'] = $recidivismMap[$sid] ?? 1;
        }
        unset($b);

        return $bans;
    }

    /** @return array<int, array<string, mixed>> */
    public function findBanHistoryBySteamId(string $steamId, int $limit = 15): array
    {
        $sid = trim($steamId);
        if ($sid === '' || !preg_match('/^STEAM_[01]:[01]:\d+$/i', $sid)) {
            return [];
        }
        $pdo = $this->connect();
        if (!$pdo) {
            return [];
        }
        $pfx = $this->config()['db_prefix'];
        $lim = max(1, min(50, $limit));
        try {
            $stmt = $pdo->prepare(
                "SELECT bid, player_ip, player_id, player_nick, admin_ip, admin_id, admin_nick,
                        ban_type, ban_reason, ban_created, ban_length, server_ip, server_name, expired, ban_kicks
                 FROM `{$pfx}bans`
                 WHERE player_id = :sid
                 ORDER BY ban_created DESC, bid DESC
                 LIMIT {$lim}"
            );
            $stmt->execute(['sid' => $sid]);
            $rows = $stmt->fetchAll() ?: [];
            return $this->enrichBans($rows);
        } catch (PDOException) {
            return [];
        }
    }

    /**
     * Zbiorcze statystyki do zakładki „Statystyki i Serwery” w /bans.
     * @return array{top_admins: array<int, array<string, mixed>>, top_countries: array<int, array<string, mixed>>, top_reasons: array<int, array<string, mixed>>, by_server: array<int, array<string, mixed>>}
     */
    public function analyticsSummary(): array
    {
        $empty = ['top_admins' => [], 'top_countries' => [], 'top_reasons' => [], 'by_server' => []];
        $pdo = $this->connect();
        if (!$pdo) {
            return $empty;
        }
        $pfx = $this->config()['db_prefix'];
        try {
            $recentRows = $pdo->query(
                "SELECT bid, player_ip, player_id, admin_id, admin_nick, ban_reason, server_name
                 FROM `{$pfx}bans`
                 ORDER BY ban_created DESC, bid DESC
                 LIMIT 500"
            )->fetchAll() ?: [];
            $enriched = $this->enrichBans($recentRows);

            $adminCounts = [];
            $countryCounts = [];
            $reasonCounts = [];
            $serverCounts = [];

            foreach ($enriched as $b) {
                $an = trim((string) ($b['admin_nick'] ?? 'Nieznany')) ?: 'Nieznany';
                if (!isset($adminCounts[$an])) {
                    $adminCounts[$an] = [
                        'admin_nick'         => $an,
                        'count'              => 0,
                        'admin_forum_member' => $b['admin_forum_member'] ?? null,
                    ];
                }
                $adminCounts[$an]['count']++;

                $cc = (string) ($b['player_country_code'] ?? 'XX');
                if (!isset($countryCounts[$cc])) {
                    $countryCounts[$cc] = [
                        'code'  => $cc,
                        'name'  => (string) ($b['country_name'] ?? 'Nieznany'),
                        'count' => 0,
                    ];
                }
                $countryCounts[$cc]['count']++;

                $rs = trim((string) ($b['ban_reason'] ?? 'Inny powód')) ?: 'Inny powód';
                $reasonCounts[$rs] = ($reasonCounts[$rs] ?? 0) + 1;

                $sn = trim((string) ($b['server_name'] ?? 'Strona WWW')) ?: 'Strona WWW';
                $serverCounts[$sn] = ($serverCounts[$sn] ?? 0) + 1;
            }

            usort($adminCounts, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
            usort($countryCounts, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);
            arsort($reasonCounts);
            arsort($serverCounts);

            $topReasons = [];
            foreach (array_slice($reasonCounts, 0, 8, true) as $reason => $cnt) {
                $topReasons[] = ['reason' => $reason, 'count' => $cnt];
            }
            $byServer = [];
            foreach (array_slice($serverCounts, 0, 10, true) as $srv => $cnt) {
                $byServer[] = ['server_name' => $srv, 'count' => $cnt];
            }

            return [
                'top_admins'    => array_slice(array_values($adminCounts), 0, 8),
                'top_countries' => array_slice(array_values($countryCounts), 0, 8),
                'top_reasons'   => $topReasons,
                'by_server'     => $byServer,
            ];
        } catch (PDOException) {
            return $empty;
        }
    }
}
