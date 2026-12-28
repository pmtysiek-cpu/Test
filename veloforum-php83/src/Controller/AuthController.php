<?php

declare(strict_types=1);

namespace VeloForum\Controller;

use VeloForum\Core\Csrf;
use VeloForum\Core\View;
use VeloForum\Repository\AdminRepository;
use VeloForum\Service\AuthService;
use VeloForum\Service\CaptchaService;
use VeloForum\Service\MailService;

final class AuthController
{
    public function __construct(
        private readonly View $view,
        private readonly AuthService $auth,
        private readonly ?AdminRepository $admin = null,
        private readonly ?CaptchaService $captcha = null,
        private readonly ?MailService $mail = null,
        private readonly string $canonicalBase = ''
    ) {
    }

    /** @return array<string, string> */
    private function authSettings(): array
    {
        return $this->admin ? $this->admin->settings() : [];
    }

    private function formatWaitTime(int $seconds): string
    {
        $sec = max(1, $seconds);
        $mins = intdiv($sec, 60);
        $rem = $sec % 60;
        if ($mins > 0) {
            return $rem > 0 ? "{$mins} min {$rem} sek." : "{$mins} min";
        }
        return "{$sec} sek.";
    }

    private function buildVerifyUrl(string $rawToken): string
    {
        $base = rtrim($this->canonicalBase, '/');
        if ($base === '') {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
            $scheme = $isHttps ? 'https' : 'http';
            $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            $base = $scheme . '://' . $host;
        }
        return $base . '/verify-email?token=' . rawurlencode($rawToken);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function renderAuthPage(string $pageTitle, ?string $error = null, array $extra = []): void
    {
        $settings = $this->authSettings();
        $registrationEnabled = ($settings['registration_enabled'] ?? '1') === '1';
        $captchaEnabled = ($settings['auth_captcha_enabled'] ?? '1') === '1';
        $captchaType = ($settings['auth_captcha_type'] ?? 'code') === 'math' ? 'math' : 'code';
        $captchaData = ($captchaEnabled && $this->captcha !== null)
            ? $this->captcha->generate($captchaType)
            : null;
        $attemptStatus = $this->auth->getLoginAttemptStatus((string) ($extra['prefillLogin'] ?? ''));

        $this->view->render('login', array_merge([
            'pageTitle'               => $pageTitle,
            'error'                   => $error,
            'regError'                => null,
            'currentUser'             => $this->auth->currentMember(),
            'registrationEnabled'     => $registrationEnabled,
            'emailVerificationOn'     => ($settings['email_verification_enabled'] ?? '1') === '1',
            'captchaEnabled'          => $captchaEnabled,
            'captchaData'             => $captchaData,
            'attemptStatus'           => $attemptStatus,
            'prefillLogin'            => '',
            'prefillRegUsername'      => '',
            'prefillRegEmail'         => '',
            'verifySuccess'           => null,
            'verifyError'             => null,
            'verificationPendingEmail'=> null,
            'resendMessage'           => null,
            'showResendBox'           => false,
            'resendEmailPrefill'      => '',
        ], $extra));
    }

    public function loginForm(): void
    {
        $this->renderAuthPage('Logowanie i rejestracja');
    }

    public function apiRefreshCaptcha(): void
    {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $settings = $this->authSettings();
        $captchaType = ($settings['auth_captcha_type'] ?? 'code') === 'math' ? 'math' : 'code';
        if ($this->captcha === null) {
            http_response_code(503);
            echo json_encode(['ok' => false, 'error' => 'CAPTCHA niedostępna'], JSON_UNESCAPED_UNICODE);
            return;
        }
        if (!$this->captcha->allowRefresh()) {
            http_response_code(429);
            echo json_encode(['ok' => false, 'error' => 'Zbyt wiele odświeżeń CAPTCHA. Odczekaj chwilę.'], JSON_UNESCAPED_UNICODE);
            return;
        }
        $data = $this->captcha->generate($captchaType);
        echo json_encode([
            'ok'     => true,
            'svg'    => $data['svg'],
            'prompt' => $data['prompt'],
            'token'  => $data['token'],
            'type'   => $data['type'],
        ], JSON_UNESCAPED_UNICODE);
    }

    public function login(): void
    {
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            Csrf::token();
            $this->renderAuthPage(
                'Logowanie',
                'Sesja formularza wygasła lub została odświeżona w innej karcie. Kliknij ponownie „Zaloguj się”.',
                ['prefillLogin' => trim((string) ($_POST['login'] ?? ''))]
            );
            return;
        }

        if (trim((string) ($_POST['vf_login_hp'] ?? '')) !== '') {
            $this->auth->logSecurityEvent('spam_blocked', null, 'Bot', 'Wypełniono ukryte pole honeypot na formularzu logowania.');
            $this->renderAuthPage('Logowanie', 'Weryfikacja anty-bot nie powiodła się. Odśwież stronę i spróbuj ponownie.');
            return;
        }

        $ipBan = $this->auth->isIpBanned();
        if ($ipBan !== null) {
            $reason = trim((string) ($ipBan['reason'] ?? ''));
            $this->renderAuthPage(
                'Logowanie',
                'Dostęp z tego adresu IP został zablokowany przez administrację.' . ($reason !== '' ? ' Powód: ' . $reason : '')
            );
            return;
        }

        $login = trim((string) ($_POST['login'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $statusBefore = $this->auth->getLoginAttemptStatus($login);
        if ($statusBefore['limited']) {
            $this->renderAuthPage(
                'Logowanie',
                'Przekroczono limit ' . $statusBefore['max'] . ' nieudanych prób logowania. Odczekaj ' . $this->formatWaitTime($statusBefore['retry_after_sec']) . '.',
                ['prefillLogin' => $login]
            );
            return;
        }

        $member = $this->auth->attemptLogin($login, $password);
        if (!$member) {
            if ($this->auth->lastLoginErrorCode() === 'email_unverified') {
                $unverifiedEmail = (string) ($this->auth->lastUnverifiedEmail() ?? $login);
                $this->renderAuthPage(
                    'Logowanie — wymagana aktywacja e-mail',
                    'Brak dostępu: Twoje konto oczekuje na potwierdzenie adresu e-mail. Kliknij link aktywacyjny w wiadomości e-mail, aby uzyskać pełny dostęp do forum.',
                    [
                        'prefillLogin'       => $login,
                        'showResendBox'      => true,
                        'resendEmailPrefill' => $unverifiedEmail,
                    ]
                );
                return;
            }

            $statusAfter = $this->auth->getLoginAttemptStatus($login);
            if ($statusAfter['limited']) {
                $msg = 'Konto zostało tymczasowo zablokowane na ' . $statusAfter['lockout_minutes'] . ' min po ' . $statusAfter['max'] . ' nieudanych próbach logowania.';
            } else {
                $msg = 'Nieprawidłowy login/e-mail lub hasło. Pozostało prób: ' . $statusAfter['remaining'] . ' z ' . $statusAfter['max'] . '.';
            }
            $this->renderAuthPage('Logowanie', $msg, ['prefillLogin' => $login]);
            return;
        }

        View::redirect('/');
    }

    public function register(): void
    {
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            Csrf::token();
            $this->renderAuthPage('Rejestracja', null, [
                'regError'           => 'Sesja formularza wygasła lub została odświeżona. Wyślij formularz rejestracji ponownie.',
                'prefillRegUsername' => trim((string) ($_POST['username'] ?? '')),
                'prefillRegEmail'    => trim((string) ($_POST['email'] ?? '')),
            ]);
            return;
        }

        if ($this->auth->isIpBanned() !== null) {
            $this->renderAuthPage('Rejestracja', null, [
                'regError' => 'Rejestracja z tego adresu IP została zablokowana przez administrację.',
            ]);
            return;
        }

        $settings = $this->authSettings();
        if (($settings['registration_enabled'] ?? '1') !== '1') {
            $this->renderAuthPage('Rejestracja', null, [
                'regError' => 'Rejestracja nowych kont została wyłączona przez administratora.',
            ]);
            return;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

        $captchaEnabled = ($settings['auth_captcha_enabled'] ?? '1') === '1';
        if ($captchaEnabled && $this->captcha !== null) {
            $capCheck = $this->captcha->verify(
                (string) ($_POST['captcha_answer'] ?? ''),
                (string) ($_POST['captcha_token'] ?? ''),
                (string) ($_POST['vf_website_hp'] ?? '')
            );
            if (!$capCheck['ok']) {
                $this->renderAuthPage('Rejestracja', null, [
                    'regError'           => $capCheck['error'] ?? 'Niepoprawna weryfikacja CAPTCHA.',
                    'prefillRegUsername' => $username,
                    'prefillRegEmail'    => $email,
                ]);
                return;
            }
        }

        if (mb_strlen($username) < 3 || mb_strlen($username) > 64 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($password) < 8) {
            $this->renderAuthPage('Rejestracja', null, [
                'regError'           => 'Podaj poprawny login (3–64 znaki), e-mail oraz hasło (min. 8 znaków).',
                'prefillRegUsername' => $username,
                'prefillRegEmail'    => $email,
            ]);
            return;
        }

        if ($passwordConfirm !== '' && !hash_equals($password, $passwordConfirm)) {
            $this->renderAuthPage('Rejestracja', null, [
                'regError'           => 'Podane hasła nie są identyczne.',
                'prefillRegUsername' => $username,
                'prefillRegEmail'    => $email,
            ]);
            return;
        }

        $requireVerify = ($settings['email_verification_enabled'] ?? '1') === '1';
        $expiryHours = max(1, min(168, (int) ($settings['email_verification_expiry_hours'] ?? 24)));

        $result = $this->auth->register($username, $email, $password, $requireVerify, $expiryHours);
        if (!$result['ok']) {
            $this->renderAuthPage('Rejestracja', null, [
                'regError'           => $result['error'] ?? 'Błąd rejestracji.',
                'prefillRegUsername' => $username,
                'prefillRegEmail'    => $email,
            ]);
            return;
        }

        if (!empty($result['requires_verification']) && !empty($result['verify_token'])) {
            $verifyUrl = $this->buildVerifyUrl((string) $result['verify_token']);
            if ($this->mail !== null) {
                $this->mail->sendVerificationEmail($settings, $email, $username, $verifyUrl, $expiryHours);
            }
            $this->renderAuthPage('Potwierdź adres e-mail', null, [
                'verificationPendingEmail' => mb_strtolower($email),
                'showResendBox'            => true,
                'resendEmailPrefill'       => mb_strtolower($email),
                'prefillLogin'             => $username,
            ]);
            return;
        }

        $this->auth->attemptLogin($username, $password);
        View::redirect('/');
    }

    public function verifyEmail(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $res = $this->auth->verifyEmailToken($token);
        if (!$res['ok']) {
            $this->renderAuthPage('Weryfikacja adresu e-mail', null, [
                'verifyError'   => $res['error'] ?? 'Nie udało się potwierdzić adresu e-mail.',
                'showResendBox' => true,
            ]);
            return;
        }

        $this->renderAuthPage('Konto aktywowane', null, [
            'verifySuccess' => 'Twój adres e-mail został pomyślnie potwierdzony! Pełna rejestracja zakończona — możesz się teraz zalogować.',
            'prefillLogin'  => (string) ($res['username'] ?? ''),
        ]);
    }

    public function resendVerification(): void
    {
        if (!Csrf::verifySameOrigin() || !Csrf::verify($_POST['_csrf'] ?? null)) {
            Csrf::token();
            $this->renderAuthPage('Ponowna wysyłka aktywacji', null, [
                'resendMessage'      => 'Sesja formularza wygasła. Kliknij ponownie, aby wysłać link aktywacyjny.',
                'showResendBox'      => true,
                'resendEmailPrefill' => trim((string) ($_POST['email'] ?? '')),
            ]);
            return;
        }

        if ($this->auth->isIpBanned() !== null) {
            $this->renderAuthPage('Ponowna wysyłka aktywacji', null, [
                'resendMessage' => 'Ta operacja jest zablokowana dla Twojego adresu IP.',
                'showResendBox' => true,
            ]);
            return;
        }

        $now = time();
        $resendBucket = is_array($_SESSION['_vf_resend_rl'] ?? null) ? $_SESSION['_vf_resend_rl'] : [];
        $resendBucket = array_values(array_filter($resendBucket, static fn ($ts): bool => is_int($ts) && ($now - $ts) < 600));
        if (count($resendBucket) >= 4) {
            $_SESSION['_vf_resend_rl'] = $resendBucket;
            $this->auth->logSecurityEvent('spam_blocked', null, 'VerifyResend', 'Przekroczono limit ponownej wysyłki linku aktywacyjnego.');
            $this->renderAuthPage('Ponowna wysyłka aktywacji', null, [
                'resendMessage' => 'Zbyt wiele prób ponownego wysłania linku. Odczekaj kilka minut i spróbuj ponownie.',
                'showResendBox' => true,
            ]);
            return;
        }
        $resendBucket[] = $now;
        $_SESSION['_vf_resend_rl'] = $resendBucket;

        $identifier = trim((string) ($_POST['email'] ?? ''));
        $settings = $this->authSettings();
        $expiryHours = max(1, min(168, (int) ($settings['email_verification_expiry_hours'] ?? 24)));
        $res = $this->auth->resendVerificationToken($identifier, $expiryHours);

        if (!empty($res['ok']) && !empty($res['verify_token']) && !empty($res['email'])) {
            $verifyUrl = $this->buildVerifyUrl((string) $res['verify_token']);
            if ($this->mail !== null) {
                $this->mail->sendVerificationEmail(
                    $settings,
                    (string) $res['email'],
                    (string) ($res['username'] ?? 'Użytkownik'),
                    $verifyUrl,
                    $expiryHours
                );
            }
            $this->renderAuthPage('Ponowna wysyłka aktywacji', null, [
                'resendMessage'      => 'Jeśli wskazane konto oczekuje na aktywację, wysłano nowy jednorazowy link aktywacyjny. Sprawdź skrzynkę odbiorczą (oraz folder SPAM).',
                'showResendBox'      => true,
                'resendEmailPrefill' => $identifier,
            ]);
            return;
        }

        $this->renderAuthPage('Ponowna wysyłka aktywacji', null, [
            'resendMessage'      => $res['error'] ?? 'Jeśli wskazane konto oczekuje na aktywację, wysłano nową wiadomość e-mail.',
            'showResendBox'      => true,
            'resendEmailPrefill' => $identifier,
        ]);
    }

    public function logout(): void
    {
        if (!Csrf::verifySameOrigin()) {
            http_response_code(403);
            exit('Nieprawidłowe źródło żądania.');
        }
        if ($this->auth->currentMember() === null) {
            View::redirect('/');
        }
        if (!Csrf::verify($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            exit('Nieprawidłowy token CSRF. Odśwież stronę i spróbuj ponownie.');
        }
        $this->auth->logout();
        View::redirect('/');
    }
}
