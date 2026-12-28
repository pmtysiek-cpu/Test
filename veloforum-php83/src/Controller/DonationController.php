<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use PDO;
use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Repository\DonationRepository;
use VeloForum\Repository\ForumRepository;
use VeloForum\Repository\NotificationRepository;
use VeloForum\Repository\TopicRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\HtmlSanitizer;
use VeloForum\Service\PayPalService;
use VeloForum\Service\SeoService;

final class DonationController
{
    /**
     * @param array<string, mixed> $paypalEnvConfig
     */
    public function __construct(
        private readonly View $view,
        private readonly PDO $db,
        private readonly DonationRepository $donationRepo,
        private readonly AdminRepository $adminRepo,
        private readonly ForumRepository $forumRepo,
        private readonly TopicRepository $topicRepo,
        private readonly AuthService $auth,
        private readonly SeoService $seo,
        private readonly array $paypalEnvConfig,
        private readonly string $canonicalBase,
        private readonly ?NotificationRepository $notifications = null
    ) {
    }

    public function index(): void
    {
        $settings    = $this->adminRepo->settings();
        $currentUser = $this->auth->currentMember();
        $paypal      = new PayPalService($this->paypalEnvConfig, $settings);
        $summary     = $this->donationRepo->monthlySummary();
        $recent      = $this->donationRepo->recentCompleted(12);
        $topDonors   = $this->donationRepo->topDonors(5);

        $thanksId = (int) ($_GET['thanks'] ?? 0);
        $thanksDonation = $thanksId > 0 ? $this->donationRepo->findById($thanksId) : null;
        if ($thanksDonation !== null && (string) ($thanksDonation['status'] ?? '') !== 'completed') {
            $thanksDonation = null;
        }

        $targetForumId = (int) ($settings['donation_forum_id'] ?? 0);
        $targetForum   = $targetForumId > 0 ? $this->forumRepo->findById($targetForumId) : null;
        if ($targetForum === null || (int) ($targetForum['is_category'] ?? 0) === 1) {
            foreach ($this->forumRepo->allOrdered() as $fRow) {
                if ((int) ($fRow['is_category'] ?? 0) === 0) {
                    $targetForum = $fRow;
                    break;
                }
            }
        }

        $flashError = isset($_SESSION['_vf_don_err']) ? (string) $_SESSION['_vf_don_err'] : null;
        unset($_SESSION['_vf_don_err']);

        $this->view->render('donations', [
            'pageTitle'      => 'Panel Dotacji',
            'seo'            => $this->seo->build([
                'title'       => 'Panel Dotacji — ' . ($settings['site_name'] ?? 'VeloForum'),
                'description' => 'Wesprzyj rozwój społeczności przez oficjalne API PayPal.',
                'path'        => '/donations',
            ]),
            'currentUser'    => $currentUser,
            'canAccessModCp' => $currentUser !== null && ((int) ($currentUser['is_admin'] ?? 0) === 1 || (int) ($currentUser['is_moderator'] ?? 0) === 1),
            'donationCfg'    => $this->extractDonationConfig($settings, $paypal),
            'summary'        => $summary,
            'recentDonations'=> $recent,
            'topDonors'      => $topDonors,
            'targetForum'    => $targetForum,
            'thanksDonation' => $thanksDonation,
            'cancelled'      => isset($_GET['cancelled']),
            'errorMessage'   => $flashError,
            'csrf'           => Csrf::token(),
        ]);
    }

    public function createPayPalOrder(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $rawBody = file_get_contents('php://input');
        $json = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;
        $data = is_array($json) ? $json : $_POST;

        $csrfToken = (string) ($data['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if (!Csrf::verifySameOrigin() || !Csrf::verify($csrfToken)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Nieprawidłowy token bezpieczeństwa CSRF. Odśwież stronę.']);
            return;
        }

        if ($this->auth->isIpBanned() !== null) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Twój adres IP jest zablokowany.']);
            return;
        }

        $now = time();
        $donBucket = is_array($_SESSION['_vf_don_order_rl'] ?? null) ? $_SESSION['_vf_don_order_rl'] : [];
        $donBucket = array_values(array_filter($donBucket, static fn ($ts): bool => is_int($ts) && ($now - $ts) < 300));
        if (count($donBucket) >= 6) {
            $_SESSION['_vf_don_order_rl'] = $donBucket;
            $this->auth->logSecurityEvent('spam_blocked', null, 'Donation', 'Przekroczony limit tworzenia płatności PayPal (6 / 5 min).');
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Zbyt wiele prób rozpoczęcia płatności. Odczekaj kilka minut.']);
            return;
        }
        $donBucket[] = $now;
        $_SESSION['_vf_don_order_rl'] = $donBucket;

        $settings = $this->adminRepo->settings();
        if (($settings['donations_enabled'] ?? '1') !== '1') {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'Moduł dotacji jest obecnie wyłączony.']);
            return;
        }

        $paypal = new PayPalService($this->paypalEnvConfig, $settings);
        if (!$paypal->isConfigured()) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'error' => 'Administrator nie skonfigurował jeszcze kluczy API PayPal w ACP lub pliku .env.']);
            return;
        }

        $minAmount = max(1.0, (float) ($settings['donation_min_amount'] ?? 5));
        $amountRaw = str_replace(',', '.', (string) ($data['amount'] ?? '0'));
        $amount    = round((float) $amountRaw, 2);
        if (!is_finite($amount) || $amount < $minAmount || $amount > 10000.0) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Kwota dotacji musi wynosić od ' . $minAmount . ' do 10000.']);
            return;
        }

        $allowedCurrencies = ['PLN', 'EUR', 'USD', 'GBP'];
        $currency = strtoupper(trim((string) ($settings['donation_currency'] ?? 'PLN')));
        if (!in_array($currency, $allowedCurrencies, true)) {
            $currency = 'PLN';
        }

        $currentUser = $this->auth->currentMember();
        $allowAnon   = ($settings['donation_allow_anonymous'] ?? '1') === '1';
        $isAnonymous = $allowAnon && !empty($data['is_anonymous']);
        $guestName   = trim((string) ($data['donor_name'] ?? ''));
        $donorName   = $isAnonymous
            ? 'Anonimowy darczyńca'
            : ($currentUser !== null ? (string) $currentUser['username'] : ($guestName !== '' ? mb_substr($guestName, 0, 50) : 'Gość'));
        $message     = mb_substr(trim((string) ($data['message'] ?? '')), 0, 240);

        $siteName  = (string) ($settings['site_name'] ?? 'VeloForum');
        $origin    = $this->resolvePublicBaseUrl();
        $returnUrl = $origin . '/donations/paypal/return';
        $cancelUrl = $origin . '/donations/paypal/cancel';
        $customRef = 'VF-' . time() . '-' . ($currentUser !== null ? (int) $currentUser['id'] : 0);

        $order = $paypal->createOrder(
            $amount,
            $currency,
            'Dotacja dla społeczności ' . $siteName,
            $returnUrl,
            $cancelUrl,
            $customRef,
            $siteName
        );

        if (!$order['ok'] || empty($order['order_id']) || empty($order['approve_url'])) {
            http_response_code(502);
            echo json_encode(['ok' => false, 'error' => (string) ($order['error'] ?? 'Nie udało się utworzyć płatności PayPal.')]);
            return;
        }

        $this->donationRepo->createPending(
            (string) $order['order_id'],
            $currentUser !== null ? (int) $currentUser['id'] : null,
            $donorName,
            $isAnonymous,
            $amount,
            $currency,
            $message
        );

        echo json_encode([
            'ok'          => true,
            'order_id'    => (string) $order['order_id'],
            'approve_url' => (string) $order['approve_url'],
        ]);
    }

    public function paypalReturn(): void
    {
        $orderId = trim((string) ($_GET['token'] ?? ''));
        if (!PayPalService::isValidOrderId($orderId)) {
            $_SESSION['_vf_don_err'] = 'Brak prawidłowego tokenu zamówienia PayPal.';
            $this->view->redirect('/donations');
        }

        $donation = $this->donationRepo->findByOrderId($orderId);
        if ($donation === null) {
            $_SESSION['_vf_don_err'] = 'Nie znaleziono zamówienia dotacji w bazie forum.';
            $this->view->redirect('/donations');
        }

        // Idempotent handling: if already completed, just redirect to thank-you banner
        if ((string) $donation['status'] === 'completed') {
            $this->view->redirect('/donations?thanks=' . (int) $donation['id']);
        }

        $settings = $this->adminRepo->settings();
        $paypal   = new PayPalService($this->paypalEnvConfig, $settings);
        $capture  = $paypal->captureOrder($orderId);

        if (!$capture['ok']) {
            $_SESSION['_vf_don_err'] = (string) ($capture['error'] ?? 'Nie udało się potwierdzić płatności PayPal.');
            $this->view->redirect('/donations');
        }

        $expectedAmount = round((float) ($donation['amount'] ?? 0), 2);
        $expectedCurrency = strtoupper((string) ($donation['currency'] ?? 'PLN'));
        $capturedAmount = isset($capture['amount']) && (float) $capture['amount'] > 0
            ? round((float) $capture['amount'], 2)
            : $expectedAmount;
        $capturedCurrency = strtoupper((string) ($capture['currency'] ?? $expectedCurrency));

        if ($capturedCurrency !== $expectedCurrency || $capturedAmount < ($expectedAmount - 0.01)) {
            $_SESSION['_vf_don_err'] = 'Niezgodność kwoty lub waluty potwierdzonej przez PayPal. Skontaktuj się z administratorem.';
            $this->view->redirect('/donations');
        }

        $didTransition = $this->donationRepo->markCompletedAtomically(
            (int) $donation['id'],
            (string) ($capture['capture_id'] ?? ''),
            (string) ($capture['payer_email'] ?? ''),
            $capturedAmount
        );

        if ($didTransition) {
            $donation['amount'] = $capturedAmount;
            $this->finalizeCompletedDonation($donation, $settings);
        }

        $this->view->redirect('/donations?thanks=' . (int) $donation['id']);
    }

    public function paypalCancel(): void
    {
        $orderId = trim((string) ($_GET['token'] ?? ''));
        if ($orderId !== '' && PayPalService::isValidOrderId($orderId)) {
            $this->donationRepo->markCancelledByOrderId($orderId);
        }
        $this->view->redirect('/donations?cancelled=1');
    }

    /**
     * Awards optional reputation bonus and creates a formatted Thank-You Topic in the ACP-selected forum.
     *
     * @param array<string, mixed> $donation
     * @param array<string, string> $settings
     */
    public function finalizeCompletedDonation(array $donation, array $settings): ?int
    {
        $memberId = isset($donation['member_id']) ? (int) $donation['member_id'] : 0;
        $donAmount = (float) ($donation['amount'] ?? 0);
        $repBonus = self::calculateRepBonus($donAmount, $settings);
        if ($memberId > 0 && $repBonus > 0) {
            try {
                $this->db->prepare('UPDATE vf_members SET reputation_points = reputation_points + :pts WHERE id = :id')
                    ->execute(['pts' => $repBonus, 'id' => $memberId]);
            } catch (\Throwable) {
            }
        }

        if (($settings['donation_auto_topic'] ?? '1') !== '1') {
            $this->notifyDonorCompleted($memberId, $donation, null, $repBonus);
            return null;
        }

        $targetForumId = (int) ($settings['donation_forum_id'] ?? 0);
        $forum = $targetForumId > 0 ? $this->forumRepo->findById($targetForumId) : null;
        if ($forum === null || (int) ($forum['is_category'] ?? 0) === 1) {
            foreach ($this->forumRepo->allOrdered() as $fRow) {
                if ((int) ($fRow['is_category'] ?? 0) === 0) {
                    $forum = $fRow;
                    $targetForumId = (int) $fRow['id'];
                    break;
                }
            }
        }
        if ($forum === null || $targetForumId <= 0) {
            $this->notifyDonorCompleted($memberId, $donation, null, $repBonus);
            return null;
        }

        $summary     = $this->donationRepo->monthlySummary();
        $goalTarget  = max(10.0, (float) ($settings['donation_monthly_goal'] ?? 500));
        $goalRaised  = (float) $summary['raised'];
        $goalPercent = (int) min(100, round(($goalRaised / $goalTarget) * 100));

        $amount   = (float) ($donation['amount'] ?? 0);
        $currency = (string) ($donation['currency'] ?? ($settings['donation_currency'] ?? 'PLN'));
        $isAnon   = (int) ($donation['is_anonymous'] ?? 0) === 1;
        $donor    = $isAnon ? 'Anonimowy darczyńca' : (string) ($donation['donor_name'] ?? 'Wspierający');
        $rawMsg   = trim((string) ($donation['message'] ?? ''));
        $orderRef = (string) ($donation['paypal_order_id'] ?? ('#' . (int) ($donation['id'] ?? 0)));

        $amountStr = rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.');
        $raisedStr = rtrim(rtrim(number_format($goalRaised, 2, '.', ''), '0'), '.');
        $targetStr = rtrim(rtrim(number_format($goalTarget, 2, '.', ''), '0'), '.');

        $titleTpl = trim((string) ($settings['donation_topic_title'] ?? ''));
        if ($titleTpl === '') {
            $titleTpl = '💙 Nowa dotacja: {donor} wsparł(a) forum kwotą {amount} {currency}!';
        }
        $bodyTpl = trim((string) ($settings['donation_topic_body'] ?? ''));
        if ($bodyTpl === '') {
            $bodyTpl = '<p>Serdecznie dziękujemy <strong>{donor}</strong> za wsparcie społeczności kwotą <strong>{amount} {currency}</strong> przez PayPal!</p><p><strong>Wiadomość od wspierającego:</strong> {message}</p><p>Aktualny cel miesięczny: <strong>{goal_raised} / {goal_target} {currency} ({goal_percent}%)</strong>.</p>';
        }

        $title = str_replace(
            ['{donor}', '{amount}', '{currency}', '{message}', '{order_id}', '{goal_raised}', '{goal_target}', '{goal_percent}'],
            [$donor, $amountStr, $currency, $rawMsg !== '' ? $rawMsg : 'Brak wiadomości', $orderRef, $raisedStr, $targetStr, (string) $goalPercent],
            $titleTpl
        );
        $title = mb_substr($title, 0, 180);

        $safeDonor = htmlspecialchars($donor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeMsg   = htmlspecialchars($rawMsg !== '' ? $rawMsg : 'Brak dodatkowej wiadomości.', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeOrder = htmlspecialchars($orderRef, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $bodyHtml  = str_replace(
            ['{donor}', '{amount}', '{currency}', '{message}', '{order_id}', '{goal_raised}', '{goal_target}', '{goal_percent}'],
            [$safeDonor, $amountStr, $currency, $safeMsg, $safeOrder, $raisedStr, $targetStr, (string) $goalPercent],
            $bodyTpl
        );
        $bodyHtml = $this->sanitizeTemplateHtml($bodyHtml);

        $authorId   = (!$isAnon && $memberId > 0) ? $memberId : $this->resolveFallbackAdminId();
        $authorName = (!$isAnon && $memberId > 0) ? $donor : $this->resolveMemberUsername($authorId);

        if ($authorId <= 0) {
            $this->notifyDonorCompleted($memberId, $donation, null, $repBonus);
            return null;
        }

        try {
            $topicId = $this->topicRepo->createTopic(
                $targetForumId,
                $authorId,
                $authorName,
                $title,
                $bodyHtml,
                (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
                true,
                null
            );
            $this->donationRepo->attachTopic((int) $donation['id'], $topicId);
            $this->notifyDonorCompleted($memberId, $donation, $topicId, $repBonus);
            return $topicId;
        } catch (\Throwable) {
            $this->notifyDonorCompleted($memberId, $donation, null, $repBonus);
            return null;
        }
    }

    /** @param array<string, mixed> $donation */
    private function notifyDonorCompleted(int $memberId, array $donation, ?int $topicId, int $repBonus): void
    {
        if ($this->notifications === null || $memberId <= 0) {
            return;
        }
        try {
            $amount = rtrim(rtrim(number_format((float) ($donation['amount'] ?? 0), 2, '.', ''), '0'), '.');
            $curr = strtoupper((string) ($donation['currency'] ?? 'PLN'));
            $bonusTxt = $repBonus > 0 ? " Przyznano +{$repBonus} pkt reputacji." : '';
            $this->notifications->create(
                $memberId,
                null,
                'System dotacji',
                'donation',
                $topicId,
                null,
                "Dziękujemy! Twoja dotacja {$amount} {$curr} została zaksięgowana.{$bonusTxt}"
            );
        } catch (\Throwable) {
        }
    }

    /**
     * @param array<string, string> $settings
     * @return array<string, mixed>
     */
    private function extractDonationConfig(array $settings, PayPalService $paypal): array
    {
        $presetsRaw = (string) ($settings['donation_presets'] ?? '10,25,50,100');
        $presets = [];
        foreach (preg_split('/[,\s;]+/', $presetsRaw) ?: [] as $part) {
            $val = (float) str_replace(',', '.', trim($part));
            if ($val >= 1.0 && $val <= 10000.0) {
                $presets[] = round($val, 2);
            }
        }
        if ($presets === []) {
            $presets = [10, 25, 50, 100];
        }

        $repTiers = self::parseReputationTiers($settings);

        return [
            'enabled'         => ($settings['donations_enabled'] ?? '1') === '1',
            'paypal_ready'    => $paypal->isConfigured(),
            'paypal_mode'     => $paypal->mode(),
            'currency'        => strtoupper((string) ($settings['donation_currency'] ?? 'PLN')),
            'monthly_goal'    => max(10.0, (float) ($settings['donation_monthly_goal'] ?? 500)),
            'min_amount'      => max(1.0, (float) ($settings['donation_min_amount'] ?? 5)),
            'presets'         => array_slice($presets, 0, 6),
            'auto_topic'      => ($settings['donation_auto_topic'] ?? '1') === '1',
            'rep_bonus'       => max(0, (int) ($settings['donation_rep_bonus'] ?? 15)),
            'rep_tiers'       => $repTiers,
            'allow_anonymous' => ($settings['donation_allow_anonymous'] ?? '1') === '1',
            'description'     => (string) ($settings['donation_description'] ?? 'Twoje wsparcie pomaga utrzymać serwer, opłacić domenę oraz rozwijać nowe funkcje społeczności.'),
        ];
    }

    /**
     * Parses configured donation reputation tiers from settings JSON.
     *
     * @param array<string, string> $settings
     * @return list<array{min_amount: float, rep: int}>
     */
    public static function parseReputationTiers(array $settings): array
    {
        $raw = trim((string) ($settings['donation_rep_tiers_json'] ?? ''));
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        $byAmount = [];
        foreach ($decoded as $item) {
            if (!is_array($item)) {
                continue;
            }
            $amt = round((float) str_replace(',', '.', (string) ($item['min_amount'] ?? 0)), 2);
            $rep = max(0, min(10000, (int) ($item['rep'] ?? 0)));
            if ($amt >= 1.0 && $amt <= 10000.0) {
                $key = number_format($amt, 2, '.', '');
                $byAmount[$key] = ['min_amount' => $amt, 'rep' => $rep];
            }
        }
        $tiers = array_values($byAmount);
        usort($tiers, static fn (array $a, array $b): int => $a['min_amount'] <=> $b['min_amount']);
        return array_slice($tiers, 0, 12);
    }

    /**
     * Calculates reputation reward for a given donation amount.
     * Uses configured thresholds if present (highest matching min_amount), otherwise falls back to flat donation_rep_bonus.
     *
     * @param array<string, string> $settings
     */
    public static function calculateRepBonus(float $amount, array $settings): int
    {
        $tiers = self::parseReputationTiers($settings);
        if ($tiers !== []) {
            $awarded = 0;
            foreach ($tiers as $t) {
                if ($amount + 0.0001 >= $t['min_amount']) {
                    $awarded = (int) $t['rep'];
                }
            }
            return $awarded;
        }
        return max(0, min(5000, (int) ($settings['donation_rep_bonus'] ?? 15)));
    }

    private function resolvePublicBaseUrl(): string
    {
        $configured = rtrim(trim($this->canonicalBase), '/');
        if (
            $configured !== ''
            && preg_match('#^https?://#i', $configured) === 1
            && !preg_match('#^https?://(localhost|127\.0\.0\.1)(:|/|$)#i', $configured)
        ) {
            return $configured;
        }

        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
            || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
        $host = trim((string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($host !== '' && preg_match('/^[a-zA-Z0-9.\-:]+$/', $host)) {
            $scheme = $https ? 'https' : 'http';
            $scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? ''))), '/');
            $base = ($scriptDir === '' || $scriptDir === '/') ? '' : $scriptDir;
            return $scheme . '://' . $host . $base;
        }
        return $configured !== '' ? $configured : 'http://localhost';
    }

    private function resolveFallbackAdminId(): int
    {
        try {
            $id = (int) $this->db->query(
                'SELECT m.id FROM vf_members m INNER JOIN vf_groups g ON g.id = m.primary_group_id WHERE g.is_admin = 1 ORDER BY m.id ASC LIMIT 1'
            )->fetchColumn();
            if ($id > 0) {
                return $id;
            }
            return (int) $this->db->query('SELECT id FROM vf_members ORDER BY id ASC LIMIT 1')->fetchColumn();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function resolveMemberUsername(int $memberId): string
    {
        if ($memberId <= 0) {
            return 'System';
        }
        try {
            $stmt = $this->db->prepare('SELECT username FROM vf_members WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $memberId]);
            $name = (string) $stmt->fetchColumn();
            return $name !== '' ? $name : 'System';
        } catch (\Throwable) {
            return 'System';
        }
    }

    private function sanitizeTemplateHtml(string $html): string
    {
        return HtmlSanitizer::clean($html);
    }
}
