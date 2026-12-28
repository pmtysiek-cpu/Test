<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\SeoService;

final class NotificationController
{
    public function __construct(
        private readonly View $view,
        private readonly NotificationRepository $notifications,
        private readonly AuthService $auth,
        private readonly SeoService $seo
    ) {
    }

    public function index(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }

        $uid = (int) $user['id'];
        $items = $this->notifications->recentForMember($uid, 40);
        $unread = $this->notifications->unreadCount($uid);
        if ($unread > 0) {
            $this->notifications->markAllRead($uid);
            $unread = 0;
        }

        $this->view->render('notifications', [
            'pageTitle'     => 'Powiadomienia',
            'items'         => $items,
            'currentUser'   => $user,
            'unreadCount'   => $unread,
            'seo'           => $this->seo->build([
                'title'  => 'Powiadomienia — VeloForum',
                'path'   => '/notifications',
                'robots' => 'noindex, nofollow',
            ]),
        ]);
    }

    /**
     * @param array<string, mixed> $item
     * @return array<string, mixed>
     */
    private function formatItemForApi(array $item): array
    {
        $type = (string) ($item['type'] ?? 'system');
        $me = $this->auth->currentMember();
        $url = View::url(NotificationRepository::resolveTargetUrl($item, $me));

        $kindLabel = match ($type) {
            'reaction'    => 'Nowa reakcja',
            'reply'       => 'Nowa odpowiedź',
            'mention'     => 'Wzmianka o Tobie',
            'donation'    => 'Nowe wsparcie',
            'warning'     => 'Ostrzeżenie moderacyjne',
            'achievement' => 'Nowe osiągnięcie',
            'message'     => 'Nowa wiadomość w Messengerze',
            default       => 'Nowe powiadomienie',
        };

        $item['id'] = (int) ($item['id'] ?? 0);
        $item['is_read'] = (int) ($item['is_read'] ?? 0);
        $item['icon_html'] = View::notificationIconHtml($item);
        $item['relative_time'] = View::formatRelativeTime((int) ($item['created_at'] ?? time()));
        $item['url'] = $url;
        $item['kind_label'] = $kindLabel;
        return $item;
    }

    public function apiList(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['items' => [], 'unread' => 0]);
            return;
        }

        $uid = (int) $user['id'];
        $rawItems = $this->notifications->recentForMember($uid, 15);
        $items = array_map(fn (array $it): array => $this->formatItemForApi($it), $rawItems);
        $unread = $this->notifications->unreadCount($uid);
        $latestId = $this->notifications->latestId($uid);
        echo json_encode([
            'items'      => $items,
            'unread'     => $unread,
            'latest_id'  => $latestId,
            'csrf_token' => Csrf::token(),
        ], JSON_UNESCAPED_UNICODE);
    }

    /**
     * Strumień Server-Sent Events (SSE) dla powiadomień w czasie rzeczywistym (reakcje, odpowiedzi, wzmianki).
     * Zwalnia blokadę sesji natychmiast po autoryzacji i kończy pętlę po ~22s, aby nie blokować workerów PHP-FPM.
     */
    public function apiStream(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(401);
            echo json_encode(['ok' => false, 'error' => 'Unauthorized']);
            return;
        }

        $uid = (int) $user['id'];
        // Krytyczne: zwolnij blokadę pliku sesji PHP, aby strumień SSE nie blokował innych żądań użytkownika
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        @ignore_user_abort(false);
        if (function_exists('set_time_limit')) {
            @set_time_limit(35);
        }

        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $headerLastId = isset($_SERVER['HTTP_LAST_EVENT_ID']) ? (int) $_SERVER['HTTP_LAST_EVENT_ID'] : 0;
        $queryLastId = isset($_GET['after_id']) ? (int) $_GET['after_id'] : 0;
        $cursor = max($headerLastId, $queryLastId);
        if ($cursor <= 0) {
            $cursor = $this->notifications->latestId($uid);
        }

        $unread = $this->notifications->unreadCount($uid);
        echo "retry: 3000\n";
        echo "event: ready\n";
        echo 'data: ' . json_encode([
            'latest_id' => $cursor,
            'unread'    => $unread,
        ], JSON_UNESCAPED_UNICODE) . "\n\n";
        @flush();

        $startedAt = time();
        $maxLifetime = 22;
        $lastPingAt = $startedAt;

        while (!connection_aborted() && (time() - $startedAt) < $maxLifetime) {
            $fresh = $this->notifications->newSinceId($uid, $cursor, 10);
            if ($fresh !== []) {
                $unread = $this->notifications->unreadCount($uid);
                foreach ($fresh as $row) {
                    $formatted = $this->formatItemForApi($row);
                    $cursor = max($cursor, (int) $formatted['id']);
                    $payload = [
                        'notification' => $formatted,
                        'unread'       => $unread,
                    ];
                    echo 'id: ' . $cursor . "\n";
                    echo "event: notification\n";
                    echo 'data: ' . json_encode($payload, JSON_UNESCAPED_UNICODE) . "\n\n";
                }
                @flush();
                $lastPingAt = time();
            } elseif ((time() - $lastPingAt) >= 10) {
                echo ": ping\n\n";
                @flush();
                $lastPingAt = time();
            }

            usleep(1200000); // 1.2s — niski narzut DB, niemal natychmiastowe powiadomienie o reakcjach
        }
    }

    public function apiMarkRead(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            return;
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'CSRF']);
            return;
        }

        $uid = (int) $user['id'];
        $notifId = (int) ($_POST['notification_id'] ?? 0);
        if ($notifId > 0) {
            $this->notifications->markRead($uid, $notifId);
        }
        echo json_encode([
            'ok'     => true,
            'unread' => $this->notifications->unreadCount($uid),
        ], JSON_UNESCAPED_UNICODE);
    }

    public function apiMarkAllRead(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        $user = $this->auth->currentMember();
        if (!$user) {
            http_response_code(401);
            echo json_encode(['ok' => false]);
            return;
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'CSRF']);
            return;
        }

        $this->notifications->markAllRead((int) $user['id']);
        echo json_encode(['ok' => true, 'unread' => 0], JSON_UNESCAPED_UNICODE);
    }

    public function markAllRead(): void
    {
        $user = $this->auth->currentMember();
        if (!$user) {
            View::redirect('/login');
        }
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF.');
        }

        $this->notifications->markAllRead((int) $user['id']);
        View::redirect('/notifications');
    }
}
