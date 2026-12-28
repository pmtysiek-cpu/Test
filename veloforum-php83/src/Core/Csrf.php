<?php

declare(strict_types=1);

namespace VeloForum\Core;

final class Csrf
{
    private const SESSION_KEY = '_vf_csrf_token';
    private const PREV_KEY = '_vf_csrf_prev_token';
    private const PREV_EXP_KEY = '_vf_csrf_prev_exp';
    private const GRACE_SECONDS = 180;

    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function regenerate(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $old = (string) ($_SESSION[self::SESSION_KEY] ?? '');
        if ($old !== '') {
            $_SESSION[self::PREV_KEY] = $old;
            $_SESSION[self::PREV_EXP_KEY] = time() + self::GRACE_SECONDS;
        }
        $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        return (string) $_SESSION[self::SESSION_KEY];
    }

    public static function verify(?string $submitted): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $expected = (string) ($_SESSION[self::SESSION_KEY] ?? '');
        if ($submitted === null || $submitted === '') {
            return false;
        }
        if ($expected !== '' && hash_equals($expected, $submitted)) {
            return true;
        }
        $prev = (string) ($_SESSION[self::PREV_KEY] ?? '');
        $prevExp = (int) ($_SESSION[self::PREV_EXP_KEY] ?? 0);
        if ($prev !== '' && $prevExp >= time() && hash_equals($prev, $submitted)) {
            return true;
        }
        return false;
    }

    /**
     * Weryfikuje nagłówki Fetch Metadata (Sec-Fetch-Site) oraz Origin / Referer dla żądań mutujących (POST),
     * blokując żądania cross-site i obsługując poprawnie hosty IPv4, IPv6 oraz reverse proxy.
     */
    public static function verifySameOrigin(): bool
    {
        $secFetchSite = strtolower(trim((string) ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
        if ($secFetchSite === 'cross-site') {
            return false;
        }

        $allowedHosts = [];
        foreach ([(string) ($_SERVER['HTTP_HOST'] ?? ''), (string) ($_SERVER['HTTP_X_FORWARDED_HOST'] ?? '')] as $rawHostHeader) {
            foreach (explode(',', $rawHostHeader) as $part) {
                $h = strtolower(trim($part));
                if ($h === '') {
                    continue;
                }
                $parsed = parse_url('http://' . $h, PHP_URL_HOST);
                $hostOnly = is_string($parsed) && $parsed !== ''
                    ? strtolower(trim($parsed, '[]'))
                    : strtolower(explode(':', $h)[0]);
                if ($hostOnly !== '') {
                    $allowedHosts[$hostOnly] = true;
                }
            }
        }

        if ($allowedHosts === []) {
            return true;
        }

        $origin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            $originHost = strtolower(trim((string) parse_url($origin, PHP_URL_HOST), '[]'));
            return $originHost !== '' && isset($allowedHosts[$originHost]);
        }

        $referer = trim((string) ($_SERVER['HTTP_REFERER'] ?? ''));
        if ($referer !== '') {
            $refHost = strtolower(trim((string) parse_url($referer, PHP_URL_HOST), '[]'));
            return $refHost !== '' && isset($allowedHosts[$refHost]);
        }

        return true;
    }
}
