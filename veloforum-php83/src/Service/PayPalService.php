<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Real PayPal Orders v2 REST API client using native PHP cURL (zero external dependencies).
 * Supports Sandbox (api-m.sandbox.paypal.com) and Live (api-m.paypal.com).
 */
final class PayPalService
{
    private string $mode;
    private string $clientId;
    private string $clientSecret;

    /**
     * @param array<string, mixed> $envConfig
     * @param array<string, string> $siteSettings
     */
    public function __construct(array $envConfig = [], array $siteSettings = [])
    {
        $envMode = strtolower(trim((string) ($envConfig['mode'] ?? '')));
        $dbMode  = strtolower(trim((string) ($siteSettings['paypal_mode'] ?? 'sandbox')));
        $resolvedMode = $envMode !== '' ? $envMode : $dbMode;
        $this->mode = $resolvedMode === 'live' ? 'live' : 'sandbox';

        $envId = trim((string) ($envConfig['client_id'] ?? ''));
        $dbId  = trim((string) ($siteSettings['paypal_client_id'] ?? ''));
        $this->clientId = $envId !== '' ? $envId : $dbId;

        $envSecret = trim((string) ($envConfig['client_secret'] ?? ''));
        $dbSecret  = trim((string) ($siteSettings['paypal_client_secret'] ?? ''));
        $this->clientSecret = $envSecret !== '' ? $envSecret : $dbSecret;
    }

    public function mode(): string
    {
        return $this->mode;
    }

    public function isConfigured(): bool
    {
        return $this->clientId !== '' && $this->clientSecret !== '';
    }

    public function hasSecret(): bool
    {
        return $this->clientSecret !== '';
    }

    public function baseUrl(): string
    {
        return $this->mode === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }

    public static function isValidOrderId(string $orderId): bool
    {
        return (bool) preg_match('/^[A-Z0-9]{10,36}$/', $orderId);
    }

    public static function isSafePayPalApproveUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower((string) ($parts['host'] ?? ''));
        if ($scheme !== 'https' || $host === '') {
            return false;
        }
        return $host === 'paypal.com' || str_ends_with($host, '.paypal.com');
    }

    /**
     * @return array{ok: bool, token?: string, error?: string}
     */
    public function getAccessToken(): array
    {
        if (!$this->isConfigured()) {
            return ['ok' => false, 'error' => 'Brak konfiguracji kluczy PayPal (Client ID / Client Secret).'];
        }
        if (!function_exists('curl_init')) {
            return ['ok' => false, 'error' => 'Rozszerzenie PHP cURL nie jest dostępne na serwerze.'];
        }

        $ch = curl_init($this->baseUrl() . '/v1/oauth2/token');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => 'grant_type=client_credentials',
            CURLOPT_USERPWD        => $this->clientId . ':' . $this->clientSecret,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'Accept-Language: pl_PL',
                'Content-Type: application/x-www-form-urlencoded',
            ],
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Błąd połączenia z PayPal: ' . ($err !== '' ? $err : 'timeout')];
        }

        $decoded = json_decode((string) $raw, true);
        if ($code < 200 || $code >= 300 || !is_array($decoded) || empty($decoded['access_token'])) {
            $detail = is_array($decoded)
                ? (string) ($decoded['error_description'] ?? $decoded['error'] ?? ('HTTP ' . $code))
                : ('HTTP ' . $code);
            return ['ok' => false, 'error' => 'Autoryzacja PayPal nie powiodła się: ' . $detail];
        }

        return ['ok' => true, 'token' => (string) $decoded['access_token']];
    }

    /**
     * @return array{ok: bool, message: string, mode: string}
     */
    public function testConnection(): array
    {
        $res = $this->getAccessToken();
        if (!$res['ok']) {
            return [
                'ok'      => false,
                'message' => (string) ($res['error'] ?? 'Nie udało się połączyć z API PayPal.'),
                'mode'    => $this->mode,
            ];
        }
        return [
            'ok'      => true,
            'message' => 'Połączenie z PayPal Orders v2 API (' . strtoupper($this->mode) . ') działa poprawnie — token OAuth2 został wydany.',
            'mode'    => $this->mode,
        ];
    }

    /**
     * Creates a PayPal Orders v2 order and returns the validated checkout approval URL.
     *
     * @return array{ok: bool, order_id?: string, approve_url?: string, error?: string}
     */
    public function createOrder(
        float $amount,
        string $currency,
        string $description,
        string $returnUrl,
        string $cancelUrl,
        string $customRef,
        string $brandName
    ): array {
        $auth = $this->getAccessToken();
        if (!$auth['ok'] || empty($auth['token'])) {
            return ['ok' => false, 'error' => (string) ($auth['error'] ?? 'Brak tokenu PayPal.')];
        }

        $formattedAmount = number_format($amount, 2, '.', '');
        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => substr($customRef, 0, 64),
                'description'  => mb_substr($description, 0, 120),
                'amount'       => [
                    'currency_code' => strtoupper($currency),
                    'value'         => $formattedAmount,
                ],
            ]],
            'application_context' => [
                'brand_name'          => mb_substr($brandName, 0, 60),
                'landing_page'        => 'LOGIN',
                'shipping_preference' => 'NO_SHIPPING',
                'user_action'         => 'PAY_NOW',
                'return_url'          => $returnUrl,
                'cancel_url'          => $cancelUrl,
            ],
        ];

        $resp = $this->apiRequest('POST', '/v2/checkout/orders', (string) $auth['token'], $payload);
        if (!$resp['ok']) {
            return ['ok' => false, 'error' => (string) ($resp['error'] ?? 'Nie udało się utworzyć zamówienia PayPal.')];
        }

        $data    = $resp['data'] ?? [];
        $orderId = (string) ($data['id'] ?? '');
        if (!self::isValidOrderId($orderId)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy identyfikator zamówienia zwrócony przez PayPal.'];
        }

        $approveUrl = '';
        foreach ((array) ($data['links'] ?? []) as $link) {
            if (!is_array($link)) {
                continue;
            }
            $rel = (string) ($link['rel'] ?? '');
            if ($rel === 'approve' || $rel === 'payer-action') {
                $approveUrl = (string) ($link['href'] ?? '');
                break;
            }
        }

        if ($approveUrl === '' || !self::isSafePayPalApproveUrl($approveUrl)) {
            return ['ok' => false, 'error' => 'PayPal nie zwrócił bezpiecznego adresu autoryzacji płatności.'];
        }

        return [
            'ok'          => true,
            'order_id'    => $orderId,
            'approve_url' => $approveUrl,
        ];
    }

    /**
     * Captures an approved PayPal Orders v2 order server-side.
     *
     * @return array{ok: bool, status?: string, capture_id?: string, amount?: float, currency?: string, payer_email?: string, error?: string}
     */
    public function captureOrder(string $orderId): array
    {
        if (!self::isValidOrderId($orderId)) {
            return ['ok' => false, 'error' => 'Nieprawidłowy format identyfikatora zamówienia PayPal.'];
        }

        $auth = $this->getAccessToken();
        if (!$auth['ok'] || empty($auth['token'])) {
            return ['ok' => false, 'error' => (string) ($auth['error'] ?? 'Brak tokenu PayPal.')];
        }

        $resp = $this->apiRequest('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', (string) $auth['token'], (object) []);
        if (!$resp['ok']) {
            return ['ok' => false, 'error' => (string) ($resp['error'] ?? 'Nie udało się przechwycić płatności PayPal.')];
        }

        $data   = $resp['data'] ?? [];
        $status = strtoupper((string) ($data['status'] ?? ''));
        $capture = $data['purchase_units'][0]['payments']['captures'][0] ?? null;
        $captureStatus = is_array($capture) ? strtoupper((string) ($capture['status'] ?? '')) : '';

        if ($status !== 'COMPLETED' && $captureStatus !== 'COMPLETED') {
            return ['ok' => false, 'error' => 'Płatność nie została jeszcze ukończona (status: ' . ($status ?: 'UNKNOWN') . ').'];
        }

        $captureId  = is_array($capture) ? (string) ($capture['id'] ?? '') : '';
        $capAmount  = is_array($capture) && isset($capture['amount']['value']) ? (float) $capture['amount']['value'] : 0.0;
        $capCurr    = is_array($capture) && isset($capture['amount']['currency_code']) ? strtoupper((string) $capture['amount']['currency_code']) : '';
        $payerEmail = (string) ($data['payer']['email_address'] ?? '');

        return [
            'ok'          => true,
            'status'      => 'COMPLETED',
            'capture_id'  => $captureId,
            'amount'      => $capAmount,
            'currency'    => $capCurr,
            'payer_email' => $payerEmail,
        ];
    }

    /**
     * @param array<string, mixed>|object|null $body
     * @return array{ok: bool, data?: array<string, mixed>, error?: string}
     */
    private function apiRequest(string $method, string $path, string $token, array|object|null $body = null): array
    {
        $ch = curl_init($this->baseUrl() . $path);
        $headers = [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json',
            'Accept: application/json',
            'Prefer: return=representation',
        ];
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => 14,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        curl_setopt_array($ch, $opts);

        $raw  = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err  = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => 'Błąd sieci PayPal: ' . ($err !== '' ? $err : 'timeout')];
        }

        $decoded = json_decode((string) $raw, true);
        if ($code < 200 || $code >= 300 || !is_array($decoded)) {
            $detail = is_array($decoded)
                ? (string) ($decoded['details'][0]['description'] ?? $decoded['message'] ?? ('HTTP ' . $code))
                : ('HTTP ' . $code);
            return ['ok' => false, 'error' => 'PayPal API zwróciło błąd: ' . $detail];
        }

        return ['ok' => true, 'data' => $decoded];
    }
}
