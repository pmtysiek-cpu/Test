<?php

declare(strict_types=1);

namespace VeloForum\Service;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Ścisły sanitizer HTML oparty na DOMDocument (biała lista tagów i atrybutów).
 * Obsługuje zarówno treść z nowoczesnego edytora blokowego WYSIWYG, jak i posty z IC5.
 */
final class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 's', 'mark',
        'a', 'ul', 'ol', 'li', 'blockquote', 'pre', 'code',
        'h3', 'h4', 'hr', 'img', 'span', 'div', 'details', 'summary',
        'figure', 'figcaption', 'video', 'source', 'iframe',
    ];

    private const MAX_HTML_CHARS = 50000;

    /**
     * Usuwa ukryte znaki sterujące oraz znaki Unicode Bidi/RLO mogące służyć do spoofingu treści.
     */
    public static function stripBidiAndControlChars(string $input): string
    {
        $cleaned = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $input) ?? $input;
        $cleaned = preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $cleaned) ?? $cleaned;
        return $cleaned;
    }

    public static function clean(string $html): string
    {
        $trimmed = trim(self::stripBidiAndControlChars($html));
        if ($trimmed === '') {
            return '';
        }
        if (mb_strlen($trimmed, 'UTF-8') > self::MAX_HTML_CHARS) {
            $trimmed = mb_substr($trimmed, 0, self::MAX_HTML_CHARS, 'UTF-8');
        }

        if (!class_exists(DOMDocument::class)) {
            return nl2br(htmlspecialchars(strip_tags($trimmed), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), false);
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__vf_root">'
            . $trimmed
            . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__vf_root');
        if (!$root) {
            return htmlspecialchars(strip_tags($trimmed), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        self::sanitizeNode($root);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    /**
     * Bezpiecznie przetwarza dane z formularza (HTML z edytora WYSIWYG lub zwykły tekst/markdown).
     */
    public static function sanitizeSubmittedContent(string $raw): string
    {
        $trimmed = trim(self::stripBidiAndControlChars($raw));
        if ($trimmed === '') {
            return '';
        }
        if (mb_strlen($trimmed, 'UTF-8') > self::MAX_HTML_CHARS) {
            $trimmed = mb_substr($trimmed, 0, self::MAX_HTML_CHARS, 'UTF-8');
        }

        if (preg_match('/<(p|h3|h4|ul|ol|blockquote|pre|strong|em|b|i|u|s|mark|font|a|span|div|br|hr|img|figure|video|iframe|details|summary)\b/i', $trimmed) === 1) {
            $cleaned = self::clean($trimmed);
            return $cleaned !== '' ? $cleaned : self::plainTextToHtml($trimmed);
        }

        return self::plainTextToHtml($trimmed);
    }

    private static function sanitizeNode(DOMNode $node): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                $clsAttr = ' ' . trim($child->getAttribute('class')) . ' ';
                if (
                    $child->hasAttribute('data-vf-editor-embed-bar')
                    || $child->hasAttribute('data-vf-code-copy')
                    || str_contains($clsAttr, ' vf-editor-embed-bar ')
                    || str_contains($clsAttr, ' vf-code-copy-btn ')
                    || str_contains($clsAttr, ' vf-code-copy ')
                ) {
                    $node->removeChild($child);
                    continue;
                }

                if ($tag === 'div' && (str_contains($clsAttr, ' vf-pre-wrap ') || str_contains($clsAttr, ' vf-code-wrap '))) {
                    self::sanitizeNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                if (in_array($tag, ['script', 'style', 'object', 'embed', 'svg', 'form', 'button'], true)) {
                    $node->removeChild($child);
                    continue;
                }

                if ($tag === 'iframe') {
                    $src = trim($child->getAttribute('src'));
                    if (!self::isAllowedEmbedUrl($src)) {
                        $node->removeChild($child);
                        continue;
                    }
                }

                if ($tag === 'font') {
                    $doc = $child->ownerDocument;
                    $safeColor = self::normalizeSafeCssColor(trim($child->getAttribute('color')));
                    if ($doc !== null && $safeColor !== null) {
                        $span = $doc->createElement('span');
                        $span->setAttribute('style', 'color:' . $safeColor);
                        while ($child->firstChild) {
                            $span->appendChild($child->firstChild);
                        }
                        $node->replaceChild($span, $child);
                        self::sanitizeNode($span);
                        continue;
                    }
                }

                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    self::sanitizeNode($child);
                    while ($child->firstChild) {
                        $node->insertBefore($child->firstChild, $child);
                    }
                    $node->removeChild($child);
                    continue;
                }

                self::sanitizeAttributes($child, $tag);
                self::sanitizeNode($child);

                if ($tag === 'video' && !self::hasValidKlipyVideoSource($child)) {
                    $node->removeChild($child);
                    continue;
                }

                if ($tag === 'source' && !self::isKlipyMediaUrl(trim($child->getAttribute('src')))) {
                    $node->removeChild($child);
                    continue;
                }
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $el, string $tag): void
    {
        $attrs = [];
        foreach ($el->attributes as $attr) {
            $attrs[] = $attr->name;
        }

        foreach ($attrs as $name) {
            $lower = strtolower($name);
            if ($tag === 'a' && $lower === 'href') {
                $val = trim($el->getAttribute($name));
                if (!self::isSafeUrl($val, true)) {
                    $el->setAttribute('href', '#');
                }
                continue;
            }
            if (($tag === 'a' || $tag === 'span') && $lower === 'data-mention-id') {
                $id = (int) $el->getAttribute($name);
                if ($id > 0) {
                    $el->setAttribute('data-mention-id', (string) $id);
                    continue;
                }
            }
            if ($tag === 'a' && $lower === 'class') {
                $cls = trim($el->getAttribute($name));
                if (str_contains($cls, 'vf-mention')) {
                    $el->setAttribute('class', 'vf-mention');
                    continue;
                }
            }
            if ($tag === 'span' && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-mention',
                    'vf-link-embed-host',
                    'vf-link-embed-url',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if (($tag === 'a' || $tag === 'span') && $lower === 'title') {
                $titleVal = trim(self::stripBidiAndControlChars($el->getAttribute($name)));
                if ($titleVal !== '') {
                    $el->setAttribute('title', mb_substr($titleVal, 0, 120, 'UTF-8'));
                    continue;
                }
            }
            if (($tag === 'a' || $tag === 'span' || $tag === 'mark') && $lower === 'style') {
                $allowBg = ($tag === 'span' || $tag === 'mark');
                $isMention = str_contains($el->getAttribute('class'), 'vf-mention');
                $sanitizedStyle = self::sanitizeSafeColorStyle($el->getAttribute($name), $allowBg, $isMention);
                if ($sanitizedStyle !== '') {
                    $el->setAttribute('style', $sanitizedStyle);
                    continue;
                }
            }
            if (in_array($tag, ['p', 'h3', 'h4', 'blockquote'], true) && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-align-left',
                    'vf-align-center',
                    'vf-align-right',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if ($tag === 'div' && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-callout',
                    'vf-klipy-embed',
                    'vf-link-embed-body',
                    'vf-embed-ratio',
                    'vf-ratio-16x9',
                    'vf-ratio-9x16',
                    'vf-ratio-tiktok',
                    'vf-align-left',
                    'vf-align-center',
                    'vf-align-right',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if ($tag === 'figure' && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-klipy-embed',
                    'vf-media-embed',
                    'vf-embed-youtube',
                    'vf-embed-youtube-shorts',
                    'vf-embed-tiktok',
                    'vf-link-embed',
                    'vf-img-figure',
                    'vf-img-sm',
                    'vf-img-md',
                    'vf-img-full',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if ($tag === 'figcaption' && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-klipy-caption',
                    'vf-embed-caption',
                    'vf-img-caption',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if ($tag === 'img' && $lower === 'class') {
                $filtered = self::filterAllowedClasses($el->getAttribute($name), [
                    'vf-custom-emoji',
                    'vf-img-fit',
                    'vf-img-sm',
                    'vf-img-md',
                    'vf-img-full',
                ]);
                if ($filtered !== '') {
                    $el->setAttribute('class', $filtered);
                    continue;
                }
            }
            if ($tag === 'img' && in_array($lower, ['src', 'alt', 'title', 'loading'], true)) {
                if ($lower === 'src' && !self::isSafeUrl(trim($el->getAttribute($name)), false)) {
                    $el->removeAttribute('src');
                }
                continue;
            }
            if ($tag === 'video' && in_array($lower, ['src', 'poster', 'controls', 'autoplay', 'loop', 'muted', 'playsinline', 'preload'], true)) {
                if ($lower === 'src' && !self::isKlipyMediaUrl(trim($el->getAttribute($name)))) {
                    $el->removeAttribute('src');
                }
                if ($lower === 'poster' && !self::isSafeUrl(trim($el->getAttribute($name)), false)) {
                    $el->removeAttribute('poster');
                }
                continue;
            }
            if ($tag === 'source' && in_array($lower, ['src', 'type'], true)) {
                if ($lower === 'src' && !self::isKlipyMediaUrl(trim($el->getAttribute($name)))) {
                    $el->removeAttribute('src');
                }
                if ($lower === 'type' && !in_array(strtolower(trim($el->getAttribute($name))), ['video/mp4', 'video/webm'], true)) {
                    $el->removeAttribute('type');
                }
                continue;
            }
            if ($tag === 'iframe' && in_array($lower, ['src', 'title', 'loading'], true)) {
                if ($lower === 'src' && !self::isAllowedEmbedUrl(trim($el->getAttribute($name)))) {
                    $el->removeAttribute('src');
                }
                continue;
            }
            $el->removeAttribute($name);
        }

        if ($tag === 'a' && $el->hasAttribute('href')) {
            $href = $el->getAttribute('href');
            if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
                $el->setAttribute('rel', 'noopener noreferrer nofollow');
            }
        }
        if ($tag === 'img' && $el->hasAttribute('src')) {
            $el->setAttribute('loading', 'lazy');
            $el->setAttribute('decoding', 'async');
        }
        if ($tag === 'video') {
            $el->setAttribute('controls', 'controls');
            $el->setAttribute('playsinline', 'playsinline');
            $el->setAttribute('loop', 'loop');
            $el->setAttribute('muted', 'muted');
        }
        if ($tag === 'iframe') {
            $src = trim($el->getAttribute('src'));
            $el->setAttribute('loading', 'lazy');
            if (self::isYouTubeEmbedUrl($src) || self::isTikTokEmbedUrl($src)) {
                $el->setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                $el->setAttribute('allowfullscreen', 'allowfullscreen');
                $el->setAttribute(
                    'allow',
                    self::isYouTubeEmbedUrl($src)
                        ? 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share'
                        : 'encrypted-media; picture-in-picture'
                );
                $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups allow-presentation');
            } else {
                $el->setAttribute('referrerpolicy', 'no-referrer');
                $el->setAttribute('sandbox', 'allow-scripts allow-same-origin allow-popups');
            }
        }
    }

    /**
     * @param string[] $allowed
     */
    private static function filterAllowedClasses(string $raw, array $allowed): string
    {
        $parts = preg_split('/\s+/', trim($raw)) ?: [];
        $kept = [];
        foreach ($parts as $cls) {
            if ($cls !== '' && in_array($cls, $allowed, true) && !in_array($cls, $kept, true)) {
                $kept[] = $cls;
            }
        }
        return implode(' ', $kept);
    }

    /**
     * Akceptuje wyłącznie bezpieczne wartości koloru CSS (#rgb, #rrggbb lub rgb(r,g,b))
     * i normalizuje je do małych liter w formacie #rrggbb.
     */
    private static function normalizeSafeCssColor(string $raw): ?string
    {
        $val = strtolower(trim($raw));
        if ($val === '') {
            return null;
        }
        if (preg_match('/^#([0-9a-f]{6})$/', $val) === 1) {
            return $val;
        }
        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $val, $m) === 1) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }
        if (preg_match('/^rgb\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*\)$/', $val, $m) === 1) {
            $r = (int) $m[1];
            $g = (int) $m[2];
            $b = (int) $m[3];
            if ($r <= 255 && $g <= 255 && $b <= 255) {
                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }
        }
        return null;
    }

    /**
     * Filtruje atrybut style do bezpiecznych deklaracji color/background-color oraz (dla wzmianek grup) bezpiecznej typografii.
     */
    private static function sanitizeSafeColorStyle(string $rawStyle, bool $allowBackground, bool $allowMentionTypo = false): string
    {
        if (preg_match('/url\s*\(|expression\s*\(|@import|javascript:/i', $rawStyle) === 1) {
            return '';
        }
        $parts = explode(';', $rawStyle);
        $kept = [];
        foreach ($parts as $part) {
            $pos = strpos($part, ':');
            if ($pos === false) {
                continue;
            }
            $prop = strtolower(trim(substr($part, 0, $pos)));
            $val = trim(substr($part, $pos + 1));
            if ($prop === 'color' || ($allowBackground && $prop === 'background-color')) {
                $hex = self::normalizeSafeCssColor($val);
                if ($hex !== null) {
                    $kept[$prop] = $prop . ':' . $hex;
                }
            } elseif ($allowMentionTypo && $prop === 'font-weight' && preg_match('/^(bold|normal|[4-9]00)$/i', $val) === 1) {
                $kept[$prop] = 'font-weight:' . strtolower($val);
            } elseif ($allowMentionTypo && $prop === 'font-style' && preg_match('/^(italic|normal)$/i', $val) === 1) {
                $kept[$prop] = 'font-style:' . strtolower($val);
            } elseif ($allowMentionTypo && $prop === 'text-decoration' && preg_match('/^(underline|none)$/i', $val) === 1) {
                $kept[$prop] = 'text-decoration:' . strtolower($val);
            } elseif ($allowMentionTypo && $prop === 'text-shadow' && preg_match('/^[0-9px\s.,#a-fA-Frgb()\-]{3,60}$/i', $val) === 1) {
                $kept[$prop] = 'text-shadow:' . $val;
            }
        }
        return implode(';', array_values($kept));
    }

    private static function isAllowedEmbedUrl(string $url): bool
    {
        return self::isKlipyEmbedUrl($url)
            || self::isYouTubeEmbedUrl($url)
            || self::isTikTokEmbedUrl($url);
    }

    private static function isYouTubeEmbedUrl(string $url): bool
    {
        return preg_match('#^https://(?:www\.)?youtube(?:-nocookie)?\.com/embed/[A-Za-z0-9_-]{11}(?:\?[a-zA-Z0-9_=&-]+)?$#', $url) === 1;
    }

    private static function isTikTokEmbedUrl(string $url): bool
    {
        return preg_match('#^https://(?:www\.)?tiktok\.com/embed/v2/\d{15,22}$#', $url) === 1;
    }

    private static function isKlipyEmbedUrl(string $url): bool
    {
        return preg_match('#^https://(www\.)?klipy\.com/embed/[a-zA-Z0-9_/?=&.%-]+$#i', $url) === 1;
    }

    private static function isKlipyMediaUrl(string $url): bool
    {
        return preg_match('#^https://static[0-9]*\.klipy\.com/[a-zA-Z0-9_./%-]+\.(mp4|webm)(\?.*)?$#i', $url) === 1;
    }

    private static function hasValidKlipyVideoSource(DOMElement $video): bool
    {
        if ($video->hasAttribute('src') && self::isKlipyMediaUrl(trim($video->getAttribute('src')))) {
            return true;
        }
        foreach ($video->childNodes as $child) {
            if ($child instanceof DOMElement && strtolower($child->tagName) === 'source') {
                if ($child->hasAttribute('src') && self::isKlipyMediaUrl(trim($child->getAttribute('src')))) {
                    return true;
                }
            }
        }
        return false;
    }

    private static function isSafeUrl(string $url, bool $allowMailto = true): bool
    {
        if ($url === '' || str_starts_with($url, '#')) {
            return true;
        }
        if (str_contains($url, '\\')) {
            return false;
        }
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return true;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $allowedSchemes = $allowMailto ? ['http', 'https', 'mailto'] : ['http', 'https'];
        return in_array($scheme, $allowedSchemes, true);
    }

    public static function plainTextToHtml(string $text): string
    {
        $paragraphs = preg_split('/\R{2,}/', trim($text)) ?: [$text];
        $html = [];

        foreach ($paragraphs as $block) {
            $escaped = htmlspecialchars(trim($block), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            if ($escaped === '') {
                continue;
            }
            $escaped = preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $escaped) ?? $escaped;
            $escaped = preg_replace('/\*\*([^*\n]+)\*\*/', '<strong>$1</strong>', $escaped) ?? $escaped;
            $escaped = preg_replace('/\*([^*\n]+)\*/', '<em>$1</em>', $escaped) ?? $escaped;

            if (str_starts_with($escaped, '&gt; ')) {
                $inner = preg_replace('/^&gt;\s?/m', '', $escaped) ?? $escaped;
                $html[] = '<blockquote><p>' . nl2br($inner, false) . '</p></blockquote>';
            } else {
                $html[] = '<p>' . nl2br($escaped, false) . '</p>';
            }
        }

        return implode("\n", $html);
    }

    /**
     * Formatuje treść wiadomości w Messengerze:
     * - zachowuje pełną sanityzację HTML,
     * - zamienia surowe linki (http/https) na klikalne odnośniki otwierane w nowej karcie,
     * - zamienia bezpośrednie linki do obrazków (jpg/png/gif/webp/avif) na podgląd z powiększeniem (lightbox) jak na czacie.
     */
    public static function formatMessengerHtml(string $html): string
    {
        $clean = self::clean($html);
        if ($clean === '') {
            return '';
        }
        if (!class_exists(DOMDocument::class)) {
            return $clean;
        }

        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body><div id="__vf_pm_root">'
            . $clean
            . '</div></body></html>';

        $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $root = $dom->getElementById('__vf_pm_root');
        if (!$root) {
            return $clean;
        }

        self::enhanceMessengerNode($dom, $root, false);

        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $dom->saveHTML($child);
        }

        return trim($output);
    }

    private static function isDirectImageUrl(string $url): bool
    {
        $trimmed = trim($url);
        if ($trimmed === '') {
            return false;
        }
        if (str_starts_with($trimmed, '/uploads/') && !str_contains($trimmed, '..')) {
            $path = (string) (parse_url($trimmed, PHP_URL_PATH) ?? '');
            return preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/i', $path) === 1;
        }
        if (!filter_var($trimmed, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($trimmed);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }
        $path = (string) ($parts['path'] ?? '');
        return preg_match('/\.(?:jpe?g|png|gif|webp|avif)$/i', $path) === 1;
    }

    private static function createMessengerImageEmbed(DOMDocument $dom, string $safeUrl, string $alt = 'Obraz w wiadomości'): DOMElement
    {
        $wrap = $dom->createElement('div');
        $wrap->setAttribute('class', 'vf-pm-embed-img');
        $wrap->setAttribute('data-raw-url', $safeUrl);

        $btn = $dom->createElement('button');
        $btn->setAttribute('type', 'button');
        $btn->setAttribute('class', 'vf-pm-embed-img-btn');
        $btn->setAttribute('data-vf-lightbox-src', $safeUrl);
        $btn->setAttribute('data-vf-lightbox-alt', $alt);
        $btn->setAttribute('title', 'Kliknij, aby powiększyć');

        $img = $dom->createElement('img');
        $img->setAttribute('src', $safeUrl);
        $img->setAttribute('alt', $alt);
        $img->setAttribute('loading', 'lazy');
        $img->setAttribute('decoding', 'async');

        $btn->appendChild($img);
        $wrap->appendChild($btn);
        return $wrap;
    }

    private static function enhanceMessengerNode(DOMDocument $dom, DOMNode $node, bool $insideInteractive): void
    {
        $children = [];
        foreach ($node->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $child) {
            if ($child instanceof DOMElement) {
                $tag = strtolower($child->tagName);

                if ($tag === 'a') {
                    $href = trim($child->getAttribute('href'));
                    if (self::isSafeUrl($href, true) && (str_starts_with($href, 'http://') || str_starts_with($href, 'https://'))) {
                        $linkText = trim($child->textContent);
                        if (self::isDirectImageUrl($href) && ($linkText === '' || $linkText === $href || str_ends_with($linkText, '…'))) {
                            $embed = self::createMessengerImageEmbed($dom, $href);
                            $node->replaceChild($embed, $child);
                            continue;
                        }
                        $child->setAttribute('target', '_blank');
                        $child->setAttribute('rel', 'noopener noreferrer ugc');
                        $existingCls = trim($child->getAttribute('class'));
                        if (!str_contains(' ' . $existingCls . ' ', ' vf-pm-link ')) {
                            $child->setAttribute('class', trim($existingCls . ' vf-pm-link'));
                        }
                    }
                    continue;
                }

                if ($tag === 'img') {
                    $cls = ' ' . trim($child->getAttribute('class')) . ' ';
                    $src = trim($child->getAttribute('src'));
                    if (!str_contains($cls, ' vf-custom-emoji ') && $src !== '' && self::isSafeUrl($src, false)) {
                        $alt = trim($child->getAttribute('alt')) ?: 'Obraz w wiadomości';
                        $embed = self::createMessengerImageEmbed($dom, $src, $alt);
                        $node->replaceChild($embed, $child);
                    }
                    continue;
                }

                $nextInteractive = $insideInteractive || in_array($tag, ['a', 'code', 'pre', 'button', 'script', 'style'], true);
                self::enhanceMessengerNode($dom, $child, $nextInteractive);
                continue;
            }

            if ($insideInteractive || $child->nodeType !== XML_TEXT_NODE) {
                continue;
            }

            $text = (string) $child->nodeValue;
            if (!str_contains($text, 'http://') && !str_contains($text, 'https://')) {
                continue;
            }

            $pattern = '~https?://[^\s<>"\']+~iu';
            if (preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE) < 1) {
                continue;
            }

            $frag = $dom->createDocumentFragment();
            $cursor = 0;
            $changed = false;

            foreach ($matches[0] as $match) {
                $fullMatch = (string) $match[0];
                $offset = (int) $match[1];

                if ($offset > $cursor) {
                    $frag->appendChild($dom->createTextNode(substr($text, $cursor, $offset - $cursor)));
                }

                $rawUrl = $fullMatch;
                $trailing = '';
                while ($rawUrl !== '' && preg_match('/[.,!?;:)\]]$/u', $rawUrl)) {
                    $trailing = substr($rawUrl, -1) . $trailing;
                    $rawUrl = substr($rawUrl, 0, -1);
                }

                $isValid = false;
                if ($rawUrl !== '' && filter_var($rawUrl, FILTER_VALIDATE_URL)) {
                    $parts = parse_url($rawUrl);
                    $scheme = strtolower((string) ($parts['scheme'] ?? ''));
                    $host = strtolower((string) ($parts['host'] ?? ''));
                    $isValid = in_array($scheme, ['http', 'https'], true) && $host !== '';
                }

                if (!$isValid) {
                    $frag->appendChild($dom->createTextNode($fullMatch));
                } elseif (self::isDirectImageUrl($rawUrl)) {
                    $frag->appendChild(self::createMessengerImageEmbed($dom, $rawUrl));
                    if ($trailing !== '') {
                        $frag->appendChild($dom->createTextNode($trailing));
                    }
                    $changed = true;
                } else {
                    $displayUrl = mb_strlen($rawUrl, 'UTF-8') > 64
                        ? (mb_substr($rawUrl, 0, 61, 'UTF-8') . '…')
                        : $rawUrl;
                    $a = $dom->createElement('a');
                    $a->setAttribute('href', $rawUrl);
                    $a->setAttribute('target', '_blank');
                    $a->setAttribute('rel', 'noopener noreferrer ugc');
                    $a->setAttribute('class', 'vf-pm-link');
                    $a->appendChild($dom->createTextNode($displayUrl));
                    $frag->appendChild($a);
                    if ($trailing !== '') {
                        $frag->appendChild($dom->createTextNode($trailing));
                    }
                    $changed = true;
                }

                $cursor = $offset + strlen($fullMatch);
            }

            if ($cursor < strlen($text)) {
                $frag->appendChild($dom->createTextNode(substr($text, $cursor)));
            }

            if ($changed) {
                $node->replaceChild($frag, $child);
            }
        }
    }
}
