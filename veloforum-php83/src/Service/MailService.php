<?php

declare(strict_types=1);

namespace VeloForum\Service;

/**
 * Bezpieczna wysyłka wiadomości e-mail (potwierdzenie rejestracji) z szablonem
 * konfigurowanym w ACP, ochroną przed wstrzykiwaniem nagłówków (CRLF) oraz XSS.
 */
final class MailService
{
    public static function defaultVerifySubject(): string
    {
        return '[{{site_name}}] Potwierdź swój adres e-mail, aby aktywować konto';
    }

    public static function defaultVerifyTemplate(): string
    {
        return <<<'HTML'
<div style="font-family:Inter,Segoe UI,Arial,sans-serif;max-width:560px;margin:0 auto;padding:24px;background:#ffffff;border:1px solid #e2e8f0;border-radius:12px;color:#0f172a;">
  <h2 style="margin:0 0 12px;font-size:20px;color:#0f172a;">Witaj {{username}} w {{site_name}}!</h2>
  <p style="margin:0 0 14px;font-size:14px;line-height:1.6;color:#334155;">
    Dziękujemy za rejestrację konta na adres <strong>{{email}}</strong>. Aby uzyskać pełny dostęp do forum, potwierdź swój adres e-mail klikając poniższy przycisk:
  </p>
  <p style="margin:20px 0;">
    <a href="{{verify_url}}" style="display:inline-block;padding:11px 20px;background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:14px;">
      Potwierdź adres e-mail i aktywuj konto
    </a>
  </p>
  <p style="margin:0 0 8px;font-size:12px;line-height:1.5;color:#64748b;">
    Link aktywacyjny jest jednorazowy i ważny przez <strong>{{expires_hours}} godz.</strong> Do momentu potwierdzenia konto pozostaje zablokowane.
  </p>
  <p style="margin:0;font-size:12px;line-height:1.5;color:#94a3b8;word-break:break-all;">
    Jeśli przycisk nie działa, skopiuj link: {{verify_url}}
  </p>
</div>
HTML;
    }

    /**
     * Usuwa znaki CR/LF/NUL z nagłówków e-mail (ochrona przed header injection).
     */
    private static function stripHeaderInjection(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], '', $value));
    }

    private static function encodeMimeHeader(string $value): string
    {
        $clean = self::stripHeaderInjection($value);
        if ($clean === '') {
            return '';
        }
        return '=?UTF-8?B?' . base64_encode($clean) . '?=';
    }

    /**
     * @param array{username: string, email: string, site_name: string, verify_url: string, expires_hours: string|int} $vars
     */
    public function renderSubject(?string $subjectTemplate, array $vars): string
    {
        $source = trim((string) $subjectTemplate);
        if ($source === '') {
            $source = self::defaultVerifySubject();
        }
        $rendered = preg_replace_callback(
            '/\{\{\s*(username|email|site_name|verify_url|expires_hours)\s*\}\}/i',
            static function (array $m) use ($vars): string {
                $key = strtolower($m[1]);
                return (string) ($vars[$key] ?? '');
            },
            $source
        ) ?? $source;

        return mb_substr(self::stripHeaderInjection($rendered), 0, 180);
    }

    /**
     * @param array{username: string, email: string, site_name: string, verify_url: string, expires_hours: string|int} $vars
     */
    public function renderTemplate(?string $bodyTemplate, array $vars): string
    {
        $source = trim((string) $bodyTemplate);
        if ($source === '') {
            $source = self::defaultVerifyTemplate();
        }

        $looksLikeHtml = (bool) preg_match('/<[a-z][\s\S]*>/i', $source);
        if (!$looksLikeHtml) {
            $source = '<div style="font-family:Inter,Arial,sans-serif;font-size:14px;line-height:1.6;color:#0f172a;">'
                . nl2br(htmlspecialchars($source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
                . '</div>';
        }

        $safeUrl = trim((string) ($vars['verify_url'] ?? ''));
        if (!preg_match('#^https?://#i', $safeUrl)) {
            $safeUrl = '#verify-email';
        }

        $escapedVars = [
            'username'      => htmlspecialchars((string) ($vars['username'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'email'         => htmlspecialchars((string) ($vars['email'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'site_name'     => htmlspecialchars((string) ($vars['site_name'] ?? 'VeloForum'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'verify_url'    => htmlspecialchars($safeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            'expires_hours' => htmlspecialchars((string) ($vars['expires_hours'] ?? '24'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
        ];

        $replaced = preg_replace_callback(
            '/\{\{\s*(username|email|site_name|verify_url|expires_hours)\s*\}\}/i',
            static function (array $m) use ($escapedVars): string {
                $key = strtolower($m[1]);
                return $escapedVars[$key] ?? '';
            },
            $source
        ) ?? $source;

        return self::sanitizeEmailHtml($replaced);
    }

    public static function sanitizeEmailHtml(string $html): string
    {
        $cleaned = preg_replace(
            '#<\s*(script|iframe|object|embed|form|input|button|textarea|select|meta|link|base|style|svg|math)[^>]*>[\s\S]*?<\s*/\s*\1\s*>#i',
            '',
            $html
        ) ?? $html;
        $cleaned = preg_replace(
            '#<\s*(script|iframe|object|embed|form|input|meta|link|base)[^>]*/?\s*>#i',
            '',
            $cleaned
        ) ?? $cleaned;
        $cleaned = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('/javascript\s*:/i', '', $cleaned) ?? $cleaned;
        return $cleaned;
    }

    /**
     * Wysyła wiadomość aktywacyjną HTML używając szablonu z ACP.
     *
     * @param array<string, string> $settings
     * @return array{ok: bool, subject: string, html: string}
     */
    public function sendVerificationEmail(
        array $settings,
        string $toEmail,
        string $username,
        string $verifyUrl,
        int $expiresHours = 24
    ): array {
        $safeTo = self::stripHeaderInjection($toEmail);
        $siteName = trim((string) ($settings['site_name'] ?? 'VeloForum')) ?: 'VeloForum';
        $fromName = self::stripHeaderInjection((string) ($settings['email_from_name'] ?? $siteName));
        if ($fromName === '') {
            $fromName = $siteName;
        }
        $fromAddr = self::stripHeaderInjection((string) ($settings['email_from_address'] ?? ''));
        if ($fromAddr === '' || filter_var($fromAddr, FILTER_VALIDATE_EMAIL) === false) {
            $host = preg_replace('/[^a-z0-9.-]/i', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?: 'localhost';
            $fromAddr = 'noreply@' . (str_contains($host, '.') ? $host : 'veloforum.local');
        }

        $vars = [
            'username'      => $username,
            'email'         => $safeTo,
            'site_name'     => $siteName,
            'verify_url'    => $verifyUrl,
            'expires_hours' => max(1, min(168, $expiresHours)),
        ];

        $subject = $this->renderSubject($settings['email_verify_subject'] ?? null, $vars);
        $htmlBody = $this->renderTemplate($settings['email_verify_template'] ?? null, $vars);

        if ($safeTo === '' || filter_var($safeTo, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'subject' => $subject, 'html' => $htmlBody];
        }

        $fullHtml = '<!doctype html><html lang="pl"><head><meta charset="UTF-8"><title>'
            . htmlspecialchars($subject, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            . '</title></head><body style="margin:0;padding:18px;background:#f1f5f9;">'
            . $htmlBody
            . '</body></html>';

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . self::encodeMimeHeader($fromName) . ' <' . $fromAddr . '>',
            'Reply-To: ' . $fromAddr,
            'X-Mailer: VeloForum',
        ];

        $sent = false;
        if (function_exists('mail')) {
            $sent = @mail(
                $safeTo,
                self::encodeMimeHeader($subject),
                $fullHtml,
                implode("\r\n", $headers)
            );
        }

        return [
            'ok'      => $sent,
            'subject' => $subject,
            'html'    => $htmlBody,
        ];
    }
}
