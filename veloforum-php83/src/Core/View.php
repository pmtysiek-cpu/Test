<?php

declare(strict_types=1);

namespace VeloForum\Core;

final class View
{
    /** @var (callable(): array<string, mixed>)|null */
    private $sharedProvider = null;

    private static string $basePath = '';

    public function __construct(private readonly string $viewsPath, string $basePath = '')
    {
        self::setBasePath($basePath);
    }

    public static function setBasePath(string $basePath): void
    {
        $trimmed = '/' . trim($basePath, '/');
        self::$basePath = $trimmed === '/' ? '' : $trimmed;
    }

    public static function basePath(): string
    {
        return self::$basePath;
    }

    public static function url(string $path): string
    {
        if (self::$basePath === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $path;
        }
        if ($path === self::$basePath || str_starts_with($path, self::$basePath . '/')) {
            return $path;
        }
        return self::$basePath . $path;
    }

    public static function redirect(string $path, bool $allowExternal = false): never
    {
        $clean = str_replace(["\r", "\n", "\0"], '', trim($path));
        if ($clean === '') {
            $clean = '/';
        }

        if ($allowExternal && preg_match('#^https://[^\s"\'<>]+$#i', $clean) === 1) {
            header('Location: ' . $clean);
            exit;
        }

        // Ochrona przed Open Redirect: domyślnie dopuszczamy wyłącznie ścieżki względne same-origin
        if (
            !str_starts_with($clean, '/')
            || str_starts_with($clean, '//')
            || str_starts_with($clean, '/\\')
            || str_contains($clean, '\\')
        ) {
            $clean = '/';
        }

        $target = self::url($clean);
        if (!str_starts_with($target, '/') || str_starts_with($target, '//')) {
            $target = self::url('/');
        }
        header('Location: ' . $target);
        exit;
    }

    /**
     * Renderuje dedykowaną stronę błędu (403, 404, 429, 500, 503) w układzie forum.
     *
     * @param array<string, mixed> $context
     */
    public function renderError(int $code, string $title, string $message, array $context = []): never
    {
        http_response_code($code);
        $data = array_merge([
            'pageTitle'    => $code . ' — ' . $title,
            'errorCode'    => $code,
            'errorTitle'   => $title,
            'errorMessage' => $message,
            'errorHint'    => '',
            'errorArea'    => '',
        ], $context);

        try {
            $this->render('error', $data);
        } catch (\Throwable) {
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!doctype html><html lang="pl"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'
                . self::e($code . ' — ' . $title)
                . '</title><style>body{margin:0;padding:40px 16px;font-family:"Lexend",system-ui,sans-serif;background:#0b0e13;color:#edf2f7;line-height:1.55}'
                . '.box{max-width:560px;margin:0 auto;padding:26px;background:#10141b;border:1px solid #242b36;border-radius:12px}'
                . 'h1{margin:0 0 8px;font-size:1.3rem}p{margin:0 0 14px;color:#8893a4}a{color:#60a5fa;text-decoration:none;font-weight:600}a:hover{text-decoration:underline}</style></head><body>'
                . '<div class="box"><h1>' . $code . ' — ' . self::e($title) . '</h1><p>' . self::e($message) . '</p>'
                . '<p><a href="' . self::e(self::url('/')) . '">Wróć na stronę główną</a></p></div></body></html>';
        }
        exit;
    }

    /** @param callable(): array<string, mixed> $provider */
    public function setSharedProvider(callable $provider): void
    {
        $this->sharedProvider = $provider;
    }

    public function render(string $template, array $data = []): void
    {
        $templateFile = $this->viewsPath . '/' . ltrim($template, '/') . '.php';
        if (!is_file($templateFile)) {
            throw new \RuntimeException("Nie znaleziono szablonu widoku: {$template}");
        }

        if ($this->sharedProvider !== null) {
            $shared = ($this->sharedProvider)();
            if (is_array($shared)) {
                $data = $data + $shared;
            }
        }
        $data['basePath'] = self::$basePath;
        $rawPath = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        if (self::$basePath !== '' && str_starts_with($rawPath, self::$basePath)) {
            $rawPath = substr($rawPath, strlen(self::$basePath)) ?: '/';
        }
        $data['currentPath'] = '/' . ltrim($rawPath, '/');
        $data['templateName'] = ltrim($template, '/');

        $content = (static function (string $__vfTemplateFile, array $__vfData): string {
            extract($__vfData, EXTR_SKIP);
            ob_start();
            require $__vfTemplateFile;
            return (string) ob_get_clean();
        })($templateFile, $data);

        $layoutFile = $this->viewsPath . '/layout.php';
        $html = (static function (string $__vfLayoutFile, array $__vfData, string $content): string {
            extract($__vfData, EXTR_SKIP);
            ob_start();
            require $__vfLayoutFile;
            return (string) ob_get_clean();
        })($layoutFile, $data, $content);

        if (self::$basePath !== '') {
            $base = self::$basePath;
            $html = preg_replace_callback(
                '/\b(href|action|src)="(\/(?!\/)[^"]*)"/i',
                static function (array $m) use ($base): string {
                    $url = $m[2];
                    if ($url === $base || str_starts_with($url, $base . '/')) {
                        return $m[0];
                    }
                    return $m[1] . '="' . $base . $url . '"';
                },
                $html
            ) ?? $html;
        }

        echo $html;
    }

    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function isOnline(?int $lastActivityAt, int $windowSeconds = 1200): bool
    {
        if ($lastActivityAt === null || $lastActivityAt <= 0) {
            return false;
        }
        return (time() - $lastActivityAt) <= $windowSeconds;
    }

    public static function formatRelativeTime(?int $timestamp): string
    {
        if ($timestamp === null || $timestamp <= 0) {
            return 'brak danych';
        }

        $diff = time() - $timestamp;
        if ($diff < 60) {
            return 'przed chwilą';
        }
        if ($diff < 3600) {
            $mins = (int) floor($diff / 60);
            return $mins . ' min temu';
        }
        if ($diff < 86400 && date('Y-m-d', $timestamp) === date('Y-m-d')) {
            $hours = (int) floor($diff / 3600);
            return $hours . ' godz. temu';
        }
        if (date('Y-m-d', $timestamp) === date('Y-m-d', strtotime('-1 day'))) {
            return 'wczoraj o ' . date('H:i', $timestamp);
        }

        return date('d.m.Y H:i', $timestamp);
    }

    public static function timeAgo(?int $timestamp): string
    {
        return self::formatRelativeTime($timestamp);
    }

    public static function formatDate(?int $timestamp, string $format = 'd.m.Y H:i'): string
    {
        if ($timestamp === null || $timestamp <= 0) {
            return 'brak danych';
        }
        return date($format, $timestamp);
    }

    public static function presenceText(?int $lastActivityAt, ?int $joinedAt = null): string
    {
        $ts = ($lastActivityAt !== null && $lastActivityAt > 0) ? $lastActivityAt : $joinedAt;
        if (self::isOnline($ts)) {
            return 'Aktywny teraz';
        }
        if ($ts === null || $ts <= 0) {
            return 'Offline';
        }
        return 'Ostatnio: ' . self::formatRelativeTime($ts);
    }

    /**
     * @return array{label: string, color: string, next_at: int|null, pct: int}
     */
    public static function reputationRank(int $points): array
    {
        if ($points >= 150) {
            return ['label' => 'Weteran społeczności', 'color' => '#d97706', 'next_at' => null, 'pct' => 100];
        }
        if ($points >= 50) {
            $pct = (int) min(100, max(5, round((($points - 50) / 100) * 100)));
            return ['label' => 'Ekspert działu', 'color' => '#7c3aed', 'next_at' => 150, 'pct' => $pct];
        }
        if ($points >= 15) {
            $pct = (int) min(100, max(5, round((($points - 15) / 35) * 100)));
            return ['label' => 'Doświadczony', 'color' => '#059669', 'next_at' => 50, 'pct' => $pct];
        }
        if ($points >= 3) {
            $pct = (int) min(100, max(5, round((($points - 3) / 12) * 100)));
            return ['label' => 'Stały bywalec', 'color' => '#2563eb', 'next_at' => 15, 'pct' => $pct];
        }
        $pct = (int) min(100, max(4, round((max(0, $points) / 3) * 100)));
        return ['label' => 'Nowy uczestnik', 'color' => '#64748b', 'next_at' => 3, 'pct' => $pct];
    }

    public static function safeGroupColor(?string $hex, string $fallback = '#475569'): string
    {
        $clean = trim((string) $hex);
        if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $clean) === 1) {
            return $clean;
        }
        return $fallback;
    }

    public static function hexToRgbString(?string $hex, string $fallback = '37, 99, 235'): string
    {
        $clean = ltrim(trim((string) $hex), '#');
        if (strlen($clean) === 3 && ctype_xdigit($clean)) {
            $clean = $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2];
        }
        if (strlen($clean) >= 6 && ctype_xdigit(substr($clean, 0, 6))) {
            $r = hexdec(substr($clean, 0, 2));
            $g = hexdec(substr($clean, 2, 2));
            $b = hexdec(substr($clean, 4, 2));
            return $r . ', ' . $g . ', ' . $b;
        }
        return $fallback;
    }

    public static function avatarInitial(string $name): string
    {
        $trimmed = trim($name);
        if ($trimmed === '') {
            return '?';
        }
        return mb_strtoupper(mb_substr($trimmed, 0, 1));
    }

    public static function avatarBgColor(?string $groupColor, string $name = ''): string
    {
        $clean = self::safeGroupColor($groupColor, '');
        if ($clean !== '') {
            return $clean;
        }
        $palette = [
            '#2563eb', '#059669', '#7c3aed', '#d97706',
            '#e11d48', '#0891b2', '#4f46e5', '#0d9488',
            '#db2777', '#ea580c', '#0284c7', '#65a30d',
        ];
        $seed = mb_strtolower(trim($name), 'UTF-8');
        if ($seed !== '') {
            $h = 5381;
            $len = mb_strlen($seed, 'UTF-8');
            for ($i = 0; $i < $len; $i++) {
                $cp = mb_ord(mb_substr($seed, $i, 1, 'UTF-8'), 'UTF-8');
                $h = (($h * 31) + $cp) % 1000000007;
            }
            return $palette[$h % count($palette)];
        }
        return $palette[0];
    }

    public static function avatarBgStyle(?string $avatarUrl, ?string $groupColor, string $name = ''): string
    {
        if (trim((string) $avatarUrl) !== '') {
            return '';
        }
        $bg = self::avatarBgColor($groupColor, $name);
        return 'background:' . self::e($bg) . ';color:#ffffff;border-color:transparent;';
    }

    public static function sanitizeGroupAffix(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        $normalized = str_replace(["\r", "\n", "\0"], '', $html);
        // Convert legacy <font color="..."> tags into safe <span> equivalents
        $clean = preg_replace_callback(
            '/<font\b([^>]*)>/iu',
            static function (array $m): string {
                $attrs = $m[1];
                $styles = [];
                if (preg_match('/\bcolor\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/iu', $attrs, $cm)) {
                    $c = trim($cm[1] !== '' ? $cm[1] : ($cm[2] !== '' ? $cm[2] : ($cm[3] ?? '')));
                    if (preg_match('/^(#[0-9a-fA-F]{3,8}|[a-z]{3,20})$/i', $c) === 1) {
                        $styles[] = 'color:' . $c;
                    }
                }
                if (preg_match('/\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $attrs, $sm)) {
                    $styles[] = $sm[1] !== '' ? $sm[1] : ($sm[2] ?? '');
                }
                return $styles !== []
                    ? '<span style="' . self::e(implode(';', $styles)) . '">'
                    : '<span>';
            },
            $normalized
        ) ?? $normalized;
        $clean = preg_replace('/<\/font>/iu', '</span>', $clean) ?? $clean;

        $clean = strip_tags($clean, '<span><strong><b><i><em><u><small><sup><sub><img><svg><path><circle><polygon><rect><line><polyline>');

        $sanitizeStyle = static function (string $rawStyle): string {
            $decoded = html_entity_decode($rawStyle, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $allowedProps = [
                'color'                    => '/^(#[0-9a-fA-F]{3,8}|rgb\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*\)|rgba\(\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*\d{1,3}\s*,\s*(?:0?\.\d+|1|0)\s*\)|hsl\([^;{}()]{3,40}\)|hsla\([^;{}()]{3,50}\)|transparent|currentcolor|[a-z]{3,24})$/i',
                'background'               => '/^[^;{}<>]{1,420}$/i',
                'background-color'         => '/^(#[0-9a-fA-F]{3,8}|rgb\([^;{}]{3,40}\)|rgba\([^;{}]{3,50}\)|hsl\([^;{}]{3,40}\)|hsla\([^;{}]{3,50}\)|transparent|none|[a-z]{3,24})$/i',
                'background-image'         => '/^[^;{}<>]{5,420}$/i',
                'background-size'          => '/^[a-z0-9.\s%pxemr,-]{1,60}$/i',
                'background-position'      => '/^[a-z0-9.\s%pxemr,-]{1,60}$/i',
                'background-repeat'        => '/^(repeat|no-repeat|repeat-x|repeat-y|space|round)(\s+(repeat|no-repeat|space|round))?$/i',
                'background-clip'          => '/^(text|border-box|padding-box|content-box)$/i',
                '-webkit-background-clip'  => '/^(text|border-box|padding-box|content-box)$/i',
                '-webkit-text-fill-color'  => '/^(transparent|currentcolor|#[0-9a-fA-F]{3,8}|rgba?\([^;{}]{3,50}\)|[a-z]{3,24})$/i',
                '-webkit-text-stroke'      => '/^[0-9a-zA-Z#(),.\s-]{1,60}$/',
                'font-weight'              => '/^(normal|bold|bolder|lighter|[1-9]00)$/i',
                'font-style'               => '/^(normal|italic|oblique)$/i',
                'font-size'                => '/^\d+(?:\.\d+)?(?:px|em|rem|%|pt)$/i',
                'font-family'              => '/^[a-zA-Z0-9"\',\s_-]{1,120}$/',
                'line-height'              => '/^(normal|\d+(?:\.\d+)?(?:px|em|rem|%)?)$/i',
                'text-decoration'          => '/^(none|underline|line-through|overline)$/i',
                'text-transform'           => '/^(none|uppercase|lowercase|capitalize)$/i',
                'letter-spacing'           => '/^-?\d+(?:\.\d+)?(?:px|em|rem)$/i',
                'text-shadow'              => '/^[0-9a-zA-Z#(),.\s-]{1,320}$/',
                'box-shadow'               => '/^[0-9a-zA-Z#(),.\s-]{1,280}$/',
                'filter'                   => '/^(?:(?:drop-shadow|brightness|contrast|saturate|hue-rotate)\([0-9a-zA-Z#(),.\s%-]{1,100}\)\s*){1,4}$/i',
                'border'                   => '/^[0-9a-zA-Z#(),.\s-]{1,100}$/',
                'border-width'             => '/^[0-9.\spxemr]{1,36}$/i',
                'border-style'             => '/^(none|solid|dashed|dotted|double)$/i',
                'border-color'             => '/^(#[0-9a-fA-F]{3,8}|rgba?\([^;{}]{3,50}\)|transparent|[a-z]{3,24})$/i',
                'border-radius'            => '/^[0-9.\s%pxemr\/]{1,48}$/i',
                'padding'                  => '/^[0-9.\spxemr%]{1,48}$/i',
                'padding-left'             => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'padding-right'            => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'padding-top'              => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'padding-bottom'           => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'margin'                   => '/^-?[0-9.\spxemr%-]{1,48}$/i',
                'margin-right'             => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'margin-left'              => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'margin-top'               => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'margin-bottom'            => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'display'                  => '/^(inline|inline-block|inline-flex|flex)$/i',
                'align-items'              => '/^(center|baseline|flex-start|flex-end)$/i',
                'justify-content'          => '/^(center|flex-start|flex-end|space-between)$/i',
                'gap'                      => '/^\d+(?:\.\d+)?(?:px|em|rem)$/i',
                'vertical-align'           => '/^(middle|baseline|text-bottom|text-top|sub|super|-?\d+(?:\.\d+)?(?:px|em))$/i',
                'opacity'                  => '/^(?:0?\.\d+|1|0)$/',
                'white-space'              => '/^(normal|nowrap)$/i',
                'animation'                => '/^[a-zA-Z0-9._\-\s,()]{1,140}$/',
                'position'                 => '/^(relative|static)$/i',
                'top'                      => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'left'                     => '/^-?\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'width'                    => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
                'height'                   => '/^\d+(?:\.\d+)?(?:px|em|rem|%)$/i',
            ];
            $safeDeclarations = [];
            foreach (explode(';', $decoded) as $decl) {
                if (!str_contains($decl, ':')) {
                    continue;
                }
                [$prop, $val] = explode(':', $decl, 2);
                $prop = strtolower(trim($prop));
                $val = trim($val);
                if (!isset($allowedProps[$prop]) || $val === '') {
                    continue;
                }
                // Strip !important for clean parsing then re-evaluate safely
                $isImportant = false;
                if (preg_match('/\s*!important\s*$/i', $val) === 1) {
                    $isImportant = true;
                    $val = trim((string) preg_replace('/\s*!important\s*$/i', '', $val));
                }
                if ($val === '' || preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:|@import|behavior\s*:|-moz-binding|data\s*:\s*text\/html/i', $val) === 1) {
                    continue;
                }
                // Validate any url(...) strictly so only https://, http:// or local /uploads/... paths are permitted
                if (preg_match('/url\s*\(/i', $val) === 1) {
                    if ($prop !== 'background' && $prop !== 'background-image') {
                        continue;
                    }
                    $urlSafe = true;
                    if (preg_match_all('/url\s*\(\s*(?:"([^"]*)"|\'([^\']*)\'|([^)\s"\']+))\s*\)/i', $val, $urlMatches, PREG_SET_ORDER)) {
                        foreach ($urlMatches as $um) {
                            $uRaw = trim($um[1] !== '' ? $um[1] : ($um[2] !== '' ? $um[2] : ($um[3] ?? '')));
                            if (self::safeMediaUrl($uRaw) === null) {
                                $urlSafe = false;
                                break;
                            }
                        }
                    } else {
                        $urlSafe = false;
                    }
                    if (!$urlSafe) {
                        continue;
                    }
                }
                if (preg_match($allowedProps[$prop], $val) === 1) {
                    $safeDeclarations[] = $prop . ':' . $val . ($isImportant ? ' !important' : '');
                }
            }
            return implode(';', $safeDeclarations);
        };

        // Sanitize attributes on allowed formatting tags (including Font Awesome <i class="fa ...">)
        $clean = preg_replace_callback(
            '/<(span|strong|b|i|em|u|small|sup|sub)\b([^>]*)>/iu',
            static function (array $m) use ($sanitizeStyle): string {
                $tag = strtolower($m[1]);
                $rawAttrs = $m[2];
                $outAttrs = [];
                if ($rawAttrs !== '' && preg_match('/\bclass\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/iu', $rawAttrs, $cm)) {
                    $cls = trim($cm[1] !== '' ? $cm[1] : ($cm[2] !== '' ? $cm[2] : ($cm[3] ?? '')));
                    if ($cls !== '' && preg_match('/^[a-zA-Z0-9_\-\s]{1,180}$/', $cls) === 1) {
                        $outAttrs[] = 'class="' . self::e($cls) . '"';
                    }
                }
                if ($rawAttrs !== '' && preg_match('/\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $rawAttrs, $sm)) {
                    $safeStyle = $sanitizeStyle($sm[1] !== '' ? $sm[1] : ($sm[2] ?? ''));
                    if ($safeStyle !== '') {
                        $outAttrs[] = 'style="' . self::e($safeStyle) . '"';
                    }
                }
                if ($rawAttrs !== '' && preg_match('/\baria-hidden\s*=\s*(?:"(true|false)"|\'(true|false)\')/iu', $rawAttrs, $ah)) {
                    $ahVal = strtolower($ah[1] !== '' ? $ah[1] : ($ah[2] ?? 'true'));
                    $outAttrs[] = 'aria-hidden="' . $ahVal . '"';
                }
                return '<' . $tag . ($outAttrs !== [] ? ' ' . implode(' ', $outAttrs) : '') . '>';
            },
            $clean
        ) ?? $clean;

        // Sanitize <img> tags (only safe media URLs, compact icon sizing)
        $clean = preg_replace_callback(
            '/<img\b([^>]*)>/iu',
            static function (array $m) use ($sanitizeStyle): string {
                $rawAttrs = $m[1];
                if (!preg_match('/\bsrc\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $rawAttrs, $srcM)) {
                    return '';
                }
                $src = self::safeMediaUrl($srcM[1] !== '' ? $srcM[1] : ($srcM[2] ?? ''));
                if ($src === null) {
                    return '';
                }
                $alt = '';
                if (preg_match('/\balt\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $rawAttrs, $altM)) {
                    $alt = trim($altM[1] !== '' ? $altM[1] : ($altM[2] ?? ''));
                }
                $safeStyle = 'height:1.05em;width:auto;vertical-align:-0.15em;display:inline-block;';
                if (preg_match('/\bstyle\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $rawAttrs, $sm)) {
                    $extra = $sanitizeStyle($sm[1] !== '' ? $sm[1] : ($sm[2] ?? ''));
                    if ($extra !== '') {
                        $safeStyle .= $extra;
                    }
                }
                return '<img src="' . self::e($src) . '" alt="' . self::e($alt) . '" style="' . self::e($safeStyle) . '" loading="lazy">';
            },
            $clean
        ) ?? $clean;

        // Sanitize inline <svg> icon primitives strictly (no scripts/events/hrefs)
        $clean = preg_replace_callback(
            '/<(svg|path|circle|polygon|rect|line|polyline)\b([^>]*)>/iu',
            static function (array $m): string {
                $tag = strtolower($m[1]);
                $rawAttrs = $m[2];
                if (preg_match('/\bon[a-z]+\s*=|javascript\s*:|href\s*=/i', $rawAttrs) === 1) {
                    return '';
                }
                $allowedSvgAttrs = ['width', 'height', 'viewBox', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'd', 'cx', 'cy', 'r', 'x', 'y', 'rx', 'ry', 'x1', 'y1', 'x2', 'y2', 'points', 'aria-hidden'];
                $out = [];
                foreach ($allowedSvgAttrs as $attrName) {
                    if (preg_match('/\b' . preg_quote($attrName, '/') . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/iu', $rawAttrs, $am)) {
                        $val = trim($am[1] !== '' ? $am[1] : ($am[2] ?? ''));
                        if ($val !== '' && strlen($val) <= 320 && preg_match('/^[a-zA-Z0-9#.,\-\s%]+$/', $val) === 1) {
                            $out[] = $attrName . '="' . self::e($val) . '"';
                        }
                    }
                }
                if ($tag === 'svg') {
                    $out[] = 'style="display:inline-block;vertical-align:-0.15em;"';
                }
                $selfClose = str_ends_with(trim($rawAttrs), '/') ? ' /' : '';
                return '<' . $tag . ($out !== [] ? ' ' . implode(' ', $out) : '') . $selfClose . '>';
            },
            $clean
        ) ?? $clean;

        return $clean;
    }

    public static function safeRedirectPath(?string $path, string $fallback = '/'): string
    {
        $raw = trim((string) $path);
        if ($raw === '' || !str_starts_with($raw, '/') || str_starts_with($raw, '//') || str_contains($raw, "\r") || str_contains($raw, "\n")) {
            return $fallback;
        }
        return $raw;
    }

    public static function formatUsername(
        string $username,
        ?string $colorHex = null,
        ?string $prefixHtml = null,
        ?string $suffixHtml = null,
        ?string $groupName = null
    ): string {
        $escapedName = self::e($username);
        $safeColor = self::safeGroupColor($colorHex, '');
        $titleAttr = $groupName !== null && trim($groupName) !== ''
            ? ' title="Grupa: ' . self::e(trim($groupName)) . '"'
            : '';

        $prefix = self::sanitizeGroupAffix((string) $prefixHtml);
        $suffix = self::sanitizeGroupAffix((string) $suffixHtml);

        if ($prefix !== '' || $suffix !== '') {
            // Balance any unclosed container tags gracefully instead of stripping styling
            $combined = $prefix . $escapedName . $suffix;
            $stack = [];
            if (preg_match_all('/<(\/?)(span|strong|b|i|em|u|small|sup|sub)\b[^>]*>/i', $combined, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $tagM) {
                    $isClose = $tagM[1] === '/';
                    $tName = strtolower($tagM[2]);
                    if (!$isClose) {
                        $stack[] = $tName;
                    } else {
                        $idx = array_search($tName, array_reverse($stack, true), true);
                        if ($idx !== false) {
                            array_splice($stack, $idx);
                        }
                    }
                }
            }
            $autoClose = '';
            while ($stack !== []) {
                $autoClose .= '</' . array_pop($stack) . '>';
            }

            $hasOwnStyleColor = preg_match('/(?:color\s*:|-webkit-text-fill-color\s*:|linear-gradient\s*\(|radial-gradient\s*\()/i', $prefix) === 1;
            $hasOwnWeight = preg_match('/(?:font-weight\s*:|<strong\b|<b\b)/i', $prefix) === 1;
            $wrapperStyles = [];
            if (!$hasOwnStyleColor && $safeColor !== '') {
                $wrapperStyles[] = 'color:' . self::e($safeColor);
            }
            if (!$hasOwnWeight) {
                $wrapperStyles[] = 'font-weight:700';
            }
            $styleAttr = $wrapperStyles !== []
                ? ' style="' . implode(';', $wrapperStyles) . ';"'
                : '';

            return '<span class="vf-user-formatted"' . $styleAttr . $titleAttr . '>' . $combined . $autoClose . '</span>';
        }

        $styleAttr = $safeColor !== ''
            ? ' style="color:' . self::e($safeColor) . ';font-weight:700;"'
            : ' style="font-weight:700;"';

        return '<span class="vf-user-formatted"' . $styleAttr . $titleAttr . '>' . $escapedName . '</span>';
    }

    public static function formatGroupName(
        string $groupName,
        ?string $colorHex = null,
        ?string $prefixHtml = null,
        ?string $suffixHtml = null
    ): string {
        $label = trim($groupName) !== '' ? $groupName : 'Użytkownik';
        return self::formatUsername($label, $colorHex, $prefixHtml, $suffixHtml, null);
    }

    public static function safeMediaUrl(?string $url): ?string
    {
        $raw = trim((string) $url);
        if ($raw === '') {
            return null;
        }
        if (str_starts_with($raw, '/') && !str_starts_with($raw, '//') && !str_contains($raw, '..')) {
            return $raw;
        }
        if (preg_match('#^https?://[^\s"\'<>]+$#i', $raw) === 1) {
            return $raw;
        }
        if (preg_match('#^data:image/svg\+xml;utf8,#i', $raw) === 1 && strlen($raw) <= 6144) {
            $decoded = rawurldecode(substr($raw, strpos($raw, ',') + 1));
            $trimmedSvg = trim($decoded);
            if (
                str_starts_with($trimmedSvg, '<svg')
                && str_ends_with($trimmedSvg, '</svg>')
                && preg_match('/<(script|foreignObject|iframe|object|embed|animate|set|use)\b|\bon[a-z]+\s*=|javascript\s*:|xlink:href|\bhref\s*=/i', $trimmedSvg) !== 1
            ) {
                return $raw;
            }
        }
        return null;
    }

    /**
     * Renders a distinct type icon badge for a notification, displaying the exact reaction icon/emoji when type === 'reaction'.
     *
     * @param array<string, mixed> $notif
     */
    public static function notificationIconHtml(array $notif): string
    {
        $type = strtolower((string) ($notif['type'] ?? 'system'));
        if ($type === 'reaction') {
            $iconUrl = self::safeMediaUrl($notif['reaction_icon_url'] ?? null);
            $label = (string) ($notif['reaction_label'] ?? 'Reakcja');
            if ($iconUrl !== null) {
                return '<span class="vf-notif-type-ico is-reaction" title="' . self::e($label) . '">'
                    . '<img src="' . self::e($iconUrl) . '" alt="' . self::e($label) . '" width="18" height="18" loading="lazy" decoding="async" style="object-fit:contain;">'
                    . '</span>';
            }
            $emoji = trim((string) ($notif['reaction_emoji'] ?? ''));
            if ($emoji === '') {
                $code = strtolower((string) ($notif['reaction_code'] ?? ''));
                $emoji = match ($code) {
                    'thanks', 'love', 'heart' => '❤️',
                    'helpful'                 => '🙌',
                    'insightful'              => '💡',
                    'haha', 'laugh'           => '😂',
                    'wow'                     => '😮',
                    'fire'                    => '🔥',
                    default                   => '👍',
                };
            }
            return '<span class="vf-notif-type-ico is-reaction" title="' . self::e($label) . '" aria-hidden="true">' . self::e($emoji) . '</span>';
        }

        return match ($type) {
            'reply' => '<span class="vf-notif-type-ico is-reply" title="Nowa odpowiedź" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>',
            'mention' => '<span class="vf-notif-type-ico is-mention" title="Wzmianka @" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/></svg></span>',
            'donation' => '<span class="vf-notif-type-ico is-donation" title="Dotacja PayPal" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg></span>',
            'warning', 'moderation' => '<span class="vf-notif-type-ico is-warning" title="Moderacja / Ostrzeżenie" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="M12 8v4"/><path d="M12 16h.01"/></svg></span>',
            'achievement' => '<span class="vf-notif-type-ico is-achievement" title="Osiągnięcie" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg></span>',
            'message' => '<span class="vf-notif-type-ico is-message" title="Wiadomość prywatna" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg></span>',
            default => '<span class="vf-notif-type-ico is-system" title="Powiadomienie systemowe" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></span>',
        };
    }

    public static function extractYoutubeId(?string $url): ?string
    {
        $raw = trim((string) $url);
        if ($raw === '') {
            return null;
        }
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $raw) === 1) {
            return $raw;
        }
        if (preg_match('#^(?:https?://)?(?:www\.|m\.|music\.)?(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#i', $raw, $m) === 1) {
            return $m[1];
        }
        return null;
    }

    public static function achievementIconSvg(string $icon): string
    {
        return match ($icon) {
            'star'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
            'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
            'flame'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>',
            'zap'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
            'award'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>',
            'heart'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>',
            'crown'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7zm3 16h14"/></svg>',
            default  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" width="16" height="16"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/></svg>',
        };
    }

    /**
     * @return array<string, array{type: string, label: string, short: string, icon_svg: string}>
     */
    public static function allModNoteTypes(): array
    {
        return [
            'info' => [
                'type'     => 'info',
                'label'    => 'Informacja moderacji',
                'short'    => 'Informacja',
                'icon_svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>',
            ],
            'warning' => [
                'type'     => 'warning',
                'label'    => 'Ostrzeżenie moderacji',
                'short'    => 'Ostrzeżenie',
                'icon_svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>',
            ],
            'danger' => [
                'type'     => 'danger',
                'label'    => 'Naruszenie / Interwencja',
                'short'    => 'Naruszenie',
                'icon_svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/></svg>',
            ],
            'success' => [
                'type'     => 'success',
                'label'    => 'Zweryfikowano / Zatwierdzono',
                'short'    => 'Zweryfikowano',
                'icon_svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
            ],
            'rule' => [
                'type'     => 'rule',
                'label'    => 'Regulamin / Decyzja',
                'short'    => 'Regulamin',
                'icon_svg' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>',
            ],
        ];
    }

    /**
     * @return array{type: string, label: string, short: string, icon_svg: string}
     */
    public static function modNoteMeta(?string $type): array
    {
        $all = self::allModNoteTypes();
        $key = strtolower(trim((string) $type));
        return $all[$key] ?? $all['warning'];
    }

    public static function applyWordFilter(string $text, array $settings, bool $isHtml = false): string
    {
        if (($settings['word_filter_enabled'] ?? '0') !== '1') {
            return $text;
        }
        $rawWords = trim((string) ($settings['word_filter_words'] ?? ''));
        if ($rawWords === '') {
            return $text;
        }
        $replacement = (string) ($settings['word_filter_replacement'] ?? '***');
        if ($replacement === '') {
            $replacement = '***';
        }

        $parts = preg_split('/[\r\n,;]+/', $rawWords) ?: [];
        $words = [];
        foreach ($parts as $w) {
            $clean = trim($w);
            if ($clean !== '' && mb_strlen($clean) >= 2) {
                $words[] = preg_quote($clean, '/');
            }
        }
        if ($words === []) {
            return $text;
        }

        $pattern = '/(?<!\p{L})(' . implode('|', $words) . ')(?!\p{L})/iu';
        if (!$isHtml) {
            return preg_replace($pattern, $replacement, $text) ?? $text;
        }

        $chunks = preg_split('/(<[^>]+>)/u', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($chunks)) {
            return $text;
        }
        $out = '';
        foreach ($chunks as $chunk) {
            if ($chunk === '' || ($chunk[0] === '<' && str_ends_with($chunk, '>'))) {
                $out .= $chunk;
            } else {
                $out .= preg_replace($pattern, $replacement, $chunk) ?? $chunk;
            }
        }
        return $out;
    }

    /**
     * Zamienia :shortcode: w treści HTML (poza tagami i blokami code/pre) na bezpieczne <img> custom emoji.
     *
     * @param array<int, array<string, mixed>> $customEmojis
     */
    public static function renderCustomEmojis(string $html, array $customEmojis): string
    {
        if ($html === '' || $customEmojis === [] || !str_contains($html, ':')) {
            return $html;
        }
        $map = [];
        foreach ($customEmojis as $em) {
            $code = strtolower(trim((string) ($em['code'] ?? '')));
            $url = self::safeMediaUrl(isset($em['image_url']) ? (string) $em['image_url'] : null);
            if ($code !== '' && $url !== null && preg_match('/^[a-z0-9_]{2,32}$/', $code) === 1) {
                $map[$code] = [
                    'url'   => self::url($url),
                    'label' => trim((string) ($em['label'] ?? $code)),
                ];
            }
        }
        if ($map === []) {
            return $html;
        }

        $chunks = preg_split('/(<[^>]+>)/u', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($chunks)) {
            return $html;
        }
        $skipDepth = 0;
        $out = '';
        foreach ($chunks as $chunk) {
            if ($chunk === '') {
                continue;
            }
            if ($chunk[0] === '<' && str_ends_with($chunk, '>')) {
                if (preg_match('/^<(code|pre)\b/i', $chunk) === 1) {
                    $skipDepth++;
                } elseif (preg_match('/^<\/(code|pre)>/i', $chunk) === 1 && $skipDepth > 0) {
                    $skipDepth--;
                }
                $out .= $chunk;
                continue;
            }
            if ($skipDepth > 0 || !str_contains($chunk, ':')) {
                $out .= $chunk;
                continue;
            }
            $out .= preg_replace_callback(
                '/(?<![A-Za-z0-9_]):([a-z0-9_]{2,32}):(?![A-Za-z0-9_])/i',
                static function (array $m) use ($map): string {
                    $key = strtolower($m[1]);
                    if (!isset($map[$key])) {
                        return $m[0];
                    }
                    $item = $map[$key];
                    $alt = ':' . $key . ':';
                    $title = $item['label'] !== '' ? $item['label'] . ' (' . $alt . ')' : $alt;
                    return '<img class="vf-custom-emoji" src="' . self::e($item['url'])
                        . '" alt="' . self::e($alt)
                        . '" title="' . self::e($title) . '" loading="lazy">';
                },
                $chunk
            ) ?? $chunk;
        }

        return $out;
    }

    /**
     * Zwraca HTML ikony reakcji: własny obrazek (icon_url) albo emoji tekstowe.
     *
     * @param array<string, mixed> $def
     */
    public static function renderReactionIcon(array $def, int $size = 18): string
    {
        $iconUrl = self::safeMediaUrl(isset($def['icon_url']) ? (string) $def['icon_url'] : null);
        $label = (string) ($def['label'] ?? $def['code'] ?? 'Reakcja');
        if ($iconUrl !== null) {
            return '<img class="vf-reaction-icon-img" src="' . self::e(self::url($iconUrl))
                . '" alt="' . self::e($label) . '" width="' . $size . '" height="' . $size . '" loading="lazy">';
        }
        $emoji = trim((string) ($def['emoji'] ?? ''));
        if ($emoji === '') {
            $emoji = match ((string) ($def['code'] ?? '')) {
                'like'       => '👍',
                'thanks'     => '🙏',
                'helpful'    => '⭐',
                'insightful' => '💡',
                default      => '✨',
            };
        }
        return '<span class="vf-reaction-emoji" aria-hidden="true">' . self::e($emoji) . '</span>';
    }

    /**
     * Zwraca spójny kolor akcentu HEX dopasowany do ikony / kodu reakcji (do subtelnego podświetlenia w rogu).
     *
     * @param array<string, mixed> $def
     */
    public static function reactionColorHex(array $def): string
    {
        $explicit = trim((string) ($def['color_hex'] ?? ''));
        if ($explicit !== '' && preg_match('/^#[0-9a-fA-F]{3,6}$/', $explicit)) {
            return $explicit;
        }

        $code = strtolower(trim((string) ($def['code'] ?? '')));
        $emoji = trim((string) ($def['emoji'] ?? ''));
        $label = mb_strtolower(trim((string) ($def['label'] ?? '')));

        if (str_contains($code, 'love') || str_contains($code, 'heart') || str_contains($emoji, '❤') || str_contains($emoji, '♥') || str_contains($emoji, '😍') || str_contains($emoji, '🥰') || str_contains($label, 'uwielb') || str_contains($label, 'serc')) {
            return '#e11d48';
        }
        if (str_contains($code, 'fire') || str_contains($code, 'hot') || str_contains($emoji, '🔥') || str_contains($label, 'ogie')) {
            return '#ea580c';
        }
        if (str_contains($code, 'haha') || str_contains($code, 'laugh') || str_contains($code, 'funny') || str_contains($emoji, '😂') || str_contains($emoji, '🤣') || str_contains($emoji, '😆') || str_contains($label, 'śmiesz') || str_contains($label, 'haha')) {
            return '#f59e0b';
        }
        if (str_contains($code, 'thank') || str_contains($code, 'dzienk') || str_contains($code, 'dzięk') || str_contains($emoji, '🙏') || str_contains($emoji, '💚') || str_contains($emoji, '✅') || str_contains($label, 'dzięk')) {
            return '#10b981';
        }
        if (str_contains($code, 'help') || str_contains($code, 'star') || str_contains($code, 'trophy') || str_contains($emoji, '⭐') || str_contains($emoji, '🌟') || str_contains($emoji, '🏆') || str_contains($label, 'pomoc')) {
            return '#eab308';
        }
        if (str_contains($code, 'insight') || str_contains($code, 'idea') || str_contains($code, 'brain') || str_contains($emoji, '💡') || str_contains($emoji, '🧠') || str_contains($emoji, '✨') || str_contains($label, 'ciekaw') || str_contains($label, 'mądr')) {
            return '#8b5cf6';
        }
        if (str_contains($code, 'sad') || str_contains($code, 'cry') || str_contains($emoji, '😢') || str_contains($emoji, '😭') || str_contains($emoji, '😔') || str_contains($label, 'smut')) {
            return '#0284c7';
        }
        if (str_contains($code, 'wow') || str_contains($code, 'shock') || str_contains($emoji, '😮') || str_contains($emoji, '🤯') || str_contains($emoji, '😲') || str_contains($label, 'wow')) {
            return '#06b6d4';
        }
        if (str_contains($code, 'angry') || str_contains($code, 'mad') || str_contains($code, 'dislike') || str_contains($emoji, '😡') || str_contains($emoji, '🤬') || str_contains($emoji, '👎') || str_contains($label, 'złoś') || str_contains($label, 'nie lub')) {
            return '#dc2626';
        }
        if (str_contains($code, 'like') || str_contains($code, 'thumb') || str_contains($emoji, '👍') || str_contains($emoji, '💙') || str_contains($label, 'lubi')) {
            return '#2563eb';
        }

        $palette = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#e11d48', '#0ea5e9', '#ea580c', '#14b8a6'];
        $seed = $code !== '' ? $code : ($emoji !== '' ? $emoji : $label);
        if ($seed === '') {
            $seed = 'like';
        }
        $hash = 0;
        $len = strlen($seed);
        for ($i = 0; $i < $len; $i++) {
            $hash = (($hash * 31) + ord($seed[$i])) & 0x7fffffff;
        }
        return $palette[$hash % count($palette)];
    }

    /**
     * Renderuje nowoczesną paginację numeryczną ze skrótami (…) i podsumowaniem zakresu „Pokazuję X–Y z Z”.
     */
    public static function renderPagination(
        int $currentPage,
        int $totalItems,
        int $perPage,
        string $baseUrl,
        string $itemLabel = 'pozycji',
        string $pageParam = 'page'
    ): string {
        $safePerPage = max(1, $perPage);
        $totalPages = max(1, (int) ceil($totalItems / $safePerPage));
        $page = max(1, min($currentPage, $totalPages));

        if ($totalItems === 0 || $totalPages <= 1) {
            return '';
        }

        $from = (($page - 1) * $safePerPage) + 1;
        $to = min($totalItems, $page * $safePerPage);

        $buildUrl = static function (int $targetPage) use ($baseUrl, $pageParam): string {
            $fragment = '';
            $cleanBase = $baseUrl;
            if (str_contains($cleanBase, '#')) {
                [$cleanBase, $fragment] = explode('#', $cleanBase, 2);
                $fragment = '#' . $fragment;
            }
            $sep = str_contains($cleanBase, '?') ? '&' : '?';
            return self::url($cleanBase . $sep . rawurlencode($pageParam) . '=' . $targetPage . $fragment);
        };

        $pages = [];
        if ($totalPages <= 7) {
            for ($i = 1; $i <= $totalPages; $i++) {
                $pages[] = $i;
            }
        } else {
            $pages[] = 1;
            $left = max(2, $page - 1);
            $right = min($totalPages - 1, $page + 1);
            if ($left > 2) {
                $pages[] = 'ellipsis';
            }
            for ($i = $left; $i <= $right; $i++) {
                $pages[] = $i;
            }
            if ($right < $totalPages - 1) {
                $pages[] = 'ellipsis';
            }
            $pages[] = $totalPages;
        }

        $html = '<nav class="vf-pagination-bar" aria-label="Paginacja wyników">';
        $html .= '<span class="vf-pagination-meta">Pokazuję <strong>' . $from . '–' . $to . '</strong> z <strong>' . $totalItems . '</strong> ' . self::e($itemLabel) . '</span>';
        $html .= '<div class="vf-pagination-controls">';

        if ($page > 1) {
            $html .= '<a class="vf-page-btn vf-page-nav" href="' . self::e($buildUrl($page - 1)) . '" rel="prev" aria-label="Poprzednia strona">&larr; <span>Poprzednia</span></a>';
        } else {
            $html .= '<span class="vf-page-btn vf-page-nav is-disabled" aria-disabled="true">&larr; <span>Poprzednia</span></span>';
        }

        foreach ($pages as $item) {
            if ($item === 'ellipsis') {
                $html .= '<span class="vf-page-ellipsis" aria-hidden="true">&hellip;</span>';
            } elseif ((int) $item === $page) {
                $html .= '<span class="vf-page-btn is-active" aria-current="page">' . (int) $item . '</span>';
            } else {
                $html .= '<a class="vf-page-btn" href="' . self::e($buildUrl((int) $item)) . '">' . (int) $item . '</a>';
            }
        }

        if ($page < $totalPages) {
            $html .= '<a class="vf-page-btn vf-page-nav" href="' . self::e($buildUrl($page + 1)) . '" rel="next" aria-label="Następna strona"><span>Następna</span> &rarr;</a>';
        } else {
            $html .= '<span class="vf-page-btn vf-page-nav is-disabled" aria-disabled="true"><span>Następna</span> &rarr;</span>';
        }

        $html .= '</div></nav>';
        return $html;
    }

    /**
     * Renderuje pole wyszukiwania użytkownika w stylu @mention (live autocomplete zamiast statycznego <select>).
     *
     * @param array<string, mixed> $options
     */
    public static function renderMemberPicker(string $inputName = 'member_id', array $options = []): string
    {
        $placeholder = (string) ($options['placeholder'] ?? 'Wpisz pierwsze litery nicku użytkownika…');
        $required = !empty($options['required']);
        $includeBanned = !empty($options['include_banned']);
        $showWarnings = !empty($options['show_warnings']);
        $showStats = !empty($options['show_stats']);
        $excludeSelfId = (int) ($options['exclude_id'] ?? 0);
        $valueMode = (string) ($options['value_mode'] ?? 'id'); // 'id' lub 'username'
        $initialValue = trim((string) ($options['initial_value'] ?? ''));
        $initialLabel = trim((string) ($options['initial_label'] ?? ''));
        $textInputName = trim((string) ($options['text_input_name'] ?? ''));
        $inputId = trim((string) ($options['id'] ?? ('vf-mp-' . substr(md5($inputName . $placeholder), 0, 8))));

        $attrs = ' class="vf-member-picker" data-vf-member-picker'
            . ' data-value-mode="' . self::e($valueMode) . '"'
            . ($includeBanned ? ' data-include-banned="1"' : '')
            . ($showWarnings ? ' data-show-warnings="1"' : '')
            . ($showStats ? ' data-show-stats="1"' : '')
            . ($excludeSelfId > 0 ? ' data-exclude-id="' . $excludeSelfId . '"' : '');

        $html = '<div' . $attrs . '>';
        $html .= '<input type="hidden" name="' . self::e($inputName) . '" value="' . self::e($initialValue) . '" data-vf-mp-hidden' . ($required ? ' required' : '') . '>';
        $html .= '<div class="vf-mp-input-wrap">';
        $html .= '<span class="vf-mp-at" aria-hidden="true">@</span>';
        $html .= '<input type="text" id="' . self::e($inputId) . '"'
            . ($textInputName !== '' ? ' name="' . self::e($textInputName) . '"' : '')
            . ' class="vf-mp-input vf-unstyled-input" autocomplete="off" spellcheck="false"'
            . ' placeholder="' . self::e($placeholder) . '"'
            . ' value="' . self::e($initialLabel) . '"'
            . ' role="combobox" aria-autocomplete="list" aria-expanded="false" data-vf-mp-input'
            . ($required ? ' required' : '') . '>';
        $html .= '<button type="button" class="vf-mp-clear" data-vf-mp-clear aria-label="Wyczyść wybór"' . ($initialValue === '' ? ' hidden' : '') . '>&times;</button>';
        $html .= '</div>';
        $html .= '<div class="vf-mp-selected" data-vf-mp-selected' . ($initialValue === '' ? ' hidden' : '') . '></div>';
        $html .= '<div class="vf-mp-menu" data-vf-mp-menu role="listbox" hidden></div>';
        $html .= '</div>';
        return $html;
    }
}
