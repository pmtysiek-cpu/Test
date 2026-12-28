<?php

declare(strict_types=1);

namespace VeloForum\Service;

use PDO;

/**
 * Obsługuje uwierzytelnianie użytkowników z zachowaniem 100% zgodności haseł
 * zmigrowanych z Invision Community 5 / IPS 4 ($2y$ bcrypt) oraz starszych IPS 3 (MD5+salt).
 * Zawiera ochronę przed brute-force oraz cichy rehash do PASSWORD_ARGON2ID.
 */
final class AuthService
{
    private const DEFAULT_MAX_LOGIN_ATTEMPTS = 5;
    private const DEFAULT_LOCKOUT_MINUTES = 15;
    private const DUMMY_BCRYPT = '$2y$10$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';

    /** @var array{max_attempts: int, lockout_seconds: int, lockout_minutes: int}|null */
    private ?array $authPolicyCache = null;

    private ?string $lastLoginErrorCode = null;
    private ?string $lastUnverifiedEmail = null;

    public function __construct(private readonly PDO $db)
    {
    }

    public function lastLoginErrorCode(): ?string
    {
        return $this->lastLoginErrorCode;
    }

    public function lastUnverifiedEmail(): ?string
    {
        return $this->lastUnverifiedEmail;
    }

    /**
     * Pobiera konfigurowalne z ACP limity logowania (vf_settings).
     *
     * @return array{max_attempts: int, lockout_seconds: int, lockout_minutes: int}
     */
    public function loginPolicy(): array
    {
        if ($this->authPolicyCache !== null) {
            return $this->authPolicyCache;
        }
        $maxAttempts = self::DEFAULT_MAX_LOGIN_ATTEMPTS;
        $lockoutMinutes = self::DEFAULT_LOCKOUT_MINUTES;
        try {
            $stmt = $this->db->query(
                "SELECT setting_key, setting_value FROM vf_settings WHERE setting_key IN ('auth_max_login_attempts', 'auth_lockout_minutes')"
            );
            foreach ($stmt->fetchAll() as $row) {
                if ($row['setting_key'] === 'auth_max_login_attempts') {
                    $maxAttempts = max(3, min(20, (int) $row['setting_value']));
                } elseif ($row['setting_key'] === 'auth_lockout_minutes') {
                    $lockoutMinutes = max(1, min(120, (int) $row['setting_value']));
                }
            }
        } catch (\Throwable) {
            // Domyślne wartości bezpieczeństwa
        }
        return $this->authPolicyCache = [
            'max_attempts'    => $maxAttempts,
            'lockout_minutes' => $lockoutMinutes,
            'lockout_seconds' => $lockoutMinutes * 60,
        ];
    }

    public function clientIp(): string
    {
        $raw = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($raw !== '' && filter_var($raw, FILTER_VALIDATE_IP) !== false) {
            return $raw;
        }
        return '0.0.0.0';
    }

    /**
     * Sprawdza, czy adres IP posiada aktywną blokadę w tabeli vf_ip_bans.
     *
     * @return array<string, mixed>|null
     */
    public function isIpBanned(?string $ip = null): ?array
    {
        $targetIp = $ip ?? $this->clientIp();
        if ($targetIp === '' || $targetIp === '0.0.0.0') {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id, ip_address, reason, expires_at
                 FROM vf_ip_bans
                 WHERE ip_address = :ip AND (expires_at IS NULL OR expires_at > :now)
                 LIMIT 1'
            );
            $stmt->execute(['ip' => $targetIp, 'now' => time()]);
            $row = $stmt->fetch();
            return is_array($row) ? $row : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function logSecurityEvent(
        string $eventType,
        ?int $memberId,
        string $username,
        string $details,
        ?string $overrideIp = null
    ): void {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_security_logs (event_type, member_id, username, ip_address, user_agent, details, created_at)
                 VALUES (:etype, :mid, :uname, :ip, :ua, :details, :now)'
            );
            $stmt->execute([
                'etype'   => mb_substr(trim($eventType), 0, 32),
                'mid'     => $memberId,
                'uname'   => mb_substr(trim($username) !== '' ? trim($username) : 'Gość', 0, 120),
                'ip'      => mb_substr($overrideIp ?? $this->clientIp(), 0, 45),
                'ua'      => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
                'details' => mb_substr(trim($details), 0, 250),
                'now'     => time(),
            ]);
        } catch (\Throwable) {
            // Nie przerywamy żądania jeśli tabela logów nie jest jeszcze gotowa
        }
    }

    /**
     * Rejestruje adres IP w historii konta (vf_member_ip_history) z licznikiem użyć i User-Agentem.
     */
    public function recordMemberIpHistory(int $memberId, string $ip, string $eventType = 'login'): void
    {
        if ($memberId <= 0 || $ip === '' || $ip === '0.0.0.0') {
            return;
        }
        $safeType = in_array($eventType, ['register', 'login', 'post', 'session'], true) ? $eventType : 'login';
        $ua = mb_substr(trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? '')), 0, 250);
        $now = time();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_member_ip_history
                 (member_id, ip_address, event_type, user_agent, seen_count, first_seen_at, last_seen_at)
                 VALUES (:mid, :ip, :etype, :ua, 1, :first_at, :last_at)
                 ON DUPLICATE KEY UPDATE
                   seen_count = seen_count + 1,
                   last_seen_at = VALUES(last_seen_at),
                   user_agent = IF(VALUES(user_agent) <> "", VALUES(user_agent), user_agent)'
            );
            $stmt->execute([
                'mid'      => $memberId,
                'ip'       => mb_substr($ip, 0, 45),
                'etype'    => $safeType,
                'ua'       => $ua,
                'first_at' => $now,
                'last_at'  => $now,
            ]);
        } catch (\Throwable) {
            // Bezpieczny fallback jeśli tabela historii IP nie istnieje
        }
    }

    private function rateLimitKey(string $loginOrEmail = ''): string
    {
        $ip = $this->clientIp();
        $normLogin = mb_strtolower(trim($loginOrEmail));
        return 'login:' . hash('sha256', $ip . '|' . $normLogin);
    }

    private function accountRateLimitKey(string $loginOrEmail): string
    {
        $normLogin = mb_strtolower(trim($loginOrEmail));
        return 'login_acct:' . hash('sha256', $normLogin);
    }

    private function memberIdRateLimitKey(int $memberId): string
    {
        return 'login_uid:' . $memberId;
    }

    /**
     * Lekkie sprawdzenie identyfikatora konta na potrzeby spójnego limitu prób (login i e-mail dzielą jeden licznik).
     *
     * @return array{id: int, username: string, email: string}|null
     */
    private function resolveMemberRateIdentity(string $loginOrEmail): ?array
    {
        $trimmed = trim($loginOrEmail);
        if ($trimmed === '') {
            return null;
        }
        try {
            $stmt = $this->db->prepare(
                'SELECT id, username, email FROM vf_members WHERE username = :login OR email = :email LIMIT 1'
            );
            $stmt->execute([
                'login' => $trimmed,
                'email' => mb_strtolower($trimmed),
            ]);
            $row = $stmt->fetch();
            if (!$row) {
                return null;
            }
            return [
                'id'       => (int) $row['id'],
                'username' => (string) ($row['username'] ?? ''),
                'email'    => (string) ($row['email'] ?? ''),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Buduje zestaw kluczy limitu: samo IP, para (IP + login) oraz samo konto (niezależnie od IP).
     *
     * @param array<string, mixed>|null $member
     * @return list<string>
     */
    private function rateLimitKeys(string $loginOrEmail = '', ?array $member = null, bool $forClear = false): array
    {
        $keys = [$this->rateLimitKey('')];
        $normLogin = mb_strtolower(trim($loginOrEmail));

        if ($normLogin !== '') {
            $keys[] = $this->rateLimitKey($normLogin);
            $keys[] = $this->accountRateLimitKey($normLogin);
        }

        $resolved = $member;
        if ($resolved === null && $normLogin !== '') {
            $resolved = $this->resolveMemberRateIdentity($normLogin);
        }

        if ($resolved !== null && !empty($resolved['id'])) {
            $keys[] = $this->memberIdRateLimitKey((int) $resolved['id']);
            if ($forClear) {
                $uname = mb_strtolower(trim((string) ($resolved['username'] ?? '')));
                $email = mb_strtolower(trim((string) ($resolved['email'] ?? '')));
                if ($uname !== '') {
                    $keys[] = $this->rateLimitKey($uname);
                    $keys[] = $this->accountRateLimitKey($uname);
                }
                if ($email !== '') {
                    $keys[] = $this->rateLimitKey($email);
                    $keys[] = $this->accountRateLimitKey($email);
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * Zwraca bieżący stan limitu prób logowania dla IP, pary (IP + login) oraz samego konta.
     *
     * @param array<string, mixed>|null $member
     * @return array{limited: bool, attempts: int, max: int, remaining: int, retry_after_sec: int, lockout_minutes: int}
     */
    public function getLoginAttemptStatus(string $loginOrEmail = '', ?array $member = null): array
    {
        $policy = $this->loginPolicy();
        $max = $policy['max_attempts'];
        $windowSec = $policy['lockout_seconds'];
        $now = time();

        $attempts = $_SESSION['_vf_login_attempts'] ?? [];
        $cutoff = $now - $windowSec;
        $recent = array_values(array_filter($attempts, static fn (int $ts): bool => $ts >= $cutoff));
        $_SESSION['_vf_login_attempts'] = $recent;

        $count = count($recent);
        $retryAfter = 0;
        if ($count >= $max && $recent !== []) {
            $retryAfter = max(1, ($recent[0] + $windowSec) - $now);
        }

        try {
            $keys = $this->rateLimitKeys($loginOrEmail, $member, false);
            $stmt = $this->db->prepare('SELECT attempts, reset_at FROM vf_rate_limits WHERE rate_key = :rk LIMIT 1');
            foreach ($keys as $rk) {
                $stmt->execute(['rk' => $rk]);
                $row = $stmt->fetch();
                if ($row && (int) $row['reset_at'] > $now) {
                    $dbAttempts = (int) $row['attempts'];
                    if ($dbAttempts > $count) {
                        $count = $dbAttempts;
                    }
                    if ($dbAttempts >= $max) {
                        $retryAfter = max($retryAfter, (int) $row['reset_at'] - $now);
                    }
                }
            }
        } catch (\Throwable) {
            // Fallback do licznika sesyjnego
        }

        $limited = $count >= $max;
        return [
            'limited'         => $limited,
            'attempts'        => $count,
            'max'             => $max,
            'remaining'       => max(0, $max - $count),
            'retry_after_sec' => $limited ? max(1, $retryAfter) : 0,
            'lockout_minutes' => $policy['lockout_minutes'],
        ];
    }

    public function isRateLimited(string $loginOrEmail = ''): bool
    {
        return $this->getLoginAttemptStatus($loginOrEmail)['limited'];
    }

    /**
     * @param array<string, mixed>|null $member
     */
    private function recordFailedAttempt(string $loginOrEmail, ?array $member = null): void
    {
        $policy = $this->loginPolicy();
        $_SESSION['_vf_login_attempts'][] = time();
        try {
            $now = time();
            $resetAt = $now + $policy['lockout_seconds'];
            $upsert = $this->db->prepare(
                'INSERT INTO vf_rate_limits (rate_key, attempts, reset_at)
                 VALUES (:rk, 1, :reset)
                 ON DUPLICATE KEY UPDATE
                   attempts = IF(reset_at <= :now, 1, attempts + 1),
                   reset_at = IF(reset_at <= :now2, :reset2, reset_at)'
            );
            foreach ($this->rateLimitKeys($loginOrEmail, $member, false) as $rk) {
                $upsert->execute([
                    'rk'     => $rk,
                    'reset'  => $resetAt,
                    'now'    => $now,
                    'now2'   => $now,
                    'reset2' => $resetAt,
                ]);
            }
        } catch (\Throwable) {
            // Ignorujemy brak tabeli
        }
    }

    /**
     * @param array<string, mixed>|null $member
     */
    private function clearRateLimit(string $loginOrEmail, ?array $member = null): void
    {
        unset($_SESSION['_vf_login_attempts']);
        try {
            $keys = $this->rateLimitKeys($loginOrEmail, $member, true);
            $placeholders = [];
            $params = ['now' => time()];
            foreach ($keys as $idx => $rk) {
                $ph = ':k' . $idx;
                $placeholders[] = $ph;
                $params['k' . $idx] = $rk;
            }
            $sql = 'DELETE FROM vf_rate_limits WHERE rate_key IN (' . implode(', ', $placeholders) . ') OR reset_at < :now';
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
        } catch (\Throwable) {
            // Ignorujemy
        }
    }

    public function attemptLogin(string $loginOrEmail, string $plainPassword): ?array
    {
        $this->lastLoginErrorCode = null;
        $this->lastUnverifiedEmail = null;

        $ip = $this->clientIp();
        if ($this->isIpBanned($ip) !== null) {
            $this->logSecurityEvent('ip_blocked', null, $loginOrEmail ?: 'Gość', 'Zablokowana próba logowania z zbanowanego IP.', $ip);
            return null;
        }
        if ($this->isRateLimited($loginOrEmail)) {
            $this->logSecurityEvent('login_fail', null, $loginOrEmail ?: 'Gość', 'Odrzucono logowanie — aktywna blokada brute-force (IP/konto).', $ip);
            return null;
        }

        $stmt = $this->db->prepare(
            'SELECT m.*, g.name AS group_name, g.color_hex, g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                    g.is_admin, g.is_moderator, g.can_post
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.username = :login OR m.email = :email
             LIMIT 1'
        );
        $stmt->execute([
            'login' => trim($loginOrEmail),
            'email' => mb_strtolower(trim($loginOrEmail)),
        ]);
        $member = $stmt->fetch();

        if (!$member) {
            // Stały czas odpowiedzi (ochrona przed wykrywaniem istniejących loginów)
            password_verify($plainPassword, self::DUMMY_BCRYPT);
            $this->recordFailedAttempt($loginOrEmail, null);
            $this->logSecurityEvent('login_fail', null, $loginOrEmail ?: 'Gość', 'Nieudana próba logowania (nieznane konto).', $ip);
            return null;
        }

        if ((int) $member['is_banned'] === 1 || !$this->verifyMemberPassword($plainPassword, $member)) {
            $this->recordFailedAttempt($loginOrEmail, $member);
            $reason = (int) $member['is_banned'] === 1 ? 'Konto zablokowane.' : 'Nieprawidłowe hasło.';
            $this->logSecurityEvent('login_fail', (int) $member['id'], (string) $member['username'], 'Nieudane logowanie: ' . $reason, $ip);
            return null;
        }

        if ((int) ($member['email_verified'] ?? 1) !== 1) {
            $this->lastLoginErrorCode = 'email_unverified';
            $this->lastUnverifiedEmail = (string) ($member['email'] ?? '');
            $this->logSecurityEvent(
                'login_fail',
                (int) $member['id'],
                (string) $member['username'],
                'Zablokowano logowanie: adres e-mail nie został jeszcze potwierdzony.',
                $ip
            );
            return null;
        }

        $this->clearRateLimit($loginOrEmail, $member);
        $this->upgradeHashIfNeeded((int) $member['id'], $plainPassword, $member);

        try {
            $this->db->prepare(
                'UPDATE vf_members
                 SET last_activity_at = :now,
                     last_ip = :ip,
                     registration_ip = COALESCE(registration_ip, :ip2),
                     login_count = login_count + 1
                 WHERE id = :id'
            )->execute([
                'now' => time(),
                'ip'  => $ip,
                'ip2' => $ip,
                'id'  => (int) $member['id'],
            ]);
        } catch (\Throwable) {
            $this->db->prepare('UPDATE vf_members SET last_activity_at = :now WHERE id = :id')
                ->execute(['now' => time(), 'id' => (int) $member['id']]);
        }

        $member = $this->enrichMemberGroups($member);
        session_regenerate_id(false);
        \VeloForum\Core\Csrf::regenerate();
        $_SESSION['vf_member_id'] = (int) $member['id'];
        $_SESSION['_vf_last_ping'] = time();
        $_SESSION['_vf_ua_hash'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $this->issueRememberCookie((int) $member['id']);

        $this->recordMemberIpHistory((int) $member['id'], $ip, 'login');
        $this->logSecurityEvent('login_ok', (int) $member['id'], (string) $member['username'], 'Pomyślne uwierzytelnienie sesji.', $ip);

        return $member;
    }

    /**
     * @return array{ok: bool, member_id?: int, requires_verification?: bool, verify_token?: string, error?: string}
     */
    public function register(
        string $username,
        string $email,
        string $plainPassword,
        bool $requireEmailVerification = false,
        int $expiryHours = 24
    ): array {
        $ip = $this->clientIp();
        if ($this->isIpBanned($ip) !== null) {
            $this->logSecurityEvent('ip_blocked', null, $username ?: 'Gość', 'Zablokowana próba rejestracji z zbanowanego IP.', $ip);
            return ['ok' => false, 'error' => 'Rejestracja z tego adresu IP została zablokowana przez administrację.'];
        }

        $cleanUser = trim(HtmlSanitizer::stripBidiAndControlChars($username));
        $cleanEmail = mb_strtolower(trim($email));

        $existsStmt = $this->db->prepare(
            'SELECT id FROM vf_members WHERE username = :u OR email = :e LIMIT 1'
        );
        $existsStmt->execute(['u' => $cleanUser, 'e' => $cleanEmail]);
        if ($existsStmt->fetch()) {
            return ['ok' => false, 'error' => 'Użytkownik o takiej nazwie lub adresie e-mail już istnieje.'];
        }

        $useArgon = defined('PASSWORD_ARGON2ID');
        $hash = $useArgon
            ? password_hash($plainPassword, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 4,
                'threads'     => 1,
            ])
            : password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $slug = $this->slugify($cleanUser);
        $now = time();
        $safeHours = max(1, min(168, $expiryHours));
        $rawToken = $requireEmailVerification ? bin2hex(random_bytes(32)) : null;
        $tokenHash = $rawToken !== null ? hash('sha256', $rawToken) : null;
        $expiresAt = $rawToken !== null ? $now + ($safeHours * 3600) : null;

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_members
                 (username, slug, email, password_hash, legacy_algo, primary_group_id, joined_at, last_activity_at, registration_ip, last_ip, login_count, email_verified, email_verify_token_hash, email_verify_expires_at, email_verified_at)
                 VALUES (:username, :slug, :email, :hash, :algo, 3, :joined, :activity, :reg_ip, :last_ip, :logins, :verified, :token_hash, :expires_at, :verified_at)'
            );
            $stmt->execute([
                'username'    => $cleanUser,
                'slug'        => $slug,
                'email'       => $cleanEmail,
                'hash'        => $hash,
                'algo'        => $useArgon ? 'argon2id' : 'bcrypt',
                'joined'      => $now,
                'activity'    => $now,
                'reg_ip'      => $ip,
                'last_ip'     => $ip,
                'logins'      => $requireEmailVerification ? 0 : 1,
                'verified'    => $requireEmailVerification ? 0 : 1,
                'token_hash'  => $tokenHash,
                'expires_at'  => $expiresAt,
                'verified_at' => $requireEmailVerification ? null : $now,
            ]);
        } catch (\Throwable) {
            $stmt = $this->db->prepare(
                'INSERT INTO vf_members
                 (username, slug, email, password_hash, legacy_algo, primary_group_id, joined_at, last_activity_at)
                 VALUES (:username, :slug, :email, :hash, :algo, 3, :joined, :activity)'
            );
            $stmt->execute([
                'username' => $cleanUser,
                'slug'     => $slug,
                'email'    => $cleanEmail,
                'hash'     => $hash,
                'algo'     => $useArgon ? 'argon2id' : 'bcrypt',
                'joined'   => $now,
                'activity' => $now,
            ]);
            $requireEmailVerification = false;
            $rawToken = null;
        }

        $newId = (int) $this->db->lastInsertId();
        $this->recordMemberIpHistory($newId, $ip, 'register');
        $this->logSecurityEvent(
            'login_ok',
            $newId,
            $cleanUser,
            $requireEmailVerification
                ? 'Utworzono konto — oczekuje na potwierdzenie adresu e-mail.'
                : 'Utworzono nowe konto użytkownika.',
            $ip
        );

        $res = [
            'ok'                    => true,
            'member_id'             => $newId,
            'requires_verification' => $requireEmailVerification,
        ];
        if ($rawToken !== null) {
            $res['verify_token'] = $rawToken;
        }
        return $res;
    }

    /**
     * Weryfikuje jednorazowy token z linku e-mail i odblokowuje pełny dostęp do konta.
     *
     * @return array{ok: bool, username?: string, error?: string}
     */
    public function verifyEmailToken(string $rawToken): array
    {
        $clean = trim($rawToken);
        if ($clean === '' || !preg_match('/^[a-f0-9]{32,128}$/i', $clean)) {
            return ['ok' => false, 'error' => 'Link aktywacyjny jest nieprawidłowy lub niekompletny.'];
        }

        $tokenHash = hash('sha256', $clean);
        $stmt = $this->db->prepare(
            'SELECT id, username, email_verified, email_verify_token_hash, email_verify_expires_at, is_banned
             FROM vf_members
             WHERE email_verify_token_hash = :hash
             LIMIT 1'
        );
        $stmt->execute(['hash' => $tokenHash]);
        $member = $stmt->fetch();

        if (
            !$member
            || empty($member['email_verify_token_hash'])
            || !hash_equals((string) $member['email_verify_token_hash'], $tokenHash)
        ) {
            return ['ok' => false, 'error' => 'Link aktywacyjny jest nieprawidłowy lub został już wcześniej wykorzystany.'];
        }

        if ((int) ($member['is_banned'] ?? 0) === 1) {
            return ['ok' => false, 'error' => 'To konto zostało zablokowane przez administrację.'];
        }

        if ((int) ($member['email_verified'] ?? 0) === 1) {
            return ['ok' => true, 'username' => (string) $member['username']];
        }

        $expiresAt = (int) ($member['email_verify_expires_at'] ?? 0);
        if ($expiresAt > 0 && $expiresAt < time()) {
            return ['ok' => false, 'error' => 'Link aktywacyjny wygasł. Wyślij nową wiadomość z linkiem poniżej.'];
        }

        $now = time();
        $this->db->prepare(
            'UPDATE vf_members
             SET email_verified = 1,
                 email_verify_token_hash = NULL,
                 email_verify_expires_at = NULL,
                 email_verified_at = :now
             WHERE id = :id'
        )->execute([
            'now' => $now,
            'id'  => (int) $member['id'],
        ]);

        $this->logSecurityEvent(
            'login_ok',
            (int) $member['id'],
            (string) $member['username'],
            'Potwierdzono adres e-mail — pełna rejestracja aktywowana.'
        );

        return ['ok' => true, 'username' => (string) $member['username']];
    }

    /**
     * Generuje nowy token aktywacyjny dla niezweryfikowanego konta (z limitem 60s).
     *
     * @return array{ok: bool, username?: string, email?: string, verify_token?: string, retry_after_sec?: int, error?: string}
     */
    public function resendVerificationToken(string $emailOrLogin, int $expiryHours = 24): array
    {
        $clean = trim($emailOrLogin);
        if ($clean === '') {
            return ['ok' => false, 'error' => 'Podaj adres e-mail lub nazwę użytkownika.'];
        }

        $now = time();
        $rateKey = 'resend_verify:' . hash('sha256', $this->clientIp() . '|' . mb_strtolower($clean));
        try {
            $rlStmt = $this->db->prepare('SELECT reset_at FROM vf_rate_limits WHERE rate_key = :rk LIMIT 1');
            $rlStmt->execute(['rk' => $rateKey]);
            $rlRow = $rlStmt->fetch();
            if ($rlRow && (int) $rlRow['reset_at'] > $now) {
                $wait = max(1, (int) $rlRow['reset_at'] - $now);
                return [
                    'ok'              => false,
                    'retry_after_sec' => $wait,
                    'error'           => "Odczekaj jeszcze {$wait} sek. przed ponowną wysyłką wiadomości aktywacyjnej.",
                ];
            }
        } catch (\Throwable) {
            // Ignorujemy brak tabeli limitów
        }

        $stmt = $this->db->prepare(
            'SELECT id, username, email, email_verified, is_banned
             FROM vf_members
             WHERE (email = :email OR username = :username)
             LIMIT 1'
        );
        $stmt->execute([
            'email'    => mb_strtolower($clean),
            'username' => $clean,
        ]);
        $member = $stmt->fetch();

        // Zapisujemy cooldown nawet jeśli konto nie istnieje (ochrona przed enumeracją / spamem)
        try {
            $this->db->prepare(
                'INSERT INTO vf_rate_limits (rate_key, attempts, reset_at)
                 VALUES (:rk, 1, :reset)
                 ON DUPLICATE KEY UPDATE attempts = 1, reset_at = :reset2'
            )->execute([
                'rk'     => $rateKey,
                'reset'  => $now + 60,
                'reset2' => $now + 60,
            ]);
        } catch (\Throwable) {
            // Ignorujemy
        }

        if (!$member || (int) ($member['is_banned'] ?? 0) === 1 || (int) ($member['email_verified'] ?? 1) === 1) {
            return ['ok' => false, 'error' => 'Jeśli konto istnieje i oczekuje na aktywację, wysłano nową wiadomość e-mail.'];
        }

        $safeHours = max(1, min(168, $expiryHours));
        $rawToken = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = $now + ($safeHours * 3600);

        $this->db->prepare(
            'UPDATE vf_members
             SET email_verify_token_hash = :hash,
                 email_verify_expires_at = :exp
             WHERE id = :id'
        )->execute([
            'hash' => $tokenHash,
            'exp'  => $expiresAt,
            'id'   => (int) $member['id'],
        ]);

        return [
            'ok'           => true,
            'username'     => (string) $member['username'],
            'email'        => (string) $member['email'],
            'verify_token' => $rawToken,
        ];
    }

    public function manuallyVerifyMember(int $memberId): bool
    {
        if ($memberId <= 0) {
            return false;
        }
        $stmt = $this->db->prepare(
            'UPDATE vf_members
             SET email_verified = 1,
                 email_verify_token_hash = NULL,
                 email_verify_expires_at = NULL,
                 email_verified_at = :now
             WHERE id = :id'
        );
        $stmt->execute(['now' => time(), 'id' => $memberId]);
        return $stmt->rowCount() > 0;
    }

    public function currentMember(): ?array
    {
        $id = $_SESSION['vf_member_id'] ?? null;
        if (!is_int($id) || $id <= 0) {
            $restoredId = $this->restoreSessionFromRememberCookie();
            if ($restoredId === null) {
                return null;
            }
            $id = $restoredId;
        }

        $stmt = $this->db->prepare(
            'SELECT m.*, g.name AS group_name, g.color_hex, g.prefix_html AS group_prefix, g.suffix_html AS group_suffix,
                    g.is_admin, g.is_moderator, g.can_post
             FROM vf_members m
             INNER JOIN vf_groups g ON g.id = m.primary_group_id
             WHERE m.id = :id AND m.is_banned = 0
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $member = $stmt->fetch();

        if (!$member) {
            return null;
        }

        if ((int) ($member['email_verified'] ?? 1) !== 1) {
            $this->logout();
            return null;
        }

        $currentUaHash = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $storedUaHash = (string) ($_SESSION['_vf_ua_hash'] ?? '');
        if ($storedUaHash !== '' && !hash_equals($storedUaHash, $currentUaHash)) {
            $_SESSION['_vf_ua_hash'] = $currentUaHash;
        } elseif ($storedUaHash === '') {
            $_SESSION['_vf_ua_hash'] = $currentUaHash;
        }

        $now = time();
        $ip = $this->clientIp();
        if ($this->isIpBanned($ip) !== null) {
            $this->logSecurityEvent('ip_blocked', (int) $member['id'], (string) $member['username'], 'Unieważniono aktywną sesję — adres IP znajduje się na liście blokad.', $ip);
            $this->logout();
            return null;
        }

        $lastPing = (int) ($_SESSION['_vf_last_ping'] ?? 0);
        if ($lastPing > 0 && ($now - $lastPing) > 2592000) {
            $this->logout();
            return null;
        }

        if (($now - $lastPing) >= 60) {
            $prevIp = trim((string) ($member['last_ip'] ?? ''));
            try {
                $this->db->prepare('UPDATE vf_members SET last_activity_at = :now, last_ip = :ip WHERE id = :id')
                    ->execute(['now' => $now, 'ip' => $ip, 'id' => (int) $member['id']]);
            } catch (\Throwable) {
                try {
                    $this->db->prepare('UPDATE vf_members SET last_activity_at = :now WHERE id = :id')
                        ->execute(['now' => $now, 'id' => (int) $member['id']]);
                } catch (\Throwable) {
                    // Ignorujemy błąd zapisu aktywności
                }
            }
            if ($prevIp === '' || $prevIp !== $ip) {
                $this->recordMemberIpHistory((int) $member['id'], $ip, 'session');
            }
            $_SESSION['_vf_last_ping'] = $now;
            $member['last_activity_at'] = $now;
            $member['last_ip'] = $ip;
        }

        return $this->enrichMemberGroups($member);
    }

    private function enrichMemberGroups(array $member): array
    {
        $ids = [(int) ($member['primary_group_id'] ?? 3)];
        $rawSec = $member['secondary_group_ids'] ?? '[]';
        $sec = is_array($rawSec) ? $rawSec : json_decode((string) $rawSec, true);
        if (is_array($sec)) {
            foreach ($sec as $gid) {
                $id = (int) $gid;
                if ($id > 0) {
                    $ids[] = $id;
                }
            }
        }
        $ids = array_values(array_unique($ids));
        $member['all_group_ids'] = $ids;

        if ($ids !== []) {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $gStmt = $this->db->prepare(
                "SELECT is_admin, is_moderator, can_post,
                        COALESCE(can_set_profile_cover, 0) AS can_set_profile_cover,
                        COALESCE(can_set_profile_music, 0) AS can_set_profile_music,
                        COALESCE(can_use_chat, 1) AS can_use_chat,
                        COALESCE(can_moderate_chat, 0) AS can_moderate_chat
                 FROM vf_groups WHERE id IN ({$placeholders})"
            );
            $gStmt->execute($ids);
            $member['can_set_profile_cover'] = $member['can_set_profile_cover'] ?? 0;
            $member['can_set_profile_music'] = $member['can_set_profile_music'] ?? 0;
            $member['can_use_chat'] = $member['can_use_chat'] ?? 0;
            $member['can_moderate_chat'] = $member['can_moderate_chat'] ?? 0;
            foreach ($gStmt->fetchAll() as $g) {
                if ((int) ($g['is_admin'] ?? 0) === 1) {
                    $member['is_admin'] = 1;
                    $member['can_set_profile_cover'] = 1;
                    $member['can_set_profile_music'] = 1;
                    $member['can_use_chat'] = 1;
                    $member['can_moderate_chat'] = 1;
                }
                if ((int) ($g['is_moderator'] ?? 0) === 1) {
                    $member['is_moderator'] = 1;
                    $member['can_moderate_chat'] = 1;
                }
                if ((int) ($g['can_post'] ?? 0) === 1) {
                    $member['can_post'] = 1;
                }
                if ((int) ($g['can_set_profile_cover'] ?? 0) === 1) {
                    $member['can_set_profile_cover'] = 1;
                }
                if ((int) ($g['can_set_profile_music'] ?? 0) === 1) {
                    $member['can_set_profile_music'] = 1;
                }
                if ((int) ($g['can_use_chat'] ?? 0) === 1) {
                    $member['can_use_chat'] = 1;
                }
                if ((int) ($g['can_moderate_chat'] ?? 0) === 1) {
                    $member['can_moderate_chat'] = 1;
                }
            }
        }

        return $member;
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        $this->clearRememberCookie();
        session_destroy();
    }

    private function isHttpsRequest(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    public function issueRememberCookie(int $memberId): void
    {
        if ($memberId <= 0 || headers_sent()) {
            return;
        }
        try {
            $selector = bin2hex(random_bytes(8));
            $validator = bin2hex(random_bytes(32));
            $validatorHash = hash('sha256', $validator);
            $now = time();
            $expiresAt = $now + 7776000; // 90 dni

            $this->db->prepare('DELETE FROM vf_remember_tokens WHERE expires_at < :now')->execute(['now' => $now]);
            $this->db->prepare(
                'INSERT INTO vf_remember_tokens (member_id, selector, validator_hash, expires_at, created_at)
                 VALUES (:mid, :sel, :vhash, :exp, :now)'
            )->execute([
                'mid'   => $memberId,
                'sel'   => $selector,
                'vhash' => $validatorHash,
                'exp'   => $expiresAt,
                'now'   => $now,
            ]);

            @setcookie('vf_remember', $selector . ':' . $validator, [
                'expires'  => $expiresAt,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $this->isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } catch (\Throwable) {
            // Nie przerywamy logowania jeśli tabela tokenów nie istnieje
        }
    }

    private function restoreSessionFromRememberCookie(): ?int
    {
        $raw = trim((string) ($_COOKIE['vf_remember'] ?? ''));
        if ($raw === '' || preg_match('/^([a-f0-9]{16}):([a-f0-9]{64})$/i', $raw, $m) !== 1) {
            return null;
        }
        $selector = strtolower($m[1]);
        $validator = strtolower($m[2]);

        try {
            $stmt = $this->db->prepare(
                'SELECT id, member_id, validator_hash, expires_at
                 FROM vf_remember_tokens
                 WHERE selector = :sel
                 LIMIT 1'
            );
            $stmt->execute(['sel' => $selector]);
            $row = $stmt->fetch();
            $now = time();
            if (!$row || (int) ($row['expires_at'] ?? 0) < $now) {
                $this->clearRememberCookie();
                return null;
            }

            $expectedHash = (string) ($row['validator_hash'] ?? '');
            $actualHash = hash('sha256', $validator);
            if ($expectedHash === '' || !hash_equals($expectedHash, $actualHash)) {
                $this->clearRememberCookie();
                return null;
            }

            $memberId = (int) ($row['member_id'] ?? 0);
            if ($memberId <= 0) {
                return null;
            }

            $ip = $this->clientIp();
            if ($this->isIpBanned($ip) !== null) {
                return null;
            }

            $_SESSION['vf_member_id'] = $memberId;
            $_SESSION['_vf_last_ping'] = $now;
            $_SESSION['_vf_ua_hash'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

            // Przedłużamy ważność tokenu (sliding 90 dni) bez usuwania selector-a w trakcie współbieżnych żądań
            $newExp = $now + 7776000;
            if (((int) $row['expires_at'] - $now) < 6912000) {
                $this->db->prepare('UPDATE vf_remember_tokens SET expires_at = :exp WHERE id = :id')
                    ->execute(['exp' => $newExp, 'id' => (int) $row['id']]);
                if (!headers_sent()) {
                    @setcookie('vf_remember', $selector . ':' . $validator, [
                        'expires'  => $newExp,
                        'path'     => '/',
                        'domain'   => '',
                        'secure'   => $this->isHttpsRequest(),
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }
            }

            return $memberId;
        } catch (\Throwable) {
            return null;
        }
    }

    private function clearRememberCookie(): void
    {
        $raw = trim((string) ($_COOKIE['vf_remember'] ?? ''));
        if ($raw !== '' && preg_match('/^([a-f0-9]{16}):/i', $raw, $m) === 1) {
            try {
                $this->db->prepare('DELETE FROM vf_remember_tokens WHERE selector = :sel')
                    ->execute(['sel' => strtolower($m[1])]);
            } catch (\Throwable) {
                // Ignorujemy błąd usuwania tokenu
            }
        }
        unset($_COOKIE['vf_remember']);
        if (!headers_sent()) {
            @setcookie('vf_remember', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $this->isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }
    }

    private function verifyMemberPassword(string $plainPassword, array $member): bool
    {
        $storedHash = (string) $member['password_hash'];
        $algo = (string) ($member['legacy_algo'] ?? 'bcrypt');

        if ($algo === 'bcrypt' || $algo === 'argon2id' || str_starts_with($storedHash, '$2')) {
            return password_verify($plainPassword, $storedHash);
        }

        if ($algo === 'ips3_md5') {
            $salt = (string) ($member['legacy_salt'] ?? '');
            $expected = md5(md5($salt) . md5($plainPassword));
            return hash_equals($storedHash, $expected);
        }

        return false;
    }

    private function upgradeHashIfNeeded(int $memberId, string $plainPassword, array $member): void
    {
        $storedHash = (string) $member['password_hash'];
        $useArgon = defined('PASSWORD_ARGON2ID');
        $targetAlgo = $useArgon ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        $needsUpgrade = ($member['legacy_algo'] ?? '') === 'ips3_md5'
            || password_needs_rehash($storedHash, $targetAlgo);

        if (!$needsUpgrade) {
            return;
        }

        $newHash = $useArgon
            ? password_hash($plainPassword, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost'   => 4,
                'threads'     => 1,
            ])
            : password_hash($plainPassword, PASSWORD_BCRYPT, ['cost' => 12]);

        $this->db->prepare(
            'UPDATE vf_members
             SET password_hash = :hash, legacy_salt = NULL, legacy_algo = :algo
             WHERE id = :id'
        )->execute([
            'hash' => $newHash,
            'algo' => $useArgon ? 'argon2id' : 'bcrypt',
            'id'   => $memberId,
        ]);
    }

    private function slugify(string $text): string
    {
        $slug = mb_strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?? 'user';
        return trim($slug, '-') ?: 'user';
    }
}
