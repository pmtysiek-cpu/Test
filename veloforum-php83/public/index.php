<?php

declare(strict_types=1);

use VeloForum\Controller\AdminController;
use VeloForum\Controller\AmxBansController;
use VeloForum\Controller\AuthController;
use VeloForum\Controller\ChatController;
use VeloForum\Controller\DonationController;
use VeloForum\Controller\ForumController;
use VeloForum\Controller\MessageController;
use VeloForum\Controller\MigratorController;
use VeloForum\Controller\ModController;
use VeloForum\Controller\NotificationController;
use VeloForum\Controller\SeoController;
use VeloForum\Controller\ServerController;
use VeloForum\Controller\StatusController;
use VeloForum\Controller\TopicController;
use VeloForum\Core\Autoloader;
use VeloForum\Core\Database;
use VeloForum\Core\DatabaseSessionHandler;
use VeloForum\Core\Router;
use VeloForum\Core\View;
use VeloForum\Repository\AchievementRepository;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\ChallengeRepository;
use VeloForum\Repository\ChatRepository;
use VeloForum\Repository\CustomEmojiRepository;
use VeloForum\Repository\DonationRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\MemberRepository;
use VeloForum\Repository\MessageRepository;
use VeloForum\Repository\ModRepository;
use VeloForum\Repository\ModTemplateRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\OnlineTimeRepository;
use VeloForum\Repository\PresenceRepository;
use VeloForum\Repository\ReactionRepository;
use VeloForum\Repository\ServerRepository;
use VeloForum\Repository\StatusRepository;
use VeloForum\Repository\TopicRepository;
use VeloForum\Service\AmxBansService;
use VeloForum\Service\AuthService;
use VeloForum\Service\CaptchaService;
use VeloForum\Service\ForumTreeService;
use VeloForum\Service\GameQService;
use VeloForum\Service\MailService;
use VeloForum\Service\MentionService;
use VeloForum\Service\PermissionService;
use VeloForum\Service\SeoService;
use VeloForum\Service\UploadService;

$root = dirname(__DIR__);
require_once $root . '/src/Core/Autoloader.php';
Autoloader::register($root . '/src');

@header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Download-Options: noopen');
header('X-Frame-Options: SAMEORIGIN');
header('X-XSS-Protection: 0');
header('Cross-Origin-Opener-Policy: same-origin-allow-popups');
header('Cross-Origin-Resource-Policy: same-origin');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Permitted-Cross-Domain-Policies: none');
header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()");
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.tailwindcss.com https://challenges.cloudflare.com https://static.cloudflareinsights.com https://www.google.com https://www.gstatic.com https://js.hcaptcha.com; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; img-src 'self' https: data: blob:; media-src 'self' https://static.klipy.com https://*.klipy.com; frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://www.tiktok.com https://klipy.com https://www.klipy.com https://challenges.cloudflare.com https://www.google.com https://hcaptcha.com https://*.hcaptcha.com; connect-src 'self' https://cloudflareinsights.com https://static.cloudflareinsights.com; form-action 'self' https://www.paypal.com https://www.sandbox.paypal.com; object-src 'none'; base-uri 'self'; frame-ancestors 'self'");

if (
    extension_loaded('zlib')
    && !headers_sent()
    && !ini_get('zlib.output_compression')
    && str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '')), 'gzip')
    && ob_get_level() === 0
) {
    @ob_start('ob_gzhandler');
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
    || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

if ($isHttps && !headers_sent()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

$sessionTtl = 2592000; // 30 dni
// Automatycznie posprzątaj stare pliki sess_* z katalogu storage/sessions (sesje są teraz w MySQL vf_sessions)
$legacySessionDir = $root . '/storage/sessions';
if (is_dir($legacySessionDir)) {
    $legacyEntries = @scandir($legacySessionDir);
    if (is_array($legacyEntries)) {
        foreach ($legacyEntries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            if (str_starts_with($entry, 'sess_') || $entry === '.htaccess') {
                @unlink($legacySessionDir . '/' . $entry);
            }
        }
    }
    @rmdir($legacySessionDir);
}

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$scriptDir = rtrim(dirname($scriptName), '/');
if (str_ends_with($scriptDir, '/public')) {
    $basePath = substr($scriptDir, 0, -7);
} elseif ($scriptDir === '/public') {
    $basePath = '';
} else {
    $basePath = $scriptDir;
}
$basePath = ($basePath === '/' || $basePath === '.') ? '' : $basePath;

$configLoader = require $root . '/config/database.php';
$config = $configLoader($root);

$writeLog = static function (string $message) use ($root): void {
    error_log('[VeloForum] ' . $message);
    $logDir = $root . '/storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    if (is_dir($logDir) && is_writable($logDir)) {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        @file_put_contents($logDir . '/veloforum.log', $line, FILE_APPEND | LOCK_EX);
    }
};

$renderDiagnostic = static function (string $title, string $summary, array $steps, string $techHint = ''): never {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    $e = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . $e($title) . ' — VeloForum</title>'
        . '<script>(function(){try{if(localStorage.getItem("vf-theme")==="dark"||(localStorage.getItem("vf-theme")===null&&window.matchMedia("(prefers-color-scheme:dark)").matches)){document.documentElement.classList.add("dark");}}catch(e){}})();</script>'
        . '<style>:root{--bg:#f8fafc;--card:#ffffff;--border:#e2e8f0;--ink:#0f172a;--muted:#475569;--code-bg:#f1f5f9;--hint-bg:#fff7ed;--hint-bd:#fed7aa;--hint-ink:#9a3412}'
        . 'html.dark{--bg:#0b0e13;--card:#10141b;--border:#242b36;--ink:#edf2f7;--muted:#8893a4;--code-bg:#141922;--hint-bg:rgba(245,158,11,.10);--hint-bd:rgba(245,158,11,.30);--hint-ink:#fbbf24}'
        . 'body{margin:0;padding:32px 16px;font-family:"Lexend",system-ui,-apple-system,sans-serif;background:var(--bg);color:var(--ink);line-height:1.55}'
        . '.box{max-width:720px;margin:0 auto;background:var(--card);border:1px solid var(--border);border-radius:12px;padding:28px}'
        . 'h1{margin:0 0 8px;font-size:1.35rem;color:var(--ink)}p{margin:0 0 16px;color:var(--muted)}'
        . 'ul{margin:0 0 18px;padding-left:20px;color:var(--ink)}li{margin-bottom:8px}'
        . 'code{background:var(--code-bg);border:1px solid var(--border);padding:2px 6px;border-radius:5px;font-size:0.875em;color:var(--ink)}'
        . '.hint{background:var(--hint-bg);border:1px solid var(--hint-bd);color:var(--hint-ink);padding:12px 14px;border-radius:8px;font-size:0.875rem;word-break:break-word}</style></head><body>'
        . '<div class="box"><h1>' . $e($title) . '</h1><p>' . $e($summary) . '</p><ul>';
    foreach ($steps as $step) {
        echo '<li>' . $step . '</li>';
    }
    echo '</ul>';
    if ($techHint !== '') {
        echo '<div class="hint"><strong>Szczegóły diagnostyczne:</strong> ' . $e($techHint) . '</div>';
    }
    echo '</div></body></html>';
    exit;
};

set_exception_handler(static function (\Throwable $e) use ($config, $writeLog): void {
    $writeLog($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    if (($config['app']['env'] ?? 'production') === 'local') {
        echo '<pre style="margin:0;padding:20px;background:#0b0e13;color:#edf2f7;font-family:monospace;min-height:100vh;">' . htmlspecialchars($e->getMessage() . "\n" . $e->getFile() . ':' . $e->getLine(), ENT_QUOTES, 'UTF-8') . '</pre>';
    } else {
        echo '<!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>500 — Błąd serwera</title>'
            . '<style>body{margin:0;padding:40px 16px;font-family:"Lexend",system-ui,sans-serif;background:#0b0e13;color:#edf2f7;line-height:1.55}.card{max-width:640px;margin:0 auto;padding:24px;border:1px solid #242b36;border-radius:12px;background:#10141b}h2{margin:0 0 8px;font-size:1.25rem}p{margin:0;color:#8893a4}code{background:#141922;border:1px solid #242b36;padding:2px 6px;border-radius:4px;color:#edf2f7}</style></head><body>'
            . '<div class="card"><h2>Wystąpił wewnętrzny błąd serwera</h2>'
            . '<p>Szczegóły zostały zapisane w logach serwera oraz w pliku <code>storage/logs/veloforum.log</code> (jeśli katalog jest zapisywalny). '
            . 'Na czas diagnostyki możesz ustawić <code>APP_ENV="local"</code> w pliku <code>.env</code>.</p></div></body></html>';
    }
});

$missingExt = [];
foreach (['pdo', 'pdo_mysql', 'mbstring', 'json'] as $ext) {
    if (!extension_loaded($ext)) {
        $missingExt[] = $ext;
    }
}
if ($missingExt !== []) {
    $writeLog('Brak wymaganych rozszerzeń PHP: ' . implode(', ', $missingExt));
    $renderDiagnostic(
        'Brak wymaganych rozszerzeń PHP',
        'Serwer WWW uruchomił PHP (' . PHP_VERSION . '), ale brakuje modułów wymaganych przez VeloForum.',
        [
            'Włącz w panelu hostingu (DirectAdmin / cPanel / Select PHP Version) brakujące rozszerzenia: <code>' . htmlspecialchars(implode(', ', $missingExt), ENT_QUOTES, 'UTF-8') . '</code>.',
            'Zalecana wersja PHP to <code>8.3</code> lub nowsza.',
        ]
    );
}

if (empty($config['env_exists'])) {
    $writeLog('Brak pliku .env w katalogu głównym.');
    $renderDiagnostic(
        'Brak pliku konfiguracyjnego .env',
        'Skrypt został uruchomiony, ale w katalogu głównym brakuje pliku .env z danymi połączenia do bazy MySQL.',
        [
            'Skopiuj plik <code>.env.example</code> jako <code>.env</code> w katalogu głównym skryptu.',
            'Uzupełnij dane połączenia do bazy danych: <code>DB_HOST</code>, <code>DB_PORT</code>, <code>DB_DATABASE</code>, <code>DB_USERNAME</code>, <code>DB_PASSWORD</code>.',
            'Zaimportuj plik <code>database/schema.sql</code> w phpMyAdmin.',
        ]
    );
}

try {
    $db = Database::target($config['target']);
    Database::ensureCompatibleSchema($db, $root . '/database/schema.sql');
} catch (\Throwable $dbEx) {
    $msg = $dbEx->getMessage();
    $writeLog('Błąd bazy danych/schematu: ' . $msg);

    if (str_starts_with($msg, 'SCHEMA_MISSING:')) {
        $renderDiagnostic(
            'Wymagany import schematu bazy danych',
            'Połączenie z serwerem MySQL działa prawidłowo, ale docelowa baza nie zawiera jeszcze kompletnego schematu VeloForum.',
            [
                'Otwórz <strong>phpMyAdmin</strong> i wybierz bazę <code>' . htmlspecialchars((string) ($config['target']['database'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code>.',
                'Zaimportuj plik <code>database/schema.sql</code> z paczki VeloForum.',
                'Odśwież tę stronę — forum i kreator migracji IC5 uruchomią się automatycznie.',
            ],
            trim(substr($msg, 15))
        );
    }

    $safeHint = 'Sprawdź dane w pliku .env (DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD).';
    if (stripos($msg, 'Access denied') !== false || str_contains($msg, '[1045]')) {
        $safeHint = 'Błąd autoryzacji MySQL (1045): nieprawidłowy użytkownik (DB_USERNAME), hasło (DB_PASSWORD) lub brak uprawnień dostępu z tego hosta.';
    } elseif (stripos($msg, 'Unknown database') !== false || str_contains($msg, '[1049]')) {
        $safeHint = 'Błąd bazy danych (1049): baza wskazana w DB_DATABASE nie istnieje na serwerze MySQL.';
    } elseif (stripos($msg, 'Connection refused') !== false || stripos($msg, 'timed out') !== false || str_contains($msg, '[2002]')) {
        $safeHint = 'Nie można połączyć z hostem MySQL (2002): na hostingu współdzielonym spróbuj ustawić DB_HOST="localhost" lub DB_HOST="127.0.0.1" zamiast zewnętrznego IP (albo upewnij się, że port 3306 jest otwarty).';
    }

    $renderDiagnostic(
        'Nie można połączyć z bazą danych MySQL',
        'Wystąpił problem z nawiązaniem połączenia z bazą docelową VeloForum.',
        [
            'Zweryfikuj ustawienia w pliku <code>.env</code> (host: <code>' . htmlspecialchars((string) ($config['target']['host'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code>, baza: <code>' . htmlspecialchars((string) ($config['target']['database'] ?? ''), ENT_QUOTES, 'UTF-8') . '</code>).',
            'Jeśli MySQL działa na tym samym serwerze WWW, zmień <code>DB_HOST</code> na <code>localhost</code> lub <code>127.0.0.1</code>.',
            'Pełny komunikat błędu PDO został zapisany w logach oraz w <code>storage/logs/veloforum.log</code>.',
        ],
        $safeHint
    );
}

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    try {
        $sessionHandler = new DatabaseSessionHandler($db, $sessionTtl);
        @session_set_save_handler($sessionHandler, true);
    } catch (\Throwable) {
        // Fallback do domyślnego handlera PHP (/tmp)
    }
    @ini_set('session.use_strict_mode', '1');
    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.gc_maxlifetime', (string) $sessionTtl);
    @ini_set('session.cookie_lifetime', (string) $sessionTtl);
    @ini_set('session.cookie_httponly', '1');
    @ini_set('session.cookie_samesite', 'Lax');
    if ($isHttps) {
        @ini_set('session.cookie_secure', '1');
    }
    @session_set_cookie_params([
        'lifetime' => $sessionTtl,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    @session_start();
    if (!empty($_SESSION['vf_member_id']) && session_id() !== '') {
        $lastCookieRefresh = (int) ($_SESSION['_vf_cookie_refreshed_at'] ?? 0);
        if ((time() - $lastCookieRefresh) >= 3600) {
            @setcookie(session_name(), session_id(), [
                'expires'  => time() + $sessionTtl,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_SESSION['_vf_cookie_refreshed_at'] = time();
        }
    }
}

$view = new View($root . '/views', $basePath);

$forumRepo       = new ForumRepository($db);
$topicRepo       = new TopicRepository($db);
$memberRepo      = new MemberRepository($db);
$reactionRepo    = new ReactionRepository($db);
$notifRepo       = new NotificationRepository($db);
$adminRepo       = new AdminRepository($db);
$modRepo         = new ModRepository($db);
$presenceRepo    = new PresenceRepository($db);
$messageRepo     = new MessageRepository($db);
$achievementRepo = new AchievementRepository($db);
$chatRepo        = new ChatRepository($db);
$customEmojiRepo = new CustomEmojiRepository($db);
$challengeRepo   = new ChallengeRepository($db);
$donationRepo    = new DonationRepository($db);
$serverRepo      = new ServerRepository($db);
$statusRepo      = new StatusRepository($db);
$modTemplateRepo = new ModTemplateRepository($db);
$onlineTimeRepo  = new OnlineTimeRepository($db);

$treeService       = new ForumTreeService();
$authService       = new AuthService($db);
$permissionService = new PermissionService($db);

$view->setSharedProvider(static function () use ($adminRepo, $messageRepo, $customEmojiRepo, $reactionRepo, $authService, $permissionService): array {
    $sessionMemberId = (int) ($_SESSION['vf_member_id'] ?? 0);
    $currentMember = $sessionMemberId > 0 ? $authService->currentMember() : null;
    $safeSettings = $adminRepo->settings();
    unset(
        $safeSettings['paypal_client_secret'],
        $safeSettings['amxbans_db_pass'],
        $safeSettings['amxbans_db_user'],
        $safeSettings['amxbans_db_host'],
        $safeSettings['amxbans_db_name'],
        $safeSettings['steam_web_api_key']
    );
    return [
        'siteSettings'        => $safeSettings,
        'navMenuItems'        => $adminRepo->navMenu(),
        'globalAnnouncements' => $adminRepo->activeAnnouncements(),
        'unreadMessagesCount' => $sessionMemberId > 0 ? $messageRepo->unreadCountForMember($sessionMemberId) : 0,
        'customEmojis'        => $customEmojiRepo->listActive(),
        'sharedReactionDefs'  => $reactionRepo->allDefinitions(),
        'canAccessAcp'        => $permissionService->canAccessAcp($currentMember),
        'allowedAcpModules'   => $permissionService->allowedAcpModules($currentMember),
        'canAccessModCp'      => $permissionService->canAccessModCp($currentMember),
    ];
});

$canonicalBase = rtrim((string) ($config['app']['url'] ?? ''), '/');
if ($basePath !== '' && $canonicalBase !== '' && !str_ends_with($canonicalBase, $basePath)) {
    $canonicalBase .= $basePath;
}

$seoService        = new SeoService($config['app']['name'], $canonicalBase !== '' ? $canonicalBase : 'http://localhost');
$mentionService    = new MentionService($memberRepo);
$uploadService     = new UploadService();
$gameQService      = new GameQService();
$publicRoot        = $root . '/public';
$paypalEnvConfig   = is_array($config['paypal'] ?? null) ? $config['paypal'] : [];

$amxBansService    = new AmxBansService($adminRepo, $db);
$donationCtrl = new DonationController($view, $db, $donationRepo, $adminRepo, $forumRepo, $topicRepo, $authService, $seoService, $paypalEnvConfig, $canonicalBase !== '' ? $canonicalBase : 'http://localhost', $notifRepo);
$serverCtrl   = new ServerController($serverRepo, $gameQService, $adminRepo, $authService, $permissionService);
$statusCtrl   = new StatusController($statusRepo, $adminRepo, $notifRepo, $authService, $permissionService);
$forumCtrl    = new ForumController($view, $forumRepo, $topicRepo, $memberRepo, $notifRepo, $treeService, $authService, $seoService, $reactionRepo, $permissionService, $adminRepo, $presenceRepo, $uploadService, $publicRoot, $messageRepo, $achievementRepo, $chatRepo, $challengeRepo, $donationRepo, $serverRepo, $statusRepo, $amxBansService, $onlineTimeRepo);
$topicCtrl    = new TopicController($view, $forumRepo, $topicRepo, $reactionRepo, $notifRepo, $treeService, $authService, $seoService, $mentionService, $permissionService, $adminRepo, $modRepo, $presenceRepo, $uploadService, $publicRoot, $achievementRepo, $challengeRepo, $modTemplateRepo, $onlineTimeRepo);
$msgCtrl      = new MessageController($view, $messageRepo, $memberRepo, $notifRepo, $authService, $seoService, $permissionService, $presenceRepo, $customEmojiRepo, $reactionRepo);
$chatCtrl     = new ChatController($chatRepo, $adminRepo, $authService, $permissionService, $customEmojiRepo, $challengeRepo, $notifRepo);
$captchaService    = new CaptchaService();
$mailService       = new MailService();
$authCtrl          = new AuthController($view, $authService, $adminRepo, $captchaService, $mailService, $canonicalBase);
$notifCtrl    = new NotificationController($view, $notifRepo, $authService, $seoService);
$seoCtrl      = new SeoController($db, $canonicalBase !== '' ? $canonicalBase : 'http://localhost');
$amxBansCtrl       = new AmxBansController($view, $amxBansService, $adminRepo, $authService, $permissionService, $seoService);
$adminCtrl    = new AdminController($view, $adminRepo, $forumRepo, $reactionRepo, $notifRepo, $authService, $seoService, $publicRoot, $achievementRepo, $chatRepo, $customEmojiRepo, $challengeRepo, $uploadService, $donationRepo, $donationCtrl, $paypalEnvConfig, $serverRepo, $permissionService, $modTemplateRepo, $amxBansService);
$modCtrl      = new ModController($view, $modRepo, $adminRepo, $forumRepo, $topicRepo, $notifRepo, $authService, $seoService, $permissionService);
$migCtrl      = new MigratorController($view, $db, $config['ic5'], $authService);

$router = new Router($basePath);
$router->setNotFoundHandler(static function (string $missingPath) use ($view, $authService): void {
    $view->renderError(
        404,
        'Nie znaleziono strony',
        'Adres „' . $missingPath . '” nie istnieje lub został przeniesiony.',
        [
            'errorArea'   => 'Nawigacja forum',
            'errorHint'   => 'Skorzystaj z wyszukiwarki (Ctrl+K) lub wróć na stronę główną społeczności.',
            'currentUser' => $authService->currentMember(),
        ]
    );
});
$router->get('/', static fn () => $forumCtrl->index());
$router->post('/challenges/claim', static fn () => $forumCtrl->claimChallenge());
$router->post('/mark-all-read', static fn () => $forumCtrl->markAllRead());
$router->get('/activity', static fn () => $forumCtrl->activityFeed());
$router->get('/members', static fn () => $forumCtrl->membersDirectory());
$router->get('/online', static fn () => $forumCtrl->online());
$router->get('/bookmarks', static fn () => $forumCtrl->bookmarks());
$router->get('/my-attachments', static fn () => $forumCtrl->myAttachments());
$router->post('/my-attachments/bulk-delete', static fn () => $topicCtrl->bulkDeleteMyAttachments());
$router->get('/donations', static fn () => $donationCtrl->index());
$router->get('/bans', static fn () => $amxBansCtrl->index());
$router->get('/amxbans', static fn () => $amxBansCtrl->index());
$router->post('/bans/add', static fn () => $amxBansCtrl->addBan());
$router->post('/bans/edit', static fn () => $amxBansCtrl->editBan());
$router->post('/bans/unban', static fn () => $amxBansCtrl->unban());
$router->post('/bans/reban', static fn () => $amxBansCtrl->reban());
$router->post('/bans/delete', static fn () => $amxBansCtrl->deleteBan());
$router->post('/api/donations/paypal/create', static fn () => $donationCtrl->createPayPalOrder());
$router->get('/donations/paypal/return', static fn () => $donationCtrl->paypalReturn());
$router->get('/donations/paypal/cancel', static fn () => $donationCtrl->paypalCancel());
$router->get('/tag/{slug}', static fn (array $p) => $forumCtrl->byTag($p));
$router->get('/search', static fn () => $forumCtrl->search());
$router->get('/robots.txt', static fn () => $seoCtrl->robots());
$router->get('/sitemap.xml', static fn () => $seoCtrl->sitemap());

$router->get('/forum/{id}', static fn (array $p) => $forumCtrl->show($p));
$router->get('/forum/{id}-{slug}', static fn (array $p) => $forumCtrl->show($p));
$router->get('/topic/{id}', static fn (array $p) => $topicCtrl->show($p));
$router->get('/topic/{id}-{slug}', static fn (array $p) => $topicCtrl->show($p));
$router->get('/member/{id}', static fn (array $p) => $forumCtrl->memberProfile($p));
$router->get('/member/{id}-{slug}', static fn (array $p) => $forumCtrl->memberProfile($p));
$router->post('/member/profile', static fn () => $forumCtrl->updateProfile());
$router->post('/member/steam/save', static fn () => $forumCtrl->saveSteamProfile());
$router->post('/member/steam/refresh', static fn () => $forumCtrl->refreshSteamProfile());
$router->post('/member/steam/unlink', static fn () => $forumCtrl->unlinkSteamProfile());
$router->get('/api/leaderboards', static fn () => $forumCtrl->apiLeaderboards());
$router->get('/api/members/search', static fn () => $forumCtrl->apiMemberSearch());
$router->get('/api/member-card', static fn () => $forumCtrl->apiMemberCard());
$router->get('/api/quick-search', static fn () => $forumCtrl->apiQuickSearch());
$router->get('/api/klipy', static fn () => $forumCtrl->apiKlipy());
$router->post('/api/presence/ping', static fn () => $forumCtrl->apiPresencePing());
$router->post('/api/presence/leave', static fn () => $forumCtrl->apiPresenceLeave());
$router->get('/api/presence/live', static fn () => $forumCtrl->apiPresenceLive());
$router->post('/api/online-time/ping', static fn () => $forumCtrl->apiOnlineTimePing());
$router->get('/api/online-time/top', static fn () => $forumCtrl->apiOnlineTimeTop());
$router->get('/api/topic/{id}/live-posts', static fn (array $p) => $topicCtrl->apiLivePosts($p));

$router->get('/api/chat/live', static fn () => $chatCtrl->apiLive());
$router->post('/api/chat/send', static fn () => $chatCtrl->apiSend());
$router->post('/api/chat/react', static fn () => $chatCtrl->apiReact());
$router->post('/api/chat/edit', static fn () => $chatCtrl->apiEdit());
$router->post('/api/chat/delete', static fn () => $chatCtrl->apiDelete());
$router->post('/api/chat/pin', static fn () => $chatCtrl->apiPin());
$router->post('/api/chat/mute', static fn () => $chatCtrl->apiMute());
$router->post('/api/chat/typing', static fn () => $chatCtrl->apiTyping());
$router->get('/api/chat/moderation', static fn () => $chatCtrl->apiModeration());
$router->post('/api/chat/ban', static fn () => $chatCtrl->apiBan());
$router->post('/api/chat/clear-history', static fn () => $chatCtrl->apiClearHistory());
$router->get('/api/servers/live', static fn () => $serverCtrl->live());
$router->get('/api/statuses', static fn () => $statusCtrl->apiList());
$router->post('/api/statuses/create', static fn () => $statusCtrl->apiCreate());
$router->post('/api/statuses/reply', static fn () => $statusCtrl->apiReply());
$router->post('/api/statuses/react', static fn () => $statusCtrl->apiReact());
$router->post('/api/statuses/delete', static fn () => $statusCtrl->apiDelete());
$router->post('/api/statuses/reply/delete', static fn () => $statusCtrl->apiDeleteReply());

$router->post('/forum/{id}/follow', static fn (array $p) => $forumCtrl->toggleFollow($p));
$router->post('/forum/{id}/topic', static fn (array $p) => $topicCtrl->create($p));
$router->post('/topic/{id}/follow', static fn (array $p) => $topicCtrl->toggleFollow($p));
$router->post('/topic/{id}/reply', static fn (array $p) => $topicCtrl->reply($p));
$router->post('/topic/{id}/vote', static fn (array $p) => $topicCtrl->votePoll($p));
$router->post('/topic/{id}/best-answer', static fn (array $p) => $topicCtrl->toggleBestAnswer($p));
$router->post('/topic/{id}/bookmark', static fn (array $p) => $topicCtrl->toggleBookmark($p));
$router->post('/topic/{id}/pin', static fn (array $p) => $topicCtrl->togglePin($p));
$router->post('/topic/{id}/feature', static fn (array $p) => $topicCtrl->toggleFeature($p));
$router->post('/topic/{id}/lock', static fn (array $p) => $topicCtrl->toggleLock($p));
$router->post('/topic/{id}/edit', static fn (array $p) => $topicCtrl->editTopic($p));
$router->post('/topic/{id}/apply-mod-template', static fn (array $p) => $topicCtrl->applyModTemplate($p));
$router->post('/post/{id}/edit', static fn (array $p) => $topicCtrl->editPost($p));
$router->post('/post/{id}/mod-note', static fn (array $p) => $topicCtrl->saveModNote($p));
$router->post('/post/{id}/delete', static fn (array $p) => $topicCtrl->deletePost($p));
$router->post('/post/{id}/react', static fn (array $p) => $topicCtrl->react($p));
$router->get('/post/{id}/reactors', static fn (array $p) => $topicCtrl->reactors($p));
$router->post('/post/{id}/report', static fn (array $p) => $modCtrl->reportPost($p));
$router->get('/attachment/{id}/download', static fn (array $p) => $topicCtrl->downloadAttachment($p));
$router->post('/attachment/{id}/delete', static fn (array $p) => $topicCtrl->deleteAttachment($p));

$router->get('/notifications', static fn () => $notifCtrl->index());
$router->get('/api/notifications', static fn () => $notifCtrl->apiList());
$router->get('/api/notifications/stream', static fn () => $notifCtrl->apiStream());
$router->post('/api/notifications/read', static fn () => $notifCtrl->apiMarkRead());
$router->post('/api/notifications/read-all', static fn () => $notifCtrl->apiMarkAllRead());
$router->post('/notifications/read-all', static fn () => $notifCtrl->markAllRead());

$router->get('/messages', static fn () => $msgCtrl->index());
$router->get('/messages/compose', static fn () => $msgCtrl->compose([]));
$router->get('/messages/compose/{id}', static fn (array $p) => $msgCtrl->compose($p));
$router->post('/messages/send', static fn () => $msgCtrl->send());
$router->post('/messages/{id}/reply', static fn (array $p) => $msgCtrl->reply($p));
$router->post('/messages/{id}/add-member', static fn (array $p) => $msgCtrl->addMember($p));
$router->post('/messages/{id}/leave', static fn (array $p) => $msgCtrl->leave($p));
$router->get('/api/messages/live', static fn () => $msgCtrl->apiLive());
$router->post('/api/messages/react', static fn () => $msgCtrl->apiReact());
$router->post('/api/messages/pin', static fn () => $msgCtrl->apiTogglePin());

$router->get('/mod', static fn () => $modCtrl->index());
$router->post('/mod/report/handle', static fn () => $modCtrl->handleReport());
$router->post('/mod/post/toggle-approve', static fn () => $modCtrl->togglePostApproval());
$router->post('/mod/post/clear-note', static fn () => $modCtrl->clearModNote());
$router->post('/mod/topic/move', static fn () => $modCtrl->moveTopic());
$router->post('/mod/member/warn', static fn () => $modCtrl->warnMember());
$router->post('/mod/member/clear-sanctions', static fn () => $modCtrl->clearSanctions());

$router->get('/admin', static fn () => $adminCtrl->index());
$router->post('/admin/forums/save', static fn () => $adminCtrl->saveForum());
$router->post('/admin/forums/reorder', static fn () => $adminCtrl->reorderForum());
$router->post('/admin/forums/move-parent', static fn () => $adminCtrl->moveForumParent());
$router->post('/admin/forums/toggle-lock', static fn () => $adminCtrl->toggleForumLock());
$router->post('/admin/forums/permissions', static fn () => $adminCtrl->saveForumPermissions());
$router->post('/admin/forums/delete', static fn () => $adminCtrl->deleteForum());
$router->post('/admin/members/update', static fn () => $adminCtrl->updateMember());
$router->post('/admin/members/create', static fn () => $adminCtrl->createMember());
$router->post('/admin/members/verify-email', static fn () => $adminCtrl->verifyMemberEmail());
$router->post('/admin/groups/save', static fn () => $adminCtrl->saveGroup());
$router->post('/admin/groups/legend', static fn () => $adminCtrl->saveGroupLegend());
$router->post('/admin/groups/copy-permissions', static fn () => $adminCtrl->copyGroupPermissions());
$router->post('/admin/groups/permissions', static fn () => $adminCtrl->saveGroupPermissions());
$router->post('/admin/permissions/save', static fn () => $adminCtrl->saveGranularPermissions());
$router->post('/admin/reactions/save', static fn () => $adminCtrl->saveReaction());
$router->post('/admin/reactions/create', static fn () => $adminCtrl->createReaction());
$router->post('/admin/reactions/delete', static fn () => $adminCtrl->deleteReaction());
$router->post('/admin/emojis/save', static fn () => $adminCtrl->saveCustomEmoji());
$router->post('/admin/emojis/delete', static fn () => $adminCtrl->deleteCustomEmoji());
$router->post('/admin/challenges/save', static fn () => $adminCtrl->saveChallenge());
$router->post('/admin/challenges/delete', static fn () => $adminCtrl->deleteChallenge());
$router->get('/admin/error-preview', static fn () => $adminCtrl->previewError());
$router->post('/admin/settings/save', static fn () => $adminCtrl->saveSettings());
$router->post('/admin/menu/save', static fn () => $adminCtrl->saveNavMenu());
$router->post('/admin/donations/save', static fn () => $adminCtrl->saveDonations());
$router->post('/admin/donations/test', static fn () => $adminCtrl->testPayPal());
$router->post('/admin/donations/manual', static fn () => $adminCtrl->addManualDonation());
$router->post('/admin/staff-contact/settings', static fn () => $adminCtrl->saveStaffContactSettings());
$router->post('/admin/staff-contact/save', static fn () => $adminCtrl->saveStaffContactEntry());
$router->post('/admin/staff-contact/delete', static fn () => $adminCtrl->deleteStaffContactEntry());
$router->post('/admin/staff-contact/move', static fn () => $adminCtrl->moveStaffContactEntry());
$router->post('/admin/customize/save', static fn () => $adminCtrl->saveCustomize());
$router->post('/admin/announcements/save', static fn () => $adminCtrl->saveAnnouncement());
$router->post('/admin/announcements/toggle', static fn () => $adminCtrl->toggleAnnouncement());
$router->post('/admin/announcements/delete', static fn () => $adminCtrl->deleteAnnouncement());
$router->post('/admin/prefixes/save', static fn () => $adminCtrl->savePrefix());
$router->post('/admin/prefixes/delete', static fn () => $adminCtrl->deletePrefix());
$router->post('/admin/profile-fields/save', static fn () => $adminCtrl->saveProfileField());
$router->post('/admin/profile-fields/delete', static fn () => $adminCtrl->deleteProfileField());
$router->post('/admin/achievements/save', static fn () => $adminCtrl->saveAchievement());
$router->post('/admin/achievements/toggle', static fn () => $adminCtrl->toggleAchievement());
$router->post('/admin/achievements/delete', static fn () => $adminCtrl->deleteAchievement());
$router->post('/admin/achievements/grant', static fn () => $adminCtrl->grantAchievement());
$router->post('/admin/achievements/revoke', static fn () => $adminCtrl->revokeAchievement());
$router->post('/admin/chat/save', static fn () => $chatCtrl->saveSettings());
$router->post('/admin/chat/settings', static fn () => $chatCtrl->saveSettings());
$router->post('/admin/chat/clear', static fn () => $chatCtrl->clearHistory());
$router->post('/admin/chat/mute', static fn () => $chatCtrl->apiMute());
$router->post('/admin/servers/save', static fn () => $serverCtrl->save());
$router->post('/admin/servers/delete', static fn () => $serverCtrl->delete());
$router->post('/admin/servers/toggle', static fn () => $serverCtrl->toggle());
$router->post('/admin/servers/toggle-amxbans', static fn () => $serverCtrl->toggleAmxBans());
$router->post('/admin/servers/refresh', static fn () => $serverCtrl->refresh());
$router->post('/admin/servers/settings', static fn () => $serverCtrl->saveSettings());
$router->post('/admin/maintenance/recount', static fn () => $adminCtrl->recountStats());
$router->post('/admin/maintenance/prune-presence', static fn () => $adminCtrl->prunePresence());
$router->get('/admin/maintenance/export-json', static fn () => $adminCtrl->exportJson());
$router->post('/admin/security/ban-ip', static fn () => $adminCtrl->banIp());
$router->post('/admin/security/unban-ip', static fn () => $adminCtrl->unbanIp());
$router->post('/admin/mod-templates/save', static fn () => $adminCtrl->saveModTemplate());
$router->post('/admin/mod-templates/toggle', static fn () => $adminCtrl->toggleModTemplate());
$router->post('/admin/mod-templates/delete', static fn () => $adminCtrl->deleteModTemplate());
$router->post('/admin/amxbans/settings', static fn () => $amxBansCtrl->saveSettings());
$router->post('/admin/amxbans/test', static fn () => $amxBansCtrl->testConnection());
$router->post('/admin/amxbans/admin/save', static fn () => $amxBansCtrl->saveAdmin());
$router->post('/admin/amxbans/admin/delete', static fn () => $amxBansCtrl->deleteAdmin());
$router->post('/admin/amxbans/prefix/save', static fn () => $amxBansCtrl->saveServicePrefix());
$router->post('/admin/amxbans/prefix/delete', static fn () => $amxBansCtrl->deleteServicePrefix());
$router->post('/admin/amxbans/ban/add', static fn () => $amxBansCtrl->acpAddBan());
$router->post('/admin/amxbans/ban/unban', static fn () => $amxBansCtrl->acpUnban());
$router->post('/admin/amxbans/ban/reban', static fn () => $amxBansCtrl->acpReban());
$router->post('/admin/amxbans/ban/delete', static fn () => $amxBansCtrl->acpDeleteBan());

$router->get('/login', static fn () => $authCtrl->loginForm());
$router->get('/verify-email', static fn () => $authCtrl->verifyEmail());
$router->post('/resend-verification', static fn () => $authCtrl->resendVerification());
$router->get('/api/captcha/refresh', static fn () => $authCtrl->apiRefreshCaptcha());
$router->post('/login', static fn () => $authCtrl->login());
$router->post('/register', static fn () => $authCtrl->register());
$router->post('/logout', static fn () => $authCtrl->logout());

$router->get('/migrate', static fn () => $migCtrl->index());
$router->post('/migrate', static fn () => $migCtrl->run());

// Tryb konserwacji — blokuje forum dla użytkowników niebędących administratorami (z wyjątkiem logowania i ACP)
$reqUriPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
if ($basePath !== '' && str_starts_with($reqUriPath, $basePath)) {
    $reqUriPath = substr($reqUriPath, strlen($basePath)) ?: '/';
}
if (
    !headers_sent()
    && (str_starts_with($reqUriPath, '/admin') || str_starts_with($reqUriPath, '/mod'))
) {
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
}
$bootSettings = $adminRepo->settings();
if (($bootSettings['maintenance_mode'] ?? '0') === '1') {
    $bootUser = $authService->currentMember();
    $isBootAdmin = $bootUser !== null && (int) ($bootUser['is_admin'] ?? 0) === 1;
    $isExemptPath = $reqUriPath === '/login'
        || $reqUriPath === '/logout'
        || $reqUriPath === '/verify-email'
        || $reqUriPath === '/resend-verification'
        || str_starts_with($reqUriPath, '/admin');
    if (!$isBootAdmin && !$isExemptPath) {
        $view->renderError(
            503,
            'Forum w trybie konserwacji',
            (string) ($bootSettings['maintenance_message'] ?? 'Trwają zaplanowane prace serwisowe. Forum wróci w pełni sprawne za kilka minut.'),
            [
                'errorArea'   => 'Prace serwisowe',
                'errorHint'   => 'Administratorzy mogą się zalogować, aby zarządzać forum podczas konserwacji.',
                'currentUser' => $bootUser,
            ]
        );
    }
}

// Zwolnij blokadę sesji dla szybkich, wyłącznie odczytowych zapytań AJAX GET (brak blokowania równoległych żądań)
$reqMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($reqMethod === 'GET' && session_status() === PHP_SESSION_ACTIVE) {
    $readOnlyApiPaths = [
        '/api/presence/live',
        '/api/chat/live',
        '/api/servers/live',
        '/api/messages/live',
        '/api/notifications',
        '/api/quick-search',
        '/api/member-card',
        '/api/leaderboards',
        '/api/members/search',
        '/api/online-time/top',
        '/api/statuses',
        '/api/klipy',
    ];
    if (
        in_array($reqUriPath, $readOnlyApiPaths, true)
        || (str_starts_with($reqUriPath, '/api/topic/') && str_ends_with($reqUriPath, '/live-posts'))
    ) {
        @session_write_close();
    }
}

$router->dispatch($reqMethod, $_SERVER['REQUEST_URI'] ?? '/');
